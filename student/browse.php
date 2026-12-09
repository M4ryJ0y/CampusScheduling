<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('student');
$courses = db()->query('SELECT id, code FROM courses ORDER BY code')->fetchAll();
$semesters = db()->query('SELECT id, name FROM semesters ORDER BY id')->fetchAll();
$years = db()->query('SELECT id, label FROM academic_years ORDER BY label DESC')->fetchAll();
$courseId = (int) ($_GET['course'] ?? 0);
$yearLevel = (int) ($_GET['year_level'] ?? 0);
$sectionName = trim((string) ($_GET['section'] ?? ''));
$semesterId = (int) ($_GET['semester'] ?? 0);
$academicYearId = (int) ($_GET['academic_year'] ?? 0);
$sql = 'SELECT ay.label AS academic_year, sem.name AS semester, c.code AS course, sec.year_level, sec.name AS section, sub.code AS subject_code, sub.name AS subject, u.name AS faculty, r.room_code, s.day_of_week, s.start_time, s.end_time FROM schedules s JOIN academic_years ay ON ay.id = s.academic_year_id JOIN semesters sem ON sem.id = s.semester_id JOIN sections sec ON sec.id = s.section_id JOIN courses c ON c.id = sec.course_id JOIN subjects sub ON sub.id = s.subject_id JOIN faculty f ON f.id = s.faculty_id JOIN users u ON u.id = f.user_id JOIN classrooms r ON r.id = s.classroom_id WHERE 1=1';
$params = [];
if ($courseId) { $sql .= ' AND c.id = ?'; $params[] = $courseId; }
if ($yearLevel) { $sql .= ' AND sec.year_level = ?'; $params[] = $yearLevel; }
if ($sectionName !== '') { $sql .= ' AND sec.name = ?'; $params[] = $sectionName; }
if ($semesterId) { $sql .= ' AND sem.id = ?'; $params[] = $semesterId; }
if ($academicYearId) { $sql .= ' AND ay.id = ?'; $params[] = $academicYearId; }
$sql .= " ORDER BY ay.label DESC, sem.id, array_position(ARRAY['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], s.day_of_week), s.start_time";
$statement = db()->prepare($sql);
$statement->execute($params);
$results = $statement->fetchAll();
if (($_GET['export'] ?? '') === 'csv') {
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename="campus-class-schedules.csv"');
	$output = fopen('php://output', 'w');
	$safeCell = static fn(mixed $value): mixed => is_string($value) && preg_match('/^\s*[=+\-@]/u', $value) ? "'" . $value : $value;
	if ($results) {
		fputcsv($output, array_map($safeCell, array_keys($results[0])));
		foreach ($results as $row) fputcsv($output, array_map($safeCell, array_values($row)));
	}
	fclose($output);
	exit;
}
$downloadQuery = $_GET;
$downloadQuery['export'] = 'csv';
$pageTitle = 'Find schedules';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Schedule directory</div><h1>Find class schedules</h1><p>Search classes by course, year level, section, and academic term.</p></div><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= e(url('student/browse.php') . '?' . http_build_query($downloadQuery)) ?>"><i class="fa-solid fa-download me-2"></i>Download CSV</a><button class="btn btn-outline-primary" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print</button></div></div>
<section class="panel mb-4"><form method="get" class="row g-3 align-items-end"><div class="col-sm-6 col-lg"><label class="form-label">Course</label><select class="form-select" name="course"><option value="0">All courses</option><?php foreach ($courses as $course): ?><option value="<?= (int) $course['id'] ?>" <?= $courseId === (int) $course['id'] ? 'selected' : '' ?>><?= e($course['code']) ?></option><?php endforeach; ?></select></div><div class="col-sm-6 col-lg"><label class="form-label">Year level</label><select class="form-select" name="year_level"><option value="0">All years</option><?php for ($level = 1; $level <= 6; $level++): ?><option value="<?= $level ?>" <?= $yearLevel === $level ? 'selected' : '' ?>>Year <?= $level ?></option><?php endfor; ?></select></div><div class="col-sm-6 col-lg"><label class="form-label">Section</label><input class="form-control" name="section" value="<?= e($sectionName) ?>" placeholder="e.g. A"></div><div class="col-sm-6 col-lg"><label class="form-label">Academic year</label><select class="form-select" name="academic_year"><option value="0">All years</option><?php foreach ($years as $year): ?><option value="<?= (int) $year['id'] ?>" <?= $academicYearId === (int) $year['id'] ? 'selected' : '' ?>><?= e($year['label']) ?></option><?php endforeach; ?></select></div><div class="col-sm-6 col-lg"><label class="form-label">Semester</label><select class="form-select" name="semester"><option value="0">All semesters</option><?php foreach ($semesters as $semester): ?><option value="<?= (int) $semester['id'] ?>" <?= $semesterId === (int) $semester['id'] ? 'selected' : '' ?>><?= e($semester['name']) ?></option><?php endforeach; ?></select></div><div class="col-12 d-flex gap-2"><button class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-2"></i>Search schedules</button><a class="btn btn-light" href="<?= e(url('student/browse.php')) ?>">Reset</a></div></form></section>
<section class="panel table-panel"><div class="panel-heading"><div><h2>Matching classes</h2><p><?= count($results) ?> class<?= count($results) === 1 ? '' : 'es' ?></p></div></div><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Day / time</th><th>Course / section</th><th>Subject</th><th>Instructor</th><th>Room</th><th>Term</th></tr></thead><tbody><?php foreach ($results as $row): ?><tr><td><strong><?= e($row['day_of_week']) ?></strong><div class="small text-secondary"><?= e(date('g:i A', strtotime($row['start_time']))) ?> – <?= e(date('g:i A', strtotime($row['end_time']))) ?></div></td><td><?= e($row['course']) ?> · Y<?= (int) $row['year_level'] ?><?= e($row['section']) ?></td><td><strong><?= e($row['subject_code']) ?></strong><div class="small text-secondary"><?= e($row['subject']) ?></div></td><td><?= e($row['faculty']) ?></td><td><?= e($row['room_code']) ?></td><td><?= e($row['academic_year']) ?><div class="small text-secondary"><?= e($row['semester']) ?></div></td></tr><?php endforeach; ?><?php if (!$results): ?><tr><td colspan="6" class="empty-state">No classes match these filters.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>