<?php
/**
 * Edit an Existing Parallel Universe or Idea Spark
 */
$pdo = get_db();
require_admin(false);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM universes WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) {
    set_flash('error', 'ইউনিভার্স খুঁজে পাওয়া যায়নি।');
    redirect(route_url('dashboard'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $titleBn = trim((string)($_POST['title_bn'] ?? ''));
    $titleEn = trim((string)($_POST['title_en'] ?? ''));
    $icon = trim((string)($_POST['icon'] ?? '🪐')) ?: '🪐';
    $category = trim((string)($_POST['category'] ?? 'General'));
    $description = trim((string)($_POST['description'] ?? ''));
    $planB = trim((string)($_POST['plan_b_alternative'] ?? ''));
    $income = max(0, (float)($_POST['livelihood_monthly_income'] ?? 0));
    $runningCost = max(0, (float)($_POST['monthly_running_cost'] ?? 0));
    $risks = trim((string)($_POST['risks_and_challenges'] ?? ''));
    $lifestyleNotes = trim((string)($_POST['lifestyle_notes'] ?? ''));
    $startDate = trim((string)($_POST['start_date'] ?? '')) ?: null;
    $endDate = trim((string)($_POST['end_date'] ?? '')) ?: null;
    $validTypes = array_keys(get_universe_types_list());
    $universeType = in_array($_POST['universe_type'] ?? '', $validTypes, true) ? $_POST['universe_type'] : ($u['universe_type'] ?? 'active_career');
    $visibility = in_array($_POST['visibility'] ?? '', ['public', 'private'], true) ? $_POST['visibility'] : ($u['visibility'] ?? 'public');
    $isSpark = ($universeType === 'idea_spark') ? 1 : 0;
    $allocatedSavings = max(0, (float)($_POST['allocated_savings'] ?? 0));
    $targetBudget = max(0, (float)($_POST['target_budget'] ?? 0));
    $allowedStatuses = ['exploring', 'active', 'paused', 'completed'];
    $status = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : 'exploring';

    if ($titleBn === '' && $titleEn === '') {
        $error = 'কমপক্ষে একটি শিরোনাম প্রদান করুন।';
    } else {
        if ($titleBn === '') $titleBn = $titleEn;
        if ($titleEn === '') $titleEn = $titleBn;
        if (has_universe_column($pdo, 'universe_type')) {
            $upd = $pdo->prepare(
                'UPDATE universes SET
                    title_bn = ?, title_en = ?, icon = ?, category = ?, universe_type = ?,
                    visibility = ?, start_date = ?, end_date = ?, description = ?,
                    plan_b_alternative = ?, livelihood_monthly_income = ?, monthly_running_cost = ?,
                    risks_and_challenges = ?, lifestyle_notes = ?, is_idea_spark = ?, allocated_savings = ?,
                    target_budget = ?, status = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $titleBn, $titleEn, $icon, $category, $universeType,
                $visibility, $startDate, $endDate, $description,
                $planB, $income, $runningCost,
                $risks, $lifestyleNotes, $isSpark, $allocatedSavings,
                $targetBudget, $status, $id
            ]);
        } else {
            $isSparkLegacy = isset($_POST['is_idea_spark']) && (int)$_POST['is_idea_spark'] === 1 ? 1 : $isSpark;
            $upd = $pdo->prepare(
                'UPDATE universes SET
                    title_bn = ?, title_en = ?, icon = ?, category = ?, description = ?,
                    plan_b_alternative = ?, livelihood_monthly_income = ?, monthly_running_cost = ?,
                    risks_and_challenges = ?, is_idea_spark = ?, allocated_savings = ?,
                    target_budget = ?, status = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $titleBn, $titleEn, $icon, $category, $description,
                $planB, $income, $runningCost,
                $risks, $isSparkLegacy, $allocatedSavings,
                $targetBudget, $status === 'completed' ? 'paused' : $status, $id
            ]);
        }
        recalculate_universe_progress($pdo, $id);
        set_flash('success', 'ইউনিভার্স সফলভাবে আপডেট হয়েছে! / Universe updated!');
        redirect(route_url('universe_view', ['id' => $id]));
    }
}

$pageTitle = 'Edit ' . universe_title($u);
$activeRoute = 'dashboard';
require APP_ROOT . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto">
  <div class="flex items-center justify-between mb-5">
    <h1 class="text-2xl font-display font-bold flex items-center gap-2">
      <span>✏️</span>
      <span data-bn="ইউনিভার্স সম্পাদনা" data-en="Edit Universe">Edit Universe</span>
    </h1>
    <a href="<?= e(route_url('universe_view', ['id' => $id])) ?>" class="btn-glass px-3.5 py-2 text-xs">← Back</a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="mb-4 rounded-xl border border-rose-400/40 bg-rose-500/15 text-rose-300 px-4 py-3 text-sm"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="glass-card rounded-2xl p-6 space-y-5">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="form-label" data-bn="শিরোনাম (বাংলা) *" data-en="Title (Bengali) *">Title (Bengali) *</label>
        <input type="text" name="title_bn" required class="form-input" value="<?= e($u['title_bn']) ?>">
      </div>
      <div>
        <label class="form-label" data-bn="শিরোনাম (English) *" data-en="Title (English) *">Title (English) *</label>
        <input type="text" name="title_en" required class="form-input" value="<?= e($u['title_en']) ?>">
      </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <div>
        <label class="form-label" data-bn="আইকন" data-en="Icon">Icon</label>
        <input type="text" name="icon" maxlength="10" class="form-input text-center text-xl" value="<?= e($u['icon']) ?>">
      </div>
      <div>
        <label class="form-label" data-bn="ক্যাটাগরি" data-en="Category">Category</label>
        <select name="category" class="form-input">
          <?php foreach (get_categories_list() as $ck => $cm): ?>
            <option value="<?= e($ck) ?>" <?= $u['category'] === $ck ? 'selected' : '' ?>><?= e($cm['en']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label" data-bn="স্ট্যাটাস" data-en="Status">Status</label>
        <select name="status" class="form-input">
          <option value="exploring" <?= $u['status'] === 'exploring' ? 'selected' : '' ?>>Exploring</option>
          <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="paused" <?= $u['status'] === 'paused' ? 'selected' : '' ?>>Paused</option>
          <option value="completed" <?= $u['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
        </select>
      </div>
      <div>
        <label class="form-label" data-bn="ভিজিবিলিটি" data-en="Visibility">Visibility</label>
        <?php $currVis = $u['visibility'] ?? 'public'; ?>
        <select name="visibility" class="form-input">
          <option value="public" <?= $currVis === 'public' ? 'selected' : '' ?>>🌐 Public</option>
          <option value="private" <?= $currVis === 'private' ? 'selected' : '' ?>>🔒 Private (Admin Only)</option>
        </select>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div>
        <label class="form-label" data-bn="ইউনিভার্স ধরন" data-en="Universe Type">Universe Type</label>
        <?php $currType = $u['universe_type'] ?? ((int)$u['is_idea_spark'] === 1 ? 'idea_spark' : 'active_career'); ?>
        <select name="universe_type" class="form-input">
          <?php foreach (get_universe_types_list() as $tk => $tm): ?>
            <option value="<?= e($tk) ?>" <?= $currType === $tk ? 'selected' : '' ?>><?= e($tm['icon'] . ' ' . $tm['en'] . ' (' . $tm['bn'] . ')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label" data-bn="শুরুর তারিখ" data-en="Start Date">Start Date</label>
        <input type="date" name="start_date" class="form-input" value="<?= e($u['start_date'] ?? '') ?>">
      </div>
      <div>
        <label class="form-label" data-bn="শেষের তারিখ" data-en="End Date">End Date</label>
        <input type="date" name="end_date" class="form-input" value="<?= e($u['end_date'] ?? '') ?>">
      </div>
    </div>

    <div>
      <label class="form-label" data-bn="বিবরণ" data-en="Description">Description</label>
      <textarea name="description" rows="3" class="form-input"><?= e($u['description']) ?></textarea>
    </div>

    <div>
      <label class="form-label" data-bn="সে সময়কার লাইফস্টাইল / রুটিন নোটস" data-en="Lifestyle &amp; Routine Notes">Lifestyle &amp; Routine Notes</label>
      <textarea name="lifestyle_notes" rows="2" class="form-input"><?= e($u['lifestyle_notes'] ?? '') ?></textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="form-label" data-bn="বিকল্প পথ / Plan B" data-en="Plan B / Alternative Path">Plan B / Alternative Path</label>
        <textarea name="plan_b_alternative" rows="3" class="form-input"><?= e($u['plan_b_alternative']) ?></textarea>
      </div>
      <div>
        <label class="form-label" data-bn="ঝুঁকি ও চ্যালেঞ্জ" data-en="Risks &amp; Challenges">Risks &amp; Challenges</label>
        <textarea name="risks_and_challenges" rows="3" class="form-input"><?= e($u['risks_and_challenges']) ?></textarea>
      </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <div>
        <label class="form-label" data-bn="লক্ষ্য বাজেট (৳)" data-en="Target Budget (৳)">Target Budget (৳)</label>
        <input type="number" name="target_budget" min="0" step="100" class="form-input" value="<?= e($u['target_budget']) ?>">
      </div>
      <div>
        <label class="form-label" data-bn="জমানো টাকা (৳)" data-en="Allocated Savings (৳)">Allocated Savings (৳)</label>
        <input type="number" name="allocated_savings" min="0" step="100" class="form-input" value="<?= e($u['allocated_savings']) ?>">
      </div>
      <div>
        <label class="form-label" data-bn="সম্ভাব্য মাসিক আয় (৳)" data-en="Est. Monthly Income (৳)">Est. Income (৳)</label>
        <input type="number" name="livelihood_monthly_income" min="0" step="100" class="form-input" value="<?= e($u['livelihood_monthly_income']) ?>">
      </div>
      <div>
        <label class="form-label" data-bn="মাসিক খরচ (৳)" data-en="Monthly Cost (৳)">Monthly Cost (৳)</label>
        <input type="number" name="monthly_running_cost" min="0" step="100" class="form-input" value="<?= e($u['monthly_running_cost']) ?>">
      </div>
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
      <a href="<?= e(route_url('universe_view', ['id' => $id])) ?>" class="btn-glass px-4 py-2 text-sm">Cancel</a>
      <button type="submit" class="btn-primary px-6 py-2 text-sm" data-bn="পরিবর্তন সেভ করুন" data-en="Save Changes">Save Changes</button>
    </div>
  </form>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
