<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('faculty');
$query = db()->query("SELECT a.title, a.body, a.created_at, u.name AS author FROM announcements a LEFT JOIN users u ON u.id = a.created_by WHERE a.is_published = 1 AND a.audience IN ('all', 'faculty') ORDER BY a.created_at DESC");
$announcements = $query->fetchAll();
$pageTitle = 'Announcements';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Campus communication</div><h1>Announcements</h1><p>Notices for faculty and campus-wide schedule updates.</p></div></div>
<section class="panel"><?php if (!$announcements): ?><div class="empty-state"><i class="fa-regular fa-bell-slash"></i><h2>You're all caught up</h2><p>New announcements will appear here.</p></div><?php else: ?><div class="announcement-list"><?php foreach ($announcements as $announcement): ?><article class="announcement-item"><span class="announcement-audience">FACULTY UPDATE</span><h3><?= e($announcement['title']) ?></h3><p><?= nl2br(e($announcement['body'])) ?></p><small><?= e($announcement['author'] ?? 'Campus administrator') ?> · <?= e(date('M j, Y g:i a', strtotime($announcement['created_at']))) ?></small></article><?php endforeach; ?></div><?php endif; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>