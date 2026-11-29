<?php

namespace App\Controllers\API\V1;

use App\Models\OrderModel;

class OrderController extends ApiBaseController
{
    /** GET /api/v1/orders?scope=active|history&type=&search=&page=&per_page= */
    public function index()
    {
        $model    = new OrderModel();
        $branchId = session('branch_id');
        $scope    = $this->request->getGet('scope') ?: 'active';
        $type     = $this->request->getGet('type') ?: 'all';
        $search   = trim((string) $this->request->getGet('search'));
        $page     = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage  = min(100, max(1, (int) ($this->request->getGet('per_page') ?? 20)));

        if ($scope === 'active') {
            $rows = $model->runningOrders($branchId, $type, $search);
            return $this->ok(['orders' => $rows, 'scope' => 'active', 'has_more' => false]);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('orders o')
            ->select('o.id, o.order_number, o.order_type, o.status, o.payment_status,
                      o.total_amount, o.paid_amount, o.balance_amount, o.customer_name,
                      o.customer_phone, o.created_at, o.billed_at, t.table_number')
            ->join('tables t', 't.id = o.table_id', 'left')
            ->where('o.branch_id', $branchId)
            ->where('o.restaurant_id', session('restaurant_id'));

        if ($type !== 'all' && $type !== '') {
            $builder->where('o.order_type', $type);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('o.order_number', $search)
                ->orLike('o.customer_name', $search)
                ->orLike('o.customer_phone', $search)
                ->groupEnd();
        }
        $total = (int) (clone $builder)->countAllResults();
        $rows  = $builder->orderBy('o.id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return $this->ok([
            'orders'   => $rows,
            'scope'    => 'history',
            'page'     => $page,
            'per_page' => $perPage,
            'total'    => $total,
            'has_more' => ($page * $perPage) < $total,
        ]);
    }

    /** GET /api/v1/orders/{id} */
    public function show($orderId)
    {
        $order = (new OrderModel())->getOrderWithDetails((int) $orderId);
        if (!$order
            || (int) $order['branch_id'] !== (int) session('branch_id')
            || (int) $order['restaurant_id'] !== (int) session('restaurant_id')) {
            // 404 (not 403) avoids revealing that another tenant's order exists.
            return $this->fail('order_not_found', 'Order not found', 404);
        }
        return $this->ok(['order' => $order]);
    }
}
