<?php
/**
 * The Parallel Universes of Atosh (দ্য প্যারালাল ইউনিভার্স অফ অতশ)
 * Entry Point & Clean Front-Controller Router
 *
 * Uses query-string routing (?route=...) so it runs seamlessly on both
 * local XAMPP and Hostinger shared hosting without mod_rewrite requirements.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$route = trim((string)($_GET['route'] ?? 'dashboard'));
if ($route === '') {
    $route = 'dashboard';
}

$routes = [
    'dashboard'       => '/modules/dashboard/index.php',
    'login'           => '/modules/auth/login.php',
    'logout'          => '/modules/auth/logout.php',
    'register'        => '/modules/auth/register.php',
    'universe_view'   => '/modules/universes/view.php',
    'universe_create' => '/modules/universes/create.php',
    'universe_edit'   => '/modules/universes/edit.php',
    'universe_delete' => '/modules/universes/delete.php',
    'roadmap'         => '/modules/roadmap/index.php',
    'equipment'       => '/modules/equipment/index.php',
    'savings'         => '/modules/savings/index.php',
    'obstacles'       => '/modules/obstacles/index.php',
    'features'        => '/modules/features/index.php',
    'inspiration'     => '/modules/inspiration/index.php',
    'journal'         => '/modules/journal/index.php',
    'media'           => '/modules/media/index.php',
    'plans'           => '/modules/plans/index.php',
    'multiverse'      => '/modules/multiverse/index.php',
    'clusters'        => '/modules/clusters/index.php',
    'gita_school'     => '/modules/gita_school/index.php',
    'finance'         => '/modules/finance/index.php',
    'invoice'         => '/modules/invoice/blueprint.php',
    'admin'           => '/modules/admin/index.php',
];

if (!array_key_exists($route, $routes)) {
    http_response_code(404);
    $pageTitle = '404 Not Found';
    $activeRoute = '';
    require APP_ROOT . '/includes/header.php';
    echo '<div class="glass-card rounded-2xl p-10 text-center max-w-lg mx-auto my-12">';
    echo '<div class="text-5xl mb-3">🕳️</div>';
    echo '<h1 class="text-2xl font-display font-bold mb-2">404 — Universe Not Found</h1>';
    echo '<p class="text-sm muted-text mb-5">এই ঠিকানায় কোনো প্যারালাল ইউনিভার্স খুঁজে পাওয়া যায়নি।</p>';
    echo '<a href="' . e(route_url('dashboard')) . '" class="btn-primary px-5 py-2 text-sm">Return to Dashboard</a>';
    echo '</div>';
    require APP_ROOT . '/includes/footer.php';
    exit;
}

require APP_ROOT . $routes[$route];
