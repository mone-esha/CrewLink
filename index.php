<?php

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

require __DIR__ . '/includes/helpers.php';


set_exception_handler(function (Throwable $e) {
    error_log('[uncaught] ' . $e->getMessage()
        . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    
    if (!headers_sent()) {
        header_remove();
        header('Content-Type: text/html; charset=UTF-8');
    }
    require __DIR__ . '/500.php';
    exit;
});


set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) {
    if (!(error_reporting() & $errno)) {
        return false; 
    }
    throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
});

$page = $_GET['page'] ?? 'home';

$allowed = [
    'home'                => 'pages/home.php',
    'signup'              => 'pages/signup.php',
    'login'               => 'pages/login.php',
    'logout'              => 'pages/logout.php',
    'profile'             => 'pages/profile.php',
    'change_password'     => 'pages/change_password.php',
    'events'              => 'pages/events.php',
    'event_create'        => 'pages/event_create.php',
    'event_detail'        => 'pages/event_detail.php',
    'event_edit'          => 'pages/event_edit.php',
    'event_delete'        => 'pages/event_delete.php',
    'role_edit'           => 'pages/role_edit.php',
    'role_delete'         => 'pages/role_delete.php',
    'apply'               => 'pages/apply.php',
    'my_applications'     => 'pages/my_applications.php',
    'application_cancel'  => 'pages/application_cancel.php',
    'applicants'          => 'pages/applicants.php',
    'attendance'          => 'pages/attendance.php',
    'announcements'       => 'pages/announcements.php',
    'announcement_create' => 'pages/announcement_create.php',
    'admin_dashboard'     => 'pages/admin_dashboard.php',
    'admin_users'         => 'pages/admin_users.php',
    'assistant' => 'pages/assistant.php'
];

if (!isset($allowed[$page])) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

require __DIR__ . '/' . $allowed[$page];