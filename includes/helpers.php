<?php
date_default_timezone_set('Asia/Dhaka');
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
/**
 * Compute pagination state.
 * Returns ['page','pages','offset','perPage','total','hasPrev','hasNext'].
 */
function paginate(int $total, int $perPage, int $currentPage): array
{
    $perPage = max(1, $perPage);
    $pages   = max(1, (int)ceil($total / $perPage));
    $page    = max(1, min($currentPage, $pages));
    $offset  = ($page - 1) * $perPage;

    return [
        'page'    => $page,
        'pages'   => $pages,
        'offset'  => $offset,
        'perPage' => $perPage,
        'total'   => $total,
        'hasPrev' => $page > 1,
        'hasNext' => $page < $pages,
    ];
}


function renderPagination(string $baseUrl, array $p, string $param = 'p'): string
{
    if ($p['pages'] <= 1) return '';

    $link = function (int $n) use ($baseUrl, $param) {
        $qs = $_GET;
        $qs[$param] = $n;
       
        $sep = str_contains($baseUrl, '?') ? '&' : '?';
        return $baseUrl . $sep . http_build_query($qs);
    };

    $html  = '<nav aria-label="Pagination"><ul class="pagination">';

    $html .= '<li class="page-item ' . ($p['hasPrev'] ? '' : 'disabled') . '">'
           . '<a class="page-link" href="' . e($link($p['page'] - 1)) . '">Previous</a></li>';

    for ($n = 1; $n <= $p['pages']; $n++) {
        $active = $n === $p['page'] ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '">'
               . '<a class="page-link" href="' . e($link($n)) . '">' . $n . '</a></li>';
    }

    $html .= '<li class="page-item ' . ($p['hasNext'] ? '' : 'disabled') . '">'
           . '<a class="page-link" href="' . e($link($p['page'] + 1)) . '">Next</a></li>';

    $html .= '</ul></nav>';
    return $html;
}