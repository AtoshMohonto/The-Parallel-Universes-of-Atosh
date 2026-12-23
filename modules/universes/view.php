<?php
/**
 * Single Universe / Idea Spark Complete Workspace
 * Displays Overview, Plan B, Livelihood & Costs, Savings, Roadmap, Equipment,
 * Obstacles, App Features, and Facebook Group Inspirations with live AJAX toggles.
 */
$pdo = get_db();
$lang = current_lang();
$isAdmin = is_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'সঠিক ইউনিভার্স আইডি পাওয়া যায়নি।');
    redirect(route_url('dashboard'));
}

// Handle inline POST additions / deletions on this workspace
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_admin(false);
    $subAction = (string)($_POST['sub_action'] ?? '');

    if ($subAction === 'add_roadmap') {
        $title = trim((string)($_POST['title'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $targetDate = trim((string)($_POST['target_date'] ?? '')) ?: null;
        $status = in_array($_POST['status'] ?? '', ['todo', 'in_progress', 'done'], true) ? $_POST['status'] : 'todo';
        if ($title !== '') {
            $stMax = $pdo->prepare('SELECT COALESCE(MAX(step_order), 0) FROM roadmap_steps WHERE universe_id = ?');
            $stMax->execute([$id]);
            $nextOrder = ((int)$stMax->fetchColumn()) + 1;
            $pdo->prepare('INSERT INTO roadmap_steps (universe_id, step_order, title, notes, target_date, status) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$id, $nextOrder, $title, $notes, $targetDate, $status]);
            recalculate_universe_progress($pdo, $id);
            set_flash('success', 'রোডম্যাপ ধাপ যোগ হয়েছে! / Roadmap step added!');
        }
        redirect(route_url('universe_view', ['id' => $id]) . '#roadmap-section');
    }

    if ($subAction === 'delete_roadmap') {
        $rowId = (int)($_POST['row_id'] ?? 0);
        $pdo->prepare('DELETE FROM roadmap_steps WHERE id = ? AND universe_id = ?')->execute([$rowId, $id]);
        recalculate_universe_progress($pdo, $id);
        set_flash('info', 'রোডম্যাপ ধাপ মুছে ফেলা হয়েছে।');
        redirect(route_url('universe_view', ['id' => $id]) . '#roadmap-section');
    }

    if ($subAction === 'add_equipment') {
        $name = trim((string)($_POST['item_name'] ?? ''));
        $est = max(0, (float)($_POST['estimated_cost'] ?? 0));
        $act = max(0, (float)($_POST['actual_cost'] ?? 0));
        $priority = in_array($_POST['priority'] ?? '', ['high', 'medium', 'low'], true) ? $_POST['priority'] : 'medium';
        $status = in_array($_POST['status'] ?? '', ['pending', 'purchased'], true) ? $_POST['status'] : 'pending';
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($name !== '') {
            $pdo->prepare('INSERT INTO equipment_items (universe_id, item_name, estimated_cost, actual_cost, status, priority, notes) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$id, $name, $est, $act, $status, $priority, $notes]);
            recalculate_universe_progress($pdo, $id);
            set_flash('success', 'ইকুইপমেন্ট আইটেম যোগ হয়েছে! / Equipment added!');
        }
        redirect(route_url('universe_view', ['id' => $id]) . '#equipment-section');
    }

    if ($subAction === 'delete_equipment') {
        $rowId = (int)($_POST['row_id'] ?? 0);
        $pdo->prepare('DELETE FROM equipment_items WHERE id = ? AND universe_id = ?')->execute([$rowId, $id]);
        recalculate_universe_progress($pdo, $id);
        set_flash('info', 'ইকুইপমেন্ট আইটেম মুছে ফেলা হয়েছে।');
        redirect(route_url('universe_view', ['id' => $id]) . '#equipment-section');
    }

    if ($subAction === 'add_obstacle') {
        $title = trim((string)($_POST['obstacle_title'] ?? ''));
        $severity = in_array($_POST['severity'] ?? '', ['low', 'medium', 'high'], true) ? $_POST['severity'] : 'medium';
        $solution = trim((string)($_POST['solution_plan'] ?? ''));
        $status = in_array($_POST['status'] ?? '', ['open', 'mitigated', 'resolved'], true) ? $_POST['status'] : 'open';
        if ($title !== '') {
            $pdo->prepare('INSERT INTO obstacles (universe_id, obstacle_title, severity, solution_plan, status) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $title, $severity, $solution, $status]);
            set_flash('success', 'প্রতিবন্ধকতা লগ করা হয়েছে! / Obstacle logged!');
        }
        redirect(route_url('universe_view', ['id' => $id]) . '#obstacles-section');
    }

    if ($subAction === 'delete_obstacle') {
        $rowId = (int)($_POST['row_id'] ?? 0);
        $pdo->prepare('DELETE FROM obstacles WHERE id = ? AND universe_id = ?')->execute([$rowId, $id]);
        set_flash('info', 'প্রতিবন্ধকতা মুছে ফেলা হয়েছে।');
        redirect(route_url('universe_view', ['id' => $id]) . '#obstacles-section');
    }

    if ($subAction === 'add_feature') {
        $name = trim((string)($_POST['feature_name'] ?? ''));
        $priority = in_array($_POST['priority'] ?? '', ['mvp', 'core', 'future'], true) ? $_POST['priority'] : 'mvp';
        $status = in_array($_POST['status'] ?? '', ['planned', 'building', 'completed'], true) ? $_POST['status'] : 'planned';
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($name !== '') {
            $pdo->prepare('INSERT INTO app_features (universe_id, feature_name, priority, status, notes) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $name, $priority, $status, $notes]);
            recalculate_universe_progress($pdo, $id);
            set_flash('success', 'অ্যাপ ফিচার যোগ হয়েছে! / Feature spec added!');
        }
        redirect(route_url('universe_view', ['id' => $id]) . '#features-section');
    }

    if ($subAction === 'delete_feature') {
        $rowId = (int)($_POST['row_id'] ?? 0);
        $pdo->prepare('DELETE FROM app_features WHERE id = ? AND universe_id = ?')->execute([$rowId, $id]);
        recalculate_universe_progress($pdo, $id);
        set_flash('info', 'অ্যাপ ফিচার মুছে ফেলা হয়েছে।');
        redirect(route_url('universe_view', ['id' => $id]) . '#features-section');
    }

    if ($subAction === 'add_inspiration') {
        $title = trim((string)($_POST['title'] ?? ''));
        $url = safe_url($_POST['source_url'] ?? null);
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($title !== '') {
            $pdo->prepare('INSERT INTO inspirations (universe_id, title, source_url, notes) VALUES (?, ?, ?, ?)')
                ->execute([$id, $title, $url, $notes]);
            set_flash('success', 'ইনস্পিরেশন সংরক্ষিত হয়েছে! / Inspiration saved!');
        }
        redirect(route_url('universe_view', ['id' => $id]) . '#inspirations-section');
    }

    if ($subAction === 'delete_inspiration') {
        $rowId = (int)($_POST['row_id'] ?? 0);
        $pdo->prepare('DELETE FROM inspirations WHERE id = ? AND universe_id = ?')->execute([$rowId, $id]);
        set_flash('info', 'ইনস্পিরেশন মুছে ফেলা হয়েছে।');
        redirect(route_url('universe_view', ['id' => $id]) . '#inspirations-section');
    }
}

// Fetch Universe
$stmt = $pdo->prepare('SELECT * FROM universes WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$universe = $stmt->fetch();
if (!$universe) {
    set_flash('error', 'ইউনিভার্সটি খুঁজে পাওয়া যায়নি। / Universe not found.');
    redirect(route_url('dashboard'));
}
if (!can_view_universe($universe)) {
    set_flash('warning', 'এই ইউনিভার্সটি প্রাইভেট। দেখতে অ্যাডমিন হিসেবে লগইন করুন। / This universe is private.');
    redirect(route_url('login'));
}

// Fetch all child records
$rmStmt = $pdo->prepare('SELECT * FROM roadmap_steps WHERE universe_id = ? ORDER BY step_order ASC, id ASC');
$rmStmt->execute([$id]);
$roadmapSteps = $rmStmt->fetchAll();

$eqStmt = $pdo->prepare('SELECT * FROM equipment_items WHERE universe_id = ? ORDER BY FIELD(status, "pending", "purchased"), FIELD(priority, "high", "medium", "low"), id ASC');
$eqStmt->execute([$id]);
$equipmentItems = $eqStmt->fetchAll();

$obStmt = $pdo->prepare('SELECT * FROM obstacles WHERE universe_id = ? ORDER BY FIELD(status, "open", "mitigated", "resolved"), FIELD(severity, "high", "medium", "low"), id ASC');
$obStmt->execute([$id]);
$obstacles = $obStmt->fetchAll();

$ftStmt = $pdo->prepare('SELECT * FROM app_features WHERE universe_id = ? ORDER BY FIELD(priority, "mvp", "core", "future"), FIELD(status, "building", "planned", "completed"), id ASC');
$ftStmt->execute([$id]);
$features = $ftStmt->fetchAll();

$inStmt = $pdo->prepare('SELECT * FROM inspirations WHERE universe_id = ? ORDER BY id DESC');
$inStmt->execute([$id]);
$inspirations = $inStmt->fetchAll();

$fin = get_universe_financials($pdo, $id, $universe);
$progress = (int)$universe['progress_percent'];
$monthlySurplus = (float)$universe['livelihood_monthly_income'] - (float)$universe['monthly_running_cost'];

$pageTitle = universe_title($universe, $lang);
$activeRoute = 'dashboard';
$seoMeta = ($universe['visibility'] ?? 'public') === 'private'
    ? ['robots' => 'noindex, nofollow']
    : [
        'title'       => $universe['title_en'] . ' (' . $universe['title_bn'] . ') — ' . APP_NAME_EN,
        'description' => (string)($universe['description'] ?: $universe['title_en']),
        'og_type'     => 'article',
        'schema_type' => 'Article',
    ];
require APP_ROOT . '/includes/header.php';
?>

<!-- Breadcrumb & Back -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-5 text-xs">
  <a href="<?= e(route_url('dashboard')) ?>" class="btn-glass px-3 py-1.5">
    ← <span data-bn="ড্যাশবোর্ডে ফিরুন" data-en="Back to Dashboard"><?= $lang === 'en' ? 'Back to Dashboard' : 'ড্যাশবোর্ডে ফিরুন' ?></span>
  </a>
  <div class="flex flex-wrap items-center gap-2">
    <a href="<?= e(route_url('invoice', ['universe_id' => $id])) ?>" class="btn-primary px-4 py-2 text-xs">
      <span>🖨️</span>
      <span data-bn="ইনভয়েস ও মাস্টার ব্লুপ্রিন্ট তৈরি করুন" data-en="Generate Master Blueprint / Invoice">
        <?= $lang === 'en' ? 'Generate Master Blueprint / Invoice' : 'ইনভয়েস ও মাস্টার ব্লুপ্রিন্ট তৈরি করুন' ?>
      </span>
    </a>
    <?php if ($isAdmin): ?>
      <a href="<?= e(route_url('universe_edit', ['id' => $id])) ?>" class="btn-glass px-3.5 py-2 text-xs">
        ✏️ <span data-bn="সম্পাদনা" data-en="Edit"><?= $lang === 'en' ? 'Edit' : 'সম্পাদনা' ?></span>
      </a>
      <form method="post" action="<?= e(route_url('universe_delete')) ?>"
            onsubmit="return confirm('আপনি কি নিশ্চিত যে এই ইউনিভার্সটি ও এর সব ডেটা মুছে ফেলতে চান? / Delete this universe permanently?');">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" class="btn-danger px-3.5 py-2 text-xs">
          🗑️ <span data-bn="মুছুন" data-en="Delete"><?= $lang === 'en' ? 'Delete' : 'মুছুন' ?></span>
        </button>
      </form>
    <?php endif; ?>
  </div>
</div>

<!-- Cosmic End State Banner (Collapse / Big Crunch / Void / Abyss) -->
<?php if (is_ended_universe($universe)): ?>
  <section class="glass-card rounded-2xl p-4 sm:p-5 mb-5 border border-dashed border-rose-400/50 bg-slate-950/60 flex flex-wrap items-center justify-between gap-3">
    <div class="space-y-1">
      <div class="font-bold text-sm text-rose-300 flex items-center gap-2">
        <?= render_badge((string)$universe['status']) ?>
        <span>এই ইউনিভার্সটি আর চালু নেই (আর্কাইভকৃত)।</span>
      </div>
      <?php if (!empty($universe['end_reason'])): ?>
        <p class="text-xs secondary-text">↳ কারণ: <?= e($universe['end_reason']) ?></p>
      <?php endif; ?>
      <?php if (!empty($universe['ended_at'])): ?>
        <div class="text-[11px] muted-text font-mono">সমাপ্তির সময়: <?= e(date('d M Y, h:i A', strtotime($universe['ended_at']))) ?></div>
      <?php endif; ?>
    </div>
    <?php if ($isAdmin): ?>
      <a href="<?= e(route_url('clusters')) ?>" class="btn-primary px-4 py-2 text-xs">🌱 Revive / Cluster Manager</a>
    <?php endif; ?>
  </section>
<?php endif; ?>

<!-- Hero Universe Header -->
<section class="glass-card rounded-3xl p-6 sm:p-8 mb-6 <?= (int)$universe['is_idea_spark'] === 1 ? 'spark-card' : '' ?> <?= is_ended_universe($universe) ? 'opacity-80' : '' ?>">
  <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
    <div class="flex items-start gap-4">
      <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl glass-subtle flex items-center justify-center text-4xl sm:text-5xl shrink-0">
        <?= e($universe['icon']) ?>
      </div>
      <div>
        <div class="flex flex-wrap items-center gap-2 mb-1.5">
          <?= render_badge($universe['status']) ?>
          <span class="glass-badge badge-purple"><?= e($universe['category']) ?></span>
          <?php if (!empty($universe['universe_type'])): ?>
            <?= render_type_badge((string)$universe['universe_type']) ?>
          <?php elseif ((int)$universe['is_idea_spark'] === 1): ?>
            <span class="glass-badge badge-amber" data-bn="✨ হঠাৎ আসা আইডিয়া" data-en="✨ Idea Spark">✨ Idea Spark</span>
          <?php endif; ?>
          <?php $currVis = $universe['visibility'] ?? 'public'; ?>
          <?php if ($isAdmin && has_universe_column($pdo, 'visibility')): ?>
            <button type="button"
                    onclick="toggleUniverseVisibility(this, <?= $id ?>)"
                    class="glass-badge <?= $currVis === 'private' ? 'badge-rose' : 'badge-emerald' ?> cursor-pointer hover:brightness-110 transition"
                    title="Click to toggle Public / Private"
                    data-bn="<?= $currVis === 'private' ? '🔒 প্রাইভেট' : '🌐 পাবলিক' ?>"
                    data-en="<?= $currVis === 'private' ? '🔒 Private' : '🌐 Public' ?>">
              <?= $currVis === 'private' ? ($lang === 'en' ? '🔒 Private' : '🔒 প্রাইভেট') : ($lang === 'en' ? '🌐 Public' : '🌐 পাবলিক') ?>
            </button>
          <?php else: ?>
            <?= render_visibility_badge($currVis) ?>
          <?php endif; ?>
        </div>
        <h1 class="text-2xl sm:text-3xl font-display font-bold leading-tight"
            data-bn="<?= e($universe['title_bn']) ?>"
            data-en="<?= e($universe['title_en']) ?>">
          <?= e(universe_title($universe, $lang)) ?>
        </h1>
        <p class="text-xs muted-text mt-1">
          <?= e($universe['title_en']) ?> · <?= e($universe['title_bn']) ?>
          <?php $periodLabel = format_period_range($universe['start_date'] ?? null, $universe['end_date'] ?? null); ?>
          <?php if ($periodLabel !== ''): ?>
            <span class="text-cyan-400 font-semibold ml-2">· 🗓️ <?= e($periodLabel) ?></span>
          <?php endif; ?>
        </p>
        <p class="text-sm secondary-text mt-3 leading-relaxed max-w-3xl">
          <?= nl2br(e($universe['description'] ?: 'এখনো কোনো বিবরণ যোগ করা হয়নি।')) ?>
        </p>
        <?php if (!empty($universe['lifestyle_notes'])): ?>
          <div class="mt-3 glass-subtle rounded-xl p-3 border border-indigo-400/20 max-w-3xl">
            <div class="text-[11px] font-bold text-indigo-300 mb-1"
                 data-bn="🌿 সে সময়কার লাইফস্টাইল ও রুটিন"
                 data-en="🌿 Lifestyle &amp; Routine Notes">
              <?= $lang === 'en' ? '🌿 Lifestyle & Routine Notes' : '🌿 সে সময়কার লাইফস্টাইল ও রুটিন' ?>
            </div>
            <p class="text-xs sm:text-sm secondary-text leading-relaxed"><?= nl2br(e($universe['lifestyle_notes'])) ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Live Multi-Metric Progress Card -->
    <div class="glass-subtle rounded-2xl p-4 sm:min-w-[260px] shrink-0">
      <div class="flex items-center justify-between text-xs mb-1.5">
        <span class="muted-text" data-bn="সামগ্রিক অগ্রগতি" data-en="Multi-Metric Progress">
          <?= $lang === 'en' ? 'Multi-Metric Progress' : 'সামগ্রিক অগ্রগতি' ?>
        </span>
        <span class="font-display font-bold text-lg text-indigo-400" data-universe-progress-text><?= $progress ?>%</span>
      </div>
      <div class="progress-track h-2.5 mb-3">
        <div class="progress-fill" data-universe-progress-bar style="width: <?= $progress ?>%;"></div>
      </div>
      <div class="grid grid-cols-3 gap-2 text-center text-[11px]">
        <div>
          <div class="font-bold"><?= count(array_filter($roadmapSteps, fn($r) => $r['status'] === 'done')) ?>/<?= count($roadmapSteps) ?></div>
          <div class="muted-text" data-bn="ধাপ" data-en="Steps">Steps</div>
        </div>
        <div>
          <div class="font-bold"><?= (int)$fin['purchased_count'] ?>/<?= (int)$fin['item_count'] ?></div>
          <div class="muted-text" data-bn="গিয়ার" data-en="Gear">Gear</div>
        </div>
        <div>
          <div class="font-bold"><?= count(array_filter($features, fn($f) => $f['status'] === 'completed')) ?>/<?= count($features) ?></div>
          <div class="muted-text" data-bn="ফিচার" data-en="Features">Features</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Jump Nav Pills -->
  <div class="flex flex-wrap gap-2 mt-6 pt-4 border-t border-white/10 text-xs">
    <a href="#overview-section" class="nav-pill active">🧭 <span data-bn="বিকল্প পথ ও আয়" data-en="Plan B &amp; Livelihood">Plan B &amp; Livelihood</span></a>
    <a href="#roadmap-section" class="nav-pill">🗺️ <span data-bn="রোডম্যাপ" data-en="Roadmap">Roadmap</span> (<?= count($roadmapSteps) ?>)</a>
    <a href="#equipment-section" class="nav-pill">🎒 <span data-bn="ইকুইপমেন্ট ও বাকেট লিস্ট" data-en="Equipment">Equipment</span> (<?= count($equipmentItems) ?>)</a>
    <a href="#obstacles-section" class="nav-pill">🛡️ <span data-bn="প্রতিবন্ধকতা" data-en="Obstacles">Obstacles</span> (<?= count($obstacles) ?>)</a>
    <a href="#features-section" class="nav-pill">🧩 <span data-bn="অ্যাপ ফিচার" data-en="App Features">App Features</span> (<?= count($features) ?>)</a>
    <a href="#inspirations-section" class="nav-pill">💡 <span data-bn="ইনস্পিরেশন" data-en="Inspirations">Inspirations</span> (<?= count($inspirations) ?>)</a>
    <a href="<?= e(route_url('journal', ['universe_id' => $id])) ?>" class="nav-pill border border-indigo-400/30">📝 <span data-bn="ব্লগ ও হিস্ট্রি" data-en="Blog &amp; History">Blog &amp; History</span></a>
    <a href="<?= e(route_url('media', ['universe_id' => $id])) ?>" class="nav-pill border border-rose-400/30">🎞️ <span data-bn="প্লেলিস্ট / অ্যালবাম" data-en="Playlist / Album">Playlist / Album</span></a>
    <a href="<?= e(route_url('plans', ['universe_id' => $id])) ?>" class="nav-pill border border-emerald-400/30">🗓️ <span data-bn="প্ল্যানসমূহ" data-en="Plans">Plans</span></a>
    <a href="<?= e(route_url('multiverse')) ?>" class="nav-pill border border-cyan-400/30">🌳 <span data-bn="ব্রাঞ্চ ম্যাপ" data-en="Branch Map">Branch Map</span></a>
    <?php if ($isAdmin && $id === 5): ?>
      <a href="<?= e(route_url('gita_school')) ?>" class="btn-primary px-3 py-1.5 text-xs">🕉️ গীতা স্কুল ম্যানেজমেন্ট →</a>
    <?php endif; ?>
    <?php if ($isAdmin && $id === 25): ?>
      <a href="<?= e(route_url('finance')) ?>" class="btn-primary px-3 py-1.5 text-xs">💳 পার্সোনাল ফাইন্যান্স হাব →</a>
    <?php endif; ?>
    <?php if ($isAdmin): ?>
      <a href="<?= e(route_url('journal', ['universe_id' => $id, 'quick_decision' => 1])) ?>#post-form" class="nav-pill border border-amber-400/40 text-amber-300">⚡ <span data-bn="সিদ্ধান্ত লগ" data-en="Log Decision">Log Decision</span></a>
    <?php endif; ?>
    <?php if (($universe['visibility'] ?? 'public') === 'public'):
        $uScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $uAbsUrl = $uScheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . route_url('universe_view', ['id' => $id]);
    ?>
      <button type="button" onclick="copyShareLink('<?= e($uAbsUrl) ?>')" class="nav-pill">🔗 <span data-bn="শেয়ার" data-en="Share">Share</span></button>
    <?php endif; ?>
  </div>
</section>

<!-- Overview Strip: Plan B, Livelihood & Savings -->
<section id="overview-section" class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
  <!-- Plan B & Risks -->
  <div class="glass-card rounded-2xl p-5 lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div class="glass-subtle rounded-xl p-4">
      <div class="text-xs font-bold uppercase tracking-wide text-cyan-400 mb-2 flex items-center gap-1.5">
        <span>🔀</span>
        <span data-bn="বিকল্প পথ / Plan B" data-en="Plan B / Alternative Path">
          <?= $lang === 'en' ? 'Plan B / Alternative Path' : 'বিকল্প পথ / Plan B' ?>
        </span>
      </div>
      <p class="text-sm secondary-text leading-relaxed">
        <?= nl2br(e($universe['plan_b_alternative'] ?: 'এখনো কোনো বিকল্প পথ (Plan B) লেখা হয়নি।')) ?>
      </p>
    </div>

    <div class="glass-subtle rounded-xl p-4">
      <div class="text-xs font-bold uppercase tracking-wide text-rose-400 mb-2 flex items-center gap-1.5">
        <span>⚠️</span>
        <span data-bn="মূল ঝুঁকি ও চ্যালেঞ্জ" data-en="Key Risks &amp; Challenges">
          <?= $lang === 'en' ? 'Key Risks & Challenges' : 'মূল ঝুঁকি ও চ্যালেঞ্জ' ?>
        </span>
      </div>
      <p class="text-sm secondary-text leading-relaxed">
        <?= nl2br(e($universe['risks_and_challenges'] ?: 'কোনো বড় ঝুঁকি এখনো নোট করা হয়নি।')) ?>
      </p>
    </div>

    <!-- Livelihood Metrics -->
    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
      <div class="glass-subtle rounded-xl p-3.5 text-center">
        <div class="text-[11px] muted-text" data-bn="সম্ভাব্য মাসিক আয়" data-en="Est. Monthly Income">Est. Monthly Income</div>
        <div class="text-lg font-display font-bold text-emerald-400 mt-0.5"><?= e(format_bdt($universe['livelihood_monthly_income'])) ?></div>
      </div>
      <div class="glass-subtle rounded-xl p-3.5 text-center">
        <div class="text-[11px] muted-text" data-bn="মাসিক চালানোর খরচ" data-en="Monthly Running Cost">Monthly Running Cost</div>
        <div class="text-lg font-display font-bold text-amber-400 mt-0.5"><?= e(format_bdt($universe['monthly_running_cost'])) ?></div>
      </div>
      <div class="glass-subtle rounded-xl p-3.5 text-center">
        <div class="text-[11px] muted-text" data-bn="সম্ভাব্য নিট উদ্বৃত্ত" data-en="Projected Net Surplus">Projected Net Surplus</div>
        <div class="text-lg font-display font-bold <?= $monthlySurplus >= 0 ? 'text-cyan-400' : 'text-rose-400' ?> mt-0.5">
          <?= e(format_bdt($monthlySurplus)) ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Savings Allocation Tracker (Live AJAX) -->
  <div class="glass-card rounded-2xl p-5 flex flex-col justify-between">
    <div>
      <h2 class="font-display font-bold text-base flex items-center gap-2 mb-3">
        <span>💰</span>
        <span data-bn="বাজেট ও জমানো টাকার হিসাব" data-en="Fund &amp; Savings Allocation">
          <?= $lang === 'en' ? 'Fund & Savings Allocation' : 'বাজেট ও জমানো টাকার হিসাব' ?>
        </span>
      </h2>

      <div class="space-y-2.5 text-sm mb-4">
        <div class="flex justify-between">
          <span class="muted-text" data-bn="মোট আনুমানিক বাজেট" data-en="Estimated Budget">Estimated Budget</span>
          <strong data-fin-total-budget><?= e(format_bdt($fin['total_budget'])) ?></strong>
        </div>
        <div class="flex justify-between">
          <span class="muted-text" data-bn="প্রকৃত খরচ হয়েছে" data-en="Actual Spent">Actual Spent</span>
          <strong class="text-amber-400" data-fin-actual-spent><?= e(format_bdt($fin['actual_spent'])) ?></strong>
        </div>
        <div class="flex justify-between">
          <span class="muted-text" data-bn="জমানো টাকা (Savings)" data-en="Allocated Savings">Allocated Savings</span>
          <strong class="text-emerald-400" data-fin-allocated-savings><?= e(format_bdt($fin['allocated_savings'])) ?></strong>
        </div>
        <div class="flex justify-between pt-2 border-t border-white/10">
          <span class="font-semibold" data-bn="আরও প্রয়োজন" data-en="Remaining Needed">Remaining Needed</span>
          <strong class="text-cyan-400 text-base" data-fin-remaining-needed><?= e(format_bdt($fin['remaining_needed'])) ?></strong>
        </div>
      </div>

      <div class="flex items-center justify-between text-[11px] mb-1">
        <span class="muted-text" data-bn="ফান্ড সংগ্রহের হার" data-en="Funding Progress">Funding Progress</span>
        <span class="font-bold text-emerald-400" data-fin-savings-pct><?= (int)$fin['savings_percent'] ?>%</span>
      </div>
      <div class="progress-track h-2 mb-4">
        <div class="progress-fill progress-fill-savings" data-fin-savings-bar style="width: <?= (int)$fin['savings_percent'] ?>%;"></div>
      </div>
    </div>

    <?php if ($isAdmin): ?>
      <form onsubmit="return saveQuickSavings(this);" class="flex items-end gap-2 pt-2 border-t border-white/10">
        <input type="hidden" name="universe_id" value="<?= $id ?>">
        <div class="flex-1">
          <label class="form-label text-[11px]" data-bn="জমানো টাকা আপডেট (৳)" data-en="Update Savings (৳)">Update Savings (৳)</label>
          <input type="number" name="allocated_savings" step="100" min="0" value="<?= e($universe['allocated_savings']) ?>" class="form-input text-xs py-1.5">
        </div>
        <button type="submit" class="btn-primary px-3 py-1.5 text-xs shrink-0" data-bn="সেভ" data-en="Save">Save</button>
      </form>
    <?php endif; ?>
  </div>
</section>

<!-- 1. STEP-BY-STEP ACTION ROADMAP -->
<section id="roadmap-section" class="glass-card rounded-2xl p-5 sm:p-6 mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <div>
      <h2 class="text-lg font-display font-bold flex items-center gap-2">
        <span>🗺️</span>
        <span data-bn="ধাপে ধাপে অ্যাকশন রোডম্যাপ" data-en="Step-by-Step Action Roadmap">
          <?= $lang === 'en' ? 'Step-by-Step Action Roadmap' : 'ধাপে ধাপে অ্যাকশন রোডম্যাপ' ?>
        </span>
      </h2>
      <p class="text-xs muted-text" data-bn="কোনটার পর কি করতে হবে — স্ট্যাটাস ব্যাজে ক্লিক করে আপডেট করুন।"
         data-en="Ordered execution plan — click any status badge to cycle Todo → In Progress → Done.">
        <?= $lang === 'en' ? 'Ordered execution plan — click any status badge to cycle Todo → In Progress → Done.' : 'কোনটার পর কি করতে হবে — স্ট্যাটাস ব্যাজে ক্লিক করে আপডেট করুন।' ?>
      </p>
    </div>
    <a href="<?= e(route_url('roadmap', ['universe_id' => $id])) ?>" class="btn-glass px-3 py-1.5 text-xs"
       data-bn="পূর্ণ ভিউ →" data-en="Full View →">Full View →</a>
  </div>

  <?php if (empty($roadmapSteps)): ?>
    <div class="glass-subtle rounded-xl p-6 text-center text-sm muted-text" data-bn="এখনো কোনো রোডম্যাপ ধাপ যোগ হয়নি।" data-en="No roadmap steps yet.">No roadmap steps yet.</div>
  <?php else: ?>
    <div class="space-y-3 mb-5">
      <?php foreach ($roadmapSteps as $idx => $step): ?>
        <div class="glass-subtle rounded-xl p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3"
             data-roadmap-row data-status="<?= e($step['status']) ?>">
          <div class="flex items-start gap-3 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 font-display font-bold text-xs flex items-center justify-center shrink-0">
              <?= (int)$step['step_order'] ?>
            </div>
            <div class="min-w-0">
              <div class="font-semibold text-sm <?= $step['status'] === 'done' ? 'line-through opacity-60' : '' ?>" data-step-title>
                <?= e($step['title']) ?>
              </div>
              <?php if (!empty($step['notes'])): ?>
                <p class="text-xs muted-text mt-1 leading-relaxed"><?= nl2br(e($step['notes'])) ?></p>
              <?php endif; ?>
              <?php if (!empty($step['target_date'])): ?>
                <div class="text-[11px] text-cyan-400 mt-1.5">📅 <?= e(format_date_nice($step['target_date'])) ?></div>
              <?php endif; ?>
            </div>
          </div>
          <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-start">
            <button type="button"
                    onclick="cycleRoadmapStatus(this, <?= (int)$step['id'] ?>)"
                    class="glass-badge toggle-chip <?= e(status_badge_meta($step['status'])['class']) ?>"
                    data-bn="<?= e(status_badge_meta($step['status'])['bn']) ?>"
                    data-en="<?= e(status_badge_meta($step['status'])['en']) ?>"
                    title="Click to cycle status">
              <?= e($lang === 'en' ? status_badge_meta($step['status'])['en'] : status_badge_meta($step['status'])['bn']) ?>
            </button>
            <?php if ($isAdmin): ?>
              <?php if ($idx > 0): ?>
                <button type="button" onclick="moveRoadmapStep(<?= (int)$step['id'] ?>, 'up')" class="icon-pill w-7 h-7 text-xs" title="Move Up">↑</button>
              <?php endif; ?>
              <?php if ($idx < count($roadmapSteps) - 1): ?>
                <button type="button" onclick="moveRoadmapStep(<?= (int)$step['id'] ?>, 'down')" class="icon-pill w-7 h-7 text-xs" title="Move Down">↓</button>
              <?php endif; ?>
              <form method="post" onsubmit="return confirm('Delete this step?');">
                <?= csrf_field() ?>
                <input type="hidden" name="sub_action" value="delete_roadmap">
                <input type="hidden" name="row_id" value="<?= (int)$step['id'] ?>">
                <button type="submit" class="icon-pill w-7 h-7 text-xs text-rose-400" title="Delete">×</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <form method="post" class="glass-subtle rounded-xl p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="sub_action" value="add_roadmap">
      <div class="md:col-span-4">
        <label class="form-label" data-bn="নতুন ধাপের শিরোনাম *" data-en="New Step Title *">New Step Title *</label>
        <input type="text" name="title" required class="form-input text-sm" placeholder="e.g. বাজার জরিপ সম্পন্ন করা">
      </div>
      <div class="md:col-span-4">
        <label class="form-label" data-bn="নোট (বিস্তারিত)" data-en="Execution Notes">Execution Notes</label>
        <input type="text" name="notes" class="form-input text-sm" placeholder="কোনটার পর কি করতে হবে...">
      </div>
      <div class="md:col-span-2">
        <label class="form-label" data-bn="টার্গেট তারিখ" data-en="Target Date">Target Date</label>
        <input type="date" name="target_date" class="form-input text-sm">
      </div>
      <div class="md:col-span-2">
        <button type="submit" class="btn-primary w-full py-2 text-xs" data-bn="+ ধাপ যোগ" data-en="+ Add Step">+ Add Step</button>
      </div>
    </form>
  <?php endif; ?>
</section>

<!-- 2. EQUIPMENT / BUCKET LIST -->
<section id="equipment-section" class="glass-card rounded-2xl p-5 sm:p-6 mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <div>
      <h2 class="text-lg font-display font-bold flex items-center gap-2">
        <span>🎒</span>
        <span data-bn="ইকুইপমেন্ট ও বাকেট লিস্ট" data-en="Equipment &amp; Bucket List">
          <?= $lang === 'en' ? 'Equipment & Bucket List' : 'ইকুইপমেন্ট ও বাকেট লিস্ট' ?>
        </span>
      </h2>
      <p class="text-xs muted-text" data-bn="স্ট্যাটাস বাটনে ক্লিক করে এক ক্লিকে Pending ↔ Purchased পরিবর্তন করুন।"
         data-en="One-click toggle between Pending and Purchased — updates budget &amp; progress live.">
        <?= $lang === 'en' ? 'One-click toggle between Pending and Purchased — updates budget & progress live.' : 'স্ট্যাটাস বাটনে ক্লিক করে এক ক্লিকে Pending ↔ Purchased পরিবর্তন করুন।' ?>
      </p>
    </div>
    <a href="<?= e(route_url('equipment', ['universe_id' => $id])) ?>" class="btn-glass px-3 py-1.5 text-xs" data-bn="সব গিয়ার →" data-en="All Gear →">All Gear →</a>
  </div>

  <?php if (empty($equipmentItems)): ?>
    <div class="glass-subtle rounded-xl p-6 text-center text-sm muted-text mb-4" data-bn="কোনো ইকুইপমেন্ট বা বাকেট লিস্ট আইটেম নেই।" data-en="No equipment or bucket list items yet.">No equipment or bucket list items yet.</div>
  <?php else: ?>
    <div class="table-wrap mb-4">
      <table class="data-table">
        <thead>
          <tr>
            <th data-bn="আইটেম" data-en="Item">Item</th>
            <th data-bn="প্রায়োরিটি" data-en="Priority">Priority</th>
            <th data-bn="আনুমানিক খরচ" data-en="Est. Cost">Est. Cost</th>
            <th data-bn="প্রকৃত খরচ" data-en="Actual Cost">Actual Cost</th>
            <th data-bn="স্ট্যাটাস" data-en="Status">Status</th>
            <?php if ($isAdmin): ?><th></th><?php endif; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($equipmentItems as $item): ?>
            <tr data-equipment-row data-status="<?= e($item['status']) ?>">
              <td>
                <div class="font-semibold text-sm <?= $item['status'] === 'purchased' ? 'line-through opacity-65' : '' ?>" data-item-name>
                  <?= e($item['item_name']) ?>
                </div>
                <?php if (!empty($item['notes'])): ?>
                  <div class="text-xs muted-text mt-0.5"><?= e($item['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= render_badge($item['priority']) ?></td>
              <td class="font-medium"><?= e(format_bdt($item['estimated_cost'])) ?></td>
              <td class="font-medium text-emerald-400"><?= (float)$item['actual_cost'] > 0 ? e(format_bdt($item['actual_cost'])) : '—' ?></td>
              <td>
                <button type="button"
                        onclick="toggleEquipmentStatus(this, <?= (int)$item['id'] ?>)"
                        class="glass-badge toggle-chip <?= e(status_badge_meta($item['status'])['class']) ?>"
                        data-bn="<?= e(status_badge_meta($item['status'])['bn']) ?>"
                        data-en="<?= e(status_badge_meta($item['status'])['en']) ?>">
                  <?= e($lang === 'en' ? status_badge_meta($item['status'])['en'] : status_badge_meta($item['status'])['bn']) ?>
                </button>
              </td>
              <?php if ($isAdmin): ?>
                <td class="text-right">
                  <form method="post" onsubmit="return confirm('Delete item?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="sub_action" value="delete_equipment">
                    <input type="hidden" name="row_id" value="<?= (int)$item['id'] ?>">
                    <button type="submit" class="icon-pill w-7 h-7 text-xs text-rose-400">×</button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <form method="post" class="glass-subtle rounded-xl p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="sub_action" value="add_equipment">
      <div class="md:col-span-4">
        <label class="form-label" data-bn="আইটেমের নাম *" data-en="Item Name *">Item Name *</label>
        <input type="text" name="item_name" required class="form-input text-sm" placeholder="e.g. GoPro Hero / Grammar Sheets">
      </div>
      <div class="md:col-span-2">
        <label class="form-label" data-bn="আনুমানিক (৳)" data-en="Est. Cost (৳)">Est. Cost (৳)</label>
        <input type="number" name="estimated_cost" min="0" step="50" value="0" class="form-input text-sm">
      </div>
      <div class="md:col-span-2">
        <label class="form-label" data-bn="প্রকৃত (৳)" data-en="Actual (৳)">Actual (৳)</label>
        <input type="number" name="actual_cost" min="0" step="50" value="0" class="form-input text-sm">
      </div>
      <div class="md:col-span-2">
        <label class="form-label" data-bn="প্রায়োরিটি" data-en="Priority">Priority</label>
        <select name="priority" class="form-input text-sm">
          <option value="high">High</option>
          <option value="medium" selected>Medium</option>
          <option value="low">Low</option>
        </select>
      </div>
      <div class="md:col-span-2">
        <button type="submit" class="btn-primary w-full py-2 text-xs" data-bn="+ আইটেম যোগ" data-en="+ Add Item">+ Add Item</button>
      </div>
    </form>
  <?php endif; ?>
</section>

<!-- 3. OBSTACLES & BLOCKERS -->
<section id="obstacles-section" class="glass-card rounded-2xl p-5 sm:p-6 mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <div>
      <h2 class="text-lg font-display font-bold flex items-center gap-2">
        <span>🛡️</span>
        <span data-bn="প্রতিবন্ধকতা ও সমাধান ট্র্যাকার" data-en="Obstacles &amp; Blockers Tracker">
          <?= $lang === 'en' ? 'Obstacles & Blockers Tracker' : 'প্রতিবন্ধকতা ও সমাধান ট্র্যাকার' ?>
        </span>
      </h2>
      <p class="text-xs muted-text" data-bn="কি কি প্রতিবন্ধকতা থাকতে পারে ও তার সমাধান পরিকল্পনা।"
         data-en="Identify roadblocks, tag severity, and manage resolution plans.">
        <?= $lang === 'en' ? 'Identify roadblocks, tag severity, and manage resolution plans.' : 'কি কি প্রতিবন্ধকতা থাকতে পারে ও তার সমাধান পরিকল্পনা।' ?>
      </p>
    </div>
    <a href="<?= e(route_url('obstacles', ['universe_id' => $id])) ?>" class="btn-glass px-3 py-1.5 text-xs" data-bn="সব ব্লকার →" data-en="All Obstacles →">All Obstacles →</a>
  </div>

  <?php if (empty($obstacles)): ?>
    <div class="glass-subtle rounded-xl p-6 text-center text-sm muted-text mb-4" data-bn="কোনো প্রতিবন্ধকতা এখনো লগ করা হয়নি।" data-en="No obstacles logged yet.">No obstacles logged yet.</div>
  <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 mb-4">
      <?php foreach ($obstacles as $ob): ?>
        <div class="glass-subtle rounded-xl p-4 flex flex-col justify-between gap-3">
          <div>
            <div class="flex items-start justify-between gap-2 mb-2">
              <div class="font-semibold text-sm"><?= e($ob['obstacle_title']) ?></div>
              <?= render_badge($ob['severity']) ?>
            </div>
            <?php if (!empty($ob['solution_plan'])): ?>
              <p class="text-xs secondary-text leading-relaxed">
                <strong class="text-emerald-400">💡</strong> <?= nl2br(e($ob['solution_plan'])) ?>
              </p>
            <?php endif; ?>
          </div>
          <div class="flex items-center justify-between pt-2 border-t border-white/10">
            <button type="button"
                    onclick="cycleObstacleStatus(this, <?= (int)$ob['id'] ?>)"
                    class="glass-badge toggle-chip <?= e(status_badge_meta($ob['status'])['class']) ?>"
                    data-bn="<?= e(status_badge_meta($ob['status'])['bn']) ?>"
                    data-en="<?= e(status_badge_meta($ob['status'])['en']) ?>">
              <?= e($lang === 'en' ? status_badge_meta($ob['status'])['en'] : status_badge_meta($ob['status'])['bn']) ?>
            </button>
            <?php if ($isAdmin): ?>
              <form method="post" onsubmit="return confirm('Delete obstacle?');">
                <?= csrf_field() ?>
                <input type="hidden" name="sub_action" value="delete_obstacle">
                <input type="hidden" name="row_id" value="<?= (int)$ob['id'] ?>">
                <button type="submit" class="icon-pill w-7 h-7 text-xs text-rose-400">×</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <form method="post" class="glass-subtle rounded-xl p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="sub_action" value="add_obstacle">
      <div class="md:col-span-4">
        <label class="form-label" data-bn="প্রতিবন্ধকতার শিরোনাম *" data-en="Obstacle Title *">Obstacle Title *</label>
        <input type="text" name="obstacle_title" required class="form-input text-sm" placeholder="যেমন: বাজেট বা সময়ের সংকট">
      </div>
      <div class="md:col-span-4">
        <label class="form-label" data-bn="সমাধান পরিকল্পনা" data-en="Solution / Workaround">Solution / Workaround</label>
        <input type="text" name="solution_plan" class="form-input text-sm" placeholder="কীভাবে সমাধান করবেন...">
      </div>
      <div class="md:col-span-2">
        <label class="form-label" data-bn="তীব্রতা" data-en="Severity">Severity</label>
        <select name="severity" class="form-input text-sm">
          <option value="high">High</option>
          <option value="medium" selected>Medium</option>
          <option value="low">Low</option>
        </select>
      </div>
      <div class="md:col-span-2">
        <button type="submit" class="btn-primary w-full py-2 text-xs" data-bn="+ লগ করুন" data-en="+ Log">+ Log</button>
      </div>
    </form>
  <?php endif; ?>
</section>

<!-- 4. APP FEATURE SPECIFICATIONS (MVP / Core / Future) -->
<section id="features-section" class="glass-card rounded-2xl p-5 sm:p-6 mb-6">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <div>
      <h2 class="text-lg font-display font-bold flex items-center gap-2">
        <span>🧩</span>
        <span data-bn="অ্যাপ ফিচার স্পেসিফিকেশন চেকলিস্ট" data-en="App Feature Specification Checklist">
          <?= $lang === 'en' ? 'App Feature Specification Checklist' : 'অ্যাপ ফিচার স্পেসিফিকেশন চেকলিস্ট' ?>
        </span>
      </h2>
      <p class="text-xs muted-text" data-bn="MVP, Core ও Future ফিচার পরিকল্পনা এবং স্ট্যাটাস ট্র্যাকিং।"
         data-en="Plan MVP, Core &amp; Future features — click badge to cycle Planned → Building → Completed.">
        <?= $lang === 'en' ? 'Plan MVP, Core & Future features — click badge to cycle Planned → Building → Completed.' : 'MVP, Core ও Future ফিচার পরিকল্পনা এবং স্ট্যাটাস ট্র্যাকিং।' ?>
      </p>
    </div>
    <a href="<?= e(route_url('features', ['universe_id' => $id])) ?>" class="btn-glass px-3 py-1.5 text-xs" data-bn="সব ফিচার →" data-en="All Features →">All Features →</a>
  </div>

  <?php if (empty($features)): ?>
    <div class="glass-subtle rounded-xl p-6 text-center text-sm muted-text mb-4" data-bn="কোনো সফটওয়্যার বা অ্যাপ ফিচার এখনো যোগ হয়নি।" data-en="No app feature specs added yet (optional for non-tech universes).">No app feature specs added yet.</div>
  <?php else: ?>
    <div class="space-y-2.5 mb-4">
      <?php foreach ($features as $ft): ?>
        <div class="glass-subtle rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <?= render_badge($ft['priority']) ?>
              <span class="font-semibold text-sm"><?= e($ft['feature_name']) ?></span>
            </div>
            <?php if (!empty($ft['notes'])): ?>
              <p class="text-xs muted-text mt-1"><?= e($ft['notes']) ?></p>
            <?php endif; ?>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button type="button"
                    onclick="cycleFeatureStatus(this, <?= (int)$ft['id'] ?>)"
                    class="glass-badge toggle-chip <?= e(status_badge_meta($ft['status'])['class']) ?>"
                    data-bn="<?= e(status_badge_meta($ft['status'])['bn']) ?>"
                    data-en="<?= e(status_badge_meta($ft['status'])['en']) ?>">
              <?= e($lang === 'en' ? status_badge_meta($ft['status'])['en'] : status_badge_meta($ft['status'])['bn']) ?>
            </button>
            <?php if ($isAdmin): ?>
              <form method="post" onsubmit="return confirm('Delete feature?');">
                <?= csrf_field() ?>
                <input type="hidden" name="sub_action" value="delete_feature">
                <input type="hidden" name="row_id" value="<?= (int)$ft['id'] ?>">
                <button type="submit" class="icon-pill w-7 h-7 text-xs text-rose-400">×</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <form method="post" class="glass-subtle rounded-xl p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="sub_action" value="add_feature">
      <div class="md:col-span-4">
        <label class="form-label" data-bn="ফিচারের নাম *" data-en="Feature Name *">Feature Name *</label>
        <input type="text" name="feature_name" required class="form-input text-sm" placeholder="e.g. Offline Sync Mode">
      </div>
      <div class="md:col-span-4">
        <label class="form-label" data-bn="টেকনিক্যাল নোট" data-en="Technical Notes">Technical Notes</label>
        <input type="text" name="notes" class="form-input text-sm" placeholder="API, schema, blocker notes...">
      </div>
      <div class="md:col-span-2">
        <label class="form-label" data-bn="ক্যাটাগরি" data-en="Tier">Tier</label>
        <select name="priority" class="form-input text-sm">
          <option value="mvp">MVP</option>
          <option value="core">Core</option>
          <option value="future">Future</option>
        </select>
      </div>
      <div class="md:col-span-2">
        <button type="submit" class="btn-primary w-full py-2 text-xs" data-bn="+ ফিচার যোগ" data-en="+ Add">+ Add</button>
      </div>
    </form>
  <?php endif; ?>
</section>

<!-- 5. FACEBOOK GROUP INSPIRATION HUB -->
<section id="inspirations-section" class="glass-card rounded-2xl p-5 sm:p-6">
  <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
    <div>
      <h2 class="text-lg font-display font-bold flex items-center gap-2">
        <span>💡</span>
        <span data-bn="ফেসবুক গ্রুপ ইনস্পিরেশন হাব" data-en="Facebook Group Inspiration Hub">
          <?= $lang === 'en' ? 'Facebook Group Inspiration Hub' : 'ফেসবুক গ্রুপ ইনস্পিরেশন হাব' ?>
        </span>
      </h2>
      <p class="text-xs muted-text" data-bn='"The Parallel Universe of Atosh" গ্রুপের পোস্ট, গল্প ও ভিডিও লিংক।'
         data-en='Saved posts, stories &amp; videos from "The Parallel Universe of Atosh" community.'>
        "The Parallel Universe of Atosh"
      </p>
    </div>
    <a href="<?= e(route_url('inspiration', ['universe_id' => $id])) ?>" class="btn-glass px-3 py-1.5 text-xs" data-bn="সব ইনস্পিরেশন →" data-en="All Links →">All Links →</a>
  </div>

  <?php if (empty($inspirations)): ?>
    <div class="glass-subtle rounded-xl p-6 text-center text-sm muted-text mb-4" data-bn="কোনো ইনস্পিরেশন লিংক এখনো সংরক্ষণ করা হয়নি।" data-en="No inspiration links saved yet.">No inspiration links saved yet.</div>
  <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 mb-4">
      <?php foreach ($inspirations as $insp):
          $safeLink = safe_url($insp['source_url'] ?? null);
      ?>
        <div class="glass-subtle rounded-xl p-4 flex flex-col justify-between gap-2">
          <div>
            <div class="flex items-start justify-between gap-2">
              <div class="font-semibold text-sm"><?= e($insp['title']) ?></div>
              <?php if ($isAdmin): ?>
                <form method="post" onsubmit="return confirm('Remove inspiration?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="sub_action" value="delete_inspiration">
                  <input type="hidden" name="row_id" value="<?= (int)$insp['id'] ?>">
                  <button type="submit" class="icon-pill w-6 h-6 text-xs text-rose-400">×</button>
                </form>
              <?php endif; ?>
            </div>
            <?php if (!empty($insp['notes'])): ?>
              <p class="text-xs muted-text mt-1 leading-relaxed"><?= nl2br(e($insp['notes'])) ?></p>
            <?php endif; ?>
          </div>
          <?php if ($safeLink): ?>
            <a href="<?= e($safeLink) ?>" target="_blank" rel="noopener noreferrer"
               class="text-xs text-cyan-400 hover:underline font-medium inline-flex items-center gap-1 pt-1">
              🔗 <span data-bn="পোস্ট / লিংক খুলুন ↗" data-en="Open Post / Link ↗">Open Post / Link ↗</span>
            </a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <form method="post" class="glass-subtle rounded-xl p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="sub_action" value="add_inspiration">
      <div class="md:col-span-4">
        <label class="form-label" data-bn="শিরোনাম *" data-en="Title *">Title *</label>
        <input type="text" name="title" required class="form-input text-sm" placeholder="ফেসবুক গ্রুপ পোস্টের শিরোনাম">
      </div>
      <div class="md:col-span-3">
        <label class="form-label" data-bn="লিংক (URL)" data-en="Source URL">Source URL</label>
        <input type="url" name="source_url" class="form-input text-sm" placeholder="https://facebook.com/...">
      </div>
      <div class="md:col-span-3">
        <label class="form-label" data-bn="নোট" data-en="Notes">Notes</label>
        <input type="text" name="notes" class="form-input text-sm" placeholder="কী শিখলেন বা মনে রাখতে চান...">
      </div>
      <div class="md:col-span-2">
        <button type="submit" class="btn-primary w-full py-2 text-xs" data-bn="+ সেভ করুন" data-en="+ Save">+ Save</button>
      </div>
    </form>
  <?php endif; ?>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>
