<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('faculty');
$query = db()->prepare('SELECT id, department, employee_no FROM faculty WHERE user_id = ?');
$query->execute([current_user()['id']]);
$faculty = $query->fetch();
$classes = 0;
$hours = 0.0;
if ($faculty) {
    $stats = db()->prepare('SELECT COUNT(*) AS classes, COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time)) / 3600), 0) AS hours FROM schedules s JOIN academic_years ay ON ay.id = s.academic_year_id AND ay.is_current = 1 JOIN semesters sem ON sem.id = s.semester_id AND sem.is_current = 1 WHERE s.faculty_id = ?');
    $stats->execute([$faculty['id']]);
    $summary = $stats->fetch();
    $classes = (int) $summary['classes']; $hours = (float) $summary['hours'];
}
$pageTitle = 'Faculty dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Faculty workspace</div><h1>Good day, <?= e(explode(' ', current_user()['name'])[0]) ?></h1><p>Your teaching timetable and current-term load.</p></div><a class="btn btn-primary" href="<?= e(url('faculty/my_schedule.php')) ?>"><i class="fa-regular fa-calendar me-2"></i>View timetable</a></div>
<div class="row g-3 mb-4"><div class="col-md-4"><div class="metric-card"><div class="metric-icon"><i class="fa-solid fa-book-open"></i></div><div class="metric-label">Current-term classes</div><div class="metric-value"><?= $classes ?></div></div></div><div class="col-md-4"><div class="metric-card"><div class="metric-icon"><i class="fa-regular fa-clock"></i></div><div class="metric-label">Scheduled hours</div><div class="metric-value"><?= number_format($hours, 1) ?><small>h</small></div></div></div><div class="col-md-4"><div class="metric-card"><div class="metric-icon"><i class="fa-solid fa-building"></i></div><div class="metric-label">Department</div><div class="metric-value metric-text"><?= e($faculty['department'] ?? 'Profile needed') ?></div><div class="metric-note"><?= e($faculty['employee_no'] ?? 'Ask your administrator to link your profile') ?></div></div></div></div>
<section class="panel"><div class="panel-heading"><div><h2>Quick access</h2><p>Stay on top of your teaching week.</p></div></div><div class="quick-link-row"><a href="<?= e(url('faculty/my_schedule.php?view=daily')) ?>"><i class="fa-regular fa-sun"></i><span>Today's classes</span><i class="fa-solid fa-arrow-right"></i></a><a href="<?= e(url('faculty/my_schedule.php?view=weekly')) ?>"><i class="fa-solid fa-calendar-week"></i><span>Weekly schedule</span><i class="fa-solid fa-arrow-right"></i></a><a href="<?= e(url('faculty/my_schedule.php?view=monthly')) ?>"><i class="fa-regular fa-calendar"></i><span>Monthly view</span><i class="fa-solid fa-arrow-right"></i></a></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>