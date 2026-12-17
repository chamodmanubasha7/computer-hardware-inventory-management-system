<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setDefaultNamespace('App\\Controllers');
$routes->setDefaultController('AuthController');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(false);

$routes->get('/', 'AuthController::index');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attempt');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::storeRegistration');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);
$routes->get('forgot-password', 'AuthController::forgotPassword');
$routes->post('forgot-password', 'AuthController::sendResetLink');
$routes->get('reset-password', 'AuthController::resetPassword');
$routes->post('reset-password', 'AuthController::updatePassword');
$routes->get('reset-password/(:segment)', 'AuthController::openResetLink/$1');
$routes->get('access-denied', 'AuthController::accessDenied', ['filter' => 'auth']);

// Cookie consent: public policy pages, the consent record endpoint, and Admin settings.
$routes->get('privacy-policy', 'LegalController::privacy');
$routes->get('cookie-policy', 'CookieConsentController::cookies');
$routes->get('terms', 'LegalController::terms');
$routes->get('contact', 'LegalController::contact');
$routes->get('legal/(:segment)', 'LegalController::show/$1');
$routes->get('legal/(:segment)/version/(:num)', 'LegalController::version/$1/$2');

// Compliance & Legal (Admin): documents with version history, business information, reference.
$routes->get('admin/legal', 'ComplianceController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/legal/reference', 'ComplianceController::reference', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/legal/acceptances', 'ComplianceController::acceptances', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/legal/business', 'ComplianceController::business', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/legal/business', 'ComplianceController::saveBusiness', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/legal/(:num)', 'ComplianceController::edit/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/legal/(:num)/version/(:num)', 'ComplianceController::viewVersion/$1/$2', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/legal/(:num)/draft', 'ComplianceController::saveDraft/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/legal/(:num)/draft/delete', 'ComplianceController::deleteDraft/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/legal/(:num)/publish', 'ComplianceController::publish/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/legal/(:num)/visibility', 'ComplianceController::visibility/$1', ['filter' => ['auth', 'role:admin']]);

// Customer complaints: Users submit and follow their own; Admin and Staff handle them.
$routes->get('user/complaints', 'ComplaintController::mine', ['filter' => ['auth', 'role:user']]);
$routes->get('user/complaints/new', 'ComplaintController::create', ['filter' => ['auth', 'role:user']]);
$routes->post('user/complaints', 'ComplaintController::store', ['filter' => ['auth', 'role:user']]);
$routes->get('user/complaints/(:segment)', 'ComplaintController::showMine/$1', ['filter' => ['auth', 'role:user']]);
$routes->post('user/complaints/(:segment)/reply', 'ComplaintController::reply/$1', ['filter' => ['auth', 'role:user']]);
$routes->get('complaints', 'ComplaintController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('complaints/attachment/(:num)', 'ComplaintController::attachment/$1', ['filter' => 'auth']);
$routes->get('complaints/(:segment)', 'ComplaintController::manage/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('complaints/(:segment)/respond', 'ComplaintController::respond/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('cookie-consent', 'CookieConsentController::record');
$routes->get('admin/cookie-settings', 'CookieConsentController::settings', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/cookie-settings', 'CookieConsentController::saveSettings', ['filter' => ['auth', 'role:admin']]);

$routes->get('profile', 'ProfileController::index', ['filter' => 'auth']);
$routes->get('profile/edit', 'ProfileController::edit', ['filter' => 'auth']);
$routes->post('profile/edit', 'ProfileController::update', ['filter' => 'auth']);
$routes->get('profile/delete', 'ProfileController::deleteConfirm', ['filter' => 'auth']);
$routes->post('profile/delete', 'ProfileController::delete', ['filter' => 'auth']);

$routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth']);
$routes->get('staff/dashboard', 'StaffController::dashboard', ['filter' => ['auth', 'role:staff']]);

$routes->get('user/shop', 'ShopController::index', ['filter' => ['auth', 'role:user']]);
$routes->get('user/shop/categories', 'ShopController::categories', ['filter' => ['auth', 'role:user']]);
$routes->get('user/shop/(:num)', 'ShopController::show/$1', ['filter' => ['auth', 'role:user']]);

// Online store: cart, checkout and the customer's own orders (regular Users only).
$routes->get('user/cart', 'CartController::index', ['filter' => ['auth', 'role:user']]);
$routes->post('user/cart/add/(:num)', 'CartController::add/$1', ['filter' => ['auth', 'role:user']]);
$routes->post('user/cart/remove/(:num)', 'CartController::remove/$1', ['filter' => ['auth', 'role:user']]);
$routes->post('user/cart/update/(:num)', 'CartController::update/$1', ['filter' => ['auth', 'role:user']]);
$routes->post('user/cart/clear', 'CartController::clear', ['filter' => ['auth', 'role:user']]);
$routes->post('user/buy-now/(:num)', 'CartController::buyNow/$1', ['filter' => ['auth', 'role:user']]);
$routes->get('user/checkout', 'CheckoutController::index', ['filter' => ['auth', 'role:user']]);
$routes->post('user/checkout', 'CheckoutController::place', ['filter' => ['auth', 'role:user']]);
$routes->get('user/orders', 'OrderController::index', ['filter' => ['auth', 'role:user']]);
$routes->get('user/orders/(:segment)', 'OrderController::show/$1', ['filter' => ['auth', 'role:user']]);
$routes->post('user/orders/(:segment)/cancel', 'OrderController::cancel/$1', ['filter' => ['auth', 'role:user']]);
$routes->post('user/orders/(:segment)/receipt', 'OrderController::uploadReceipt/$1', ['filter' => ['auth', 'role:user']]);
$routes->get('user/orders/(:segment)/receipts/(:num)', 'OrderController::receipt/$1/$2', ['filter' => ['auth', 'role:user']]);

// Stock management: Admin and Staff; low-stock thresholds are Admin only.
$routes->get('stock', 'StockController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('stock/history', 'StockController::history', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('stock/(:num)/add', 'StockController::add/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('stock/(:num)/remove', 'StockController::remove/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('stock/(:num)/adjust', 'StockController::adjust/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('stock/(:num)/threshold', 'StockController::threshold/$1', ['filter' => ['auth', 'role:admin']]);

// Order management: Admin and Staff process orders; payments and the CSV export are Admin only.
$routes->get('orders', 'OrderManagementController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('orders/export', 'OrderManagementController::export', ['filter' => ['auth', 'role:admin']]);
$routes->get('orders/(:num)', 'OrderManagementController::show/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('orders/(:num)/status', 'OrderManagementController::updateStatus/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('orders/(:num)/payment', 'OrderManagementController::updatePayment/$1', ['filter' => ['auth', 'role:admin']]);

// Bank Transfer Verification: Admin and Staff view, note and start verifying; approve/reject are
// checked again in the controller (Admin, or Staff when Config\Store allows); refunds are Admin only.
$routes->get('payments', 'PaymentController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('payments/(:num)', 'PaymentController::show/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('payments/(:num)/receipts/(:num)', 'PaymentController::receipt/$1/$2', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('payments/(:num)/review', 'PaymentController::review/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('payments/(:num)/note', 'PaymentController::note/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('payments/(:num)/approve', 'PaymentController::approve/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('payments/(:num)/reject', 'PaymentController::reject/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('payments/(:num)/refund', 'PaymentController::refund/$1', ['filter' => ['auth', 'role:admin']]);

// Bank Account Management: Admin only.
$routes->get('admin/bank-accounts', 'BankAccountController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/bank-accounts/create', 'BankAccountController::create', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/bank-accounts', 'BankAccountController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/bank-accounts/(:num)/edit', 'BankAccountController::edit/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/bank-accounts/(:num)/update', 'BankAccountController::update/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/bank-accounts/(:num)/toggle', 'BankAccountController::toggle/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/bank-accounts/(:num)/delete', 'BankAccountController::delete/$1', ['filter' => ['auth', 'role:admin']]);

// Invoices: Invoice Management for Admin and Staff; each invoice page checks that a User owns it.
$routes->get('invoices', 'InvoiceController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('invoices/(:segment)', 'InvoiceController::show/$1', ['filter' => 'auth']);
$routes->get('invoices/(:segment)/pdf', 'InvoiceController::pdf/$1', ['filter' => 'auth']);
$routes->get('invoices/(:segment)/print', 'InvoiceController::printView/$1', ['filter' => 'auth']);
// Invoice emails: history, retry, resend and SMTP test are Admin only; a customer may ask for their own invoice again.
$routes->get('invoice-emails', 'InvoiceEmailController::index', ['filter' => ['auth', 'role:admin']]);
$routes->post('invoice-emails/test', 'InvoiceEmailController::test', ['filter' => ['auth', 'role:admin']]);
$routes->get('invoice-emails/(:num)', 'InvoiceEmailController::show/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('invoice-emails/(:num)/retry', 'InvoiceEmailController::retry/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('invoices/(:segment)/email', 'InvoiceEmailController::resend/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('user/orders/(:segment)/invoice-email', 'OrderController::requestInvoiceEmail/$1', ['filter' => ['auth', 'role:user']]);

$routes->get('admin/staff', 'StaffController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/staff/create', 'StaffController::create', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/staff/store', 'StaffController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/staff/(:num)', 'StaffController::show/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/staff/(:num)/edit', 'StaffController::edit/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/staff/(:num)/update', 'StaffController::update/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/staff/(:num)/toggle-status', 'StaffController::toggleStatus/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/staff/(:num)/delete', 'StaffController::deleteAccount/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/staff/(:num)/reset-password', 'StaffController::resetPasswordForm/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/staff/(:num)/reset-password', 'StaffController::resetPassword/$1', ['filter' => ['auth', 'role:admin']]);

$routes->get('assets', 'AssetController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('assets/create', 'AssetController::create', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('assets', 'AssetController::store', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('assets/(:num)', 'AssetController::show/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('assets/(:num)/edit', 'AssetController::edit/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('assets/(:num)/update', 'AssetController::update/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('assets/(:num)/delete', 'AssetController::delete/$1', ['filter' => ['auth', 'role:admin,staff']]);
// Product-level actions on the Hardware tab (all units of one product).
$routes->get('assets/product/(:num)/edit', 'AssetController::editProduct/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('assets/product/(:num)/update', 'AssetController::updateProduct/$1', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('assets/product/(:num)/delete', 'AssetController::deleteProduct/$1', ['filter' => ['auth', 'role:admin,staff']]);

$routes->get('categories', 'CategoryController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('categories', 'CategoryController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('categories/(:num)/edit', 'CategoryController::edit/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('categories/(:num)/update', 'CategoryController::update/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('categories/(:num)/delete', 'CategoryController::delete/$1', ['filter' => ['auth', 'role:admin']]);

$routes->get('assignments', 'AssignmentController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('assignments', 'AssignmentController::assign', ['filter' => ['auth', 'role:admin,staff']]);
$routes->post('assignments/(:num)/return', 'AssignmentController::return/$1', ['filter' => ['auth', 'role:admin,staff']]);

$routes->get('reports', 'ReportController::index', ['filter' => ['auth', 'role:admin,staff']]);
$routes->get('reports/csv', 'ReportController::csv', ['filter' => ['auth', 'role:admin,staff']]);

$routes->get('audit', 'AuditController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('audit/csv', 'AuditController::csv', ['filter' => ['auth', 'role:admin']]);

$routes->get('admin/users', 'UserController::adminIndex', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/users/(:num)', 'UserController::show/$1', ['filter' => ['auth', 'role:admin']]);
$routes->get('admin/users/(:num)/edit', 'UserController::adminEdit/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/users/(:num)/update', 'UserController::adminUpdate/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/users/(:num)/toggle-status', 'UserController::toggleStatus/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/users/(:num)/role', 'UserController::changeRole/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('admin/users/(:num)/delete', 'UserController::deleteAccount/$1', ['filter' => ['auth', 'role:admin']]);

$routes->get('users', 'UserController::index', ['filter' => ['auth', 'role:admin']]);
$routes->get('users/create', 'UserController::create', ['filter' => ['auth', 'role:admin']]);
$routes->post('users', 'UserController::store', ['filter' => ['auth', 'role:admin']]);
$routes->get('users/(:num)/edit', 'UserController::edit/$1', ['filter' => ['auth', 'role:admin']]);
$routes->post('users/(:num)/update', 'UserController::update/$1', ['filter' => ['auth', 'role:admin']]);
