<?php
/**
 * Global HTML Header, Tailwind CDN, Fonts, Theme/Lang Pre-Loader & Navigation
 */
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

$pageTitle = $pageTitle ?? APP_NAME_EN;
$activeRoute = $activeRoute ?? 'dashboard';
$lang = current_lang();
$user = current_user();
$isAdmin = is_admin();
$flashes = get_flashes();
$categoriesList = get_categories_list();
$siteSettings = (isset($pdo) && $pdo instanceof PDO) ? get_site_settings($pdo) : [
    'site_name_bn'     => APP_NAME_BN,
    'site_name_en'     => APP_NAME_EN,
    'owner_tagline_bn' => 'স্বপ্ন, পরিকল্পনা ও জীবনের ব্লুপ্রিন্ট',
    'owner_tagline_en' => 'Dreams, Roadmaps & Life Blueprints',
];
require_once APP_ROOT . '/includes/seo_helper.php';
$seoMeta = $seoMeta ?? [];
if (empty($seoMeta['title'])) {
    $seoMeta['title'] = $pageTitle . ' — ' . APP_NAME_EN;
}
if ($isAdmin && in_array($activeRoute, ['admin', 'finance', 'gita_school'], true)) {
    $seoMeta['robots'] = 'noindex, nofollow';
}
$switcherUniverses = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $swWhere = visibility_sql_clause($pdo, '', true);
        $switcherUniverses = $pdo->query("SELECT id, icon, title_bn, title_en FROM universes{$swWhere} ORDER BY status = 'active' DESC, id ASC")->fetchAll();
    } catch (Throwable $e) {
        $switcherUniverses = [];
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#6366f1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="base-url" content="<?= e(base_url('')) ?>">
  <meta name="api-url" content="<?= e(base_url('api/ajax_handlers.php')) ?>">
  <meta name="is-admin" content="<?= $isAdmin ? '1' : '0' ?>">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME_EN) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(base_url('assets/icon.svg')) ?>">
  <link rel="manifest" href="<?= e(base_url('manifest.json')) ?>">
  <link rel="apple-touch-icon" href="<?= e(base_url('assets/icon.svg')) ?>">
  <?= render_seo_head($seoMeta) ?>

  <!-- Google Fonts: Space Grotesk + Inter + Hind Siliguri (crisp Bengali typography) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

  <!-- Tailwind CSS via CDN (No Node build step required) -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: ['attribute', 'data-theme="dark"'],
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Hind Siliguri"', '"Inter"', 'system-ui', 'sans-serif'],
            display: ['"Space Grotesk"', '"Hind Siliguri"', 'sans-serif'],
          },
          colors: {
            cosmic: {
              950: '#040712',
              900: '#080e24',
              800: '#0f172a',
            }
          }
        }
      }
    };
  </script>

  <!-- Prevent theme/language flash on page load -->
  <script>
    (function () {
      try {
        var t = localStorage.getItem('atosh_theme') || 'dark';
        document.documentElement.setAttribute('data-theme', t);
        var l = localStorage.getItem('atosh_lang') || '<?= e($lang) ?>';
        document.documentElement.setAttribute('lang', l);
        document.documentElement.setAttribute('data-lang', l);
      } catch (e) {}
    })();
  </script>

  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=' . APP_VERSION)) ?>">
</head>
<body class="antialiased min-h-screen flex flex-col">
  <!-- Cosmic Starfield & Aurora Background (hidden on print) -->
  <canvas id="starfield-canvas" class="no-print" aria-hidden="true"></canvas>
  <div class="aurora-layer no-print" aria-hidden="true">
    <div class="aurora-orb aurora-1"></div>
    <div class="aurora-orb aurora-2"></div>
    <div class="aurora-orb aurora-3"></div>
  </div>

  <!-- Top Navigation Bar -->
  <header class="site-header sticky top-0 z-40 no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16 gap-3">

        <!-- Brand Logo -->
        <a href="<?= e(route_url('dashboard')) ?>" class="flex items-center gap-3 group shrink-0">
          <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-indigo-500 via-purple-500 to-cyan-400 flex items-center justify-center text-xl shadow-lg shadow-indigo-500/30 group-hover:scale-105 transition-transform">
            🌌
          </div>
          <div class="leading-tight hidden sm:block">
            <div class="font-display font-bold text-base tracking-tight brand-title"
                 data-bn="<?= e($siteSettings['site_name_bn'] ?: APP_NAME_BN) ?>"
                 data-en="<?= e($siteSettings['site_name_en'] ?: APP_NAME_EN) ?>">
              <?= e($lang === 'en' ? ($siteSettings['site_name_en'] ?: APP_NAME_EN) : ($siteSettings['site_name_bn'] ?: APP_NAME_BN)) ?>
            </div>
            <div class="text-[11px] muted-text"
                 data-bn="<?= e($siteSettings['owner_tagline_bn'] ?: 'স্বপ্ন, পরিকল্পনা ও জীবনের ব্লুপ্রিন্ট') ?>"
                 data-en="<?= e($siteSettings['owner_tagline_en'] ?: 'Dreams, Roadmaps & Life Blueprints') ?>">
              <?= e($lang === 'en' ? ($siteSettings['owner_tagline_en'] ?: 'Dreams, Roadmaps & Life Blueprints') : ($siteSettings['owner_tagline_bn'] ?: 'স্বপ্ন, পরিকল্পনা ও জীবনের ব্লুপ্রিন্ট')) ?>
            </div>
          </div>
        </a>

        <!-- Desktop Nav Links -->
        <nav class="hidden xl:flex items-center gap-1" aria-label="Primary">
          <?php
          $navItems = [
              ['route' => 'dashboard',   'icon' => '🪐', 'bn' => 'ড্যাশবোর্ড',     'en' => 'Dashboard'],
              ['route' => 'clusters',    'icon' => '🕳️', 'bn' => 'ক্লাস্টার ও ভয়েড', 'en' => 'Clusters'],
              ['route' => 'multiverse',  'icon' => '🌳', 'bn' => 'ব্রাঞ্চ ম্যাপ',  'en' => 'Multiverse'],
              ['route' => 'journal',     'icon' => '📝', 'bn' => 'জার্নাল',        'en' => 'Journal'],
              ['route' => 'media',       'icon' => '🎞️', 'bn' => 'প্লেলিস্ট',      'en' => 'Playlist'],
              ['route' => 'plans',       'icon' => '🗓️', 'bn' => 'প্ল্যানার',      'en' => 'Plans'],
              ['route' => 'roadmap',     'icon' => '🗺️', 'bn' => 'রোডম্যাপ',       'en' => 'Roadmap'],
          ];
          if ($isAdmin) {
              $navItems[] = ['route' => 'gita_school', 'icon' => '🕉️', 'bn' => 'গীতা স্কুল', 'en' => 'Gita School'];
              $navItems[] = ['route' => 'finance',     'icon' => '💳', 'bn' => 'ফাইন্যান্স',  'en' => 'Finance'];
          }
          foreach ($navItems as $item):
              $isActive = ($activeRoute === $item['route']);
          ?>
            <a href="<?= e(route_url($item['route'])) ?>"
               class="nav-pill <?= $isActive ? 'active' : '' ?>">
              <span><?= $item['icon'] ?></span>
              <span data-bn="<?= e($item['bn']) ?>" data-en="<?= e($item['en']) ?>">
                <?= e($lang === 'en' ? $item['en'] : $item['bn']) ?>
              </span>
            </a>
          <?php endforeach; ?>
        </nav>

        <!-- Right Controls -->
        <div class="flex items-center gap-2">
          <!-- Quick Universe Switcher -->
          <?php if (!empty($switcherUniverses)): ?>
            <select aria-label="Switch universe"
                    onchange="if(this.value) window.location.href=this.value;"
                    class="hidden lg:block form-input text-xs py-1.5 px-2 h-9 max-w-[145px]">
              <option value="">⇄ Switch...</option>
              <?php foreach ($switcherUniverses as $sw): ?>
                <option value="<?= e(route_url('universe_view', ['id' => (int)$sw['id']])) ?>">
                  <?= e($sw['icon'] . ' ' . universe_title($sw, $lang)) ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>

          <!-- Quick-Add Dream / Idea Spark -->
          <button type="button"
                  onclick="openQuickSparkModal()"
                  class="btn-primary text-xs sm:text-sm px-3 sm:px-3.5 py-2 flex items-center gap-1.5 whitespace-nowrap"
                  title="Shortcut: N">
            <span>✨</span>
            <span class="hidden md:inline" data-bn="আইডিয়া যোগ করুন" data-en="Add Spark">
              <?= $lang === 'en' ? 'Add Spark' : 'আইডিয়া যোগ করুন' ?>
            </span>
            <span class="md:hidden">+</span>
          </button>

          <!-- Bilingual Toggle (BN / EN) -->
          <button type="button"
                  id="lang-toggle-btn"
                  onclick="toggleLanguage()"
                  class="icon-pill text-xs font-bold px-2.5 h-9"
                  title="Switch Bengali / English">
            <?= $lang === 'en' ? 'বাংলা' : 'EN' ?>
          </button>

          <!-- Day / Night Toggle -->
          <button type="button"
                  id="theme-toggle-btn"
                  onclick="toggleTheme()"
                  class="icon-pill w-9 h-9 text-base"
                  title="Toggle Day / Night Mode"
                  aria-label="Toggle theme">
            <span id="theme-icon">☀️</span>
          </button>

          <!-- Auth Status / Menu -->
          <?php if ($user): ?>
            <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-white/10">
              <?php if ($isAdmin): ?>
                <a href="<?= e(route_url('admin')) ?>"
                   class="icon-pill px-2.5 h-9 text-xs font-semibold <?= $activeRoute === 'admin' ? 'bg-indigo-500/30 border-indigo-400/60 text-white' : 'text-indigo-300 border-indigo-400/30' ?>"
                   title="Admin Control Panel">
                  <span>👑</span>
                  <span data-bn="অ্যাডমিন" data-en="Admin"><?= $lang === 'en' ? 'Admin' : 'অ্যাডমিন' ?></span>
                </a>
              <?php else: ?>
                <span class="text-xs px-2.5 py-1 rounded-full bg-slate-500/20 text-slate-300 border border-slate-400/30">
                  👁️ Guest
                </span>
              <?php endif; ?>
              <a href="<?= e(route_url('logout')) ?>" class="icon-pill px-2.5 h-9 text-xs"
                 data-bn="লগআউট" data-en="Logout">
                <?= $lang === 'en' ? 'Logout' : 'লগআউট' ?>
              </a>
            </div>
          <?php else: ?>
            <a href="<?= e(route_url('login')) ?>" class="btn-glass px-3 h-9 text-xs flex items-center gap-1"
               data-bn="লগইন" data-en="Login">
              <span>🔐</span>
              <span class="hidden sm:inline"><?= $lang === 'en' ? 'Login' : 'লগইন' ?></span>
            </a>
          <?php endif; ?>

          <!-- Mobile Nav Toggle -->
          <button type="button"
                  onclick="toggleMobileNav()"
                  class="xl:hidden icon-pill w-9 h-9 text-lg"
                  aria-label="Open menu">
            ☰
          </button>
        </div>
      </div>

      <!-- Mobile Dropdown Nav -->
      <div id="mobile-nav" class="hidden xl:hidden pb-4 pt-2 border-t border-white/10">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <?php foreach ($navItems as $item):
              $isActive = ($activeRoute === $item['route']);
          ?>
            <a href="<?= e(route_url($item['route'])) ?>"
               class="nav-pill justify-start <?= $isActive ? 'active' : '' ?>">
              <span><?= $item['icon'] ?></span>
              <span data-bn="<?= e($item['bn']) ?>" data-en="<?= e($item['en']) ?>">
                <?= e($lang === 'en' ? $item['en'] : $item['bn']) ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
        <div class="mt-3 flex items-center justify-between text-xs pt-2 border-t border-white/10">
          <?php if ($user): ?>
            <div class="flex items-center gap-2">
              <span class="muted-text"><?= e($user['name']) ?> (<?= e(ucfirst($user['role'])) ?>)</span>
              <?php if ($isAdmin): ?>
                <a href="<?= e(route_url('admin')) ?>" class="text-indigo-300 font-semibold underline" data-bn="👑 অ্যাডমিন" data-en="👑 Admin">👑 Admin</a>
              <?php endif; ?>
            </div>
            <a href="<?= e(route_url('logout')) ?>" class="text-rose-400 font-semibold" data-bn="লগআউট" data-en="Logout">Logout</a>
          <?php else: ?>
            <span class="muted-text" data-bn="গেস্ট ভিউ (শুধু দেখার জন্য)" data-en="Guest View (Read-only)">Guest View (Read-only)</span>
            <a href="<?= e(route_url('login')) ?>" class="text-cyan-400 font-semibold" data-bn="অ্যাডমিন লগইন →" data-en="Admin Login →">Admin Login →</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </header>

  <!-- Guest Mode Notice Banner (subtle, only when not admin) -->
  <?php if (!$isAdmin && !in_array($activeRoute, ['login', 'register', 'invoice'], true)): ?>
    <div class="no-print border-b border-cyan-400/15 bg-cyan-500/5">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
        <span class="muted-text flex items-center gap-1.5">
          <span>👁️</span>
          <span data-bn="আপনি বর্তমানে গেস্ট/ভিউয়ার মোডে আছেন। নতুন আইডিয়া যোগ বা আপডেট করতে অ্যাডমিন হিসেবে লগইন করুন।"
                data-en="You are browsing in Guest/Read-only mode. Sign in as Admin to add, edit, or toggle items.">
            <?= $lang === 'en'
                ? 'You are browsing in Guest/Read-only mode. Sign in as Admin to add, edit, or toggle items.'
                : 'আপনি বর্তমানে গেস্ট/ভিউয়ার মোডে আছেন। নতুন আইডিয়া যোগ বা আপডেট করতে অ্যাডমিন হিসেবে লগইন করুন।' ?>
          </span>
        </span>
        <a href="<?= e(route_url('login')) ?>" class="text-cyan-400 hover:text-cyan-300 font-semibold underline underline-offset-2"
           data-bn="অ্যাডমিন লগইন" data-en="Admin Login">
          <?= $lang === 'en' ? 'Admin Login' : 'অ্যাডমিন লগইন' ?>
        </a>
      </div>
    </div>
  <?php endif; ?>

  <!-- Flash Messages -->
  <?php if (!empty($flashes)): ?>
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4 space-y-2 no-print">
      <?php foreach ($flashes as $f):
          $color = match ($f['type']) {
              'success' => 'border-emerald-400/40 bg-emerald-500/15 text-emerald-200',
              'error'   => 'border-rose-400/40 bg-rose-500/15 text-rose-200',
              'warning' => 'border-amber-400/40 bg-amber-500/15 text-amber-200',
              default   => 'border-cyan-400/40 bg-cyan-500/15 text-cyan-200',
          };
      ?>
        <div class="glass-card rounded-xl px-4 py-3 border <?= $color ?> text-sm flex items-center justify-between gap-3">
          <span><?= e($f['message']) ?></span>
          <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100 text-lg leading-none">&times;</button>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Main Content Container -->
  <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 relative z-10">
