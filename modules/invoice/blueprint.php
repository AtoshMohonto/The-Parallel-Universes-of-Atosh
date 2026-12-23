<?php
/**
 * Printable A4 Master Blueprint / Invoice Generator (PDF via window.print())
 */
$pdo = get_db();
$lang = current_lang();

$visWhere = visibility_sql_clause($pdo, '', true);
$universeId = (int)($_GET['universe_id'] ?? $_GET['id'] ?? 0);
if ($universeId <= 0) {
    $first = $pdo->query("SELECT id FROM universes{$visWhere} ORDER BY id ASC LIMIT 1")->fetchColumn();
    $universeId = (int)$first;
}

$stmt = $pdo->prepare('SELECT * FROM universes WHERE id = ? LIMIT 1');
$stmt->execute([$universeId]);
$u = $stmt->fetch();
if (!$u) {
    set_flash('error', 'ইউনিভার্স পাওয়া যায়নি।');
    redirect(route_url('dashboard'));
}
if (!can_view_universe($u)) {
    set_flash('warning', 'এই ব্লুপ্রিন্টটি প্রাইভেট। দেখতে অ্যাডমিন হিসেবে লগইন করুন।');
    redirect(route_url('login'));
}

$allUniverses = $pdo->query("SELECT id, icon, title_bn, title_en FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$rmStmt = $pdo->prepare('SELECT * FROM roadmap_steps WHERE universe_id = ? ORDER BY step_order ASC, id ASC');
$rmStmt->execute([$universeId]);
$roadmapSteps = $rmStmt->fetchAll();

$eqStmt = $pdo->prepare('SELECT * FROM equipment_items WHERE universe_id = ? ORDER BY FIELD(priority, "high", "medium", "low"), id ASC');
$eqStmt->execute([$universeId]);
$equipmentItems = $eqStmt->fetchAll();

$obStmt = $pdo->prepare('SELECT * FROM obstacles WHERE universe_id = ? ORDER BY FIELD(status, "open", "mitigated", "resolved"), FIELD(severity, "high", "medium", "low"), id ASC');
$obStmt->execute([$universeId]);
$obstacles = $obStmt->fetchAll();

$ftStmt = $pdo->prepare('SELECT * FROM app_features WHERE universe_id = ? ORDER BY FIELD(priority, "mvp", "core", "future"), id ASC');
$ftStmt->execute([$universeId]);
$features = $ftStmt->fetchAll();

$fin = get_universe_financials($pdo, $universeId, $u);
$refId = generate_blueprint_ref($universeId);
$rmDone = count(array_filter($roadmapSteps, fn($r) => $r['status'] === 'done'));
$openObstacles = array_values(array_filter($obstacles, fn($o) => $o['status'] !== 'resolved'));
$monthlySurplus = (float)$u['livelihood_monthly_income'] - (float)$u['monthly_running_cost'];

$pageTitle = 'Master Blueprint — ' . $u['title_en'];
$activeRoute = 'invoice';
require APP_ROOT . '/includes/header.php';
?>

<!-- Screen-only Controls -->
<div class="no-print flex flex-wrap items-center justify-between gap-3 mb-5">
  <div class="flex flex-wrap items-center gap-2">
    <a href="<?= e(route_url('universe_view', ['id' => $universeId])) ?>" class="btn-glass px-3.5 py-2 text-xs">
      ← <span data-bn="ওয়ার্কস্পেসে ফিরুন" data-en="Back to Workspace">Back to Workspace</span>
    </a>
    <form method="get" action="<?= e(base_url('index.php')) ?>" class="flex items-center gap-2">
      <input type="hidden" name="route" value="invoice">
      <select name="universe_id" onchange="this.form.submit()" class="form-input text-xs py-2">
        <?php foreach ($allUniverses as $item): ?>
          <option value="<?= (int)$item['id'] ?>" <?= (int)$item['id'] === $universeId ? 'selected' : '' ?>>
            <?= e($item['icon'] . ' ' . $item['title_en'] . ' — ' . $item['title_bn']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>

  <button type="button" onclick="window.print()" class="btn-primary px-5 py-2.5 text-sm">
    <span>🖨️</span>
    <span data-bn="প্রিন্ট / PDF হিসেবে সেভ করুন" data-en="Print / Save as PDF">Print / Save as PDF</span>
  </button>
</div>

<!-- Printable A4 Master Blueprint Sheet -->
<article class="blueprint-sheet max-w-[210mm] mx-auto">

  <!-- Header -->
  <header class="flex items-start justify-between gap-6 pb-5 border-b-2 border-slate-900">
    <div>
      <div class="text-[11px] font-bold uppercase tracking-[0.14em] text-indigo-700">
        The Parallel Universes of Atosh · দ্য প্যারালাল ইউনিভার্স অফ অতশ
      </div>
      <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1 flex items-center gap-2.5">
        <span><?= e($u['icon']) ?></span>
        <span><?= e($u['title_en']) ?></span>
      </h1>
      <div class="text-base font-semibold text-slate-600 mt-0.5"><?= e($u['title_bn']) ?></div>
      <div class="mt-2 flex flex-wrap gap-2 text-[11px]">
        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-semibold border border-indigo-200">
          Category: <?= e($u['category']) ?>
        </span>
        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold border border-slate-200">
          Status: <?= e(ucfirst($u['status'])) ?>
        </span>
        <span class="px-2.5 py-0.5 rounded-full <?= (int)$u['is_idea_spark'] === 1 ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-cyan-50 text-cyan-800 border-cyan-200' ?> font-semibold border">
          <?= (int)$u['is_idea_spark'] === 1 ? '✨ Idea Spark Blueprint' : '🪐 Core Universe Master Blueprint' ?>
        </span>
      </div>
    </div>

    <div class="text-right shrink-0 text-xs text-slate-600">
      <div class="font-bold text-slate-900 text-sm">MASTER BLUEPRINT &amp; BUDGET</div>
      <div class="mt-1 font-mono text-[11px] bg-slate-100 px-2.5 py-1 rounded border border-slate-200 text-slate-800">
        Ref: <?= e($refId) ?>
      </div>
      <div class="mt-1.5">Issued: <strong><?= e(date('d M Y, h:i A')) ?></strong></div>
      <div>Overall Progress: <strong class="text-indigo-700"><?= (int)$u['progress_percent'] ?>%</strong></div>
    </div>
  </header>

  <!-- Executive Overview & Plan B -->
  <section class="grid grid-cols-1 sm:grid-cols-2 gap-4 my-5 print-avoid-break">
    <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200">
      <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Vision &amp; Core Activities</h2>
      <p class="text-xs text-slate-700 leading-relaxed"><?= nl2br(e($u['description'] ?: '—')) ?></p>
    </div>
    <div class="p-3.5 rounded-lg bg-indigo-50/70 border border-indigo-200">
      <h2 class="text-xs font-bold uppercase tracking-wider text-indigo-800 mb-1.5">Plan B / Alternative Path (বিকল্প পথ)</h2>
      <p class="text-xs text-slate-700 leading-relaxed"><?= nl2br(e($u['plan_b_alternative'] ?: '—')) ?></p>
    </div>
  </section>

  <!-- Key Financial & Livelihood Summary Strip -->
  <section class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5 print-avoid-break">
    <div class="p-3 rounded-lg border border-slate-200 bg-white">
      <div class="text-[10px] font-bold uppercase text-slate-500">Total Estimated Budget</div>
      <div class="text-lg font-bold text-slate-900 mt-0.5"><?= e(format_bdt($fin['total_budget'], true)) ?></div>
    </div>
    <div class="p-3 rounded-lg border border-emerald-200 bg-emerald-50">
      <div class="text-[10px] font-bold uppercase text-emerald-700">Allocated Savings (জমানো)</div>
      <div class="text-lg font-bold text-emerald-800 mt-0.5"><?= e(format_bdt($fin['allocated_savings'], true)) ?></div>
    </div>
    <div class="p-3 rounded-lg border border-cyan-200 bg-cyan-50">
      <div class="text-[10px] font-bold uppercase text-cyan-700">Remaining Needed (বাকি)</div>
      <div class="text-lg font-bold text-cyan-900 mt-0.5"><?= e(format_bdt($fin['remaining_needed'], true)) ?></div>
    </div>
    <div class="p-3 rounded-lg border border-slate-200 bg-slate-50">
      <div class="text-[10px] font-bold uppercase text-slate-500">Est. Monthly Net Surplus</div>
      <div class="text-lg font-bold <?= $monthlySurplus >= 0 ? 'text-slate-900' : 'text-rose-700' ?> mt-0.5"><?= e(format_bdt($monthlySurplus)) ?></div>
      <div class="text-[10px] text-slate-500">Inc <?= e(format_bdt($u['livelihood_monthly_income'])) ?> − Cost <?= e(format_bdt($u['monthly_running_cost'])) ?></div>
    </div>
  </section>

  <!-- 1. Equipment & Budget Invoice Table -->
  <section class="mb-5 print-avoid-break">
    <div class="flex items-center justify-between mb-2">
      <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide border-l-4 border-indigo-600 pl-2.5">
        1. Itemized Equipment / Bucket List Invoice
      </h2>
      <span class="text-xs text-slate-600"><?= (int)$fin['purchased_count'] ?> of <?= (int)$fin['item_count'] ?> Purchased</span>
    </div>

    <table class="w-full border-collapse text-xs border border-slate-300">
      <thead>
        <tr class="bg-slate-100 text-slate-700">
          <th class="border border-slate-300 px-2.5 py-2 text-left w-8">#</th>
          <th class="border border-slate-300 px-2.5 py-2 text-left">Item Description</th>
          <th class="border border-slate-300 px-2.5 py-2 text-center w-20">Priority</th>
          <th class="border border-slate-300 px-2.5 py-2 text-center w-24">Status</th>
          <th class="border border-slate-300 px-2.5 py-2 text-right w-28">Est. Cost (৳)</th>
          <th class="border border-slate-300 px-2.5 py-2 text-right w-28">Actual Cost (৳)</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($equipmentItems)): ?>
          <tr>
            <td colspan="6" class="border border-slate-300 px-3 py-4 text-center text-slate-500">
              No itemized equipment listed — using Target Budget of <?= e(format_bdt($u['target_budget'], true)) ?>.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($equipmentItems as $idx => $item): ?>
            <tr class="<?= $idx % 2 === 1 ? 'bg-slate-50/70' : 'bg-white' ?>">
              <td class="border border-slate-300 px-2.5 py-1.5 text-slate-500"><?= $idx + 1 ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5">
                <div class="font-semibold text-slate-900"><?= e($item['item_name']) ?></div>
                <?php if (!empty($item['notes'])): ?>
                  <div class="text-[10px] text-slate-500"><?= e($item['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-center uppercase text-[10px] font-bold"><?= e($item['priority']) ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-center font-semibold <?= $item['status'] === 'purchased' ? 'text-emerald-700' : 'text-amber-700' ?>">
                <?= $item['status'] === 'purchased' ? '✓ Purchased' : 'Pending' ?>
              </td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-right"><?= e(format_bdt($item['estimated_cost'], true)) ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-right"><?= (float)$item['actual_cost'] > 0 ? e(format_bdt($item['actual_cost'], true)) : '—' ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr class="bg-slate-100 font-bold">
          <td colspan="4" class="border border-slate-300 px-2.5 py-2 text-right">SUBTOTAL BUDGET</td>
          <td class="border border-slate-300 px-2.5 py-2 text-right"><?= e(format_bdt($fin['total_budget'], true)) ?></td>
          <td class="border border-slate-300 px-2.5 py-2 text-right"><?= e(format_bdt($fin['actual_spent'], true)) ?></td>
        </tr>
        <tr class="bg-emerald-50 font-bold text-emerald-900">
          <td colspan="4" class="border border-slate-300 px-2.5 py-1.5 text-right">LESS: ALLOCATED SAVINGS (জমানো টাকা)</td>
          <td colspan="2" class="border border-slate-300 px-2.5 py-1.5 text-right">− <?= e(format_bdt($fin['allocated_savings'], true)) ?></td>
        </tr>
        <tr class="bg-slate-900 text-white font-bold">
          <td colspan="4" class="border border-slate-900 px-2.5 py-2 text-right">NET FUNDING REQUIRED (বাকি প্রয়োজন)</td>
          <td colspan="2" class="border border-slate-900 px-2.5 py-2 text-right text-sm"><?= e(format_bdt($fin['remaining_needed'], true)) ?></td>
        </tr>
      </tfoot>
    </table>
  </section>

  <!-- 2. Action Roadmap Completion -->
  <section class="mb-5 print-avoid-break">
    <div class="flex items-center justify-between mb-2">
      <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide border-l-4 border-cyan-600 pl-2.5">
        2. Step-by-Step Action Roadmap
      </h2>
      <span class="text-xs text-slate-600"><?= $rmDone ?> of <?= count($roadmapSteps) ?> Completed</span>
    </div>

    <?php if (empty($roadmapSteps)): ?>
      <p class="text-xs text-slate-500 border border-slate-200 rounded p-3">No roadmap steps added yet.</p>
    <?php else: ?>
      <table class="w-full border-collapse text-xs border border-slate-300">
        <thead>
          <tr class="bg-slate-100 text-slate-700">
            <th class="border border-slate-300 px-2.5 py-1.5 text-left w-10">Step</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-left">Action &amp; Execution Notes</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-center w-24">Target Date</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-center w-24">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($roadmapSteps as $s): ?>
            <tr>
              <td class="border border-slate-300 px-2.5 py-1.5 font-bold text-slate-700">#<?= (int)$s['step_order'] ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5">
                <div class="font-semibold text-slate-900"><?= e($s['title']) ?></div>
                <?php if (!empty($s['notes'])): ?>
                  <div class="text-[10px] text-slate-600 mt-0.5"><?= e($s['notes']) ?></div>
                <?php endif; ?>
              </td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-center text-slate-600"><?= e(format_date_nice($s['target_date'])) ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-center font-semibold <?= $s['status'] === 'done' ? 'text-emerald-700' : ($s['status'] === 'in_progress' ? 'text-indigo-700' : 'text-slate-600') ?>">
                <?= e(str_replace('_', ' ', ucfirst($s['status']))) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>

  <!-- 3. Open Obstacles & Solution Plans -->
  <section class="mb-5 print-avoid-break">
    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide border-l-4 border-rose-600 pl-2.5 mb-2">
      3. Open Obstacles &amp; Mitigation Summary (<?= count($openObstacles) ?> Active)
    </h2>
    <?php if (empty($openObstacles)): ?>
      <p class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded p-2.5">All tracked obstacles are resolved — clear runway ahead.</p>
    <?php else: ?>
      <table class="w-full border-collapse text-xs border border-slate-300">
        <thead>
          <tr class="bg-slate-100 text-slate-700">
            <th class="border border-slate-300 px-2.5 py-1.5 text-left">Obstacle</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-center w-20">Severity</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-left">Mitigation / Solution Plan</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-center w-24">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($openObstacles as $ob): ?>
            <tr>
              <td class="border border-slate-300 px-2.5 py-1.5 font-semibold text-slate-900"><?= e($ob['obstacle_title']) ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-center uppercase text-[10px] font-bold <?= $ob['severity'] === 'high' ? 'text-rose-700' : 'text-amber-700' ?>"><?= e($ob['severity']) ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-slate-700"><?= e($ob['solution_plan'] ?: '—') ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-center font-semibold"><?= e(ucfirst($ob['status'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>

  <!-- 4. App Features Checklist (Shown if present) -->
  <?php if (!empty($features)): ?>
    <section class="mb-5 print-avoid-break">
      <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide border-l-4 border-purple-600 pl-2.5 mb-2">
        4. App Feature Specification Checklist
      </h2>
      <table class="w-full border-collapse text-xs border border-slate-300">
        <thead>
          <tr class="bg-slate-100 text-slate-700">
            <th class="border border-slate-300 px-2.5 py-1.5 text-left">Feature</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-center w-20">Tier</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-center w-24">Status</th>
            <th class="border border-slate-300 px-2.5 py-1.5 text-left">Notes</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($features as $f): ?>
            <tr>
              <td class="border border-slate-300 px-2.5 py-1.5 font-semibold"><?= e($f['feature_name']) ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-center uppercase font-bold text-[10px]"><?= e($f['priority']) ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-center font-semibold"><?= e(ucfirst($f['status'])) ?></td>
              <td class="border border-slate-300 px-2.5 py-1.5 text-slate-600"><?= e($f['notes'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  <?php endif; ?>

  <!-- Footer Signature Line -->
  <footer class="mt-8 pt-4 border-t border-slate-300 flex items-end justify-between text-[11px] text-slate-500 print-avoid-break">
    <div>
      <div class="font-bold text-slate-800">The Parallel Universes of Atosh</div>
      <div>Document Reference: <?= e($refId) ?> · Generated via web control room.</div>
    </div>
    <div class="text-center w-48">
      <div class="border-b border-slate-400 h-7 mb-1"></div>
      <div>Dreamer / Owner Signature</div>
    </div>
  </footer>
</article>

<?php require APP_ROOT . '/includes/footer.php'; ?>
