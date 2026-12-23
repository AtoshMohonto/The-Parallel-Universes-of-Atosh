<?php
/**
 * Create a New Core Parallel Universe or Idea Spark
 */
$pdo = get_db();
require_admin(false);
$lang = current_lang();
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
    $universeType = in_array($_POST['universe_type'] ?? '', $validTypes, true) ? $_POST['universe_type'] : 'active_career';
    $visibility = in_array($_POST['visibility'] ?? '', ['public', 'private'], true) ? $_POST['visibility'] : 'public';
    $isSpark = ($universeType === 'idea_spark' || (isset($_POST['is_idea_spark']) && (int)$_POST['is_idea_spark'] === 1)) ? 1 : 0;
    if ($isSpark === 1 && $universeType !== 'idea_spark') {
        $universeType = 'idea_spark';
    }
    $allocatedSavings = max(0, (float)($_POST['allocated_savings'] ?? 0));
    $targetBudget = max(0, (float)($_POST['target_budget'] ?? 0));
    $allowedStatuses = ['exploring', 'active', 'paused', 'completed'];
    $status = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : 'exploring';

    if ($titleBn === '' && $titleEn === '') {
        $error = 'কমপক্ষে বাংলা অথবা ইংরেজি শিরোনাম দিন। / Please provide at least one title.';
    } else {
        if ($titleBn === '') $titleBn = $titleEn;
        if ($titleEn === '') $titleEn = $titleBn;

        if (has_universe_column($pdo, 'universe_type')) {
            $stmt = $pdo->prepare(
                'INSERT INTO universes
                (title_bn, title_en, icon, category, universe_type, visibility, start_date, end_date,
                 description, plan_b_alternative, livelihood_monthly_income, monthly_running_cost,
                 risks_and_challenges, lifestyle_notes, is_idea_spark, allocated_savings, target_budget, progress_percent, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
            );
            $stmt->execute([
                $titleBn, $titleEn, $icon, $category, $universeType, $visibility, $startDate, $endDate,
                $description, $planB, $income, $runningCost,
                $risks, $lifestyleNotes, $isSpark, $allocatedSavings, $targetBudget, $status
            ]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO universes
                (title_bn, title_en, icon, category, description, plan_b_alternative,
                 livelihood_monthly_income, monthly_running_cost, risks_and_challenges,
                 is_idea_spark, allocated_savings, target_budget, progress_percent, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)'
            );
            $stmt->execute([
                $titleBn, $titleEn, $icon, $category, $description, $planB,
                $income, $runningCost, $risks,
                $isSpark, $allocatedSavings, $targetBudget, $status === 'completed' ? 'paused' : $status
            ]);
        }
        $newId = (int)$pdo->lastInsertId();
        set_flash('success', 'নতুন ইউনিভার্স তৈরি হয়েছে! / New universe created!');
        redirect(route_url('universe_view', ['id' => $newId]));
    }
}

$pageTitle = 'Create Universe';
$activeRoute = 'dashboard';
require APP_ROOT . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto">
  <div class="flex items-center justify-between mb-5">
    <h1 class="text-2xl font-display font-bold flex items-center gap-2">
      <span>🪐</span>
      <span data-bn="নতুন প্যারালাল ইউনিভার্স তৈরি করুন" data-en="Create New Parallel Universe">
        Create New Parallel Universe
      </span>
    </h1>
    <a href="<?= e(route_url('dashboard')) ?>" class="btn-glass px-3.5 py-2 text-xs">← Back</a>
  </div>

  <?php if ($error !== ''): ?>
    <div class="mb-4 rounded-xl border border-rose-400/40 bg-rose-500/15 text-rose-300 px-4 py-3 text-sm"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="post" class="glass-card rounded-2xl p-6 space-y-5">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="form-label" data-bn="শিরোনাম (বাংলা) *" data-en="Title (Bengali) *">Title (Bengali) *</label>
        <input type="text" name="title_bn" required class="form-input" value="<?= e($_POST['title_bn'] ?? '') ?>" placeholder="যেমন: পডকাস্ট ও অডিও স্টুডিও">
      </div>
      <div>
        <label class="form-label" data-bn="শিরোনাম (English) *" data-en="Title (English) *">Title (English) *</label>
        <input type="text" name="title_en" required class="form-input" value="<?= e($_POST['title_en'] ?? '') ?>" placeholder="e.g. Podcast & Audio Studio">
      </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <div>
        <label class="form-label" data-bn="আইকন (Emoji)" data-en="Icon (Emoji)">Icon</label>
        <input type="text" name="icon" maxlength="10" class="form-input text-center text-xl" value="<?= e($_POST['icon'] ?? '🪐') ?>">
      </div>
      <div>
        <label class="form-label" data-bn="ক্যাটাগরি" data-en="Category">Category</label>
        <select name="category" class="form-input">
          <?php foreach (get_categories_list() as $ck => $cm): ?>
            <option value="<?= e($ck) ?>"><?= e($cm['en']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label" data-bn="স্ট্যাটাস" data-en="Status">Status</label>
        <select name="status" class="form-input">
          <option value="exploring">Exploring</option>
          <option value="active">Active</option>
          <option value="paused">Paused</option>
          <option value="completed">Completed</option>
        </select>
      </div>
      <div>
        <label class="form-label" data-bn="ভিজিবিলিটি" data-en="Visibility">Visibility</label>
        <select name="visibility" class="form-input">
          <option value="public">🌐 Public</option>
          <option value="private">🔒 Private (Admin Only)</option>
        </select>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div>
        <label class="form-label" data-bn="ইউনিভার্স ধরন" data-en="Universe Type">Universe Type</label>
        <select name="universe_type" class="form-input">
          <?php foreach (get_universe_types_list() as $tk => $tm): ?>
            <option value="<?= e($tk) ?>"><?= e($tm['icon'] . ' ' . ($lang === 'en' ? $tm['en'] : $tm['bn'])) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label" data-bn="শুরুর তারিখ (ঐচ্ছিক)" data-en="Start Date (Optional)">Start Date</label>
        <input type="date" name="start_date" class="form-input" value="<?= e($_POST['start_date'] ?? '') ?>">
      </div>
      <div>
        <label class="form-label" data-bn="শেষের তারিখ (ঐচ্ছিক)" data-en="End Date (Optional)">End Date</label>
        <input type="date" name="end_date" class="form-input" value="<?= e($_POST['end_date'] ?? '') ?>">
      </div>
    </div>

    <div>
      <label class="form-label" data-bn="সম্ভাব্য ভূমিকা, কার্যক্রম ও বিস্তারিত বিবরণ" data-en="Potential Roles, Activities &amp; Description">Description</label>
      <textarea name="description" rows="3" class="form-input" placeholder="এই সমান্তরাল পৃথিবীতে আপনি কী কী করবেন বা করেছিলেন?"><?= e($_POST['description'] ?? '') ?></textarea>
    </div>

    <div>
      <label class="form-label" data-bn="সে সময়কার লাইফস্টাইল / রুটিন নোটস" data-en="Lifestyle &amp; Routine Notes">Lifestyle &amp; Routine Notes</label>
      <textarea name="lifestyle_notes" rows="2" class="form-input" placeholder="যেমন: সকাল থেকে রাত কেমন ছিল, কেমন অনুভূতি বা অভ্যাস তৈরি হয়েছিল..."><?= e($_POST['lifestyle_notes'] ?? '') ?></textarea>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="form-label" data-bn="বিকল্প পথ / Plan B" data-en="Plan B / Alternative Path">Plan B / Alternative Path</label>
        <textarea name="plan_b_alternative" rows="3" class="form-input" placeholder="প্রথম পরিকল্পনা কাজ না করলে বিকল্প পথ কী?"><?= e($_POST['plan_b_alternative'] ?? '') ?></textarea>
      </div>
      <div>
        <label class="form-label" data-bn="সম্ভাব্য ঝুঁকি ও চ্যালেঞ্জ" data-en="Risks &amp; Challenges">Risks &amp; Challenges</label>
        <textarea name="risks_and_challenges" rows="3" class="form-input" placeholder="বড় ঝুঁকি ও সীমাবদ্ধতাগুলো লিখুন..."><?= e($_POST['risks_and_challenges'] ?? '') ?></textarea>
      </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <div>
        <label class="form-label" data-bn="লক্ষ্য বাজেট (৳)" data-en="Target Budget (৳)">Target Budget (৳)</label>
        <input type="number" name="target_budget" min="0" step="100" class="form-input" value="<?= e($_POST['target_budget'] ?? '0') ?>">
      </div>
      <div>
        <label class="form-label" data-bn="জমানো টাকা (৳)" data-en="Allocated Savings (৳)">Allocated Savings (৳)</label>
        <input type="number" name="allocated_savings" min="0" step="100" class="form-input" value="<?= e($_POST['allocated_savings'] ?? '0') ?>">
      </div>
      <div>
        <label class="form-label" data-bn="সম্ভাব্য মাসিক আয় (৳)" data-en="Est. Monthly Income (৳)">Est. Income (৳)</label>
        <input type="number" name="livelihood_monthly_income" min="0" step="100" class="form-input" value="<?= e($_POST['livelihood_monthly_income'] ?? '0') ?>">
      </div>
      <div>
        <label class="form-label" data-bn="মাসিক খরচ (৳)" data-en="Monthly Cost (৳)">Monthly Cost (৳)</label>
        <input type="number" name="monthly_running_cost" min="0" step="100" class="form-input" value="<?= e($_POST['monthly_running_cost'] ?? '0') ?>">
      </div>
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
      <a href="<?= e(route_url('dashboard')) ?>" class="btn-glass px-4 py-2 text-sm">Cancel</a>
      <button type="submit" class="btn-primary px-6 py-2 text-sm" data-bn="ইউনিভার্স সংরক্ষণ করুন 🚀" data-en="Save Universe 🚀">Save Universe 🚀</button>
    </div>
  </form>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
