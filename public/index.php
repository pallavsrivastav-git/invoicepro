<?php
define('ROOT', dirname(__DIR__));
require_once ROOT . '/config/app.php';

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = rtrim($uri, '/') ?: '/';
$method = $_SERVER['REQUEST_METHOD'];

// [HTTP_METHOD, URI_PATTERN, ControllerFile, ControllerClass, Action]
$routes = [
    ['GET',  '/auth/login',                    'AuthController',              'App\Controllers\AuthController',           'loginForm'],
    ['POST', '/auth/login',                    'AuthController',              'App\Controllers\AuthController',           'login'],
    ['GET',  '/auth/logout',                   'AuthController',              'App\Controllers\AuthController',           'logout'],
    ['GET',  '/auth/forgot',                   'AuthController',              'App\Controllers\AuthController',           'forgotForm'],
    ['POST', '/auth/forgot',                   'AuthController',              'App\Controllers\AuthController',           'forgot'],
    ['GET',  '/auth/reset',                    'AuthController',              'App\Controllers\AuthController',           'resetForm'],
    ['POST', '/auth/reset',                    'AuthController',              'App\Controllers\AuthController',           'reset'],
    ['GET',  '/auth/invite',                   'AuthController',              'App\Controllers\AuthController',           'acceptInvite'],
    ['POST', '/auth/invite',                   'AuthController',              'App\Controllers\AuthController',           'setPassword'],

    ['GET',  '/',                              'DashboardController',         'App\Controllers\DashboardController',      'index'],
    ['GET',  '/dashboard',                     'DashboardController',         'App\Controllers\DashboardController',      'index'],

    ['GET',  '/profile',                       'ProfileController',           'App\Controllers\ProfileController',        'index'],
    ['POST', '/profile',                       'ProfileController',           'App\Controllers\ProfileController',        'update'],

    ['GET',  '/invoices',                      'InvoiceController',           'App\Controllers\InvoiceController',        'index'],
    ['GET',  '/invoices/create',               'InvoiceController',           'App\Controllers\InvoiceController',        'create'],
    ['POST', '/invoices/create',               'InvoiceController',           'App\Controllers\InvoiceController',        'store'],
    ['GET',  '/invoices/(\d+)',                'InvoiceController',           'App\Controllers\InvoiceController',        'show'],
    ['GET',  '/invoices/(\d+)/edit',           'InvoiceController',           'App\Controllers\InvoiceController',        'edit'],
    ['POST', '/invoices/(\d+)/edit',           'InvoiceController',           'App\Controllers\InvoiceController',        'update'],
    ['POST', '/invoices/(\d+)/delete',         'InvoiceController',           'App\Controllers\InvoiceController',        'delete'],
    ['POST', '/invoices/(\d+)/send',           'InvoiceController',           'App\Controllers\InvoiceController',        'send'],
    ['GET',  '/invoices/(\d+)/pdf',            'InvoiceController',           'App\Controllers\InvoiceController',        'pdf'],
    ['GET',  '/invoices/(\d+)/print',          'InvoiceController',           'App\Controllers\InvoiceController',        'printView'],
    ['POST', '/invoices/(\d+)/duplicate',      'InvoiceController',           'App\Controllers\InvoiceController',        'duplicate'],

    ['POST', '/invoices/(\d+)/payment',        'PaymentController',           'App\Controllers\PaymentController',        'store'],
    ['GET',  '/payments/(\d+)/receipt',        'PaymentController',           'App\Controllers\PaymentController',        'receipt'],
    ['GET',  '/payments/(\d+)/receipt-pdf',    'PaymentController',           'App\Controllers\PaymentController',        'receiptPdf'],
    ['POST', '/payments/(\d+)/delete',         'PaymentController',           'App\Controllers\PaymentController',        'delete'],

    ['GET',  '/customers',                     'CustomerController',          'App\Controllers\CustomerController',       'index'],
    ['GET',  '/customers/create',              'CustomerController',          'App\Controllers\CustomerController',       'create'],
    ['POST', '/customers/create',              'CustomerController',          'App\Controllers\CustomerController',       'store'],
    ['GET',  '/customers/(\d+)',               'CustomerController',          'App\Controllers\CustomerController',       'show'],
    ['GET',  '/customers/(\d+)/edit',          'CustomerController',          'App\Controllers\CustomerController',       'edit'],
    ['POST', '/customers/(\d+)/edit',          'CustomerController',          'App\Controllers\CustomerController',       'update'],
    ['POST', '/customers/(\d+)/delete',        'CustomerController',          'App\Controllers\CustomerController',       'delete'],

    ['GET',  '/api/products/search',           'ProductController',           'App\Controllers\ProductController',        'search'],
    ['POST', '/api/products/save',             'ProductController',           'App\Controllers\ProductController',        'save'],

    ['GET',  '/taxes',                         'TaxController',               'App\Controllers\TaxController',            'index'],
    ['POST', '/taxes/create',                  'TaxController',               'App\Controllers\TaxController',            'store'],
    ['POST', '/taxes/(\d+)/edit',              'TaxController',               'App\Controllers\TaxController',            'update'],
    ['POST', '/taxes/(\d+)/delete',            'TaxController',               'App\Controllers\TaxController',            'delete'],

    ['GET',  '/reports',                       'ReportController',            'App\Controllers\ReportController',         'index'],
    ['POST', '/reports/generate',              'ReportController',            'App\Controllers\ReportController',         'generate'],
    ['POST', '/reports/export',                'ReportController',            'App\Controllers\ReportController',         'export'],

    ['GET',  '/admin/users',                   'Admin/UserController',        'App\Controllers\Admin\UserController',     'index'],
    ['POST', '/admin/users/invite',            'Admin/UserController',        'App\Controllers\Admin\UserController',     'invite'],
    ['GET',  '/admin/users/(\d+)/edit',        'Admin/UserController',        'App\Controllers\Admin\UserController',     'edit'],
    ['POST', '/admin/users/(\d+)/edit',        'Admin/UserController',        'App\Controllers\Admin\UserController',     'update'],
    ['POST', '/admin/users/(\d+)/reset-password','Admin/UserController',      'App\Controllers\Admin\UserController',     'resetPassword'],
    ['POST', '/admin/users/(\d+)/toggle',      'Admin/UserController',        'App\Controllers\Admin\UserController',     'toggle'],
    ['POST', '/admin/users/(\d+)/assign-customers','Admin/UserController',    'App\Controllers\Admin\UserController',     'assignCustomers'],

    ['GET',  '/admin/settings',                'Admin/SettingsController',    'App\Controllers\Admin\SettingsController', 'index'],
    ['POST', '/admin/settings',                'Admin/SettingsController',    'App\Controllers\Admin\SettingsController', 'update'],
    ['POST', '/admin/settings/logo',           'Admin/SettingsController',    'App\Controllers\Admin\SettingsController', 'uploadLogo'],

    ['GET',  '/admin/templates',               'Admin/TemplateController',    'App\Controllers\Admin\TemplateController', 'index'],
    ['POST', '/admin/templates/(\d+)',         'Admin/TemplateController',    'App\Controllers\Admin\TemplateController', 'update'],

    ['GET',  '/admin/email-templates',         'Admin/EmailTemplateController','App\Controllers\Admin\EmailTemplateController','index'],
    ['POST', '/admin/email-templates',         'Admin/EmailTemplateController','App\Controllers\Admin\EmailTemplateController','update'],

    ['GET',  '/notifications',                 'NotificationController',      'App\Controllers\NotificationController',   'index'],
    ['POST', '/notifications/read',            'NotificationController',      'App\Controllers\NotificationController',   'markRead'],
];

$matched = false;
foreach ($routes as [$rm, $pattern, $file, $class, $action]) {
    if ($rm !== $method) continue;
    $regex = '#^' . $pattern . '$#';
    if (!preg_match($regex, $uri, $matches)) continue;

    $matched = true;
    array_shift($matches);

    $classFile = ROOT . '/src/Controllers/' . $file . '.php';
    if (!file_exists($classFile)) {
        http_response_code(500);
        die("Controller file not found: $classFile");
    }
    require_once ROOT . '/src/Controllers/BaseController.php';
    require_once $classFile;

    $obj = new $class();
    call_user_func_array([$obj, $action], $matches);
    break;
}

if (!$matched) {
    http_response_code(404);
    include ROOT . '/src/Views/errors/404.php';
}
