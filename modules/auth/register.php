<?php
/**
 * Viewer Account Registration Page
 * New public signups always receive the safe 'viewer' role.
 */
$pdo = get_db();
ensure_default_users($pdo);

if (is_logged_in()) {
    redirect(route_url('dashboard'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $error = 'সব ঘর পূরণ করুন। / All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'সঠিক ইমেইল ঠিকানা দিন। / Please enter a valid email.';
    } elseif (strlen($password) < 6) {
        $error = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে। / Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'পাসওয়ার্ড দুটি মিলছে না। / Passwords do not match.';
    } else {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'এই ইমেইলটি আগে থেকেই নিবন্ধিত। / This email is already registered.';
        } else {
            $ins = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $ins->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'viewer']);
            $newId = (int)$pdo->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => $newId,
                'name'  => $name,
                'email' => $email,
                'role'  => 'viewer',
            ];
            set_flash('success', 'অ্যাকাউন্ট তৈরি হয়েছে! আপনি ভিউয়ার মোডে প্রবেশ করেছেন। / Viewer account created!');
            redirect(route_url('dashboard'));
        }
    }
}

$pageTitle = 'Register';
$activeRoute = 'register';
require APP_ROOT . '/includes/header.php';
?>

<div class="max-w-md mx-auto py-8 sm:py-14">
  <div class="glass-card rounded-2xl p-6 sm:p-8">
    <div class="text-center mb-6">
      <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-cyan-500 to-indigo-500 flex items-center justify-center text-3xl shadow-xl shadow-cyan-500/25 mb-3">
        🪐
      </div>
      <h1 class="text-2xl font-display font-bold" data-bn="গেস্ট অ্যাকাউন্ট তৈরি" data-en="Create Viewer Account">
        Create Viewer Account
      </h1>
      <p class="text-xs muted-text mt-1"
         data-bn="নতুন অ্যাকাউন্টগুলো নিরাপত্তার জন্য ভিউয়ার (Read-only) রোল পায়।"
         data-en="New registrations receive read-only Viewer access by default.">
        New registrations receive read-only Viewer access by default.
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
        <label class="form-label" data-bn="পূর্ণ নাম" data-en="Full Name">Full Name</label>
        <input type="text" name="name" required class="form-input" value="<?= e($_POST['name'] ?? '') ?>" placeholder="Atosh Friend">
      </div>
      <div>
        <label class="form-label" data-bn="ইমেইল" data-en="Email Address">Email Address</label>
        <input type="email" name="email" required class="form-input" value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
      </div>
      <div>
        <label class="form-label" data-bn="পাসওয়ার্ড" data-en="Password">Password</label>
        <input type="password" name="password" required minlength="6" class="form-input" placeholder="Min 6 characters">
      </div>
      <div>
        <label class="form-label" data-bn="পাসওয়ার্ড নিশ্চিত করুন" data-en="Confirm Password">Confirm Password</label>
        <input type="password" name="password_confirm" required minlength="6" class="form-input" placeholder="Repeat password">
      </div>
      <button type="submit" class="btn-primary w-full py-2.5 text-sm" data-bn="নিবন্ধন করুন" data-en="Create Account">
        Create Account
      </button>
    </form>

    <div class="mt-5 text-center text-xs muted-text">
      <a href="<?= e(route_url('login')) ?>" class="text-cyan-400 hover:underline"
         data-bn="আগে থেকেই অ্যাকাউন্ট আছে? লগইন করুন" data-en="Already have an account? Sign in">
        Already have an account? Sign in
      </a>
    </div>
  </div>
</div>

<?php require APP_ROOT . '/includes/footer.php'; ?>
