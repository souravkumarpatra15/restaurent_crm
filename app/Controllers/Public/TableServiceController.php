<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Services\Wifi\WifiTableResolver;

/**
 * Waiter / water / bill / feedback requests from the existing table QR.
 * This is additive to ordering and uses the same table token.
 */
class TableServiceController extends BaseController
{
    private const TYPES = ['waiter', 'water', 'bill', 'feedback'];

    public function request($token)
    {
        $table = (new WifiTableResolver())->resolve((string) $token);
        if (!$table) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Invalid QR code.']);
        }

        $type = (string) $this->request->getPost('type');
        if (!in_array($type, self::TYPES, true)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Unknown request type.']);
        }

        $db  = \Config\Database::connect();
        $rid = (int) $table['restaurant_id'];
        $bid = (int) $table['branch_id'];
        $now = date('Y-m-d H:i:s');

        // De-duplicate accidental double taps: one pending request per table/type/5 min.
        if ($type !== 'feedback') {
            $recent = $db->table('table_service_requests')
                ->where('table_id', (int) $table['id'])
                ->where('type', $type)
                ->where('status', 'pending')
                ->where('created_at >=', date('Y-m-d H:i:s', time() - 300))
                ->countAllResults();
            if ($recent > 0) {
                return $this->response->setJSON(['success' => true, 'message' => 'Your request is already with the staff.']);
            }
        }

        $rating  = $type === 'feedback' ? max(1, min(5, (int) $this->request->getPost('rating'))) : null;
        $comment = $type === 'feedback' ? mb_substr(trim((string) $this->request->getPost('comment')), 0, 2000) : null;

        $db->table('table_service_requests')->insert([
            'restaurant_id' => $rid,
            'branch_id'     => $bid,
            'table_id'      => (int) $table['id'],
            'type'          => $type,
            'status'        => $type === 'feedback' ? 'completed' : 'pending',
            'note'          => mb_substr(trim((string) $this->request->getPost('note')), 0, 255) ?: null,
            'rating'        => $rating,
            'comment'       => $comment,
            'requested_at'  => $now,
            'handled_at'    => $type === 'feedback' ? $now : null,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $labels = [
            'waiter'   => 'Waiter requested',
            'water'    => 'Water requested',
            'bill'     => 'Bill requested',
            'feedback' => 'Table feedback received',
        ];

        $staff = $db->table('users u')
            ->select('u.id')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.restaurant_id', $rid)
            ->where('u.is_active', 1)
            ->whereIn('r.slug', ['restaurant_admin', 'branch_manager', 'cashier', 'waiter'])
            ->groupStart()
                ->where('u.branch_id', $bid)
                ->orWhere('u.branch_id IS NULL', null, false)
            ->groupEnd()
            ->get()->getResultArray();

        foreach ($staff as $user) {
            $db->table('notifications')->insert([
                'restaurant_id' => $rid,
                'user_id'       => (int) $user['id'],
                'type'          => 'table_service',
                'title'         => $labels[$type] . ' — Table ' . $table['table_number'],
                'message'       => $type === 'feedback'
                    ? 'Rating ' . $rating . '/5' . ($comment ? ': ' . mb_substr($comment, 0, 160) : '')
                    : (trim((string) $this->request->getPost('note')) ?: 'Guest tapped the ' . $type . ' button.'),
                'data_json'     => json_encode(['table_id' => (int) $table['id'], 'type' => $type, 'branch_id' => $bid]),
                'is_read'       => 0,
                'created_at'    => $now,
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => $type === 'feedback'
                ? 'Thank you for your feedback.'
                : 'Staff have been notified. Someone will be with you shortly.',
        ]);
    }
}
