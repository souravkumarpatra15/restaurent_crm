<?php

namespace App\Models;

use CodeIgniter\Model;

class PlanModel extends Model
{
    protected $table      = 'saas_plans';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $allowedFields = [
        'name', 'slug', 'price_monthly', 'price_yearly',
        'max_branches', 'max_users', 'max_menu_items', 'max_tables',
        'allow_thermal_print', 'allow_kot_print', 'allow_kitchen_display',
        'allow_staff_mgmt', 'allow_advanced_billing', 'allow_upi_qr',
        'allow_online_ordering', 'allow_loyalty', 'allow_reports_advanced',
        'allow_api_access', 'allow_whitelabel', 'allow_custom_domain',
        'features_json', 'is_active', 'sort_order',
    ];
}