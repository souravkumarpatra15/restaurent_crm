<?php

namespace App\Controllers\API\V1;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Shared JSON envelope and safe reuse of the existing web business logic.
 *
 * Read endpoints query the same models as the web app. Mutation endpoints
 * delegate to the already-proVEN staff controllers (POS order creation,
 * checkout, kitchen status) so Android and Web can never diverge.
 */
abstract class ApiBaseController extends BaseController
{
    protected function ok($data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => true,
            'data'    => $data,
        ]);
    }

    protected function fail(string $error, string $message, int $status = 400, array $extra = []): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON(array_merge([
            'success' => false,
            'error'   => $error,
            'message' => $message,
        ], $extra));
    }

    /**
     * Accept JSON bodies (Retrofit @Body) as well as form posts. The parsed
     * values are written into the request's POST globals so the existing
     * validation and controller code keep working unchanged.
     */
    protected function payload(): array
    {
        try {
            $json = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            // Malformed/non-JSON body — fall back to form fields and let
            // validation produce a clean 422 instead of a 500.
            $json = null;
        }
        if (is_array($json)) {
            $this->request->setGlobal('post', $json);
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : [];
    }

    /**
     * Call an existing staff controller method as if it had been reached
     * through its normal web route. Session identity is populated by
     * ApiAuthFilter; POST/GET data and an AJAX marker are injected here.
     *
     * @return array decoded JSON body of the delegated response
     */
    protected function delegate(string $controllerClass, string $method, array $post = [], array $get = []): array
    {
        $request = service('request');
        $request->setGlobal('post', $post);
        $request->setGlobal('get', $get);
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');

        /** @var \App\Controllers\BaseController $controller */
        $controller = new $controllerClass();
        $controller->initController($request, service('response'), service('logger'));

        $result = $controller->{$method}();
        if ($result instanceof ResponseInterface) {
            $decoded = json_decode($result->getBody(), true);
            return is_array($decoded) ? $decoded : ['success' => false, 'message' => 'Unexpected business-logic response'];
        }
        return is_array($result) ? $result : ['success' => false, 'message' => 'Unexpected business-logic response'];
    }

    /**
     * Execute a non-idempotent operation behind a client-supplied key.
     * A replay returns the original response instead of creating a second
     * order or applying a payment twice.
     *
     * @param callable():array{body:array,code:int} $work
     */
    protected function withIdempotency(string $endpoint, callable $work): ResponseInterface
    {
        $key = trim((string) $this->request->getHeaderLine('Idempotency-Key'));
        if ($key === '' || strlen($key) > 200) {
            return $this->fail('missing_idempotency_key', 'An Idempotency-Key header is required', 400);
        }

        $hash    = hash('sha256', session('user_id') . '|' . $endpoint . '|' . $key);
        $db      = \Config\Database::connect();
        $now     = date('Y-m-d H:i:s');
        $existing = $db->table('api_idempotency')->where('key_hash', $hash)->get()->getRowArray();

        if ($existing) {
            if ($existing['status'] === 'done') {
                $body = json_decode($existing['response_json'] ?? '{}', true);
                return $this->response->setStatusCode((int) ($existing['status_code'] ?? 200))
                    ->setJSON(is_array($body) ? $body : []);
            }
            return $this->fail(
                'duplicate_request',
                'A request with this idempotency key is already being processed. Retry shortly.',
                409
            );
        }

        $db->table('api_idempotency')->insert([
            'key_hash'    => $hash,
            'user_id'     => session('user_id'),
            'endpoint'    => $endpoint,
            'status'      => 'processing',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        try {
            $result = $work();
        } catch (\Throwable $e) {
            $db->table('api_idempotency')->where('key_hash', $hash)
                ->update(['status' => 'failed', 'updated_at' => $now]);
            throw $e;
        }

        $body = $result['body'] ?? ['success' => false, 'message' => 'Unknown result'];
        $code = (int) ($result['code'] ?? 200);
        $db->table('api_idempotency')->where('key_hash', $hash)->update([
            'status'       => ($body['success'] ?? false) ? 'done' : 'failed',
            'status_code'  => $code,
            'resource_id'  => $body['data']['order_id'] ?? ($body['order_id'] ?? null),
            'response_json' => json_encode($body),
            'updated_at'   => $now,
        ]);

        return $this->response->setStatusCode($code)->setJSON($body);
    }

    /** Log a sensitive mobile action using the existing activity log table. */
    protected function audit(string $action, string $module, $referenceId = null, array $newData = []): void
    {
        try {
            \Config\Database::connect()->table('activity_logs')->insert([
                'restaurant_id' => session('restaurant_id'),
                'branch_id'     => session('branch_id'),
                'user_id'       => session('user_id'),
                'action'        => $action,
                'module'        => $module,
                'reference_id'  => $referenceId,
                'new_data'      => json_encode($newData),
                'ip_address'    => $this->request->getIPAddress(),
                'user_agent'    => substr((string) $this->request->getUserAgent(), 0, 255),
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'API audit write failed: ' . $e->getMessage());
        }
    }

    /** Which of the three mobile dashboards this role may use. */
    protected function appRole(string $slug): string
    {
        return match ($slug) {
            'cashier' => 'cashier',
            'kitchen' => 'kitchen',
            'water'   => 'water',
            default   => 'unauthorized',
        };
    }
}
