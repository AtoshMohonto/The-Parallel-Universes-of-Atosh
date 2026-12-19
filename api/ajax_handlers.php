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

        default:
            json_response(['ok' => false, 'error' => 'Unknown API action'], 400);
    }
} catch (Throwable $e) {
    $msg = APP_DEBUG ? $e->getMessage() : 'Internal server error';
    json_response(['ok' => false, 'error' => $msg], 500);
}
