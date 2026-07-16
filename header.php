<?php
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Subscription Tracker') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="dashboard.php">
        <span class="brand-mark">ST</span>
        <span>Subscription Tracker</span>
    </a>
    <nav>
        <?php if ($user): ?>
            <span class="nav-user">Hi, <?= e($user['name']) ?></span>
            <a href="subscription_form.php" class="btn btn-primary small">Add Subscription</a>
            <a href="logout.php" class="btn btn-soft small">Logout</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-soft small">Login</a>
            <a href="register.php" class="btn btn-primary small">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?php if ($message = flash('success')): ?>
        <div class="alert success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($message = flash('error')): ?>
        <div class="alert error"><?= e($message) ?></div>
    <?php endif; ?>
