<?php
/**
 * Fund & Savings Allocation Tracker (বাজেট ও জমানো টাকার হিসাব)
 */
$pdo = get_db();
$lang = current_lang();
$isAdmin = is_admin();

$universes = fetch_all_universes_with_stats($pdo);

$grandBudget = 0.0;
$grandActual = 0.0;
$grandSavings = 0.0;
$grandRemaining = 0.0;
foreach ($universes as $u) {
    $grandBudget += (float)$u['total_budget'];
    $grandActual += (float)$u['equipment_actual_total'];
    $grandSavings += (float)$u['allocated_savings'];
    $grandRemaining += (float)$u['remaining_needed'];
}
$overallPct = $grandBudget > 0 ? min(100, (int)round(($grandSavings / $grandBudget) * 100)) : 0;

$pageTitle = 'Fund & Savings Tracker';
$activeRoute = 'savings';
require APP_ROOT . '/includes/header.php';
?>

<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2">
    <span>💰</span>
    <span data-bn="বাজেট ও জমানো টাকার হিসাব" data-en="Fund &amp; Savings Allocation Tracker">
      Fund &amp; Savings Allocation Tracker
    </span>
  </h1>
  <p class="text-sm muted-text mt-1"
     data-bn="প্রতিটি ইউনিভার্সের জন্য জমানো টাকা বনাম বাকি প্রয়োজনীয় তহবিলের রিয়েল-টাইম হিসাব।"
     data-en="Real-time comparison of Estimated Budget, Actual Spent, Allocated Savings &amp; Remaining Funding Needed.">
    Real-time funding overview across all parallel universes.
  </p>
</div>

<!-- Grand Financial Overview -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="glass-card rounded-2xl p-5">
    <div class="text-xs muted-text" data-bn="মোট আনুমানিক বাজেট" data-en="Total Estimated Budget">Total Estimated Budget</div>
    <div class="text-2xl font-display font-bold mt-1.5"><?= e(format_bdt($grandBudget)) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-5">
    <div class="text-xs muted-text" data-bn="প্রকৃত খরচ হয়েছে" data-en="Total Actual Spent">Total Actual Spent</div>
    <div class="text-2xl font-display font-bold text-amber-400 mt-1.5"><?= e(format_bdt($grandActual)) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-5">
    <div class="text-xs muted-text" data-bn="মোট জমানো টাকা" data-en="Total Allocated Savings">Total Allocated Savings</div>
    <div class="text-2xl font-display font-bold text-emerald-400 mt-1.5"><?= e(format_bdt($grandSavings)) ?></div>
    <div class="progress-track mt-2.5 h-2">
      <div class="progress-fill progress-fill-savings" style="width: <?= $overallPct ?>%;"></div>
    </div>
  </div>
  <div class="glass-card rounded-2xl p-5">
    <div class="text-xs muted-text" data-bn="মোট আরও প্রয়োজন" data-en="Remaining Funding Needed">Remaining Funding Needed</div>
    <div class="text-2xl font-display font-bold text-cyan-400 mt-1.5"><?= e(format_bdt($grandRemaining)) ?></div>
    <div class="text-[11px] muted-text mt-1"><?= $overallPct ?>% funded overall</div>
  </div>
</div>

<!-- Per-Universe Allocation Table -->
<div class="glass-card rounded-2xl p-2 sm:p-4">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th data-bn="ইউনিভার্স" data-en="Universe">Universe</th>
          <th data-bn="বাজেট" data-en="Est. Budget">Est. Budget</th>
          <th data-bn="খরচ" data-en="Actual Spent">Actual Spent</th>
          <th data-bn="জমানো টাকা" data-en="Allocated Savings">Allocated Savings</th>
          <th data-bn="বাকি প্রয়োজন" data-en="Remaining Needed">Remaining Needed</th>
          <th data-bn="অগ্রগতি" data-en="Funding %">Funding %</th>
          <?php if ($isAdmin): ?>
            <th data-bn="দ্রুত আপডেট" data-en="Quick Update">Quick Update</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($universes as $u): ?>
          <tr>
            <td>
              <a href="<?= e(route_url('universe_view', ['id' => $u['id']])) ?>"
                 class="font-semibold hover:text-cyan-400 flex items-center gap-2">
                <span class="text-xl"><?= e($u['icon']) ?></span>
                <span><?= e(universe_title($u, $lang)) ?></span>
              </a>
            </td>
            <td class="font-medium"><?= e(format_bdt($u['total_budget'])) ?></td>
            <td class="text-amber-400"><?= e(format_bdt($u['equipment_actual_total'])) ?></td>
            <td class="font-bold text-emerald-400"><?= e(format_bdt($u['allocated_savings'])) ?></td>
            <td class="font-bold text-cyan-400"><?= e(format_bdt($u['remaining_needed'])) ?></td>
            <td class="min-w-[130px]">
              <div class="flex items-center gap-2">
                <div class="progress-track h-2 flex-1">
                  <div class="progress-fill progress-fill-savings" style="width: <?= (int)$u['savings_percent'] ?>%;"></div>
                </div>
                <span class="text-xs font-bold w-9 text-right"><?= (int)$u['savings_percent'] ?>%</span>
              </div>
            </td>
            <?php if ($isAdmin): ?>
              <td>
                <form onsubmit="return saveQuickSavings(this);" data-reload="1" class="flex items-center gap-1.5">
                  <input type="hidden" name="universe_id" value="<?= (int)$u['id'] ?>">
                  <input type="number" name="allocated_savings" min="0" step="100"
                         value="<?= e($u['allocated_savings']) ?>"
                         class="form-input text-xs py-1 px-2 w-28">
                  <button type="submit" class="btn-primary px-2.5 py-1 text-xs">Save</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
