<?php
/**
 * Friday Morning Gita School Management Portal (গীতা স্কুল ম্যানেজমেন্ট)
 * Private Admin-only module backed by dedicated tables (`gita_students`,
 * `gita_attendance`, `gita_lessons`, `gita_expenses`) inside the same DB
 * for easy Hostinger hosting and single-file backups.
 */

require_admin(false);
$pdo = get_db();
require_once APP_ROOT . '/includes/security.php';

$lang = current_lang();
$ready = has_db_table($pdo, 'gita_students') && has_db_table($pdo, 'gita_attendance')
    && has_db_table($pdo, 'gita_lessons') && has_db_table($pdo, 'gita_expenses');

$tab = (string)($_GET['tab'] ?? 'students');
if (!in_array($tab, ['students', 'attendance', 'lessons', 'funds'], true)) {
    $tab = 'students';
}
$attDate = trim((string)($_GET['date'] ?? ''));
if ($attDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $attDate)) {
    // Default to today if Friday, otherwise most recent Friday
    $attDate = (date('N') === '5') ? date('Y-m-d') : date('Y-m-d', strtotime('last friday'));
}

// -------------------------------------------------------------------------
// HANDLE POST ACTIONS
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    require_csrf();
    $action = (string)($_POST['gita_action'] ?? '');

    if ($action === 'add_student') {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $guardian = trim((string)($_POST['guardian_name'] ?? ''));
        $phone = trim((string)($_POST['guardian_phone'] ?? ''));
        $grade = trim((string)($_POST['class_grade'] ?? ''));
        $admDate = trim((string)($_POST['admission_date'] ?? '')) ?: date('Y-m-d');
        $fee = max(0, (float)($_POST['admission_fee'] ?? 300));
        $feePaid = !empty($_POST['fee_paid']) ? 1 : 0;
        $birthCert = !empty($_POST['birth_cert_submitted']) ? 1 : 0;
        $parentNid = !empty($_POST['parent_nid_submitted']) ? 1 : 0;
        $notes = trim((string)($_POST['notes'] ?? ''));

        if ($name === '') {
            set_flash('error', 'শিক্ষার্থীর নাম আবশ্যক।');
        } else {
            $pdo->prepare(
                'INSERT INTO gita_students
                 (full_name, guardian_name, guardian_phone, class_grade, admission_date, admission_fee, fee_paid, birth_cert_submitted, parent_nid_submitted, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?)'
            )->execute([$name, $guardian, $phone, $grade, $admDate, $fee, $feePaid, $birthCert, $parentNid, $notes]);
            log_activity($pdo, 'gita_student_add', "Added student: {$name}");
            set_flash('success', "শিক্ষার্থী '{$name}' ভর্তি তালিকাভুক্ত হয়েছে! 🕉️");
        }
        redirect(route_url('gita_school', ['tab' => 'students']));
    }

    if ($action === 'toggle_student_flag') {
        $sid = (int)($_POST['student_id'] ?? 0);
        $field = (string)($_POST['field'] ?? '');
        $allowed = ['fee_paid', 'birth_cert_submitted', 'parent_nid_submitted'];
        if ($sid > 0 && in_array($field, $allowed, true)) {
            $pdo->prepare("UPDATE gita_students SET `{$field}` = 1 - `{$field}` WHERE id = ?")->execute([$sid]);
            set_flash('success', 'তথ্য আপডেট হয়েছে।');
        }
        redirect(route_url('gita_school', ['tab' => 'students']));
    }

    if ($action === 'delete_student') {
        $sid = (int)($_POST['student_id'] ?? 0);
        if ($sid > 0) {
            $pdo->prepare('DELETE FROM gita_students WHERE id = ?')->execute([$sid]);
            log_activity($pdo, 'gita_student_delete', "Deleted student ID #{$sid}");
            set_flash('info', 'শিক্ষার্থী মুছে ফেলা হয়েছে।');
        }
        redirect(route_url('gita_school', ['tab' => 'students']));
    }

    if ($action === 'save_attendance') {
        $date = trim((string)($_POST['session_date'] ?? ''));
        $statuses = $_POST['att'] ?? [];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && is_array($statuses)) {
            $ins = $pdo->prepare(
                'INSERT INTO gita_attendance (student_id, session_date, status)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE status = VALUES(status)'
            );
            foreach ($statuses as $sid => $st) {
                $stClean = in_array($st, ['present', 'absent', 'late'], true) ? $st : 'present';
                $ins->execute([(int)$sid, $date, $stClean]);
            }
            log_activity($pdo, 'gita_attendance_save', "Saved attendance for {$date}");
            set_flash('success', "{$date} তারিখের হাজিরা সংরক্ষিত হয়েছে! ✅");
        }
        redirect(route_url('gita_school', ['tab' => 'attendance', 'date' => $date]));
    }

    if ($action === 'add_lesson') {
        $date = trim((string)($_POST['session_date'] ?? '')) ?: date('Y-m-d');
        $title = trim((string)($_POST['topic_title'] ?? ''));
        $type = in_array($_POST['lesson_type'] ?? '', ['gita_recitation', 'song', 'scripture', 'stage_practice', 'english_gita', 'event'], true)
            ? $_POST['lesson_type'] : 'gita_recitation';
        $desc = trim((string)($_POST['description'] ?? ''));
        $hw = trim((string)($_POST['homework'] ?? ''));
        $status = ($_POST['status'] ?? 'taught') === 'planned' ? 'planned' : 'taught';

        if ($title !== '') {
            $pdo->prepare(
                'INSERT INTO gita_lessons (session_date, topic_title, lesson_type, description, homework, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$date, $title, $type, $desc, $hw, $status]);
            set_flash('success', 'ক্লাস পাঠ্যক্রম যুক্ত হয়েছে! 📖');
        }
        redirect(route_url('gita_school', ['tab' => 'lessons']));
    }

    if ($action === 'toggle_lesson_status') {
        $lid = (int)($_POST['lesson_id'] ?? 0);
        if ($lid > 0) {
            $pdo->prepare('UPDATE gita_lessons SET status = IF(status="taught","planned","taught") WHERE id = ?')->execute([$lid]);
            set_flash('success', 'পাঠ্যক্রমের স্ট্যাটাস আপডেট হয়েছে।');
        }
        redirect(route_url('gita_school', ['tab' => 'lessons']));
    }

    if ($action === 'delete_lesson') {
        $lid = (int)($_POST['lesson_id'] ?? 0);
        if ($lid > 0) {
            $pdo->prepare('DELETE FROM gita_lessons WHERE id = ?')->execute([$lid]);
            set_flash('info', 'লেসনটি মুছে ফেলা হয়েছে।');
        }
        redirect(route_url('gita_school', ['tab' => 'lessons']));
    }

    if ($action === 'add_fund_entry') {
        $entryType = ($_POST['entry_type'] ?? 'expense') === 'income' ? 'income' : 'expense';
        $cat = trim((string)($_POST['category'] ?? 'snacks'));
        $title = trim((string)($_POST['title'] ?? ''));
        $amount = max(0, (float)($_POST['amount'] ?? 0));
        $date = trim((string)($_POST['entry_date'] ?? '')) ?: date('Y-m-d');
        $notes = trim((string)($_POST['notes'] ?? ''));

        if ($title !== '' && $amount > 0) {
            $pdo->prepare(
                'INSERT INTO gita_expenses (entry_type, category, title, amount, entry_date, notes)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$entryType, $cat, $title, $amount, $date, $notes]);
            set_flash('success', 'হিসাব এন্ট্রি সংরক্ষিত হয়েছে! 💰');
        } else {
            set_flash('error', 'সঠিক শিরোনাম ও পরিমাণ দিন।');
        }
        redirect(route_url('gita_school', ['tab' => 'funds']));
    }

    if ($action === 'delete_fund_entry') {
        $fid = (int)($_POST['entry_id'] ?? 0);
        if ($fid > 0) {
            $pdo->prepare('DELETE FROM gita_expenses WHERE id = ?')->execute([$fid]);
            set_flash('info', 'হিসাব এন্ট্রি মুছে ফেলা হয়েছে।');
        }
        redirect(route_url('gita_school', ['tab' => 'funds']));
    }
}

// -------------------------------------------------------------------------
// FETCH DATA & KPIs
// -------------------------------------------------------------------------
$students = $lessons = $ledger = $attMap = [];
$totalStudents = $paidCount = $docsComplete = $presentTotal = $attTotal = 0;
$admissionCollected = $extraIncome = $totalExpense = 0.0;

if ($ready) {
    $students = $pdo->query('SELECT * FROM gita_students ORDER BY status = "active" DESC, full_name ASC')->fetchAll();
    foreach ($students as $s) {
        if ($s['status'] === 'active') {
            $totalStudents++;
        }
        if ((int)$s['fee_paid'] === 1) {
            $paidCount++;
            $admissionCollected += (float)$s['admission_fee'];
        }
        if ((int)$s['birth_cert_submitted'] === 1 && (int)$s['parent_nid_submitted'] === 1) {
            $docsComplete++;
        }
    }

    $attStmt = $pdo->prepare('SELECT student_id, status FROM gita_attendance WHERE session_date = ?');
    $attStmt->execute([$attDate]);
    foreach ($attStmt->fetchAll() as $ar) {
        $attMap[(int)$ar['student_id']] = (string)$ar['status'];
    }

    $attStats = $pdo->query('SELECT COUNT(*) AS total, SUM(CASE WHEN status IN ("present","late") THEN 1 ELSE 0 END) AS present_cnt FROM gita_attendance')->fetch();
    $attTotal = (int)($attStats['total'] ?? 0);
    $presentTotal = (int)($attStats['present_cnt'] ?? 0);

    $lessons = $pdo->query('SELECT * FROM gita_lessons ORDER BY session_date DESC, id DESC')->fetchAll();
    $ledger = $pdo->query('SELECT * FROM gita_expenses ORDER BY entry_date DESC, id DESC')->fetchAll();
    foreach ($ledger as $row) {
        if ($row['entry_type'] === 'income') {
            $extraIncome += (float)$row['amount'];
        } else {
            $totalExpense += (float)$row['amount'];
        }
    }
}

$totalFundIn = $admissionCollected + $extraIncome;
$fundBalance = $totalFundIn - $totalExpense;
$attPct = $attTotal > 0 ? (int)round(($presentTotal / $attTotal) * 100) : 0;

$pageTitle = 'Gita School Management';
$activeRoute = 'gita_school';
$seoMeta = ['robots' => 'noindex, nofollow'];
require APP_ROOT . '/includes/header.php';
?>

<!-- Header -->
<section class="glass-card rounded-3xl p-6 mb-6">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full glass-subtle text-xs font-semibold mb-2">
        <span>🔒 Private Admin Portal</span>
        <span>· শুক্রবার সকালের ফ্রি গীতা স্কুল</span>
      </div>
      <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2.5">
        <span>🕉️</span>
        <span class="gradient-text">গীতা স্কুল ম্যানেজমেন্ট পোর্টাল</span>
      </h1>
      <p class="text-xs sm:text-sm muted-text mt-1">
        শিক্ষার্থী ভর্তি, ৳৩০০ ফি ও ডকুমেন্ট চেকলিস্ট (জন্ম নিবন্ধন + অভিভাবকের এনআইডি), শুক্রবারের হাজিরা, পাঠ্যক্রম ও ফান্ড হিসাব।
      </p>
    </div>
    <a href="<?= e(route_url('universe_view', ['id' => 5])) ?>" class="btn-glass px-4 py-2 text-xs sm:text-sm shrink-0">
      ← স্পিরিচুয়ালিটি ইউনিভার্স (#5)
    </a>
  </div>
</section>

<?php if (!$ready): ?>
  <div class="glass-card rounded-2xl p-5 mb-6 border border-amber-400/40 bg-amber-500/10 text-sm text-amber-200 flex flex-wrap items-center justify-between gap-3">
    <span>⚡ গীতা স্কুল ম্যানেজমেন্ট টেবিলগুলো তৈরি করতে Admin Panel থেকে <strong>Run v3 Upgrade</strong> চালান।</span>
    <a href="<?= e(route_url('admin', ['tab' => 'system'])) ?>" class="btn-primary px-4 py-2 text-xs">Open Upgrade →</a>
  </div>
<?php endif; ?>

<!-- KPI Summary -->
<section class="grid grid-cols-2 md:grid-cols-4 gap-3.5 mb-6">
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">সক্রিয় শিক্ষার্থী</div>
    <div class="text-2xl font-display font-bold mt-1"><?= $totalStudents ?></div>
    <div class="text-[11px] muted-text mt-0.5">ডকুমেন্টস সম্পূর্ণ: <?= $docsComplete ?> জন</div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">ভর্তি ফি সংগ্রহ (৳৩০০)</div>
    <div class="text-xl font-display font-bold mt-1 text-emerald-400"><?= e(format_bdt($admissionCollected)) ?></div>
    <div class="text-[11px] muted-text mt-0.5">পেইড: <?= $paidCount ?> / <?= count($students) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">ফান্ড ব্যালেন্স (পূজা/সাউন্ড)</div>
    <div class="text-xl font-display font-bold mt-1 <?= $fundBalance >= 0 ? 'text-cyan-400' : 'text-rose-400' ?>"><?= e(format_bdt($fundBalance)) ?></div>
    <div class="text-[11px] muted-text mt-0.5">মোট খরচ: <?= e(format_bdt($totalExpense)) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text">গড় উপস্থিতি</div>
    <div class="text-2xl font-display font-bold mt-1 text-indigo-400"><?= $attPct ?>%</div>
    <div class="text-[11px] muted-text mt-0.5">মোট রেকর্ড: <?= $attTotal ?></div>
  </div>
</section>

<!-- Tabs -->
<div class="flex items-center gap-2 overflow-x-auto pb-2 mb-5 text-xs">
  <?php foreach ([
      'students'   => '👨‍🎓 শিক্ষার্থী ও ডকুমেন্টস',
      'attendance' => '✅ শুক্রবার হাজিরা',
      'lessons'    => '📖 কী কী পড়াচ্ছি',
      'funds'      => '💰 ফান্ড ও মেইনটেন্যান্স',
  ] as $tk => $tl): ?>
    <a href="<?= e(route_url('gita_school', ['tab' => $tk])) ?>" class="tab-btn <?= $tab === $tk ? 'active' : '' ?> whitespace-nowrap"><?= $tl ?></a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'students' && $ready): ?>
  <details class="glass-card rounded-2xl mb-5 overflow-hidden">
    <summary class="px-5 py-3.5 cursor-pointer font-display font-bold hover:bg-white/5 transition">
      ➕ নতুন শিক্ষার্থী ভর্তি করুন
    </summary>
    <form method="post" class="p-5 pt-2 border-t border-white/10 space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="gita_action" value="add_student">
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
        <div>
          <label class="form-label">শিক্ষার্থীর নাম *</label>
          <input type="text" name="full_name" required class="form-input">
        </div>
        <div>
          <label class="form-label">অভিভাবকের নাম</label>
          <input type="text" name="guardian_name" class="form-input">
        </div>
        <div>
          <label class="form-label">মোবাইল নম্বর</label>
          <input type="text" name="guardian_phone" class="form-input" placeholder="01XXXXXXXXX">
        </div>
        <div>
          <label class="form-label">শ্রেণি / বয়স</label>
          <input type="text" name="class_grade" class="form-input" placeholder="e.g. Class 6">
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5 items-center">
        <div>
          <label class="form-label">ভর্তি ফি (৳)</label>
          <input type="number" name="admission_fee" value="300" min="0" step="10" class="form-input">
        </div>
        <div>
          <label class="form-label">ভর্তির তারিখ</label>
          <input type="date" name="admission_date" value="<?= date('Y-m-d') ?>" class="form-input">
        </div>
        <div class="sm:col-span-2 flex flex-wrap gap-4 text-xs pt-4">
          <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="fee_paid" value="1"> ৳৩০০ পরিশোধিত</label>
          <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="birth_cert_submitted" value="1"> জন্ম নিবন্ধন জমা</label>
          <label class="flex items-center gap-1.5 cursor-pointer"><input type="checkbox" name="parent_nid_submitted" value="1"> বাবা-মায়ের NID জমা</label>
        </div>
      </div>
      <p class="text-[11px] muted-text">🔒 গোপনীয়তা রক্ষার্থে জন্ম নিবন্ধন বা NID-এর ছবি অনলাইনে আপলোড না করে শুধুমাত্র হার্ডকপি জমা হয়েছে কি না চেকমার্ক হিসেবে রাখা হয়।</p>
      <div class="flex justify-end"><button type="submit" class="btn-primary px-6 py-2 text-sm">ভর্তি সেভ করুন</button></div>
    </form>
  </details>

  <div class="glass-card rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase muted-text border-b border-white/10 bg-white/5">
          <tr>
            <th class="py-3 px-4">শিক্ষার্থী</th>
            <th class="py-3 px-4">অভিভাবক</th>
            <th class="py-3 px-4 text-center">৳৩০০ ফি</th>
            <th class="py-3 px-4 text-center">জন্ম নিবন্ধন</th>
            <th class="py-3 px-4 text-center">অভিভাবকের NID</th>
            <th class="py-3 px-4 text-right">মুছুন</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/10">
          <?php if (empty($students)): ?>
            <tr><td colspan="6" class="py-8 text-center muted-text text-sm">এখনো কোনো শিক্ষার্থী যোগ করা হয়নি।</td></tr>
          <?php endif; ?>
          <?php foreach ($students as $s): $sid = (int)$s['id']; ?>
            <tr class="hover:bg-white/5">
              <td class="py-3 px-4">
                <div class="font-semibold"><?= e($s['full_name']) ?></div>
                <div class="text-[11px] muted-text"><?= e($s['class_grade'] ?: '—') ?> · <?= e(format_date_nice($s['admission_date'])) ?></div>
              </td>
              <td class="py-3 px-4 text-xs">
                <div><?= e($s['guardian_name'] ?: '—') ?></div>
                <div class="muted-text"><?= e($s['guardian_phone'] ?: '') ?></div>
              </td>
              <?php foreach (['fee_paid' => 'Paid', 'birth_cert_submitted' => 'জমা', 'parent_nid_submitted' => 'জমা'] as $fld => $lbl):
                  $ok = (int)$s[$fld] === 1;
              ?>
                <td class="py-3 px-4 text-center">
                  <form method="post" class="inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="gita_action" value="toggle_student_flag">
                    <input type="hidden" name="student_id" value="<?= $sid ?>">
                    <input type="hidden" name="field" value="<?= $fld ?>">
                    <button type="submit" class="glass-badge <?= $ok ? 'badge-emerald' : 'badge-rose' ?> cursor-pointer">
                      <?= $ok ? '✓ ' . $lbl : '✗ বাকি' ?>
                    </button>
                  </form>
                </td>
              <?php endforeach; ?>
              <td class="py-3 px-4 text-right">
                <form method="post" onsubmit="return confirm('এই শিক্ষার্থী ও তার হাজিরা মুছে ফেলবেন?');" class="inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="gita_action" value="delete_student">
                  <input type="hidden" name="student_id" value="<?= $sid ?>">
                  <button type="submit" class="icon-pill w-8 h-8 text-xs hover:bg-rose-500/20">🗑️</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php elseif ($tab === 'attendance' && $ready): ?>
  <div class="glass-card rounded-2xl p-5 space-y-4">
    <form method="get" class="flex flex-wrap items-center justify-between gap-3">
      <input type="hidden" name="route" value="gita_school">
      <input type="hidden" name="tab" value="attendance">
      <div class="flex items-center gap-2 text-sm">
        <label class="font-semibold">📅 শুক্রবারের তারিখ:</label>
        <input type="date" name="date" value="<?= e($attDate) ?>" class="form-input w-auto text-sm" onchange="this.form.submit()">
      </div>
      <span class="text-xs muted-text">মোট সক্রিয় শিক্ষার্থী: <?= $totalStudents ?></span>
    </form>

    <?php if (empty($students)): ?>
      <p class="text-sm muted-text py-6 text-center">হাজিরা নেওয়ার আগে "শিক্ষার্থী ও ডকুমেন্টস" ট্যাব থেকে শিক্ষার্থী যোগ করুন।</p>
    <?php else: ?>
      <form method="post" class="space-y-3">
        <?= csrf_field() ?>
        <input type="hidden" name="gita_action" value="save_attendance">
        <input type="hidden" name="session_date" value="<?= e($attDate) ?>">
        <div class="divide-y divide-white/10">
          <?php foreach ($students as $s):
              if ($s['status'] !== 'active') continue;
              $sid = (int)$s['id'];
              $curr = $attMap[$sid] ?? 'present';
          ?>
            <div class="py-3 flex flex-wrap items-center justify-between gap-3">
              <div>
                <div class="font-semibold text-sm"><?= e($s['full_name']) ?></div>
                <div class="text-[11px] muted-text"><?= e($s['class_grade'] ?: '') ?></div>
              </div>
              <div class="flex items-center gap-2 text-xs">
                <?php foreach (['present' => '✅ উপস্থিত', 'late' => '⏰ দেরি', 'absent' => '❌ অনুপস্থিত'] as $ak => $al): ?>
                  <label class="glass-subtle rounded-lg px-3 py-1.5 cursor-pointer flex items-center gap-1">
                    <input type="radio" name="att[<?= $sid ?>]" value="<?= $ak ?>" <?= $curr === $ak ? 'checked' : '' ?>>
                    <span><?= $al ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="flex justify-end pt-2">
          <button type="submit" class="btn-primary px-6 py-2 text-sm">💾 হাজিরা সংরক্ষণ করুন</button>
        </div>
      </form>
    <?php endif; ?>
  </div>

<?php elseif ($tab === 'lessons' && $ready): ?>
  <details class="glass-card rounded-2xl mb-5 overflow-hidden" open>
    <summary class="px-5 py-3.5 cursor-pointer font-display font-bold">➕ নতুন ক্লাস পাঠ্যক্রম / গান / গীতা পাঠ যোগ করুন</summary>
    <form method="post" class="p-5 pt-2 border-t border-white/10 space-y-3.5">
      <?= csrf_field() ?>
      <input type="hidden" name="gita_action" value="add_lesson">
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
        <div>
          <label class="form-label">তারিখ</label>
          <input type="date" name="session_date" value="<?= date('Y-m-d') ?>" class="form-input">
        </div>
        <div>
          <label class="form-label">বিষয়ের ধরন</label>
          <select name="lesson_type" class="form-input">
            <option value="gita_recitation">🕉️ গীতা পাঠ ও উচ্চারণ</option>
            <option value="stage_practice">🎤 স্কুল/কলেজ/অনুষ্ঠান প্র্যাকটিস</option>
            <option value="song">🎵 গান ও ভজন</option>
            <option value="scripture">📜 ধর্মগ্রন্থ অধ্যয়ন</option>
            <option value="english_gita">📚 Learn English with Gita</option>
            <option value="event">🪔 পূজা / বিশেষ অনুষ্ঠান</option>
          </select>
        </div>
        <div>
          <label class="form-label">স্ট্যাটাস</label>
          <select name="status" class="form-input">
            <option value="taught">✅ পড়ানো হয়েছে</option>
            <option value="planned">📅 পরিকল্পিত</option>
          </select>
        </div>
      </div>
      <div>
        <label class="form-label">পাঠের শিরোনাম *</label>
        <input type="text" name="topic_title" required class="form-input" placeholder="যেমন: অধ্যায় ২ — শ্লোক ৪৭ (কর্মণ্যেবাধিকারস্তে) ও ভজন অনুশীলন">
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
          <label class="form-label">বিস্তারিত নোট</label>
          <textarea name="description" rows="2" class="form-input"></textarea>
        </div>
        <div>
          <label class="form-label">বাড়ির কাজ / অনুশীলন</label>
          <textarea name="homework" rows="2" class="form-input"></textarea>
        </div>
      </div>
      <div class="flex justify-end"><button type="submit" class="btn-primary px-6 py-2 text-sm">সংরক্ষণ করুন</button></div>
    </form>
  </details>

  <div class="space-y-3">
    <?php if (empty($lessons)): ?>
      <div class="glass-card rounded-2xl p-8 text-center muted-text text-sm">এখনো কোনো ক্লাস পাঠ্যক্রম যোগ করা হয়নি।</div>
    <?php endif; ?>
    <?php foreach ($lessons as $l): $lid = (int)$l['id']; ?>
      <article class="glass-card rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <div class="flex flex-wrap items-center gap-2 text-[11px] mb-1">
            <span class="text-cyan-300 font-mono">📅 <?= e(format_date_nice($l['session_date'])) ?></span>
            <span class="glass-badge badge-purple"><?= e(str_replace('_', ' ', ucfirst($l['lesson_type']))) ?></span>
          </div>
          <h3 class="font-display font-bold text-base"><?= e($l['topic_title']) ?></h3>
          <?php if (!empty($l['description'])): ?><p class="text-xs secondary-text mt-1"><?= nl2br(e($l['description'])) ?></p><?php endif; ?>
          <?php if (!empty($l['homework'])): ?><p class="text-xs text-amber-300 mt-1">🏠 বাড়ির কাজ: <?= e($l['homework']) ?></p><?php endif; ?>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="gita_action" value="toggle_lesson_status">
            <input type="hidden" name="lesson_id" value="<?= $lid ?>">
            <button type="submit" class="glass-badge <?= $l['status'] === 'taught' ? 'badge-emerald' : 'badge-amber' ?> cursor-pointer">
              <?= $l['status'] === 'taught' ? '✅ পড়ানো হয়েছে' : '📅 পরিকল্পিত' ?>
            </button>
          </form>
          <form method="post" onsubmit="return confirm('মুছে ফেলবেন?');">
            <?= csrf_field() ?>
            <input type="hidden" name="gita_action" value="delete_lesson">
            <input type="hidden" name="lesson_id" value="<?= $lid ?>">
            <button type="submit" class="icon-pill w-8 h-8 text-xs hover:bg-rose-500/20">🗑️</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

<?php elseif ($tab === 'funds' && $ready): ?>
  <form method="post" class="glass-card rounded-2xl p-5 mb-5 space-y-3.5">
    <?= csrf_field() ?>
    <input type="hidden" name="gita_action" value="add_fund_entry">
    <h2 class="font-display font-bold text-base">💰 খিচুড়ি, চকলেট, সাউন্ড সিস্টেম, পূজা বা অনুদানের হিসাব যোগ করুন</h2>
    <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
      <select name="entry_type" class="form-input text-sm">
        <option value="expense">📤 ব্যয় (Expense)</option>
        <option value="income">📥 আয় / অনুদান (Income)</option>
      </select>
      <select name="category" class="form-input text-sm">
        <option value="khichuri">খিচুড়ি / প্রসাদ</option>
        <option value="snacks">চকলেট / বিস্কুট</option>
        <option value="sound_system">সাউন্ড সিস্টেম</option>
        <option value="saraswati_puja">সরস্বতী পূজা</option>
        <option value="equipment">বোর্ড / প্রজেক্টর</option>
        <option value="donation">অনুদান / ফান্ড</option>
        <option value="other">অন্যান্য</option>
      </select>
      <input type="text" name="title" required class="form-input text-sm" placeholder="বিবরণ">
      <input type="number" name="amount" required min="1" step="0.01" class="form-input text-sm" placeholder="৳ পরিমাণ">
      <button type="submit" class="btn-primary py-2 text-xs">যোগ করুন</button>
    </div>
  </form>

  <div class="glass-card rounded-2xl overflow-hidden">
    <div class="p-4 border-b border-white/10 text-xs flex flex-wrap justify-between gap-2">
      <span>ভর্তি ফি অটো-যোগ: <strong class="text-emerald-400"><?= e(format_bdt($admissionCollected)) ?></strong></span>
      <span>অন্যান্য আয়/অনুদান: <strong class="text-emerald-400"><?= e(format_bdt($extraIncome)) ?></strong></span>
      <span>মোট ব্যয়: <strong class="text-rose-400"><?= e(format_bdt($totalExpense)) ?></strong></span>
      <span>অবশিষ্ট ফান্ড: <strong class="text-cyan-400"><?= e(format_bdt($fundBalance)) ?></strong></span>
    </div>
    <div class="divide-y divide-white/10">
      <?php if (empty($ledger)): ?>
        <div class="p-6 text-center text-sm muted-text">এখনো কোনো আয়/ব্যয় এন্ট্রি নেই।</div>
      <?php endif; ?>
      <?php foreach ($ledger as $e): ?>
        <div class="p-3.5 px-4 flex items-center justify-between gap-3 text-sm">
          <div>
            <div class="font-semibold"><?= e($e['title']) ?></div>
            <div class="text-[11px] muted-text"><?= e($e['category']) ?> · <?= e(format_date_nice($e['entry_date'])) ?></div>
          </div>
          <div class="flex items-center gap-3">
            <span class="font-bold <?= $e['entry_type'] === 'income' ? 'text-emerald-400' : 'text-rose-400' ?>">
              <?= $e['entry_type'] === 'income' ? '+' : '-' ?><?= e(format_bdt($e['amount'])) ?>
            </span>
            <form method="post" onsubmit="return confirm('মুছে ফেলবেন?');">
              <?= csrf_field() ?>
              <input type="hidden" name="gita_action" value="delete_fund_entry">
              <input type="hidden" name="entry_id" value="<?= (int)$e['id'] ?>">
              <button type="submit" class="icon-pill w-7 h-7 text-xs hover:bg-rose-500/20">🗑️</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
