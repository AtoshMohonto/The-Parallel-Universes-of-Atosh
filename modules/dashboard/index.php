<?php
/**
 * Main Cosmic Dashboard — All Parallel Universes & Dream / Idea Sparks
 */
$pdo = get_db();
ensure_default_users($pdo);

$universes = fetch_all_universes_with_stats($pdo);
$lang = current_lang();

// Compute aggregate dashboard KPIs
$totalCount = count($universes);
$coreCount = 0;
$sparkCount = 0;
$totalBudget = 0.0;
$totalSavings = 0.0;
$totalRemaining = 0.0;
$sumProgress = 0;
$totalOpenObstacles = 0;
$activeCount = 0;

$categoriesUsed = [];
foreach ($universes as $u) {
    if ((int)$u['is_idea_spark'] === 1) {
        $sparkCount++;
    } else {
        $coreCount++;
    }
    if ($u['status'] === 'active') {
        $activeCount++;
    }
    $totalBudget += (float)$u['total_budget'];
    $totalSavings += (float)$u['allocated_savings'];
    $totalRemaining += (float)$u['remaining_needed'];
    $sumProgress += (int)$u['progress_percent'];
    $totalOpenObstacles += (int)$u['obstacles_open'];
    $categoriesUsed[$u['category']] = true;
}
$avgProgress = $totalCount > 0 ? (int)round($sumProgress / $totalCount) : 0;
$overallSavingsPct = $totalBudget > 0 ? min(100, (int)round(($totalSavings / $totalBudget) * 100)) : 0;

$pageTitle = 'Dashboard';
$activeRoute = 'dashboard';
require APP_ROOT . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="mb-7">
  <div class="glass-card rounded-3xl p-6 sm:p-8 relative overflow-hidden">
    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
      <div class="max-w-2xl">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full glass-subtle text-xs font-semibold mb-3">
          <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
          <span data-bn="লাইভ কন্ট্রোল রুম · <?= $activeCount ?>টি ইউনিভার্স সক্রিয়"
                data-en="Live Control Room · <?= $activeCount ?> Active Universes">
            <?= $lang === 'en' ? "Live Control Room · {$activeCount} Active Universes" : "লাইভ কন্ট্রোল রুম · {$activeCount}টি ইউনিভার্স সক্রিয়" ?>
          </span>
        </div>
        <h1 class="text-3xl sm:text-4xl font-display font-bold tracking-tight leading-tight">
          <span class="gradient-text"
                data-bn="দ্য প্যারালাল ইউনিভার্স অফ অতশ"
                data-en="The Parallel Universes of Atosh">
            <?= e($lang === 'en' ? APP_NAME_EN : APP_NAME_BN) ?>
          </span>
        </h1>
        <p class="mt-2.5 text-sm sm:text-base secondary-text leading-relaxed"
           data-bn="ডাক্তার, ব্যাংকার, সংগীতশিল্পী, ট্রাভেলার, মোটরভ্লগার, শিক্ষক, গেমার, এগ্রো-উদ্যোক্তা থেকে সফটওয়্যার আর্কিটেক্ট—আপনার প্রতিটি সমান্তরাল স্বপ্ন, রোডম্যাপ, গিয়ার ও বাজেটের একক মহাবিশ্ব।"
           data-en="From Doctor, Banker &amp; Musician to Traveler, Motovlogger, Tutor, Gamer, Agro-Entrepreneur &amp; Software Architect — one cosmic control room for every dream, roadmap, gear list &amp; budget.">
          <?= $lang === 'en'
              ? 'From Doctor, Banker & Musician to Traveler, Motovlogger, Tutor, Gamer, Agro-Entrepreneur & Software Architect — one cosmic control room for every dream, roadmap, gear list & budget.'
              : 'ডাক্তার, ব্যাংকার, সংগীতশিল্পী, ট্রাভেলার, মোটরভ্লগার, শিক্ষক, গেমার, এগ্রো-উদ্যোক্তা থেকে সফটওয়্যার আর্কিটেক্ট—আপনার প্রতিটি সমান্তরাল স্বপ্ন, রোডম্যাপ, গিয়ার ও বাজেটের একক মহাবিশ্ব।' ?>
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <button type="button" onclick="openQuickSparkModal()" class="btn-primary px-5 py-2.5 text-sm">
          <span>✨</span>
          <span data-bn="+ নতুন স্বপ্ন বা আইডিয়া" data-en="+ Add Dream / Idea Spark">
            <?= $lang === 'en' ? '+ Add Dream / Idea Spark' : '+ নতুন স্বপ্ন বা আইডিয়া' ?>
          </span>
        </button>
        <a href="<?= e(route_url('universe_create')) ?>" class="btn-glass px-4 py-2.5 text-sm">
          <span>🪐</span>
          <span data-bn="সম্পূর্ণ ইউনিভার্স তৈরি" data-en="New Core Universe">
            <?= $lang === 'en' ? 'New Core Universe' : 'সম্পূর্ণ ইউনিভার্স তৈরি' ?>
          </span>
        </a>
        <a href="<?= e(route_url('savings')) ?>" class="btn-glass px-4 py-2.5 text-sm">
          <span>💰</span>
          <span data-bn="সঞ্চয় হিসাব" data-en="Fund Tracker">
            <?= $lang === 'en' ? 'Fund Tracker' : 'সঞ্চয় হিসাব' ?>
          </span>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- Today's Focus Smart Routine Widget -->
<?php
$isFriday = (date('N') === '5');
$telescope = null;
foreach ($universes as $ux) {
    if ((int)$ux['id'] === 21) { $telescope = $ux; break; }
}
$teleNeed = $telescope ? max(0.0, (float)$telescope['total_budget'] - (float)$telescope['allocated_savings']) : 0.0;
$teleMonths = $teleNeed > 0 ? (int)ceil($teleNeed / 5000) : 0;
?>
<section class="glass-card rounded-2xl p-4 sm:p-5 mb-6 border border-cyan-400/25 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
  <div class="space-y-1">
    <div class="text-xs font-bold text-cyan-300 flex items-center gap-2">
      <span>🎯 Today's Focus · <?= e(date('l, d M Y')) ?></span>
      <?php if ($isFriday): ?>
        <span class="glass-badge badge-amber">শুক্রবার বিশেষ দিন</span>
      <?php endif; ?>
    </div>
    <p class="text-sm secondary-text leading-relaxed">
      <?php if ($isFriday): ?>
        🕉️ <strong>সকাল:</strong> বাড়িতে ফ্রি গীতা স্কুল (গীতা পাঠ, গান, খিচুড়ি/চকলেট/বিস্কুট) · তারপর ধর্মগ্রন্থ অধ্যয়ন ও কনটেন্ট আইডিয়া।
      <?php else: ?>
        🛠️ <strong>দুপুর–বিকেল:</strong> বাইকে অভিজাত / শামসুল হক অটো রাইস মিল (IT ও খাবার) → 📚 <strong>সন্ধ্যা–রাত:</strong> প্রাইভেট টিউশনি → 🌐 <strong>ফাঁকা সময়:</strong> সহজ ওয়েব ও সাইবার সিকিউরিটি।
      <?php endif; ?>
    </p>
  </div>
  <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
    <?php if ($telescope && $teleNeed > 0): ?>
      <a href="<?= e(route_url('universe_view', ['id' => 21])) ?>" class="glass-subtle rounded-xl px-3 py-2 border border-indigo-400/25">
        🔭 টেলিস্কোপ ETA: <strong class="text-cyan-300"><?= $teleMonths ?> মাস</strong> (৳5k/মাস)
      </a>
    <?php endif; ?>
    <a href="<?= e(route_url('clusters')) ?>" class="btn-glass px-3 py-2">🕳️ ক্লাস্টার ও ভয়েড</a>
    <a href="<?= e(route_url('multiverse')) ?>" class="btn-glass px-3 py-2">🌳 ব্রাঞ্চ ম্যাপ</a>
    <?php if (is_admin()): ?>
      <a href="<?= e(route_url('gita_school')) ?>" class="btn-glass px-3 py-2">🕉️ গীতা স্কুল</a>
      <a href="<?= e(route_url('finance')) ?>" class="btn-glass px-3 py-2">💳 ফাইন্যান্স</a>
    <?php endif; ?>
  </div>
</section>

<!-- Stats Overview Grid -->
<section class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3.5 sm:gap-4 mb-7">
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex items-center justify-between">
      <span data-bn="মোট ইউনিভার্স" data-en="Core Universes"><?= $lang === 'en' ? 'Core Universes' : 'মোট ইউনিভার্স' ?></span>
      <span>🪐</span>
    </div>
    <div class="text-2xl font-display font-bold mt-2"><?= $coreCount ?></div>
    <div class="text-[11px] muted-text mt-1" data-bn="সর্বমোট <?= $totalCount ?>টি এন্ট্রি" data-en="<?= $totalCount ?> total entries">
      <?= $lang === 'en' ? "{$totalCount} total entries" : "সর্বমোট {$totalCount}টি এন্ট্রি" ?>
    </div>
  </div>

  <div class="glass-card rounded-2xl p-4 spark-card">
    <div class="text-xs muted-text flex items-center justify-between">
      <span data-bn="আইডিয়া স্পার্ক" data-en="Idea Sparks"><?= $lang === 'en' ? 'Idea Sparks' : 'আইডিয়া স্পার্ক' ?></span>
      <span>✨</span>
    </div>
    <div class="text-2xl font-display font-bold mt-2 text-amber-400"><?= $sparkCount ?></div>
    <div class="text-[11px] muted-text mt-1" data-bn="হঠাৎ আসা স্বপ্ন" data-en="Sudden inspirations">
      <?= $lang === 'en' ? 'Sudden inspirations' : 'হঠাৎ আসা স্বপ্ন' ?>
    </div>
  </div>

  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex items-center justify-between">
      <span data-bn="মোট বাজেট" data-en="Total Budget"><?= $lang === 'en' ? 'Total Budget' : 'মোট বাজেট' ?></span>
      <span>📊</span>
    </div>
    <div class="text-xl sm:text-2xl font-display font-bold mt-2"><?= e(format_bdt($totalBudget)) ?></div>
    <div class="text-[11px] muted-text mt-1" data-bn="সব প্রকল্পের লক্ষ্য" data-en="Across all universes">
      <?= $lang === 'en' ? 'Across all universes' : 'সব প্রকল্পের লক্ষ্য' ?>
    </div>
  </div>

  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex items-center justify-between">
      <span data-bn="জমানো টাকা" data-en="Allocated Savings"><?= $lang === 'en' ? 'Allocated Savings' : 'জমানো টাকা' ?></span>
      <span>💰</span>
    </div>
    <div class="text-xl sm:text-2xl font-display font-bold mt-2 text-emerald-400"><?= e(format_bdt($totalSavings)) ?></div>
    <div class="progress-track mt-2 h-1.5">
      <div class="progress-fill progress-fill-savings" style="width: <?= $overallSavingsPct ?>%;"></div>
    </div>
  </div>

  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex items-center justify-between">
      <span data-bn="আরও প্রয়োজন" data-en="Funding Needed"><?= $lang === 'en' ? 'Funding Needed' : 'আরও প্রয়োজন' ?></span>
      <span>🎯</span>
    </div>
    <div class="text-xl sm:text-2xl font-display font-bold mt-2 text-cyan-400"><?= e(format_bdt($totalRemaining)) ?></div>
    <div class="text-[11px] muted-text mt-1"><?= $overallSavingsPct ?>% <span data-bn="সংগৃহীত" data-en="funded"><?= $lang === 'en' ? 'funded' : 'সংগৃহীত' ?></span></div>
  </div>

  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex items-center justify-between">
      <span data-bn="গড় অগ্রগতি" data-en="Avg Progress"><?= $lang === 'en' ? 'Avg Progress' : 'গড় অগ্রগতি' ?></span>
      <span>🚀</span>
    </div>
    <div class="text-2xl font-display font-bold mt-2 text-indigo-400"><?= $avgProgress ?>%</div>
    <div class="progress-track mt-2 h-1.5">
      <div class="progress-fill" style="width: <?= $avgProgress ?>%;"></div>
    </div>
  </div>
</section>

<!-- Filter Bar & Tabs -->
<section class="glass-card rounded-2xl p-4 mb-6">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <!-- Tabs -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0">
      <button type="button" class="tab-btn active" data-filter-tab="all">
        <span data-bn="সবগুলো" data-en="All"><?= $lang === 'en' ? 'All' : 'সবগুলো' ?></span>
        <span class="opacity-65 ml-1">(<?= $totalCount ?>)</span>
      </button>
      <button type="button" class="tab-btn" data-filter-tab="core">
        <span>🪐</span>
        <span data-bn="মূল ইউনিভার্স" data-en="Core Universes"><?= $lang === 'en' ? 'Core Universes' : 'মূল ইউনিভার্স' ?></span>
        <span class="opacity-65 ml-1">(<?= $coreCount ?>)</span>
      </button>
      <button type="button" class="tab-btn" data-filter-tab="sparks">
        <span>✨</span>
        <span data-bn="হঠাৎ আসা আইডিয়া" data-en="Idea Sparks"><?= $lang === 'en' ? 'Idea Sparks' : 'হঠাৎ আসা আইডিয়া' ?></span>
        <span class="opacity-65 ml-1">(<?= $sparkCount ?>)</span>
      </button>
    </div>

    <!-- Search + Selects -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 lg:w-[560px]">
      <input type="search" id="dashboard-search" class="form-input text-sm"
             placeholder="খুঁজুন... (/ চাপুন)"
             data-bn-placeholder="খুঁজুন... (/ চাপুন)"
             data-en-placeholder="Search universes... (press /)">

      <select id="dashboard-category" class="form-input text-sm">
        <option value="" data-bn="সব ক্যাটাগরি" data-en="All Categories"><?= $lang === 'en' ? 'All Categories' : 'সব ক্যাটাগরি' ?></option>
        <?php foreach (get_categories_list() as $ck => $cm): ?>
          <?php if (isset($categoriesUsed[$ck])): ?>
            <option value="<?= e($ck) ?>"><?= e($lang === 'en' ? $cm['en'] : $cm['bn'] . ' (' . $cm['en'] . ')') ?></option>
          <?php endif; ?>
        <?php endforeach; ?>
      </select>

      <select id="dashboard-status" class="form-input text-sm">
        <option value="" data-bn="সব স্ট্যাটাস" data-en="All Status"><?= $lang === 'en' ? 'All Status' : 'সব স্ট্যাটাস' ?></option>
        <option value="active" data-bn="সক্রিয় (Active)" data-en="Active">Active</option>
        <option value="exploring" data-bn="অন্বেষণাধীন (Exploring)" data-en="Exploring">Exploring</option>
        <option value="paused" data-bn="স্থগিত (Paused)" data-en="Paused">Paused</option>
        <option value="completed" data-bn="সম্পন্ন (Completed)" data-en="Completed">Completed</option>
        <option value="collapsed" data-bn="💥 কোল্যাপস (Collapsed)" data-en="💥 Collapsed">💥 Collapsed</option>
        <option value="big_crunch" data-bn="🌀 বিগ ক্রাঞ্চ (Big Crunch)" data-en="🌀 Big Crunch">🌀 Big Crunch</option>
        <option value="void" data-bn="🌑 ভয়েড (Void)" data-en="🌑 Void">🌑 Void</option>
        <option value="abyss" data-bn="🕳️ অ্যাবাইস (Abyss)" data-en="🕳️ Abyss">🕳️ Abyss</option>
      </select>
    </div>
  </div>
</section>

<!-- Results Counter & View Modes -->
<div class="flex flex-wrap items-center justify-between gap-3 text-xs muted-text mb-4 px-1">
  <div class="flex flex-wrap items-center gap-3">
    <span>
      <span data-bn="প্রদর্শিত:" data-en="Showing:"><?= $lang === 'en' ? 'Showing:' : 'প্রদর্শিত:' ?></span>
      <strong id="visible-count" class="text-indigo-400"><?= $totalCount ?></strong>
      <span data-bn="টি ইউনিভার্স" data-en="universes"><?= $lang === 'en' ? 'universes' : 'টি ইউনিভার্স' ?></span>
    </span>
    <?php if ($totalOpenObstacles > 0): ?>
      <a href="<?= e(route_url('obstacles', ['status' => 'open'])) ?>" class="hover:text-rose-400 transition-colors">
        🛡️ <?= $totalOpenObstacles ?> <span data-bn="টি খোলা বাধা" data-en="open obstacles"><?= $lang === 'en' ? 'open obstacles' : 'টি খোলা বাধা' ?></span> →
      </a>
    <?php endif; ?>
    <a href="<?= e(route_url('journal', ['quick_decision' => 1])) ?>#post-form" class="text-amber-300 hover:text-amber-200 font-semibold transition">
      ⚡ <span data-bn="সিদ্ধান্ত লগ করুন" data-en="Log Decision"><?= $lang === 'en' ? 'Log Decision' : 'সিদ্ধান্ত লগ করুন' ?></span>
    </a>
  </div>

  <!-- 4 View Modes Switcher -->
  <div class="inline-flex rounded-xl glass-subtle p-1 text-[11px] gap-0.5" role="group" aria-label="View mode">
    <button type="button" onclick="setDashboardView('grid')" data-dv-btn="grid" class="px-2.5 py-1 rounded-lg font-semibold transition">▦ Grid</button>
    <button type="button" onclick="setDashboardView('list')" data-dv-btn="list" class="px-2.5 py-1 rounded-lg font-semibold transition">☰ List</button>
    <button type="button" onclick="setDashboardView('playlist')" data-dv-btn="playlist" class="px-2.5 py-1 rounded-lg font-semibold transition">🎞️ Album</button>
    <button type="button" onclick="setDashboardView('timeline')" data-dv-btn="timeline" class="px-2.5 py-1 rounded-lg font-semibold transition">🕰️ Timeline</button>
  </div>
</div>

<!-- Universe Cards Grid / List / Album / Timeline -->
<section id="universe-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
  <?php foreach ($universes as $u):
      $isSpark = ((int)$u['is_idea_spark'] === 1);
      $isEnded = is_ended_universe($u);
      $searchHay = $u['title_bn'] . ' ' . $u['title_en'] . ' ' . $u['category'] . ' ' . ($u['universe_type'] ?? '') . ' ' . ($u['description'] ?? '') . ' ' . ($u['plan_b_alternative'] ?? '');
      $progress = (int)$u['progress_percent'];
  ?>
    <article class="glass-card glass-card-interactive rounded-2xl p-5 flex flex-col justify-between <?= $isSpark ? 'spark-card' : '' ?> <?= $isEnded ? 'opacity-65 border border-dashed border-rose-400/35' : '' ?>"
             data-universe-card
             data-spark="<?= $isSpark ? '1' : '0' ?>"
             data-type="<?= e($u['universe_type'] ?? 'active_career') ?>"
             data-category="<?= e($u['category']) ?>"
             data-status="<?= e($u['status']) ?>"
             data-search="<?= e($searchHay) ?>">

      <div>
        <!-- Card Top Row -->
        <div class="flex items-start justify-between gap-3 mb-3">
          <div class="flex items-start gap-3 min-w-0">
            <div class="w-12 h-12 rounded-xl glass-subtle flex items-center justify-center text-2xl shrink-0">
              <?= e($u['icon']) ?>
            </div>
            <div class="min-w-0">
              <a href="<?= e(route_url('universe_view', ['id' => $u['id']])) ?>"
                 class="font-display font-bold text-base sm:text-lg leading-snug hover:text-cyan-400 transition-colors block truncate"
                 data-bn="<?= e($u['title_bn']) ?>"
                 data-en="<?= e($u['title_en']) ?>">
                <?= e(universe_title($u, $lang)) ?>
              </a>
              <div class="flex flex-wrap items-center gap-1.5 mt-1">
                <span class="text-[11px] muted-text"><?= e($u['category']) ?></span>
                <?php if (!empty($u['universe_type'])): ?>
                  <?= render_type_badge((string)$u['universe_type']) ?>
                <?php elseif ($isSpark): ?>
                  <span class="glass-badge badge-amber" data-bn="✨ আইডিয়া স্পার্ক" data-en="✨ Spark">✨ Spark</span>
                <?php endif; ?>
                <?php if (($u['visibility'] ?? 'public') === 'private'): ?>
                  <?= render_visibility_badge('private') ?>
                <?php endif; ?>
              </div>
              <?php $periodLabel = format_period_range($u['start_date'] ?? null, $u['end_date'] ?? null); ?>
              <?php if ($periodLabel !== ''): ?>
                <div class="text-[11px] text-cyan-400/90 mt-1">🗓️ <?= e($periodLabel) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <?= render_badge($u['status']) ?>
        </div>

        <!-- Description snippet -->
        <p class="text-xs sm:text-sm secondary-text leading-relaxed line-clamp-2 mb-4 min-h-[2.6rem]">
          <?= e($u['description'] ?: 'এখনো কোনো বিবরণ যোগ করা হয়নি। ওয়ার্কস্পেস খুলে পরিকল্পনা লিখুন।') ?>
        </p>

        <!-- Progress Bar -->
        <div class="mb-4">
          <div class="flex items-center justify-between text-xs mb-1.5">
            <span class="muted-text" data-bn="মাল্টি-মেট্রিক অগ্রগতি" data-en="Multi-Metric Progress">
              <?= $lang === 'en' ? 'Multi-Metric Progress' : 'মাল্টি-মেট্রিক অগ্রগতি' ?>
            </span>
            <span class="font-bold text-indigo-400"><?= $progress ?>%</span>
          </div>
          <div class="progress-track">
            <div class="progress-fill" style="width: <?= $progress ?>%;"></div>
          </div>
        </div>

        <!-- Micro Metric Chips -->
        <div class="flex flex-wrap items-center gap-1.5 mb-4 text-[11px]">
          <span class="glass-subtle rounded-lg px-2 py-1" title="Roadmap Steps">
            🗺️ <?= (int)$u['roadmap_done'] ?>/<?= (int)$u['roadmap_total'] ?>
          </span>
          <span class="glass-subtle rounded-lg px-2 py-1" title="Equipment / Bucket List">
            🎒 <?= (int)$u['equipment_purchased'] ?>/<?= (int)$u['equipment_total'] ?>
          </span>
          <?php if ((int)$u['features_total'] > 0): ?>
            <span class="glass-subtle rounded-lg px-2 py-1" title="App Features">
              🧩 <?= (int)$u['features_done'] ?>/<?= (int)$u['features_total'] ?>
            </span>
          <?php endif; ?>
          <?php if ((int)$u['obstacles_open'] > 0): ?>
            <span class="glass-badge badge-rose" title="Open Obstacles">
              ⚠️ <?= (int)$u['obstacles_open'] ?>
            </span>
          <?php endif; ?>
          <?php if ((int)($u['posts_total'] ?? 0) > 0): ?>
            <a href="<?= e(route_url('journal', ['universe_id' => $u['id']])) ?>" class="glass-subtle rounded-lg px-2 py-1 hover:text-cyan-400" title="Blog / History / Decisions">
              📝 <?= (int)$u['posts_total'] ?>
            </a>
          <?php endif; ?>
          <?php if ((int)($u['media_total'] ?? 0) > 0): ?>
            <a href="<?= e(route_url('media', ['universe_id' => $u['id']])) ?>" class="glass-subtle rounded-lg px-2 py-1 hover:text-rose-400" title="Media Playlist / Album">
              🎞️ <?= (int)$u['media_total'] ?>
            </a>
          <?php endif; ?>
          <?php if ((int)$u['inspirations_total'] > 0): ?>
            <span class="glass-subtle rounded-lg px-2 py-1" title="Inspirations">
              💡 <?= (int)$u['inspirations_total'] ?>
            </span>
          <?php endif; ?>
        </div>
      </div>

      <!-- Bottom Budget + Actions -->
      <div class="pt-3 border-t border-white/10">
        <div class="grid grid-cols-3 gap-2 text-center mb-3 text-[11px]">
          <div class="glass-subtle rounded-lg py-1.5 px-1">
            <div class="muted-text" data-bn="বাজেট" data-en="Budget"><?= $lang === 'en' ? 'Budget' : 'বাজেট' ?></div>
            <div class="font-bold truncate"><?= e(format_bdt($u['total_budget'])) ?></div>
          </div>
          <div class="glass-subtle rounded-lg py-1.5 px-1">
            <div class="muted-text" data-bn="সঞ্চয়" data-en="Saved"><?= $lang === 'en' ? 'Saved' : 'সঞ্চয়' ?></div>
            <div class="font-bold text-emerald-400 truncate"><?= e(format_bdt($u['allocated_savings'])) ?></div>
          </div>
          <div class="glass-subtle rounded-lg py-1.5 px-1">
            <div class="muted-text" data-bn="বাকি" data-en="Need"><?= $lang === 'en' ? 'Need' : 'বাকি' ?></div>
            <div class="font-bold text-cyan-400 truncate"><?= e(format_bdt($u['remaining_needed'])) ?></div>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <a href="<?= e(route_url('universe_view', ['id' => $u['id']])) ?>"
             class="btn-primary flex-1 py-2 text-xs font-semibold">
            <span data-bn="ওয়ার্কস্পেস খুলুন →" data-en="Open Workspace →">
              <?= $lang === 'en' ? 'Open Workspace →' : 'ওয়ার্কস্পেস খুলুন →' ?>
            </span>
          </a>
          <a href="<?= e(route_url('media', ['universe_id' => $u['id']])) ?>"
             class="icon-pill w-9 h-9 text-sm"
             title="Open Playlist / Media Album">
            🎞️
          </a>
          <a href="<?= e(route_url('journal', ['universe_id' => $u['id']])) ?>"
             class="icon-pill w-9 h-9 text-sm"
             title="Open Blog / History / Decisions">
            📝
          </a>
          <a href="<?= e(route_url('invoice', ['universe_id' => $u['id']])) ?>"
             class="icon-pill w-9 h-9 text-sm"
             title="Generate Master Blueprint / Printable Invoice">
            🖨️
          </a>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<!-- Empty Filter State -->
<div id="dashboard-empty" class="hidden glass-card rounded-2xl p-10 text-center mt-6">
  <div class="text-4xl mb-3">🔭</div>
  <h3 class="font-display font-bold text-lg" data-bn="কোনো ইউনিভার্স পাওয়া যায়নি" data-en="No universes matched your filter">
    No universes matched your filter
  </h3>
  <p class="text-sm muted-text mt-1 mb-4" data-bn="সার্চ বা ফিল্টার পরিবর্তন করে আবার চেষ্টা করুন।" data-en="Try adjusting your search or clearing filters.">
    Try adjusting your search or clearing filters.
  </p>
  <button type="button" onclick="resetDashboardFilters()" class="btn-glass px-4 py-2 text-sm"
          data-bn="ফিল্টার রিসেট করুন" data-en="Reset Filters">
    Reset Filters
  </button>
</div>

<script>
  (function () {
    const grid = document.getElementById('universe-grid');
    window.setDashboardView = function (mode) {
      const m = ['grid', 'list', 'playlist', 'timeline'].includes(mode) ? mode : 'grid';
      try { localStorage.setItem('atosh_dash_view', m); } catch (e) {}
      if (grid) {
        if (m === 'list') {
          grid.className = 'flex flex-col gap-3';
        } else if (m === 'playlist') {
          grid.className = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4';
        } else if (m === 'timeline') {
          grid.className = 'relative pl-6 sm:pl-8 border-l-2 border-cyan-500/40 space-y-4';
        } else {
          grid.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5';
        }
      }
      document.querySelectorAll('[data-dv-btn]').forEach((btn) => {
        const active = btn.dataset.dvBtn === m;
        btn.className = active
          ? 'px-2.5 py-1 rounded-lg font-semibold bg-indigo-500 text-white transition'
          : 'px-2.5 py-1 rounded-lg font-semibold muted-text hover:text-white transition';
      });
    };
    try {
      window.setDashboardView(localStorage.getItem('atosh_dash_view') || 'grid');
    } catch (e) {
      window.setDashboardView('grid');
    }
  })();
</script>

<?php require APP_ROOT . '/includes/footer.php'; ?>
