<?php
require_once __DIR__ . '/auth.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php');
}

verify_csrf();
$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('DELETE FROM subscriptions WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $user['id']]);
flash('success', 'Subscription deleted.');
redirect('dashboard.php');
