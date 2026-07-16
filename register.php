<?php
require_once __DIR__ . '/auth.php';
guest_only();

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email is required.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $stmt = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $_SESSION['user_id'] = (int) db()->lastInsertId();
            flash('success', 'Account created. Start adding your subscriptions.');
            redirect('dashboard.php');
        }
    }
}

$pageTitle = 'Register - Subscription Tracker';
require __DIR__ . '/header.php';
?>
<section class="auth-card">
    <div>
        <p class="eyebrow">Create your private tracker</p>
        <h1>Track every subscription before it renews.</h1>
        <p class="muted">Use categories, renewal dates, billing cycles, payment method notes, and quick filters.</p>
    </div>
    <form method="post" class="form-card">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <h2>Register</h2>
        <?php if ($errors): ?>
            <div class="alert error"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>
        <label>Name
            <input type="text" name="name" value="<?= e($name) ?>" required>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($email) ?>" required>
        </label>
        <label>Password
            <input type="password" name="password" minlength="8" required>
        </label>
        <label>Confirm password
            <input type="password" name="confirm_password" minlength="8" required>
        </label>
        <button class="btn btn-primary full" type="submit">Create account</button>
        <p class="muted center">Already have an account? <a href="login.php">Login</a></p>
    </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
