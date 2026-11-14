<?php
require __DIR__ . '/includes/helpers.php';

$page = $_GET['page'] ?? 'home';


$allowed = [
    'home' => 'pages/home.php',
    'signup' => 'pages/signup.php',
    
];

if (!isset($allowed[$page])) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

require __DIR__ . '/' . $allowed[$page];