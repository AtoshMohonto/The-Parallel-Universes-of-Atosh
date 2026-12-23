<?php
/**
 * Admin Control Panel (অ্যাডমিন কন্ট্রোল প্যানেল)
 * Central hub to control Universes, Public/Private visibility, Users,
 * Site Settings, and Safe v2 Database Migration.
 */

require_admin(false);
$pdo = get_db();
require_once APP_ROOT . '/includes/migrations.php';
require_once APP_ROOT . '/includes/security.php';

$lang = current_lang();
$me = current_user();
$myId = (int)($me['id'] ?? 0);
$tab = (string)($_GET['tab'] ?? 'universes');
if (!in_array($tab, ['universes', 'universe_editor', 'cleanup', 'users', 'settings', 'audit', 'system'], true)) {
    $tab = 'universes';
}

// -------------------------------------------------------------------------
// HANDLE ADMIN POST ACTIONS
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string)($_POST['admin_action'] ?? '');

    if ($action === 'run_v2_migration') {
        try {
            $logs = run_v2_migration($pdo);
            log_activity($pdo, 'db_upgrade_v3', 'Executed safe upgrade (' . count($logs) . ' steps)');
            set_flash('success', 'v3.0.0 ডাটাবেস আপগ্রেড সফল হয়েছে! (' . count($logs) . ' ধাপ সম্পন্ন)');
        } catch (Throwable $e) {
            set_flash('error', 'Migration failed: ' . $e->getMessage());
        }
        redirect(route_url('admin', ['tab' => $tab]));
    }

    if ($action === 'export_backup') {
        $backup = [
            'app'         => APP_NAME_EN,
            'version'     => APP_VERSION,
            'exported_at' => date('c'),
            'tables'      => [],
        ];
        $tablesToExport = [
            'universes', 'roadmap_steps', 'equipment_items', 'obstacles', 'app_features',
            'inspirations', 'site_settings', 'universe_posts', 'universe_media', 'plans',
            'gita_students', 'gita_attendance', 'gita_lessons', 'gita_expenses',
            'finance_transactions', 'schema_migrations',
        ];
        foreach ($tablesToExport as $tbl) {
            if (has_db_table($pdo, $tbl)) {
                $backup['tables'][$tbl] = $pdo->query("SELECT * FROM `{$tbl}`")->fetchAll();
            }
        }
        log_activity($pdo, 'backup_export', 'Downloaded full JSON backup');
        $fname = 'atosh_universes_backup_' . date('Ymd_His') . '.json';
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'save_universe_full') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        if ($uid > 0) {
            $titleBn = trim((string)($_POST['title_bn'] ?? ''));
            $titleEn = trim((string)($_POST['title_en'] ?? ''));
            $icon = trim((string)($_POST['icon'] ?? '🪐')) ?: '🪐';
            $category = trim((string)($_POST['category'] ?? 'General'));
            $uType = array_key_exists($_POST['universe_type'] ?? '', get_universe_types_list()) ? $_POST['universe_type'] : 'active_career';
            $status = in_array($_POST['status'] ?? '', get_all_universe_statuses(), true) ? $_POST['status'] : 'exploring';
            $vis = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
            $clusterId = (int)($_POST['cluster_id'] ?? 0);
            $clusterVal = $clusterId > 0 ? $clusterId : null;
            $budget = max(0, (float)($_POST['target_budget'] ?? 0));
            $savings = max(0, (float)($_POST['allocated_savings'] ?? 0));
            $income = max(0, (float)($_POST['livelihood_monthly_income'] ?? 0));
            $cost = max(0, (float)($_POST['monthly_running_cost'] ?? 0));
            $demandLvl = in_array($_POST['demand_level'] ?? '', ['high', 'medium', 'low'], true) ? $_POST['demand_level'] : 'medium';
            $demandAmt = max(0, (float)($_POST['monthly_demand_amount'] ?? 0));
            $desc = trim((string)($_POST['description'] ?? ''));
            $life = trim((string)($_POST['lifestyle_notes'] ?? ''));
            $isDemo = !empty($_POST['is_demo']) ? 1 : 0;

            if (has_universe_column($pdo, 'demand_level')) {
                $pdo->prepare(
                    'UPDATE universes SET
                        title_bn = ?, title_en = ?, icon = ?, category = ?, universe_type = ?, status = ?, visibility = ?,
                        target_budget = ?, allocated_savings = ?, livelihood_monthly_income = ?, monthly_running_cost = ?,
                        demand_level = ?, monthly_demand_amount = ?, description = ?, lifestyle_notes = ?, is_demo = ?
                     WHERE id = ?'
                )->execute([
                    $titleBn, $titleEn, $icon, $category, $uType, $status, $vis,
                    $budget, $savings, $income, $cost, $demandLvl, $demandAmt, $desc, $life, $isDemo, $uid
                ]);
            }
            if (has_universe_column($pdo, 'cluster_id') && array_key_exists('cluster_id', $_POST)) {
                $pdo->prepare('UPDATE universes SET cluster_id = ? WHERE id = ?')->execute([$clusterVal, $uid]);
            }
            if (has_universe_column($pdo, 'ended_at')) {
                if (is_ended_universe($status)) {
                    $pdo->prepare('UPDATE universes SET ended_at = COALESCE(ended_at, NOW()) WHERE id = ?')->execute([$uid]);
                } else {
                    $pdo->prepare('UPDATE universes SET ended_at = NULL WHERE id = ?')->execute([$uid]);
                }
            }
            recalculate_universe_progress($pdo, $uid);
            log_activity($pdo, 'universe_edit_admin', "Edited universe #{$uid} ({$titleEn})");
            set_flash('success', "ইউনিভার্স #{$uid}-এর সব তথ্য ও বাজেট সেভ হয়েছে! ✅");
        }
        redirect(route_url('admin', ['tab' => 'universe_editor', 'id' => $uid]));
    }

    if ($action === 'delete_child_row') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $table = (string)($_POST['table'] ?? '');
        $rowId = (int)($_POST['row_id'] ?? 0);
        if (in_array($table, ['roadmap_steps', 'equipment_items', 'obstacles'], true) && $rowId > 0 && $uid > 0) {
            $pdo->prepare("DELETE FROM `{$table}` WHERE id = ? AND universe_id = ?")->execute([$rowId, $uid]);
            recalculate_universe_progress($pdo, $uid);
            set_flash('info', 'আইটেমটি মুছে ফেলা হয়েছে।');
        }
        redirect(route_url('admin', ['tab' => 'universe_editor', 'id' => $uid]));
    }

    if ($action === 'bulk_delete_universes') {
        $confirm = trim((string)($_POST['confirm_word'] ?? ''));
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['universe_ids'] ?? [])), fn($v) => $v > 0));
        if ($confirm !== 'DELETE') {
            set_flash('error', 'মুছে ফেলার জন্য কনফার্মেশন বক্সে সঠিকভাবে DELETE লিখুন।');
        } elseif (empty($ids)) {
            set_flash('warning', 'কোনো ইউনিভার্স নির্বাচন করা হয়নি।');
        } else {
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("DELETE FROM universes WHERE id IN ({$ph})");
            $stmt->execute($ids);
            $cnt = $stmt->rowCount();
            log_activity($pdo, 'bulk_delete', "Deleted {$cnt} universes: " . implode(',', $ids));
            set_flash('success', "{$cnt}টি ডামি/নির্বাচিত ইউনিভার্স স্থায়ীভাবে মুছে ফেলা হয়েছে।");
        }
        redirect(route_url('admin', ['tab' => 'cleanup']));
    }

    if ($action === 'create_user') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? 'viewer') === 'admin' ? 'admin' : 'viewer';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            set_flash('error', 'সঠিক নাম, ইমেইল ও কমপক্ষে ৬ অক্ষরের পাসওয়ার্ড দিন।');
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
                set_flash('success', "নতুন ইউজার তৈরি হয়েছে: {$email}");
            } catch (PDOException $e) {
                set_flash('error', 'এই ইমেইলটি আগে থেকেই আছে বা ডাটাবেস ত্রুটি হয়েছে।');
            }
        }
        redirect(route_url('admin', ['tab' => 'users']));
    }

    if ($action === 'update_user_role') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $role = ($_POST['role'] ?? 'viewer') === 'admin' ? 'admin' : 'viewer';
        if ($uid === $myId && $role !== 'admin') {
            set_flash('warning', 'নিজের Admin রোল পরিবর্তন করা যাবে না।');
        } elseif ($uid > 0) {
            $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $uid]);
            set_flash('success', 'ইউজারের রোল আপডেট হয়েছে।');
        }
        redirect(route_url('admin', ['tab' => 'users']));
    }

    if ($action === 'reset_user_password') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $newPass = (string)($_POST['new_password'] ?? '');
        if ($uid <= 0 || strlen($newPass) < 6) {
            set_flash('error', 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($newPass, PASSWORD_DEFAULT), $uid]);
            set_flash('success', 'পাসওয়ার্ড সফলভাবে রিসেট হয়েছে।');
        }
        redirect(route_url('admin', ['tab' => 'users']));
    }

    if ($action === 'delete_user') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid === $myId) {
            set_flash('warning', 'নিজের লগইন করা অ্যাকাউন্ট মুছে ফেলা যাবে না।');
        } elseif ($uid > 0) {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
            set_flash('info', 'ইউজার অ্যাকাউন্ট মুছে ফেলা হয়েছে।');
        }
        redirect(route_url('admin', ['tab' => 'users']));
    }

    if ($action === 'save_settings') {
        if (!has_db_table($pdo, 'site_settings')) {
            set_flash('warning', 'সেটিংস সংরক্ষণ করতে আগে v2 ডাটাবেস আপগ্রেড চালান।');
            redirect(route_url('admin', ['tab' => 'settings']));
        }
        $allowedKeys = [
            'site_name_bn'        => trim((string)($_POST['site_name_bn'] ?? APP_NAME_BN)),
            'site_name_en'        => trim((string)($_POST['site_name_en'] ?? APP_NAME_EN)),
            'owner_tagline_bn'    => trim((string)($_POST['owner_tagline_bn'] ?? '')),
            'owner_tagline_en'    => trim((string)($_POST['owner_tagline_en'] ?? '')),
            'fb_group_url'        => safe_url($_POST['fb_group_url'] ?? '') ?? '',
            'youtube_channel_url' => safe_url($_POST['youtube_channel_url'] ?? '') ?? '',
            'default_visibility'  => ($_POST['default_visibility'] ?? 'public') === 'private' ? 'private' : 'public',
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($allowedKeys as $k => $v) {
            $stmt->execute([$k, $v]);
        }
        set_flash('success', 'সাইট সেটিংস সংরক্ষিত হয়েছে! / Site settings saved!');
        redirect(route_url('admin', ['tab' => 'settings']));
    }
}

// -------------------------------------------------------------------------
// FETCH ADMIN DATA
// -------------------------------------------------------------------------
$migStatus = v2_migration_status($pdo);
$allUniverses = fetch_all_universes_with_stats($pdo, true);
$users = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY FIELD(role, "admin", "viewer"), id ASC')->fetchAll();
$settings = get_site_settings($pdo);

$totalUniv = count($allUniverses);
$publicCount = 0;
$privateCount = 0;
$typeCounts = array_fill_keys(array_keys(get_universe_types_list()), 0);
$totalBudget = 0.0;
$totalSavings = 0.0;
$totalPosts = 0;
$totalMedia = 0;

foreach ($allUniverses as $u) {
    if (($u['visibility'] ?? 'public') === 'private') {
        $privateCount++;
    } else {
        $publicCount++;
    }
    $t = (string)($u['universe_type'] ?? 'active_career');
    if (isset($typeCounts[$t])) {
        $typeCounts[$t]++;
    }
    $totalBudget += (float)$u['total_budget'];
    $totalSavings += (float)$u['allocated_savings'];
    $totalPosts += (int)($u['posts_total'] ?? 0);
    $totalMedia += (int)($u['media_total'] ?? 0);
}

$totalPlans = 0;
if (has_db_table($pdo, 'plans')) {
    $totalPlans = (int)$pdo->query('SELECT COUNT(*) FROM plans')->fetchColumn();
}

$pageTitle = 'Admin Control Panel';
$activeRoute = 'admin';
require APP_ROOT . '/includes/header.php';
?>

<!-- Admin Header -->
<section class="glass-card rounded-3xl p-6 mb-6">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full glass-subtle text-xs font-semibold mb-2">
        <span>👑</span>
        <span data-bn="মাস্টার অ্যাডমিন কন্ট্রোল রুম" data-en="Master Admin Control Room">
          <?= $lang === 'en' ? 'Master Admin Control Room' : 'মাস্টার অ্যাডমিন কন্ট্রোল রুম' ?>
        </span>
        <?php if ($migStatus['complete']): ?>
          <span class="glass-badge badge-emerald">v2.0.0</span>
        <?php else: ?>
          <span class="glass-badge badge-amber">Upgrade Ready</span>
        <?php endif; ?>
      </div>
      <h1 class="text-2xl sm:text-3xl font-display font-bold">
        <span class="gradient-text" data-bn="অ্যাডমিন প্যানেল" data-en="Admin Control Panel">
          <?= $lang === 'en' ? 'Admin Control Panel' : 'অ্যাডমিন প্যানেল' ?>
        </span>
      </h1>
      <p class="text-xs sm:text-sm muted-text mt-1"
         data-bn="সব ইউনিভার্স, প্রাইভেসি (Public/Private), ইউজার, সাইট সেটিংস ও ডাটাবেস মাইগ্রেশন এখান থেকে নিয়ন্ত্রণ করুন।"
         data-en="Control all universes, Public/Private visibility, users, site settings, and v2 database migrations from one hub.">
        <?= $lang === 'en'
            ? 'Control all universes, Public/Private visibility, users, site settings, and v2 database migrations from one hub.'
            : 'সব ইউনিভার্স, প্রাইভেসি (Public/Private), ইউজার, সাইট সেটিংস ও ডাটাবেস মাইগ্রেশন এখান থেকে নিয়ন্ত্রণ করুন।' ?>
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <a href="<?= e(route_url('universe_create')) ?>" class="btn-primary px-4 py-2 text-xs sm:text-sm">
        <span>🪐</span>
        <span data-bn="+ নতুন ইউনিভার্স" data-en="+ New Universe"><?= $lang === 'en' ? '+ New Universe' : '+ নতুন ইউনিভার্স' ?></span>
      </a>
      <button type="button" onclick="openQuickSparkModal()" class="btn-glass px-4 py-2 text-xs sm:text-sm">
        <span>✨</span>
        <span data-bn="দ্রুত আইডিয়া স্পার্ক" data-en="Quick Spark"><?= $lang === 'en' ? 'Quick Spark' : 'দ্রুত আইডিয়া স্পার্ক' ?></span>
      </button>
      <a href="<?= e(route_url('dashboard')) ?>" class="btn-glass px-3.5 py-2 text-xs sm:text-sm">
        ← <span data-bn="ড্যাশবোর্ড" data-en="Dashboard"><?= $lang === 'en' ? 'Dashboard' : 'ড্যাশবোর্ড' ?></span>
      </a>
    </div>
  </div>
</section>

<!-- One-Click v2 Migration Banner (only if incomplete) -->
<?php if (!$migStatus['complete']): ?>
  <section class="glass-card rounded-2xl p-4 sm:p-5 mb-6 border border-amber-400/40 bg-amber-500/10">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="text-xs sm:text-sm space-y-1">
        <div class="font-bold text-amber-300 flex items-center gap-2">
          <span>⚡</span>
          <span>v2 ডাটাবেস আপগ্রেড প্রস্তুত (নিরাপদ — আগের কোনো ডেটা মুছবে না)</span>
        </div>
        <p class="text-amber-100/80">
          বাকি আছে:
          <?php if (!empty($migStatus['missing_cols'])): ?>
            নতুন কলাম (<?= e(implode(', ', $migStatus['missing_cols'])) ?>) ·
          <?php endif; ?>
          <?php if (!empty($migStatus['missing_tables'])): ?>
            নতুন টেবিল (<?= e(implode(', ', $migStatus['missing_tables'])) ?>) ·
          <?php endif; ?>
          <?php if (!empty($migStatus['missing_seeds'])): ?>
            <?= count($migStatus['missing_seeds']) ?>টি নতুন ইউনিভার্স (ID: <?= e(implode(', ', $migStatus['missing_seeds'])) ?>)
          <?php endif; ?>
        </p>
      </div>
      <form method="post" class="shrink-0">
        <?= csrf_field() ?>
        <input type="hidden" name="admin_action" value="run_v2_migration">
        <button type="submit" class="btn-primary px-5 py-2.5 text-xs sm:text-sm whitespace-nowrap">
          🚀 Run v2 Upgrade Now
        </button>
      </form>
    </div>
  </section>
<?php endif; ?>

<!-- Admin KPI Row -->
<section class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-6 gap-3.5 mb-6">
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex justify-between"><span>মোট ইউনিভার্স</span><span>🪐</span></div>
    <div class="text-2xl font-display font-bold mt-1"><?= $totalUniv ?></div>
    <div class="text-[11px] muted-text mt-0.5">Public <?= $publicCount ?> · Private <?= $privateCount ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex justify-between"><span>প্রাইভেট লক</span><span>🔒</span></div>
    <div class="text-2xl font-display font-bold mt-1 text-rose-400"><?= $privateCount ?></div>
    <div class="text-[11px] muted-text mt-0.5">শুধু Admin দেখবে</div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex justify-between"><span>মোট বাজেট</span><span>📊</span></div>
    <div class="text-xl font-display font-bold mt-1"><?= e(format_bdt($totalBudget)) ?></div>
    <div class="text-[11px] text-emerald-400 mt-0.5">সঞ্চয়: <?= e(format_bdt($totalSavings)) ?></div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex justify-between"><span>ইউজার</span><span>👥</span></div>
    <div class="text-2xl font-display font-bold mt-1 text-indigo-400"><?= count($users) ?></div>
    <div class="text-[11px] muted-text mt-0.5">Admin &amp; Viewer</div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex justify-between"><span>পোস্ট / মিডিয়া</span><span>🎞️</span></div>
    <div class="text-2xl font-display font-bold mt-1 text-cyan-400"><?= $totalPosts ?> / <?= $totalMedia ?></div>
    <div class="text-[11px] muted-text mt-0.5">Phase 2 Ready</div>
  </div>
  <div class="glass-card rounded-2xl p-4">
    <div class="text-xs muted-text flex justify-between"><span>প্ল্যান এন্ট্রি</span><span>🗓️</span></div>
    <div class="text-2xl font-display font-bold mt-1 text-amber-400"><?= $totalPlans ?></div>
    <div class="text-[11px] muted-text mt-0.5">Y / M / W Ready</div>
  </div>
</section>

<!-- Default Password Security Warning -->
<?php if (is_using_default_admin_password($pdo)): ?>
  <section class="glass-card rounded-2xl p-4 mb-5 border border-rose-400/50 bg-rose-500/10 text-xs sm:text-sm text-rose-200 flex flex-wrap items-center justify-between gap-3">
    <span>🚨 <strong>সিকিউরিটি সতর্কতা:</strong> আপনি এখনো ডিফল্ট অ্যাডমিন পাসওয়ার্ড (<code>Atosh@2026</code>) ব্যবহার করছেন! Hostinger-এ লাইভ করার আগে <strong>Users &amp; Access</strong> ট্যাব থেকে অবশ্যই পরিবর্তন করুন।</span>
    <a href="<?= e(route_url('admin', ['tab' => 'users'])) ?>" class="btn-danger px-4 py-1.5 text-xs shrink-0">পাসওয়ার্ড পরিবর্তন করুন →</a>
  </section>
<?php endif; ?>

<!-- Tabs -->
<div class="flex items-center gap-2 overflow-x-auto pb-2 mb-5">
  <?php
  $tabs = [
      'universes'       => ['icon' => '🪐', 'bn' => 'ইউনিভার্স কন্ট্রোল',  'en' => 'Universes'],
      'universe_editor' => ['icon' => '✏️', 'bn' => 'প্রতি-ইউনিভার্স এডিটর', 'en' => 'Full Editor'],
      'cleanup'         => ['icon' => '🧹', 'bn' => 'ডামি ক্লিনআপ ও ব্যাকআপ', 'en' => 'Cleanup & Backup'],
      'users'           => ['icon' => '👥', 'bn' => 'ইউজার ও অ্যাক্সেস',   'en' => 'Users & Access'],
      'settings'        => ['icon' => '⚙️', 'bn' => 'সাইট সেটিংস',        'en' => 'Site Settings'],
      'audit'           => ['icon' => '🛡️', 'bn' => 'সিকিউরিটি অডিট লগ',   'en' => 'Audit Log'],
      'system'          => ['icon' => '🩺', 'bn' => 'সিস্টেম ও মাইগ্রেশন',  'en' => 'System & DB'],
  ];
  foreach ($tabs as $tk => $tm):
      $active = ($tab === $tk);
  ?>
    <a href="<?= e(route_url('admin', ['tab' => $tk])) ?>"
       class="tab-btn <?= $active ? 'active' : '' ?> whitespace-nowrap">
      <span><?= $tm['icon'] ?></span>
      <span data-bn="<?= e($tm['bn']) ?>" data-en="<?= e($tm['en']) ?>">
        <?= e($lang === 'en' ? $tm['en'] : $tm['bn']) ?>
      </span>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'universe_editor'): ?>
  <?php require APP_ROOT . '/modules/admin/universe_editor.php'; ?>
<?php elseif ($tab === 'cleanup'): ?>
  <?php require APP_ROOT . '/modules/admin/cleanup_backup.php'; ?>
<?php elseif ($tab === 'audit'): ?>
  <div class="glass-card rounded-2xl overflow-hidden">
    <div class="p-4 border-b border-white/10 font-display font-bold flex items-center justify-between">
      <span>🛡️ সাম্প্রতিক সিকিউরিটি ও অ্যাডমিন অ্যাক্টিভিটি লগ</span>
      <span class="text-xs muted-text">সর্বশেষ ৫০টি ইভেন্ট</span>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-xs sm:text-sm text-left">
        <thead class="text-xs uppercase muted-text border-b border-white/10 bg-white/5">
          <tr>
            <th class="py-2.5 px-4">সময়</th>
            <th class="py-2.5 px-4">অ্যাকশন</th>
            <th class="py-2.5 px-4">ইউজার</th>
            <th class="py-2.5 px-4">বিস্তারিত</th>
            <th class="py-2.5 px-4">IP</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/10">
          <?php
          $auditRows = has_db_table($pdo, 'activity_logs')
              ? $pdo->query('SELECT * FROM activity_logs ORDER BY id DESC LIMIT 50')->fetchAll()
              : [];
          if (empty($auditRows)): ?>
            <tr><td colspan="5" class="py-8 text-center muted-text">এখনো কোনো লগ রেকর্ড হয়নি।</td></tr>
          <?php endif;
          foreach ($auditRows as $lr): ?>
            <tr class="hover:bg-white/5">
              <td class="py-2.5 px-4 font-mono text-[11px] whitespace-nowrap"><?= e($lr['created_at']) ?></td>
              <td class="py-2.5 px-4"><span class="glass-badge badge-cyan"><?= e($lr['action']) ?></span></td>
              <td class="py-2.5 px-4 text-xs"><?= e($lr['user_email'] ?: 'Guest') ?></td>
              <td class="py-2.5 px-4 text-xs secondary-text"><?= e($lr['details']) ?></td>
              <td class="py-2.5 px-4 font-mono text-[11px] muted-text"><?= e($lr['ip_address']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php elseif ($tab === 'universes'): ?>
  <!-- Quick Type Summary Chips -->
  <div class="flex flex-wrap gap-2 mb-4 text-xs">
    <?php foreach (get_universe_types_list() as $tk => $tm): ?>
      <button type="button"
              onclick="filterAdminByType('<?= e($tk) ?>')"
              class="glass-subtle rounded-full px-3 py-1.5 hover:border-cyan-400/50 transition">
        <?= $tm['icon'] ?> <?= e($lang === 'en' ? $tm['en'] : $tm['bn']) ?>:
        <strong class="ml-1"><?= (int)($typeCounts[$tk] ?? 0) ?></strong>
      </button>
    <?php endforeach; ?>
    <button type="button" onclick="resetAdminFilters()" class="glass-subtle rounded-full px-3 py-1.5 text-cyan-300">
      ↻ সব দেখান
    </button>
  </div>

  <!-- Filter Controls -->
  <div class="glass-card rounded-2xl p-4 mb-5 grid grid-cols-1 sm:grid-cols-4 gap-3">
    <input type="search" id="admin-univ-search" class="form-input text-sm" placeholder="নাম বা ক্যাটাগরি খুঁজুন...">
    <select id="admin-univ-type" class="form-input text-sm">
      <option value="">সব ধরন (All Types)</option>
      <?php foreach (get_universe_types_list() as $tk => $tm): ?>
        <option value="<?= e($tk) ?>"><?= e($tm['icon'] . ' ' . $tm['en']) ?></option>
      <?php endforeach; ?>
    </select>
    <select id="admin-univ-vis" class="form-input text-sm">
      <option value="">সব ভিজিবিলিটি</option>
      <option value="public">🌐 Public</option>
      <option value="private">🔒 Private</option>
    </select>
    <select id="admin-univ-status" class="form-input text-sm">
      <option value="">সব স্ট্যাটাস</option>
      <option value="active">Active</option>
      <option value="exploring">Exploring</option>
      <option value="paused">Paused</option>
      <option value="completed">Completed</option>
    </select>
  </div>

  <!-- Universes Management Table -->
  <div class="glass-card rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead class="text-xs uppercase muted-text border-b border-white/10 bg-white/5">
          <tr>
            <th class="py-3 px-4">ID</th>
            <th class="py-3 px-4">ইউনিভার্স</th>
            <th class="py-3 px-4">ধরন</th>
            <th class="py-3 px-4">ভিজিবিলিটি</th>
            <th class="py-3 px-4">স্ট্যাটাস</th>
            <th class="py-3 px-4">অগ্রগতি</th>
            <th class="py-3 px-4">বাজেট / সঞ্চয়</th>
            <th class="py-3 px-4 text-right">অ্যাকশন</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-white/10">
          <?php foreach ($allUniverses as $u):
              $uid = (int)$u['id'];
              $vis = (string)($u['visibility'] ?? 'public');
              $type = (string)($u['universe_type'] ?? 'active_career');
              $period = format_period_range($u['start_date'] ?? null, $u['end_date'] ?? null);
              $hay = strtolower($u['title_bn'] . ' ' . $u['title_en'] . ' ' . $u['category'] . ' ' . $type);
          ?>
            <tr class="hover:bg-white/5 transition-colors"
                data-admin-univ-row
                data-search="<?= e($hay) ?>"
                data-type="<?= e($type) ?>"
                data-visibility="<?= e($vis) ?>"
                data-status="<?= e($u['status']) ?>">
              <td class="py-3 px-4 muted-text text-xs font-mono">#<?= $uid ?></td>
              <td class="py-3 px-4">
                <div class="flex items-center gap-2.5 min-w-[200px]">
                  <span class="text-xl"><?= e($u['icon']) ?></span>
                  <div>
                    <a href="<?= e(route_url('universe_view', ['id' => $uid])) ?>" class="font-semibold hover:text-cyan-400 transition block">
                      <?= e(universe_title($u, $lang)) ?>
                    </a>
                    <div class="text-[11px] muted-text">
                      <?= e($u['category']) ?>
                      <?php if ($period !== ''): ?>
                        · <span class="text-cyan-400/90"><?= e($period) ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-4 whitespace-nowrap"><?= render_type_badge($type) ?></td>
              <td class="py-3 px-4 whitespace-nowrap">
                <?php if (has_universe_column($pdo, 'visibility')): ?>
                  <button type="button"
                          onclick="toggleUniverseVisibility(this, <?= $uid ?>)"
                          class="glass-badge <?= $vis === 'private' ? 'badge-rose' : 'badge-emerald' ?> cursor-pointer hover:brightness-110 transition"
                          title="Click to toggle Public / Private"
                          data-bn="<?= $vis === 'private' ? '🔒 প্রাইভেট' : '🌐 পাবলিক' ?>"
                          data-en="<?= $vis === 'private' ? '🔒 Private' : '🌐 Public' ?>">
                    <?= $vis === 'private' ? ($lang === 'en' ? '🔒 Private' : '🔒 প্রাইভেট') : ($lang === 'en' ? '🌐 Public' : '🌐 পাবলিক') ?>
                  </button>
                <?php else: ?>
                  <span class="text-xs muted-text">Upgrade DB</span>
                <?php endif; ?>
              </td>
              <td class="py-3 px-4 whitespace-nowrap">
                <select onchange="updateUniverseStatus(this, <?= $uid ?>)"
                        class="form-input text-xs py-1 px-2 w-auto min-w-[130px]">
                  <?php foreach (get_all_universe_statuses() as $sk): ?>
                    <option value="<?= $sk ?>" <?= $u['status'] === $sk ? 'selected' : '' ?>><?= e(status_badge_meta($sk)['en']) ?></option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td class="py-3 px-4 whitespace-nowrap">
                <div class="w-24">
                  <div class="text-[11px] font-bold text-indigo-400 mb-1"><?= (int)$u['progress_percent'] ?>%</div>
                  <div class="progress-track h-1.5">
                    <div class="progress-fill" style="width: <?= (int)$u['progress_percent'] ?>%;"></div>
                  </div>
                </div>
              </td>
              <td class="py-3 px-4 whitespace-nowrap text-xs">
                <div class="font-semibold"><?= e(format_bdt($u['total_budget'])) ?></div>
                <div class="text-emerald-400"><?= e(format_bdt($u['allocated_savings'])) ?></div>
              </td>
              <td class="py-3 px-4 whitespace-nowrap text-right">
                <div class="inline-flex items-center gap-1.5">
                  <a href="<?= e(route_url('universe_view', ['id' => $uid])) ?>" class="icon-pill w-8 h-8 text-xs" title="Open Workspace">👁️</a>
                  <a href="<?= e(route_url('admin', ['tab' => 'universe_editor', 'id' => $uid])) ?>" class="icon-pill w-8 h-8 text-xs" title="Full Content & Budget Editor">✏️</a>
                  <a href="<?= e(route_url('invoice', ['universe_id' => $uid])) ?>" class="icon-pill w-8 h-8 text-xs" title="Blueprint / PDF">🖨️</a>
                  <form method="post" action="<?= e(route_url('universe_delete')) ?>" class="inline"
                        onsubmit="return confirm('এই ইউনিভার্সটি ও এর সব ডেটা স্থায়ীভাবে মুছে ফেলবেন?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $uid ?>">
                    <button type="submit" class="icon-pill w-8 h-8 text-xs hover:bg-rose-500/20" title="Delete">🗑️</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    (function () {
      const sInput = document.getElementById('admin-univ-search');
      const tSel = document.getElementById('admin-univ-type');
      const vSel = document.getElementById('admin-univ-vis');
      const stSel = document.getElementById('admin-univ-status');
      const rows = document.querySelectorAll('[data-admin-univ-row]');

      function apply() {
        const q = (sInput.value || '').trim().toLowerCase();
        const t = tSel.value;
        const v = vSel.value;
        const st = stSel.value;
        rows.forEach((row) => {
          const okQ = !q || (row.dataset.search || '').includes(q);
          const okT = !t || row.dataset.type === t;
          const okV = !v || row.dataset.visibility === v;
          const okS = !st || row.dataset.status === st;
          row.classList.toggle('hidden', !(okQ && okT && okV && okS));
        });
      }

      [sInput, tSel, vSel, stSel].forEach((el) => el && el.addEventListener('input', apply));
      [tSel, vSel, stSel].forEach((el) => el && el.addEventListener('change', apply));

      window.filterAdminByType = function (type) {
        tSel.value = type;
        apply();
      };
      window.resetAdminFilters = function () {
        sInput.value = '';
        tSel.value = '';
        vSel.value = '';
        stSel.value = '';
        apply();
      };
    })();
  </script>

<?php elseif ($tab === 'users'): ?>
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Create User Form -->
    <div class="glass-card rounded-2xl p-5">
      <h2 class="font-display font-bold text-lg mb-4 flex items-center gap-2">
        <span>➕</span>
        <span>নতুন ইউজার তৈরি</span>
      </h2>
      <form method="post" class="space-y-3.5">
        <?= csrf_field() ?>
        <input type="hidden" name="admin_action" value="create_user">
        <div>
          <label class="form-label">নাম</label>
          <input type="text" name="name" required class="form-input" placeholder="e.g. Atosh Editor">
        </div>
        <div>
          <label class="form-label">ইমেইল</label>
          <input type="email" name="email" required class="form-input" placeholder="user@atosh.universe">
        </div>
        <div>
          <label class="form-label">পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর)</label>
          <input type="password" name="password" required minlength="6" class="form-input">
        </div>
        <div>
          <label class="form-label">রোল</label>
          <select name="role" class="form-input">
            <option value="viewer">👁️ Viewer (Read-only Public)</option>
            <option value="admin">👑 Admin (Full Control)</option>
          </select>
        </div>
        <button type="submit" class="btn-primary w-full py-2.5 text-sm">ইউজার যোগ করুন</button>
      </form>
    </div>

    <!-- Users List -->
    <div class="glass-card rounded-2xl overflow-hidden lg:col-span-2">
      <div class="p-4 border-b border-white/10 font-display font-bold">
        👥 নিবন্ধিত ইউজারসমূহ (<?= count($users) ?>)
      </div>
      <div class="divide-y divide-white/10">
        <?php foreach ($users as $usr):
            $usrId = (int)$usr['id'];
            $isMe = ($usrId === $myId);
        ?>
          <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <div class="font-semibold flex items-center gap-2">
                <span><?= e($usr['name']) ?></span>
                <?php if ($isMe): ?>
                  <span class="glass-badge badge-cyan">You</span>
                <?php endif; ?>
                <span class="glass-badge <?= $usr['role'] === 'admin' ? 'badge-indigo' : 'badge-slate' ?>">
                  <?= $usr['role'] === 'admin' ? '👑 Admin' : '👁️ Viewer' ?>
                </span>
              </div>
              <div class="text-xs muted-text mt-0.5"><?= e($usr['email']) ?> · Joined <?= e(format_date_nice($usr['created_at'])) ?></div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <?php if (!$isMe): ?>
                <form method="post" class="inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="admin_action" value="update_user_role">
                  <input type="hidden" name="user_id" value="<?= $usrId ?>">
                  <input type="hidden" name="role" value="<?= $usr['role'] === 'admin' ? 'viewer' : 'admin' ?>">
                  <button type="submit" class="btn-glass px-3 py-1.5 text-xs">
                    <?= $usr['role'] === 'admin' ? 'Make Viewer' : 'Make Admin' ?>
                  </button>
                </form>
              <?php endif; ?>

              <form method="post" class="inline-flex items-center gap-1">
                <?= csrf_field() ?>
                <input type="hidden" name="admin_action" value="reset_user_password">
                <input type="hidden" name="user_id" value="<?= $usrId ?>">
                <input type="password" name="new_password" minlength="6" required placeholder="নতুন পাসওয়ার্ড"
                       class="form-input text-xs py-1 px-2 w-28">
                <button type="submit" class="btn-glass px-2.5 py-1 text-xs">রিসেট</button>
              </form>

              <?php if (!$isMe): ?>
                <form method="post" class="inline" onsubmit="return confirm('এই ইউজারটি মুছে ফেলবেন?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="admin_action" value="delete_user">
                  <input type="hidden" name="user_id" value="<?= $usrId ?>">
                  <button type="submit" class="btn-danger px-2.5 py-1 text-xs">🗑️</button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

<?php elseif ($tab === 'settings'): ?>
  <form method="post" class="glass-card rounded-2xl p-6 max-w-3xl space-y-5">
    <?= csrf_field() ?>
    <input type="hidden" name="admin_action" value="save_settings">
    <h2 class="font-display font-bold text-lg">⚙️ গ্লোবাল সাইট সেটিংস</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="form-label">সাইটের নাম (বাংলা)</label>
        <input type="text" name="site_name_bn" class="form-input" value="<?= e($settings['site_name_bn'] ?? APP_NAME_BN) ?>">
      </div>
      <div>
        <label class="form-label">Site Name (English)</label>
        <input type="text" name="site_name_en" class="form-input" value="<?= e($settings['site_name_en'] ?? APP_NAME_EN) ?>">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="form-label">ট্যাগলাইন (বাংলা)</label>
        <input type="text" name="owner_tagline_bn" class="form-input" value="<?= e($settings['owner_tagline_bn'] ?? '') ?>">
      </div>
      <div>
        <label class="form-label">Tagline (English)</label>
        <input type="text" name="owner_tagline_en" class="form-input" value="<?= e($settings['owner_tagline_en'] ?? '') ?>">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="form-label">Facebook Group URL</label>
        <input type="url" name="fb_group_url" class="form-input" value="<?= e($settings['fb_group_url'] ?? '') ?>" placeholder="https://www.facebook.com/groups/...">
      </div>
      <div>
        <label class="form-label">Main YouTube Channel URL</label>
        <input type="url" name="youtube_channel_url" class="form-input" value="<?= e($settings['youtube_channel_url'] ?? '') ?>" placeholder="https://www.youtube.com/@...">
      </div>
    </div>

    <div class="max-w-xs">
      <label class="form-label">নতুন ইউনিভার্সের ডিফল্ট ভিজিবিলিটি</label>
      <select name="default_visibility" class="form-input">
        <option value="public" <?= ($settings['default_visibility'] ?? 'public') === 'public' ? 'selected' : '' ?>>🌐 Public</option>
        <option value="private" <?= ($settings['default_visibility'] ?? 'public') === 'private' ? 'selected' : '' ?>>🔒 Private (Admin Only)</option>
      </select>
    </div>

    <div class="pt-2">
      <button type="submit" class="btn-primary px-6 py-2.5 text-sm">💾 সেটিংস সেভ করুন</button>
    </div>
  </form>

<?php else: ?>
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="glass-card rounded-2xl p-6 space-y-4">
      <h2 class="font-display font-bold text-lg">🩺 ডাটাবেস ও সিস্টেম স্ট্যাটাস</h2>
      <div class="grid grid-cols-2 gap-3 text-xs">
        <div class="glass-subtle rounded-xl p-3">
          <div class="muted-text">PHP Version</div>
          <div class="font-bold mt-0.5"><?= e(PHP_VERSION) ?></div>
        </div>
        <div class="glass-subtle rounded-xl p-3">
          <div class="muted-text">Database</div>
          <div class="font-bold mt-0.5 truncate"><?= e(DB_NAME) ?></div>
        </div>
        <div class="glass-subtle rounded-xl p-3">
          <div class="muted-text">Schema Version</div>
          <div class="font-bold mt-0.5 <?= $migStatus['complete'] ? 'text-emerald-400' : 'text-amber-400' ?>">
            <?= e($migStatus['schema_version']) ?>
          </div>
        </div>
        <div class="glass-subtle rounded-xl p-3">
          <div class="muted-text">Environment</div>
          <div class="font-bold mt-0.5 uppercase"><?= e(APP_ENV) ?></div>
        </div>
      </div>

      <div class="text-xs space-y-1.5 pt-1">
        <div>Missing columns: <strong><?= empty($migStatus['missing_cols']) ? 'None ✅' : e(implode(', ', $migStatus['missing_cols'])) ?></strong></div>
        <div>Missing tables: <strong><?= empty($migStatus['missing_tables']) ? 'None ✅' : e(implode(', ', $migStatus['missing_tables'])) ?></strong></div>
        <div>Missing seed universes (16–22): <strong><?= empty($migStatus['missing_seeds']) ? 'None ✅' : e(implode(', ', $migStatus['missing_seeds'])) ?></strong></div>
      </div>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="admin_action" value="run_v2_migration">
        <button type="submit" class="btn-primary px-5 py-2 text-xs">
          🔄 Re-run Safe v2 Migration / Sync Seed Universes
        </button>
      </form>
    </div>

    <div class="glass-card rounded-2xl p-6 space-y-3">
      <h2 class="font-display font-bold text-lg">🚀 সক্রিয় মডিউল শর্টকাট (Phase 2 Active ✅)</h2>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
        <a href="<?= e(route_url('journal')) ?>" class="glass-subtle rounded-xl p-3 hover:border-indigo-400/50 transition">
          <div class="font-bold">📝 Blog / History / Decisions</div>
          <div class="muted-text mt-0.5">টাইমস্ট্যাম্পসহ সিদ্ধান্ত ও ইউটিউব স্ট্যাটাস</div>
        </a>
        <a href="<?= e(route_url('media')) ?>" class="glass-subtle rounded-xl p-3 hover:border-rose-400/50 transition">
          <div class="font-bold">🎞️ Hybrid Playlist / Album</div>
          <div class="muted-text mt-0.5">সিকিউর আপলোড + YouTube/Drive এম্বেড</div>
        </a>
        <a href="<?= e(route_url('plans')) ?>" class="glass-subtle rounded-xl p-3 hover:border-emerald-400/50 transition">
          <div class="font-bold">🗓️ Yearly / Monthly / Weekly</div>
          <div class="muted-text mt-0.5">ভবিষ্যৎ লক্ষ্য ও কাজের প্ল্যানার</div>
        </a>
        <a href="<?= e(route_url('features')) ?>" class="glass-subtle rounded-xl p-3 hover:border-cyan-400/50 transition">
          <div class="font-bold">🧩 App Features</div>
          <div class="muted-text mt-0.5">MVP / Core / Future চেকলিস্ট</div>
        </a>
        <a href="<?= e(route_url('inspiration')) ?>" class="glass-subtle rounded-xl p-3 hover:border-amber-400/50 transition sm:col-span-2">
          <div class="font-bold">💡 Facebook Group Inspirations</div>
          <div class="muted-text mt-0.5">সেভ করা পোস্ট ও রেফারেন্স লিংক</div>
        </a>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
