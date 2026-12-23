<?php
/**
 * Obstacles & Blockers Tracker Module
 */
$pdo = get_db();
$lang = current_lang();
$isAdmin = is_admin();

$universeFilter = (int)($_GET['universe_id'] ?? 0);
$severityFilter = in_array($_GET['severity'] ?? '', ['low', 'medium', 'high'], true) ? $_GET['severity'] : '';
$statusFilter = in_array($_GET['status'] ?? '', ['open', 'mitigated', 'resolved'], true) ? $_GET['status'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_admin(false);
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $title = trim((string)($_POST['obstacle_title'] ?? ''));
        $severity = in_array($_POST['severity'] ?? '', ['low', 'medium', 'high'], true) ? $_POST['severity'] : 'medium';
        $solution = trim((string)($_POST['solution_plan'] ?? ''));
        if ($uid > 0 && $title !== '') {
            $pdo->prepare('INSERT INTO obstacles (universe_id, obstacle_title, severity, solution_plan, status) VALUES (?, ?, ?, ?, "open")')
                ->execute([$uid, $title, $severity, $solution]);
            set_flash('success', 'প্রতিবন্ধকতা যোগ হয়েছে! / Obstacle logged!');
        }
        redirect(route_url('obstacles', array_filter(['universe_id' => $universeFilter ?: null])));
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM obstacles WHERE id = ?')->execute([$id]);
        set_flash('info', 'প্রতিবন্ধকতা মুছে ফেলা হয়েছে।');
        redirect(route_url('obstacles', array_filter(['universe_id' => $universeFilter ?: null])));
    }
}

$visWhere = visibility_sql_clause($pdo, '', true);
$universes = $pdo->query("SELECT id, title_bn, title_en, icon FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$where = [];
$params = [];
if (!is_admin() && has_universe_column($pdo, 'visibility')) { $where[] = "u.visibility = 'public'"; }
if ($universeFilter > 0) { $where[] = 'o.universe_id = ?'; $params[] = $universeFilter; }
if ($severityFilter !== '') { $where[] = 'o.severity = ?'; $params[] = $severityFilter; }
if ($statusFilter !== '') { $where[] = 'o.status = ?'; $params[] = $statusFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT o.*, u.title_bn, u.title_en, u.icon
     FROM obstacles o
     JOIN universes u ON u.id = o.universe_id
     {$whereSql}
     ORDER BY FIELD(o.status, 'open', 'mitigated', 'resolved'), FIELD(o.severity, 'high', 'medium', 'low'), o.id DESC"
);
$stmt->execute($params);
$obstacles = $stmt->fetchAll();

$pageTitle = 'Obstacles Tracker';
$activeRoute = 'obstacles';
require APP_ROOT . '/includes/header.php';
?>

<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2">
    <span>🛡️</span>
    <span data-bn="প্রতিবন্ধকতা ও সমাধান ট্র্যাকার" data-en="Obstacles &amp; Blockers Tracker">Obstacles &amp; Blockers Tracker</span>
  </h1>
  <p class="text-sm muted-text mt-1" data-bn="কি কি প্রতিবন্ধকতা থাকতে পারে, তীব্রতা এবং সমাধানের পরিকল্পনা।"
     data-en="Track risks, severity levels, workarounds, and resolution status across all universes.">
    Identify challenges and build resilient solution plans.
  </p>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= e(base_url('index.php')) ?>" class="glass-card rounded-2xl p-4 mb-6 flex flex-wrap items-end gap-3">
  <input type="hidden" name="route" value="obstacles">
  <div class="flex-1 min-w-[200px]">
    <label class="form-label">Universe</label>
    <select name="universe_id" class="form-input text-sm">
      <option value="">All Universes</option>
      <?php foreach ($universes as $u): ?>
        <option value="<?= (int)$u['id'] ?>" <?= $universeFilter === (int)$u['id'] ? 'selected' : '' ?>>
          <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="min-w-[130px]">
    <label class="form-label">Severity</label>
    <select name="severity" class="form-input text-sm">
      <option value="">All</option>
      <option value="high" <?= $severityFilter === 'high' ? 'selected' : '' ?>>High</option>
      <option value="medium" <?= $severityFilter === 'medium' ? 'selected' : '' ?>>Medium</option>
      <option value="low" <?= $severityFilter === 'low' ? 'selected' : '' ?>>Low</option>
    </select>
  </div>
  <div class="min-w-[130px]">
    <label class="form-label">Status</label>
    <select name="status" class="form-input text-sm">
      <option value="">All</option>
      <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open</option>
      <option value="mitigated" <?= $statusFilter === 'mitigated' ? 'selected' : '' ?>>Mitigated</option>
      <option value="resolved" <?= $statusFilter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
    </select>
  </div>
  <button type="submit" class="btn-primary px-4 py-2 text-sm">Filter</button>
  <a href="<?= e(route_url('obstacles')) ?>" class="btn-glass px-4 py-2 text-sm">Reset</a>
</form>

<!-- Add Obstacle Form (Admin) -->
<?php if ($isAdmin): ?>
  <form method="post" class="glass-card rounded-2xl p-5 mb-6 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="md:col-span-3">
      <label class="form-label">Universe *</label>
      <select name="universe_id" required class="form-input text-sm">
        <?php foreach ($universes as $u): ?>
          <option value="<?= (int)$u['id'] ?>" <?= $universeFilter === (int)$u['id'] ? 'selected' : '' ?>>
            <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-3">
      <label class="form-label">Obstacle *</label>
      <input type="text" name="obstacle_title" required class="form-input text-sm" placeholder="কী সমস্যা হতে পারে...">
    </div>
    <div class="md:col-span-4">
      <label class="form-label">Solution Plan</label>
      <input type="text" name="solution_plan" class="form-input text-sm" placeholder="বিকল্প সমাধান পরিকল্পনা...">
    </div>
    <div class="md:col-span-1">
      <label class="form-label">Severity</label>
      <select name="severity" class="form-input text-sm">
        <option value="high">High</option>
        <option value="medium" selected>Med</option>
        <option value="low">Low</option>
      </select>
    </div>
    <div class="md:col-span-1">
      <button type="submit" class="btn-primary w-full py-2 text-sm">+</button>
    </div>
  </form>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <?php if (empty($obstacles)): ?>
    <div class="glass-card rounded-2xl p-10 text-center muted-text md:col-span-2">কোনো প্রতিবন্ধকতা পাওয়া যায়নি।</div>
  <?php else: ?>
    <?php foreach ($obstacles as $ob): ?>
      <div class="glass-card rounded-2xl p-5 flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-start justify-between gap-2 mb-1.5">
            <a href="<?= e(route_url('universe_view', ['id' => $ob['universe_id']])) ?>"
               class="text-[11px] text-cyan-400 hover:underline font-medium">
              <?= e($ob['icon'] . ' ' . universe_title($ob, $lang)) ?>
            </a>
            <?= render_badge($ob['severity']) ?>
          </div>
          <h3 class="font-semibold text-base mb-2"><?= e($ob['obstacle_title']) ?></h3>
          <?php if (!empty($ob['solution_plan'])): ?>
            <p class="text-xs secondary-text leading-relaxed glass-subtle rounded-xl p-3">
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
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$ob['id'] ?>">
              <button type="submit" class="icon-pill w-7 h-7 text-xs text-rose-400">×</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
