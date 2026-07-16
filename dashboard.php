<?php
require_once __DIR__ . '/auth.php';
$user = require_login();

$categories = db()->query('SELECT id, name, slug FROM categories ORDER BY name')->fetchAll();
$categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : null;
$status = $_GET['status'] ?? 'active';
$q = trim($_GET['q'] ?? '');

$where = ['s.user_id = ?'];
$params = [$user['id']];

if ($categoryId) {
    $where[] = 's.category_id = ?';
    $params[] = $categoryId;
}

if (in_array($status, ['active', 'paused', 'cancelled'], true)) {
    $where[] = 's.status = ?';
    $params[] = $status;
} elseif ($status === 'upcoming') {
    $where[] = 's.status = ?';
    $where[] = 's.next_billing_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
    $params[] = 'active';
}

if ($q !== '') {
    $where[] = '(s.name LIKE ? OR s.notes LIKE ? OR s.payment_method LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$sql = 'SELECT s.*, c.name AS category_name, c.slug AS category_slug
        FROM subscriptions s
        JOIN categories c ON c.id = s.category_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY s.next_billing_date ASC, s.name ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$subscriptions = $stmt->fetchAll();

$statsStmt = db()->prepare('SELECT s.*, c.name AS category_name FROM subscriptions s JOIN categories c ON c.id = s.category_id WHERE s.user_id = ?');
$statsStmt->execute([$user['id']]);
$allSubscriptions = $statsStmt->fetchAll();

$active = array_values(array_filter($allSubscriptions, fn($item) => $item['status'] === 'active'));
$monthlyTotal = array_reduce($active, fn($sum, $item) => $sum + monthly_equivalent((float) $item['amount'], $item['billing_cycle']), 0.0);
$upcomingCount = count(array_filter($active, fn($item) => days_until($item['next_billing_date']) >= 0 && days_until($item['next_billing_date']) <= 30));
$overdueCount = count(array_filter($active, fn($item) => days_until($item['next_billing_date']) < 0));
$currency = $active[0]['currency'] ?? 'INR';

$pageTitle = 'Dashboard - Subscription Tracker';
require __DIR__ . '/header.php';
?>
<section class="hero-panel">
    <div>
        <p class="eyebrow">Dashboard</p>
        <h1>Keep your subscriptions under control.</h1>
        <p class="muted">Track tools like Adobe Creative Cloud, LinkedIn, ChatGPT Pro, Perplexity Pro, Gemini Pro, Notion, Framer, hosting, and more.</p>
    </div>
    <a href="subscription_form.php" class="btn btn-primary">+ Add Subscription</a>
</section>

<section class="stats-grid">
    <article class="stat-card">
        <span>Active subscriptions</span>
        <strong><?= count($active) ?></strong>
    </article>
    <article class="stat-card">
        <span>Approx. monthly spend</span>
        <strong><?= e($currency) ?> <?= number_format($monthlyTotal, 2) ?></strong>
    </article>
    <article class="stat-card warning">
        <span>Due in 30 days</span>
        <strong><?= $upcomingCount ?></strong>
    </article>
    <article class="stat-card danger">
        <span>Overdue renewals</span>
        <strong><?= $overdueCount ?></strong>
    </article>
</section>

<form class="filters" method="get">
    <label>Search
        <input type="search" name="q" placeholder="Adobe, Notion, card, notes..." value="<?= e($q) ?>">
    </label>
    <label>Category
        <select name="category_id">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Status
        <select name="status">
            <?php foreach (['active' => 'Active', 'upcoming' => 'Due in 30 days', 'paused' => 'Paused', 'cancelled' => 'Cancelled', 'all' => 'All'] as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn btn-soft" type="submit">Apply</button>
    <a class="btn btn-ghost" href="dashboard.php">Reset</a>
</form>

<section class="cards-grid" id="subscriptionCards">
    <?php if (!$subscriptions): ?>
        <div class="empty-state">
            <h2>No subscriptions found.</h2>
            <p class="muted">Add your first subscription or adjust filters.</p>
            <a href="subscription_form.php" class="btn btn-primary">Add Subscription</a>
        </div>
    <?php endif; ?>

    <?php foreach ($subscriptions as $subscription): ?>
        <?php
            $days = days_until($subscription['next_billing_date']);
            $dueClass = $days < 0 ? 'overdue' : ($days <= (int) $subscription['reminder_days'] ? 'soon' : 'safe');
            $dueText = $days < 0 ? abs($days) . ' days overdue' : ($days === 0 ? 'Due today' : 'Due in ' . $days . ' days');
        ?>
        <article class="subscription-card" data-name="<?= e(strtolower($subscription['name'])) ?>">
            <div class="card-top">
                <span class="category-pill <?= e($subscription['category_slug']) ?>"><?= e($subscription['category_name']) ?></span>
                <span class="status <?= e($subscription['status']) ?>"><?= e($subscription['status']) ?></span>
            </div>
            <h2><?= e($subscription['name']) ?></h2>
            <p class="price"><?= e($subscription['currency']) ?> <?= number_format((float) $subscription['amount'], 2) ?> <span>/ <?= e(billing_cycle_label($subscription['billing_cycle'])) ?></span></p>
            <div class="meta-row">
                <span>Next billing</span>
                <strong><?= e(date('d M Y', strtotime($subscription['next_billing_date']))) ?></strong>
            </div>
            <div class="meta-row">
                <span>Reminder</span>
                <strong><?= (int) $subscription['reminder_days'] ?> days before</strong>
            </div>
            <?php if ($subscription['payment_method']): ?>
                <div class="meta-row">
                    <span>Payment</span>
                    <strong><?= e($subscription['payment_method']) ?></strong>
                </div>
            <?php endif; ?>
            <p class="due <?= e($dueClass) ?>"><?= e($dueText) ?></p>
            <?php if ($subscription['notes']): ?>
                <p class="notes"><?= e($subscription['notes']) ?></p>
            <?php endif; ?>
            <div class="card-actions">
                <?php if ($subscription['provider_url']): ?>
                    <a href="<?= e($subscription['provider_url']) ?>" target="_blank" rel="noopener" class="btn btn-ghost small">Open</a>
                <?php endif; ?>
                <a href="subscription_form.php?id=<?= (int) $subscription['id'] ?>" class="btn btn-soft small">Edit</a>
                <form method="post" action="subscription_delete.php" onsubmit="return confirm('Delete this subscription?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $subscription['id'] ?>">
                    <button class="btn btn-danger small" type="submit">Delete</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
