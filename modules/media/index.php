<?php
/**
 * Hybrid Media Playlist / Album Hub
 * Each Universe acts like a YouTube Playlist / Photo Album combining:
 * - Hardened local image & short video uploads (uploads/.htaccess protected)
 * - YouTube & Google Drive embeds
 */

$pdo = get_db();
require_once APP_ROOT . '/includes/media_helper.php';

$lang = current_lang();
$isAdmin = is_admin();
$tableReady = has_db_table($pdo, 'universe_media');

$universeFilter = (int)($_GET['universe_id'] ?? 0);
$typeFilter = trim((string)($_GET['media_type'] ?? ''));

// -------------------------------------------------------------------------
// HANDLE UPLOAD / EMBED / DELETE
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableReady) {
    require_csrf();
    require_admin(false);
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'add_media') {
        $univId = (int)($_POST['universe_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $caption = trim((string)($_POST['caption'] ?? ''));
        $sourceMode = (string)($_POST['source_mode'] ?? 'embed');
        $visibility = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';

        if ($univId <= 0 || $title === '') {
            set_flash('error', 'অনুগ্রহ করে ইউনিভার্স নির্বাচন করুন এবং মিডিয়ার শিরোনাম দিন।');
            redirect(route_url('media', $universeFilter > 0 ? ['universe_id' => $universeFilter] : []));
        }

        $maxOrderStmt = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) FROM universe_media WHERE universe_id = ?');
        $maxOrderStmt->execute([$univId]);
        $nextOrder = ((int)$maxOrderStmt->fetchColumn()) + 1;

        if ($sourceMode === 'upload') {
            $res = handle_secure_media_upload($_FILES['media_file'] ?? []);
            if (!$res['ok']) {
                set_flash('error', $res['error']);
                redirect(route_url('media', ['universe_id' => $univId]));
            }
            $pdo->prepare(
                'INSERT INTO universe_media (universe_id, title, media_type, file_path, caption, sort_order, visibility)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$univId, $title, $res['media_type'], $res['file_path'], $caption, $nextOrder, $visibility]);
            set_flash('success', 'ফাইল নিরাপদে আপলোড হয়ে প্লেলিস্টে যুক্ত হয়েছে! ✅');
        } else {
            $rawUrl = trim((string)($_POST['embed_url'] ?? ''));
            $requestedType = (string)($_POST['embed_hint'] ?? 'youtube');
            $parsed = parse_media_embed($rawUrl, $requestedType);
            if (!$parsed['ok']) {
                set_flash('error', $parsed['error']);
                redirect(route_url('media', ['universe_id' => $univId]));
            }
            $pdo->prepare(
                'INSERT INTO universe_media (universe_id, title, media_type, embed_url, thumbnail_url, caption, sort_order, visibility)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $univId, $title, $parsed['media_type'], $parsed['embed_url'],
                $parsed['thumbnail_url'], $caption, $nextOrder, $visibility
            ]);
            set_flash('success', 'ভিডিও/লিংক প্লেলিস্টে যুক্ত হয়েছে! ▶️');
        }
        redirect(route_url('media', ['universe_id' => $univId]));
    }

    if ($action === 'delete_media') {
        $mid = (int)($_POST['media_id'] ?? 0);
        if ($mid > 0) {
            $st = $pdo->prepare('SELECT file_path FROM universe_media WHERE id = ? LIMIT 1');
            $st->execute([$mid]);
            $row = $st->fetch();
            if ($row) {
                delete_local_upload($row['file_path'] ?? null);
                $pdo->prepare('DELETE FROM universe_media WHERE id = ?')->execute([$mid]);
                set_flash('info', 'মিডিয়া আইটেমটি মুছে ফেলা হয়েছে।');
            }
        }
        redirect(route_url('media', $universeFilter > 0 ? ['universe_id' => $universeFilter] : []));
    }
}

$visWhere = visibility_sql_clause($pdo, '', true);
$universes = $pdo->query("SELECT id, title_bn, title_en, icon FROM universes{$visWhere} ORDER BY is_idea_spark ASC, id ASC")->fetchAll();

$items = [];
if ($tableReady) {
    $where = [];
    $params = [];
    if (!$isAdmin) {
        if (has_universe_column($pdo, 'visibility')) {
            $where[] = "u.visibility = 'public'";
        }
        $where[] = "m.visibility = 'public'";
    }
    if ($universeFilter > 0) {
        $where[] = 'm.universe_id = ?';
        $params[] = $universeFilter;
    }
    if (in_array($typeFilter, ['upload_image', 'upload_video', 'youtube', 'drive', 'external'], true)) {
        $where[] = 'm.media_type = ?';
        $params[] = $typeFilter;
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare(
        "SELECT m.*, u.title_bn, u.title_en, u.icon
         FROM universe_media m
         JOIN universes u ON u.id = m.universe_id
         {$whereSql}
         ORDER BY m.universe_id ASC, m.sort_order ASC, m.id DESC"
    );
    $stmt->execute($params);
    $items = $stmt->fetchAll();
}

// Prepare JSON playlist for interactive player stage
$playlistData = [];
foreach ($items as $it) {
    $isLocal = !empty($it['file_path']);
    $playlistData[] = [
        'id'        => (int)$it['id'],
        'title'     => (string)$it['title'],
        'type'      => (string)$it['media_type'],
        'src'       => $isLocal ? base_url($it['file_path']) : (string)($it['embed_url'] ?? ''),
        'thumb'     => !empty($it['thumbnail_url'])
            ? (string)$it['thumbnail_url']
            : ($it['media_type'] === 'upload_image' && $isLocal ? base_url($it['file_path']) : ''),
        'caption'   => (string)($it['caption'] ?? ''),
        'universe'  => (string)($it['icon'] . ' ' . universe_title($it, $lang)),
    ];
}

$pageTitle = 'Media Playlist & Albums';
$activeRoute = 'media';
require APP_ROOT . '/includes/header.php';
?>

<!-- Header -->
<section class="glass-card rounded-3xl p-6 mb-6">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2.5">
        <span>🎞️</span>
        <span class="gradient-text" data-bn="মিডিয়া প্লেলিস্ট ও অ্যালবাম হাব" data-en="Media Playlist &amp; Album Hub">
          <?= $lang === 'en' ? 'Media Playlist & Album Hub' : 'মিডিয়া প্লেলিস্ট ও অ্যালবাম হাব' ?>
        </span>
      </h1>
      <p class="text-xs sm:text-sm muted-text mt-1.5"
         data-bn="প্রতিটি ইউনিভার্স একটি YouTube প্লেলিস্ট / ছবির অ্যালবামের মতো — নিরাপদ লোকাল আপলোড + YouTube ও Google Drive এম্বেড।"
         data-en="Every Universe works like a YouTube playlist / photo album — secure local uploads + YouTube &amp; Google Drive embeds.">
        <?= $lang === 'en'
            ? 'Every Universe works like a YouTube playlist / photo album — secure local uploads + YouTube & Google Drive embeds.'
            : 'প্রতিটি ইউনিভার্স একটি YouTube প্লেলিস্ট / ছবির অ্যালবামের মতো — নিরাপদ লোকাল আপলোড + YouTube ও Google Drive এম্বেড।' ?>
      </p>
    </div>

    <div class="flex flex-wrap gap-2 text-xs">
      <span class="glass-subtle rounded-full px-3 py-1.5">🔒 Protected Uploads (`.htaccess` + MIME)</span>
      <span class="glass-subtle rounded-full px-3 py-1.5">🎞️ <?= count($items) ?> items</span>
    </div>
  </div>
</section>

<?php if (!$tableReady): ?>
  <div class="glass-card rounded-2xl p-4 mb-6 border border-amber-400/40 bg-amber-500/10 text-sm text-amber-200 flex items-center justify-between gap-3">
    <span>⚡ মিডিয়া অ্যালবাম চালু করতে আগে Admin Panel থেকে <strong>Run v2 Upgrade</strong> চালান।</span>
    <?php if ($isAdmin): ?>
      <a href="<?= e(route_url('admin', ['tab' => 'system'])) ?>" class="btn-primary px-4 py-1.5 text-xs">Upgrade →</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<!-- Album / Playlist Selector Pills -->
<div class="flex items-center gap-2 overflow-x-auto pb-2 mb-5 text-xs">
  <a href="<?= e(route_url('media')) ?>"
     class="tab-btn <?= $universeFilter === 0 ? 'active' : '' ?> whitespace-nowrap">
    🌌 সব অ্যালবাম
  </a>
  <?php foreach ($universes as $u): ?>
    <a href="<?= e(route_url('media', ['universe_id' => (int)$u['id']])) ?>"
       class="tab-btn <?= $universeFilter === (int)$u['id'] ? 'active' : '' ?> whitespace-nowrap">
      <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Admin Upload / Embed Drawer -->
<?php if ($isAdmin && $tableReady): ?>
  <details class="glass-card rounded-2xl mb-6 overflow-hidden">
    <summary class="px-5 py-4 cursor-pointer font-display font-bold flex items-center justify-between hover:bg-white/5 transition">
      <span>➕ নতুন ছবি / ছোট ভিডিও আপলোড অথবা YouTube / Drive এম্বেড করুন</span>
      <span class="text-xs muted-text">JPG/PNG/WebP/GIF ≤ 8MB · MP4/WebM/MOV ≤ 50MB</span>
    </summary>
    <form method="post" enctype="multipart/form-data" class="p-5 pt-2 border-t border-white/10 space-y-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_media">

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
          <label class="form-label">ইউনিভার্স (অ্যালবাম / প্লেলিস্ট) *</label>
          <select name="universe_id" required class="form-input">
            <?php foreach ($universes as $u): ?>
              <option value="<?= (int)$u['id'] ?>" <?= $universeFilter === (int)$u['id'] ? 'selected' : '' ?>>
                <?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label">শিরোনাম *</label>
          <input type="text" name="title" required class="form-input" placeholder="যেমন: মাশরুম হারভেস্ট ডে-১৫ / প্রথম টেলিস্কোপ টেস্ট">
        </div>
        <div>
          <label class="form-label">ভিজিবিলিটি</label>
          <select name="visibility" class="form-input">
            <option value="public">🌐 Public</option>
            <option value="private">🔒 Private (Admin)</option>
          </select>
        </div>
      </div>

      <!-- Source Mode Switch -->
      <div class="flex flex-wrap gap-3 text-xs">
        <label class="glass-subtle px-4 py-2 rounded-xl cursor-pointer flex items-center gap-2">
          <input type="radio" name="source_mode" value="embed" checked onchange="toggleMediaSourceMode('embed')">
          <span>▶️ YouTube / Google Drive / External Link (বড় ভিডিওর জন্য সেরা)</span>
        </label>
        <label class="glass-subtle px-4 py-2 rounded-xl cursor-pointer flex items-center gap-2">
          <input type="radio" name="source_mode" value="upload" onchange="toggleMediaSourceMode('upload')">
          <span>📤 লোকাল ছবি / ছোট ভিডিও আপলোড</span>
        </label>
      </div>

      <div id="media-embed-box" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2">
          <label class="form-label">YouTube / Google Drive / Video URL</label>
          <input type="url" name="embed_url" class="form-input" placeholder="https://www.youtube.com/watch?v=... বা https://drive.google.com/file/d/...">
        </div>
        <div>
          <label class="form-label">লিংক ধরন</label>
          <select name="embed_hint" class="form-input">
            <option value="youtube">YouTube Video / Shorts / Playlist</option>
            <option value="drive">Google Drive Preview</option>
            <option value="external">Other Link</option>
          </select>
        </div>
      </div>

      <div id="media-upload-box" class="hidden">
        <label class="form-label">ফাইল নির্বাচন করুন (JPG, PNG, WebP, GIF, MP4, WebM, MOV)</label>
        <input type="file" name="media_file" accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.mov" class="form-input text-xs">
      </div>

      <div>
        <label class="form-label">ক্যাপশন / নোট (ঐচ্ছিক)</label>
        <textarea name="caption" rows="2" class="form-input" placeholder="এই ছবি বা ভিডিওর পেছনের গল্প..."></textarea>
      </div>

      <div class="flex justify-end">
        <button type="submit" class="btn-primary px-6 py-2 text-sm">🚀 প্লেলিস্টে যোগ করুন</button>
      </div>
    </form>
  </details>
<?php endif; ?>

<!-- Interactive Playlist Stage -->
<?php if (empty($items)): ?>
  <div class="glass-card rounded-2xl p-10 text-center">
    <div class="text-4xl mb-3">📺</div>
    <h3 class="font-display font-bold text-lg">এই অ্যালবামে এখনো কোনো ছবি বা ভিডিও নেই</h3>
    <p class="text-sm muted-text mt-1">উপরের ফর্ম থেকে ছবি/ভিডিও আপলোড অথবা YouTube/Drive লিংক যোগ করুন।</p>
  </div>
<?php else: ?>
  <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Main Player Stage -->
    <div class="xl:col-span-2 space-y-4">
      <div class="glass-card rounded-2xl overflow-hidden">
        <div id="playlist-stage" class="aspect-video bg-black/60 flex items-center justify-center relative">
          <span class="text-sm muted-text">প্লে করতে ডানদিকের প্লেলিস্ট থেকে নির্বাচন করুন</span>
        </div>
        <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
          <div>
            <div id="playlist-meta" class="text-xs text-cyan-400 font-semibold mb-1"></div>
            <h2 id="playlist-title" class="font-display font-bold text-lg sm:text-xl"></h2>
            <p id="playlist-caption" class="text-sm secondary-text mt-1.5"></p>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="stepPlaylist(-1)" class="btn-glass px-3 py-1.5 text-xs">← Prev</button>
            <button type="button" onclick="stepPlaylist(1)" class="btn-primary px-3 py-1.5 text-xs">Next →</button>
          </div>
        </div>
      </div>

      <!-- Album Grid Preview -->
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-3.5">
        <?php foreach ($items as $idx => $it):
            $meta = get_media_type_meta((string)$it['media_type']);
            $thumb = !empty($it['thumbnail_url'])
                ? $it['thumbnail_url']
                : ($it['media_type'] === 'upload_image' && !empty($it['file_path']) ? base_url($it['file_path']) : '');
        ?>
          <div class="glass-card glass-card-interactive rounded-xl overflow-hidden cursor-pointer group"
               onclick="playPlaylistIndex(<?= $idx ?>)">
            <div class="aspect-video bg-slate-900/70 relative flex items-center justify-center overflow-hidden">
              <?php if ($thumb !== ''): ?>
                <img src="<?= e($thumb) ?>" alt="<?= e($it['title']) ?>" loading="lazy"
                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
              <?php else: ?>
                <span class="text-3xl"><?= $meta['icon'] ?></span>
              <?php endif; ?>
              <span class="absolute top-2 left-2 glass-badge <?= e($meta['class']) ?> text-[10px]">
                <?= $meta['icon'] ?> <?= e($meta['en']) ?>
              </span>
              <?php if ($it['visibility'] === 'private'): ?>
                <span class="absolute top-2 right-2 glass-badge badge-rose text-[10px]">🔒</span>
              <?php endif; ?>
            </div>
            <div class="p-2.5">
              <div class="text-xs font-semibold truncate"><?= e($it['title']) ?></div>
              <div class="text-[11px] muted-text truncate"><?= e($it['icon'] . ' ' . universe_title($it, $lang)) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Right Sidebar: YouTube-Style Playlist Queue -->
    <aside class="glass-card rounded-2xl overflow-hidden flex flex-col max-h-[760px]">
      <div class="p-4 border-b border-white/10 font-display font-bold flex items-center justify-between">
        <span>📑 প্লেলিস্ট কিউ (<?= count($items) ?>)</span>
        <span class="text-xs muted-text" id="playlist-counter">1 / <?= count($items) ?></span>
      </div>
      <div class="divide-y divide-white/10 overflow-y-auto flex-1">
        <?php foreach ($items as $idx => $it):
            $mid = (int)$it['id'];
            $meta = get_media_type_meta((string)$it['media_type']);
        ?>
          <div class="p-3 flex items-center gap-2.5 hover:bg-white/5 transition" data-pl-row="<?= $idx ?>">
            <button type="button" onclick="playPlaylistIndex(<?= $idx ?>)"
                    class="flex-1 flex items-center gap-2.5 text-left min-w-0">
              <span class="w-6 text-center text-xs font-mono muted-text"><?= $idx + 1 ?></span>
              <div class="min-w-0">
                <div class="text-xs font-semibold truncate"><?= e($it['title']) ?></div>
                <div class="text-[10px] muted-text truncate">
                  <?= $meta['icon'] ?> <?= e($meta['bn']) ?> · <?= e($it['icon'] . ' ' . universe_title($it, $lang)) ?>
                </div>
              </div>
            </button>
            <?php if ($isAdmin): ?>
              <div class="flex items-center gap-1 shrink-0">
                <button type="button" onclick="moveMediaItem(<?= $mid ?>, 'up')" class="icon-pill w-6 h-6 text-[10px]" title="Move up">↑</button>
                <button type="button" onclick="moveMediaItem(<?= $mid ?>, 'down')" class="icon-pill w-6 h-6 text-[10px]" title="Move down">↓</button>
                <form method="post" onsubmit="return confirm('এই মিডিয়াটি মুছে ফেলবেন?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_media">
                  <input type="hidden" name="media_id" value="<?= $mid ?>">
                  <button type="submit" class="icon-pill w-6 h-6 text-[10px] hover:bg-rose-500/20" title="Delete">🗑️</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </aside>
  </div>

  <script>
    const PLAYLIST_ITEMS = <?= json_encode($playlistData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    let currentPlIdx = 0;

    function toggleMediaSourceMode(mode) {
      document.getElementById('media-embed-box').classList.toggle('hidden', mode !== 'embed');
      document.getElementById('media-upload-box').classList.toggle('hidden', mode !== 'upload');
    }

    function playPlaylistIndex(idx) {
      if (!PLAYLIST_ITEMS.length) return;
      currentPlIdx = (idx + PLAYLIST_ITEMS.length) % PLAYLIST_ITEMS.length;
      const item = PLAYLIST_ITEMS[currentPlIdx];
      const stage = document.getElementById('playlist-stage');
      stage.innerHTML = '';

      if (item.type === 'upload_image') {
        const img = document.createElement('img');
        img.src = item.src;
        img.alt = item.title;
        img.className = 'w-full h-full object-contain bg-black';
        stage.appendChild(img);
      } else if (item.type === 'upload_video') {
        const vid = document.createElement('video');
        vid.src = item.src;
        vid.controls = true;
        vid.playsInline = true;
        vid.className = 'w-full h-full bg-black';
        stage.appendChild(vid);
      } else if (item.type === 'youtube' || item.type === 'drive') {
        const ifr = document.createElement('iframe');
        ifr.src = item.src;
        ifr.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
        ifr.allowFullscreen = true;
        ifr.className = 'w-full h-full border-0';
        stage.appendChild(ifr);
      } else {
        const a = document.createElement('a');
        a.href = item.src;
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        a.className = 'btn-primary px-6 py-3 text-sm';
        a.textContent = '🔗 Open External Media →';
        stage.appendChild(a);
      }

      document.getElementById('playlist-meta').textContent = item.universe;
      document.getElementById('playlist-title').textContent = item.title;
      document.getElementById('playlist-caption').textContent = item.caption || '';
      document.getElementById('playlist-counter').textContent = `${currentPlIdx + 1} / ${PLAYLIST_ITEMS.length}`;

      document.querySelectorAll('[data-pl-row]').forEach((el) => {
        el.classList.toggle('bg-indigo-500/20', Number(el.dataset.plRow) === currentPlIdx);
      });
    }

    function stepPlaylist(delta) {
      playPlaylistIndex(currentPlIdx + delta);
    }

    playPlaylistIndex(0);
  </script>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
