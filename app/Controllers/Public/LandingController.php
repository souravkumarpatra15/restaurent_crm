<?php

namespace App\Controllers\Public;

use App\Controllers\BaseController;

class LandingController extends BaseController
{
    public function index()
    {
        if (session()->get('user_id')) {
            $role = session()->get('role_slug');

            return redirect()->to(base_url(match ($role) {
                'super_admin'      => 'super/dashboard',
                'restaurant_admin' => 'admin/dashboard',
                'branch_manager'   => 'admin/dashboard',
                'cashier',
                'waiter'           => 'pos',
                'kitchen',
                'kitchen_staff'    => 'pos/kitchen',
                'delivery'         => 'driver',
                default            => 'login',
            }));
        }

        $db = \Config\Database::connect();

        $data['plans'] = $db->table('saas_plans sp')
            ->select('sp.*')
            ->where('sp.is_active', 1)
            ->orderBy('sp.sort_order', 'ASC')
            ->get()
            ->getResultArray();

        // Owner feedback — published, consented answers from real tenants
        $data['testimonials'] = $db->table('feedback_responses fr')
            ->select('fr.rating, fr.comment, fr.display_name, fr.restaurant_name, fr.responded_at')
            ->where('fr.is_published', 1)
            ->where('fr.can_publish', 1)
            ->where('fr.rating >=', 4)
            ->orderBy('fr.published_at', 'DESC')
            ->limit(9)
            ->get()
            ->getResultArray();

        return view('landing', $data);
    }
}