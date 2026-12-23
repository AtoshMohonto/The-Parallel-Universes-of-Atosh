<?php
/**
 * Blog, History, Lifestyle Journal & Timestamped Decision Log
 * Supports YouTube Video Production Status + Social Media Share links.
 */

$pdo = get_db();
require_once APP_ROOT . '/includes/media_helper.php';

$lang = current_lang();
$isAdmin = is_admin();
$tableReady = has_db_table($pdo, 'universe_posts');

$hasV21Cols = false;
if ($tableReady) {
    $cols = $pdo->query('SHOW COLUMNS FROM `universe_posts`')->fetchAll(PDO::FETCH_COLUMN);
    $hasV21Cols = in_array('decision_reason', $cols, true) && in_array('video_status', $cols, true);
}

$universeFilter = (int)($_GET['universe_id'] ?? 0);
$typeFilter = trim((string)($_GET['type'] ?? ''));
$videoFilter = trim((string)($_GET['video_status'] ?? ''));
$editId = (int)($_GET['edit'] ?? 0);
$quickDecision = !empty($_GET['quick_decision']);

// -------------------------------------------------------------------------
// HANDLE POST CRUD
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableReady) {
    require_csrf();
    require_admin(false);
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save_post') {
        $postId = (int)($_POST['post_id'] ?? 0);
        $univId = (int)($_POST['universe_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $validTypes = array_keys(get_post_types_list());
        $postType = in_array($_POST['post_type'] ?? '', $validTypes, true) ? $_POST['post_type'] : 'blog';
        $content = trim((string)($_POST['content'] ?? ''));
        $reason = trim((string)($_POST['decision_reason'] ?? ''));
        $mood = trim((string)($_POST['lifestyle_mood'] ?? ''));
        $eventTimeRaw = trim((string)($_POST['event_time'] ?? ''));
        $eventTime = null;
        $eventDate = trim((string)($_POST['event_date'] ?? '')) ?: null;
        if ($eventTimeRaw !== '') {
            $ts = strtotime($eventTimeRaw);
            if ($ts) {
                $eventTime = date('Y-m-d H:i:s', $ts);
                $eventDate = date('Y-m-d', $ts);
            }
        }
        $tags = trim((string)($_POST['tags'] ?? ''));
        $validVideo = array_keys(get_video_statuses_list());
        $videoStatus = in_array($_POST['video_status'] ?? '', $validVideo, true) ? $_POST['video_status'] : 'none';
        $ytUrl = safe_url($_POST['youtube_url'] ?? '') ?? null;
        $visibility = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
        $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';

        if ($univId <= 0 || $title === '') {
            set_flash('error', 'অনুগ্রহ করে ইউনিভার্স নির্বাচন করুন এবং শিরোনাম দিন।');
        } else {
            if ($hasV21Cols) {
                if ($postId > 0) {
                    $pdo->prepare(
                        'UPDATE universe_posts SET
                            universe_id = ?, title = ?, post_type = ?, content = ?, decision_reason = ?,
                            lifestyle_mood = ?, event_date = ?, event_time = ?, tags = ?,
                            video_status = ?, youtube_url = ?, visibility = ?, status = ?
                         WHERE id = ?'
                    )->execute([
                        $univId, $title, $postType, $content, $reason,
                        $mood, $eventDate, $eventTime, $tags,
                        $videoStatus, $ytUrl, $visibility, $status, $postId
                    ]);
                    set_flash('success', 'পোস্ট আপডেট হয়েছে! ✅');
                } else {
                    $pdo->prepare(
                        'INSERT INTO universe_posts
                         (universe_id, title, post_type, content, decision_reason, lifestyle_mood,
                          event_date, event_time, tags, video_status, youtube_url, visibility, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    )->execute([
                        $univId, $title, $postType, $content, $reason, $mood,
                        $eventDate, $eventTime, $tags, $videoStatus, $ytUrl, $visibility, $status
                    ]);
                    set_flash('success', $postType === 'decision'
                        ? 'সিদ্ধান্ত ও মুহূর্ত টাইমলাইনে রেকর্ড হয়েছে! ⚡'
                        : 'নতুন পোস্ট সংরক্ষিত হয়েছে! 📝');
                }
            } else {
                $safeType = $postType === 'decision' ? 'milestone' : $postType;
                $pdo->prepare(
                    'INSERT INTO universe_posts (universe_id, title, post_type, content, lifestyle_mood, event_date, tags, visibility, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$univId, $title, $safeType, $content, $mood, $eventDate, $tags, $visibility, $status]);
                set_flash('warning', 'পোস্ট সেভ হয়েছে, তবে Decision/Video ফিল্ডের জন্য Admin Panel থেকে v2.1 আপগ্রেড চালান।');
            }
        }
        redirect(route_url('journal', $univId > 0 ? ['universe_id' => $univId] : []));
    }

    if ($action === 'delete_post') {
        $delId = (int)($_POST['post_id'] ?? 0);
        if ($delId > 0) {
            $pdo->prepare('DELETE FROM universe_posts WHERE id = ?')->execute([$delId]);
            set_flash('info', 'পোস্টটি মুছে ফেলা হয়েছে।');
        }
        redirect(route_url('journal', $universeFilter > 0 ? ['universe_id' => $universeFilter] : []));
    }
}

$visWhere = visibility_sql_clause($pdo, '', true);
$universes = $pdo->query("SELECT id, title_bn, title_en, icon FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$editingPost = null;
if ($editId > 0 && $isAdmin && $tableReady) {
    $st = $pdo->prepare('SELECT * FROM universe_posts WHERE id = ? LIMIT 1');
    $st->execute([$editId]);
    $editingPost = $st->fetch() ?: null;
}

$posts = [];
if ($tableReady) {
    $where = [];
    $params = [];
    if (!$isAdmin) {
        if (has_universe_column($pdo, 'visibility')) {
            $where[] = "u.visibility = 'public'";
        }
        $where[] = "p.visibility = 'public'";
        $where[] = "p.status = 'published'";
    }
    if ($universeFilter > 0) {
        $where[] = 'p.universe_id = ?';
        $params[] = $universeFilter;
    }
    if ($typeFilter !== '' && array_key_exists($typeFilter, get_post_types_list())) {
        $where[] = 'p.post_type = ?';
        $params[] = $typeFilter;
    }
    if ($hasV21Cols && $videoFilter !== '' && array_key_exists($videoFilter, get_video_statuses_list())) {
        $where[] = 'p.video_status = ?';
        $params[] = $videoFilter;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $orderBy = $hasV21Cols
        ? 'COALESCE(p.event_time, CONCAT(COALESCE(p.event_date, DATE(p.created_at)), " 00:00:00")) DESC, p.id DESC'
        : 'COALESCE(p.event_date, DATE(p.created_at)) DESC, p.id DESC';

    $stmt = $pdo->prepare(
        "SELECT p.*, u.title_bn, u.title_en, u.icon
         FROM universe_posts p
         JOIN universes u ON u.id = p.universe_id
         {$whereSql}
         ORDER BY {$orderBy}"
    );
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$absBaseUrl = $scheme . '://' . $host . route_url('journal');

$pageTitle = 'Journal, Blog & Decisions';
$activeRoute = 'journal';
require APP_ROOT . '/includes/header.php';
?>

<!-- Header -->
<section class="glass-card rounded-3xl p-6 mb-6">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2.5">
        <span>📝</span>
        <span class="gradient-text" data-bn="ব্লগ, হিস্ট্রি ও সিদ্ধান্ত জার্নাল" data-en="Blog, History &amp; Decision Log">
          <?= $lang === 'en' ? 'Blog, History & Decision Log' : 'ব্লগ, হিস্ট্রি ও সিদ্ধান্ত জার্নাল' ?>
        </span>
      </h1>
      <p class="text-xs sm:text-sm muted-text mt-1.5"
         data-bn="প্রতিটি ইউনিভার্সের গল্প, কোন কাজে কী করতেন, গুরুত্বপূর্ণ সিদ্ধান্তের সময় ও YouTube ভিডিও স্ট্যাটাস।"
         data-en="Universe stories, past chapters, timestamped decisions, lifestyle moods &amp; YouTube video statuses.">
        <?= $lang === 'en'
            ? 'Universe stories, past chapters, timestamped decisions, lifestyle moods & YouTube video statuses.'
            : 'প্রতিটি ইউনিভার্সের গল্প, কোন কাজে কী করতেন, গুরুত্বপূর্ণ সিদ্ধান্তের সময় ও YouTube ভিডিও স্ট্যাটাস।' ?>
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <?php if ($isAdmin): ?>
        <a href="<?= e(route_url('journal', ['quick_decision' => 1] + ($universeFilter > 0 ? ['universe_id' => $universeFilter] : []))) ?>#post-form"
           class="btn-primary px-4 py-2 text-xs sm:text-sm">
          <span>⚡</span>
          <span data-bn="সিদ্ধান্ত লগ করুন" data-en="Log Decision">
            <?= $lang === 'en' ? 'Log Decision' : 'সিদ্ধান্ত লগ করুন' ?>
          </span>
        </a>
        <a href="#post-form" class="btn-glass px-4 py-2 text-xs sm:text-sm">
          <span>✍️</span>
          <span data-bn="নতুন ব্লগ/হিস্ট্রি" data-en="New Post">
            <?= $lang === 'en' ? 'New Post' : 'নতুন ব্লগ/হিস্ট্রি' ?>
          </span>
        </a>
      <?php endif; ?>
      <!-- View Toggle -->
      <div class="inline-flex rounded-xl glass-subtle p-1 text-xs">
        <button type="button" onclick="setJournalView('cards')" id="jview-btn-cards" class="px-3 py-1 rounded-lg font-semibold transition">▦ Cards</button>
        <button type="button" onclick="setJournalView('timeline')" id="jview-btn-timeline" class="px-3 py-1 rounded-lg font-semibold transition">🕰️ Timeline</button>
      </div>
    </div>
  </div>
</section>

<?php if (!$tableReady || ($isAdmin && !$hasV21Cols)): ?>
  <div class="glass-card rounded-2xl p-4 mb-6 border border-amber-400/40 bg-amber-500/10 text-xs sm:text-sm text-amber-200 flex flex-wrap items-center justify-between gap-3">
    <span>⚡ ব্লগ, ডিসিশন টাইমস্ট্যাম্প ও YouTube ভিডিও স্ট্যাটাস সম্পূর্ণ চালু করতে Admin Panel থেকে <strong>Run v2 Upgrade</strong> চালান।</span>
    <?php if ($isAdmin): ?>
      <a href="<?= e(route_url('admin', ['tab' => 'system'])) ?>" class="btn-primary px-4 py-1.5 text-xs">Open Upgrade →</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- Filter Bar -->
<form method="get" class="glass-card rounded-2xl p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
  <input type="hidden" name="route" value="journal">
  <div>
    <label class="form-label text-[11px]">ইউনিভার্স</label>
    <select name="universe_id" class="form-input text-sm">
      <option value="0">সব ইউনিভার্স</option>
      <?php foreach ($universes as $u): ?>
        <option value="<?= (int)$u['id'] ?>" <?= $universeFilter === (int)$u['id'] ? 'selected' : '' ?>>
          <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="form-label text-[11px]">পোস্টের ধরন</label>
    <select name="type" class="form-input text-sm">
      <option value="">সব ধরন</option>
      <?php foreach (get_post_types_list() as $tk => $tm): ?>
        <option value="<?= e($tk) ?>" <?= $typeFilter === $tk ? 'selected' : '' ?>>
          <?= e($tm['icon'] . ' ' . ($lang === 'en' ? $tm['en'] : $tm['bn'])) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="form-label text-[11px]">YouTube ভিডিও স্ট্যাটাস</label>
    <select name="video_status" class="form-input text-sm">
      <option value="">সব স্ট্যাটাস</option>
      <?php foreach (get_video_statuses_list() as $vk => $vm): ?>
        <option value="<?= e($vk) ?>" <?= $videoFilter === $vk ? 'selected' : '' ?>>
          <?= e($lang === 'en' ? $vm['en'] : $vm['bn']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label class="form-label text-[11px]">কুইক সার্চ</label>
    <input type="search" id="journal-search" class="form-input text-sm" placeholder="শিরোনাম বা ট্যাগ খুঁজুন...">
  </div>
  <div class="flex gap-2">
    <button type="submit" class="btn-primary flex-1 py-2 text-xs">ফিল্টার</button>
    <a href="<?= e(route_url('journal')) ?>" class="btn-glass px-3 py-2 text-xs">রিসেট</a>
  </div>
</form>

<!-- Admin Write / Edit Form -->
<?php if ($isAdmin && $tableReady):
    $formType = $editingPost['post_type'] ?? ($quickDecision ? 'decision' : 'blog');
    $defaultDt = date('Y-m-d\TH:i');
    if (!empty($editingPost['event_time'])) {
        $defaultDt = date('Y-m-d\TH:i', strtotime($editingPost['event_time']));
    } elseif (!empty($editingPost['event_date'])) {
        $defaultDt = date('Y-m-d\TH:i', strtotime($editingPost['event_date']));
    }
?>
  <details id="post-form" class="glass-card rounded-2xl mb-6 overflow-hidden <?= ($editingPost || $quickDecision) ? 'border border-amber-400/35' : '' ?>" <?= ($editingPost || $quickDecision) ? 'open' : '' ?>>
    <summary class="px-5 py-4 cursor-pointer font-display font-bold flex items-center justify-between hover:bg-white/5 transition">
      <span>
        <?php if ($editingPost): ?>
          ✏️ পোস্ট সম্পাদনা করুন: <?= e($editingPost['title']) ?>
        <?php elseif ($quickDecision): ?>
          ⚡ হঠাৎ নেওয়া গুরুত্বপূর্ণ সিদ্ধান্ত ও মুহূর্ত লগ করুন
        <?php else: ?>
          ✍️ নতুন ব্লগ পোস্ট / হিস্ট্রি / সিদ্ধান্ত যোগ করুন
        <?php endif; ?>
      </span>
      <span class="text-xs muted-text">ক্লিক করে খুলুন / বন্ধ করুন</span>
    </summary>
    <form method="post" class="p-5 pt-2 border-t border-white/10 space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_post">
      <input type="hidden" name="post_id" value="<?= (int)($editingPost['id'] ?? 0) ?>">

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
          <label class="form-label">ইউনিভার্স *</label>
          <select name="universe_id" required class="form-input">
            <?php $selUniv = (int)($editingPost['universe_id'] ?? $universeFilter); ?>
            <?php foreach ($universes as $u): ?>
              <option value="<?= (int)$u['id'] ?>" <?= $selUniv === (int)$u['id'] ? 'selected' : '' ?>>
                <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label">ধরন (Type)</label>
          <select name="post_type" class="form-input">
            <?php foreach (get_post_types_list() as $tk => $tm): ?>
              <option value="<?= e($tk) ?>" <?= $formType === $tk ? 'selected' : '' ?>>
                <?= e($tm['icon'] . ' ' . $tm['bn'] . ' (' . $tm['en'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label">সময় ও তারিখ (Decision / Event Time)</label>
          <input type="datetime-local" name="event_time" class="form-input" value="<?= e($defaultDt) ?>">
        </div>
      </div>

      <div>
        <label class="form-label">শিরোনাম *</label>
        <input type="text" name="title" required class="form-input"
               value="<?= e($editingPost['title'] ?? '') ?>"
               placeholder="যেমন: আজ সিদ্ধান্ত নিলাম টেলিস্কোপের জন্য আলাদা ফান্ড রাখব / কম্পিউটার দোকানের প্রথম দিন">
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div>
          <label class="form-label">বিস্তারিত লেখা (সে সময় কী করছিলেন / অভিজ্ঞতা)</label>
          <textarea name="content" rows="4" class="form-input" placeholder="ব্লগের মতো বিস্তারিত লিখুন..."><?= e($editingPost['content'] ?? '') ?></textarea>
        </div>
        <div class="space-y-4">
          <div>
            <label class="form-label">⚡ সিদ্ধান্তের কারণ / সেই মুহূর্তের অবস্থা (ঐচ্ছিক)</label>
            <textarea name="decision_reason" rows="2" class="form-input" placeholder="কেন এই সিদ্ধান্ত নিলেন? কী দেখে বা ভেবে?"><?= e($editingPost['decision_reason'] ?? '') ?></textarea>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="form-label">লাইফস্টাইল / মুড</label>
              <input type="text" name="lifestyle_mood" class="form-input" value="<?= e($editingPost['lifestyle_mood'] ?? '') ?>" placeholder="যেমন: ফোকাসড, উৎসাহী, ব্যস্ত">
            </div>
            <div>
              <label class="form-label">ট্যাগ (কমা দিয়ে)</label>
              <input type="text" name="tags" class="form-input" value="<?= e($editingPost['tags'] ?? '') ?>" placeholder="farming, life, youtube">
            </div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div>
          <label class="form-label">YouTube ভিডিও স্ট্যাটাস</label>
          <?php $selVid = $editingPost['video_status'] ?? 'none'; ?>
          <select name="video_status" class="form-input">
            <?php foreach (get_video_statuses_list() as $vk => $vm): ?>
              <option value="<?= e($vk) ?>" <?= $selVid === $vk ? 'selected' : '' ?>><?= e($vm['bn']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label">YouTube ভিডিও লিংক (ঐচ্ছিক)</label>
          <input type="url" name="youtube_url" class="form-input" value="<?= e($editingPost['youtube_url'] ?? '') ?>" placeholder="https://youtube.com/watch?v=...">
        </div>
        <div>
          <label class="form-label">ভিজিবিলিটি</label>
          <?php $selVis = $editingPost['visibility'] ?? 'public'; ?>
          <select name="visibility" class="form-input">
            <option value="public" <?= $selVis === 'public' ? 'selected' : '' ?>>🌐 Public</option>
            <option value="private" <?= $selVis === 'private' ? 'selected' : '' ?>>🔒 Private (Admin)</option>
          </select>
        </div>
        <div>
          <label class="form-label">পাবলিশ স্ট্যাটাস</label>
          <?php $selSt = $editingPost['status'] ?? 'published'; ?>
          <select name="status" class="form-input">
            <option value="published" <?= $selSt === 'published' ? 'selected' : '' ?>>✅ Published</option>
            <option value="draft" <?= $selSt === 'draft' ? 'selected' : '' ?>>📄 Draft</option>
          </select>
        </div>
      </div>

      <div class="flex items-center justify-end gap-2 pt-1">
        <?php if ($editingPost): ?>
          <a href="<?= e(route_url('journal')) ?>" class="btn-glass px-4 py-2 text-sm">Cancel Edit</a>
        <?php endif; ?>
        <button type="submit" class="btn-primary px-6 py-2 text-sm">
          <?= $editingPost ? '💾 পরিবর্তন সেভ করুন' : '🚀 পোস্ট / সিদ্ধান্ত সংরক্ষণ করুন' ?>
        </button>
      </div>
    </form>
  </details>
<?php endif; ?>

<!-- Posts Container -->
<?php if (empty($posts)): ?>
  <div class="glass-card rounded-2xl p-10 text-center">
    <div class="text-4xl mb-3">📔</div>
    <h3 class="font-display font-bold text-lg">এখনো কোনো ব্লগ, হিস্ট্রি বা সিদ্ধান্ত পোস্ট নেই</h3>
    <p class="text-sm muted-text mt-1">উপরের ফর্ম থেকে আপনার প্রথম অভিজ্ঞতা বা সিদ্ধান্তের মুহূর্ত লিখে ফেলুন!</p>
  </div>
<?php else: ?>
  <div id="journal-list" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <?php foreach ($posts as $p):
        $pid = (int)$p['id'];
        $displayTs = $p['event_time'] ?? $p['event_date'] ?? $p['created_at'];
        $niceTime = !empty($displayTs) ? date('d M Y, h:i A', strtotime($displayTs)) : '—';
        if (empty($p['event_time']) && !empty($p['event_date'])) {
            $niceTime = date('d M Y', strtotime($p['event_date']));
        }
        $hay = strtolower($p['title'] . ' ' . ($p['content'] ?? '') . ' ' . ($p['tags'] ?? '') . ' ' . ($p['title_bn'] ?? '') . ' ' . ($p['title_en'] ?? ''));
        $isDecision = ($p['post_type'] === 'decision');
        $shareUrl = $absBaseUrl . '&universe_id=' . (int)$p['universe_id'] . '#post-' . $pid;
    ?>
      <article id="post-<?= $pid ?>"
               data-journal-item
               data-search="<?= e($hay) ?>"
               class="glass-card rounded-2xl p-5 flex flex-col justify-between gap-4 <?= $isDecision ? 'border border-amber-400/35 spark-card' : '' ?>">
        <div>
          <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex flex-wrap items-center gap-1.5">
              <?= render_post_type_badge((string)$p['post_type']) ?>
              <a href="<?= e(route_url('universe_view', ['id' => (int)$p['universe_id']])) ?>"
                 class="glass-subtle rounded-full px-2.5 py-0.5 text-[11px] hover:text-cyan-400 transition">
                <?= e($p['icon'] . ' ' . universe_title($p, $lang)) ?>
              </a>
              <?php if ($p['visibility'] === 'private'): ?>
                <?= render_visibility_badge('private') ?>
              <?php endif; ?>
              <?php if ($p['status'] === 'draft'): ?>
                <span class="glass-badge badge-slate">Draft</span>
              <?php endif; ?>
            </div>
            <span class="text-[11px] text-cyan-300/90 font-mono">🕒 <?= e($niceTime) ?></span>
          </div>

          <h3 class="font-display font-bold text-lg leading-snug mb-2"><?= e($p['title']) ?></h3>

          <?php if (!empty($p['decision_reason'])): ?>
            <div class="glass-subtle rounded-xl p-3 mb-3 border border-amber-400/20 text-xs sm:text-sm">
              <strong class="text-amber-300">⚡ সিদ্ধান্তের কারণ / অবস্থা:</strong>
              <p class="secondary-text mt-1"><?= nl2br(e($p['decision_reason'])) ?></p>
            </div>
          <?php endif; ?>

          <?php if (!empty($p['content'])): ?>
            <p class="text-sm secondary-text leading-relaxed whitespace-pre-line"><?= e($p['content']) ?></p>
          <?php endif; ?>

          <div class="flex flex-wrap items-center gap-2 mt-3 text-[11px]">
            <?php if (!empty($p['lifestyle_mood'])): ?>
              <span class="glass-subtle rounded-lg px-2 py-1">🌿 <?= e($p['lifestyle_mood']) ?></span>
            <?php endif; ?>
            <?php if (!empty($p['tags'])): ?>
              <?php foreach (array_filter(array_map('trim', explode(',', $p['tags']))) as $tag): ?>
                <span class="glass-subtle rounded-lg px-2 py-1 text-indigo-300">#<?= e($tag) ?></span>
              <?php endforeach; ?>
            <?php endif; ?>
            <?php if ($hasV21Cols):
                $vs = (string)($p['video_status'] ?? 'none');
                if ($isAdmin): ?>
                  <button type="button"
                          onclick="cyclePostVideoStatus(this, <?= $pid ?>)"
                          class="glass-badge <?= e(video_status_meta($vs)['class']) ?> cursor-pointer hover:brightness-110"
                          title="Click to cycle YouTube video status"
                          data-bn="<?= e(video_status_meta($vs)['bn']) ?>"
                          data-en="<?= e(video_status_meta($vs)['en']) ?>">
                    <?= e($lang === 'en' ? video_status_meta($vs)['en'] : video_status_meta($vs)['bn']) ?>
                  </button>
                <?php elseif ($vs !== 'none'): ?>
                  <?= render_video_status_badge($vs) ?>
                <?php endif;
            endif; ?>
            <?php if (!empty($p['youtube_url'])): ?>
              <a href="<?= e(safe_url($p['youtube_url']) ?? '#') ?>" target="_blank" rel="noopener noreferrer"
                 class="glass-badge badge-rose hover:brightness-110">▶️ Watch</a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Footer: Share + Admin Actions -->
        <div class="pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs">
          <?php if ($p['visibility'] === 'public' && $p['status'] === 'published'): ?>
            <div class="flex flex-wrap items-center gap-1.5">
              <button type="button" onclick="copyShareLink('<?= e($shareUrl) ?>')" class="icon-pill px-2.5 h-7 text-[11px]">🔗 Copy</button>
              <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer" class="icon-pill px-2.5 h-7 text-[11px]">FB</a>
              <a href="https://wa.me/?text=<?= rawurlencode($p['title'] . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer" class="icon-pill px-2.5 h-7 text-[11px]">WA</a>
            </div>
          <?php else: ?>
            <span class="text-[11px] muted-text">🔒 শুধুমাত্র আপনি দেখবেন</span>
          <?php endif; ?>

          <?php if ($isAdmin): ?>
            <div class="flex items-center gap-1.5">
              <a href="<?= e(route_url('journal', ['edit' => $pid])) ?>#post-form" class="icon-pill px-2.5 h-7 text-[11px]">✏️ Edit</a>
              <form method="post" onsubmit="return confirm('এই পোস্টটি মুছে ফেলবেন?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_post">
                <input type="hidden" name="post_id" value="<?= $pid ?>">
                <button type="submit" class="icon-pill px-2.5 h-7 text-[11px] hover:bg-rose-500/20">🗑️</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
  (function () {
    const list = document.getElementById('journal-list');
    const bCards = document.getElementById('jview-btn-cards');
    const bTime = document.getElementById('jview-btn-timeline');

    window.setJournalView = function (mode) {
      const m = mode === 'timeline' ? 'timeline' : 'cards';
      try { localStorage.setItem('atosh_journal_view', m); } catch (e) {}
      if (list) {
        if (m === 'timeline') {
          list.className = 'relative pl-6 sm:pl-8 border-l-2 border-indigo-500/40 space-y-5';
        } else {
          list.className = 'grid grid-cols-1 lg:grid-cols-2 gap-5';
        }
      }
      if (bCards && bTime) {
        bCards.className = m === 'cards' ? 'px-3 py-1 rounded-lg font-semibold bg-indigo-500 text-white' : 'px-3 py-1 rounded-lg font-semibold muted-text hover:text-white';
        bTime.className = m === 'timeline' ? 'px-3 py-1 rounded-lg font-semibold bg-indigo-500 text-white' : 'px-3 py-1 rounded-lg font-semibold muted-text hover:text-white';
      }
    };

    try { window.setJournalView(localStorage.getItem('atosh_journal_view') || 'cards'); } catch (e) { window.setJournalView('cards'); }

    const s = document.getElementById('journal-search');
    if (s) {
      s.addEventListener('input', () => {
        const q = s.value.trim().toLowerCase();
        document.querySelectorAll('[data-journal-item]').forEach((el) => {
          el.classList.toggle('hidden', q !== '' && !(el.dataset.search || '').includes(q));
        });
      });
    }
  })();
</script>

<?php require APP_ROOT . '/includes/footer.php'; ?>
