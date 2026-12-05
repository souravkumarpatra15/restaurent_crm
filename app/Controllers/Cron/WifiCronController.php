<?php

namespace App\Controllers\Cron;

use App\Controllers\BaseController;
use App\Services\Wifi\WifiSessionService;

/**
 * Protected HTTP fallback for hosts without cron/CLI.
 *
 * Requires the secret configured in .env as `wifi.cron_secret`. If it is not
 * configured the endpoint refuses to run, so it can never be an open trigger.
 */
class WifiCronController extends BaseController
{
    public function run()
    {
        $expected = (string) (env('wifi.cron_secret') ?: '');
        if ($expected === '') {
            return $this->response->setStatusCode(503)->setJSON([
                'success' => false,
                'message' => 'Wi-Fi cron is not configured. Set wifi.cron_secret in .env.',
            ]);
        }

        $provided = (string) ($this->request->getHeaderLine('X-Cron-Secret') ?: $this->request->getGet('secret'));
        if ($provided === '' || !hash_equals($expected, $provided)) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Unauthorized.',
            ]);
        }

        $wifi     = new WifiSessionService();
        $expired  = $wifi->expireDue();
        $branches = \Config\Database::connect()->table('wifi_settings')
            ->select('restaurant_id, branch_id')
            ->where('is_enabled', 1)
            ->limit(50)
            ->get()->getResultArray();

        $reconciled = 0;
        $unavailable = 0;
        foreach ($branches as $row) {
            try {
                $result = $wifi->reconcile((int) $row['restaurant_id'], (int) $row['branch_id']);
                if ($result['ok']) {
                    $reconciled++;
                } else {
                    $unavailable++;
                }
            } catch (\Throwable $e) {
                $unavailable++;
                log_message('warning', 'Wi-Fi cron reconcile failed for branch ' . $row['branch_id'] . ': ' . $e->getMessage());
            }
        }

        return $this->response->setJSON([
            'success'    => true,
            'expired'    => $expired,
            'reconciled' => $reconciled,
            'unavailable'=> $unavailable,
            'ran_at'     => date('c'),
        ]);
    }
}
