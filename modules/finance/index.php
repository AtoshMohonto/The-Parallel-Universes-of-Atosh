<?php
/**
 * Personal Finance & Universe Demand Hub (Private Admin-Only)
 * Tracks Salary, Tuition, Sohoj Web, Universe Income/Expenses, and
 * per-universe Monthly Demand Level & Amount in one central place.
 */

require_admin(false);
$pdo = get_db();
require_once APP_ROOT . '/includes/security.php';

$lang = current_lang();
$ready = has_db_table($pdo, 'finance_transactions');
$hasDemandCols = has_universe_column($pdo, 'demand_level') && has_universe_column($pdo, 'monthly_demand_amount');

$monthFilter = trim((string)($_GET['month'] ?? date('Y-m')));
if ($monthFilter !== 'all' && !preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
    $monthFilter = date('Y-m');
}
$univFilter = (int)($_GET['universe_id'] ?? 0);

// -------------------------------------------------------------------------
// HANDLE POST ACTIONS
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    require_csrf();
    $action = (string)($_POST['fin_action'] ?? '');

    if ($action === 'add_tx') {
        $univId = (int)($_POST['universe_id'] ?? 0);
        $univVal = $univId > 0 ? $univId : null;
        $txType = ($_POST['tx_type'] ?? 'income') === 'expense' ? 'expense' : 'income';
        $cat = trim((string)($_POST['category'] ?? 'other'));
        $title = trim((string)($_POST['title'] ?? ''));
        $amount = max(0, (float)($_POST['amount'] ?? 0));
        $txDate = trim((string)($_POST['tx_date'] ?? '')) ?: date('Y-m-d');
        $recurring = !empty($_POST['is_recurring']) ? 1 : 0;
        $notes = trim((string)($_POST['notes'] ?? ''));

        if ($title === '' || $amount <= 0) {
            set_flash('error', 'সঠিক শিরোনাম ও টাকার পরিমাণ দিন।');
        } else {
            $pdo->prepare(
                'INSERT INTO finance_transactions (universe_id, tx_type, category, title, amount, tx_date, is_recurring, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$univVal, $txType, $cat, $title, $amount, $txDate, $recurring, $notes]);
            log_activity($pdo, 'finance_tx_add', "{$txType}: {$title} ({$amount} BDT)");
            set_flash('success', 'ফাইন্যান্স এন্ট্রি সংরক্ষিত হয়েছে! 💳');
        }
        redirect(route_url('finance', ['month' => $monthFilter]));
    }

    if ($action === 'delete_tx') {
        $txId = (int)($_POST['tx_id'] ?? 0);
        if ($txId > 0) {
            $pdo->prepare('DELETE FROM finance_transactions WHERE id = ?')->execute([$txId]);
            set_flash('info', 'এন্ট্রি মুছে ফেলা হয়েছে।');
        }
        redirect(route_url('finance', ['month' => $monthFilter]));
    }

    if ($action === 'update_demand' && $hasDemandCols) {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $level = in_array($_POST['demand_level'] ?? '', ['high', 'medium', 'low'], true) ? $_POST['demand_level'] : 'medium';
        $amt = max(0, (float)($_POST['monthly_demand_amount'] ?? 0));
        if ($uid > 0) {
            $pdo->prepare('UPDATE universes SET demand_level = ?, monthly_demand_amount = ? WHERE id = ?')
                ->execute([$level, $amt, $uid]);
            set_flash('success', 'ইউনিভার্সের চাহিদা আপডেট হয়েছে! ✅');
        }
        redirect(route_url('finance', ['month' => $monthFilter]) . '#demand-matrix');
    }
}

$universes = fetch_all_universes_with_stats($pdo, true);
$transactions = [];
$incomeTotal = $expenseTotal = $totalMonthlyDemand = 0.0;
$byUniverse = [];
foreach ($universes as $u) {
    $uid = (int)$u['id'];
    $byUniverse[$uid] = [
        'u'       => $u,
        'income'  => 0.0,
        'expense' => 0.0,
    ];
    $totalMonthlyDemand += (float)($u['monthly_demand_amount'] ?? 0);
}

$catTotals = ['salary' => 0.0, 'tuition' => 0.0, 'startup' => 0.0];

if ($ready) {
    $where = [];
    $params = [];
    if ($monthFilter !== 'all') {
        $where[] = 'DATE_FORMAT(t.tx_date, "%Y-%m") = ?';
        $params[] = $monthFilter;
    }
    if ($univFilter > 0) {
        $where[] = 't.universe_id = ?';
        $params[] = $univFilter;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare(
        "SELECT t.*, u.title_bn, u.title_en, u.icon
         FROM finance_transactions t
         LEFT JOIN universes u ON u.id = t.universe_id
         {$whereSql}
         ORDER BY t.tx_date DESC, t.id DESC"
    );
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();

    foreach ($transactions as $t) {
        $amt = (float)$t['amount'];
        $uid = (int)($t['universe_id'] ?? 0);
        if ($t['tx_type'] === 'income') {
            $incomeTotal += $amt;
            if (isset($catTotals[$t['category']])) {
                $catTotals[$t['category']] += $amt;
            }
            if ($uid > 0 && isset($byUniverse[$uid])) {
                $byUniverse[$uid]['income'] += $amt;
            }
        } else {
            $expenseTotal += $amt;
            if ($uid > 0 && isset($byUniverse[$uid])) {
                $byUniverse[$uid]['expense'] += $amt;
            }
        }
    }
}

$netCash = $incomeTotal - $expenseTotal;
$maxBar = 1.0;
foreach ($byUniverse as $row) {
    $maxBar = max($maxBar, $row['income'], $row['expense'], (float)($row['u']['monthly_demand_amount'] ?? 0));
}

$pageTitle = 'Personal Finance & Demand Hub';
$activeRoute = 'finance';
$seoMeta = ['robots' => 'noindex, nofollow'];
require APP_ROOT . '/includes/header.php';
?>

<!-- Header -->
<section class="glass-card rounded-3xl p-6 mb-6">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full glass-subtle text-xs font-semibold mb-2">
        <span>🔒 Strictly Private (Admin Only)</span>
        <span>· Universe #25</span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2.5">
        <span>💳</span>
        <span class="gradient-text">পার্সোনাল ফাইন্যান্স ও চাহিদা হাব</span>
      </h1>
      <p class="text-xs sm:text-sm muted-text mt-1">
        স্যালারি, টিউশন, সহজ ওয়েব — কোন ইউনিভার্স থেকে কত আয়, কত ব্যয় এবং কোন ইউনিভার্সে কত মাসিক চাহিদা তা এক জায়গায়।
      </p>
    </div>

    <form method="get" class="flex flex-wrap items-center gap-2">
      <input type="hidden" name="route" value="finance">
      <input type="month" name="month" value="<?= $monthFilter !== 'all' ? e($monthFilter) : date('Y-m') ?>" class="form-input text-xs w-auto">
      <button type="submit" class="btn-primary px-3.5 py-2 text-xs">মাস দেখুন</button>
      <a href="<?= e(route_url('finance', ['month' => 'all'])) ?>" class="btn-glass px-3.5 py-2 text-xs">সব সময়</a>
    </form>
  </div>
</section>

<?php if (!$ready): ?>
  <div class="glass-card rounded-2xl p-5 mb-6 border border-amber-400/40 bg-amber-500/10 text-sm text-amber-200 flex items-center justify-between">
    <span>⚡ পার্সোনাল ফাইন্যান্স টেবিল চালু করতে Admin Panel থেকে <strong>Run v3 Upgrade</strong> চালান।</span>
    <a href="<?= e(route_url('admin', ['tab' => 'system'])) ?>" class="btn-primary px-4 py-2 text-xs">Upgrade →</a>
  </div>
<?php endif; ?>

<!-- KPI Grid -->
<section class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3.5 mb-6">
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">মোট আয়</div>
    <div class="text-xl font-display font-bold mt-1 text-emerald-400"><?= e(format_bdt($incomeTotal)) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">মোট ব্যয়</div>
    <div class="text-xl font-display font-bold mt-1 text-rose-400"><?= e(format_bdt($expenseTotal)) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">নিট উদ্বৃত্ত</div>
    <div class="text-xl font-display font-bold mt-1 <?= $netCash >= 0 ? 'text-cyan-400' : 'text-rose-400' ?>"><?= e(format_bdt($netCash)) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">স্যালারি</div>
    <div class="text-xl font-display font-bold mt-1"><?= e(format_bdt($catTotals['salary'])) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">টিউশন / সহজ ওয়েব</div>
    <div class="text-xl font-display font-bold mt-1"><?= e(format_bdt($catTotals['tuition'] + $catTotals['startup'])) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">মোট মাসিক চাহিদা</div>
    <div class="text-xl font-display font-bold mt-1 text-amber-400"><?= e(format_bdt($totalMonthlyDemand)) ?></div>
  </div>
</section>

<!-- Quick Add Transaction -->
<?php if ($ready): ?>
  <form method="post" class="glass-card rounded-2xl p-5 mb-6 space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="fin_action" value="add_tx">
    <h2 class="font-display font-bold text-base">➕ নতুন আয় বা ব্যয় এন্ট্রি করুন</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
      <select name="tx_type" class="form-input text-sm">
        <option value="income">📥 আয় (Income)</option>
        <option value="expense">📤 ব্যয় (Expense)</option>
      </select>
      <select name="category" class="form-input text-sm">
        <option value="salary">💼 স্যালারি (Job)</option>
        <option value="tuition">📚 টিউশন</option>
        <option value="startup">🌐 সহজ ওয়েব / ফ্রিল্যান্স</option>
        <option value="farming">🍄 কৃষি (মাশরুম/আলু)</option>
        <option value="business">🖥️ ব্যবসা</option>
        <option value="living">🏠 দৈনন্দিন / পরিবার</option>
        <option value="equipment">🎒 গিয়ার / টেলিস্কোপ</option>
        <option value="savings">🏦 সঞ্চয়</option>
        <option value="other">অন্যান্য</option>
      </select>
      <select name="universe_id" class="form-input text-sm">
        <option value="0">🌌 সাধারণ (সব)</option>
        <?php foreach ($universes as $u): ?>
          <option value="<?= (int)$u['id'] ?>"><?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="text" name="title" required class="form-input text-sm" placeholder="যেমন: অভিজাত স্যালারি / ব্যাচ-১ টিউশন">
      <input type="number" name="amount" required min="1" step="0.01" class="form-input text-sm" placeholder="৳ পরিমাণ">
      <input type="date" name="tx_date" value="<?= date('Y-m-d') ?>" class="form-input text-sm">
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <label class="text-xs flex items-center gap-1.5 cursor-pointer">
        <input type="checkbox" name="is_recurring" value="1"> প্রতি মাসে পুনরাবৃত্ত (Recurring)
      </label>
      <button type="submit" class="btn-primary px-6 py-2 text-sm">💾 লেনদেন সেভ করুন</button>
    </div>
  </form>
<?php endif; ?>

<!-- Recent Transactions Ledger -->
<section class="glass-card rounded-2xl overflow-hidden mb-6">
  <div class="p-4 border-b border-white/10 flex items-center justify-between">
    <h2 class="font-display font-bold text-base">🧾 আয়-ব্যয় খতিয়ান (<?= count($transactions) ?>)</h2>
    <span class="text-xs muted-text">ফিল্টার: <?= $monthFilter === 'all' ? 'সব সময়' : e($monthFilter) ?></span>
  </div>
  <div class="divide-y divide-white/10 max-h-[420px] overflow-y-auto">
    <?php if (empty($transactions)): ?>
      <div class="p-8 text-center text-sm muted-text">এই সময়ের মধ্যে কোনো আয়-ব্যয় এন্ট্রি নেই।</div>
    <?php endif; ?>
    <?php foreach ($transactions as $t): ?>
      <div class="p-3.5 px-4 flex flex-wrap items-center justify-between gap-3 text-sm">
        <div>
          <div class="font-semibold flex items-center gap-2">
            <span><?= e($t['title']) ?></span>
            <?php if ((int)$t['is_recurring'] === 1): ?><span class="glass-badge badge-cyan text-[10px]">Recurring</span><?php endif; ?>
          </div>
          <div class="text-[11px] muted-text mt-0.5">
            <?= e(format_date_nice($t['tx_date'])) ?> · <?= e(ucfirst($t['category'])) ?>
            <?php if (!empty($t['universe_id'])): ?> · <?= e($t['icon'] . ' ' . universe_title($t, $lang)) ?><?php endif; ?>
          </div>
        </div>
        <div class="flex items-center gap-3">
          <span class="font-bold <?= $t['tx_type'] === 'income' ? 'text-emerald-400' : 'text-rose-400' ?>">
            <?= $t['tx_type'] === 'income' ? '+' : '-' ?><?= e(format_bdt($t['amount'])) ?>
          </span>
          <form method="post" onsubmit="return confirm('এই এন্ট্রিটি মুছে ফেলবেন?');">
            <?= csrf_field() ?>
            <input type="hidden" name="fin_action" value="delete_tx">
            <input type="hidden" name="tx_id" value="<?= (int)$t['id'] ?>">
            <button type="submit" class="icon-pill w-7 h-7 text-xs hover:bg-rose-500/20">🗑️</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Universe-by-Universe Income / Expense / Demand Matrix -->
<section id="demand-matrix" class="glass-card rounded-2xl overflow-hidden">
  <div class="p-4 border-b border-white/10">
    <h2 class="font-display font-bold text-base">📊 প্রতিটি ইউনিভার্সের আয়, ব্যয় ও মাসিক চাহিদা (Demand Matrix)</h2>
    <p class="text-xs muted-text mt-0.5">কোন ইউনিভার্সে কত চাহিদা আছে তা সরাসরি এখানে লিখে আপডেট করুন।</p>
  </div>
  <div class="overflow-x-auto">
    <table class="w-full text-xs sm:text-sm text-left">
      <thead class="text-xs uppercase muted-text border-b border-white/10 bg-white/5">
        <tr>
          <th class="py-3 px-4">ইউনিভার্স</th>
          <th class="py-3 px-4">আয়</th>
          <th class="py-3 px-4">ব্যয়</th>
          <th class="py-3 px-4">তুলনামূলক গ্রাফ</th>
          <th class="py-3 px-4">চাহিদার ধরন ও পরিমাণ (মাসিক ৳)</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-white/10">
        <?php foreach ($byUniverse as $uid => $row):
            $u = $row['u'];
            $inPct = (int)round(($row['income'] / $maxBar) * 100);
            $exPct = (int)round(($row['expense'] / $maxBar) * 100);
        ?>
          <tr class="hover:bg-white/5">
            <td class="py-3 px-4 whitespace-nowrap">
              <a href="<?= e(route_url('universe_view', ['id' => $uid])) ?>" class="font-semibold hover:text-cyan-400">
                <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
              </a>
            </td>
            <td class="py-3 px-4 text-emerald-400 font-semibold whitespace-nowrap"><?= e(format_bdt($row['income'])) ?></td>
            <td class="py-3 px-4 text-rose-400 font-semibold whitespace-nowrap"><?= e(format_bdt($row['expense'])) ?></td>
            <td class="py-3 px-4 min-w-[120px]">
              <div class="space-y-1">
                <div class="h-1.5 rounded bg-white/10 overflow-hidden"><div class="h-full bg-emerald-400" style="width:<?= $inPct ?>%"></div></div>
                <div class="h-1.5 rounded bg-white/10 overflow-hidden"><div class="h-full bg-rose-400" style="width:<?= $exPct ?>%"></div></div>
              </div>
            </td>
            <td class="py-3 px-4">
              <?php if ($hasDemandCols): ?>
                <form method="post" class="flex items-center gap-1.5">
                  <?= csrf_field() ?>
                  <input type="hidden" name="fin_action" value="update_demand">
                  <input type="hidden" name="universe_id" value="<?= $uid ?>">
                  <select name="demand_level" class="form-input text-xs py-1 px-2 w-auto">
                    <option value="high" <?= ($u['demand_level'] ?? 'medium') === 'high' ? 'selected' : '' ?>>🔥 উচ্চ</option>
                    <option value="medium" <?= ($u['demand_level'] ?? 'medium') === 'medium' ? 'selected' : '' ?>>⚖️ মাঝারি</option>
                    <option value="low" <?= ($u['demand_level'] ?? 'medium') === 'low' ? 'selected' : '' ?>>🌱 কম</option>
                  </select>
                  <input type="number" name="monthly_demand_amount" min="0" step="100"
                         value="<?= e($u['monthly_demand_amount'] ?? '0') ?>"
                         class="form-input text-xs py-1 px-2 w-24">
                  <button type="submit" class="btn-glass px-2.5 py-1 text-xs">Save</button>
                </form>
              <?php else: ?>
                <span class="muted-text text-xs">Upgrade v3</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>
