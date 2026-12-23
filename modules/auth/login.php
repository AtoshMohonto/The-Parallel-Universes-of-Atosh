<?php
/**
 * Login Page (Admin & Guest/Viewer Authentication)
 */
$pdo = get_db();
ensure_default_users($pdo);

if (is_logged_in()) {
    redirect(route_url('dashboard'));
}

require_once APP_ROOT . '/includes/security.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = current_lang() === 'en'
            ? 'Please enter both email and password.'
            : 'অনুগ্রহ করে ইমেইল এবং পাসওয়ার্ড দিন।';
    } else {
        $lockRemaining = check_login_lockout($pdo, $email);
        if ($lockRemaining > 0) {
            $mins = (int)ceil($lockRemaining / 60);
            $error = current_lang() === 'en'
                ? "Too many failed attempts. Please wait {$mins} minute(s) and try again."
                : "অনেকবার ভুল চেষ্টা হয়েছে। অনুগ্রহ করে {$mins} মিনিট পর আবার চেষ্টা করুন।";
            log_activity($pdo, 'login_locked', "Blocked login attempt for {$email}");
        } else {
            $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                clear_login_attempts($pdo, $email);
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'    => (int)$user['id'],
                    'name'  => $user['name'],
                    'email' => $user['email'],
                    'role'  => $user['role'],
                ];
                log_activity($pdo, 'login_success', "Signed in as {$user['role']}");
                set_flash('success', 'স্বাগতম, ' . $user['name'] . '! / Welcome back!');
                redirect(route_url('dashboard'));
            } else {
                record_failed_login($pdo, $email);
                log_activity($pdo, 'login_failed', "Failed login attempt for {$email}");
                $error = current_lang() === 'en'
                    ? 'Invalid email or password.'
                    : 'ভুল ইমেইল অথবা পাসওয়ার্ড।';
            }
        }
    }
}

$pageTitle = 'Login';
$activeRoute = 'login';
require APP_ROOT . '/includes/header.php';
?>

<div class="max-w-md mx-auto py-8 sm:py-14">
  <div class="glass-card rounded-2xl p-6 sm:p-8">
    <div class="text-center mb-6">
      <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-indigo-500 via-purple-500 to-cyan-400 flex items-center justify-center text-3xl shadow-xl shadow-indigo-500/30 mb-3">
        🔐
      </div>
      <h1 class="text-2xl font-display font-bold" data-bn="ইউনিভার্সে প্রবেশ করুন" data-en="Sign In to Your Universe">
        <?= current_lang() === 'en' ? 'Sign In to Your Universe' : 'ইউনিভার্সে প্রবেশ করুন' ?>
      </h1>
      <p class="text-xs muted-text mt-1"
         data-bn="অ্যাডমিন হিসেবে লগইন করে স্বপ্ন, রোডম্যাপ ও বাজেট সম্পাদনা করুন।"
         data-en="Sign in as Admin to create, edit, and manage universes.">
        <?= current_lang() === 'en'
            ? 'Sign in as Admin to create, edit, and manage universes.'
            : 'অ্যাডমিন হিসেবে লগইন করে স্বপ্ন, রোডম্যাপ ও বাজেট সম্পাদনা করুন।' ?>
      </p>
    </div>

    <?php if ($error !== ''): ?>
      <div class="mb-4 rounded-xl border border-rose-400/40 bg-rose-500/15 text-rose-300 px-4 py-3 text-sm">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label class="form-label" data-bn="ইমেইল ঠিকানা" data-en="Email Address">Email Address</label>
        <input type="email" name="email" required class="form-input"
               value="<?= e($_POST['email'] ?? '') ?>"
               placeholder="admin@atosh.universe" autocomplete="email">
      </div>
      <div>
        <label class="form-label" data-bn="পাসওয়ার্ড" data-en="Password">Password</label>
        <input type="password" name="password" required class="form-input"
               placeholder="••••••••" autocomplete="current-password">
      </div>
      <button type="submit" class="btn-primary w-full py-2.5 text-sm"
              data-bn="লগইন করুন →" data-en="Sign In →">
        Sign In →
      </button>
    </form>

    <div class="mt-5 text-center text-xs muted-text">
      <a href="<?= e(route_url('register')) ?>" class="text-cyan-400 hover:underline"
         data-bn="নতুন গেস্ট অ্যাকাউন্ট তৈরি করুন" data-en="Create a new Viewer account">
        Create a new Viewer account
      </a>
      <span class="mx-2">·</span>
      <a href="<?= e(route_url('dashboard')) ?>" class="hover:underline"
         data-bn="গেস্ট হিসেবে দেখুন" data-en="Continue as Guest">
        Continue as Guest
      </a>
    </div>

    <?php if (APP_ENV === 'local'): ?>
      <div class="mt-6 rounded-xl glass-subtle p-4 text-xs space-y-2">
        <div class="font-semibold text-amber-300 flex items-center gap-1.5">
          <span>⚡</span>
          <span data-bn="লোকাল ডেমো লগইন তথ্য (হোস্টিংয়ে পরিবর্তন করুন)" data-en="Local Demo Credentials (Change on Hostinger)">
            Local Demo Credentials (Change on Hostinger)
          </span>
        </div>
        <div class="flex items-center justify-between gap-2">
          <div>
            <div class="font-semibold">Admin:</div>
            <div class="muted-text"><code><?= e(DEFAULT_ADMIN_EMAIL) ?></code> / <code><?= e(DEFAULT_ADMIN_PASS) ?></code></div>
          </div>
          <button type="button" onclick="fillDemoLogin('<?= e(DEFAULT_ADMIN_EMAIL) ?>','<?= e(DEFAULT_ADMIN_PASS) ?>')"
                  class="btn-glass px-2.5 py-1 text-[11px]">Use</button>
        </div>
        <div class="flex items-center justify-between gap-2 pt-1 border-t border-white/10">
          <div>
            <div class="font-semibold">Viewer (Guest):</div>
            <div class="muted-text"><code><?= e(DEFAULT_VIEWER_EMAIL) ?></code> / <code><?= e(DEFAULT_VIEWER_PASS) ?></code></div>
          </div>
          <button type="button" onclick="fillDemoLogin('<?= e(DEFAULT_VIEWER_EMAIL) ?>','<?= e(DEFAULT_VIEWER_PASS) ?>')"
                  class="btn-glass px-2.5 py-1 text-[11px]">Use</button>
        </div>
      </div>
      <script>
        function fillDemoLogin(email, pass) {
          document.querySelector('input[name="email"]').value = email;
          document.querySelector('input[name="password"]').value = pass;
        }
      </script>
    <?php endif; ?>
  </div>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
