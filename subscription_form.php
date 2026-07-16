<?php
require_once __DIR__ . '/auth.php';
$user = require_login();
$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$isEdit = $id !== null;
$errors = [];

$subscription = [
    'category_id' => '',
    'name' => '',
    'provider_url' => '',
    'amount' => '',
    'currency' => 'INR',
    'billing_cycle' => 'monthly',
    'start_date' => '',
    'next_billing_date' => date('Y-m-d'),
    'reminder_days' => 7,
    'payment_method' => '',
    'status' => 'active',
    'notes' => '',
];

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM subscriptions WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $user['id']]);
    $loaded = $stmt->fetch();
    if (!$loaded) {
        flash('error', 'Subscription not found.');
        redirect('dashboard.php');
    }
    $subscription = array_merge($subscription, $loaded);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $subscription = [
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'name' => trim($_POST['name'] ?? ''),
        'provider_url' => trim($_POST['provider_url'] ?? ''),
        'amount' => trim($_POST['amount'] ?? '0'),
        'currency' => strtoupper(trim($_POST['currency'] ?? 'INR')),
        'billing_cycle' => $_POST['billing_cycle'] ?? 'monthly',
        'start_date' => $_POST['start_date'] ?: null,
        'next_billing_date' => $_POST['next_billing_date'] ?? '',
        'reminder_days' => (int) ($_POST['reminder_days'] ?? 7),
        'payment_method' => trim($_POST['payment_method'] ?? ''),
        'status' => $_POST['status'] ?? 'active',
        'notes' => trim($_POST['notes'] ?? ''),
    ];

    if ($subscription['category_id'] <= 0) {
        $errors[] = 'Choose a category.';
    }
    if ($subscription['name'] === '') {
        $errors[] = 'Subscription name is required.';
    }
    if (!is_numeric($subscription['amount']) || (float) $subscription['amount'] < 0) {
        $errors[] = 'Amount must be a positive number.';
    }
    if (!in_array($subscription['billing_cycle'], ['monthly', 'quarterly', 'half_yearly', 'yearly', 'custom'], true)) {
        $errors[] = 'Invalid billing cycle.';
    }
    if (!in_array($subscription['status'], ['active', 'paused', 'cancelled'], true)) {
        $errors[] = 'Invalid status.';
    }
    if (!$subscription['next_billing_date']) {
        $errors[] = 'Next billing date is required.';
    }
    if ($subscription['provider_url'] && !filter_var($subscription['provider_url'], FILTER_VALIDATE_URL)) {
        $errors[] = 'Provider URL must be a valid URL.';
    }

    if (!$errors) {
        if ($isEdit) {
            $stmt = db()->prepare('UPDATE subscriptions
                SET category_id = ?, name = ?, provider_url = ?, amount = ?, currency = ?, billing_cycle = ?, start_date = ?, next_billing_date = ?, reminder_days = ?, payment_method = ?, status = ?, notes = ?
                WHERE id = ? AND user_id = ?');
            $stmt->execute([
                $subscription['category_id'], $subscription['name'], $subscription['provider_url'] ?: null,
                $subscription['amount'], $subscription['currency'], $subscription['billing_cycle'], $subscription['start_date'],
                $subscription['next_billing_date'], $subscription['reminder_days'], $subscription['payment_method'] ?: null,
                $subscription['status'], $subscription['notes'] ?: null, $id, $user['id']
            ]);
            flash('success', 'Subscription updated.');
        } else {
            $stmt = db()->prepare('INSERT INTO subscriptions
                (user_id, category_id, name, provider_url, amount, currency, billing_cycle, start_date, next_billing_date, reminder_days, payment_method, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $user['id'], $subscription['category_id'], $subscription['name'], $subscription['provider_url'] ?: null,
                $subscription['amount'], $subscription['currency'], $subscription['billing_cycle'], $subscription['start_date'],
                $subscription['next_billing_date'], $subscription['reminder_days'], $subscription['payment_method'] ?: null,
                $subscription['status'], $subscription['notes'] ?: null
            ]);
            flash('success', 'Subscription added.');
        }
        redirect('dashboard.php');
    }
}

$pageTitle = ($isEdit ? 'Edit' : 'Add') . ' Subscription - Subscription Tracker';
require __DIR__ . '/header.php';
?>
<section class="form-shell">
    <div>
        <p class="eyebrow"><?= $isEdit ? 'Edit subscription' : 'New subscription' ?></p>
        <h1><?= $isEdit ? 'Update subscription details.' : 'Add a subscription to your tracker.' ?></h1>
        <p class="muted">Use the next billing date to see what is due soon. The dashboard estimates your monthly spend from the billing cycle.</p>
    </div>
    <form method="post" class="form-card wide">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if ($errors): ?>
            <div class="alert error"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>
        <div class="form-grid">
            <label>Subscription name
                <input type="text" name="name" placeholder="ChatGPT Pro" value="<?= e($subscription['name']) ?>" required>
            </label>
            <label>Category
                <select name="category_id" required>
                    <option value="">Choose category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (int) $subscription['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Amount
                <input type="number" step="0.01" min="0" name="amount" value="<?= e((string) $subscription['amount']) ?>" required>
            </label>
            <label>Currency
                <input type="text" name="currency" maxlength="10" value="<?= e($subscription['currency']) ?>" required>
            </label>
            <label>Billing cycle
                <select name="billing_cycle">
                    <?php foreach (['monthly', 'quarterly', 'half_yearly', 'yearly', 'custom'] as $cycle): ?>
                        <option value="<?= e($cycle) ?>" <?= $subscription['billing_cycle'] === $cycle ? 'selected' : '' ?>><?= e(billing_cycle_label($cycle)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Status
                <select name="status">
                    <?php foreach (['active' => 'Active', 'paused' => 'Paused', 'cancelled' => 'Cancelled'] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $subscription['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Start date
                <input type="date" name="start_date" value="<?= e((string) $subscription['start_date']) ?>">
            </label>
            <label>Next billing date
                <input type="date" name="next_billing_date" value="<?= e($subscription['next_billing_date']) ?>" required>
            </label>
            <label>Reminder days
                <input type="number" min="0" name="reminder_days" value="<?= e((string) $subscription['reminder_days']) ?>">
            </label>
            <label>Payment method
                <input type="text" name="payment_method" placeholder="HDFC card, UPI, PayPal..." value="<?= e($subscription['payment_method']) ?>">
            </label>
        </div>
        <label>Provider URL
            <input type="url" name="provider_url" placeholder="https://example.com" value="<?= e($subscription['provider_url']) ?>">
        </label>
        <label>Notes
            <textarea name="notes" rows="4" placeholder="Plan type, cancellation note, team seats, renewal reminder..."><?= e($subscription['notes']) ?></textarea>
        </label>
        <div class="form-actions">
            <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Add subscription' ?></button>
            <a class="btn btn-soft" href="dashboard.php">Cancel</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/footer.php'; ?>
