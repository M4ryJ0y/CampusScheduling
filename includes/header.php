<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'Campus Scheduling';
$user = current_user();
$notice = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Campus Scheduling</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<?php if ($user): ?>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main-area">
        <header class="topbar">
            <button class="btn btn-light d-lg-none" id="sidebarToggle" aria-label="Toggle navigation"><i class="fa-solid fa-bars"></i></button>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-secondary small"><i class="fa-regular fa-calendar me-1"></i><?= e(date('D, M j')) ?></span>
                <span class="user-chip"><span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span><span><?= e($user['name']) ?></span></span>
                <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit" title="Sign out" aria-label="Sign out"><i class="fa-solid fa-arrow-right-from-bracket"></i></button></form>
            </div>
        </header>
        <section class="page-content">
            <?php if ($notice): ?><div class="alert alert-<?= e($notice['type']) ?> alert-dismissible fade show" role="alert"><?= e($notice['message']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div><?php endif; ?>
<?php else: ?>
<main class="auth-page">
<?php endif; ?>