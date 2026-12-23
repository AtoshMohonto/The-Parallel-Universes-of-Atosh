<?php
/**
 * Security Helpers: Login Rate Limiting (Brute-Force Protection),
 * Audit Activity Logger, Client IP Helper, and Default Password Warning.
 */

declare(strict_types=1);

define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 600); // 10 minutes

function client_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return substr(trim($ip), 0, 45);
}

/**
 * Returns remaining lockout seconds (0 if allowed to attempt login).
 */
function check_login_lockout(PDO $pdo, string $email): int
{
    if (!has_db_table($pdo, 'login_attempts')) {
        return 0;
    }
    $ip = client_ip();
    $since = time() - LOGIN_LOCKOUT_SECONDS;

    // Periodic lightweight cleanup
    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$since - 3600]);

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS cnt, MIN(attempted_at) AS oldest
         FROM login_attempts
         WHERE attempted_at >= ? AND (ip_address = ? OR (email <> "" AND email = ?))'
    );
    $stmt->execute([$since, $ip, strtolower(trim($email))]);
    $row = $stmt->fetch();
    $cnt = (int)($row['cnt'] ?? 0);
    if ($cnt >= LOGIN_MAX_ATTEMPTS) {
        $oldest = (int)($row['oldest'] ?? time());
        return max(1, LOGIN_LOCKOUT_SECONDS - (time() - $oldest));
    }
    return 0;
}

function record_failed_login(PDO $pdo, string $email): void
{
    if (!has_db_table($pdo, 'login_attempts')) {
        return;
    }
    $pdo->prepare('INSERT INTO login_attempts (ip_address, email, attempted_at) VALUES (?, ?, ?)')
        ->execute([client_ip(), strtolower(trim($email)), time()]);
}

function clear_login_attempts(PDO $pdo, string $email): void
{
    if (!has_db_table($pdo, 'login_attempts')) {
        return;
    }
    $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ? OR email = ?')
        ->execute([client_ip(), strtolower(trim($email))]);
}

/**
 * Record an admin or authentication audit event cleanly.
 */
function log_activity(PDO $pdo, string $action, string $details = ''): void
{
    if (!has_db_table($pdo, 'activity_logs')) {
        return;
    }
    try {
        $u = current_user();
        $pdo->prepare(
            'INSERT INTO activity_logs (user_id, user_email, action, details, ip_address)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([
            isset($u['id']) ? (int)$u['id'] : null,
            $u['email'] ?? null,
            substr($action, 0, 100),
            substr($details, 0, 2000),
            client_ip(),
        ]);
    } catch (Throwable $e) {
        // Never break user flow because of audit logging
    }
}

/**
 * True if default demo admin password is still active in DB (security warning).
 */
function is_using_default_admin_password(PDO $pdo): bool
{
    try {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE email = ? AND role = "admin" LIMIT 1');
        $stmt->execute([DEFAULT_ADMIN_EMAIL]);
        $hash = $stmt->fetchColumn();
        return is_string($hash) && password_verify('Atosh@2026', $hash);
    } catch (Throwable $e) {
        return false;
    }
}
