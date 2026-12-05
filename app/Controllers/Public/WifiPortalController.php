<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Libraries\Wifi\Dto\GuestAuthRequest;
use App\Libraries\Wifi\WifiCapability;
use App\Services\Wifi\VoucherService;
use App\Services\Wifi\WifiPlanGate;
use App\Services\Wifi\WifiSessionService;
use App\Services\Wifi\WifiTableResolver;

/**
 * Mobile-first guest Wi-Fi portal reached from the existing table QR.
 *
 * It authorises the guest through the configured provider. It never claims
 * that opening this page joins the Wi-Fi network.
 */
class WifiPortalController extends BaseController
{
    private WifiTableResolver $tables;
    private WifiSessionService $wifi;
    private WifiPlanGate $plans;
    private VoucherService $vouchers;

    public function __construct()
    {
        $this->tables   = new WifiTableResolver();
        $this->wifi     = new WifiSessionService();
        $this->plans    = new WifiPlanGate();
        $this->vouchers = new VoucherService();
    }

    public function index($token)
    {
        $table = $this->tables->resolve((string) $token);
        if (!$table) {
            return view('public/wifi_error', ['message' => 'This QR code is not valid. Please ask staff for help.']);
        }
        if (!$this->plans->enabled((int) $table['restaurant_id'])) {
            return view('public/wifi_error', ['message' => 'Guest Wi-Fi is not included in this restaurant’s plan.']);
        }

        $settings = $this->wifi->settings((int) $table['restaurant_id'], (int) $table['branch_id']);
        if ((int) $settings['is_enabled'] !== 1) {
            return view('public/wifi_error', ['message' => 'Guest Wi-Fi is currently switched off at this branch.']);
        }

        $caps = $this->wifi->capabilities($settings, (int) $table['restaurant_id'], (int) $table['branch_id']);
        $eligibility = $this->wifi->eligibility((int) $table['restaurant_id'], (int) $table['branch_id'], $settings);

        // Reuse an already-authorised session for this browser tab.
        $existingRef = session('wifi_ref_' . (int) $table['branch_id']);
        if ($existingRef) {
            $existing = $this->wifi->sessionByRef((int) $table['restaurant_id'], (int) $table['branch_id'], $existingRef);
            if ($existing && $existing['status'] === 'active') {
                return redirect()->to(base_url('wifi/table/' . $token . '/session/' . $existingRef));
            }
        }

        return view('public/wifi_portal', [
            'table'       => $table,
            'settings'    => $settings,
            'caps'        => $caps,
            'eligibility' => $eligibility,
            'token'       => $token,
            'error'       => session()->getFlashdata('wifi_error'),
        ]);
    }

    public function authenticate($token)
    {
        $table = $this->tables->resolve((string) $token);
        if (!$table) {
            return redirect()->to(base_url('menu/table/' . $token));
        }

        $rid = (int) $table['restaurant_id'];
        $bid = (int) $table['branch_id'];

        if (!$this->plans->enabled($rid)) {
            return redirect()->to(base_url('wifi/table/' . $token))->with('wifi_error', 'Guest Wi-Fi is not available.');
        }

        $settings = $this->wifi->settings($rid, $bid);
        $caps     = $this->wifi->capabilities($settings, $rid, $bid);

        if (!$caps->supports(WifiCapability::AUTHENTICATE)) {
            return redirect()->to(base_url('wifi/table/' . $token))->with('wifi_error', 'This network handles sign-in in its own portal. Please use the network sign-in page.');
        }

        if (!$this->request->getPost('consent')) {
            return redirect()->to(base_url('wifi/table/' . $token))->with('wifi_error', 'Please accept the terms and privacy notice to continue.');
        }

        $eligibility = $this->wifi->eligibility($rid, $bid, $settings);
        if (!$eligibility['allowed']) {
            return redirect()->to(base_url('wifi/table/' . $token))->with('wifi_error', $eligibility['reason']);
        }

        $authType   = (string) ($settings['auth_type'] ?? 'voucher');
        $voucherId  = null;
        $voucherCode = trim((string) $this->request->getPost('voucher_code'));

        if (in_array($authType, ['voucher', 'radius'], true)) {
            $check = $this->vouchers->validate($voucherCode, $rid, $bid);
            if (!$check['ok']) {
                return redirect()->to(base_url('wifi/table/' . $token))->with('wifi_error', $check['reason']);
            }
            $voucherId = (int) $check['voucher']['id'];
        }

        $request = new GuestAuthRequest(
            $rid,
            $bid,
            '',
            null,
            $this->request->getIPAddress(),
            null,
            trim((string) $this->request->getPost('guest_name')) ?: null,
            trim((string) $this->request->getPost('guest_phone')) ?: null,
            $voucherCode ?: null,
            (int) ($settings['session_duration_min'] ?? 60),
            ['table_id' => (int) $table['id'], 'source' => 'table_qr'],
        );

        $result = $this->wifi->startSession($rid, $bid, $settings, $request, $voucherId);
        if (!$result['ok'] || empty($result['session'])) {
            return redirect()->to(base_url('wifi/table/' . $token))->with('wifi_error', $result['message']);
        }

        $ref = (string) $result['session']['session_ref'];
        session()->set('wifi_ref_' . $bid, $ref);

        return redirect()->to(base_url('wifi/table/' . $token . '/session/' . $ref));
    }

    public function sessionPage($token, $ref)
    {
        $table = $this->tables->resolve((string) $token);
        if (!$table) {
            return view('public/wifi_error', ['message' => 'This QR code is not valid.']);
        }

        $session = $this->wifi->sessionByRef((int) $table['restaurant_id'], (int) $table['branch_id'], (string) $ref);
        if (!$session) {
            return view('public/wifi_error', ['message' => 'Wi-Fi session not found.']);
        }

        $settings = $this->wifi->settings((int) $table['restaurant_id'], (int) $table['branch_id']);
        $caps     = $this->wifi->capabilities($settings, (int) $table['restaurant_id'], (int) $table['branch_id']);

        return view('public/wifi_status', [
            'table'    => $table,
            'session'  => $session,
            'settings' => $settings,
            'caps'     => $caps,
            'token'    => $token,
            'ref'      => $ref,
        ]);
    }

    public function status($token, $ref)
    {
        $table = $this->tables->resolve((string) $token);
        if (!$table) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Invalid QR code.']);
        }

        $rid = (int) $table['restaurant_id'];
        $bid = (int) $table['branch_id'];

        $this->wifi->expireDue($bid);
        $session = $this->wifi->sessionByRef($rid, $bid, (string) $ref);
        if (!$session) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Session not found.']);
        }

        $settings = $this->wifi->settings($rid, $bid);
        $health   = $this->cachedHealth($settings, $rid, $bid);

        $remaining = 0;
        if ($session['status'] === 'active' && !empty($session['expires_at'])) {
            $remaining = max(0, strtotime($session['expires_at']) - time());
            if ($remaining === 0) {
                $this->wifi->expireDue($bid);
                $session = $this->wifi->sessionByRef($rid, $bid, (string) $ref) ?? $session;
            }
        }

        $controllerState = $health['status'] ?? 'unsupported';
        $networkNote = $session['status'] === 'active'
            ? ($controllerState === 'down'
                ? 'The Wi-Fi controller is currently unreachable. Your last known session is shown; this is not a confirmed disconnection.'
                : 'Authorised. If your device is not online yet, connect to the Wi-Fi network and complete the network sign-in page if prompted.')
            : 'This session is no longer active. Scan the table QR again or ask staff for a new voucher.';

        return $this->response->setJSON([
            'ok'                => true,
            'status'            => $session['status'],
            'remaining_seconds' => $remaining,
            'expires_at'        => $session['expires_at'],
            'server_time'       => date('c'),
            'controller'        => $health,
            'controller_state'  => $controllerState,
            'network_note'      => $networkNote,
            'poll_seconds'      => (int) config('Wifi')->sessionPollSeconds,
        ]);
    }

    public function disconnect($token, $ref)
    {
        $table = $this->tables->resolve((string) $token);
        if (!$table) {
            return redirect()->to(base_url('menu/table/' . $token));
        }

        $rid = (int) $table['restaurant_id'];
        $bid = (int) $table['branch_id'];
        $session = $this->wifi->sessionByRef($rid, $bid, (string) $ref);
        if (!$session) {
            return redirect()->to(base_url('wifi/table/' . $token))->with('wifi_error', 'Session not found.');
        }

        $result = $this->wifi->disconnect($rid, $bid, $session);
        if (!$result['ok']) {
            return redirect()->to(base_url('wifi/table/' . $token . '/session/' . $ref))->with('wifi_error', $result['message']);
        }

        session()->remove('wifi_ref_' . $bid);
        return redirect()->to(base_url('wifi/table/' . $token))->with('wifi_error', 'Your Wi-Fi session has been closed.');
    }

    /** @return array<string, mixed> */
    private function cachedHealth(array $settings, int $rid, int $bid): array
    {
        $key = 'wifi_portal_health_' . $bid;
        try {
            $cached = cache($key);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // cache unavailable — fall through
        }

        $health = $this->wifi->health($settings, $rid, $bid)->toArray();

        try {
            cache()->save($key, $health, (int) config('Wifi')->healthCacheSeconds);
        } catch (\Throwable $e) {
            // ignore cache write failure
        }

        return $health;
    }
}
