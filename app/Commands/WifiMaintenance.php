<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Libraries\Wifi\WifiCapability;
use App\Services\Wifi\WifiSessionService;
use App\Services\Wifi\WifiSettingsService;

/**
 * Guest Wi-Fi maintenance: expire sessions that reached their duration and,
 * optionally, reconcile local state against reachable controllers.
 *
 * Usage:
 *   php spark wifi:maintenance
 *   php spark wifi:maintenance --reconcile
 *   php spark wifi:maintenance --branch=3
 */
class WifiMaintenance extends BaseCommand
{
    protected $group       = 'Wi-Fi';
    protected $name        = 'wifi:maintenance';
    protected $description = 'Expire due guest Wi-Fi sessions and optionally reconcile with controllers';
    protected $usage       = 'wifi:maintenance [--reconcile] [--branch=ID]';
    protected $arguments   = [];
    protected $options     = [
        'reconcile' => 'Also reconcile active sessions with each reachable controller',
        'branch'    => 'Limit to one branch ID',
    ];

    public function run(array $params)
    {
        $wifi     = new WifiSessionService();
        $settings = new WifiSettingsService();
        $db       = \Config\Database::connect();

        $branchId = CLI::getOption('branch') !== null ? (int) CLI::getOption('branch') : null;
        $reconcile = CLI::getOption('reconcile') !== null;

        CLI::write('Guest Wi-Fi maintenance', 'green');
        CLI::write('=====================', 'green');

        $expired = $wifi->expireDue($branchId);
        CLI::write("Expired {$expired} due session(s).", 'cyan');

        if (!$reconcile) {
            CLI::write('Skipping controller reconciliation (pass --reconcile to enable).', 'yellow');
            return;
        }

        $builder = $db->table('wifi_settings')
            ->select('restaurant_id, branch_id')
            ->where('is_enabled', 1);
        if ($branchId !== null) {
            $builder->where('branch_id', $branchId);
        }
        $branches = $builder->get()->getResultArray();

        $ok = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($branches as $row) {
            $rid = (int) $row['restaurant_id'];
            $bid = (int) $row['branch_id'];
            $branchSettings = $settings->get($rid, $bid);

            try {
                $caps = $wifi->capabilities($branchSettings, $rid, $bid);
                if (!$caps->supports(WifiCapability::ACTIVE_SESSIONS) || !$caps->controllerIntegration) {
                    $skipped++;
                    CLI::write("  - Branch {$bid}: provider does not expose active sessions; skipped.", 'yellow');
                    continue;
                }

                $result = $wifi->reconcile($rid, $bid);
                if ($result['ok']) {
                    $ok++;
                    CLI::write("  ✓ Branch {$bid}: {$result['updated']} updated, {$result['closed']} closed.", 'green');
                } else {
                    $failed++;
                    CLI::write("  ! Branch {$bid}: {$result['message']}", 'yellow');
                }
            } catch (\Throwable $e) {
                $failed++;
                CLI::error("  ✗ Branch {$bid}: {$e->getMessage()}");
            }
        }

        CLI::newLine();
        CLI::write("Reconciled {$ok} branch(es), skipped {$skipped}, failed {$failed}.", 'cyan');
    }
}
