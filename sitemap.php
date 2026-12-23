<?php
/**
 * Dynamic XML Sitemap (Strictly PUBLIC routes & universes only)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo_helper.php';

header('Content-Type: application/xml; charset=UTF-8');

$origin = site_origin_url();
$urls = [
    ['loc' => $origin . '/index.php?route=dashboard', 'priority' => '1.0', 'freq' => 'daily'],
    ['loc' => $origin . '/index.php?route=multiverse', 'priority' => '0.9', 'freq' => 'weekly'],
    ['loc' => $origin . '/index.php?route=clusters', 'priority' => '0.8', 'freq' => 'weekly'],
    ['loc' => $origin . '/index.php?route=journal', 'priority' => '0.8', 'freq' => 'weekly'],
    ['loc' => $origin . '/index.php?route=media', 'priority' => '0.8', 'freq' => 'weekly'],
    ['loc' => $origin . '/index.php?route=plans', 'priority' => '0.7', 'freq' => 'weekly'],
    ['loc' => $origin . '/llms.txt', 'priority' => '0.6', 'freq' => 'weekly'],
];

try {
    $pdo = get_db();
    $where = has_universe_column($pdo, 'visibility') ? "WHERE visibility = 'public'" : '';
    $stmt = $pdo->query("SELECT id, updated_at FROM universes {$where} ORDER BY id ASC");
    foreach ($stmt->fetchAll() as $u) {
        $urls[] = [
            'loc'      => $origin . '/index.php?route=universe_view&id=' . (int)$u['id'],
            'lastmod'  => !empty($u['updated_at']) ? date('Y-m-d', strtotime($u['updated_at'])) : date('Y-m-d'),
            'priority' => '0.8',
            'freq'     => 'weekly',
        ];
    }
} catch (Throwable $e) {
    // Graceful minimal sitemap if DB is unavailable
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $item) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($item['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    if (!empty($item['lastmod'])) {
        echo '    <lastmod>' . htmlspecialchars($item['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
    }
    echo '    <changefreq>' . $item['freq'] . "</changefreq>\n";
    echo '    <priority>' . $item['priority'] . "</priority>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
