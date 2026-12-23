<?php
/**
 * SEO & AI-SEO (GEO) Metadata + JSON-LD Structured Data Engine
 * Strictly exposes PUBLIC content only (never leaks private/admin universes).
 */

declare(strict_types=1);

function site_origin_url(): string
{
    if (defined('SITE_CANONICAL_URL') && SITE_CANONICAL_URL !== '') {
        return SITE_CANONICAL_URL;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/[^a-zA-Z0-9.:-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
    return $scheme . '://' . $host . APP_BASE_URL;
}

function render_seo_head(array $meta = []): string
{
    $origin = site_origin_url();
    $title = trim((string)($meta['title'] ?? APP_NAME_EN));
    $desc = trim((string)($meta['description'] ?? 'The Parallel Universes of Atosh — A modular life blueprint tracking cybersecurity, teaching, Friday morning Gita School, farming chapters, Sohoj Web, telescope mission, YouTube channels, plans, and timestamped decisions.'));
    $desc = mb_substr(preg_replace('/\s+/', ' ', strip_tags($desc)) ?? $desc, 0, 160);
    $canonical = trim((string)($meta['canonical'] ?? ($origin . ($_SERVER['REQUEST_URI'] ?? '/'))));
    $robots = (string)($meta['robots'] ?? 'index, follow, max-image-preview:large, max-snippet:-1');
    $ogType = (string)($meta['og_type'] ?? 'website');
    $keywords = (string)($meta['keywords'] ?? 'Atosh Mohonto, Parallel Universes of Atosh, Cybersecurity Bangladesh, Gita School Nilphamari, Sohoj Web, Life Blueprint, Mushroom Farming, Telescope Mission, YouTube Creator');

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph'   => [
            [
                '@type'       => 'Person',
                '@id'         => $origin . '/#atosh',
                'name'        => 'Atosh Mohonto',
                'alternateName' => 'অতশ মোহন্ত',
                'description' => 'Cybersecurity enthusiast, teacher, founder of Friday Morning Gita School, Junior IT Executive in Nilphamari, co-founder of Sohoj Web, content creator & lifelong explorer.',
                'homeLocation' => ['@type' => 'Place', 'name' => 'Nilphamari, Bangladesh'],
                'url'         => $origin . '/',
            ],
            [
                '@type'       => 'WebSite',
                '@id'         => $origin . '/#website',
                'url'         => $origin . '/',
                'name'        => APP_NAME_EN,
                'alternateName' => APP_NAME_BN,
                'inLanguage'  => ['bn', 'en'],
                'publisher'   => ['@id' => $origin . '/#atosh'],
            ],
            [
                '@type'       => $meta['schema_type'] ?? 'WebPage',
                'name'        => $title,
                'description' => $desc,
                'url'         => $canonical,
                'isPartOf'    => ['@id' => $origin . '/#website'],
            ],
        ],
    ];

    if (!empty($meta['extra_schema']) && is_array($meta['extra_schema'])) {
        $jsonLd['@graph'][] = $meta['extra_schema'];
    }

    $out = [];
    $out[] = '<meta name="description" content="' . e($desc) . '">';
    $out[] = '<meta name="keywords" content="' . e($keywords) . '">';
    $out[] = '<meta name="author" content="Atosh Mohonto">';
    $out[] = '<meta name="robots" content="' . e($robots) . '">';
    $out[] = '<link rel="canonical" href="' . e($canonical) . '">';
    $out[] = '<meta property="og:site_name" content="' . e(APP_NAME_EN) . '">';
    $out[] = '<meta property="og:title" content="' . e($title) . '">';
    $out[] = '<meta property="og:description" content="' . e($desc) . '">';
    $out[] = '<meta property="og:type" content="' . e($ogType) . '">';
    $out[] = '<meta property="og:url" content="' . e($canonical) . '">';
    $out[] = '<meta property="og:locale" content="bn_BD">';
    $out[] = '<meta property="og:locale:alternate" content="en_US">';
    $out[] = '<meta name="twitter:card" content="summary_large_image">';
    $out[] = '<meta name="twitter:title" content="' . e($title) . '">';
    $out[] = '<meta name="twitter:description" content="' . e($desc) . '">';
    $out[] = '<link rel="alternate" type="text/plain" title="LLM Context (AI-SEO)" href="' . e(base_url('llms.txt')) . '">';
    $out[] = '<script type="application/ld+json">' . json_encode($jsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
    return implode("\n  ", $out);
}
