<?php
require __DIR__ . '/includes/helpers.php';

$page = $_GET['page'] ?? 'home';


$allowed = [
    'home' => 'pages/home.php',
    'signup' => 'pages/signup.php',
    'login'  => 'pages/login.php',
    'logout' => 'pages/logout.php',
    'profile' => 'pages/profile.php',
    'change_password' => 'pages/change_password.php',
    'event_create' => 'pages/event_create.php',
    'events' => 'pages/events.php',
    'event_detail' => 'pages/event_detail.php',
    'event_edit'   => 'pages/event_edit.php',
    'event_delete' => 'pages/event_delete.php',
    'role_edit'   => 'pages/role_edit.php',
    'role_delete' => 'pages/role_delete.php',
    'apply' => 'pages/apply.php',
    'my_applications'    => 'pages/my_applications.php',
    'application_cancel' => 'pages/application_cancel.php',
    'applicants' => 'pages/applicants.php',
    'attendance' => 'pages/attendance.php',
    'announcement_create' => 'pages/announcement_create.php',
    'announcements' => 'pages/announcements.php',
    'admin_dashboard' => 'pages/admin_dashboard.php',
    'admin_users' => 'pages/admin_users.php'
    
];

if (!isset($allowed[$page])) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

require __DIR__ . '/' . $allowed[$page];