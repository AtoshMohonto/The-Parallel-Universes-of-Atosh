<?php
/**
 * Yearly / Monthly / Weekly Planner (ইয়ারলি / মান্থলি / উইকলি প্ল্যানার)
 * Links future plans & projects directly to Parallel Universes (or global life goals).
 */

$pdo = get_db();
$lang = current_lang();
$isAdmin = is_admin();
$tableReady = has_db_table($pdo, 'plans');

$scopeFilter = trim((string)($_GET['scope'] ?? 'all'));
if (!in_array($scopeFilter, ['all', 'yearly', 'monthly', 'weekly'], true)) {
    $scopeFilter = 'all';
}
$universeFilter = (int)($_GET['universe_id'] ?? 0);
$statusFilter = trim((string)($_GET['status'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableReady) {
    require_csrf();
    require_admin(false);
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add_plan') {
        $univId = (int)($_POST['universe_id'] ?? 0);
        $univIdVal = $univId > 0 ? $univId : null;
        $scope = in_array($_POST['plan_scope'] ?? '', ['yearly', 'monthly', 'weekly'], true) ? $_POST['plan_scope'] : 'monthly';
        $title = trim((string)($_POST['title'] ?? ''));
        $desc = trim((string)($_POST['description'] ?? ''));
        $period = trim((string)($_POST['period_label'] ?? ''));
        $targetDate = trim((string)($_POST['target_date'] ?? '')) ?: null;
        $priority = in_array($_POST['priority'] ?? '', ['high', 'medium', 'low'], true) ? $_POST['priority'] : 'medium';
        $visibility = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';

        if ($title === '') {
            set_flash('error', 'প্ল্যানের শিরোনাম আবশ্যক।');
        } else {
            $pdo->prepare(
                'INSERT INTO plans (universe_id, plan_scope, title, description, period_label, target_date, priority, status, visibility)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "todo", ?)'
            )->execute([$univIdVal, $scope, $title, $desc, $period, $targetDate, $priority, $visibility]);
            set_flash('success', 'নতুন প্ল্যান সংরক্ষিত হয়েছে! 🗓️');
        }
        redirect(route_url('plans', ['scope' => $scope]));
    }

    if ($action === 'delete_plan') {
        $pid = (int)($_POST['plan_id'] ?? 0);
        if ($pid > 0) {
            $pdo->prepare('DELETE FROM plans WHERE id = ?')->execute([$pid]);
            set_flash('info', 'প্ল্যানটি মুছে ফেলা হয়েছে।');
        }
        redirect(route_url('plans', ['scope' => $scopeFilter]));
    }
}

$visWhere = visibility_sql_clause($pdo, '', true);
$universes = $pdo->query("SELECT id, title_bn, title_en, icon FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$scopeStats = [
    'yearly'  => ['total' => 0, 'done' => 0],
    'monthly' => ['total' => 0, 'done' => 0],
    'weekly'  => ['total' => 0, 'done' => 0],
];
$plans = [];

if ($tableReady) {
    $statWhere = !$isAdmin ? "WHERE p.visibility = 'public' AND (u.id IS NULL OR u.visibility = 'public')" : '';
    if (!$isAdmin && !has_universe_column($pdo, 'visibility')) {
        $statWhere = "WHERE p.visibility = 'public'";
    }
    foreach ($pdo->query(
        "SELECT p.plan_scope, p.status, COUNT(*) AS cnt
         FROM plans p LEFT JOIN universes u ON u.id = p.universe_id
         {$statWhere}
         GROUP BY p.plan_scope, p.status"
    )->fetchAll() as $sr) {
        $sc = (string)$sr['plan_scope'];
        if (isset($scopeStats[$sc])) {
            $scopeStats[$sc]['total'] += (int)$sr['cnt'];
            if ($sr['status'] === 'done') {
                $scopeStats[$sc]['done'] += (int)$sr['cnt'];
            }
        }
    }

    $where = [];
    $params = [];
    if (!$isAdmin) {
        $where[] = "p.visibility = 'public'";
        if (has_universe_column($pdo, 'visibility')) {
            $where[] = "(u.id IS NULL OR u.visibility = 'public')";
        }
    }
    if ($scopeFilter !== 'all') {
        $where[] = 'p.plan_scope = ?';
        $params[] = $scopeFilter;
    }
    if ($universeFilter > 0) {
        $where[] = 'p.universe_id = ?';
        $params[] = $universeFilter;
    }
    if (in_array($statusFilter, ['todo', 'in_progress', 'done'], true)) {
        $where[] = 'p.status = ?';
        $params[] = $statusFilter;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare(
        "SELECT p.*, u.title_bn, u.title_en, u.icon
         FROM plans p
         LEFT JOIN universes u ON u.id = p.universe_id
         {$whereSql}
         ORDER BY FIELD(p.status, 'in_progress', 'todo', 'done'),
                  FIELD(p.priority, 'high', 'medium', 'low'),
                  COALESCE(p.target_date, '9999-12-31') ASC,
                  p.id DESC"
    );
    $stmt->execute($params);
    $plans = $stmt->fetchAll();
}

$pageTitle = 'Yearly, Monthly & Weekly Planner';
$activeRoute = 'plans';
require APP_ROOT . '/includes/header.php';
?>

<!-- Header -->
<section class="glass-card rounded-3xl p-6 mb-6">
  <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2.5">
    <span>🗓️</span>
    <span class="gradient-text" data-bn="ইয়ারলি / মান্থলি / উইকলি প্ল্যানার" data-en="Yearly / Monthly / Weekly Planner">
      <?= $lang === 'en' ? 'Yearly / Monthly / Weekly Planner' : 'ইয়ারলি / মান্থলি / উইকলি প্ল্যানার' ?>
    </span>
  </h1>
  <p class="text-xs sm:text-sm muted-text mt-1.5"
     data-bn="আপনার ভবিষ্যৎ প্রজেক্ট, লক্ষ্য ও প্রতিদিনের কাজকে বার্ষিক, মাসিক ও সাপ্তাহিক স্তরে সাজিয়ে ট্র্যাক করুন।"
     data-en="Organize your future projects &amp; routines into Yearly, Monthly, and Weekly execution layers.">
    <?= $lang === 'en'
        ? 'Organize your future projects & routines into Yearly, Monthly, and Weekly execution layers.'
        : 'আপনার ভবিষ্যৎ প্রজেক্ট, লক্ষ্য ও প্রতিদিনের কাজকে বার্ষিক, মাসিক ও সাপ্তাহিক স্তরে সাজিয়ে ট্র্যাক করুন।' ?>
  </p>
</section>

<?php if (!$tableReady): ?>
  <div class="glass-card rounded-2xl p-4 mb-6 border border-amber-400/40 bg-amber-500/10 text-sm text-amber-200 flex items-center justify-between">
    <span>⚡ প্ল্যানার চালু করতে Admin Panel থেকে <strong>Run v2 Upgrade</strong> চালান।</span>
    <?php if ($isAdmin): ?>
      <a href="<?= e(route_url('admin', ['tab' => 'system'])) ?>" class="btn-primary px-4 py-1.5 text-xs">Upgrade →</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- Scope Progress Cards -->
<section class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
  <?php foreach ([
      'yearly'  => ['icon' => '📆', 'bn' => 'বার্ষিক প্ল্যান (Yearly)',  'en' => 'Yearly Plans',  'color' => 'text-indigo-400'],
      'monthly' => ['icon' => '🗓️', 'bn' => 'মাসিক প্ল্যান (Monthly)',  'en' => 'Monthly Plans', 'color' => 'text-cyan-400'],
      'weekly'  => ['icon' => '📋', 'bn' => 'সাপ্তাহিক প্ল্যান (Weekly)', 'en' => 'Weekly Plans',  'color' => 'text-emerald-400'],
  ] as $sk => $sm):
      $tot = $scopeStats[$sk]['total'];
      $dn = $scopeStats[$sk]['done'];
      $pct = $tot > 0 ? (int)round(($dn / $tot) * 100) : 0;
  ?>
    <a href="<?= e(route_url('plans', ['scope' => $sk])) ?>"
       class="glass-card glass-card-interactive rounded-2xl p-5 <?= $scopeFilter === $sk ? 'border border-cyan-400/50' : '' ?>">
      <div class="flex items-center justify-between mb-2">
        <span class="text-sm font-bold <?= $sm['color'] ?>"><?= $sm['icon'] ?> <?= e($lang === 'en' ? $sm['en'] : $sm['bn']) ?></span>
        <span class="text-xs muted-text"><?= $dn ?>/<?= $tot ?></span>
      </div>
      <div class="progress-track h-2">
        <div class="progress-fill" style="width: <?= $pct ?>%;"></div>
      </div>
      <div class="text-[11px] muted-text mt-1.5"><?= $pct ?>% সম্পন্ন</div>
    </a>
  <?php endforeach; ?>
</section>

<!-- Scope Tabs + Filter -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-5">
  <div class="flex items-center gap-2 overflow-x-auto pb-1">
    <?php foreach (['all' => '🌌 সবগুলো', 'yearly' => '📆 Yearly', 'monthly' => '🗓️ Monthly', 'weekly' => '📋 Weekly'] as $tk => $tl): ?>
      <a href="<?= e(route_url('plans', ['scope' => $tk])) ?>" class="tab-btn <?= $scopeFilter === $tk ? 'active' : '' ?> whitespace-nowrap"><?= $tl ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" class="flex flex-wrap items-center gap-2">
    <input type="hidden" name="route" value="plans">
    <input type="hidden" name="scope" value="<?= e($scopeFilter) ?>">
    <select name="universe_id" class="form-input text-xs py-1.5 w-auto" onchange="this.form.submit()">
      <option value="0">সব ইউনিভার্স</option>
      <?php foreach ($universes as $u): ?>
        <option value="<?= (int)$u['id'] ?>" <?= $universeFilter === (int)$u['id'] ? 'selected' : '' ?>>
          <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="form-input text-xs py-1.5 w-auto" onchange="this.form.submit()">
      <option value="">সব স্ট্যাটাস</option>
      <option value="todo" <?= $statusFilter === 'todo' ? 'selected' : '' ?>>To Do</option>
      <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
      <option value="done" <?= $statusFilter === 'done' ? 'selected' : '' ?>>Done</option>
    </select>
  </form>
</div>

<!-- Admin Quick Add Plan -->
<?php if ($isAdmin && $tableReady): ?>
  <details class="glass-card rounded-2xl mb-6 overflow-hidden">
    <summary class="px-5 py-4 cursor-pointer font-display font-bold flex items-center justify-between hover:bg-white/5 transition">
      <span>➕ নতুন Yearly / Monthly / Weekly প্ল্যান যোগ করুন</span>
      <span class="text-xs muted-text">ক্লিক করে ফর্ম খুলুন</span>
    </summary>
    <form method="post" class="p-5 pt-2 border-t border-white/10 space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_plan">
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
        <div>
          <label class="form-label">সময়সীমা (Scope)</label>
          <select name="plan_scope" class="form-input">
            <option value="yearly" <?= $scopeFilter === 'yearly' ? 'selected' : '' ?>>📆 Yearly (বার্ষিক)</option>
            <option value="monthly" <?= ($scopeFilter === 'monthly' || $scopeFilter === 'all') ? 'selected' : '' ?>>🗓️ Monthly (মাসিক)</option>
            <option value="weekly" <?= $scopeFilter === 'weekly' ? 'selected' : '' ?>>📋 Weekly (সাপ্তাহিক)</option>
          </select>
        </div>
        <div>
          <label class="form-label">সম্পর্কিত ইউনিভার্স (ঐচ্ছিক)</label>
          <select name="universe_id" class="form-input">
            <option value="0">🌌 সাধারণ / সব ইউনিভার্স</option>
            <?php foreach ($universes as $u): ?>
              <option value="<?= (int)$u['id'] ?>"><?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label">পিরিয়ড লেবেল</label>
          <input type="text" name="period_label" class="form-input" placeholder="e.g. 2027 / Jan 2027 / W1">
        </div>
        <div>
          <label class="form-label">টার্গেট ডেট</label>
          <input type="date" name="target_date" class="form-input">
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
        <div class="sm:col-span-2">
          <label class="form-label">প্ল্যানের শিরোনাম *</label>
          <input type="text" name="title" required class="form-input" placeholder="যেমন: প্রতি মাসে ৫,০০০৳ টেলিস্কোপ ফান্ডে জমা">
        </div>
        <div>
          <label class="form-label">প্রায়োরিটি</label>
          <select name="priority" class="form-input">
            <option value="high">High</option>
            <option value="medium" selected>Medium</option>
            <option value="low">Low</option>
          </select>
        </div>
        <div>
          <label class="form-label">ভিজিবিলিটি</label>
          <select name="visibility" class="form-input">
            <option value="public">🌐 Public</option>
            <option value="private">🔒 Private</option>
          </select>
        </div>
      </div>

      <div>
        <label class="form-label">নোট / বিস্তারিত (ঐচ্ছিক)</label>
        <textarea name="description" rows="2" class="form-input" placeholder="কীভাবে অর্জন করবেন..."></textarea>
      </div>

      <div class="flex justify-end">
        <button type="submit" class="btn-primary px-6 py-2 text-sm">🚀 প্ল্যান সেভ করুন</button>
      </div>
    </form>
  </details>
<?php endif; ?>

<!-- Plans List -->
<?php if (empty($plans)): ?>
  <div class="glass-card rounded-2xl p-10 text-center">
    <div class="text-4xl mb-3">🎯</div>
    <h3 class="font-display font-bold text-lg">এখনো কোনো প্ল্যান যোগ করা হয়নি</h3>
    <p class="text-sm muted-text mt-1">বার্ষিক, মাসিক বা সাপ্তাহিক লক্ষ্য যোগ করে আপনার অগ্রগতি ট্র্যাক করুন।</p>
  </div>
<?php else: ?>
  <div class="space-y-3">
    <?php foreach ($plans as $pl):
        $pid = (int)$pl['id'];
        $isDone = ($pl['status'] === 'done');
        $scopeIcon = match ($pl['plan_scope']) {
            'yearly'  => '📆 Yearly',
            'weekly'  => '📋 Weekly',
            default   => '🗓️ Monthly',
        };
    ?>
      <article class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4" data-plan-row>
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
            <span class="glass-badge badge-purple text-[10px]"><?= $scopeIcon ?></span>
            <?= render_badge((string)$pl['priority']) ?>
            <?php if (!empty($pl['period_label'])): ?>
              <span class="glass-subtle rounded-full px-2 py-0.5 text-[11px] text-cyan-300"><?= e($pl['period_label']) ?></span>
            <?php endif; ?>
            <?php if (!empty($pl['universe_id'])): ?>
              <a href="<?= e(route_url('universe_view', ['id' => (int)$pl['universe_id']])) ?>"
                 class="glass-subtle rounded-full px-2 py-0.5 text-[11px] hover:text-cyan-400">
                <?= e($pl['icon'] . ' ' . universe_title($pl, $lang)) ?>
              </a>
            <?php endif; ?>
            <?php if ($pl['visibility'] === 'private'): ?>
              <?= render_visibility_badge('private') ?>
            <?php endif; ?>
          </div>

          <h3 data-plan-title class="font-display font-bold text-base <?= $isDone ? 'line-through opacity-60' : '' ?>">
            <?= e($pl['title']) ?>
          </h3>
          <?php if (!empty($pl['description'])): ?>
            <p class="text-xs sm:text-sm secondary-text mt-1"><?= nl2br(e($pl['description'])) ?></p>
          <?php endif; ?>
          <?php if (!empty($pl['target_date'])): ?>
            <div class="text-[11px] muted-text mt-1.5">🎯 Target: <?= e(format_date_nice($pl['target_date'])) ?></div>
          <?php endif; ?>
        </div>

        <div class="flex items-center gap-2 shrink-0">
          <?php if ($isAdmin): ?>
            <button type="button"
                    onclick="cyclePlanStatus(this, <?= $pid ?>)"
                    class="glass-badge <?= e(status_badge_meta((string)$pl['status'])['class']) ?> cursor-pointer hover:brightness-110"
                    data-bn="<?= e(status_badge_meta((string)$pl['status'])['bn']) ?>"
                    data-en="<?= e(status_badge_meta((string)$pl['status'])['en']) ?>">
              <?= e($lang === 'en' ? status_badge_meta((string)$pl['status'])['en'] : status_badge_meta((string)$pl['status'])['bn']) ?>
            </button>
            <form method="post" onsubmit="return confirm('প্ল্যানটি মুছে ফেলবেন?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_plan">
              <input type="hidden" name="plan_id" value="<?= $pid ?>">
              <button type="submit" class="icon-pill w-8 h-8 text-xs hover:bg-rose-500/20">🗑️</button>
            </form>
          <?php else: ?>
            <?= render_badge((string)$pl['status']) ?>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
