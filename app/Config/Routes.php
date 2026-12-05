<?php
namespace Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */

// ── PUBLIC ──────────────────────────────────────────────────
// $routes->get('/',                       'Auth\AuthController::login');
$routes->get('login',                   'Auth\AuthController::login');
$routes->post('login',                  'Auth\AuthController::doLogin');
$routes->get('signup',                  'Auth\SignupController::form');
$routes->post('signup',                 'Auth\SignupController::submit');

// Public payment page (no auth required)
$routes->get('payment/(:segment)',      'Public\PaymentController::index/$1');
$routes->post('payment/(:segment)/checkout', 'Public\PaymentController::checkout/$1');
$routes->get('payment/(:segment)/success',   'Public\PaymentController::success/$1');
$routes->get('payment/(:segment)/cancel',    'Public\PaymentController::cancel/$1');

// Razorpay webhook (no auth, no CSRF)
$routes->post('webhook/razorpay',       'Public\PaymentController::webhook');

// Driver self-signup (public link a restaurant shares) — pending until approved
$routes->get('rider-apply/(:num)',      'Public\RiderApplyController::form/$1');
$routes->post('rider-apply/(:num)',     'Public\RiderApplyController::submit/$1');
$routes->get('logout',                  'Auth\AuthController::logout');
$routes->get('forgot-password',         'Auth\AuthController::forgotPassword');
$routes->post('forgot-password',        'Auth\AuthController::doForgotPassword');
$routes->get('reset-password/(:segment)','Auth\AuthController::resetPassword/$1');
$routes->post('reset-password',         'Auth\AuthController::doResetPassword');
$routes->get('back-to-super',           'Auth\AuthController::backToSuper');

// ── SUPER ADMIN ──────────────────────────────────────────────
$routes->group('super', ['filter' => 'auth:super_admin'], function ($routes) {
    $routes->get('dashboard',                       'Admin\DashboardController::index');

    // Restaurants
    $routes->get('restaurants',                     'Admin\RestaurantController::index');
    $routes->get('restaurants/create',              'Admin\RestaurantController::create');
    $routes->post('restaurants/store',              'Admin\RestaurantController::store');
    $routes->get('restaurants/edit/(:num)',         'Admin\RestaurantController::edit/$1');
    $routes->post('restaurants/update/(:num)',      'Admin\RestaurantController::update/$1');
    $routes->get('restaurants/view/(:num)',         'Admin\RestaurantController::view/$1');
    $routes->post('restaurants/toggle/(:num)',      'Admin\RestaurantController::toggle/$1');
    $routes->post('restaurants/delete/(:num)',      'Admin\RestaurantController::delete/$1');
    $routes->post('restaurants/login-as/(:num)',    'Admin\RestaurantController::loginAs/$1');

    // Plans
    $routes->get('plans',                           'Admin\PlanController::index');
    $routes->get('plans/create',                    'Admin\PlanController::create');
    $routes->post('plans/store',                    'Admin\PlanController::store');
    $routes->get('plans/edit/(:num)',               'Admin\PlanController::edit/$1');
    $routes->post('plans/update/(:num)',            'Admin\PlanController::update/$1');

    // Subscriptions
    $routes->get('subscriptions',                   'Admin\SubscriptionController::index');
    $routes->post('subscriptions/change-plan/(:num)', 'Admin\SubscriptionController::changePlan/$1');
    $routes->post('subscriptions/suspend/(:num)',   'Admin\SubscriptionController::suspend/$1');
    $routes->post('subscriptions/activate/(:num)', 'Admin\SubscriptionController::activate/$1');
    $routes->post('subscriptions/record-payment/(:num)', 'Admin\SubscriptionController::recordPayment/$1');
    $routes->post('subscriptions/generate-link/(:num)',  'Admin\SubscriptionController::generatePaymentLink/$1');
    $routes->get('subscriptions/payments/(:num)',         'Admin\SubscriptionController::payments/$1');

    // Payment Management
    $routes->get('payments',                          'Admin\SubscriptionController::paymentIndex');
    $routes->get('payments/create',                   'Admin\SubscriptionController::paymentCreate');
    $routes->post('payments/store',                   'Admin\SubscriptionController::paymentStore');
    $routes->get('payments/(:num)',                   'Admin\SubscriptionController::paymentView/$1');
    $routes->post('payments/(:num)/send-reminder',    'Admin\SubscriptionController::paymentSendReminder/$1');
    $routes->post('payments/(:num)/extend-due',       'Admin\SubscriptionController::paymentExtendDue/$1');
    $routes->post('payments/(:num)/cancel',           'Admin\SubscriptionController::paymentCancel/$1');
    $routes->post('payments/(:num)/resend-link',      'Admin\SubscriptionController::paymentResendLink/$1');
    $routes->get('payments/export',                   'Admin\SubscriptionController::paymentExport');

    // Reminder Settings
    $routes->get('settings/reminders',                'Admin\SubscriptionController::reminderSettings');
    $routes->post('settings/reminders/save',          'Admin\SubscriptionController::reminderSettingsSave');

    // DinoviX-platform income (delivery fees booked on every driver run)
    $routes->get('fleet-income',                    'Admin\FleetIncomeController::index');

    // Reports
    $routes->get('reports/revenue',                 'Admin\ReportController::revenue');

    // One-click DB migration for hosts without SSH (super admin only)
    $routes->get('migrate',                         'Admin\MigrateController::run');
    $routes->get('reports/subscriptions',           'Admin\ReportController::subscriptions');

    // Settings
    $routes->get('settings',                        'Admin\SettingsController::index');
    $routes->post('settings/save',                  'Admin\SettingsController::save');
    $routes->get('activity-log',                    'Admin\SettingsController::activityLog');

    // Notifications
    $routes->get('notifications',                   'Admin\NotificationController::index');
    $routes->post('notifications/mark-read',        'Admin\NotificationController::markRead');
    $routes->get('notifications/count',             'Admin\NotificationController::count');
    $routes->post('subscriptions/remind/(:num)',    'Admin\SubscriptionController::remind/$1');

    // Owner feedback programme (forms → tenants → homepage testimonials)
    $routes->get('feedback',                   'Admin\FeedbackFormController::index');
    $routes->post('feedback/store',            'Admin\FeedbackFormController::store');
    $routes->post('feedback/send/(:num)',      'Admin\FeedbackFormController::send/$1');
    $routes->post('feedback/toggle/(:num)',    'Admin\FeedbackFormController::toggle/$1');
    $routes->post('feedback/publish/(:num)',   'Admin\FeedbackFormController::publish/$1');
    $routes->post('feedback/delete/(:num)',    'Admin\FeedbackFormController::deleteResponse/$1');
});

// ── RESTAURANT ADMIN / MANAGER ───────────────────────────────
$routes->group('admin', ['filter' => 'auth:restaurant_admin,branch_manager,super_admin'], function ($routes) {
    $routes->get('dashboard',                       'Manager\DashboardController::index');
    $routes->get('dashboard/live-orders',           'Manager\DashboardController::liveOrders');
    $routes->get('dashboard/hourly-chart',          'Manager\DashboardController::hourlyChart');
    $routes->get('dashboard/switch-branch',         'Manager\DashboardController::switchBranch');

    // Restaurant-owned UPI payment settings (restaurant administrators only)
    $routes->get('upi-settings',                    'Staff\UpiController::settings');
    $routes->post('upi-settings/save',              'Staff\UpiController::saveSettings');

    // Branches
    $routes->get('branches',                        'Manager\BranchController::index');
    $routes->get('branches/create',                 'Manager\BranchController::create');
    $routes->post('branches/store',                 'Manager\BranchController::store');
    $routes->get('branches/edit/(:num)',            'Manager\BranchController::edit/$1');
    $routes->post('branches/update/(:num)',         'Manager\BranchController::update/$1');
    $routes->post('branches/toggle/(:num)',         'Manager\BranchController::toggle/$1');
    $routes->post('branches/test-print/(:num)',     'Manager\BranchController::testPrint/$1');

    // Users
    $routes->get('users',                           'Manager\UserController::index');
    $routes->get('users/create',                    'Manager\UserController::create');
    $routes->post('users/store',                    'Manager\UserController::store');
    $routes->get('users/edit/(:num)',               'Manager\UserController::edit/$1');
    $routes->post('users/update/(:num)',            'Manager\UserController::update/$1');
    $routes->post('users/toggle/(:num)',            'Manager\UserController::toggle/$1');

    // Roles & Access (permission matrix)
    $routes->get('roles',                           'Admin\RoleController::index');
    $routes->get('roles/(:num)/permissions',        'Admin\RoleController::matrix/$1');
    $routes->post('roles/(:num)/permissions',       'Admin\RoleController::save/$1');
    $routes->post('roles/(:num)/reset',             'Admin\RoleController::reset/$1');

    // Menu
    $routes->get('menu/items',                      'Manager\MenuController::index');
    $routes->get('menu/items/create',               'Manager\MenuController::createItem');
    $routes->post('menu/items/store',               'Manager\MenuController::storeItem');
    $routes->get('menu/items/edit/(:num)',          'Manager\MenuController::editItem/$1');
    $routes->post('menu/items/update/(:num)',       'Manager\MenuController::updateItem/$1');
    $routes->post('menu/items/toggle/(:num)',       'Manager\MenuController::toggleItem/$1');
    $routes->post('menu/items/delete/(:num)',       'Manager\MenuController::deleteItem/$1');
    $routes->post('menu/items/duplicate/(:num)',    'Manager\MenuController::duplicateItem/$1');
    $routes->post('menu/categories/store',          'Manager\MenuController::storeCategory');
    $routes->post('menu/categories/update/(:num)', 'Manager\MenuController::updateCategory/$1');
    $routes->post('menu/categories/toggle/(:num)', 'Manager\MenuController::toggleCategory/$1');
    $routes->post('menu/categories/delete/(:num)', 'Manager\MenuController::deleteCategory/$1');
    $routes->post('menu/addon-groups/store',        'Manager\MenuController::storeAddonGroup');
    $routes->post('menu/addon-groups/delete/(:num)','Manager\MenuController::deleteAddonGroup/$1');
    $routes->post('menu/addons/store',              'Manager\MenuController::storeAddon');
    $routes->post('menu/addons/delete/(:num)',      'Manager\MenuController::deleteAddon/$1');
    $routes->get('menu/print',                      'Manager\MenuController::printMenu');

    // Tables
    $routes->get('tables',                          'Manager\TableController::index');
    $routes->post('tables/store',                   'Manager\TableController::store');
    $routes->post('tables/update/(:num)',           'Manager\TableController::update/$1');
    $routes->post('tables/toggle/(:num)',           'Manager\TableController::toggle/$1');
    $routes->post('tables/book/(:num)',             'Manager\TableController::book/$1');
    $routes->post('tables/cancel-booking/(:num)',   'Manager\TableController::cancelBooking/$1');
    $routes->get('tables/generate-qr/(:num)',       'Manager\TableController::generateQr/$1');
    $routes->get('tables/bulk-qr',                  'Manager\TableController::bulkQr');

    // Table Areas
    $routes->post('tables/areas/store', 'Manager\TableController::storeArea');
    $routes->post('tables/areas/update/(:num)', 'Manager\TableController::updateArea/$1');
    $routes->post('tables/areas/toggle/(:num)', 'Manager\TableController::toggleArea/$1');
    $routes->post('tables/areas/delete/(:num)', 'Manager\TableController::deleteArea/$1');

    // Customers
    $routes->get('customers',                       'Manager\CustomerController::index');
    $routes->get('customers/view/(:num)',           'Manager\CustomerController::view/$1');
    $routes->post('customers/store',                'Manager\CustomerController::store');
    $routes->post('customers/update/(:num)',        'Manager\CustomerController::update/$1');

    // Orders
    $routes->get('orders',                          'Manager\OrderController::index');
    $routes->get('orders/view/(:num)',              'Manager\OrderController::view/$1');
    $routes->get('orders/(:num)',                   'Manager\OrderController::view/$1');
    $routes->post('orders/cancel/(:num)',           'Manager\OrderController::cancel/$1');
    $routes->post('orders/refund/(:num)',           'Manager\OrderController::refund/$1');

    // Data import (menu items & customers)
    $routes->get('import',                          'Manager\ImportController::page');
    $routes->post('import/preview',                 'Manager\ImportController::preview');
    $routes->post('import/run',                     'Manager\ImportController::run');

    // Reports
    $routes->get('reports/sales',                   'Manager\ReportController::sales');
    $routes->get('reports/items',                   'Manager\ReportController::items');
    $routes->get('reports/payments',                'Manager\ReportController::payments');
    $routes->get('reports/expenses',                'Manager\ReportController::expenses');
    $routes->get('reports/incomplete',              'Manager\ReportController::incomplete');
    $routes->get('reports/gst',                     'Manager\ReportController::gst');
    $routes->get('reports/consolidated',            'Manager\ReportController::consolidated');
    $routes->get('reports/export/(:segment)',       'Manager\ReportController::export/$1');
    $routes->get('reports/print/(:segment)',        'Manager\ReportController::printReport/$1');

    // Expenses
    $routes->get('expenses',                        'Manager\ExpenseController::index');
    $routes->post('expenses/store',                 'Manager\ExpenseController::store');
    $routes->post('expenses/approve/(:num)',        'Manager\ExpenseController::approve/$1');

    // Reservations
    $routes->get('reservations',                    'Manager\ReservationController::index');
    $routes->post('reservations/store',             'Manager\ReservationController::store');
    $routes->post('reservations/update-status/(:num)','Manager\ReservationController::updateStatus/$1');

    // Coupons
    $routes->get('coupons',                         'Manager\CouponController::index');
    $routes->post('coupons/store',                  'Manager\CouponController::store');
    $routes->post('coupons/toggle/(:num)',          'Manager\CouponController::toggle/$1');

    // Settings
    $routes->get('settings',                        'Manager\SettingsController::index');
    $routes->post('settings/save',                  'Manager\SettingsController::save');

    // Inventory
    $routes->get('inventory',                       'Manager\InventoryController::index');
    $routes->post('inventory/store',                'Manager\InventoryController::store');
    $routes->post('inventory/transaction',          'Manager\InventoryController::transaction');
    $routes->get('inventory/recipes',               'Manager\InventoryController::recipes');
    $routes->get('inventory/recipes/(:num)',        'Manager\InventoryController::recipeEdit/$1');
    $routes->post('inventory/recipes/save',         'Manager\InventoryController::saveRecipe');

    // Billing
    $routes->get('billing',                      'Manager\BillingController::index');
    $routes->get('billing/history',             'Manager\BillingController::history');
    $routes->post('billing/pay/(:num)',         'Manager\BillingController::pay/$1');
    $routes->get('billing/invoice/(:num)',      'Manager\BillingController::invoice/$1');
    $routes->get('billing/transaction/(:num)',  'Manager\BillingController::detail/$1');

    // Guest Wi-Fi dashboard & branch settings (plan-gated, permission-gated)
    $routes->get('wifi',                         'Manager\WifiController::index');
    $routes->get('wifi/settings',                'Manager\WifiController::settings');
    $routes->post('wifi/settings/save',          'Manager\WifiController::saveSettings');
    $routes->post('wifi/test-connection',        'Manager\WifiController::testConnection');
    $routes->post('wifi/disconnect/(:num)',      'Manager\WifiController::disconnect/$1');
    $routes->post('wifi/block',                  'Manager\WifiController::block');
    $routes->post('wifi/unblock',                'Manager\WifiController::unblock');
    $routes->post('wifi/expire',                 'Manager\WifiController::expireNow');
    $routes->post('wifi/reconcile',              'Manager\WifiController::reconcileNow');
    $routes->get('wifi/export',                  'Manager\WifiController::export');
    $routes->post('wifi/vouchers',               'Manager\WifiController::createVoucher');
    $routes->post('wifi/vouchers/revoke/(:num)', 'Manager\WifiController::revokeVoucher/$1');
    $routes->post('wifi/service/(:num)',         'Manager\WifiController::serviceAction/$1');
    $routes->post('wifi/connectors/register',    'Manager\WifiController::registerConnector');
    $routes->post('wifi/connectors/revoke/(:num)','Manager\WifiController::revokeConnector/$1');
});

// ── POS ──────────────────────────────────────────────────────

// Landing page
$routes->get('/', 'Public\LandingController::index');
$routes->get('landing', 'Public\LandingController::index');

// Public customer menu (QR code scan — no auth)
$routes->get('menu/table/(:segment)/status/(:num)', 'Public\CustomerMenuController::orderStatus/$1/$2');
$routes->get('menu/table/(:segment)/poll/(:num)',   'Public\CustomerMenuController::pollStatus/$1/$2');
$routes->get('menu/table/(:segment)/pay/(:num)',    'Public\CustomerMenuController::orderPay/$1/$2');
$routes->post('menu/table/(:segment)/order',         'Public\CustomerMenuController::placeOrder/$1');
// Same table QR token: waiter / water / bill / feedback requests
$routes->post('menu/table/(:segment)/service',       'Public\TableServiceController::request/$1');
$routes->get('menu/table/(:any)',                    'Public\CustomerMenuController::index/$1');

// ── Guest Wi-Fi portal (same existing table QR token) ──────
$routes->get('wifi/table/(:segment)/session/(:segment)/status',      'Public\WifiPortalController::status/$1/$2');
$routes->post('wifi/table/(:segment)/session/(:segment)/disconnect', 'Public\WifiPortalController::disconnect/$1/$2');
$routes->get('wifi/table/(:segment)/session/(:segment)',             'Public\WifiPortalController::sessionPage/$1/$2');
$routes->post('wifi/table/(:segment)/authenticate',                  'Public\WifiPortalController::authenticate/$1');
$routes->get('wifi/table/(:segment)',                                'Public\WifiPortalController::index/$1');

// Protected HTTP cron fallback for hosts without CLI/cron (secret-gated).
$routes->match(['GET', 'POST'], 'cron/wifi', 'Cron\WifiCronController::run');

// Restaurant-owned UPI QR — customer screen keyed by the unguessable
// payment attempt ref; claim records a CLAIM only, never "paid"
$routes->get('upi/pay/(:segment)',                   'Public\UpiCustomerController::screen/$1');
$routes->get('upi/pay/(:segment)/qr',                'Public\UpiCustomerController::qrImage/$1');
$routes->get('upi/pay/(:segment)/status',            'Public\UpiCustomerController::status/$1');
$routes->post('upi/pay/(:segment)/claim',            'Public\UpiCustomerController::claim/$1');

$routes->group('pos', ['filter' => 'auth:cashier,waiter,branch_manager,restaurant_admin'], function ($routes) {
    $routes->get('/',                               'Staff\PosController::index');
    $routes->get('table-map',                       'Staff\PosController::tableMap');
    $routes->get('new-order/(:segment)',            'Staff\PosController::newOrder/$1');
    $routes->get('order/(:num)',                    'Staff\PosController::orderDetail/$1');
    $routes->post('order/create',                   'Staff\PosController::createOrder');
    $routes->post('order/checkout',                 'Staff\PosController::checkout');
    $routes->get('order/app-print',                 'Staff\PosController::appPrint');
    // UPI QR payments (restaurant-owned account, staff-verified)
    $routes->post('upi/qr',                         'Staff\UpiController::qr');
    $routes->get('upi/status/(:segment)',           'Staff\UpiController::status/$1');
    $routes->post('upi/verify',                     'Staff\UpiController::verify');
    $routes->post('upi/reject',                     'Staff\UpiController::reject');
    $routes->get('upi/pending',                     'Staff\UpiController::pending');
    $routes->get('upi/history',                     'Staff\UpiController::history');
    $routes->post('order/print-kot',                'Staff\PosController::printKot');
    $routes->post('order/print-bill',               'Staff\PosController::printBill');
    $routes->get('order/pending-customer',               'Staff\PosController::pendingCustomerOrders');
    $routes->post('order/confirm-customer/(:num)',        'Staff\PosController::confirmCustomerOrder/$1');
    $routes->post('order/reject-customer/(:num)',         'Staff\PosController::rejectCustomerOrder/$1');
    $routes->post('order/set-status',               'Staff\PosController::setOrderStatus');
    $routes->get('order/state/(:num)',              'Staff\PosController::orderState/$1');
    $routes->post('order/cancel/(:num)',            'Staff\PosController::cancelOrder/$1');
    $routes->post('order/cancel-bulk',               'Staff\PosController::cancelBulk');
    $routes->post('order/bill-bulk',                 'Staff\PosController::billBulk');
    $routes->post('order/apply-coupon',             'Staff\PosController::applyCoupon');
    $routes->post('order/loyalty-preview',          'Staff\PosController::loyaltyPreview');
    $routes->post('order/add-round',                'Staff\PosController::addRound');
    $routes->post('table/book/(:num)',              'Staff\PosController::bookTable/$1');
    $routes->post('table/cancel-booking/(:num)',    'Staff\PosController::cancelTableBooking/$1');
    $routes->get('table/generate-qr/(:num)',        'Staff\PosController::generateTableQr/$1');
    $routes->get('active-orders',                   'Staff\PosController::activeOrders');
    $routes->get('running-orders',                  'Staff\PosController::runningOrders');
    $routes->get('running-orders/data',             'Staff\PosController::runningOrdersData');
    $routes->get('table-orders/(:num)',             'Staff\PosController::tableOrders/$1');
    $routes->get('kitchen',                         'Staff\KitchenController::index');
    $routes->post('kitchen/update-status',          'Staff\KitchenController::updateStatus');
    $routes->post('kitchen/item-status',            'Staff\KitchenController::itemStatus');
    $routes->get('shift/summary',                   'Staff\ShiftController::summary');
    $routes->get('delivery',                        'Staff\DeliveryController::board');
    $routes->get('delivery/riders',                 'Staff\DeliveryController::riders');
    $routes->get('delivery/state/(:num)',           'Staff\DeliveryController::state/$1');
    $routes->post('delivery/assign',                'Staff\DeliveryController::assign');
    $routes->post('delivery/auto/(:num)',           'Staff\DeliveryController::auto/$1');
    $routes->post('delivery/status',                'Staff\DeliveryController::status');
    $routes->post('shift/open',                     'Staff\ShiftController::open');
    $routes->post('shift/close',                    'Staff\ShiftController::close');
    $routes->post('shift/handover',                 'Staff\ShiftController::handover');
    $routes->post('shift/handover-receive/(:num)',  'Staff\ShiftController::handoverReceive/$1');
    $routes->get('shift/handover-slip/(:num)',      'Staff\ShiftController::handoverSlip/$1');
    $routes->get('shift/z-slip/(:num)',             'Staff\ShiftController::zSlip/$1');
});

// ── DinoviX mobile app (Android WebView suite) ─────────────
// App handshake: after login the APK fetches this and builds its
// role-specific bottom navigation.
$routes->get('mobile/bootstrap', 'Staff\MobileController::bootstrap', ['filter' => 'auth']);

// Driver pocket — Delivery Staff (riders) run their assigned orders
// here; managers/admins can open it for live support.
$routes->get('driver',       'Staff\DriverAppController::home', ['filter' => 'auth:delivery,branch_manager,restaurant_admin']);
$routes->post('driver/act',  'Staff\DriverAppController::act',  ['filter' => 'auth:delivery,branch_manager,restaurant_admin']);
$routes->post('driver/ping', 'Staff\DriverAppController::ping', ['filter' => 'auth:delivery,branch_manager,restaurant_admin,waiter,kitchen']);
$routes->post('driver/duty', 'Staff\DriverAppController::duty', ['filter' => 'auth:delivery,branch_manager,restaurant_admin']);
$routes->get('driver/feed',  'Staff\DriverAppController::feed', ['filter' => 'auth:delivery,branch_manager,restaurant_admin']);

// ── Rider onboarding & driver wallet (commission + COD tracking) ──
$routes->get('admin/riders',                     'Manager\RiderController::index',        ['filter' => 'auth:restaurant_admin,branch_manager']);
$routes->post('admin/riders/store',              'Manager\RiderController::store',        ['filter' => 'auth:restaurant_admin,branch_manager']);
$routes->post('admin/riders/toggle/(:num)',      'Manager\RiderController::toggle/$1',    ['filter' => 'auth:restaurant_admin,branch_manager']);
$routes->get('admin/riders/wallet/(:num)',       'Manager\RiderController::wallet/$1',    ['filter' => 'auth:restaurant_admin,branch_manager']);
$routes->post('admin/riders/wallet-action/(:num)', 'Manager\RiderController::walletAction/$1', ['filter' => 'auth:restaurant_admin,branch_manager']);
$routes->post('admin/riders/approve/(:num)',     'Manager\RiderController::approve/$1',   ['filter' => 'auth:restaurant_admin,branch_manager']);
$routes->post('admin/riders/reject/(:num)',      'Manager\RiderController::reject/$1',    ['filter' => 'auth:restaurant_admin,branch_manager']);

// Slip print routes (web-based fallback when no thermal printer)
$routes->get('pos/slip/kot/(:num)',  'Staff\PosController::kotSlip/$1',  ['filter'=>'auth:cashier,waiter,branch_manager,restaurant_admin,super_admin']);
$routes->get('pos/slip/bill/(:num)', 'Staff\PosController::billSlip/$1', ['filter'=>'auth:cashier,waiter,branch_manager,restaurant_admin,super_admin']);
$routes->get('pos/slip/bill-multi', 'Staff\PosController::billSlipMulti', ['filter'=>'auth:cashier,waiter,branch_manager,restaurant_admin,super_admin']);

// ── NEW ADVANCED FEATURES ──────────────────────────────────

// Smart Insights
$routes->get('admin/insights',              'Manager\SmartInsightsController::index', ['filter'=>'auth:restaurant_admin,branch_manager,super_admin']);

// Smart Day Close
$routes->get('admin/smart-close',           'Manager\SmartCloseController::index',   ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/smart-close/close',    'Manager\SmartCloseController::close',   ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->get('admin/smart-close/history',   'Manager\SmartCloseController::history', ['filter'=>'auth:restaurant_admin,branch_manager']);

// Staff Performance
$routes->get('admin/staff-performance',     'Manager\StaffPerfController::index',    ['filter'=>'auth:restaurant_admin,branch_manager,super_admin']);

// Waste Tracker
$routes->get('admin/waste',                 'Manager\WasteController::index',        ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/waste/store',          'Manager\WasteController::store',        ['filter'=>'auth:restaurant_admin,branch_manager']);

// Customer Feedback (manager)
$routes->get('admin/feedback',              'Manager\FeedbackController::index',     ['filter'=>'auth:restaurant_admin,branch_manager,super_admin']);

// Owner feedback programme (super admin sends forms → tenants respond)
$routes->get('admin/owner-feedback',              'Manager\OwnerFeedbackController::index',  ['filter'=>'auth:restaurant_admin,branch_manager,super_admin']);
$routes->post('admin/owner-feedback/submit',      'Manager\OwnerFeedbackController::submit', ['filter'=>'auth:restaurant_admin,branch_manager,super_admin']);

// Stock requisitions — staff create, admin/manager approve & issue
$routes->get('admin/requisitions',                'Manager\RequisitionController::index',  ['filter'=>'auth:restaurant_admin,branch_manager,cashier,waiter,kitchen']);
$routes->post('admin/requisitions/store',         'Manager\RequisitionController::store',  ['filter'=>'auth:restaurant_admin,branch_manager,cashier,waiter,kitchen']);
$routes->post('admin/requisitions/approve/(:num)','Manager\RequisitionController::approve/$1', ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/requisitions/reject/(:num)', 'Manager\RequisitionController::reject/$1',  ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/requisitions/issue/(:num)',  'Manager\RequisitionController::issue/$1',   ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/requisitions/cancel/(:num)', 'Manager\RequisitionController::cancel/$1',  ['filter'=>'auth:restaurant_admin,branch_manager,cashier,waiter,kitchen']);

// Customer Feedback (public — no auth)
$routes->get('feedback/(:segment)',         'Public\FeedbackController::index/$1');
$routes->post('feedback/(:segment)/submit', 'Public\FeedbackController::store/$1');

// Customer live tracking (from bill-slip link/QR) — takeaway, delivery, any order
$routes->get('track/(:segment)',            'Public\TrackController::index/$1');
$routes->get('track/(:segment)/poll',       'Public\TrackController::poll/$1');
$routes->get('track/(:segment)/pay',        'Public\TrackController::pay/$1');

// ── PUBLIC TABLE BOOKING (DinoviX) ────────────────────────$routes->get('book',                          'Booking\DiscoverController::index');
$routes->post('book/slots',                   'Booking\DiscoverController::slots');
$routes->post('book/reserve',                 'Booking\DiscoverController::book');
$routes->get('book/confirmation/(:segment)',  'Booking\DiscoverController::confirmation/$1');
$routes->get('book/status/(:segment)',        'Booking\DiscoverController::status/$1');
$routes->get('book/status',                   'Booking\DiscoverController::status');
$routes->post('book/cancel/(:segment)',       'Booking\DiscoverController::cancel/$1');
$routes->get('book/(:segment)',               'Booking\DiscoverController::restaurant/$1');

// ── BOOKING MANAGEMENT (Restaurant Admin) ─────────────────
$routes->get('admin/booking',                 'Manager\BookingMgmtController::index',     ['filter'=>'auth:restaurant_admin,branch_manager,super_admin']);
$routes->post('admin/booking/confirm/(:num)', 'Manager\BookingMgmtController::confirm/$1',['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/booking/cancel/(:num)',  'Manager\BookingMgmtController::cancel/$1', ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/booking/no-show/(:num)', 'Manager\BookingMgmtController::noShow/$1', ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/booking/complete/(:num)','Manager\BookingMgmtController::complete/$1',['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->get('admin/booking/settings',        'Manager\BookingMgmtController::settings',  ['filter'=>'auth:restaurant_admin,branch_manager']);
$routes->post('admin/booking/settings/save',  'Manager\BookingMgmtController::saveSettings',['filter'=>'auth:restaurant_admin,branch_manager']);

// ── Public Booking API (for restaurant websites / widgets; no session, no CSRF) ──
$routes->get('api/bookings/slots',             'Api\BookingApi::slots');
$routes->post('api/bookings',                  'Api\BookingApi::book');