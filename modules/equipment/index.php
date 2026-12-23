<?php
/**
 * Custom Equipment & Bucket List Manager
 */
$pdo = get_db();
$lang = current_lang();
$isAdmin = is_admin();

$universeFilter = (int)($_GET['universe_id'] ?? 0);
$statusFilter = in_array($_GET['status'] ?? '', ['pending', 'purchased'], true) ? $_GET['status'] : '';
$priorityFilter = in_array($_GET['priority'] ?? '', ['high', 'medium', 'low'], true) ? $_GET['priority'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_admin(false);
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $name = trim((string)($_POST['item_name'] ?? ''));
        $est = max(0, (float)($_POST['estimated_cost'] ?? 0));
        $act = max(0, (float)($_POST['actual_cost'] ?? 0));
        $priority = in_array($_POST['priority'] ?? '', ['high', 'medium', 'low'], true) ? $_POST['priority'] : 'medium';
        $status = in_array($_POST['status'] ?? '', ['pending', 'purchased'], true) ? $_POST['status'] : 'pending';
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($uid > 0 && $name !== '') {
            $pdo->prepare('INSERT INTO equipment_items (universe_id, item_name, estimated_cost, actual_cost, status, priority, notes) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$uid, $name, $est, $act, $status, $priority, $notes]);
            recalculate_universe_progress($pdo, $uid);
            set_flash('success', 'ইকুইপমেন্ট যোগ হয়েছে! / Equipment item added!');
        }
        redirect(route_url('equipment', array_filter(['universe_id' => $universeFilter ?: null])));
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $uid = (int)($_POST['universe_id'] ?? 0);
        $pdo->prepare('DELETE FROM equipment_items WHERE id = ?')->execute([$id]);
        if ($uid > 0) recalculate_universe_progress($pdo, $uid);
        set_flash('info', 'আইটেম মুছে ফেলা হয়েছে।');
        redirect(route_url('equipment', array_filter(['universe_id' => $universeFilter ?: null])));
    }
}

$visWhere = visibility_sql_clause($pdo, '', true);
$universes = $pdo->query("SELECT id, title_bn, title_en, icon FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$where = [];
$params = [];
if (!is_admin() && has_universe_column($pdo, 'visibility')) { $where[] = "u.visibility = 'public'"; }
if ($universeFilter > 0) { $where[] = 'e.universe_id = ?'; $params[] = $universeFilter; }
if ($statusFilter !== '') { $where[] = 'e.status = ?'; $params[] = $statusFilter; }
if ($priorityFilter !== '') { $where[] = 'e.priority = ?'; $params[] = $priorityFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT e.*, u.title_bn, u.title_en, u.icon
     FROM equipment_items e
     JOIN universes u ON u.id = e.universe_id
     {$whereSql}
     ORDER BY FIELD(e.status, 'pending', 'purchased'), FIELD(e.priority, 'high', 'medium', 'low'), e.universe_id ASC"
);
$stmt->execute($params);
$items = $stmt->fetchAll();

$sumEst = 0.0;
$sumActual = 0.0;
$purchasedCount = 0;
foreach ($items as $it) {
    $sumEst += (float)$it['estimated_cost'];
    $sumActual += (float)$it['actual_cost'];
    if ($it['status'] === 'purchased') $purchasedCount++;
}

$pageTitle = 'Equipment & Bucket List';
$activeRoute = 'equipment';
require APP_ROOT . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2">
      <span>🎒</span>
      <span data-bn="ইকুইপমেন্ট ও বাকেট লিস্ট" data-en="Equipment &amp; Bucket List">Equipment &amp; Bucket List</span>
    </h1>
    <p class="text-sm muted-text mt-1" data-bn="প্রয়োজনীয় গিয়ার, আনুমানিক ও প্রকৃত খরচ — এক ক্লিকে Purchased টগল করুন।"
       data-en="Track gear &amp; assets with estimated vs actual costs and one-click status toggles.">
      Track gear &amp; assets across all universes.
    </p>
  </div>
</div>

<!-- Totals -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text" data-bn="মোট আইটেম" data-en="Total Items">Total Items</div>
    <div class="text-2xl font-display font-bold mt-1"><?= count($items) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text" data-bn="কেনা হয়েছে" data-en="Purchased">Purchased</div>
    <div class="text-2xl font-display font-bold text-emerald-400 mt-1"><?= $purchasedCount ?> / <?= count($items) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text" data-bn="মোট আনুমানিক মূল্য" data-en="Total Estimated">Total Estimated</div>
    <div class="text-2xl font-display font-bold mt-1"><?= e(format_bdt($sumEst)) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text" data-bn="মোট প্রকৃত খরচ" data-en="Actual Spent">Actual Spent</div>
    <div class="text-2xl font-display font-bold text-cyan-400 mt-1"><?= e(format_bdt($sumActual)) ?></div>
  </div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= e(base_url('index.php')) ?>" class="glass-card rounded-2xl p-4 mb-6 flex flex-wrap items-end gap-3">
  <input type="hidden" name="route" value="equipment">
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
  <div class="min-w-[140px]">
    <label class="form-label">Status</label>
    <select name="status" class="form-input text-sm">
      <option value="">All</option>
      <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
      <option value="purchased" <?= $statusFilter === 'purchased' ? 'selected' : '' ?>>Purchased</option>
    </select>
  </div>
  <div class="min-w-[140px]">
    <label class="form-label">Priority</label>
    <select name="priority" class="form-input text-sm">
      <option value="">All</option>
      <option value="high" <?= $priorityFilter === 'high' ? 'selected' : '' ?>>High</option>
      <option value="medium" <?= $priorityFilter === 'medium' ? 'selected' : '' ?>>Medium</option>
      <option value="low" <?= $priorityFilter === 'low' ? 'selected' : '' ?>>Low</option>
    </select>
  </div>
  <button type="submit" class="btn-primary px-4 py-2 text-sm">Filter</button>
  <a href="<?= e(route_url('equipment')) ?>" class="btn-glass px-4 py-2 text-sm">Reset</a>
</form>

<!-- Add Equipment (Admin) -->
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
      <label class="form-label">Item Name *</label>
      <input type="text" name="item_name" required class="form-input text-sm" placeholder="e.g. RTX 3050 / Maono PD200X">
    </div>
    <div class="md:col-span-2">
      <label class="form-label">Est. Cost (৳)</label>
      <input type="number" name="estimated_cost" min="0" step="50" value="0" class="form-input text-sm">
    </div>
    <div class="md:col-span-2">
      <label class="form-label">Actual (৳)</label>
      <input type="number" name="actual_cost" min="0" step="50" value="0" class="form-input text-sm">
    </div>
    <div class="md:col-span-1">
      <label class="form-label">Priority</label>
      <select name="priority" class="form-input text-sm">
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

<!-- Table -->
<div class="glass-card rounded-2xl p-2 sm:p-4">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th data-bn="আইটেম ও ইউনিভার্স" data-en="Item &amp; Universe">Item &amp; Universe</th>
          <th data-bn="প্রায়োরিটি" data-en="Priority">Priority</th>
          <th data-bn="আনুমানিক" data-en="Estimated">Estimated</th>
          <th data-bn="প্রকৃত" data-en="Actual">Actual</th>
          <th data-bn="স্ট্যাটাস" data-en="Status">Status</th>
          <?php if ($isAdmin): ?><th></th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr><td colspan="6" class="text-center py-8 muted-text">কোনো ইকুইপমেন্ট পাওয়া যায়নি।</td></tr>
        <?php else: ?>
          <?php foreach ($items as $it): ?>
            <tr data-equipment-row data-status="<?= e($it['status']) ?>">
              <td>
                <a href="<?= e(route_url('universe_view', ['id' => $it['universe_id']])) ?>"
                   class="text-[11px] text-cyan-400 hover:underline block">
                  <?= e($it['icon'] . ' ' . universe_title($it, $lang)) ?>
                </a>
                <div class="font-semibold text-sm <?= $it['status'] === 'purchased' ? 'line-through opacity-65' : '' ?>" data-item-name>
                  <?= e($it['item_name']) ?>
                </div>
                <?php if (!empty($it['notes'])): ?>
                  <div class="text-xs muted-text"><?= e($it['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td><?= render_badge($it['priority']) ?></td>
              <td><?= e(format_bdt($it['estimated_cost'])) ?></td>
              <td class="text-emerald-400"><?= (float)$it['actual_cost'] > 0 ? e(format_bdt($it['actual_cost'])) : '—' ?></td>
              <td>
                <button type="button"
                        onclick="toggleEquipmentStatus(this, <?= (int)$it['id'] ?>)"
                        class="glass-badge toggle-chip <?= e(status_badge_meta($it['status'])['class']) ?>"
                        data-bn="<?= e(status_badge_meta($it['status'])['bn']) ?>"
                        data-en="<?= e(status_badge_meta($it['status'])['en']) ?>">
                  <?= e($lang === 'en' ? status_badge_meta($it['status'])['en'] : status_badge_meta($it['status'])['bn']) ?>
                </button>
              </td>
              <?php if ($isAdmin): ?>
                <td class="text-right">
                  <form method="post" onsubmit="return confirm('Delete item?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                    <input type="hidden" name="universe_id" value="<?= (int)$it['universe_id'] ?>">
                    <button type="submit" class="icon-pill w-7 h-7 text-xs text-rose-400">×</button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
