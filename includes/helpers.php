<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][$type][] = $message;
}

function getFlashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}
function requireLogin(): void
{
    if (!isLoggedIn()) {
        flash('warning', 'Please log in to continue.');
        redirect('/?page=login');
    }
}


function requireRole(string|array $roles): void
{
    requireLogin();

    $allowed = is_array($roles) ? $roles : [$roles];
    $current = $_SESSION['role'] ?? '';

    if (!in_array($current, $allowed, true)) {
        http_response_code(403);
        require __DIR__ . '/../403.php';
        exit;
    }
}