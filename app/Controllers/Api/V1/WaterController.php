<?php

namespace App\Controllers\API\V1;

/**
 * The audited DinoviX backend has no water module: no role, no table, no
 * service and no workflow exists. These endpoints return a documented,
 * machine-readable "unavailable" response instead of inventing data.
 *
 * See DinoviX-Android/docs/WATER_WORKFLOW.md for the proposed backend work.
 */
class WaterController extends ApiBaseController
{
    private function unavailable()
    {
        return $this->fail(
            'water_module_unavailable',
            'Water orders are not enabled on this DinoviX server. Ask your administrator to enable the water module.',
            501,
            ['data' => ['supported' => false, 'module' => 'water']]
        );
    }

    public function index()
    {
        return $this->unavailable();
    }

    public function updateStatus($orderId = null)
    {
        return $this->unavailable();
    }
}
