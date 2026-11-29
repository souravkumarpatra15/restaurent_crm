<?php

namespace App\Controllers\API\V1;

use App\Models\OrderModel;

class DashboardController extends ApiBaseController
{
    /** GET /api/v1/dashboard — role-aware overview, no admin data. */
    public function index()
    {
        $branchId = session('branch_id');
        $orderModel = new OrderModel();

        if (session('role_slug') === 'kitchen') {
            $db = \Config\Database::connect();
            $rows = $db->table('kots')
                ->select('status, COUNT(*) as count')
                ->where('branch_id', $branchId)
                ->whereIn('status', ['pending', 'in_progress', 'ready'])
                ->groupBy('status')->get()->getResultArray();
            $counts = ['pending' => 0, 'in_progress' => 0, 'ready' => 0];
            foreach ($rows as $row) {
                $counts[$row['status']] = (int) $row['count'];
            }
            return $this->ok([
                'role'  => 'kitchen',
                'kots'  => $counts,
                'today' => [
                    'completed_items' => (int) $db->table('kot_items ki')
                        ->join('kots k', 'k.id = ki.kot_id')
                        ->where('k.branch_id', $branchId)
                        ->where('ki.status', 'ready')
                        ->where('DATE(k.created_at)', date('Y-m-d'))
                        ->countAllResults(),
                ],
            ]);
        }

        $summary = $orderModel->getDailySummary($branchId);
        $result  = $summary['result'] ?: [];
        return $this->ok([
            'role'  => 'cashier',
            'today' => [
                'orders'           => (int) ($result['total_orders'] ?? 0),
                'revenue'          => round((float) ($result['total_revenue'] ?? 0), 2),
                'average_order'    => round((float) ($result['avg_order_value'] ?? 0), 2),
                'discount'         => round((float) ($result['total_discount'] ?? 0), 2),
                'tax'              => round((float) ($result['total_tax'] ?? 0), 2),
            ],
            'active_orders' => count($orderModel->runningOrders($branchId)),
            'by_type'       => $summary['byType'],
            'by_payment'    => $summary['byPayment'],
        ]);
    }

    /** GET /api/v1/branches/current — tenant/branch config for the app. */
    public function currentBranch()
    {
        $db = \Config\Database::connect();
        $branch = $db->table('branches')->where('id', session('branch_id'))
            ->where('restaurant_id', session('restaurant_id'))->get()->getRowArray();
        if (!$branch) {
            return $this->fail('branch_not_found', 'Branch not found', 404);
        }
        $restaurant = $db->table('restaurants r')
            ->select('r.id, r.name, r.currency, r.currency_symbol, r.timezone, r.theme_color,
                      r.tax_type, r.tax_mode, r.default_tax_percent, r.service_charge_percent,
                      r.packaging_charge, p.allow_thermal_print, p.allow_kot_print,
                      p.allow_kitchen_display, p.allow_upi_qr, p.allow_advanced_billing')
            ->join('saas_plans p', 'p.id = r.plan_id', 'left')
            ->where('r.id', $branch['restaurant_id'])->get()->getRowArray();

        return $this->ok([
            'branch' => [
                'id'        => (int) $branch['id'],
                'name'      => $branch['name'],
                'code'      => $branch['code'],
                'has_dine_in'   => (bool) $branch['has_dine_in'],
                'has_takeaway'  => (bool) $branch['has_takeaway'],
                'has_delivery'  => (bool) $branch['has_delivery'],
                'printer_type'  => $branch['printer_type'],
            ],
            'restaurant' => $restaurant ?: [],
        ]);
    }
}
