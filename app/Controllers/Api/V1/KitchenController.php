<?php

namespace App\Controllers\API\V1;

class KitchenController extends ApiBaseController
{
    /** GET /api/v1/kitchen/orders — live KOT board for this branch. */
    public function index()
    {
        $db  = \Config\Database::connect();
        $bid = session('branch_id');

        $kots = $db->table('kots k')
            ->select('k.*, o.payment_status, o.order_number, o.order_type, o.status as order_status,
                      o.customer_name, o.notes as order_notes, o.kitchen_notes')
            ->join('orders o', 'o.id = k.order_id', 'left')
            ->where('k.branch_id', $bid)
            ->where('o.restaurant_id', session('restaurant_id'))
            ->whereIn('k.status', ['pending', 'in_progress', 'ready'])
            ->orderBy('k.created_at', 'ASC')
            ->get()->getResultArray();

        foreach ($kots as &$kot) {
            $kot['items'] = $db->table('kot_items ki')
                ->select('ki.*, oi.notes, oi.status as item_status, oi.variant_name')
                ->join('order_items oi', 'oi.id = ki.order_item_id', 'left')
                ->where('ki.kot_id', $kot['id'])
                ->get()->getResultArray();
        }
        unset($kot);

        return $this->ok(['kots' => $kots, 'polling_seconds' => 8]);
    }

    /** POST /api/v1/kitchen/orders/{id}/status {status} */
    public function updateStatus($kotId)
    {
        $body = $this->payload();
        $status = (string) ($body['status'] ?? '');
        if (!in_array($status, ['pending', 'in_progress', 'ready', 'served', 'cancelled'], true)) {
            return $this->fail('invalid_status', 'Invalid KOT status', 422);
        }
        $response = $this->delegate(
            \App\Controllers\Staff\KitchenController::class,
            'updateStatus',
            ['kot_id' => (int) $kotId, 'status' => $status]
        );
        if (!empty($response['success'])) {
            $this->audit('api_kot_status', 'kitchen', (int) $kotId, ['status' => $status]);
            return $this->ok(['status' => $status]);
        }
        return $this->fail('kitchen_update_failed', $response['message'] ?? 'Status update failed', 422);
    }

    /** POST /api/v1/kitchen/items/{id}/status {status} */
    public function updateItem($itemId)
    {
        $body = $this->payload();
        $status = (string) ($body['status'] ?? '');
        if (!in_array($status, ['pending', 'preparing', 'ready', 'served'], true)) {
            return $this->fail('invalid_status', 'Invalid item status', 422);
        }
        $response = $this->delegate(
            \App\Controllers\Staff\KitchenController::class,
            'itemStatus',
            ['item_id' => (int) $itemId, 'status' => $status]
        );
        if (!empty($response['success'])) {
            return $this->ok(['status' => $status, 'kot_auto_ready' => $response['kot_auto_ready'] ?? false]);
        }
        return $this->fail('kitchen_update_failed', $response['message'] ?? 'Item status update failed', 422);
    }
}
