<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$counts = [
    'Faculty' => (int) db()->query('SELECT COUNT(*) FROM faculty')->fetchColumn(),
    'Students' => (int) db()->query('SELECT COUNT(*) FROM students')->fetchColumn(),
    'Classrooms' => (int) db()->query('SELECT COUNT(*) FROM classrooms WHERE is_active = 1')->fetchColumn(),
    'Subjects' => (int) db()->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'Scheduled classes' => (int) db()->query('SELECT COUNT(*) FROM schedules')->fetchColumn(),
];
$availableRooms = (int) db()->query("SELECT COUNT(*) FROM classrooms r WHERE r.is_active = 1 AND NOT EXISTS (SELECT 1 FROM schedules s WHERE s.classroom_id = r.id AND s.day_of_week = TO_CHAR(CURRENT_DATE, 'FMDay') AND LOCALTIME >= s.start_time AND LOCALTIME < s.end_time)")->fetchColumn();
$conflicts = (int) db()->query("SELECT COUNT(*) FROM schedules a JOIN schedules b ON a.id < b.id AND a.academic_year_id = b.academic_year_id AND a.semester_id = b.semester_id AND a.day_of_week = b.day_of_week AND a.start_time < b.end_time AND a.end_time > b.start_time AND (a.faculty_id = b.faculty_id OR a.classroom_id = b.classroom_id OR a.section_id = b.section_id)")->fetchColumn();
$activity = db()->query('SELECT a.action, a.details, a.created_at, u.name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 8')->fetchAll();
$max = max(1, max($counts));
$pageTitle = 'Administrator dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Overview</div><h1>Administrator dashboard</h1><p>Academic operations at a glance.</p></div><a class="btn btn-primary" href="<?= e(url('admin/schedules.php')) ?>"><i class="fa-solid fa-plus me-2"></i>Create schedule</a></div>
<div class="row g-3 summary-grid">
    <?php $icons = ['Faculty' => 'chalkboard-user', 'Students' => 'user-graduate', 'Classrooms' => 'door-open', 'Subjects' => 'book-open', 'Scheduled classes' => 'calendar-check']; foreach ($counts as $label => $count): ?>
    <div class="col-6 col-xl"><div class="metric-card"><div class="metric-icon"><i class="fa-solid fa-<?= e($icons[$label]) ?>"></i></div><div class="metric-label"><?= e($label) ?></div><div class="metric-value"><?= number_format($count) ?></div><div class="metric-note">Current records</div></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-4 mt-1">
    <div class="col-xl-7"><section class="panel h-100"><div class="panel-heading"><div><h2>Campus snapshot</h2><p>Record volume across the system</p></div><span class="panel-icon"><i class="fa-solid fa-chart-simple"></i></span></div>
        <div class="chart-list"><?php foreach ($counts as $label => $count): ?><div class="chart-row"><div class="d-flex justify-content-between mb-2"><span><?= e($label) ?></span><strong><?= number_format($count) ?></strong></div><div class="chart-track"><span style="width: <?= (int) round($count / $max * 100) ?>%"></span></div></div><?php endforeach; ?></div>
        <div class="snapshot-footer"><span><i class="fa-solid fa-door-open me-2"></i><?= number_format($availableRooms) ?> rooms free right now</span><span class="text-success"><i class="fa-solid fa-circle-check me-1"></i>Conflicts are checked on save</span></div>
    </section></div>
    <div class="col-xl-5"><section class="panel h-100"><div class="panel-heading"><div><h2>Recent activity</h2><p>Latest administrator actions</p></div><i class="fa-regular fa-clock text-secondary"></i></div>
        <?php if (!$activity): ?><div class="empty-state">Activity will appear here as records are managed.</div><?php else: ?><div class="activity-list"><?php foreach ($activity as $item): ?><div class="activity-item"><span class="activity-dot"></span><div><strong><?= e($item['action']) ?></strong><div class="small text-secondary"><?= e($item['name'] ?? 'Former user') ?><?= $item['details'] ? ' · ' . e($item['details']) : '' ?></div><time><?= e(date('M j, g:i a', strtotime($item['created_at']))) ?></time></div></div><?php endforeach; ?></div><?php endif; ?>
    </section></div>
</div>
<section class="panel mt-4"><div class="panel-heading"><div><h2>Schedule health</h2><p>Overlapping assignments are rejected when schedules are saved.</p></div><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/schedules.php')) ?>">Review schedules <i class="fa-solid fa-arrow-right ms-1"></i></a></div><div class="health-strip"><div><span class="health-number <?= $conflicts ? 'text-danger' : '' ?>"><?= number_format($conflicts) ?></span><span>Unresolved conflicts</span></div><div><span class="health-number"><?= number_format($availableRooms) ?></span><span>Rooms available now</span></div><div><span class="health-number"><?= number_format($counts['Scheduled classes']) ?></span><span>Classes scheduled</span></div></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>