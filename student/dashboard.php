<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');
$query = db()->prepare('SELECT st.id, st.section_id, st.student_no, sec.name AS section_name, sec.year_level, c.code AS course FROM students st LEFT JOIN sections sec ON sec.id = st.section_id LEFT JOIN courses c ON c.id = sec.course_id WHERE st.user_id = ?');
$query->execute([current_user()['id']]);
$student = $query->fetch();
$classCount = 0;
if ($student && $student['section_id']) {
    $stats = db()->prepare('SELECT COUNT(*) FROM schedules s JOIN academic_years ay ON ay.id = s.academic_year_id AND ay.is_current = 1 JOIN semesters sem ON sem.id = s.semester_id AND sem.is_current = 1 WHERE s.section_id = ?');
    $stats->execute([$student['section_id']]);
    $classCount = (int) $stats->fetchColumn();
}
$pageTitle = 'Student dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Student workspace</div><h1>Welcome, <?= e(explode(' ', current_user()['name'])[0]) ?></h1><p>Your classes and section information for the active term.</p></div><a class="btn btn-primary" href="<?= e(url('student/my_schedule.php')) ?>"><i class="fa-regular fa-calendar me-2"></i>Open class schedule</a></div>
<div class="row g-3 mb-4"><div class="col-md-4"><div class="metric-card"><div class="metric-icon"><i class="fa-solid fa-graduation-cap"></i></div><div class="metric-label">Course</div><div class="metric-value metric-text"><?= e($student['course'] ?? 'Profile needed') ?></div></div></div><div class="col-md-4"><div class="metric-card"><div class="metric-icon"><i class="fa-solid fa-people-group"></i></div><div class="metric-label">Year & section</div><div class="metric-value"><?= $student && $student['year_level'] ? 'Year ' . (int) $student['year_level'] . e($student['section_name']) : '—' ?></div></div></div><div class="col-md-4"><div class="metric-card"><div class="metric-icon"><i class="fa-solid fa-book-open"></i></div><div class="metric-label">Scheduled classes</div><div class="metric-value"><?= $classCount ?></div><div class="metric-note"><?= e($student['student_no'] ?? 'Ask your administrator to link your profile') ?></div></div></div></div>
<section class="panel"><div class="panel-heading"><div><h2>Your timetable</h2><p>Check class times, instructors, and assigned rooms.</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('student/my_schedule.php?view=weekly')) ?>">Weekly view <i class="fa-solid fa-arrow-right ms-1"></i></a></div><div class="quick-link-row"><a href="<?= e(url('student/my_schedule.php?view=daily')) ?>"><i class="fa-regular fa-sun"></i><span>Today's classes</span><i class="fa-solid fa-arrow-right"></i></a><a href="<?= e(url('student/my_schedule.php?view=weekly')) ?>"><i class="fa-solid fa-calendar-week"></i><span>Weekly timetable</span><i class="fa-solid fa-arrow-right"></i></a><a href="<?= e(url('student/my_schedule.php?view=monthly')) ?>"><i class="fa-regular fa-calendar"></i><span>Monthly view</span><i class="fa-solid fa-arrow-right"></i></a></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>