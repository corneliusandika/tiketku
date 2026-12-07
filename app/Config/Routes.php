<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------------------------------------------------------------------------
// Public
// ---------------------------------------------------------------------------
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// ---------------------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------------------
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('auth/login', 'AuthController::processLogin', ['filter' => 'throttle:login']);
    $routes->get('register', 'AuthController::register');
    $routes->post('auth/register', 'AuthController::processRegister', ['filter' => 'throttle:register']);
    $routes->get('forgot-password', 'AuthController::forgotPassword');
    $routes->post('auth/forgot-password', 'AuthController::processForgotPassword', ['filter' => 'throttle:forgot']);
    $routes->get('reset-password/(:segment)', 'AuthController::resetPassword/$1');
    $routes->post('auth/reset-password', 'AuthController::processResetPassword');
});

$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);
$routes->get('dashboard', 'DashboardController::redirect', ['filter' => 'auth']);

// Profil akun, dipakai semua role
$routes->group('profile', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ProfileController::index');
    $routes->post('/', 'ProfileController::update');
    $routes->post('password', 'ProfileController::updatePassword');
});

// ---------------------------------------------------------------------------
// Customer
// ---------------------------------------------------------------------------
$routes->group('customer', ['filter' => 'role:customer'], static function ($routes) {
    $routes->get('dashboard', 'CustomerController::index');

    $routes->get('checkout', 'BookingController::checkoutRedirect');
    $routes->post('checkout', 'BookingController::checkout');

    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)/receipt', 'BookingController::receipt/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');

    $routes->post('payments', 'PaymentController::store');
    $routes->get('payments/(:segment)', 'PaymentController::show/$1');
    $routes->post('payments/(:segment)/simulate', 'PaymentController::simulate/$1');

    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
    $routes->post('tickets/(:segment)/email', 'ETicketController::email/$1');
    $routes->get('tickets/(:segment)', 'ETicketController::show/$1');
});

// ---------------------------------------------------------------------------
// Management portal (Super Admin + Event Organizer)
// Organizer hanya melihat data acara miliknya; dicek di setiap controller.
// ---------------------------------------------------------------------------
$routes->group('admin', ['filter' => 'role:admin,organizer'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');

    $routes->get('events', 'Manage\EventController::index');
    $routes->get('events/new', 'Manage\EventController::new');
    $routes->post('events', 'Manage\EventController::store');
    $routes->get('events/(:num)/edit', 'Manage\EventController::edit/$1');
    $routes->put('events/(:num)', 'Manage\EventController::update/$1');
    $routes->delete('events/(:num)', 'Manage\EventController::delete/$1');
    $routes->post('events/(:num)/status', 'Manage\EventController::changeStatus/$1');

    $routes->get('events/(:num)/tickets', 'Manage\TicketCategoryController::index/$1');
    $routes->post('events/(:num)/tickets', 'Manage\TicketCategoryController::store/$1');
    $routes->put('tickets/(:num)', 'Manage\TicketCategoryController::update/$1');
    $routes->delete('tickets/(:num)', 'Manage\TicketCategoryController::delete/$1');

    $routes->get('events/(:num)/officers', 'Manage\EventController::officers/$1');
    $routes->post('events/(:num)/officers', 'Manage\EventController::assignOfficer/$1');
    $routes->delete('events/(:num)/officers/(:num)', 'Manage\EventController::removeOfficer/$1/$2');

    $routes->get('bookings', 'Manage\BookingController::index');
    $routes->get('bookings/(:segment)/receipt', 'Manage\BookingController::receipt/$1');
    $routes->post('bookings/(:segment)/refund', 'Manage\BookingController::refund/$1');
    $routes->get('bookings/(:segment)', 'Manage\BookingController::show/$1');

    $routes->get('payments', 'Manage\PaymentController::index');
    $routes->post('payments/(:num)/verify', 'Manage\PaymentController::verify/$1');

    $routes->get('e-tickets', 'Manage\ETicketController::index');

    $routes->get('reports', 'Manage\ReportController::index');
    $routes->get('reports/(:segment)/(:segment)', 'Manage\ReportController::export/$1/$2');
    $routes->get('reports/(:segment)', 'Manage\ReportController::show/$1');
});

// ---------------------------------------------------------------------------
// Super Admin saja
// ---------------------------------------------------------------------------
$routes->group('admin', ['filter' => 'role:admin'], static function ($routes) {
    $routes->get('users', 'Admin\UserController::index');
    $routes->get('users/new', 'Admin\UserController::new');
    $routes->post('users', 'Admin\UserController::store');
    $routes->get('users/(:num)/edit', 'Admin\UserController::edit/$1');
    $routes->put('users/(:num)', 'Admin\UserController::update/$1');
    $routes->delete('users/(:num)', 'Admin\UserController::delete/$1');
    $routes->post('users/(:num)/toggle', 'Admin\UserController::toggle/$1');

    $routes->get('categories', 'Admin\CategoryController::index');
    $routes->post('categories', 'Admin\CategoryController::store');
    $routes->put('categories/(:num)', 'Admin\CategoryController::update/$1');
    $routes->delete('categories/(:num)', 'Admin\CategoryController::delete/$1');

    $routes->get('activity', 'Admin\ActivityController::index');

    $routes->get('settings', 'Admin\SettingController::index');
    $routes->post('settings', 'Admin\SettingController::update');
});

// ---------------------------------------------------------------------------
// Ticket Officer (admin dan organizer juga boleh memvalidasi acaranya)
// ---------------------------------------------------------------------------
$routes->group('officer', ['filter' => 'role:officer,admin,organizer'], static function ($routes) {
    $routes->get('scan', 'ValidationController::index');
    $routes->post('validate', 'ValidationController::validateTicket');
    $routes->get('history', 'ValidationController::history');
    $routes->get('history/(:num)', 'ValidationController::history/$1');
});

// ---------------------------------------------------------------------------
// Payment webhook (tanpa sesi, wajib signature valid)
// ---------------------------------------------------------------------------
$routes->post('webhooks/payment', 'PaymentController::webhook');

// ---------------------------------------------------------------------------
// Development helper
// ---------------------------------------------------------------------------
if (ENVIRONMENT !== 'production') {
    $routes->get('dev/expire-bookings', 'DevController::expireBookings');
}
