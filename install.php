<?php
/**
 * The Parallel Universes of Atosh (দ্য প্যারালাল ইউনিভার্স অফ অতশ)
 * One-Time Database Setup & Verification Helper
 *
 * ⚠️ SECURITY WARNING: DELETE THIS FILE AFTER HOSTINGER DEPLOYMENT!
 */

declare(strict_types=1);

define('INSTALLER_MODE', true);
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/html; charset=UTF-8');

$status = null;
$logs = [];
$errors = [];

/**
 * Split a MySQL .sql dump into executable statements while respecting
 * quoted strings and skipping line comments (-- ...).
 */
function split_sql_statements(string $sql): array
{
    // Strip optional UTF-8 BOM and normalize line endings safely without breaking multibyte UTF-8
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
    $sql = str_replace(["\r\n", "\r"], "\n", $sql);
    $lines = explode("\n", $sql);
    $cleaned = [];
    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
            continue;
        }
        $cleaned[] = $line;
    }
    $sql = implode("\n", $cleaned);

    $statements = [];
    $buffer = '';
    $inSingle = false;
    $inDouble = false;
    $len = strlen($sql);

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $prev = $i > 0 ? $sql[$i - 1] : '';

        if ($ch === "'" && !$inDouble && $prev !== '\\') {
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && !$inSingle && $prev !== '\\') {
            $inDouble = !$inDouble;
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $stmt = trim($buffer);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
            $buffer = '';
        } else {
            $buffer .= $ch;
        }
    }

    $tail = trim($buffer);
    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
}

require_once __DIR__ . '/includes/migrations.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $installMode = (string)($_POST['install_mode'] ?? 'fresh');
    $createDb = !empty($_POST['create_db']);
    $schemaPath = __DIR__ . '/sql/schema.sql';

    try {
        if ($installMode === 'upgrade_v2') {
            $pdo = get_db();
            $logs = run_v2_migration($pdo);
            ensure_default_users($pdo);
            $status = 'success';
        } else {
            if (!is_file($schemaPath)) {
                throw new RuntimeException('sql/schema.sql file not found.');
            }

            // Step 1: Optionally create database (ideal on XAMPP local; on Hostinger DB usually already exists)
            if ($createDb) {
                $serverPdo = get_server_pdo();
                $safeDbName = str_replace('`', '', DB_NAME);
                $serverPdo->exec(
                    "CREATE DATABASE IF NOT EXISTS `{$safeDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
                );
                $logs[] = "Database `" . DB_NAME . "` verified / created (utf8mb4_unicode_ci).";
            }

            // Step 2: Connect to target database
            $pdo = get_db();
            $logs[] = "Connected to MySQL database `" . DB_NAME . "` successfully.";

            // Step 3: Import schema.sql
            $sqlContent = (string)file_get_contents($schemaPath);
            $statements = split_sql_statements($sqlContent);
            $executed = 0;
            foreach ($statements as $stmt) {
                $pdo->exec($stmt);
                $executed++;
            }
            $logs[] = "Executed {$executed} SQL statements from sql/schema.sql (v2 schema + 22 universes).";

            // Step 4: Seed default Admin & Viewer accounts using real PHP password_hash()
            $userStmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), role = VALUES(role)'
            );
            $userStmt->execute([
                'Atosh (Admin)',
                DEFAULT_ADMIN_EMAIL,
                password_hash(DEFAULT_ADMIN_PASS, PASSWORD_DEFAULT),
                'admin',
            ]);
            $userStmt->execute([
                'Guest Explorer',
                DEFAULT_VIEWER_EMAIL,
                password_hash(DEFAULT_VIEWER_PASS, PASSWORD_DEFAULT),
                'viewer',
            ]);
            $logs[] = "Seeded default Admin & Viewer accounts with bcrypt password hashes.";

            // Step 5: Recalculate multi-metric progress across active/exploring universes
            $univIds = $pdo->query("SELECT id FROM universes WHERE status <> 'completed'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($univIds as $uid) {
                recalculate_universe_progress($pdo, (int)$uid);
            }
            $logs[] = "Synchronized multi-metric progress for " . count($univIds) . " active/exploring universes.";

            $status = 'success';
        }
    } catch (Throwable $e) {
        $status = 'error';
        $errors[] = $e->getMessage();
    }
}

// Check current DB status
$dbExists = false;
$tableCount = 0;
$univCount = 0;
try {
    $testPdo = get_db();
    $dbExists = true;
    $tables = $testPdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $tableCount = count($tables);
    if (in_array('universes', $tables, true)) {
        $univCount = (int)$testPdo->query('SELECT COUNT(*) FROM universes')->fetchColumn();
    }
} catch (Throwable $e) {
    $dbExists = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Installer — The Parallel Universes of Atosh</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: "Hind Siliguri", system-ui, sans-serif;
      background: radial-gradient(circle at top, #1e1b4b, #040712 65%);
      color: #f1f5f9;
      min-height: 100vh;
    }
    .glass {
      background: rgba(15, 23, 42, 0.72);
      border: 1px solid rgba(148, 163, 184, 0.22);
      backdrop-filter: blur(16px);
    }
  </style>
</head>
<body class="p-4 sm:p-8 flex items-center justify-center">
  <div class="glass rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl">
    <div class="flex items-center gap-3 mb-4">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-cyan-400 flex items-center justify-center text-2xl">🌌</div>
      <div>
        <h1 class="text-xl sm:text-2xl font-bold" style="font-family:'Space Grotesk',sans-serif;">Setup Wizard (install.php)</h1>
        <p class="text-xs text-slate-400">The Parallel Universes of Atosh · দ্য প্যারালাল ইউনিভার্স অফ অতশ</p>
      </div>
    </div>

    <div class="mb-5 rounded-xl border border-amber-400/40 bg-amber-500/10 text-amber-200 p-3.5 text-xs leading-relaxed">
      <strong>⚠️ Security Reminder:</strong> After uploading to Hostinger and completing setup, <strong>DELETE <code>install.php</code></strong> from your server and change the default admin password immediately.
    </div>

    <!-- Current Config Snapshot -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5 text-xs">
      <div class="bg-slate-900/60 border border-white/10 rounded-xl p-3">
        <div class="text-slate-400">Environment</div>
        <div class="font-bold text-indigo-300 mt-0.5 uppercase"><?= e(APP_ENV) ?></div>
      </div>
      <div class="bg-slate-900/60 border border-white/10 rounded-xl p-3">
        <div class="text-slate-400">Database</div>
        <div class="font-bold truncate mt-0.5"><?= e(DB_NAME) ?></div>
      </div>
      <div class="bg-slate-900/60 border border-white/10 rounded-xl p-3">
        <div class="text-slate-400">Connection</div>
        <div class="font-bold mt-0.5 <?= $dbExists ? 'text-emerald-400' : 'text-amber-400' ?>">
          <?= $dbExists ? 'Connected' : 'Not ready' ?>
        </div>
      </div>
      <div class="bg-slate-900/60 border border-white/10 rounded-xl p-3">
        <div class="text-slate-400">Tables / Seeded</div>
        <div class="font-bold mt-0.5"><?= $tableCount ?> / <?= $univCount ?></div>
      </div>
    </div>

    <?php if ($status === 'success'): ?>
      <div class="mb-5 rounded-xl border border-emerald-400/40 bg-emerald-500/15 text-emerald-200 p-4 text-sm space-y-1.5">
        <div class="font-bold">✅ Installation Complete!</div>
        <?php foreach ($logs as $l): ?>
          <div class="text-xs">• <?= e($l) ?></div>
        <?php endforeach; ?>
      </div>

      <div class="bg-slate-900/60 border border-white/10 rounded-xl p-4 text-xs space-y-1.5 mb-5">
        <div class="font-bold text-cyan-300">Default Login Credentials:</div>
        <div>Admin: <code><?= e(DEFAULT_ADMIN_EMAIL) ?></code> / <code><?= e(DEFAULT_ADMIN_PASS) ?></code></div>
        <div>Viewer: <code><?= e(DEFAULT_VIEWER_EMAIL) ?></code> / <code><?= e(DEFAULT_VIEWER_PASS) ?></code></div>
      </div>

      <a href="<?= e(base_url('index.php')) ?>"
         class="inline-flex items-center justify-center w-full py-3 rounded-xl bg-gradient-to-r from-indigo-500 to-cyan-500 font-bold text-sm hover:brightness-110 transition">
        Launch The Parallel Universes of Atosh →
      </a>
    <?php else: ?>
      <?php if (!empty($errors)): ?>
        <div class="mb-5 rounded-xl border border-rose-400/40 bg-rose-500/15 text-rose-200 p-4 text-xs space-y-1">
          <div class="font-bold">Installation Error:</div>
          <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-900/60 border border-white/10 cursor-pointer text-xs">
          <input type="checkbox" name="create_db" value="1" <?= APP_ENV === 'local' ? 'checked' : '' ?> class="mt-0.5">
          <span>
            <strong class="block text-slate-100">Auto-create database if it doesn't exist (Recommended for Local XAMPP)</strong>
            <span class="text-slate-400">Uncheck on Hostinger if your MySQL database was already created in hPanel.</span>
          </span>
        </label>

        <p class="text-xs text-rose-300 bg-rose-500/10 border border-rose-400/25 rounded-xl p-3">
          <strong>Fresh Install</strong> imports <code>sql/schema.sql</code>, which <strong>drops and recreates</strong> tables with fresh v3.0.0 schema + seed data for all 25 Universes (including Personal Finance Hub #25, Gita School Portal &amp; Security Logs).
        </p>

        <div class="flex flex-wrap items-center gap-3">
          <?php if ($dbExists && $tableCount > 0): ?>
            <button type="submit"
                    name="install_mode" value="upgrade_v2"
                    class="flex-1 py-3 px-5 rounded-xl bg-gradient-to-r from-emerald-500 to-cyan-500 font-bold text-sm hover:brightness-110 transition">
              ⚡ Safe Upgrade to v3.0 (Keep Data)
            </button>
          <?php endif; ?>
          <button type="submit"
                  name="install_mode" value="fresh"
                  class="flex-1 py-3 px-5 rounded-xl bg-gradient-to-r from-indigo-500 to-cyan-500 font-bold text-sm hover:brightness-110 transition">
            🚀 Fresh Install Schema &amp; Seed (25)
          </button>
          <a href="<?= e(base_url('index.php')) ?>"
             class="py-3 px-4 rounded-xl bg-slate-800 border border-white/10 text-xs font-semibold hover:bg-slate-700 transition">
            Open App
          </a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
