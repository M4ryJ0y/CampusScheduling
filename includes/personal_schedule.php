<?php
require_once __DIR__ . '/functions.php';
require_login();
$user = current_user();
$role = $user['role'];
$profile = null;
if ($role === 'faculty') {
    $query = db()->prepare('SELECT id FROM faculty WHERE user_id = ?');
    $query->execute([$user['id']]);
    $profile = $query->fetchColumn();
    $ownerWhere = 's.faculty_id = ?';
    $ownerId = (int) $profile;
} else {
    $query = db()->prepare('SELECT section_id FROM students WHERE user_id = ?');
    $query->execute([$user['id']]);
    $profile = $query->fetchColumn();
    $ownerWhere = 's.section_id = ?';
    $ownerId = (int) $profile;
}
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$view = in_array($_GET['view'] ?? '', ['daily', 'weekly', 'monthly'], true) ? (string) $_GET['view'] : 'weekly';
$date = DateTime::createFromFormat('Y-m-d', (string) ($_GET['date'] ?? date('Y-m-d'))) ?: new DateTime('today');
$selectedDay = $days[(int) $date->format('N') - 1];
$monday = (clone $date)->modify('monday this week');
$month = DateTime::createFromFormat('Y-m', (string) ($_GET['month'] ?? $date->format('Y-m'))) ?: new DateTime('first day of this month');
$monthStart = (clone $month)->modify('first day of this month');
$monthEnd = (clone $month)->modify('last day of this month');
$monthGridStart = (clone $monthStart)->modify('monday this week');
$monthGridEnd = (clone $monthEnd)->modify('sunday this week');
$querySql = 'SELECT s.id, s.day_of_week, s.start_time, s.end_time, ay.label AS academic_year, sem.name AS semester, c.code AS course, sec.year_level, sec.name AS section, sub.code AS subject_code, sub.name AS subject, u.name AS faculty_name, r.room_code FROM schedules s JOIN academic_years ay ON ay.id = s.academic_year_id JOIN semesters sem ON sem.id = s.semester_id JOIN sections sec ON sec.id = s.section_id JOIN courses c ON c.id = sec.course_id JOIN subjects sub ON sub.id = s.subject_id JOIN faculty f ON f.id = s.faculty_id JOIN users u ON u.id = f.user_id JOIN classrooms r ON r.id = s.classroom_id WHERE ' . $ownerWhere . ' AND ay.is_current = 1 AND sem.is_current = 1 ORDER BY array_position(ARRAY[\'Monday\', \'Tuesday\', \'Wednesday\', \'Thursday\', \'Friday\', \'Saturday\', \'Sunday\'], s.day_of_week), s.start_time';
$statement = db()->prepare($querySql);
$statement->execute([$ownerId]);
$allSchedules = $profile ? $statement->fetchAll() : [];
$byDay = array_fill_keys($days, []);
foreach ($allSchedules as $schedule) $byDay[$schedule['day_of_week']][] = $schedule;
$pageTitle = 'My schedule';
require __DIR__ . '/header.php';
?>
<div class="page-heading"><div><div class="eyebrow"><?= $role === 'faculty' ? 'Teaching timetable' : 'Class timetable' ?></div><h1><?= $role === 'faculty' ? 'My teaching schedule' : 'My class schedule' ?></h1><p>Current academic year and semester</p></div><button class="btn btn-outline-primary" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print</button></div>
<div class="schedule-toolbar"><div class="nav nav-pills" role="tablist"><?php foreach (['daily' => 'Day', 'weekly' => 'Week', 'monthly' => 'Month'] as $key => $label): ?><a class="nav-link <?= $view === $key ? 'active' : '' ?>" href="?view=<?= e($key) ?>&date=<?= e($date->format('Y-m-d')) ?>&month=<?= e($month->format('Y-m')) ?>"><?= e($label) ?></a><?php endforeach; ?></div><form class="d-flex gap-2" method="get"><input type="hidden" name="view" value="<?= e($view) ?>"><?php if ($view === 'monthly'): ?><input class="form-control" type="month" name="month" value="<?= e($month->format('Y-m')) ?>"><?php else: ?><input class="form-control" type="date" name="date" value="<?= e($date->format('Y-m-d')) ?>"><?php endif; ?><button class="btn btn-primary">Go</button></form></div>
<?php if (!$profile): ?><section class="panel empty-state">Your account is not linked to a <?= $role === 'faculty' ? 'faculty' : 'student' ?> record yet. Contact the administrator to complete your profile.</section>
<?php elseif (!$allSchedules): ?><section class="panel empty-state"><i class="fa-regular fa-calendar-xmark"></i><h2>No current-term classes</h2><p>Your timetable will appear here once your classes are scheduled for the active term.</p></section>
<?php elseif ($view === 'daily'): ?><section class="panel"><div class="panel-heading"><div><h2><?= e($date->format('l, F j, Y')) ?></h2><p><?= e($selectedDay) ?> schedule</p></div></div><?php if (!$byDay[$selectedDay]): ?><div class="empty-state">No classes scheduled for this day.</div><?php else: ?><div class="agenda-list"><?php foreach ($byDay[$selectedDay] as $entry): ?><article class="agenda-item"><div class="agenda-time"><?= e(date('g:i A', strtotime($entry['start_time']))) ?><span><?= e(date('g:i A', strtotime($entry['end_time']))) ?></span></div><div class="agenda-rule"></div><div class="agenda-content"><strong><?= e($entry['subject_code']) ?> · <?= e($entry['subject']) ?></strong><div><?= e($entry['course']) ?> · Year <?= (int) $entry['year_level'] ?><?= e($entry['section']) ?> <span class="dot-separator">·</span> <?= e($entry['room_code']) ?></div><?php if ($role === 'student'): ?><div class="small text-secondary">Instructor: <?= e($entry['faculty_name']) ?></div><?php else: ?><div class="small text-secondary"><?= e($entry['semester']) ?> · <?= e($entry['academic_year']) ?></div><?php endif; ?></div></article><?php endforeach; ?></div><?php endif; ?></section>
<?php elseif ($view === 'weekly'): ?><section class="panel timetable-panel"><div class="panel-heading"><div><h2>Week of <?= e($monday->format('M j')) ?></h2><p>Times shown in local campus time</p></div><div class="legend-dot"><span></span>Scheduled class</div></div><div class="week-grid" style="--day-count: 7"><div class="grid-corner">Time</div><?php for ($index = 0; $index < 7; $index++): $weekdayDate = (clone $monday)->modify('+' . $index . ' days'); ?><div class="day-heading"><?= e(substr($days[$index], 0, 3)) ?><small><?= e($weekdayDate->format('M j')) ?></small></div><?php endfor; ?>
<?php for ($half = 0; $half < 32; $half++): if ($half % 2 === 0): ?><div class="time-label" style="grid-row: <?= $half + 2 ?> / span 2"><?= e(date('g A', strtotime('06:00 +' . ($half / 2) . ' hours'))) ?></div><?php endif; ?><?php for ($dayIndex = 0; $dayIndex < 7; $dayIndex++): ?><div class="grid-slot" style="grid-column: <?= $dayIndex + 2 ?>; grid-row: <?= $half + 2 ?>"></div><?php endfor; ?><?php endfor; ?>
<?php foreach ($allSchedules as $entry): $dayIndex = array_search($entry['day_of_week'], $days, true); $startMinutes = ((int) substr($entry['start_time'], 0, 2) * 60) + (int) substr($entry['start_time'], 3, 2); $endMinutes = ((int) substr($entry['end_time'], 0, 2) * 60) + (int) substr($entry['end_time'], 3, 2); $startSlot = max(0, (int) floor(($startMinutes - 360) / 30)); $endSlot = min(32, (int) ceil(($endMinutes - 360) / 30)); if ($endSlot <= $startSlot) continue; ?><article class="class-block" style="grid-column: <?= $dayIndex + 2 ?>; grid-row: <?= $startSlot + 2 ?> / span <?= $endSlot - $startSlot ?>"><strong><?= e($entry['subject_code']) ?></strong><span><?= e(date('g:i', strtotime($entry['start_time']))) ?>–<?= e(date('g:i A', strtotime($entry['end_time']))) ?></span><span><?= e($entry['room_code']) ?></span><?php if ($role === 'student'): ?><span><?= e($entry['faculty_name']) ?></span><?php endif; ?></article><?php endforeach; ?></div></section>
<?php else: ?><section class="panel"><div class="panel-heading"><div><h2><?= e($month->format('F Y')) ?></h2><p>Recurring weekly classes shown on each matching weekday</p></div></div><div class="month-grid"><?php foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $dayLabel): ?><div class="month-day-label"><?= e($dayLabel) ?></div><?php endforeach; ?><?php for ($calendarDay = clone $monthGridStart; $calendarDay <= $monthGridEnd; $calendarDay->modify('+1 day')): $dayName = $days[(int) $calendarDay->format('N') - 1]; ?><div class="month-cell <?= $calendarDay->format('m') !== $month->format('m') ? 'outside-month' : '' ?>"><span class="month-date"><?= e($calendarDay->format('j')) ?></span><?php foreach ($byDay[$dayName] as $entry): ?><div class="month-event"><strong><?= e($entry['subject_code']) ?></strong><span><?= e(date('g:i A', strtotime($entry['start_time']))) ?></span></div><?php endforeach; ?></div><?php endfor; ?></div></section><?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>