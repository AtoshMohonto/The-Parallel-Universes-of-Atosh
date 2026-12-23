<?php
/**
 * Reusable Helper Functions, Security (CSRF, XSS), Currency (BDT ৳),
 * Multi-Metric Progress Engine, and Auth Utilities.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';

// -------------------------------------------------------------------------
// ESCAPING & URL HELPERS
// -------------------------------------------------------------------------
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $base = APP_BASE_URL;
    if ($path === '' || $path === '/') {
        return $base !== '' ? $base . '/' : '/';
    }
    if ($path[0] === '?') {
        return ($base !== '' ? $base : '') . '/index.php' . $path;
    }
    return ($base !== '' ? $base : '') . '/' . ltrim($path, '/');
}

function route_url(string $route, array $params = []): string
{
    $query = array_merge(['route' => $route], $params);
    return base_url('index.php?' . http_build_query($query));
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Only allow http/https URLs for external links to prevent javascript: XSS.
 */
function safe_url(?string $url): ?string
{
    if ($url === null) {
        return null;
    }
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : null;
}

// -------------------------------------------------------------------------
// CURRENCY FORMATTING (BDT ৳)
// -------------------------------------------------------------------------
function format_bdt(float|int|string|null $amount, bool $withDecimals = false): string
{
    $num = (float)($amount ?? 0);
    $neg = $num < 0;
    $abs = abs($num);

    $formatted = format_indian_number($abs, $withDecimals ? 2 : 0);
    return ($neg ? '-' : '') . '৳' . $formatted;
}

/**
 * South Asian / Bangladeshi comma grouping (e.g., 1,25,000 instead of 125,000).
 */
function format_indian_number(float $num, int $decimals = 0): string
{
    $parts = explode('.', number_format($num, $decimals, '.', ''));
    $intPart = $parts[0];
    $decPart = isset($parts[1]) ? '.' . $parts[1] : '';

    if (strlen($intPart) <= 3) {
        return $intPart . $decPart;
    }

    $lastThree = substr($intPart, -3);
    $remaining = substr($intPart, 0, -3);
    $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);

    return $remaining . ',' . $lastThree . $decPart;
}

function format_date_nice(?string $date): string
{
    if (empty($date)) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : e($date);
}

// -------------------------------------------------------------------------
// CSRF PROTECTION
// -------------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    }
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        if (defined('API_MODE') && API_MODE === true) {
            json_response(['ok' => false, 'error' => 'Invalid or expired CSRF token. Please refresh the page.'], 403);
        }
        set_flash('error', 'সিকিউরিটি টোকেন মেয়াদোত্তীর্ণ হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন। / Security token expired.');
        $referer = $_SERVER['HTTP_REFERER'] ?? route_url('dashboard');
        redirect($referer);
    }
}

// -------------------------------------------------------------------------
// FLASH MESSAGES
// -------------------------------------------------------------------------
function set_flash(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

// -------------------------------------------------------------------------
// JSON API RESPONSE
// -------------------------------------------------------------------------
function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// -------------------------------------------------------------------------
// AUTHENTICATION & ROLES
// -------------------------------------------------------------------------
function ensure_default_users(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count === 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                'Atosh (Admin)',
                DEFAULT_ADMIN_EMAIL,
                password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT),
                'admin',
            ]);
            $stmt->execute([
                'Guest Explorer',
                DEFAULT_VIEWER_EMAIL,
                password_hash(DEFAULT_VIEWER_PASS, PASSWORD_DEFAULT),
                'viewer',
            ]);
        }
    } catch (Throwable $e) {
        // Ignore if table doesn't exist yet (handled by installer/db error page)
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function require_admin(bool $isApi = false): void
{
    if (is_admin()) {
        return;
    }
    if ($isApi) {
        json_response([
            'ok' => false,
            'error' => 'Admin login required to modify data. / পরিবর্তন করতে অ্যাডমিন লগইন প্রয়োজন।',
            'auth_required' => true,
        ], 401);
    }
    set_flash('warning', 'এই কাজটি করতে অনুগ্রহ করে অ্যাডমিন অ্যাকাউন্টে লগইন করুন। / Please sign in as Admin to make changes.');
    redirect(route_url('login'));
}

// -------------------------------------------------------------------------
// LANGUAGE & THEME PREFERENCES
// -------------------------------------------------------------------------
function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? $_COOKIE['atosh_lang'] ?? 'bn';
    return in_array($lang, ['bn', 'en'], true) ? $lang : 'bn';
}

function universe_title(array $u, ?string $lang = null): string
{
    $lang = $lang ?? current_lang();
    if ($lang === 'en') {
        return trim((string)($u['title_en'] ?: $u['title_bn']));
    }
    return trim((string)($u['title_bn'] ?: $u['title_en']));
}

// -------------------------------------------------------------------------
// MULTI-METRIC PROGRESS & FINANCIAL CALCULATIONS
// -------------------------------------------------------------------------
function recalculate_universe_progress(PDO $pdo, int $universeId): int
{
    // Roadmap steps
    $stmt = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM roadmap_steps WHERE universe_id = ? GROUP BY status');
    $stmt->execute([$universeId]);
    $rm = ['todo' => 0, 'in_progress' => 0, 'done' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $rm[$row['status']] = (int)$row['cnt'];
    }
    $rmTotal = $rm['todo'] + $rm['in_progress'] + $rm['done'];
    $rmScore = $rm['done'] + ($rm['in_progress'] * 0.5);

    // Equipment items
    $stmt = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM equipment_items WHERE universe_id = ? GROUP BY status');
    $stmt->execute([$universeId]);
    $eq = ['pending' => 0, 'purchased' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $eq[$row['status']] = (int)$row['cnt'];
    }
    $eqTotal = $eq['pending'] + $eq['purchased'];
    $eqScore = $eq['purchased'];

    // App features
    $stmt = $pdo->prepare('SELECT status, COUNT(*) AS cnt FROM app_features WHERE universe_id = ? GROUP BY status');
    $stmt->execute([$universeId]);
    $ft = ['planned' => 0, 'building' => 0, 'completed' => 0];
    foreach ($stmt->fetchAll() as $row) {
        $ft[$row['status']] = (int)$row['cnt'];
    }
    $ftTotal = $ft['planned'] + $ft['building'] + $ft['completed'];
    $ftScore = $ft['completed'] + ($ft['building'] * 0.5);

    $totalItems = $rmTotal + $eqTotal + $ftTotal;
    $totalScore = $rmScore + $eqScore + $ftScore;

    $percent = $totalItems > 0 ? (int)round(($totalScore / $totalItems) * 100) : 0;
    $percent = max(0, min(100, $percent));

    $upd = $pdo->prepare('UPDATE universes SET progress_percent = ? WHERE id = ?');
    $upd->execute([$percent, $universeId]);

    return $percent;
}

/**
 * Fetch comprehensive financials for a single universe.
 */
function get_universe_financials(PDO $pdo, int $universeId, array $universeRow): array
{
    $stmt = $pdo->prepare(
        'SELECT
            COALESCE(SUM(estimated_cost), 0) AS est_total,
            COALESCE(SUM(actual_cost), 0) AS actual_total,
            COALESCE(SUM(CASE WHEN status = "purchased" THEN COALESCE(NULLIF(actual_cost, 0), estimated_cost) ELSE 0 END), 0) AS spent_on_purchased,
            COALESCE(SUM(CASE WHEN status = "pending" THEN estimated_cost ELSE 0 END), 0) AS pending_est,
            COUNT(*) AS item_count,
            COALESCE(SUM(CASE WHEN status = "purchased" THEN 1 ELSE 0 END), 0) AS purchased_count
         FROM equipment_items
         WHERE universe_id = ?'
    );
    $stmt->execute([$universeId]);
    $eq = $stmt->fetch() ?: [];

    $equipmentEst = (float)($eq['est_total'] ?? 0);
    $targetBudget = (float)($universeRow['target_budget'] ?? 0);
    $effectiveBudget = $equipmentEst > 0 ? max($equipmentEst, $targetBudget) : $targetBudget;
    // Display total itemized budget as equipment sum if items exist, else target budget
    $totalBudget = $equipmentEst > 0 ? $equipmentEst : $targetBudget;
    $actualSpent = (float)($eq['actual_total'] ?? 0);
    $allocatedSavings = (float)($universeRow['allocated_savings'] ?? 0);
    $remainingNeeded = max(0.0, $totalBudget - $allocatedSavings);
    $savingsPercent = $totalBudget > 0 ? min(100, (int)round(($allocatedSavings / $totalBudget) * 100)) : ($allocatedSavings > 0 ? 100 : 0);

    return [
        'equipment_estimated' => $equipmentEst,
        'target_budget'       => $targetBudget,
        'effective_budget'    => $effectiveBudget,
        'total_budget'        => $totalBudget,
        'actual_spent'        => $actualSpent,
        'pending_estimated'   => (float)($eq['pending_est'] ?? 0),
        'allocated_savings'   => $allocatedSavings,
        'remaining_needed'    => $remainingNeeded,
        'savings_percent'     => $savingsPercent,
        'item_count'          => (int)($eq['item_count'] ?? 0),
        'purchased_count'     => (int)($eq['purchased_count'] ?? 0),
    ];
}

/**
 * Cached check for table existence (keeps app resilient before v2 migration runs).
 */
function has_db_table(PDO $pdo, string $table): bool
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
                $cache[(string)$t] = true;
            }
        } catch (Throwable $e) {
            return false;
        }
    }
    return isset($cache[$table]);
}

/**
 * Cached check for columns on `universes` table (keeps app resilient before v2 migration runs).
 */
function has_universe_column(PDO $pdo, string $column): bool
{
    static $cols = null;
    if ($cols === null) {
        $cols = [];
        try {
            foreach ($pdo->query('SHOW COLUMNS FROM `universes`')->fetchAll(PDO::FETCH_COLUMN) as $c) {
                $cols[(string)$c] = true;
            }
        } catch (Throwable $e) {
            return false;
        }
    }
    return isset($cols[$column]);
}

/**
 * Fetch global site settings with safe fallbacks.
 */
function get_site_settings(PDO $pdo): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $settings = [
        'schema_version'      => '1.x',
        'site_name_bn'        => APP_NAME_BN,
        'site_name_en'        => APP_NAME_EN,
        'owner_tagline_bn'    => 'স্বপ্ন, পরিকল্পনা ও জীবনের ব্লুপ্রিন্ট',
        'owner_tagline_en'    => 'Dreams, Roadmaps & Life Blueprints',
        'fb_group_url'        => FB_GROUP_URL,
        'youtube_channel_url' => 'https://www.youtube.com/',
        'default_visibility'  => 'public',
    ];
    if (has_db_table($pdo, 'site_settings')) {
        try {
            $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
            foreach ($rows as $r) {
                $settings[(string)$r['setting_key']] = (string)($r['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            // Keep defaults
        }
    }
    return $settings;
}

/**
 * SQL condition fragment hiding private universes from non-admin viewers.
 */
function visibility_sql_clause(PDO $pdo, string $alias = 'u', bool $wherePrefix = false): string
{
    if (is_admin() || !has_universe_column($pdo, 'visibility')) {
        return '';
    }
    $col = $alias !== '' ? "{$alias}.visibility" : 'visibility';
    return ($wherePrefix ? ' WHERE ' : ' AND ') . "{$col} = 'public'";
}

/**
 * Check whether the current user is allowed to view a given universe row.
 */
function can_view_universe(array $universe): bool
{
    if (is_admin()) {
        return true;
    }
    return ($universe['visibility'] ?? 'public') !== 'private';
}

/**
 * Get all universes enriched with counts & live financial stats.
 */
function fetch_all_universes_with_stats(PDO $pdo, ?bool $includePrivate = null): array
{
    $showPrivate = $includePrivate ?? is_admin();
    $where = '';
    if (!$showPrivate && has_universe_column($pdo, 'visibility')) {
        $where = "WHERE u.visibility = 'public'";
    }

    $hasPosts = has_db_table($pdo, 'universe_posts');
    $hasMedia = has_db_table($pdo, 'universe_media');
    $postsSub = $hasPosts ? '(SELECT COUNT(*) FROM universe_posts p WHERE p.universe_id = u.id) AS posts_total,' : '0 AS posts_total,';
    $mediaSub = $hasMedia ? '(SELECT COUNT(*) FROM universe_media m WHERE m.universe_id = u.id) AS media_total,' : '0 AS media_total,';

    $sql = "
        SELECT u.*,
            (SELECT COUNT(*) FROM roadmap_steps r WHERE r.universe_id = u.id) AS roadmap_total,
            (SELECT COUNT(*) FROM roadmap_steps r WHERE r.universe_id = u.id AND r.status = 'done') AS roadmap_done,
            (SELECT COUNT(*) FROM roadmap_steps r WHERE r.universe_id = u.id AND r.status = 'in_progress') AS roadmap_in_progress,
            (SELECT COUNT(*) FROM obstacles o WHERE o.universe_id = u.id) AS obstacles_total,
            (SELECT COUNT(*) FROM obstacles o WHERE o.universe_id = u.id AND o.status = 'open') AS obstacles_open,
            (SELECT COUNT(*) FROM app_features f WHERE f.universe_id = u.id) AS features_total,
            (SELECT COUNT(*) FROM app_features f WHERE f.universe_id = u.id AND f.status = 'completed') AS features_done,
            (SELECT COUNT(*) FROM equipment_items e WHERE e.universe_id = u.id) AS equipment_total,
            (SELECT COUNT(*) FROM equipment_items e WHERE e.universe_id = u.id AND e.status = 'purchased') AS equipment_purchased,
            (SELECT COALESCE(SUM(e.estimated_cost), 0) FROM equipment_items e WHERE e.universe_id = u.id) AS equipment_est_total,
            (SELECT COALESCE(SUM(e.actual_cost), 0) FROM equipment_items e WHERE e.universe_id = u.id) AS equipment_actual_total,
            {$postsSub}
            {$mediaSub}
            (SELECT COUNT(*) FROM inspirations i WHERE i.universe_id = u.id) AS inspirations_total
        FROM universes u
        {$where}
        ORDER BY u.is_idea_spark ASC, u.status = 'active' DESC, u.id ASC
    ";
    $rows = $pdo->query($sql)->fetchAll();

    foreach ($rows as &$r) {
        $eqEst = (float)$r['equipment_est_total'];
        $target = (float)$r['target_budget'];
        $r['total_budget'] = $eqEst > 0 ? $eqEst : $target;
        $r['remaining_needed'] = max(0.0, $r['total_budget'] - (float)$r['allocated_savings']);
        $r['savings_percent'] = $r['total_budget'] > 0
            ? min(100, (int)round(((float)$r['allocated_savings'] / $r['total_budget']) * 100))
            : ((float)$r['allocated_savings'] > 0 ? 100 : 0);
        if (!isset($r['universe_type']) || $r['universe_type'] === '') {
            $r['universe_type'] = ((int)($r['is_idea_spark'] ?? 0) === 1) ? 'idea_spark' : 'active_career';
        }
        if (!isset($r['visibility']) || $r['visibility'] === '') {
            $r['visibility'] = 'public';
        }
    }
    unset($r);

    return $rows;
}

function get_categories_list(): array
{
    return [
        'Cybersecurity'   => ['bn' => 'সাইবার সিকিউরিটি', 'en' => 'Cybersecurity'],
        'Career & Job'    => ['bn' => 'ক্যারিয়ার ও চাকরি', 'en' => 'Career & Job'],
        'Science & Space' => ['bn' => 'বিজ্ঞান ও মহাকাশ', 'en' => 'Science & Space'],
        'Health'          => ['bn' => 'স্বাস্থ্য ও চিকিৎসা', 'en' => 'Health'],
        'Finance'         => ['bn' => 'অর্থনীতি ও ব্যাংকিং', 'en' => 'Finance'],
        'Arts & Culture'  => ['bn' => 'সংগীত ও শিল্পকলা', 'en' => 'Arts & Culture'],
        'Environment'     => ['bn' => 'কৃষি ও পরিবেশ', 'en' => 'Environment'],
        'Education'       => ['bn' => 'শিক্ষা ও আধ্যাত্মিকতা', 'en' => 'Education'],
        'Technology'      => ['bn' => 'কোডিং ও প্রযুক্তি', 'en' => 'Technology'],
        'Travel'          => ['bn' => 'ভ্রমণ ও অনুসন্ধান', 'en' => 'Travel'],
        'Adventure'       => ['bn' => 'বাইক ও অ্যাডভেঞ্চার', 'en' => 'Adventure'],
        'Media & Gaming'  => ['bn' => 'ইউটিউব, মিডিয়া ও গেমিং', 'en' => 'Media & Gaming'],
        'Business'        => ['bn' => 'খাদ্য ও ব্যবসা', 'en' => 'Business'],
        'Agriculture'     => ['bn' => 'আধুনিক ও সিজনাল কৃষি', 'en' => 'Agriculture'],
        'General'         => ['bn' => 'সাধারণ / স্বপ্ন', 'en' => 'General'],
    ];
}

function get_universe_types_list(): array
{
    return [
        'active_career' => ['icon' => '🚀', 'class' => 'badge-indigo',  'bn' => 'চলমান ক্যারিয়ার',     'en' => 'Active Career'],
        'past_chapter'  => ['icon' => '🕰️', 'class' => 'badge-purple',  'bn' => 'অতীতের অধ্যায়',      'en' => 'Past Chapter'],
        'seasonal'      => ['icon' => '🌦️', 'class' => 'badge-emerald', 'bn' => 'সিজনাল কাজ',         'en' => 'Seasonal Venture'],
        'goal_project'  => ['icon' => '🎯', 'class' => 'badge-cyan',    'bn' => 'লক্ষ্য ও স্বপ্ন মিশন', 'en' => 'Goal Project'],
        'media_channel' => ['icon' => '📺', 'class' => 'badge-rose',    'bn' => 'ইউটিউব ও মিডিয়া',    'en' => 'Media Channel'],
        'idea_spark'    => ['icon' => '✨', 'class' => 'badge-amber',   'bn' => 'আইডিয়া স্পার্ক',     'en' => 'Idea Spark'],
    ];
}

function universe_type_meta(string $type): array
{
    $list = get_universe_types_list();
    return $list[$type] ?? $list['active_career'];
}

function render_type_badge(string $type): string
{
    $m = universe_type_meta($type);
    return sprintf(
        '<span class="glass-badge %s" data-bn="%s" data-en="%s">%s</span>',
        e($m['class']),
        e($m['icon'] . ' ' . $m['bn']),
        e($m['icon'] . ' ' . $m['en']),
        e($m['icon'] . ' ' . (current_lang() === 'en' ? $m['en'] : $m['bn']))
    );
}

function render_visibility_badge(string $visibility): string
{
    $isPrivate = ($visibility === 'private');
    $cls = $isPrivate ? 'badge-rose' : 'badge-emerald';
    $bn = $isPrivate ? '🔒 প্রাইভেট' : '🌐 পাবলিক';
    $en = $isPrivate ? '🔒 Private' : '🌐 Public';
    return sprintf(
        '<span class="glass-badge %s" data-bn="%s" data-en="%s">%s</span>',
        e($cls),
        e($bn),
        e($en),
        e(current_lang() === 'en' ? $en : $bn)
    );
}

function format_period_range(?string $startDate, ?string $endDate): string
{
    $s = !empty($startDate) ? date('M Y', strtotime($startDate)) : '';
    $e = !empty($endDate) ? date('M Y', strtotime($endDate)) : '';
    if ($s !== '' && $e !== '') {
        return "{$s} — {$e}";
    }
    if ($s !== '') {
        return "{$s} — Present";
    }
    if ($e !== '') {
        return "Until {$e}";
    }
    return '';
}

function get_ended_statuses(): array
{
    return ['collapsed', 'big_crunch', 'void', 'abyss'];
}

function is_ended_universe(array|string $uOrStatus): bool
{
    $status = is_array($uOrStatus) ? (string)($uOrStatus['status'] ?? '') : $uOrStatus;
    return in_array($status, get_ended_statuses(), true);
}

function get_all_universe_statuses(): array
{
    return ['exploring', 'active', 'paused', 'completed', 'collapsed', 'big_crunch', 'void', 'abyss'];
}

function fetch_clusters(PDO $pdo): array
{
    if (!has_db_table($pdo, 'universe_clusters')) {
        return [];
    }
    try {
        return $pdo->query('SELECT * FROM universe_clusters ORDER BY is_archive ASC, sort_order ASC, id ASC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function cluster_title(array $c, ?string $lang = null): string
{
    $lang = $lang ?? current_lang();
    return $lang === 'en'
        ? trim((string)($c['name_en'] ?: $c['name_bn']))
        : trim((string)($c['name_bn'] ?: $c['name_en']));
}

function cluster_color_border(string $color): string
{
    return match ($color) {
        'emerald' => 'border-emerald-400/40',
        'cyan'    => 'border-cyan-400/40',
        'amber'   => 'border-amber-400/40',
        'rose'    => 'border-rose-400/40',
        'purple'  => 'border-purple-400/40',
        'slate'   => 'border-slate-400/35',
        default   => 'border-indigo-400/40',
    };
}

function status_badge_meta(string $status): array
{
    return match ($status) {
        'active'      => ['class' => 'badge-emerald', 'bn' => 'সক্রিয়',          'en' => 'Active'],
        'exploring'   => ['class' => 'badge-cyan',    'bn' => 'অন্বেষণাধীন',     'en' => 'Exploring'],
        'paused'      => ['class' => 'badge-amber',   'bn' => 'স্থগিত',          'en' => 'Paused'],
        'collapsed'   => ['class' => 'badge-rose',    'bn' => '💥 কোল্যাপস',     'en' => '💥 Collapsed'],
        'big_crunch'  => ['class' => 'badge-purple',  'bn' => '🌀 বিগ ক্রাঞ্চ',  'en' => '🌀 Big Crunch'],
        'void'        => ['class' => 'badge-slate',   'bn' => '🌑 ভয়েড',         'en' => '🌑 Void'],
        'abyss'       => ['class' => 'badge-slate',   'bn' => '🕳️ অ্যাবাইস',      'en' => '🕳️ Abyss'],
        'public'      => ['class' => 'badge-emerald', 'bn' => '🌐 পাবলিক',       'en' => '🌐 Public'],
        'private'     => ['class' => 'badge-rose',    'bn' => '🔒 প্রাইভেট',      'en' => '🔒 Private'],
        'done', 'completed', 'purchased', 'resolved'
                      => ['class' => 'badge-emerald', 'bn' => match ($status) {
                          'purchased' => 'কেনা হয়েছে',
                          'resolved'  => 'সমাধানকৃত',
                          default     => 'সম্পন্ন',
                      }, 'en' => ucfirst($status)],
        'in_progress', 'building', 'mitigated'
                      => ['class' => 'badge-indigo',  'bn' => match ($status) {
                          'building'  => 'তৈরি হচ্ছে',
                          'mitigated' => 'নিয়ন্ত্রিত',
                          default     => 'চলমান',
                      }, 'en' => str_replace('_', ' ', ucfirst($status))],
        'high'        => ['class' => 'badge-rose',    'bn' => 'উচ্চ', 'en' => 'High'],
        'medium'      => ['class' => 'badge-amber',   'bn' => 'মাঝারি', 'en' => 'Medium'],
        'low'         => ['class' => 'badge-slate',   'bn' => 'কম', 'en' => 'Low'],
        'mvp'         => ['class' => 'badge-rose',    'bn' => 'MVP', 'en' => 'MVP'],
        'core'        => ['class' => 'badge-indigo',  'bn' => 'Core', 'en' => 'Core'],
        'future'      => ['class' => 'badge-cyan',    'bn' => 'Future', 'en' => 'Future'],
        'open'        => ['class' => 'badge-rose',    'bn' => 'খোলা / সমাধান বাকি', 'en' => 'Open'],
        'pending'     => ['class' => 'badge-amber',   'bn' => 'বাকি আছে', 'en' => 'Pending'],
        'planned'     => ['class' => 'badge-slate',   'bn' => 'পরিকল্পিত', 'en' => 'Planned'],
        'todo'        => ['class' => 'badge-slate',   'bn' => 'করতে হবে', 'en' => 'To Do'],
        default       => ['class' => 'badge-slate',   'bn' => $status, 'en' => ucfirst($status)],
    };
}

function generate_blueprint_ref(int $universeId): string
{
    return sprintf('ATOSH-UNIV-%04d-%s', $universeId, date('Ymd'));
}

function render_badge(string $status): string
{
    $m = status_badge_meta($status);
    return sprintf(
        '<span class="glass-badge %s" data-bn="%s" data-en="%s">%s</span>',
        e($m['class']),
        e($m['bn']),
        e($m['en']),
        e(current_lang() === 'en' ? $m['en'] : $m['bn'])
    );
}
