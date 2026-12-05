<?php

namespace Config;

/**
 * REST API for the independent DinoviX native Android app.
 *
 * This file is appended to Routing::$routeFiles; existing web routes in
 * Routes.php are NOT modified. Every protected route names the exact role
 * slug allowed to use it, and ApiAuthFilter re-checks the role against the
 * database on every request.
 *
 * Consistent response envelope:
 *   success  -> {"success":true,"data":{...}}
 *   failure  -> {"success":false,"error":"code","message":"..."}
 */

// Public: obtain / rotate tokens.
$routes->post('api/v1/auth/login', 'API\V1\AuthController::login');
$routes->post('api/v1/auth/refresh', 'API\V1\AuthController::refresh');
$routes->get('api/v1/health', static fn () => service('response')->setJSON([
    'success' => true,
    'data'    => ['status' => 'ok', 'time' => date(DATE_ATOM)],
]));

// Any authenticated staff member (needed to render Access Denied gracefully).
$routes->get('api/v1/auth/me', 'API\V1\AuthController::me', ['filter' => 'api_v1']);
$routes->post('api/v1/auth/logout', 'API\V1\AuthController::logout', ['filter' => 'api_v1']);

// Shared dashboards (no admin/owner surface — those stay on the web).
$routes->get('api/v1/dashboard', 'API\V1\DashboardController::index', ['filter' => 'api_v1:cashier,kitchen']);
$routes->get('api/v1/branches/current', 'API\V1\DashboardController::currentBranch', ['filter' => 'api_v1:cashier,kitchen']);

// Cashier / mobile POS. Reuses the web POS business logic verbatim.
$routes->get('api/v1/categories', 'API\V1\ProductController::categories', ['filter' => 'api_v1:cashier']);
$routes->get('api/v1/products', 'API\V1\ProductController::index', ['filter' => 'api_v1:cashier']);
$routes->get('api/v1/tables', 'API\V1\CashierController::tables', ['filter' => 'api_v1:cashier']);
$routes->get('api/v1/customers', 'API\V1\CashierController::customers', ['filter' => 'api_v1:cashier']);
$routes->get('api/v1/orders', 'API\V1\OrderController::index', ['filter' => 'api_v1:cashier']);
$routes->post('api/v1/orders', 'API\V1\CashierController::createOrder', ['filter' => 'api_v1:cashier']);
$routes->get('api/v1/orders/(:num)', 'API\V1\OrderController::show/$1', ['filter' => 'api_v1:cashier']);
$routes->post('api/v1/orders/(:num)/payment', 'API\V1\CashierController::payment/$1', ['filter' => 'api_v1:cashier']);
$routes->get('api/v1/orders/(:num)/receipt', 'API\V1\CashierController::receipt/$1', ['filter' => 'api_v1:cashier']);

// Kitchen display.
$routes->get('api/v1/kitchen/orders', 'API\V1\KitchenController::index', ['filter' => 'api_v1:kitchen']);
$routes->post('api/v1/kitchen/orders/(:num)/status', 'API\V1\KitchenController::updateStatus/$1', ['filter' => 'api_v1:kitchen']);
$routes->post('api/v1/kitchen/items/(:num)/status', 'API\V1\KitchenController::updateItem/$1', ['filter' => 'api_v1:kitchen']);

// Water. The audited backend has NO water module — these endpoints return a
// documented 501 instead of inventing a workflow. See docs/WATER_WORKFLOW.md.
$routes->get('api/v1/water/orders', 'API\V1\WaterController::index', ['filter' => 'api_v1:water']);
$routes->patch('api/v1/water/orders/(:num)/status', 'API\V1\WaterController::updateStatus/$1', ['filter' => 'api_v1:water']);

// DinoviX Edge Connector — outbound-only, revocable connector credentials.
// No staff bearer token, no public router management port.
$routes->post('api/v1/wifi/connector/heartbeat', 'API\V1\WifiConnectorController::heartbeat');
$routes->get('api/v1/wifi/connector/commands',   'API\V1\WifiConnectorController::commands');
$routes->post('api/v1/wifi/connector/ack',       'API\V1\WifiConnectorController::acknowledge');
$routes->post('api/v1/wifi/connector/events',    'API\V1\WifiConnectorController::event');
