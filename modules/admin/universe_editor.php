<?php
/**
 * Admin Partial: Per-Universe All-in-One Editor Workbench
 * Edit budgets, demand, metadata, and inspect/manage all content counts in one place.
 */

$editUnivId = (int)($_GET['id'] ?? 0);
if ($editUnivId <= 0 && !empty($allUniverses)) {
    $editUnivId = (int)$allUniverses[0]['id'];
}

$uStmt = $pdo->prepare('SELECT * FROM universes WHERE id = ? LIMIT 1');
$uStmt->execute([$editUnivId]);
$eu = $uStmt->fetch();

if (!$eu): ?>
  <div class="glass-card rounded-2xl p-8 text-center muted-text">কোনো ইউনিভার্স পাওয়া যায়নি।</div>
<?php return; endif;

$countOf = static function (PDO $pdo, string $table, int $uid): int {
    if (!has_db_table($pdo, $table)) return 0;
    $st = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE universe_id = ?");
    $st->execute([$uid]);
    return (int)$st->fetchColumn();
};

$counts = [
    'roadmap_steps'        => $countOf($pdo, 'roadmap_steps', $editUnivId),
    'equipment_items'      => $countOf($pdo, 'equipment_items', $editUnivId),
    'obstacles'            => $countOf($pdo, 'obstacles', $editUnivId),
    'app_features'         => $countOf($pdo, 'app_features', $editUnivId),
    'inspirations'         => $countOf($pdo, 'inspirations', $editUnivId),
    'universe_posts'       => $countOf($pdo, 'universe_posts', $editUnivId),
    'universe_media'       => $countOf($pdo, 'universe_media', $editUnivId),
    'plans'                => $countOf($pdo, 'plans', $editUnivId),
    'finance_transactions' => $countOf($pdo, 'finance_transactions', $editUnivId),
];

$rmRows = $pdo->prepare('SELECT * FROM roadmap_steps WHERE universe_id = ? ORDER BY step_order ASC, id ASC');
$rmRows->execute([$editUnivId]);
$rmRows = $rmRows->fetchAll();

$eqRows = $pdo->prepare('SELECT * FROM equipment_items WHERE universe_id = ? ORDER BY id ASC');
$eqRows->execute([$editUnivId]);
$eqRows = $eqRows->fetchAll();

$obRows = $pdo->prepare('SELECT * FROM obstacles WHERE universe_id = ? ORDER BY id DESC');
$obRows->execute([$editUnivId]);
$obRows = $obRows->fetchAll();
?>

<!-- Universe Picker Bar -->
<div class="glass-card rounded-2xl p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
  <form method="get" class="flex flex-wrap items-center gap-2">
    <input type="hidden" name="route" value="admin">
    <input type="hidden" name="tab" value="universe_editor">
    <label class="text-xs font-bold muted-text">ইউনিভার্স নির্বাচন করুন:</label>
    <select name="id" class="form-input text-sm w-auto min-w-[240px]" onchange="this.form.submit()">
      <?php foreach ($allUniverses as $opt): ?>
        <option value="<?= (int)$opt['id'] ?>" <?= (int)$opt['id'] === $editUnivId ? 'selected' : '' ?>>
          #<?= (int)$opt['id'] ?> <?= e($opt['icon'] . ' ' . universe_title($opt, $lang)) ?>
          <?= ($opt['visibility'] ?? 'public') === 'private' ? '(🔒)' : '' ?>
        </option>
      <?php endforeach; ?>
    </select>
  </form>
  <div class="flex flex-wrap gap-2 text-xs">
    <a href="<?= e(route_url('universe_view', ['id' => $editUnivId])) ?>" class="btn-glass px-3 py-1.5">👁️ Workspace</a>
    <a href="<?= e(route_url('journal', ['universe_id' => $editUnivId])) ?>" class="btn-glass px-3 py-1.5">📝 Posts (<?= $counts['universe_posts'] ?>)</a>
    <a href="<?= e(route_url('media', ['universe_id' => $editUnivId])) ?>" class="btn-glass px-3 py-1.5">🎞️ Media (<?= $counts['universe_media'] ?>)</a>
    <a href="<?= e(route_url('plans', ['universe_id' => $editUnivId])) ?>" class="btn-glass px-3 py-1.5">🗓️ Plans (<?= $counts['plans'] ?>)</a>
  </div>
</div>

<!-- Content Inventory Counts -->
<div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-9 gap-2 mb-5 text-center text-xs">
  <?php foreach ([
      'roadmap_steps' => '🗺️ Steps',
      'equipment_items' => '🎒 Gear',
      'obstacles' => '🛡️ Obstacles',
      'app_features' => '🧩 Features',
      'inspirations' => '💡 Insp.',
      'universe_posts' => '📝 Posts',
      'universe_media' => '🎞️ Media',
      'plans' => '🗓️ Plans',
      'finance_transactions' => '💳 Finance',
  ] as $ck => $cl): ?>
    <div class="glass-subtle rounded-xl p-2.5">
      <div class="font-display font-bold text-base text-cyan-300"><?= $counts[$ck] ?></div>
      <div class="text-[10px] muted-text truncate"><?= $cl ?></div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Complete Universe Metadata & Budget Fix Form -->
<form method="post" class="glass-card rounded-2xl p-6 mb-6 space-y-4">
  <?= csrf_field() ?>
  <input type="hidden" name="admin_action" value="save_universe_full">
  <input type="hidden" name="universe_id" value="<?= $editUnivId ?>">
  <div class="flex items-center justify-between">
    <h2 class="font-display font-bold text-lg">✏️ সম্পূর্ণ ইউনিভার্স ও বাজেট এডিটর — #<?= $editUnivId ?></h2>
    <?php if ((int)($eu['is_demo'] ?? 0) === 1): ?>
      <span class="glass-badge badge-amber">Demo Template</span>
    <?php endif; ?>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
    <div class="lg:col-span-2">
      <label class="form-label">শিরোনাম (বাংলা)</label>
      <input type="text" name="title_bn" required class="form-input" value="<?= e($eu['title_bn']) ?>">
    </div>
    <div>
      <label class="form-label">Title (English)</label>
      <input type="text" name="title_en" required class="form-input" value="<?= e($eu['title_en']) ?>">
    </div>
    <div>
      <label class="form-label">আইকন (Emoji)</label>
      <input type="text" name="icon" class="form-input text-center text-lg" value="<?= e($eu['icon']) ?>">
    </div>
  </div>

  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
    <div>
      <label class="form-label">ক্যাটাগরি</label>
      <select name="category" class="form-input text-xs">
        <?php foreach (get_categories_list() as $ck => $cm): ?>
          <option value="<?= e($ck) ?>" <?= $eu['category'] === $ck ? 'selected' : '' ?>><?= e($cm['en']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label">ধরন</label>
      <select name="universe_type" class="form-input text-xs">
        <?php foreach (get_universe_types_list() as $tk => $tm): ?>
          <option value="<?= e($tk) ?>" <?= ($eu['universe_type'] ?? 'active_career') === $tk ? 'selected' : '' ?>><?= e($tm['icon'] . ' ' . $tm['en']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label">স্ট্যাটাস / জীবনচক্র</label>
      <select name="status" class="form-input text-xs">
        <?php foreach (get_all_universe_statuses() as $sk): ?>
          <option value="<?= $sk ?>" <?= $eu['status'] === $sk ? 'selected' : '' ?>><?= e(status_badge_meta($sk)['bn'] . ' (' . status_badge_meta($sk)['en'] . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label">ভিজিবিলিটি</label>
      <select name="visibility" class="form-input text-xs">
        <option value="public" <?= ($eu['visibility'] ?? 'public') === 'public' ? 'selected' : '' ?>>🌐 Public</option>
        <option value="private" <?= ($eu['visibility'] ?? 'public') === 'private' ? 'selected' : '' ?>>🔒 Private</option>
      </select>
    </div>
  </div>

  <?php $adminClusters = fetch_clusters($pdo); if (!empty($adminClusters)): ?>
    <div class="max-w-sm">
      <label class="form-label">ক্লাস্টার (কোন গ্রুপে থাকবে)</label>
      <select name="cluster_id" class="form-input text-xs">
        <option value="0">— কোনো ক্লাস্টার নয় —</option>
        <?php foreach ($adminClusters as $acl): ?>
          <option value="<?= (int)$acl['id'] ?>" <?= (int)($eu['cluster_id'] ?? 0) === (int)$acl['id'] ? 'selected' : '' ?>>
            <?= e($acl['icon'] . ' ' . cluster_title($acl, $lang)) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  <?php endif; ?>

  <!-- Budget & Demand Row -->
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
    <div>
      <label class="form-label text-[11px]">লক্ষ্য বাজেট (৳)</label>
      <input type="number" name="target_budget" min="0" step="100" class="form-input text-sm" value="<?= e($eu['target_budget']) ?>">
    </div>
    <div>
      <label class="form-label text-[11px]">জমানো সঞ্চয় (৳)</label>
      <input type="number" name="allocated_savings" min="0" step="100" class="form-input text-sm" value="<?= e($eu['allocated_savings']) ?>">
    </div>
    <div>
      <label class="form-label text-[11px]">মাসিক আয় (৳)</label>
      <input type="number" name="livelihood_monthly_income" min="0" step="100" class="form-input text-sm" value="<?= e($eu['livelihood_monthly_income']) ?>">
    </div>
    <div>
      <label class="form-label text-[11px]">মাসিক খরচ (৳)</label>
      <input type="number" name="monthly_running_cost" min="0" step="100" class="form-input text-sm" value="<?= e($eu['monthly_running_cost']) ?>">
    </div>
    <div>
      <label class="form-label text-[11px]">চাহিদা (Demand)</label>
      <select name="demand_level" class="form-input text-xs">
        <option value="high" <?= ($eu['demand_level'] ?? 'medium') === 'high' ? 'selected' : '' ?>>🔥 High</option>
        <option value="medium" <?= ($eu['demand_level'] ?? 'medium') === 'medium' ? 'selected' : '' ?>>⚖️ Medium</option>
        <option value="low" <?= ($eu['demand_level'] ?? 'medium') === 'low' ? 'selected' : '' ?>>🌱 Low</option>
      </select>
    </div>
    <div>
      <label class="form-label text-[11px]">মাসিক চাহিদা (৳)</label>
      <input type="number" name="monthly_demand_amount" min="0" step="100" class="form-input text-sm" value="<?= e($eu['monthly_demand_amount'] ?? '0') ?>">
    </div>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div>
      <label class="form-label">বিবরণ</label>
      <textarea name="description" rows="3" class="form-input text-sm"><?= e($eu['description']) ?></textarea>
    </div>
    <div>
      <label class="form-label">লাইফস্টাইল ও রুটিন নোটস</label>
      <textarea name="lifestyle_notes" rows="3" class="form-input text-sm"><?= e($eu['lifestyle_notes'] ?? '') ?></textarea>
    </div>
  </div>

  <div class="flex flex-wrap items-center justify-between gap-3">
    <label class="text-xs flex items-center gap-2 cursor-pointer">
      <input type="checkbox" name="is_demo" value="1" <?= (int)($eu['is_demo'] ?? 0) === 1 ? 'checked' : '' ?>>
      <span>Demo/Dummy হিসেবে চিহ্নিত করুন (Bulk Cleanup-এর জন্য)</span>
    </label>
    <button type="submit" class="btn-primary px-6 py-2.5 text-sm">💾 সব পরিবর্তন ও বাজেট সেভ করুন</button>
  </div>
</form>

<!-- Inline Child Records Quick Cleaner -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
  <div class="glass-card rounded-2xl p-4">
    <h3 class="font-bold text-sm mb-3">🗺️ রোডম্যাপ ধাপ (<?= count($rmRows) ?>)</h3>
    <div class="space-y-2 max-h-64 overflow-y-auto text-xs">
      <?php foreach ($rmRows as $r): ?>
        <div class="glass-subtle rounded-lg p-2.5 flex items-center justify-between gap-2">
          <span class="truncate"><?= e($r['title']) ?></span>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="admin_action" value="delete_child_row">
            <input type="hidden" name="universe_id" value="<?= $editUnivId ?>">
            <input type="hidden" name="table" value="roadmap_steps">
            <input type="hidden" name="row_id" value="<?= (int)$r['id'] ?>">
            <button type="submit" class="text-rose-400 hover:text-rose-300">✕</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="glass-card rounded-2xl p-4">
    <h3 class="font-bold text-sm mb-3">🎒 ইকুইপমেন্ট ও বাজেট (<?= count($eqRows) ?>)</h3>
    <div class="space-y-2 max-h-64 overflow-y-auto text-xs">
      <?php foreach ($eqRows as $eq): ?>
        <div class="glass-subtle rounded-lg p-2.5 flex items-center justify-between gap-2">
          <span class="truncate"><?= e($eq['item_name']) ?> — <b><?= e(format_bdt($eq['estimated_cost'])) ?></b></span>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="admin_action" value="delete_child_row">
            <input type="hidden" name="universe_id" value="<?= $editUnivId ?>">
            <input type="hidden" name="table" value="equipment_items">
            <input type="hidden" name="row_id" value="<?= (int)$eq['id'] ?>">
            <button type="submit" class="text-rose-400 hover:text-rose-300">✕</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="glass-card rounded-2xl p-4">
    <h3 class="font-bold text-sm mb-3">🛡️ প্রতিবন্ধকতা (<?= count($obRows) ?>)</h3>
    <div class="space-y-2 max-h-64 overflow-y-auto text-xs">
      <?php foreach ($obRows as $ob): ?>
        <div class="glass-subtle rounded-lg p-2.5 flex items-center justify-between gap-2">
          <span class="truncate"><?= e($ob['obstacle_title']) ?></span>
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="admin_action" value="delete_child_row">
            <input type="hidden" name="universe_id" value="<?= $editUnivId ?>">
            <input type="hidden" name="table" value="obstacles">
            <input type="hidden" name="row_id" value="<?= (int)$ob['id'] ?>">
            <button type="submit" class="text-rose-400 hover:text-rose-300">✕</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
