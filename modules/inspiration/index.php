<?php
/**
 * Facebook Group ("The Parallel Universe of Atosh") Inspiration Hub
 */
$pdo = get_db();
$lang = current_lang();
$isAdmin = is_admin();

$universeFilter = (int)($_GET['universe_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    require_admin(false);
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $url = safe_url($_POST['source_url'] ?? null);
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($uid > 0 && $title !== '') {
            $pdo->prepare('INSERT INTO inspirations (universe_id, title, source_url, notes) VALUES (?, ?, ?, ?)')
                ->execute([$uid, $title, $url, $notes]);
            set_flash('success', 'ইনস্পিরেশন সংরক্ষিত হয়েছে! / Inspiration bookmarked!');
        }
        redirect(route_url('inspiration', array_filter(['universe_id' => $universeFilter ?: null])));
    }
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM inspirations WHERE id = ?')->execute([$id]);
        set_flash('info', 'ইনস্পিরেশন মুছে ফেলা হয়েছে।');
        redirect(route_url('inspiration', array_filter(['universe_id' => $universeFilter ?: null])));
    }
}

$visWhere = visibility_sql_clause($pdo, '', true);
$universes = $pdo->query("SELECT id, title_bn, title_en, icon FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$where = [];
$params = [];
if (!is_admin() && has_universe_column($pdo, 'visibility')) { $where[] = "u.visibility = 'public'"; }
if ($universeFilter > 0) { $where[] = 'i.universe_id = ?'; $params[] = $universeFilter; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT i.*, u.title_bn, u.title_en, u.icon
     FROM inspirations i
     JOIN universes u ON u.id = i.universe_id
     {$whereSql}
     ORDER BY i.id DESC"
);
$stmt->execute($params);
$inspirations = $stmt->fetchAll();

$pageTitle = 'Inspiration Hub';
$activeRoute = 'inspiration';
require APP_ROOT . '/includes/header.php';
?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2">
      <span>💡</span>
      <span data-bn="ফেসবুক গ্রুপ ইনস্পিরেশন হাব" data-en="Facebook Group Inspiration Hub">
        Facebook Group Inspiration Hub
      </span>
    </h1>
    <p class="text-sm muted-text mt-1"
       data-bn='"The Parallel Universe of Atosh" ফেসবুক গ্রুপের পোস্ট, গল্প ও ভিডিও বুকমার্ক।'
       data-en='Curated posts, stories, and videos from "The Parallel Universe of Atosh" community.'>
      Curated bookmarks from "The Parallel Universe of Atosh".
    </p>
  </div>
  <a href="<?= e(FB_GROUP_URL) ?>" target="_blank" rel="noopener noreferrer" class="btn-glass px-4 py-2 text-xs shrink-0">
    🌐 <span data-bn="ফেসবুক গ্রুপ খুলুন ↗" data-en="Open Facebook Group ↗">Open Facebook Group ↗</span>
  </a>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= e(base_url('index.php')) ?>" class="glass-card rounded-2xl p-4 mb-6 flex flex-wrap items-end gap-3">
  <input type="hidden" name="route" value="inspiration">
  <div class="flex-1 min-w-[200px]">
    <label class="form-label">Filter by Universe</label>
    <select name="universe_id" class="form-input text-sm">
      <option value="">All Universes</option>
      <?php foreach ($universes as $u): ?>
        <option value="<?= (int)$u['id'] ?>" <?= $universeFilter === (int)$u['id'] ? 'selected' : '' ?>>
          <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn-primary px-4 py-2 text-sm">Filter</button>
  <a href="<?= e(route_url('inspiration')) ?>" class="btn-glass px-4 py-2 text-sm">Reset</a>
</form>

<!-- Add Inspiration (Admin) -->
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
      <label class="form-label">Post / Idea Title *</label>
      <input type="text" name="title" required class="form-input text-sm" placeholder="পোস্টের শিরোনাম">
    </div>
    <div class="md:col-span-3">
      <label class="form-label">Facebook / Video URL</label>
      <input type="url" name="source_url" class="form-input text-sm" placeholder="https://www.facebook.com/...">
    </div>
    <div class="md:col-span-2">
      <label class="form-label">Notes</label>
      <input type="text" name="notes" class="form-input text-sm" placeholder="মূল শিক্ষা...">
    </div>
    <div class="md:col-span-1">
      <button type="submit" class="btn-primary w-full py-2 text-sm">+</button>
    </div>
  </form>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
  <?php if (empty($inspirations)): ?>
    <div class="glass-card rounded-2xl p-10 text-center muted-text md:col-span-3">কোনো ইনস্পিরেশন বুকমার্ক পাওয়া যায়নি।</div>
  <?php else: ?>
    <?php foreach ($inspirations as $insp):
        $safeLink = safe_url($insp['source_url'] ?? null);
    ?>
      <article class="glass-card glass-card-interactive rounded-2xl p-5 flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-start justify-between gap-2 mb-2">
            <a href="<?= e(route_url('universe_view', ['id' => $insp['universe_id']])) ?>"
               class="text-[11px] text-cyan-400 hover:underline font-medium">
              <?= e($insp['icon'] . ' ' . universe_title($insp, $lang)) ?>
            </a>
            <?php if ($isAdmin): ?>
              <form method="post" onsubmit="return confirm('Delete bookmark?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$insp['id'] ?>">
                <button type="submit" class="icon-pill w-6 h-6 text-xs text-rose-400">×</button>
              </form>
            <?php endif; ?>
          </div>
          <h3 class="font-semibold text-base leading-snug mb-2"><?= e($insp['title']) ?></h3>
          <?php if (!empty($insp['notes'])): ?>
            <p class="text-xs secondary-text leading-relaxed"><?= nl2br(e($insp['notes'])) ?></p>
          <?php endif; ?>
        </div>
        <div class="flex items-center justify-between pt-3 border-t border-white/10 text-xs">
          <span class="muted-text"><?= e(format_date_nice($insp['created_at'])) ?></span>
          <?php if ($safeLink): ?>
            <a href="<?= e($safeLink) ?>" target="_blank" rel="noopener noreferrer"
               class="text-cyan-400 font-semibold hover:underline">Open Link ↗</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
