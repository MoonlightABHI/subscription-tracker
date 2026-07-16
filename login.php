<?php
require_once __DIR__ . '/auth.php';
guest_only();

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $errors[] = 'Invalid email or password.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        redirect('dashboard.php');
    }
}

$pageTitle = 'Login - Subscription Tracker';
require __DIR__ . '/header.php';
?>
<section class="auth-card">
    <div>
        <p class="eyebrow">Welcome back</p>
        <h1>Your renewals, deadlines, and subscription spend in one place.</h1>
        <p class="muted">Simple dashboard, clean blue theme, and SQL-backed storage for Hostinger.</p>
    </div>
    <form method="post" class="form-card">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <h2>Login</h2>
        <?php if ($errors): ?>
            <div class="alert error"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>
        <label>Email
            <input type="email" name="email" value="<?= e($email) ?>" required>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button class="btn btn-primary full" type="submit">Login</button>
        <p class="muted center">New here? <a href="register.php">Create an account</a></p>
    </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
