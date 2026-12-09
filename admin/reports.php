<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$report = (string) ($_GET['export'] ?? '');
if (in_array($report, ['faculty', 'classrooms', 'schedules'], true)) {
    if ($report === 'faculty') {
        $rows = db()->query('SELECT u.name AS faculty, f.employee_no, f.department, COUNT(s.id) AS class_count, COALESCE(SUM(EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600), 0) AS teaching_hours FROM faculty f JOIN users u ON u.id = f.user_id LEFT JOIN schedules s ON s.faculty_id = f.id GROUP BY f.id, u.name, f.employee_no, f.department ORDER BY u.name')->fetchAll();
    } elseif ($report === 'classrooms') {
        $rows = db()->query('SELECT r.room_code, r.building, r.room_type, r.capacity, COUNT(s.id) AS class_count, COALESCE(SUM(EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600), 0) AS booked_hours FROM classrooms r LEFT JOIN schedules s ON s.classroom_id = r.id GROUP BY r.id, r.room_code, r.building, r.room_type, r.capacity ORDER BY r.room_code')->fetchAll();
    } else {
        $rows = db()->query("SELECT ay.label AS academic_year, sem.name AS semester, s.day_of_week, s.start_time, s.end_time, c.code AS course, sec.year_level, sec.name AS section, sub.code AS subject, u.name AS faculty, r.room_code FROM schedules s JOIN academic_years ay ON ay.id = s.academic_year_id JOIN semesters sem ON sem.id = s.semester_id JOIN sections sec ON sec.id = s.section_id JOIN courses c ON c.id = sec.course_id JOIN subjects sub ON sub.id = s.subject_id JOIN faculty f ON f.id = s.faculty_id JOIN users u ON u.id = f.user_id JOIN classrooms r ON r.id = s.classroom_id ORDER BY ay.label, sem.id, array_position(ARRAY['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], s.day_of_week), s.start_time")->fetchAll();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="campus-' . $report . '-report.csv"');
    $output = fopen('php://output', 'w');
    $safeCell = static function (mixed $value): mixed {
        return is_string($value) && preg_match('/^\s*[=+\-@]/u', $value) ? "'" . $value : $value;
    };
    if ($rows) {
        fputcsv($output, array_map($safeCell, array_keys($rows[0])));
        foreach ($rows as $row) fputcsv($output, array_map($safeCell, array_values($row)));
    }
    fclose($output);
    exit;
}
$loads = db()->query('SELECT u.name AS faculty, f.department, COUNT(s.id) AS classes, COALESCE(SUM(EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600), 0) AS hours FROM faculty f JOIN users u ON u.id = f.user_id LEFT JOIN schedules s ON s.faculty_id = f.id GROUP BY f.id, u.name, f.department ORDER BY u.name')->fetchAll();
$rooms = db()->query('SELECT r.room_code, r.building, r.room_type, r.capacity, COUNT(s.id) AS classes, COALESCE(SUM(EXTRACT(EPOCH FROM (s.end_time - s.start_time)) / 3600), 0) AS hours FROM classrooms r LEFT JOIN schedules s ON s.classroom_id = r.id GROUP BY r.id, r.room_code, r.building, r.room_type, r.capacity ORDER BY r.room_code')->fetchAll();
$pageTitle = 'Reports';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Insights</div><h1>Reports</h1><p>Teaching loads, room utilization, and printable class schedules.</p></div><button class="btn btn-outline-primary" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / Save PDF</button></div>
<div class="report-actions"><a class="report-link" href="?export=faculty"><span><i class="fa-solid fa-person-chalkboard"></i></span><div><strong>Faculty teaching loads</strong><small>Download CSV report</small></div><i class="fa-solid fa-download ms-auto"></i></a><a class="report-link" href="?export=classrooms"><span><i class="fa-solid fa-building"></i></span><div><strong>Classroom utilization</strong><small>Download CSV report</small></div><i class="fa-solid fa-download ms-auto"></i></a><a class="report-link" href="?export=schedules"><span><i class="fa-solid fa-calendar-days"></i></span><div><strong>Class schedules</strong><small>Download CSV report</small></div><i class="fa-solid fa-download ms-auto"></i></a></div>
<section class="panel mt-4"><div class="panel-heading"><div><h2>Faculty teaching load</h2><p>Scheduled class count and assigned hours</p></div></div><div class="table-responsive"><table class="table"><thead><tr><th>Faculty</th><th>Department</th><th>Classes</th><th>Teaching hours</th></tr></thead><tbody><?php foreach ($loads as $row): ?><tr><td><?= e($row['faculty']) ?></td><td><?= e($row['department']) ?></td><td><?= (int) $row['classes'] ?></td><td><?= number_format((float) $row['hours'], 1) ?> h</td></tr><?php endforeach; ?><?php if (!$loads): ?><tr><td colspan="4" class="empty-state">No faculty records available.</td></tr><?php endif; ?></tbody></table></div></section>
<section class="panel mt-4"><div class="panel-heading"><div><h2>Classroom utilization</h2><p>Total booked hours across scheduled classes</p></div></div><div class="table-responsive"><table class="table"><thead><tr><th>Room</th><th>Building</th><th>Type</th><th>Capacity</th><th>Classes</th><th>Booked hours</th></tr></thead><tbody><?php foreach ($rooms as $row): ?><tr><td><strong><?= e($row['room_code']) ?></strong></td><td><?= e($row['building']) ?></td><td><?= e($row['room_type']) ?></td><td><?= (int) $row['capacity'] ?></td><td><?= (int) $row['classes'] ?></td><td><?= number_format((float) $row['hours'], 1) ?> h</td></tr><?php endforeach; ?><?php if (!$rooms): ?><tr><td colspan="6" class="empty-state">No classrooms available.</td></tr><?php endif; ?></tbody></table></div></section>
<p class="small text-secondary mt-3">To save a PDF, choose “Save as PDF” in the browser print dialog.</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>