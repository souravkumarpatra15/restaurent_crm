<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\MenuModel;

class CustomerMenuController extends BaseController
{
    // ── Load table + restaurant data from QR token ────────────
    private function getTableByToken(string $token): ?array
    {
        $db = \Config\Database::connect();
        return $db->table('tables t')
            ->select('t.id, t.table_number, t.capacity, t.status, t.branch_id, t.qr_token,
                      b.name as branch_name, b.restaurant_id, b.billing_prefix, b.billing_counter,
                      b.kot_prefix, b.kot_counter,
                      r.name as restaurant_name, r.logo, r.currency_symbol, r.theme_color,
                      r.tax_type, r.default_tax_percent, r.service_charge_percent,
                      r.receipt_header, p.allow_online_ordering, p.allow_guest_wifi, p.allow_whitelabel')
            ->join('branches b', 'b.id = t.branch_id', 'left')
            ->join('restaurants r', 'r.id = b.restaurant_id', 'left')
            ->join('saas_plans p', 'p.id = r.plan_id', 'left')
            ->where('t.qr_token', $token)
            ->get()->getRowArray();
    }

    // ── Menu page (customer scans QR) ────────────────────────
    public function index($token)
    {
        $table = $this->getTableByToken($token);
        if (!$table) {
            return view('public/menu_error', ['message' => 'Invalid or expired QR code. Please ask staff for help.']);
        }

        // Plan gate: online ordering is a paid feature (Starter plans)
        if (!$table['allow_online_ordering']) {
            return view('public/menu_error', ['message' => 'Online ordering is currently unavailable for this restaurant. Please place your order at the counter.']);
        }

        $db  = \Config\Database::connect();
        $rid = $table['restaurant_id'];

        $categories = $db->table('menu_categories')
            ->where('restaurant_id', $rid)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();

        foreach ($categories as &$cat) {
            $cat['items'] = $db->table('menu_items')
                ->where('restaurant_id', $rid)
                ->where('category_id', $cat['id'])
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        }
        $categories = array_values(array_filter($categories, fn($c) => !empty($c['items'])));

        // Available variants + addon groups per item, so customers can
        // customize before adding to the cart
        $itemIds = [];
        foreach ($categories as $cat) foreach ($cat['items'] as $it) $itemIds[] = $it['id'];

        $cfg = [];
        if ($itemIds) {
            $inItems = implode(',', array_map('intval', $itemIds));

            $variants = $db->table('menu_variants')
                ->whereIn('menu_item_id', $itemIds)->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
            foreach ($variants as $v) {
                $cfg[$v['menu_item_id']]['variants'][] = [
                    'id'    => (int)$v['id'],
                    'name'  => $v['name'],
                    'price' => (float)$v['price'],
                ];
            }

            $groupLinks = $db->table('menu_item_addon_groups iag')
                ->select('iag.menu_item_id, g.id, g.name, g.selection_type, g.is_required, g.min_selection')
                ->join('menu_addon_groups g', 'g.id = iag.addon_group_id')
                ->whereIn('iag.menu_item_id', $itemIds)
                ->get()->getResultArray();

            $groupIds = array_map(fn($g) => (int)$g['id'], $groupLinks);
            $addons   = [];
            if ($groupIds) {
                $rows = $db->table('menu_addons')
                    ->whereIn('addon_group_id', $groupIds)->where('is_active', 1)
                    ->orderBy('id', 'ASC')
                    ->get()->getResultArray();
                foreach ($rows as $a) {
                    $addons[$a['addon_group_id']][] = [
                        'id'    => (int)$a['id'],
                        'name'  => $a['name'],
                        'price' => (float)$a['price'],
                    ];
                }
            }
            foreach ($groupLinks as $gl) {
                $groupId = (int)$gl['id'];
                if (empty($addons[$groupId])) continue; // skip empty groups
                $cfg[$gl['menu_item_id']]['groups'][] = [
                    'id'         => $groupId,
                    'name'       => $gl['name'],
                    'required'   => (int)$gl['is_required'] === 1,
                    'single'     => $gl['selection_type'] === 'single',
                    'min'        => (int)$gl['min_selection'],
                    'addons'     => $addons[$groupId],
                ];
            }
        }

        return view('public/menu', [
            'table'       => $table,
            'categories'  => $categories,
            'cfg'         => $cfg,
            'wifiEnabled' => $this->wifiEnabled($table),
        ]);
    }

    /** True only when the plan sells Wi-Fi and the branch switched it on. */
    private function wifiEnabled(array $table): bool
    {
        if (empty($table['allow_guest_wifi'])) {
            return false;
        }

        $row = \Config\Database::connect()->table('wifi_settings')
            ->select('is_enabled')
            ->where('restaurant_id', (int) $table['restaurant_id'])
            ->where('branch_id', (int) $table['branch_id'])
            ->get()->getRowArray();

        return (int) ($row['is_enabled'] ?? 0) === 1;
    }

    // ── Place order from customer ─────────────────────────────
    public function placeOrder($token)
    {
        $table = $this->getTableByToken($token);
        if (!$table) {
            return $this->response->setJSON(['success' => false, 'message' => 'Invalid QR code']);
        }
        // Plan gate: online ordering is a paid feature (Starter plans)
        if (!$table['allow_online_ordering']) {
            return $this->response->setJSON(['success' => false, 'message' => 'Online ordering is unavailable for this restaurant']);
        }

        $items = json_decode($this->request->getPost('items'), true);
        if (empty($items)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Your cart is empty']);
        }

        $db  = \Config\Database::connect();
        $rid = $table['restaurant_id'];
        $bid = $table['branch_id'];

        // Get restaurant config
        $restaurant = $db->table('restaurants')->where('id', $rid)->get()->getRowArray();
        if (!$restaurant) {
            return $this->response->setJSON(['success' => false, 'message' => 'Restaurant not found']);
        }

        // Get a system user for this branch (required for orders.user_id NOT NULL)
        $sysUser = $db->table('users')
            ->where('restaurant_id', $rid)
            ->where('branch_id', $bid)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()->getRowArray();
        if (!$sysUser) {
            $sysUser = $db->table('users')
                ->where('restaurant_id', $rid)
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->get()->getRowArray();
        }
        // Never attach a foreign restaurant's user to the order — if the restaurant
        // has no active staff user, jump to the owner account (restaurant's first user)
        $userId = $sysUser['id']
            ?? ($db->table('users')->where('restaurant_id', $rid)->orderBy('id', 'ASC')->get()->getRowArray()['id'] ?? null);

        if (!$userId) {
            return $this->response->setJSON(['success' => false, 'message' => 'This restaurant is not accepting orders right now']);
        }

        // Build item details — tenant guard: only menu items of THIS restaurant
        $orderModel = new OrderModel();
        $menuModel  = new MenuModel();

        $itemDetails = [];
        foreach ($items as $item) {
            $menuItem = $orderModel->db->table('menu_items')
                ->where('id', (int)$item['id'])
                ->where('restaurant_id', $rid)
                ->where('is_active', 1)
                ->get()->getRowArray();
            if (!$menuItem) continue;

            $qty      = max(1, (int)($item['qty'] ?? 1));
            $price    = (float)$menuItem['base_price'];
            $variantId = 0;
            $variantName = null;

            // Variant: must actually belong to this menu item
            if (!empty($item['variant_id'])) {
                $variant = $db->table('menu_variants')
                    ->where('id', (int)$item['variant_id'])
                    ->where('menu_item_id', $menuItem['id'])
                    ->where('is_active', 1)
                    ->get()->getRowArray();
                if ($variant) {
                    // variant price INCLUDES the base (it is the absolute price)
                    $price       = (float)$variant['price'];
                    $variantId   = (int)$variant['id'];
                    $variantName = $variant['name'];
                }
            }

            // Add-ons: must belong to groups attached to THIS item, and the
            // selected price is charged once per piece of the item
            $addonRows = [];
            if (!empty($item['addons']) && is_array($item['addons'])) {
                $addonIds = array_map('intval', $item['addons']);
                $rows = $db->table('menu_addons a')
                    ->select('a.id, a.name, a.price')
                    ->join('menu_item_addon_groups iag', 'iag.addon_group_id = a.addon_group_id')
                    ->where('iag.menu_item_id', $menuItem['id'])
                    ->whereIn('a.id', $addonIds)
                    ->where('a.is_active', 1)
                    ->get()->getResultArray();
                $seen = [];
                foreach ($rows as $a) {
                    if (isset($seen[$a['id']])) continue; // dedupe
                    $seen[$a['id']] = true;
                    $addonRows[] = $a;
                    $price += (float)$a['price'];
                }
            }

            $itemDetails[] = [
                'menu_item_id' => $menuItem['id'],
                'variant_id'   => $variantId ?: null,
                'name'         => $menuItem['name'] . ($variantName ? ' (' . $variantName . ')' : ''),
                'variant_name' => $variantName,
                'quantity'     => $qty,
                'unit_price'   => $price,
                'tax_percent'  => $menuItem['tax_percent'],
                'cess_percent' => (float)($menuItem['cess_percent'] ?? 0),
                'notes'        => $item['note'] ?? '',
                'addons'       => $addonRows,
            ];
        }

        if (empty($itemDetails)) {
            return $this->response->setJSON(['success' => false, 'message' => 'No valid items found']);
        }

        // Calculate totals
        $totals = $orderModel->calculateTotals($itemDetails, $restaurant, null, 0, false);

        $db->transStart();

        // Generate order number — atomic read-and-increment
        $branch = $db->table('branches')->where('id', $bid)->get()->getRowArray();
        $prefix = $branch['billing_prefix'] ?: 'ORD';
        $db->query('UPDATE branches SET billing_counter = LAST_INSERT_ID(billing_counter) + 1 WHERE id = ?', [$bid]);
        $counter = (int)$db->query('SELECT LAST_INSERT_ID() AS n')->getRowArray()['n'];
        $orderNumber = $prefix . str_pad($counter, 5, '0', STR_PAD_LEFT);

        // Estimate prep time (5 min base + 3 min per item)
        $totalItems  = array_sum(array_column($itemDetails, 'quantity'));
        $estMins     = 5 + ($totalItems * 3);

        // Insert order
        $orderId = $db->table('orders')->insert([
            'restaurant_id'   => $rid,
            'branch_id'       => $bid,
            'table_id'        => $table['id'],
            'user_id'         => $userId,
            'order_number'    => $orderNumber,
            'order_type'      => 'dine_in',
            'source'          => 'qr_customer',
            'status'          => 'pending',
            'customer_name'   => $this->request->getPost('customer_name') ?: 'Table ' . $table['table_number'],
            'customer_phone'  => $this->request->getPost('customer_phone') ?: null,
            'no_of_guests'    => (int)($this->request->getPost('guests') ?? 1),
            'subtotal'        => $totals['subtotal'],
            'discount_amount' => 0,
            'tax_amount'      => $totals['tax_amount'],
            'igst_amount'     => $totals['igst_amount'],
            'cgst_amount'     => $totals['cgst_amount'],
            'sgst_amount'     => $totals['sgst_amount'],
            'cess_amount'     => $totals['cess_amount'],
            'packing_charge'  => $totals['packing_charge'],
            'total_amount'    => $totals['total_amount'],
            'payment_status'  => 'unpaid',
            'estimated_mins'  => $estMins,
            'notes'           => $this->request->getPost('notes') ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $orderId = $db->insertID();

        // Insert order items
        foreach ($totals['items'] as $item) {
            $db->table('order_items')->insert([
                'order_id'     => $orderId,
                'menu_item_id' => $item['menu_item_id'],
                'variant_id'   => $item['variant_id'],
                'name'         => $item['name'],
                'quantity'     => $item['quantity'],
                'unit_price'   => $item['unit_price'],
                'tax_percent'  => $item['tax_percent'],
                'tax_amount'   => $item['tax_amount'],
                'total_price'  => $item['total_price'],
                'notes'        => $item['notes'],
                'status'       => 'pending',
            ]);
            $orderItemId = $db->insertID();

            // Add-ons: also stored on the item so KOT/bill show them
            foreach ($item['addons'] as $addon) {
                $db->table('order_item_addons')->insert([
                    'order_item_id' => $orderItemId,
                    'addon_id'      => $addon['id'],
                    'name'          => $addon['name'],
                    'price'         => $addon['price'],
                ]);
            }
        }

        // Mark table occupied
        $db->table('tables')->where('id', $table['id'])->update([
            'status'       => 'occupied',
            'booked_name'  => null,
            'booked_phone' => null,
            'booked_for'   => null,
        ]);

        // Inventory: deduct recipe ingredients for the QR order
        \App\Libraries\RecipeEngine::deduct(
            $db, (int)$table['restaurant_id'], (int)$table['branch_id'],
            $itemDetails, 0, (int)$orderId
        );

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON(['success' => false, 'message' => 'Failed to place order. Please try again.']);
        }

        // Real notifications for the restaurant's admin/manager users
        // (the POS bell previously never got anything to show)
        $notifyUsers = $db->table('users u')
            ->join('roles r', 'r.id = u.role_id')
            ->select('u.id')
            ->where('u.restaurant_id', $rid)
            ->where('u.is_active', 1)
            ->whereIn('r.slug', ['restaurant_admin', 'branch_manager'])
            ->get()->getResultArray();
        foreach ($notifyUsers as $nu) {
            $db->table('notifications')->insert([
                'restaurant_id' => $rid,
                'user_id'       => $nu['id'],
                'type'          => 'new_order',
                'title'         => 'New QR order #' . $orderNumber,
                'message'       => 'Table ' . ($table['table_number'] ?? '-') . ' placed an order of ' .
                    $restaurant['currency_symbol'] . number_format((float)$totals['total_amount'], 2) .
                    ' — confirm it in the POS screen.',
                'data_json'     => json_encode(['order_id' => $orderId]),
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->response->setJSON([
            'success'      => true,
            'order_id'     => $orderId,
            'order_number' => $orderNumber,
            'total'        => $totals['total_amount'],
            'est_mins'     => $estMins,
            'redirect'     => base_url('menu/table/' . $token . '/status/' . $orderId),
        ]);
    }

    // ── Customer order status page ────────────────────────────
    public function orderStatus($token, $orderId)
    {
        $table = $this->getTableByToken($token);
        if (!$table) return view('public/menu_error', ['message' => 'Invalid QR code.']);

        $db    = \Config\Database::connect();
        $order = $db->table('orders o')
            ->select('o.id, o.order_number, o.restaurant_id, o.status, o.payment_status, o.total_amount,
                      o.balance_amount, o.customer_name, o.estimated_mins, o.created_at, o.source')
            ->where('o.id', $orderId)
            ->where('o.table_id', $table['id'])
            ->get()->getRowArray();

        if (!$order) return view('public/menu_error', ['message' => 'Order not found.']);

        $items = $db->table('order_items')
            ->select("name, quantity, unit_price, total_price, notes, COALESCE(status, 'pending') AS status")
            ->where('order_id', $orderId)
            ->where("COALESCE(status, '') !=", 'cancelled')
            ->get()->getResultArray();

        [$upiEnabled, $payUrl] = $this->payContext($db, $order, $token);

        return view('public/order_status', [
            'table'      => $table,
            'order'      => $order,
            'items'      => $items,
            'token'      => $token,
            'upiEnabled' => $upiEnabled,
            'payUrl'     => $payUrl,
        ]);
    }

    // ── Customer taps "Pay by UPI" on their dine-in status page ──
    public function orderPay($token, $orderId)
    {
        $table = $this->getTableByToken($token);
        if (!$table) return view('public/menu_error', ['message' => 'Invalid QR code.']);

        $db = \Config\Database::connect();

        $order = $db->table('orders')
            ->where('id', (int)$orderId)
            ->where('table_id', $table['id'])
            ->get()->getRowArray();
        if (!$order) return view('public/menu_error', ['message' => 'Order not found.']);

        if ($order['payment_status'] === 'paid' || in_array($order['status'], ['completed', 'cancelled'], true)) {
            return redirect()->to(base_url('menu/table/' . $token . '/status/' . $orderId));
        }

        $res = \App\Libraries\UpiAttempts::create($db, $order, 0, 'customer_qr');
        if (!$res['ok']) {
            // An attempt may already hold the amount — resume that screen
            $open = $db->query(
                "SELECT attempt_ref FROM payments
                  WHERE order_id = ? AND verify_status = 'pending'
                  ORDER BY id DESC LIMIT 1",
                [$order['id']]
            )->getRowArray();
            if ($open) {
                return redirect()->to(base_url('upi/pay/' . $open['attempt_ref']));
            }
            return redirect()->to(base_url('menu/table/' . $token . '/status/' . $orderId));
        }

        return redirect()->to(base_url('upi/pay/' . $res['ref']));
    }

    /**
     * Payment call-to-action context for customer pages: can they pay by
     * UPI right now, and where does the button lead?
     * Returns [bool enabled, string url].
     */
    private function payContext($db, array $order, string $token): array
    {
        if ($order['payment_status'] === 'paid'
            || in_array($order['status'] ?? '', ['completed', 'cancelled'], true)) {
            return [false, ''];
        }
        $r2 = $db->table('restaurants')
            ->select('upi_enabled, upi_vpa')
            ->where('id', (int)$order['restaurant_id'])
            ->get()->getRowArray();
        $enabled = $r2 && (int)$r2['upi_enabled'] === 1 && !empty($r2['upi_vpa']);
        return $enabled ? [true, base_url('menu/table/' . $token . '/pay/' . $order['id'])] : [false, ''];
    }

    // ── AJAX: poll order status (called by customer status page) ─
    public function pollStatus($token, $orderId)
    {
        $table = $this->getTableByToken($token);
        if (!$table) return $this->response->setJSON(['error' => true]);

        $db    = \Config\Database::connect();
        $order = $db->table('orders')
            ->select('id, restaurant_id, status, payment_status, total_amount, balance_amount, estimated_mins, created_at')
            ->where('id', $orderId)
            ->where('table_id', $table['id'])
            ->get()->getRowArray();

        if (!$order) return $this->response->setJSON(['error' => true]);

        $items = $db->table('order_items')
            ->select('name, variant_name, quantity, status')
            ->where('order_id', $orderId)
            ->where('status !=', 'cancelled')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
        $progress = \App\Libraries\OrderTrack::itemProgress($items);

        [$upiEnabled, $payUrl] = $this->payContext($db, $order, $token);

        // Database clock, not PHP time() — the two differ (PHP UTC vs MySQL
        // IST) and the ETA would read hours off
        $elapsedMins = (int)$db->query(
            "SELECT TIMESTAMPDIFF(MINUTE, ?, NOW()) AS m", [$order['created_at']]
        )->getRowArray()['m'];
        $estMins     = (int)($order['estimated_mins'] ?? 15);
        $remainMins  = max(0, $estMins - $elapsedMins);

        $labels = [
            'pending'    => ['label' => 'Order Received', 'msg' => 'Staff will confirm your order shortly', 'step' => 1, 'icon' => '📋'],
            'confirmed'  => ['label' => 'Confirmed!',     'msg' => 'Kitchen is preparing your food',       'step' => 2, 'icon' => '✅'],
            'preparing'  => ['label' => 'In Kitchen',     'msg' => 'Your food is being prepared',          'step' => 3, 'icon' => '👨‍🍳'],
            'ready'      => ['label' => 'Ready!',          'msg' => 'Your order is ready. Enjoy! 🎉',       'step' => 4, 'icon' => '🍽'],
            'served'     => ['label' => 'Served',          'msg' => 'Enjoy your meal! 😋',                  'step' => 4, 'icon' => '😋'],
            'completed'  => ['label' => 'Completed',       'msg' => 'Thank you for dining with us!',        'step' => 4, 'icon' => '⭐'],
        ];

        $info = $labels[$order['status']] ?? $labels['pending'];

        return $this->response->setJSON([
            'status'      => $order['status'],
            'step'        => $info['step'],
            'label'       => $info['label'],
            'message'     => $info['msg'],
            'icon'        => $info['icon'],
            'remain_mins' => (int)$remainMins,
            'elapsed_mins'=> (int)$elapsedMins,
            'payment_status' => $order['payment_status'],
            'pay_enabled' => $upiEnabled,
            'pay_url'     => $payUrl,
            'balance'     => (float)($order['balance_amount'] ?? 0),
            'items'       => array_map(fn($i) => [
                'name'    => $i['name'],
                'qty'     => (int)$i['quantity'],
                'variant' => $i['variant_name'],
                'status'  => $i['status'],
            ], $items),
            'progress'    => $progress,
        ]);
    }
}
