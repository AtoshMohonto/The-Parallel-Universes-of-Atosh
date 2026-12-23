<?php
/**
 * Universe Clusters & Cosmic End-States Manager (Collapse / Big Crunch / Void / Abyss)
 * Create, rename, recolor, and reorder Clusters, switch universes between clusters,
 * send ended jobs/projects to Collapse/Big Crunch/Void/Abyss (with auto decision log),
 * or revive them back to life anytime.
 */

$pdo = get_db();
require_once APP_ROOT . '/includes/security.php';

$lang = current_lang();
$isAdmin = is_admin();
$ready = has_db_table($pdo, 'universe_clusters') && has_universe_column($pdo, 'cluster_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    require_csrf();
    require_admin(false);
    $action = (string)($_POST['cl_action'] ?? '');

    if ($action === 'save_cluster') {
        $cid = (int)($_POST['cluster_id'] ?? 0);
        $nameBn = trim((string)($_POST['name_bn'] ?? ''));
        $nameEn = trim((string)($_POST['name_en'] ?? ''));
        $icon = trim((string)($_POST['icon'] ?? '🌌')) ?: '🌌';
        $color = in_array($_POST['color_theme'] ?? '', ['indigo', 'emerald', 'cyan', 'amber', 'rose', 'purple', 'slate'], true)
            ? $_POST['color_theme'] : 'indigo';
        $desc = trim((string)($_POST['description'] ?? ''));
        $sort = max(1, (int)($_POST['sort_order'] ?? 1));
        $isArchive = !empty($_POST['is_archive']) ? 1 : 0;

        if ($nameBn === '' && $nameEn === '') {
            set_flash('error', 'ক্লাস্টারের নাম দিন।');
        } else {
            if ($nameBn === '') $nameBn = $nameEn;
            if ($nameEn === '') $nameEn = $nameBn;
            if ($cid > 0) {
                $pdo->prepare(
                    'UPDATE universe_clusters SET name_bn=?, name_en=?, icon=?, color_theme=?, description=?, sort_order=?, is_archive=? WHERE id=?'
                )->execute([$nameBn, $nameEn, $icon, $color, $desc, $sort, $isArchive, $cid]);
                log_activity($pdo, 'cluster_update', "Updated cluster #{$cid} ({$nameEn})");
                set_flash('success', 'ক্লাস্টার আপডেট হয়েছে! ✅');
            } else {
                $pdo->prepare(
                    'INSERT INTO universe_clusters (name_bn, name_en, icon, color_theme, description, sort_order, is_archive)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                )->execute([$nameBn, $nameEn, $icon, $color, $desc, $sort, $isArchive]);
                log_activity($pdo, 'cluster_create', "Created cluster {$nameEn}");
                set_flash('success', 'নতুন ক্লাস্টার তৈরি হয়েছে! 🪐');
            }
        }
        redirect(route_url('clusters'));
    }

    if ($action === 'delete_cluster') {
        $cid = (int)($_POST['cluster_id'] ?? 0);
        if ($cid > 0) {
            $pdo->prepare('UPDATE universes SET cluster_id = NULL WHERE cluster_id = ?')->execute([$cid]);
            $pdo->prepare('DELETE FROM universe_clusters WHERE id = ?')->execute([$cid]);
            log_activity($pdo, 'cluster_delete', "Deleted cluster #{$cid}");
            set_flash('info', 'ক্লাস্টারটি মুছে ফেলা হয়েছে (ইউনিভার্সগুলো নিরাপদ আছে)।');
        }
        redirect(route_url('clusters'));
    }

    if ($action === 'end_universe') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $fate = in_array($_POST['fate_status'] ?? '', get_ended_statuses(), true) ? $_POST['fate_status'] : 'void';
        $reason = trim((string)($_POST['end_reason'] ?? ''));
        $moveToArchive = !empty($_POST['move_to_archive']);

        if ($uid > 0) {
            $nowDt = date('Y-m-d H:i:s');
            $uSt = $pdo->prepare('SELECT title_bn, title_en, visibility FROM universes WHERE id = ? LIMIT 1');
            $uSt->execute([$uid]);
            $uRow = $uSt->fetch();
            if ($uRow) {
                $archiveId = null;
                if ($moveToArchive) {
                    $archiveId = (int)$pdo->query('SELECT id FROM universe_clusters WHERE is_archive = 1 ORDER BY id ASC LIMIT 1')->fetchColumn() ?: null;
                }
                if ($archiveId !== null) {
                    $pdo->prepare('UPDATE universes SET status=?, end_reason=?, ended_at=?, cluster_id=? WHERE id=?')
                        ->execute([$fate, $reason, $nowDt, $archiveId, $uid]);
                } else {
                    $pdo->prepare('UPDATE universes SET status=?, end_reason=?, ended_at=? WHERE id=?')
                        ->execute([$fate, $reason, $nowDt, $uid]);
                }

                // Auto-log decision moment into Journal
                if (has_db_table($pdo, 'universe_posts')) {
                    $fMeta = status_badge_meta($fate);
                    $pdo->prepare(
                        'INSERT INTO universe_posts (universe_id, title, post_type, content, decision_reason, lifestyle_mood, event_date, event_time, tags, visibility, status)
                         VALUES (?, ?, "decision", ?, ?, "সমাপ্তি ও বিদায়", ?, ?, "collapse,void,abyss,decision", ?, "published")'
                    )->execute([
                        $uid,
                        "{$fMeta['bn']}: {$uRow['title_bn']}",
                        "এই ইউনিভার্সটি {$fMeta['en']} অবস্থায় পাঠানো হয়েছে।",
                        $reason !== '' ? $reason : 'সিদ্ধান্ত অনুযায়ী এই কাজ/ইউনিভার্স বন্ধ করা হয়েছে।',
                        date('Y-m-d'),
                        $nowDt,
                        $uRow['visibility'] ?? 'public',
                    ]);
                }
                log_activity($pdo, 'universe_ended', "Universe #{$uid} moved to {$fate}");
                set_flash('warning', "ইউনিভার্সটি " . status_badge_meta($fate)['bn'] . " অবস্থায় পাঠানো হয়েছে।");
            }
        }
        redirect(route_url('clusters'));
    }

    if ($action === 'revive_universe') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        if ($uid > 0) {
            $runningId = (int)$pdo->query('SELECT id FROM universe_clusters WHERE is_archive = 0 ORDER BY sort_order ASC, id ASC LIMIT 1')->fetchColumn() ?: null;
            $pdo->prepare('UPDATE universes SET status="active", ended_at=NULL, cluster_id=COALESCE(?, cluster_id) WHERE id=?')
                ->execute([$runningId, $uid]);
            log_activity($pdo, 'universe_revived', "Revived universe #{$uid}");
            set_flash('success', '🌱 ইউনিভার্সটি আবার রানিং অবস্থায় ফিরিয়ে আনা হয়েছে!');
        }
        redirect(route_url('clusters'));
    }
}

$clusters = fetch_clusters($pdo);
$allUniverses = fetch_all_universes_with_stats($pdo);

$grouped = [];
foreach ($clusters as $c) {
    $grouped[(int)$c['id']] = ['meta' => $c, 'items' => []];
}
$unassigned = [];
foreach ($allUniverses as $u) {
    $cid = (int)($u['cluster_id'] ?? 0);
    if ($cid > 0 && isset($grouped[$cid])) {
        $grouped[$cid]['items'][] = $u;
    } else {
        $unassigned[] = $u;
    }
}

$editCluster = null;
if ($isAdmin && !empty($_GET['edit_cluster'])) {
    $eid = (int)$_GET['edit_cluster'];
    foreach ($clusters as $c) {
        if ((int)$c['id'] === $eid) { $editCluster = $c; break; }
    }
}

$pageTitle = 'Clusters, Void & Abyss';
$activeRoute = 'clusters';
$seoMeta = [
    'title'       => 'Universe Clusters & The Void — ' . APP_NAME_EN,
    'description' => 'Organized galaxies of running, dreaming, seasonal, completed, collapsed, big crunch, void, and abyss parallel universes.',
];
require APP_ROOT . '/includes/header.php';
?>

<!-- Header -->
<section class="glass-card rounded-3xl p-6 mb-6">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2.5">
        <span>🌌</span>
        <span class="gradient-text">ইউনিভার্স ক্লাস্টার ও কোল্যাপস / ভয়েড / অ্যাবাইস</span>
      </h1>
      <p class="text-xs sm:text-sm muted-text mt-1.5 max-w-2xl">
        রানিং ইউনিভার্সগুলো একসাথে একটি ক্লাস্টারে রাখুন, ইচ্ছেমতো ক্লাস্টারের নাম/রঙ বদলান ও সুইচ করুন — আর যেকোনো বাদ দেওয়া কাজ বা চাকরিকে 💥 Collapse, 🌀 Big Crunch, 🌑 Void, অথবা 🕳️ Abyss-এ পাঠান।
      </p>
    </div>
    <a href="<?= e(route_url('dashboard')) ?>" class="btn-glass px-4 py-2 text-xs sm:text-sm shrink-0">← ড্যাশবোর্ড</a>
  </div>
</section>

<?php if (!$ready): ?>
  <div class="glass-card rounded-2xl p-5 mb-6 border border-amber-400/40 bg-amber-500/10 text-sm text-amber-200 flex items-center justify-between">
    <span>⚡ ক্লাস্টার ও Void/Abyss চালু করতে Admin Panel থেকে <strong>Run v3.1 Upgrade</strong> চালান।</span>
    <?php if ($isAdmin): ?><a href="<?= e(route_url('admin', ['tab' => 'system'])) ?>" class="btn-primary px-4 py-1.5 text-xs">Upgrade →</a><?php endif; ?>
  </div>
<?php endif; ?>

<!-- Admin Create / Rename Cluster Drawer -->
<?php if ($isAdmin && $ready): ?>
  <details class="glass-card rounded-2xl mb-6 overflow-hidden" <?= $editCluster ? 'open' : '' ?>>
    <summary class="px-5 py-3.5 cursor-pointer font-display font-bold flex items-center justify-between hover:bg-white/5">
      <span><?= $editCluster ? '✏️ ক্লাস্টার এডিট করুন: ' . e(cluster_title($editCluster, $lang)) : '➕ নতুন ক্লাস্টার তৈরি করুন' ?></span>
      <span class="text-xs muted-text">নাম, আইকন, রঙ ও ক্রম</span>
    </summary>
    <form method="post" class="p-5 pt-2 border-t border-white/10 space-y-3.5">
      <?= csrf_field() ?>
      <input type="hidden" name="cl_action" value="save_cluster">
      <input type="hidden" name="cluster_id" value="<?= (int)($editCluster['id'] ?? 0) ?>">
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
        <div>
          <label class="form-label">ক্লাস্টারের নাম (বাংলা) *</label>
          <input type="text" name="name_bn" required class="form-input text-sm" value="<?= e($editCluster['name_bn'] ?? '') ?>" placeholder="যেমন: আমার রানিং গ্যালাক্সি">
        </div>
        <div>
          <label class="form-label">Cluster Name (English)</label>
          <input type="text" name="name_en" class="form-input text-sm" value="<?= e($editCluster['name_en'] ?? '') ?>" placeholder="e.g. Active Galaxy">
        </div>
        <div>
          <label class="form-label">আইকন</label>
          <input type="text" name="icon" class="form-input text-center text-lg" value="<?= e($editCluster['icon'] ?? '🌌') ?>">
        </div>
        <div>
          <label class="form-label">রঙের থিম</label>
          <select name="color_theme" class="form-input text-xs">
            <?php foreach (['emerald' => 'Emerald', 'cyan' => 'Cyan', 'indigo' => 'Indigo', 'amber' => 'Amber', 'rose' => 'Rose', 'purple' => 'Purple', 'slate' => 'Slate (Void)'] as $ck => $cl): ?>
              <option value="<?= $ck ?>" <?= ($editCluster['color_theme'] ?? 'indigo') === $ck ? 'selected' : '' ?>><?= $cl ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-center">
        <div class="sm:col-span-2">
          <label class="form-label">বিবরণ</label>
          <input type="text" name="description" class="form-input text-sm" value="<?= e($editCluster['description'] ?? '') ?>">
        </div>
        <div>
          <label class="form-label">ক্রম (Order)</label>
          <input type="number" name="sort_order" min="1" class="form-input text-sm" value="<?= (int)($editCluster['sort_order'] ?? (count($clusters) + 1)) ?>">
        </div>
        <label class="text-xs flex items-center gap-2 pt-5 cursor-pointer">
          <input type="checkbox" name="is_archive" value="1" <?= !empty($editCluster['is_archive']) ? 'checked' : '' ?>>
          <span>Void / Abyss আর্কাইভ ক্লাস্টার</span>
        </label>
      </div>
      <div class="flex justify-end gap-2">
        <?php if ($editCluster): ?><a href="<?= e(route_url('clusters')) ?>" class="btn-glass px-4 py-2 text-xs">Cancel</a><?php endif; ?>
        <button type="submit" class="btn-primary px-5 py-2 text-xs"><?= $editCluster ? '💾 আপডেট করুন' : '🚀 ক্লাস্টার তৈরি করুন' ?></button>
      </div>
    </form>
  </details>
<?php endif; ?>

<!-- Clusters Grid -->
<div class="space-y-6">
  <?php foreach ($grouped as $cid => $bundle):
      $cl = $bundle['meta'];
      $items = $bundle['items'];
      $isArc = !empty($cl['is_archive']);
      $borderCls = cluster_color_border((string)$cl['color_theme']);
  ?>
    <section class="glass-card rounded-3xl p-5 border <?= $borderCls ?> <?= $isArc ? 'opacity-90 bg-slate-950/50' : '' ?>">
      <div class="flex flex-wrap items-start justify-between gap-3 mb-4 pb-3 border-b border-white/10">
        <div>
          <h2 class="font-display font-bold text-xl flex items-center gap-2">
            <span><?= e($cl['icon']) ?></span>
            <span><?= e(cluster_title($cl, $lang)) ?></span>
            <span class="glass-badge badge-slate text-xs"><?= count($items) ?></span>
          </h2>
          <?php if (!empty($cl['description'])): ?>
            <p class="text-xs muted-text mt-1"><?= e($cl['description']) ?></p>
          <?php endif; ?>
        </div>
        <?php if ($isAdmin): ?>
          <div class="flex items-center gap-1.5 text-xs">
            <a href="<?= e(route_url('clusters', ['edit_cluster' => $cid])) ?>" class="btn-glass px-3 py-1.5">✏️ নাম/রঙ</a>
            <form method="post" onsubmit="return confirm('এই ক্লাস্টারটি মুছে ফেলবেন? ইউনিভার্সগুলো নিরাপদ থাকবে।');">
              <?= csrf_field() ?>
              <input type="hidden" name="cl_action" value="delete_cluster">
              <input type="hidden" name="cluster_id" value="<?= $cid ?>">
              <button type="submit" class="icon-pill w-8 h-8 hover:bg-rose-500/20">🗑️</button>
            </form>
          </div>
        <?php endif; ?>
      </div>

      <?php if (empty($items)): ?>
        <div class="text-xs muted-text py-4 text-center">এই ক্লাস্টারে এখনো কোনো ইউনিভার্স রাখা হয়নি।</div>
      <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
          <?php foreach ($items as $u):
              $uid = (int)$u['id'];
              $ended = is_ended_universe($u);
          ?>
            <article class="glass-subtle rounded-2xl p-4 flex flex-col justify-between gap-3 <?= $ended ? 'opacity-70 border border-dashed border-rose-400/35' : '' ?>">
              <div>
                <div class="flex items-start justify-between gap-2">
                  <a href="<?= e(route_url('universe_view', ['id' => $uid])) ?>" class="font-bold text-sm hover:text-cyan-400 flex items-center gap-2 min-w-0">
                    <span class="text-xl shrink-0"><?= e($u['icon']) ?></span>
                    <span class="truncate <?= $ended ? 'line-through decoration-rose-400/60' : '' ?>"><?= e(universe_title($u, $lang)) ?></span>
                  </a>
                  <?= render_badge((string)$u['status']) ?>
                </div>
                <?php if ($ended && !empty($u['end_reason'])): ?>
                  <p class="text-[11px] text-rose-300/90 mt-2">↳ <?= e($u['end_reason']) ?></p>
                <?php endif; ?>
              </div>

              <?php if ($isAdmin): ?>
                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-white/10 text-[11px]">
                  <select onchange="moveUniverseCluster(this, <?= $uid ?>)" class="form-input text-[11px] py-1 px-2 flex-1 min-w-[120px]">
                    <option value="0">— কোনো ক্লাস্টার নয় —</option>
                    <?php foreach ($clusters as $opt): ?>
                      <option value="<?= (int)$opt['id'] ?>" <?= (int)($u['cluster_id'] ?? 0) === (int)$opt['id'] ? 'selected' : '' ?>>
                        <?= e($opt['icon'] . ' ' . cluster_title($opt, $lang)) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php if ($ended): ?>
                    <form method="post" class="inline">
                      <?= csrf_field() ?>
                      <input type="hidden" name="cl_action" value="revive_universe">
                      <input type="hidden" name="universe_id" value="<?= $uid ?>">
                      <button type="submit" class="glass-badge badge-emerald cursor-pointer">🌱 Revive</button>
                    </form>
                  <?php else: ?>
                    <button type="button" onclick="openEndModal(<?= $uid ?>, <?= e(json_encode(universe_title($u, $lang), JSON_UNESCAPED_UNICODE)) ?>)"
                            class="glass-badge badge-rose cursor-pointer">
                      💥 Void
                    </button>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>

  <?php if (!empty($unassigned)): ?>
    <section class="glass-card rounded-3xl p-5 border border-white/15">
      <h2 class="font-display font-bold text-lg mb-3">🪐 ক্লাস্টারবিহীন ইউনিভার্স (<?= count($unassigned) ?>)</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
        <?php foreach ($unassigned as $u): $uid = (int)$u['id']; ?>
          <div class="glass-subtle rounded-2xl p-4 flex flex-col gap-2">
            <a href="<?= e(route_url('universe_view', ['id' => $uid])) ?>" class="font-bold text-sm hover:text-cyan-400">
              <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
            </a>
            <?php if ($isAdmin && $ready): ?>
              <select onchange="moveUniverseCluster(this, <?= $uid ?>)" class="form-input text-xs py-1 px-2">
                <option value="0">— ক্লাস্টার নির্বাচন করুন —</option>
                <?php foreach ($clusters as $opt): ?>
                  <option value="<?= (int)$opt['id'] ?>"><?= e($opt['icon'] . ' ' . cluster_title($opt, $lang)) ?></option>
                <?php endforeach; ?>
              </select>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<!-- Collapse / Big Crunch / Void / Abyss Modal -->
<?php if ($isAdmin): ?>
  <div id="end-modal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target===this) closeEndModal()">
    <form method="post" class="glass-card rounded-2xl p-6 max-w-md w-full space-y-4 border border-rose-400/40">
      <?= csrf_field() ?>
      <input type="hidden" name="cl_action" value="end_universe">
      <input type="hidden" name="universe_id" id="end-univ-id" value="0">
      <div class="flex items-start justify-between">
        <div>
          <h3 class="font-display font-bold text-lg text-rose-300">🕳️ ইউনিভার্স সমাপ্তি / আর্কাইভ</h3>
          <p class="text-xs muted-text mt-0.5" id="end-univ-name"></p>
        </div>
        <button type="button" onclick="closeEndModal()" class="text-xl opacity-70 hover:opacity-100">&times;</button>
      </div>
      <div>
        <label class="form-label">কোন অবস্থায় পাঠাবেন?</label>
        <select name="fate_status" class="form-input text-sm">
          <option value="collapsed">💥 Collapse (হঠাৎ ভেঙে পড়া / বন্ধ)</option>
          <option value="big_crunch">🌀 Big Crunch (নিজের ভেতর গুটিয়ে শেষ)</option>
          <option value="void">🌑 The Void (শূন্যতায় বিলীন / বাদ দেওয়া)</option>
          <option value="abyss">🕳️ The Abyss (স্থায়ীভাবে অতলে রাখা)</option>
        </select>
      </div>
      <div>
        <label class="form-label">কেন বাদ দিলেন / কোন সিদ্ধান্তে শেষ হলো?</label>
        <textarea name="end_reason" rows="3" class="form-input text-sm" placeholder="এটি স্বয়ংক্রিয়ভাবে জার্নালে একটি Decision Post হিসেবেও সেভ হবে..."></textarea>
      </div>
      <label class="text-xs flex items-center gap-2 cursor-pointer">
        <input type="checkbox" name="move_to_archive" value="1" checked>
        <span>স্বয়ংক্রিয়ভাবে "Collapse, Void &amp; Abyss" ক্লাস্টারে সরিয়ে নাও</span>
      </label>
      <div class="flex justify-end gap-2">
        <button type="button" onclick="closeEndModal()" class="btn-glass px-4 py-2 text-xs">Cancel</button>
        <button type="submit" class="btn-danger px-5 py-2 text-xs font-bold">🌑 Void / Collapse-এ পাঠান</button>
      </div>
    </form>
  </div>
  <script>
    function openEndModal(id, name) {
      document.getElementById('end-univ-id').value = id;
      document.getElementById('end-univ-name').textContent = name;
      document.getElementById('end-modal').classList.remove('hidden');
    }
    function closeEndModal() {
      document.getElementById('end-modal').classList.add('hidden');
    }
  </script>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
