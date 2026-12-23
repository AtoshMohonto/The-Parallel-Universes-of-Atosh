<?php
/**
 * Global Action Roadmap Module (Step 1 -> Step 2... across all Universes)
 */
$pdo = get_db();
$lang = current_lang();
$isAdmin = is_admin();

$universeFilter = (int)($_GET['universe_id'] ?? 0);
$statusFilter = in_array($_GET['status'] ?? '', ['todo', 'in_progress', 'done'], true) ? $_GET['status'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_admin(false);
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $targetDate = trim((string)($_POST['target_date'] ?? '')) ?: null;
        $status = in_array($_POST['status'] ?? '', ['todo', 'in_progress', 'done'], true) ? $_POST['status'] : 'todo';
        if ($uid > 0 && $title !== '') {
            $st = $pdo->prepare('SELECT COALESCE(MAX(step_order), 0) FROM roadmap_steps WHERE universe_id = ?');
            $st->execute([$uid]);
            $next = ((int)$st->fetchColumn()) + 1;
            $pdo->prepare('INSERT INTO roadmap_steps (universe_id, step_order, title, notes, target_date, status) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$uid, $next, $title, $notes, $targetDate, $status]);
            recalculate_universe_progress($pdo, $uid);
            set_flash('success', 'নতুন রোডম্যাপ ধাপ যোগ হয়েছে! / Roadmap step added!');
        }
        redirect(route_url('roadmap', array_filter(['universe_id' => $universeFilter ?: null, 'status' => $statusFilter ?: null])));
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $uid = (int)($_POST['universe_id'] ?? 0);
        $pdo->prepare('DELETE FROM roadmap_steps WHERE id = ?')->execute([$id]);
        if ($uid > 0) recalculate_universe_progress($pdo, $uid);
        set_flash('info', 'ধাপটি মুছে ফেলা হয়েছে।');
        redirect(route_url('roadmap', array_filter(['universe_id' => $universeFilter ?: null, 'status' => $statusFilter ?: null])));
    }
}

$visWhere = visibility_sql_clause($pdo, '', true);
$universes = $pdo->query("SELECT id, title_bn, title_en, icon FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$where = [];
$params = [];
if (!is_admin() && has_universe_column($pdo, 'visibility')) {
    $where[] = "u.visibility = 'public'";
}
if ($universeFilter > 0) {
    $where[] = 'r.universe_id = ?';
    $params[] = $universeFilter;
}
if ($statusFilter !== '') {
    $where[] = 'r.status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT r.*, u.title_bn, u.title_en, u.icon
     FROM roadmap_steps r
     JOIN universes u ON u.id = r.universe_id
     {$whereSql}
     ORDER BY r.universe_id ASC, r.step_order ASC, r.id ASC"
);
$stmt->execute($params);
$steps = $stmt->fetchAll();

$counts = ['todo' => 0, 'in_progress' => 0, 'done' => 0];
foreach ($steps as $s) {
    $counts[$s['status']] = ($counts[$s['status']] ?? 0) + 1;
}

$pageTitle = 'Action Roadmap';
$activeRoute = 'roadmap';
require APP_ROOT . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2">
      <span>🗺️</span>
      <span data-bn="ধাপে ধাপে অ্যাকশন রোডম্যাপ" data-en="Step-by-Step Action Roadmap">Action Roadmap</span>
    </h1>
    <p class="text-sm muted-text mt-1" data-bn="কোনটার পর কি করতে হবে — প্রতিটি ইউনিভার্সের ধারাবাহিক পরিকল্পনা।"
       data-en="Ordered sequential steps across all universes with live status toggles.">
      Ordered sequential steps across all universes.
    </p>
  </div>
  <div class="flex gap-2 text-xs">
    <span class="glass-badge badge-slate">To Do: <?= $counts['todo'] ?></span>
    <span class="glass-badge badge-indigo">In Progress: <?= $counts['in_progress'] ?></span>
    <span class="glass-badge badge-emerald">Done: <?= $counts['done'] ?></span>
  </div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= e(base_url('index.php')) ?>" class="glass-card rounded-2xl p-4 mb-6 flex flex-wrap items-end gap-3">
  <input type="hidden" name="route" value="roadmap">
  <div class="flex-1 min-w-[200px]">
    <label class="form-label" data-bn="ইউনিভার্স নির্বাচন" data-en="Filter by Universe">Universe</label>
    <select name="universe_id" class="form-input text-sm">
      <option value="">All Universes</option>
      <?php foreach ($universes as $u): ?>
        <option value="<?= (int)$u['id'] ?>" <?= $universeFilter === (int)$u['id'] ? 'selected' : '' ?>>
          <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="min-w-[160px]">
    <label class="form-label" data-bn="স্ট্যাটাস" data-en="Status">Status</label>
    <select name="status" class="form-input text-sm">
      <option value="">All Status</option>
      <option value="todo" <?= $statusFilter === 'todo' ? 'selected' : '' ?>>To Do</option>
      <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
      <option value="done" <?= $statusFilter === 'done' ? 'selected' : '' ?>>Done</option>
    </select>
  </div>
  <button type="submit" class="btn-primary px-4 py-2 text-sm">Filter</button>
  <a href="<?= e(route_url('roadmap')) ?>" class="btn-glass px-4 py-2 text-sm">Reset</a>
</form>

<!-- Add Step Form (Admin) -->
<?php if ($isAdmin): ?>
  <form method="post" class="glass-card rounded-2xl p-5 mb-6 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="md:col-span-3">
      <label class="form-label" data-bn="ইউনিভার্স *" data-en="Universe *">Universe *</label>
      <select name="universe_id" required class="form-input text-sm">
        <?php foreach ($universes as $u): ?>
          <option value="<?= (int)$u['id'] ?>" <?= $universeFilter === (int)$u['id'] ? 'selected' : '' ?>>
            <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-3">
      <label class="form-label" data-bn="ধাপের শিরোনাম *" data-en="Step Title *">Step Title *</label>
      <input type="text" name="title" required class="form-input text-sm" placeholder="পরবর্তী করণীয় কাজ...">
    </div>
    <div class="md:col-span-3">
      <label class="form-label" data-bn="বিস্তারিত নোট" data-en="Execution Notes">Notes</label>
      <input type="text" name="notes" class="form-input text-sm" placeholder="কীভাবে সম্পন্ন করবেন...">
    </div>
    <div class="md:col-span-2">
      <label class="form-label" data-bn="টার্গেট তারিখ" data-en="Target Date">Target Date</label>
      <input type="date" name="target_date" class="form-input text-sm">
    </div>
    <div class="md:col-span-1">
      <button type="submit" class="btn-primary w-full py-2 text-sm">+</button>
    </div>
  </form>
<?php endif; ?>

<!-- Steps List -->
<div class="space-y-3">
  <?php if (empty($steps)): ?>
    <div class="glass-card rounded-2xl p-10 text-center muted-text">কোনো রোডম্যাপ ধাপ পাওয়া যায়নি।</div>
  <?php else: ?>
    <?php foreach ($steps as $s): ?>
      <div class="glass-card rounded-2xl p-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3"
           data-roadmap-row data-status="<?= e($s['status']) ?>">
        <div class="flex items-start gap-3 min-w-0">
          <div class="w-9 h-9 rounded-xl bg-indigo-500/20 border border-indigo-400/30 font-display font-bold text-indigo-300 text-xs flex items-center justify-center shrink-0">
            #<?= (int)$s['step_order'] ?>
          </div>
          <div class="min-w-0">
            <a href="<?= e(route_url('universe_view', ['id' => $s['universe_id']])) ?>"
               class="text-[11px] text-cyan-400 hover:underline font-medium">
              <?= e($s['icon'] . ' ' . universe_title($s, $lang)) ?>
            </a>
            <h3 class="font-semibold text-sm sm:text-base <?= $s['status'] === 'done' ? 'line-through opacity-60' : '' ?>" data-step-title>
              <?= e($s['title']) ?>
            </h3>
            <?php if (!empty($s['notes'])): ?>
              <p class="text-xs muted-text mt-1 leading-relaxed"><?= nl2br(e($s['notes'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($s['target_date'])): ?>
              <div class="text-[11px] muted-text mt-1.5">📅 <?= e(format_date_nice($s['target_date'])) ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div class="flex items-center gap-1.5 shrink-0 self-end sm:self-start">
          <button type="button"
                  onclick="cycleRoadmapStatus(this, <?= (int)$s['id'] ?>)"
                  class="glass-badge toggle-chip <?= e(status_badge_meta($s['status'])['class']) ?>"
                  data-bn="<?= e(status_badge_meta($s['status'])['bn']) ?>"
                  data-en="<?= e(status_badge_meta($s['status'])['en']) ?>">
            <?= e($lang === 'en' ? status_badge_meta($s['status'])['en'] : status_badge_meta($s['status'])['bn']) ?>
          </button>
          <?php if ($isAdmin): ?>
            <button type="button" onclick="moveRoadmapStep(<?= (int)$s['id'] ?>, 'up')" class="icon-pill w-7 h-7 text-xs" title="Move Up">↑</button>
            <button type="button" onclick="moveRoadmapStep(<?= (int)$s['id'] ?>, 'down')" class="icon-pill w-7 h-7 text-xs" title="Move Down">↓</button>
            <form method="post" onsubmit="return confirm('Delete this step?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <input type="hidden" name="universe_id" value="<?= (int)$s['universe_id'] ?>">
              <button type="submit" class="icon-pill w-7 h-7 text-xs text-rose-400">×</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
