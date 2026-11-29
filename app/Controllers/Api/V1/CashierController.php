<?php

namespace App\Controllers\API\V1;

use App\Models\TableModel;

class CashierController extends ApiBaseController
{
    /** GET /api/v1/tables — grouped by area for this branch only. */
    public function tables()
    {
        $areas = (new TableModel())->getTablesByArea(session('branch_id'));
        return $this->ok(['areas' => $areas]);
    }

    /** GET /api/v1/customers — for optional customer selection. */
    public function customers()
    {
        $rows = \Config\Database::connect()->table('customers')
            ->select('id, name, phone, loyalty_points')
            ->where('restaurant_id', session('restaurant_id'))
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')->limit(100)->get()->getResultArray();
        return $this->ok(['customers' => $rows]);
    }

    /**
     * POST /api/v1/orders
     * Delegates to the exact same createOrder() used by the web POS, so
     * pricing, tax, inventory, KOT and numbering cannot diverge.
     */
    public function createOrder()
    {
        return $this->withIdempotency('orders.create', function (): array {
            $body = $this->payload();
            $post = $body;
            // The web controller expects a JSON string for the cart.
            if (isset($post['items']) && is_array($post['items'])) {
                $post['items'] = json_encode($post['items']);
            }
            $response = $this->delegate(\App\Controllers\Staff\PosController::class, 'createOrder', $post);

            if (!empty($response['success'])) {
                $this->audit('api_order_create', 'pos', $response['order_id'] ?? null, [
                    'order_number' => $response['order_number'] ?? null,
                    'total'        => $response['total'] ?? null,
                ]);
                return [
                    'code' => 201,
                    'body' => [
                        'success' => true,
                        'data' => [
                            'order_id'     => $response['order_id'] ?? null,
                            'order_number' => $response['order_number'] ?? null,
                            'total_amount' => $response['total'] ?? null,
                        ],
                    ],
                ];
            }

            return [
                'code' => 422,
                'body' => [
                    'success' => false,
                    'error'   => 'order_create_failed',
                    'message' => $response['message'] ?? 'Order could not be created',
                    'errors'  => $response['errors'] ?? [],
                ],
            ];
        });
    }

    /**
     * POST /api/v1/orders/{id}/payment
     * Delegates to the existing checkout(): the server recomputes the due
     * amount and only completed payments reduce the balance.
     */
    public function payment($orderId)
    {
        return $this->withIdempotency('orders.payment.' . (int) $orderId, function () use ($orderId): array {
            $body = $this->payload();
            $post = $body;
            $post['order_id'] = (int) $orderId;
            if (isset($post['payments']) && is_array($post['payments'])) {
                $post['payments'] = json_encode($post['payments']);
            }
            $response = $this->delegate(\App\Controllers\Staff\PosController::class, 'checkout', $post);

            if (!empty($response['success'])) {
                $this->audit('api_payment', 'billing', (int) $orderId, [
                    'paid_amount' => $response['paid_amount'] ?? null,
                    'finalized'   => $response['finalized'] ?? null,
                ]);
                return [
                    'code' => 200,
                    'body' => [
                        'success' => true,
                        'data' => [
                            'finalized'      => $response['finalized'] ?? false,
                            'paid_amount'    => $response['paid_amount'] ?? 0,
                            'balance_amount' => $response['balance_amount'] ?? 0,
                            'invoice_number' => $response['invoice_number'] ?? null,
                            'change'         => $response['change'] ?? 0,
                            'delivery'       => $response['delivery'] ?? null,
                        ],
                    ],
                ];
            }

            return [
                'code' => 422,
                'body' => [
                    'success' => false,
                    'error'   => 'payment_failed',
                    'message' => $response['message'] ?? 'Payment could not be recorded',
                ],
            ];
        });
    }

    /**
     * GET /api/v1/orders/{id}/receipt?type=bill|kot
     * Reuses the existing appPrint() endpoint: base64 ESC/POS bytes generated
     * by ThermalPrinter. Android never renders authoritative totals itself.
     */
    public function receipt($orderId)
    {
        $type = $this->request->getGet('type') === 'kot' ? 'kot' : 'bill';
        $response = $this->delegate(
            \App\Controllers\Staff\PosController::class,
            'appPrint',
            [],
            ['order_id' => (int) $orderId, 'type' => $type]
        );
        if (empty($response['success'])) {
            return $this->fail('receipt_unavailable', $response['error'] ?? 'Receipt not available', 404);
        }
        return $this->ok($response);
    }
}
