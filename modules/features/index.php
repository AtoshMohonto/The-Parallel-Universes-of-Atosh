<?php
/**
 * App Feature Specification Checklist (MVP / Core / Future)
 */
$pdo = get_db();
$lang = current_lang();
$isAdmin = is_admin();

$universeFilter = (int)($_GET['universe_id'] ?? 0);
$priorityFilter = in_array($_GET['priority'] ?? '', ['mvp', 'core', 'future'], true) ? $_GET['priority'] : '';
$statusFilter = in_array($_GET['status'] ?? '', ['planned', 'building', 'completed'], true) ? $_GET['status'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_admin(false);
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $name = trim((string)($_POST['feature_name'] ?? ''));
        $priority = in_array($_POST['priority'] ?? '', ['mvp', 'core', 'future'], true) ? $_POST['priority'] : 'mvp';
        $status = in_array($_POST['status'] ?? '', ['planned', 'building', 'completed'], true) ? $_POST['status'] : 'planned';
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($uid > 0 && $name !== '') {
            $pdo->prepare('INSERT INTO app_features (universe_id, feature_name, priority, status, notes) VALUES (?, ?, ?, ?, ?)')
                ->execute([$uid, $name, $priority, $status, $notes]);
            recalculate_universe_progress($pdo, $uid);
            set_flash('success', 'ফিচার যোগ হয়েছে! / Feature spec added!');
        }
        redirect(route_url('features', array_filter(['universe_id' => $universeFilter ?: null])));
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $uid = (int)($_POST['universe_id'] ?? 0);
        $pdo->prepare('DELETE FROM app_features WHERE id = ?')->execute([$id]);
        if ($uid > 0) recalculate_universe_progress($pdo, $uid);
        set_flash('info', 'ফিচার মুছে ফেলা হয়েছে।');
        redirect(route_url('features', array_filter(['universe_id' => $universeFilter ?: null])));
    }
}

$visWhere = visibility_sql_clause($pdo, '', true);
$universes = $pdo->query("SELECT id, title_bn, title_en, icon FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$where = [];
$params = [];
if (!is_admin() && has_universe_column($pdo, 'visibility')) { $where[] = "u.visibility = 'public'"; }
if ($universeFilter > 0) { $where[] = 'f.universe_id = ?'; $params[] = $universeFilter; }
if ($priorityFilter !== '') { $where[] = 'f.priority = ?'; $params[] = $priorityFilter; }
if ($statusFilter !== '') { $where[] = 'f.status = ?'; $params[] = $statusFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT f.*, u.title_bn, u.title_en, u.icon
     FROM app_features f
     JOIN universes u ON u.id = f.universe_id
     {$whereSql}
     ORDER BY FIELD(f.priority, 'mvp', 'core', 'future'), FIELD(f.status, 'building', 'planned', 'completed'), f.universe_id ASC"
);
$stmt->execute($params);
$features = $stmt->fetchAll();

$pageTitle = 'App Feature Specifications';
$activeRoute = 'features';
require APP_ROOT . '/includes/header.php';
?>

<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2">
    <span>🧩</span>
    <span data-bn="অ্যাপ ফিচার স্পেসিফিকেশন চেকলিস্ট" data-en="App Feature Specification Checklist">
      App Feature Specification Checklist
    </span>
  </h1>
  <p class="text-sm muted-text mt-1" data-bn="সফটওয়্যার ও ডিজিটাল প্রজেক্টের MVP, Core ও Future ফিচার পরিকল্পনা।"
     data-en="Plan software specs across MVP, Core &amp; Future tiers with live completion toggles.">
    Plan software specs across MVP, Core &amp; Future tiers.
  </p>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= e(base_url('index.php')) ?>" class="glass-card rounded-2xl p-4 mb-6 flex flex-wrap items-end gap-3">
  <input type="hidden" name="route" value="features">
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
    <label class="form-label">Priority Tier</label>
    <select name="priority" class="form-input text-sm">
      <option value="">All Tiers</option>
      <option value="mvp" <?= $priorityFilter === 'mvp' ? 'selected' : '' ?>>MVP</option>
      <option value="core" <?= $priorityFilter === 'core' ? 'selected' : '' ?>>Core</option>
      <option value="future" <?= $priorityFilter === 'future' ? 'selected' : '' ?>>Future</option>
    </select>
  </div>
  <div class="min-w-[140px]">
    <label class="form-label">Status</label>
    <select name="status" class="form-input text-sm">
      <option value="">All</option>
      <option value="planned" <?= $statusFilter === 'planned' ? 'selected' : '' ?>>Planned</option>
      <option value="building" <?= $statusFilter === 'building' ? 'selected' : '' ?>>Building</option>
      <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
    </select>
  </div>
  <button type="submit" class="btn-primary px-4 py-2 text-sm">Filter</button>
  <a href="<?= e(route_url('features')) ?>" class="btn-glass px-4 py-2 text-sm">Reset</a>
</form>

<!-- Add Feature Form (Admin) -->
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
      <label class="form-label">Feature Name *</label>
      <input type="text" name="feature_name" required class="form-input text-sm" placeholder="e.g. Dark Mode & Export">
    </div>
    <div class="md:col-span-3">
      <label class="form-label">Technical Notes</label>
      <input type="text" name="notes" class="form-input text-sm" placeholder="Stack notes, API, blockers...">
    </div>
    <div class="md:col-span-2">
      <label class="form-label">Priority</label>
      <select name="priority" class="form-input text-sm">
        <option value="mvp">MVP</option>
        <option value="core">Core</option>
        <option value="future">Future</option>
      </select>
    </div>
    <div class="md:col-span-1">
      <button type="submit" class="btn-primary w-full py-2 text-sm">+</button>
    </div>
  </form>
<?php endif; ?>

<div class="space-y-3">
  <?php if (empty($features)): ?>
    <div class="glass-card rounded-2xl p-10 text-center muted-text">কোনো অ্যাপ ফিচার পাওয়া যায়নি।</div>
  <?php else: ?>
    <?php foreach ($features as $f): ?>
      <div class="glass-card rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2 mb-1">
            <?= render_badge($f['priority']) ?>
            <a href="<?= e(route_url('universe_view', ['id' => $f['universe_id']])) ?>"
               class="text-[11px] text-cyan-400 hover:underline font-medium">
              <?= e($f['icon'] . ' ' . universe_title($f, $lang)) ?>
            </a>
          </div>
          <h3 class="font-semibold text-base"><?= e($f['feature_name']) ?></h3>
          <?php if (!empty($f['notes'])): ?>
            <p class="text-xs muted-text mt-1"><?= e($f['notes']) ?></p>
          <?php endif; ?>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button type="button"
                  onclick="cycleFeatureStatus(this, <?= (int)$f['id'] ?>)"
                  class="glass-badge toggle-chip <?= e(status_badge_meta($f['status'])['class']) ?>"
                  data-bn="<?= e(status_badge_meta($f['status'])['bn']) ?>"
                  data-en="<?= e(status_badge_meta($f['status'])['en']) ?>">
            <?= e($lang === 'en' ? status_badge_meta($f['status'])['en'] : status_badge_meta($f['status'])['bn']) ?>
          </button>
          <?php if ($isAdmin): ?>
            <form method="post" onsubmit="return confirm('Delete feature?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
              <input type="hidden" name="universe_id" value="<?= (int)$f['universe_id'] ?>">
              <button type="submit" class="icon-pill w-7 h-7 text-xs text-rose-400">×</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
