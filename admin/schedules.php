<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
$editing = null;
$error = '';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'save');
    $scheduleId = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'delete') {
            $delete = $pdo->prepare('DELETE FROM schedules WHERE id = ?');
            $delete->execute([$scheduleId]);
            log_activity('Deleted schedule', 'Schedule #' . $scheduleId);
            flash('success', 'Schedule deleted.');
            redirect('admin/schedules.php');
        }

        $values = [
            'academic_year_id' => (int) ($_POST['academic_year_id'] ?? 0),
            'semester_id' => (int) ($_POST['semester_id'] ?? 0),
            'section_id' => (int) ($_POST['section_id'] ?? 0),
            'subject_id' => (int) ($_POST['subject_id'] ?? 0),
            'faculty_id' => (int) ($_POST['faculty_id'] ?? 0),
            'classroom_id' => (int) ($_POST['classroom_id'] ?? 0),
            'day_of_week' => (string) ($_POST['day_of_week'] ?? ''),
            'start_time' => (string) ($_POST['start_time'] ?? ''),
            'end_time' => (string) ($_POST['end_time'] ?? ''),
        ];
        if (in_array(0, array_slice($values, 0, 6), true) || !in_array($values['day_of_week'], $days, true)) {
            throw new RuntimeException('Choose an academic year, semester, section, subject, faculty member, classroom, and day.');
        }
        if (!valid_time_range($values['start_time'], $values['end_time'])) {
            throw new RuntimeException('The end time must be later than a valid start time.');
        }

        $details = $pdo->prepare('SELECT sec.course_id, sec.year_level, sec.student_count, sub.course_id AS subject_course_id, sub.year_level AS subject_year, room.capacity FROM sections sec JOIN subjects sub ON sub.id = ? JOIN classrooms room ON room.id = ? WHERE sec.id = ? AND room.is_active = 1 AND EXISTS (SELECT 1 FROM faculty f JOIN users fu ON fu.id = f.user_id WHERE f.id = ? AND fu.is_active = 1)');
        $details->execute([$values['subject_id'], $values['classroom_id'], $values['section_id'], $values['faculty_id']]);
        $fit = $details->fetch();
        if (!$fit) throw new RuntimeException('The selected section, subject, or active room could not be found.');
        if ((int) $fit['course_id'] !== (int) $fit['subject_course_id'] || (int) $fit['year_level'] !== (int) $fit['subject_year']) {
            throw new RuntimeException('That subject is not assigned to the selected course and year level.');
        }
        if ((int) $fit['student_count'] > (int) $fit['capacity']) {
            throw new RuntimeException('Room capacity (' . $fit['capacity'] . ') is below the section size (' . $fit['student_count'] . ').');
        }

        $overlap = $pdo->prepare("SELECT s.id,
            CASE WHEN s.faculty_id = ? THEN 'faculty member' WHEN s.classroom_id = ? THEN 'classroom' ELSE 'section' END AS conflict_type
            FROM schedules s
            WHERE s.academic_year_id = ? AND s.semester_id = ? AND s.day_of_week = ?
              AND s.start_time < ? AND s.end_time > ?
              AND (s.faculty_id = ? OR s.classroom_id = ? OR s.section_id = ?)
              AND s.id <> ? LIMIT 1");
        $overlap->execute([
            $values['faculty_id'], $values['classroom_id'], $values['academic_year_id'], $values['semester_id'],
            $values['day_of_week'], $values['end_time'], $values['start_time'], $values['faculty_id'],
            $values['classroom_id'], $values['section_id'], $scheduleId,
        ]);
        if ($conflict = $overlap->fetch()) {
            throw new RuntimeException('Scheduling conflict: this ' . $conflict['conflict_type'] . ' already has a class during that time.');
        }

        $isNew = !$scheduleId;
        if ($scheduleId) {
            $set = implode(', ', array_map(static fn(string $column): string => $column . ' = ?', array_keys($values)));
            $pdo->prepare('UPDATE schedules SET ' . $set . ' WHERE id = ?')->execute([...array_values($values), $scheduleId]);
        } else {
            $columns = implode(', ', array_keys($values));
            $placeholders = implode(', ', array_fill(0, count($values), '?'));
            $insert = $pdo->prepare('INSERT INTO schedules (' . $columns . ') VALUES (' . $placeholders . ') RETURNING id');
            $insert->execute(array_values($values));
            $scheduleId = (int) $insert->fetchColumn();
        }
        log_activity($isNew ? 'Added schedule' : 'Updated schedule', 'Schedule #' . $scheduleId);
        flash('success', 'Schedule ' . ($isNew ? 'created' : 'saved') . ' successfully.');
        redirect('admin/schedules.php');
    } catch (Throwable $exception) {
        $error = $exception instanceof PDOException ? 'Could not save this schedule. Confirm all selected records are valid.' : $exception->getMessage();
    }
}

if ($id) {
    $editQuery = $pdo->prepare('SELECT * FROM schedules WHERE id = ?');
    $editQuery->execute([$id]);
    $editing = $editQuery->fetch() ?: null;
    if (!$editing) $id = 0;
}
$years = $pdo->query('SELECT id, label FROM academic_years ORDER BY is_current DESC, label DESC')->fetchAll();
$semesters = $pdo->query('SELECT id, name FROM semesters ORDER BY is_current DESC, id')->fetchAll();
$sections = $pdo->query("SELECT sec.id, CONCAT(c.code, ' · Year ', sec.year_level, ' / ', sec.name) AS label FROM sections sec JOIN courses c ON c.id = sec.course_id ORDER BY c.code, sec.year_level, sec.name")->fetchAll();
$subjects = $pdo->query("SELECT sub.id, CONCAT(sub.code, ' · ', sub.name, ' (', c.code, ' Y', sub.year_level, ')') AS label FROM subjects sub JOIN courses c ON c.id = sub.course_id ORDER BY sub.code")->fetchAll();
$faculty = $pdo->query("SELECT f.id, CONCAT(u.name, ' · ', f.employee_no) AS label FROM faculty f JOIN users u ON u.id = f.user_id WHERE u.is_active = 1 ORDER BY u.name")->fetchAll();
$rooms = $pdo->query("SELECT id, CONCAT(room_code, ' · ', room_type, ' · capacity ', capacity) AS label FROM classrooms WHERE is_active = 1 ORDER BY room_code")->fetchAll();
$roomFilterOptions = $pdo->query('SELECT id, room_code FROM classrooms ORDER BY room_code')->fetchAll();

$filters = [
    'year' => (int) ($_GET['year'] ?? 0), 'semester' => (int) ($_GET['semester'] ?? 0),
    'day' => (string) ($_GET['day'] ?? ''), 'room' => (int) ($_GET['room'] ?? 0), 'q' => trim((string) ($_GET['q'] ?? '')),
];
$sql = 'SELECT s.id, ay.label AS academic_year, sem.name AS semester, c.code AS course, sec.year_level, sec.name AS section, sub.code AS subject_code, sub.name AS subject, u.name AS faculty_name, r.room_code, s.day_of_week, s.start_time, s.end_time FROM schedules s JOIN academic_years ay ON ay.id = s.academic_year_id JOIN semesters sem ON sem.id = s.semester_id JOIN sections sec ON sec.id = s.section_id JOIN courses c ON c.id = sec.course_id JOIN subjects sub ON sub.id = s.subject_id JOIN faculty f ON f.id = s.faculty_id JOIN users u ON u.id = f.user_id JOIN classrooms r ON r.id = s.classroom_id WHERE 1=1';
$params = [];
if ($filters['year']) { $sql .= ' AND s.academic_year_id = ?'; $params[] = $filters['year']; }
if ($filters['semester']) { $sql .= ' AND s.semester_id = ?'; $params[] = $filters['semester']; }
if (in_array($filters['day'], $days, true)) { $sql .= ' AND s.day_of_week = ?'; $params[] = $filters['day']; }
if ($filters['room']) { $sql .= ' AND s.classroom_id = ?'; $params[] = $filters['room']; }
if ($filters['q'] !== '') {
    $sql .= ' AND (c.code ILIKE ? OR sec.name ILIKE ? OR sub.code ILIKE ? OR sub.name ILIKE ? OR u.name ILIKE ? OR r.room_code ILIKE ?)';
    foreach (range(1, 6) as $_) $params[] = '%' . $filters['q'] . '%';
}
$sql .= " ORDER BY array_position(ARRAY['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], s.day_of_week), s.start_time";
$list = $pdo->prepare($sql);
$list->execute($params);
$schedules = $list->fetchAll();
$pageTitle = 'Schedule management';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Timetables</div><h1>Schedule management</h1><p>Build class assignments with live conflict and room-capacity checks.</p></div></div>
<?php if ($error): ?><div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= e($error) ?></div><?php endif; ?>
<section class="panel form-panel mb-4"><div class="panel-heading"><div><h2><?= $id ? 'Edit class schedule' : 'Create class schedule' ?></h2><p>Overlaps are checked across faculty, room, and section.</p></div></div>
<form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $id ?>">
<?php
$formFields = [
    'academic_year_id' => ['Academic year', $years], 'semester_id' => ['Semester', $semesters],
    'section_id' => ['Course / year / section', $sections], 'subject_id' => ['Subject', $subjects],
    'faculty_id' => ['Faculty member', $faculty], 'classroom_id' => ['Classroom', $rooms],
];
foreach ($formFields as $field => [$label, $options]): ?>
<div class="col-12 col-md-6 col-xl-2"><label class="form-label" for="<?= e($field) ?>"><?= e($label) ?></label><select class="form-select" name="<?= e($field) ?>" id="<?= e($field) ?>" required><option value="">Choose...</option><?php foreach ($options as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (int) ($editing[$field] ?? 0) === (int) $option['id'] ? 'selected' : '' ?>><?= e($option['label']) ?></option><?php endforeach; ?></select></div>
<?php endforeach; ?>
<div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="day_of_week">Day</label><select class="form-select" id="day_of_week" name="day_of_week" required><option value="">Choose...</option><?php foreach ($days as $day): ?><option <?= ($editing['day_of_week'] ?? '') === $day ? 'selected' : '' ?>><?= e($day) ?></option><?php endforeach; ?></select></div>
<div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="start_time">Start time</label><input class="form-control" type="time" id="start_time" name="start_time" value="<?= e(substr($editing['start_time'] ?? '', 0, 5)) ?>" required></div>
<div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="end_time">End time</label><input class="form-control" type="time" id="end_time" name="end_time" value="<?= e(substr($editing['end_time'] ?? '', 0, 5)) ?>" required></div>
<div class="col-12 d-flex gap-2 align-items-end"><button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-2"></i><?= $id ? 'Save changes' : 'Add to timetable' ?></button><?php if ($id): ?><a class="btn btn-light" href="<?= e(url('admin/schedules.php')) ?>">Cancel edit</a><?php endif; ?><span class="small text-secondary ms-md-auto"><i class="fa-solid fa-shield-halved me-1"></i>Conflicts are never saved</span></div>
</form></section>
<section class="panel table-panel"><div class="panel-heading"><div><h2>Class timetable</h2><p><?= count($schedules) ?> matching assignment<?= count($schedules) === 1 ? '' : 's' ?></p></div><div class="table-search"><i class="fa-solid fa-magnifying-glass"></i><input form="scheduleFilters" type="search" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>" placeholder="Search schedules"></div></div>
<form id="scheduleFilters" method="get" class="filter-row"><select class="form-select form-select-sm" name="year"><option value="0">All academic years</option><?php foreach ($years as $year): ?><option value="<?= (int) $year['id'] ?>" <?= $filters['year'] === (int) $year['id'] ? 'selected' : '' ?>><?= e($year['label']) ?></option><?php endforeach; ?></select><select class="form-select form-select-sm" name="semester"><option value="0">All semesters</option><?php foreach ($semesters as $semester): ?><option value="<?= (int) $semester['id'] ?>" <?= $filters['semester'] === (int) $semester['id'] ? 'selected' : '' ?>><?= e($semester['name']) ?></option><?php endforeach; ?></select><select class="form-select form-select-sm" name="day"><option value="">All days</option><?php foreach ($days as $day): ?><option <?= $filters['day'] === $day ? 'selected' : '' ?>><?= e($day) ?></option><?php endforeach; ?></select><select class="form-select form-select-sm" name="room"><option value="0">All rooms</option><?php foreach ($roomFilterOptions as $roomOption): ?><option value="<?= (int) $roomOption['id'] ?>" <?= $filters['room'] === (int) $roomOption['id'] ? 'selected' : '' ?>><?= e($roomOption['room_code']) ?></option><?php endforeach; ?></select><button class="btn btn-sm btn-outline-primary">Apply filters</button><a class="btn btn-sm btn-light" href="<?= e(url('admin/schedules.php')) ?>">Clear</a></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Day / time</th><th>Course / section</th><th>Subject</th><th>Faculty</th><th>Room</th><th>Term</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($schedules as $schedule): ?><tr><td><strong><?= e($schedule['day_of_week']) ?></strong><div class="small text-secondary"><?= e(date('g:i A', strtotime($schedule['start_time']))) ?> – <?= e(date('g:i A', strtotime($schedule['end_time']))) ?></div></td><td><?= e($schedule['course']) ?> · Y<?= (int) $schedule['year_level'] ?><?= e($schedule['section']) ?></td><td><strong><?= e($schedule['subject_code']) ?></strong><div class="small text-secondary"><?= e($schedule['subject']) ?></div></td><td><?= e($schedule['faculty_name']) ?></td><td><?= e($schedule['room_code']) ?></td><td><?= e($schedule['academic_year']) ?><div class="small text-secondary"><?= e($schedule['semester']) ?></div></td><td class="text-end text-nowrap"><a class="btn btn-sm btn-light" href="<?= e(url('admin/schedules.php?edit=' . $schedule['id'])) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a> <form method="post" class="d-inline" data-confirm="Delete this class schedule?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $schedule['id'] ?>"><button class="btn btn-sm btn-light text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button></form></td></tr><?php endforeach; ?>
<?php if (!$schedules): ?><tr><td colspan="7" class="empty-state">No schedules match these filters. Create one above to get started.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>