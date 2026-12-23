<?php
/**
 * JSON API Endpoints for Live AJAX Status Toggles, Quick-Add Sparks,
 * Savings Updates, Step Reordering & Language Preference.
 */

declare(strict_types=1);

define('API_MODE', true);
require_once dirname(__DIR__) . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '{}', true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = (string)($input['action'] ?? '');

// Language preference update is allowed for both Guests & Admins (with CSRF check)
if ($action === 'set_lang') {
    $lang = ($input['lang'] ?? 'bn') === 'en' ? 'en' : 'bn';
    $_SESSION['lang'] = $lang;
    setcookie('atosh_lang', $lang, [
        'expires'  => time() + 31536000,
        'path'     => '/',
        'samesite' => 'Lax',
    ]);
    json_response(['ok' => true, 'lang' => $lang]);
}

// All mutating data endpoints require valid CSRF & Admin role
$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $input['csrf_token'] ?? '';
if (!verify_csrf($csrfHeader)) {
    json_response(['ok' => false, 'error' => 'Invalid CSRF token. Please reload the page.'], 403);
}
require_admin(true);

$pdo = get_db();

try {
    switch ($action) {
        // -----------------------------------------------------------------
        // 1. QUICK-ADD DREAM / IDEA SPARK
        // -----------------------------------------------------------------
        case 'quick_add_spark':
            $titleBn = trim((string)($input['title_bn'] ?? ''));
            $titleEn = trim((string)($input['title_en'] ?? ''));
            $icon = trim((string)($input['icon'] ?? '✨')) ?: '✨';
            $category = trim((string)($input['category'] ?? 'General')) ?: 'General';
            $targetBudget = max(0, (float)($input['target_budget'] ?? 0));
            $isSpark = isset($input['is_idea_spark']) && (int)$input['is_idea_spark'] === 0 ? 0 : 1;
            $description = trim((string)($input['description'] ?? ''));

            if ($titleBn === '' && $titleEn === '') {
                json_response(['ok' => false, 'error' => 'Title is required / শিরোনাম আবশ্যক।'], 422);
            }
            if ($titleBn === '') $titleBn = $titleEn;
            if ($titleEn === '') $titleEn = $titleBn;

            $stmt = $pdo->prepare(
                'INSERT INTO universes
                 (title_bn, title_en, icon, category, description, is_idea_spark, target_budget, allocated_savings, progress_percent, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, "exploring")'
            );
            $stmt->execute([$titleBn, $titleEn, $icon, $category, $description, $isSpark, $targetBudget]);
            $newId = (int)$pdo->lastInsertId();

            json_response([
                'ok'       => true,
                'id'       => $newId,
                'message'  => $isSpark ? 'নতুন আইডিয়া স্পার্ক সংরক্ষিত হয়েছে! ✨' : 'নতুন ইউনিভার্স তৈরি হয়েছে! 🪐',
                'redirect' => route_url('universe_view', ['id' => $newId]),
            ]);

        // -----------------------------------------------------------------
        // 2. CYCLE ROADMAP STEP STATUS (todo -> in_progress -> done -> todo)
        // -----------------------------------------------------------------
        case 'toggle_roadmap_status':
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT universe_id, status FROM roadmap_steps WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                json_response(['ok' => false, 'error' => 'Roadmap step not found'], 404);
            }
            $next = match ($row['status']) {
                'todo'        => 'in_progress',
                'in_progress' => 'done',
                default       => 'todo',
            };
            $pdo->prepare('UPDATE roadmap_steps SET status = ? WHERE id = ?')->execute([$next, $id]);
            $progress = recalculate_universe_progress($pdo, (int)$row['universe_id']);

            json_response([
                'ok'               => true,
                'new_status'       => $next,
                'badge'            => status_badge_meta($next),
                'progress_percent' => $progress,
                'message'          => 'Step status → ' . ucfirst(str_replace('_', ' ', $next)),
            ]);

        // -----------------------------------------------------------------
        // 3. REORDER ROADMAP STEP (up / down)
        // -----------------------------------------------------------------
        case 'reorder_roadmap_step':
            $id = (int)($input['id'] ?? 0);
            $direction = ($input['direction'] ?? 'up') === 'down' ? 'down' : 'up';

            $stmt = $pdo->prepare('SELECT id, universe_id, step_order FROM roadmap_steps WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $curr = $stmt->fetch();
            if (!$curr) {
                json_response(['ok' => false, 'error' => 'Step not found'], 404);
            }
            $uid = (int)$curr['universe_id'];

            $allStmt = $pdo->prepare('SELECT id FROM roadmap_steps WHERE universe_id = ? ORDER BY step_order ASC, id ASC');
            $allStmt->execute([$uid]);
            $ids = array_map('intval', $allStmt->fetchAll(PDO::FETCH_COLUMN));
            $pos = array_search($id, $ids, true);
            if ($pos !== false) {
                $swapPos = $direction === 'up' ? $pos - 1 : $pos + 1;
                if ($swapPos >= 0 && $swapPos < count($ids)) {
                    $tmp = $ids[$pos];
                    $ids[$pos] = $ids[$swapPos];
                    $ids[$swapPos] = $tmp;
                    $upd = $pdo->prepare('UPDATE roadmap_steps SET step_order = ? WHERE id = ?');
                    foreach ($ids as $i => $stepId) {
                        $upd->execute([$i + 1, $stepId]);
                    }
                }
            }
            json_response(['ok' => true, 'message' => 'Order updated']);

        // -----------------------------------------------------------------
        // 4. TOGGLE EQUIPMENT STATUS (pending <-> purchased)
        // -----------------------------------------------------------------
        case 'toggle_equipment_status':
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM equipment_items WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $item = $stmt->fetch();
            if (!$item) {
                json_response(['ok' => false, 'error' => 'Equipment item not found'], 404);
            }
            $next = $item['status'] === 'purchased' ? 'pending' : 'purchased';
            $pdo->prepare('UPDATE equipment_items SET status = ? WHERE id = ?')->execute([$next, $id]);

            $uid = (int)$item['universe_id'];
            $progress = recalculate_universe_progress($pdo, $uid);
            $uStmt = $pdo->prepare('SELECT * FROM universes WHERE id = ? LIMIT 1');
            $uStmt->execute([$uid]);
            $uRow = $uStmt->fetch() ?: [];
            $fin = get_universe_financials($pdo, $uid, $uRow);

            json_response([
                'ok'               => true,
                'new_status'       => $next,
                'badge'            => status_badge_meta($next),
                'progress_percent' => $progress,
                'financials'       => $fin,
                'message'          => $next === 'purchased' ? 'কেনা হয়েছে হিসেবে চিহ্নিত! ✓' : 'Pending হিসেবে চিহ্নিত',
            ]);

        // -----------------------------------------------------------------
        // 5. CYCLE OBSTACLE STATUS (open -> mitigated -> resolved -> open)
        // -----------------------------------------------------------------
        case 'toggle_obstacle_status':
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT status FROM obstacles WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                json_response(['ok' => false, 'error' => 'Obstacle not found'], 404);
            }
            $next = match ($row['status']) {
                'open'      => 'mitigated',
                'mitigated' => 'resolved',
                default     => 'open',
            };
            $pdo->prepare('UPDATE obstacles SET status = ? WHERE id = ?')->execute([$next, $id]);

            json_response([
                'ok'         => true,
                'new_status' => $next,
                'badge'      => status_badge_meta($next),
                'message'    => 'Obstacle → ' . ucfirst($next),
            ]);

        // -----------------------------------------------------------------
        // 6. CYCLE FEATURE STATUS (planned -> building -> completed -> planned)
        // -----------------------------------------------------------------
        case 'toggle_feature_status':
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT universe_id, status FROM app_features WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                json_response(['ok' => false, 'error' => 'Feature not found'], 404);
            }
            $next = match ($row['status']) {
                'planned'  => 'building',
                'building' => 'completed',
                default    => 'planned',
            };
            $pdo->prepare('UPDATE app_features SET status = ? WHERE id = ?')->execute([$next, $id]);
            $progress = recalculate_universe_progress($pdo, (int)$row['universe_id']);

            json_response([
                'ok'               => true,
                'new_status'       => $next,
                'badge'            => status_badge_meta($next),
                'progress_percent' => $progress,
                'message'          => 'Feature → ' . ucfirst($next),
            ]);

        // -----------------------------------------------------------------
        // 7. UPDATE ALLOCATED SAVINGS
        // -----------------------------------------------------------------
        case 'update_savings':
            $uid = (int)($input['universe_id'] ?? 0);
            $savings = max(0, (float)($input['allocated_savings'] ?? 0));
            $stmt = $pdo->prepare('SELECT * FROM universes WHERE id = ? LIMIT 1');
            $stmt->execute([$uid]);
            $uRow = $stmt->fetch();
            if (!$uRow) {
                json_response(['ok' => false, 'error' => 'Universe not found'], 404);
            }
            if (array_key_exists('target_budget', $input) && $input['target_budget'] !== null) {
                $target = max(0, (float)$input['target_budget']);
                $pdo->prepare('UPDATE universes SET allocated_savings = ?, target_budget = ? WHERE id = ?')
                    ->execute([$savings, $target, $uid]);
                $uRow['target_budget'] = $target;
            } else {
                $pdo->prepare('UPDATE universes SET allocated_savings = ? WHERE id = ?')
                    ->execute([$savings, $uid]);
            }
            $uRow['allocated_savings'] = $savings;
            $fin = get_universe_financials($pdo, $uid, $uRow);

            json_response([
                'ok'         => true,
                'financials' => $fin,
                'message'    => 'জমানো টাকার হিসাব আপডেট হয়েছে! 💰',
            ]);

        // -----------------------------------------------------------------
        // 8. TOGGLE UNIVERSE VISIBILITY (public <-> private)
        // -----------------------------------------------------------------
        case 'toggle_universe_visibility':
            if (!has_universe_column($pdo, 'visibility')) {
                json_response(['ok' => false, 'error' => 'Please run v2 database upgrade first.'], 400);
            }
            $uid = (int)($input['universe_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT visibility FROM universes WHERE id = ? LIMIT 1');
            $stmt->execute([$uid]);
            $curr = $stmt->fetchColumn();
            if ($curr === false) {
                json_response(['ok' => false, 'error' => 'Universe not found'], 404);
            }
            $next = ($curr === 'private') ? 'public' : 'private';
            $pdo->prepare('UPDATE universes SET visibility = ? WHERE id = ?')->execute([$next, $uid]);

            json_response([
                'ok'             => true,
                'new_visibility' => $next,
                'badge'          => status_badge_meta($next),
                'message'        => $next === 'private'
                    ? 'ইউনিভার্সটি এখন প্রাইভেট (শুধু আপনি দেখবেন) 🔒'
                    : 'ইউনিভার্সটি এখন পাবলিক 🌐',
            ]);

        // -----------------------------------------------------------------
        // 9. UPDATE UNIVERSE STATUS (including Collapse / Big Crunch / Void / Abyss)
        // -----------------------------------------------------------------
        case 'update_universe_status':
            $uid = (int)($input['universe_id'] ?? 0);
            $status = (string)($input['status'] ?? '');
            $allowed = get_all_universe_statuses();
            if (!in_array($status, $allowed, true)) {
                json_response(['ok' => false, 'error' => 'Invalid status value'], 422);
            }
            $stmt = $pdo->prepare('SELECT id, title_bn FROM universes WHERE id = ? LIMIT 1');
            $stmt->execute([$uid]);
            $uRow = $stmt->fetch();
            if (!$uRow) {
                json_response(['ok' => false, 'error' => 'Universe not found'], 404);
            }
            if (is_ended_universe($status) && has_universe_column($pdo, 'ended_at')) {
                $reason = trim((string)($input['end_reason'] ?? ''));
                $pdo->prepare('UPDATE universes SET status = ?, end_reason = COALESCE(NULLIF(?, ""), end_reason), ended_at = COALESCE(ended_at, NOW()) WHERE id = ?')
                    ->execute([$status, $reason, $uid]);
            } elseif (!is_ended_universe($status) && has_universe_column($pdo, 'ended_at')) {
                $pdo->prepare('UPDATE universes SET status = ?, ended_at = NULL WHERE id = ?')->execute([$status, $uid]);
            } else {
                $pdo->prepare('UPDATE universes SET status = ? WHERE id = ?')->execute([$status, $uid]);
            }

            json_response([
                'ok'         => true,
                'new_status' => $status,
                'badge'      => status_badge_meta($status),
                'message'    => 'স্ট্যাটাস আপডেট হয়েছে: ' . status_badge_meta($status)['bn'],
            ]);

        // -----------------------------------------------------------------
        // 9b. MOVE UNIVERSE TO A CLUSTER
        // -----------------------------------------------------------------
        case 'move_universe_cluster':
            if (!has_universe_column($pdo, 'cluster_id')) {
                json_response(['ok' => false, 'error' => 'Please run v3.1 upgrade first.'], 400);
            }
            $uid = (int)($input['universe_id'] ?? 0);
            $cid = (int)($input['cluster_id'] ?? 0);
            $pdo->prepare('UPDATE universes SET cluster_id = ? WHERE id = ?')
                ->execute([$cid > 0 ? $cid : null, $uid]);
            json_response([
                'ok'         => true,
                'cluster_id' => $cid,
                'message'    => 'ইউনিভার্স ক্লাস্টার পরিবর্তন হয়েছে! 🪐',
            ]);

        // -----------------------------------------------------------------
        // 10. CYCLE PLAN STATUS (todo -> in_progress -> done -> todo)
        // -----------------------------------------------------------------
        case 'toggle_plan_status':
            if (!has_db_table($pdo, 'plans')) {
                json_response(['ok' => false, 'error' => 'Please run v2 database upgrade first.'], 400);
            }
            $pid = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT status FROM plans WHERE id = ? LIMIT 1');
            $stmt->execute([$pid]);
            $curr = $stmt->fetchColumn();
            if ($curr === false) {
                json_response(['ok' => false, 'error' => 'Plan not found'], 404);
            }
            $next = match ($curr) {
                'todo'        => 'in_progress',
                'in_progress' => 'done',
                default       => 'todo',
            };
            $pdo->prepare('UPDATE plans SET status = ? WHERE id = ?')->execute([$next, $pid]);
            json_response([
                'ok'         => true,
                'new_status' => $next,
                'badge'      => status_badge_meta($next),
                'message'    => 'Plan → ' . ucfirst(str_replace('_', ' ', $next)),
            ]);

        // -----------------------------------------------------------------
        // 11. CYCLE POST YOUTUBE VIDEO STATUS
        // -----------------------------------------------------------------
        case 'cycle_post_video_status':
            require_once APP_ROOT . '/includes/media_helper.php';
            if (!has_db_table($pdo, 'universe_posts')) {
                json_response(['ok' => false, 'error' => 'Please run v2 database upgrade first.'], 400);
            }
            $pid = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('SELECT video_status FROM universe_posts WHERE id = ? LIMIT 1');
            $stmt->execute([$pid]);
            $curr = $stmt->fetchColumn();
            if ($curr === false) {
                json_response(['ok' => false, 'error' => 'Post not found'], 404);
            }
            $cycle = ['none', 'idea', 'scripting', 'filming', 'editing', 'published'];
            $pos = array_search((string)$curr, $cycle, true);
            $next = $cycle[($pos === false ? 0 : ($pos + 1) % count($cycle))];
            $pdo->prepare('UPDATE universe_posts SET video_status = ? WHERE id = ?')->execute([$next, $pid]);
            json_response([
                'ok'           => true,
                'video_status' => $next,
                'badge'        => video_status_meta($next),
                'message'      => 'Video Status → ' . ucfirst($next),
            ]);

        // -----------------------------------------------------------------
        // 12. REORDER MEDIA PLAYLIST ITEM (up / down)
        // -----------------------------------------------------------------
        case 'reorder_media_item':
            if (!has_db_table($pdo, 'universe_media')) {
                json_response(['ok' => false, 'error' => 'Please run v2 database upgrade first.'], 400);
            }
            $mid = (int)($input['id'] ?? 0);
            $direction = ($input['direction'] ?? 'up') === 'down' ? 'down' : 'up';
            $stmt = $pdo->prepare('SELECT id, universe_id, sort_order FROM universe_media WHERE id = ? LIMIT 1');
            $stmt->execute([$mid]);
            $curr = $stmt->fetch();
            if (!$curr) {
                json_response(['ok' => false, 'error' => 'Media item not found'], 404);
            }
            $uid = (int)$curr['universe_id'];
            $listStmt = $pdo->prepare('SELECT id FROM universe_media WHERE universe_id = ? ORDER BY sort_order ASC, id DESC');
            $listStmt->execute([$uid]);
            $ids = array_map('intval', $listStmt->fetchAll(PDO::FETCH_COLUMN));
            $idx = array_search($mid, $ids, true);
            if ($idx !== false) {
                $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
                if ($swapIdx >= 0 && $swapIdx < count($ids)) {
                    $tmp = $ids[$idx];
                    $ids[$idx] = $ids[$swapIdx];
                    $ids[$swapIdx] = $tmp;
                    $upd = $pdo->prepare('UPDATE universe_media SET sort_order = ? WHERE id = ?');
                    foreach ($ids as $pos => $itemId) {
                        $upd->execute([$pos + 1, $itemId]);
                    }
                }
            }
            json_response(['ok' => true, 'message' => 'প্লেলিস্ট অর্ডার আপডেট হয়েছে']);

        default:
            json_response(['ok' => false, 'error' => 'Unknown API action'], 400);
    }
} catch (Throwable $e) {
    $msg = APP_DEBUG ? $e->getMessage() : 'Internal server error';
    json_response(['ok' => false, 'error' => $msg], 500);
}
