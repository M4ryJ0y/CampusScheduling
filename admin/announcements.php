<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        $id = (int) ($_POST['id'] ?? 0);
        if ($action === 'publish') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $body = trim((string) ($_POST['body'] ?? ''));
            $audience = (string) ($_POST['audience'] ?? 'all');
            if ($title === '' || $body === '' || !in_array($audience, ['all', 'faculty', 'student'], true)) throw new RuntimeException('Enter an announcement title and message, and choose a valid audience.');
            $statement = db()->prepare('INSERT INTO announcements (title, body, audience, created_by) VALUES (?, ?, ?, ?)');
            $statement->execute([$title, $body, $audience, current_user()['id']]);
            log_activity('Published announcement', $title);
            flash('success', 'Announcement published.');
        } elseif ($action === 'toggle') {
            db()->prepare('UPDATE announcements SET is_published = NOT is_published WHERE id = ?')->execute([$id]);
            flash('success', 'Announcement status updated.');
        } elseif ($action === 'delete') {
            db()->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
            flash('success', 'Announcement deleted.');
        }
        redirect('admin/announcements.php');
    } catch (Throwable $exception) {
        $error = $exception instanceof PDOException ? 'The announcement could not be saved.' : $exception->getMessage();
    }
}
$announcements = db()->query('SELECT a.*, u.name AS author FROM announcements a LEFT JOIN users u ON u.id = a.created_by ORDER BY a.created_at DESC')->fetchAll();
$pageTitle = 'Announcements';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Campus communication</div><h1>Schedule announcements</h1><p>Publish notices for faculty, students, or the whole campus.</p></div></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="row g-4"><div class="col-xl-4"><section class="panel"><div class="panel-heading"><div><h2>New announcement</h2><p>Published notices appear in the recipient workspace.</p></div></div><form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="publish"><div class="col-12"><label class="form-label">Title</label><input class="form-control" name="title" maxlength="180" required></div><div class="col-12"><label class="form-label">Audience</label><select class="form-select" name="audience"><option value="all">All users</option><option value="faculty">Faculty</option><option value="student">Students</option></select></div><div class="col-12"><label class="form-label">Message</label><textarea class="form-control" name="body" rows="6" required></textarea></div><div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-bullhorn me-2"></i>Publish announcement</button></div></form></section></div>
<div class="col-xl-8"><section class="panel"><div class="panel-heading"><div><h2>Published notices</h2><p><?= count($announcements) ?> announcement<?= count($announcements) === 1 ? '' : 's' ?></p></div></div><?php if (!$announcements): ?><div class="empty-state">No announcements have been published.</div><?php else: ?><div class="announcement-list"><?php foreach ($announcements as $announcement): ?><article class="announcement-item <?= $announcement['is_published'] ? '' : 'announcement-muted' ?>"><div class="d-flex justify-content-between gap-3"><div><span class="announcement-audience"><?= e(ucfirst($announcement['audience'])) ?></span><h3><?= e($announcement['title']) ?></h3></div><span class="badge <?= $announcement['is_published'] ? 'text-bg-success' : 'text-bg-secondary' ?> align-self-start"><?= $announcement['is_published'] ? 'Published' : 'Hidden' ?></span></div><p><?= nl2br(e($announcement['body'])) ?></p><small><?= e($announcement['author'] ?? 'Former admin') ?> · <?= e(date('M j, Y g:i a', strtotime($announcement['created_at']))) ?></small><div class="mt-3 d-flex gap-2"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $announcement['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $announcement['is_published'] ? 'Unpublish' : 'Publish' ?></button></form><form method="post" data-confirm="Delete this announcement?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $announcement['id'] ?>"><button class="btn btn-sm btn-light text-danger"><i class="fa-solid fa-trash"></i></button></form></div></article><?php endforeach; ?></div><?php endif; ?></section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>