<?php
/**
 * Visual Parallel Universe Branch Map (Multiverse Fork Tree)
 * Visualizes how decisions fork new Parallel Universes from existing timelines
 * and lets Admin fork a brand-new linked universe in one step.
 */

$pdo = get_db();
require_once APP_ROOT . '/includes/security.php';

$lang = current_lang();
$isAdmin = is_admin();
$hasBranchCols = has_universe_column($pdo, 'parent_universe_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $hasBranchCols) {
    require_csrf();
    require_admin(false);
    $action = (string)($_POST['mv_action'] ?? '');

    if ($action === 'fork_universe') {
        $parentId = (int)($_POST['parent_universe_id'] ?? 0);
        $parentVal = $parentId > 0 ? $parentId : null;
        $titleBn = trim((string)($_POST['title_bn'] ?? ''));
        $titleEn = trim((string)($_POST['title_en'] ?? ''));
        $icon = trim((string)($_POST['icon'] ?? '⚡')) ?: '⚡';
        $reason = trim((string)($_POST['fork_reason'] ?? ''));
        $category = trim((string)($_POST['category'] ?? 'General'));
        $type = array_key_exists($_POST['universe_type'] ?? '', get_universe_types_list()) ? $_POST['universe_type'] : 'idea_spark';
        $vis = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
        $nowDt = date('Y-m-d H:i:s');

        if ($titleBn === '' && $titleEn === '') {
            set_flash('error', 'নতুন প্যারালাল ইউনিভার্সের নাম দিন।');
        } else {
            if ($titleBn === '') $titleBn = $titleEn;
            if ($titleEn === '') $titleEn = $titleBn;
            $pdo->prepare(
                'INSERT INTO universes
                 (parent_universe_id, title_bn, title_en, icon, category, universe_type, visibility,
                  start_date, description, fork_reason, fork_date, is_idea_spark, is_demo, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, "exploring")'
            )->execute([
                $parentVal, $titleBn, $titleEn, $icon, $category, $type, $vis,
                date('Y-m-d'), $reason, $reason, $nowDt, $type === 'idea_spark' ? 1 : 0
            ]);
            $newId = (int)$pdo->lastInsertId();

            // Auto-log a timestamped decision moment in Journal
            if (has_db_table($pdo, 'universe_posts')) {
                $pdo->prepare(
                    'INSERT INTO universe_posts
                     (universe_id, title, post_type, content, decision_reason, lifestyle_mood, event_date, event_time, tags, visibility, status)
                     VALUES (?, ?, "decision", ?, ?, "নতুন অধ্যায়", ?, ?, "fork,parallel-universe,decision", ?, "published")'
                )->execute([
                    $newId,
                    "⚡ প্যারালাল ইউনিভার্স তৈরি: {$titleBn}",
                    "একটি নতুন সিদ্ধান্তের ফলে এই সমান্তরাল ইউনিভার্সটি শাখা হিসেবে তৈরি হয়েছে।",
                    $reason,
                    date('Y-m-d'),
                    $nowDt,
                    $vis,
                ]);
            }
            log_activity($pdo, 'universe_fork', "Forked #{$newId} ({$titleEn}) from parent #" . ($parentVal ?? 0));
            set_flash('success', 'নতুন প্যারালাল ইউনিভার্স শাখা হিসেবে তৈরি হয়েছে! ⚡');
            redirect(route_url('multiverse'));
        }
    }

    if ($action === 'link_parent') {
        $uid = (int)($_POST['universe_id'] ?? 0);
        $pid = (int)($_POST['parent_universe_id'] ?? 0);
        $reason = trim((string)($_POST['fork_reason'] ?? ''));
        if ($uid > 0 && $uid !== $pid) {
            $pdo->prepare('UPDATE universes SET parent_universe_id = ?, fork_reason = ? WHERE id = ?')
                ->execute([$pid > 0 ? $pid : null, $reason, $uid]);
            set_flash('success', 'শাখা সংযোগ আপডেট হয়েছে! 🌿');
        }
        redirect(route_url('multiverse'));
    }
}

$all = fetch_all_universes_with_stats($pdo);
$byId = [];
$children = [];
foreach ($all as $u) {
    $byId[(int)$u['id']] = $u;
}
foreach ($all as $u) {
    $pid = (int)($u['parent_universe_id'] ?? 0);
    if ($pid > 0 && isset($byId[$pid]) && $pid !== (int)$u['id']) {
        $children[$pid][] = $u;
    } else {
        $children[0][] = $u;
    }
}

/**
 * Recursively render clean visual decision branches with SVG-inspired connectors.
 */
function render_branch_tree(array $nodes, array $children, string $lang, bool $isAdmin, int $depth = 0): void
{
    foreach ($nodes as $u) {
        $uid = (int)$u['id'];
        $kids = $children[$uid] ?? [];
        $visBadge = (($u['visibility'] ?? 'public') === 'private') ? '🔒' : '';
        $ended = is_ended_universe($u);
        $cardBorder = $ended ? 'border-dashed border-rose-400/40 opacity-65' : ($depth === 0 ? 'border-indigo-400/35' : 'border-cyan-400/25');
        echo '<div class="' . ($depth > 0 ? 'relative pl-6 sm:pl-9 mt-3 before:content-[""] before:absolute before:left-0 before:top-6 before:w-5 sm:before:w-7 before:h-px before:bg-cyan-400/50' : 'mb-5') . '">';
        echo '<div class="glass-card glass-card-interactive rounded-2xl p-4 border ' . $cardBorder . '">';
        echo '  <div class="flex flex-wrap items-start justify-between gap-3">';
        echo '    <div class="flex items-start gap-3 min-w-0">';
        echo '      <div class="w-11 h-11 rounded-xl glass-subtle flex items-center justify-center text-2xl shrink-0">' . e($u['icon']) . '</div>';
        echo '      <div class="min-w-0">';
        echo '        <a href="' . e(route_url('universe_view', ['id' => $uid])) . '" class="font-display font-bold text-base hover:text-cyan-400 transition ' . ($ended ? 'line-through decoration-rose-400/60' : '') . '">' . e(universe_title($u, $lang)) . ' ' . $visBadge . '</a>';
        echo '        <div class="flex flex-wrap items-center gap-1.5 mt-1">';
        echo '          ' . render_type_badge((string)($u['universe_type'] ?? 'active_career'));
        echo '          ' . render_badge((string)$u['status']);
        echo '          <span class="text-[11px] text-indigo-300 font-bold">' . (int)$u['progress_percent'] . '%</span>';
        echo '        </div>';
        if (!empty($u['fork_reason']) && $depth > 0) {
            echo '        <div class="mt-2 text-xs text-amber-300/95 bg-amber-500/10 border border-amber-400/20 rounded-lg px-2.5 py-1.5">⚡ সিদ্ধান্ত: ' . e($u['fork_reason']) . '</div>';
        }
        echo '      </div>';
        echo '    </div>';
        echo '    <div class="flex items-center gap-1.5 shrink-0">';
        echo '      <a href="' . e(route_url('universe_view', ['id' => $uid])) . '" class="icon-pill px-2.5 h-8 text-xs">Open →</a>';
        if ($isAdmin) {
            echo '      <button type="button" onclick="openForkModal(' . $uid . ', ' . e(json_encode(universe_title($u, $lang), JSON_UNESCAPED_UNICODE)) . ')" class="btn-glass px-2.5 h-8 text-xs text-amber-300">⚡ Fork</button>';
        }
        echo '    </div>';
        echo '  </div>';
        echo '</div>';

        if (!empty($kids)) {
            echo '<div class="ml-4 sm:ml-6 border-l-2 border-cyan-400/35 pt-1">';
            render_branch_tree($kids, $children, $lang, $isAdmin, $depth + 1);
            echo '</div>';
        }
        echo '</div>';
    }
}

$pageTitle = 'Multiverse Decision Branch Map';
$activeRoute = 'multiverse';
$seoMeta = [
    'title'       => 'Multiverse Branch Map — ' . APP_NAME_EN,
    'description' => 'Visual timeline showing how life decisions fork into parallel universes — from coding & teaching to Gita School, cybersecurity, Sohoj Web, and seasonal farming.',
];
require APP_ROOT . '/includes/header.php';
?>

<!-- Header -->
<section class="glass-card rounded-3xl p-6 mb-6">
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl sm:text-3xl font-display font-bold flex items-center gap-2.5">
        <span>🌳</span>
        <span class="gradient-text">প্যারালাল ইউনিভার্স ব্রাঞ্চ ম্যাপ (Multiverse Tree)</span>
      </h1>
      <p class="text-xs sm:text-sm muted-text mt-1.5 max-w-2xl">
        হঠাৎ একটি সিদ্ধান্ত নিলে কীভাবে একটি মূল জীবনধারা থেকে নতুন প্যারালাল ইউনিভার্সের শাখা তৈরি হয় — এখানে ভিজুয়ালি দেখুন ও যেকোনো ইউনিভার্স থেকে নতুন শাখা (Fork) তৈরি করুন!
      </p>
    </div>
    <?php if ($isAdmin && $hasBranchCols): ?>
      <button type="button" onclick="openForkModal(0, 'মূল টাইমলাইন')" class="btn-primary px-5 py-2.5 text-xs sm:text-sm shrink-0">
        ⚡ নতুন সিদ্ধান্ত শাখা (Fork) তৈরি
      </button>
    <?php endif; ?>
  </div>
</section>

<?php if (!$hasBranchCols): ?>
  <div class="glass-card rounded-2xl p-5 mb-6 border border-amber-400/40 bg-amber-500/10 text-sm text-amber-200 flex items-center justify-between">
    <span>⚡ মাল্টিভার্স ব্রাঞ্চিং চালু করতে Admin Panel থেকে <strong>Run v3 Upgrade</strong> চালান।</span>
    <?php if ($isAdmin): ?><a href="<?= e(route_url('admin', ['tab' => 'system'])) ?>" class="btn-primary px-4 py-1.5 text-xs">Upgrade →</a><?php endif; ?>
  </div>
<?php endif; ?>

<!-- Visual Branch Tree -->
<section class="mb-8">
  <?php render_branch_tree($children[0] ?? [], $children, $lang, $isAdmin && $hasBranchCols); ?>
</section>

<!-- Admin Linker Tool -->
<?php if ($isAdmin && $hasBranchCols): ?>
  <section class="glass-card rounded-2xl p-5">
    <h2 class="font-display font-bold text-base mb-3">🔗 বিদ্যমান ইউনিভার্সকে প্যারেন্ট শাখার সাথে যুক্ত/পরিবর্তন করুন</h2>
    <form method="post" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="mv_action" value="link_parent">
      <div>
        <label class="form-label text-xs">চাইল্ড ইউনিভার্স</label>
        <select name="universe_id" class="form-input text-xs">
          <?php foreach ($all as $u): ?>
            <option value="<?= (int)$u['id'] ?>"><?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label text-xs">প্যারেন্ট (মূল) ইউনিভার্স</label>
        <select name="parent_universe_id" class="form-input text-xs">
          <option value="0">— মূল রুট (Root) —</option>
          <?php foreach ($all as $u): ?>
            <option value="<?= (int)$u['id'] ?>"><?= e($u['icon'] . ' ' . universe_title($u, $lang)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="form-label text-xs">সিদ্ধান্তের কারণ</label>
        <input type="text" name="fork_reason" class="form-input text-xs" placeholder="কেন এই শাখা তৈরি হলো?">
      </div>
      <button type="submit" class="btn-primary py-2 text-xs">সংযোগ সেভ করুন</button>
    </form>
  </section>

  <!-- Fork Modal -->
  <div id="fork-modal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex items-center justify-center p-4" onclick="if(event.target===this) closeForkModal()">
    <form method="post" class="glass-card rounded-2xl p-6 max-w-lg w-full space-y-4 border border-cyan-400/35">
      <?= csrf_field() ?>
      <input type="hidden" name="mv_action" value="fork_universe">
      <input type="hidden" name="parent_universe_id" id="fork-parent-id" value="0">
      <div class="flex items-start justify-between gap-2">
        <div>
          <h3 class="font-display font-bold text-lg">⚡ নতুন প্যারালাল ইউনিভার্স (Fork)</h3>
          <p class="text-xs muted-text mt-0.5">উৎস: <strong id="fork-parent-name" class="text-cyan-300">মূল টাইমলাইন</strong></p>
        </div>
        <button type="button" onclick="closeForkModal()" class="text-xl opacity-70 hover:opacity-100">&times;</button>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
          <label class="form-label">নতুন ইউনিভার্স (বাংলা) *</label>
          <input type="text" name="title_bn" required class="form-input text-sm" placeholder="যেমন: অ্যাস্ট্রো-ফটোগ্রাফি চ্যানেল">
        </div>
        <div>
          <label class="form-label">Title (English)</label>
          <input type="text" name="title_en" class="form-input text-sm" placeholder="e.g. Astrophotography Channel">
        </div>
      </div>
      <div class="grid grid-cols-3 gap-3">
        <div>
          <label class="form-label">আইকন</label>
          <input type="text" name="icon" value="⚡" class="form-input text-center text-lg">
        </div>
        <div>
          <label class="form-label">ধরন</label>
          <select name="universe_type" class="form-input text-xs">
            <?php foreach (get_universe_types_list() as $tk => $tm): ?>
              <option value="<?= e($tk) ?>"><?= e($tm['icon'] . ' ' . $tm['en']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="form-label">ভিজিবিলিটি</label>
          <select name="visibility" class="form-input text-xs">
            <option value="public">Public</option>
            <option value="private">Private</option>
          </select>
        </div>
      </div>
      <div>
        <label class="form-label">কোন সিদ্ধান্তের কারণে এই শাখা তৈরি হলো? *</label>
        <textarea name="fork_reason" required rows="2" class="form-input text-sm" placeholder="এটি স্বয়ংক্রিয়ভাবে টাইমলাইনে একটি Decision Post হিসেবেও সেভ হবে!"></textarea>
      </div>
      <div class="flex justify-end gap-2">
        <button type="button" onclick="closeForkModal()" class="btn-glass px-4 py-2 text-xs">Cancel</button>
        <button type="submit" class="btn-primary px-5 py-2 text-xs">⚡ Fork তৈরি করুন</button>
      </div>
    </form>
  </div>

  <script>
    function openForkModal(id, name) {
      document.getElementById('fork-parent-id').value = id;
      document.getElementById('fork-parent-name').textContent = name;
      document.getElementById('fork-modal').classList.remove('hidden');
    }
    function closeForkModal() {
      document.getElementById('fork-modal').classList.add('hidden');
    }
  </script>
<?php endif; ?>

<?php require APP_ROOT . '/includes/footer.php'; ?>
