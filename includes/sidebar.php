<?php
$user = current_user();
$role = $user['role'] ?? '';
$links = match ($role) {
    'admin' => [
        ['admin/dashboard.php', 'Gauge', 'Dashboard'],
        ['admin/manage.php?entity=faculty', 'Chalkboard-user', 'Faculty'],
        ['admin/manage.php?entity=students', 'User-graduate', 'Students'],
        ['admin/manage.php?entity=courses', 'Graduation-cap', 'Courses'],
        ['admin/manage.php?entity=sections', 'People-group', 'Sections'],
        ['admin/manage.php?entity=subjects', 'Book-open', 'Subjects'],
        ['admin/manage.php?entity=classrooms', 'Door-open', 'Classrooms'],
        ['admin/schedules.php', 'Calendar-days', 'Schedules'],
        ['admin/terms.php', 'Calendar-week', 'Academic terms'],
        ['admin/announcements.php', 'Bullhorn', 'Announcements'],
        ['admin/reports.php', 'Chart-column', 'Reports'],
    ],
    'faculty' => [['faculty/dashboard.php', 'Gauge', 'Dashboard'], ['faculty/my_schedule.php', 'Calendar-days', 'My Schedule'], ['faculty/announcements.php', 'Bullhorn', 'Announcements']],
    default => [['student/dashboard.php', 'Gauge', 'Dashboard'], ['student/my_schedule.php', 'Calendar-days', 'My Schedule'], ['student/browse.php', 'Magnifying-glass', 'Find schedules'], ['student/announcements.php', 'Bullhorn', 'Announcements']],
};
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= e(url(dashboard_path())) ?>"><span class="brand-mark"><i class="fa-solid fa-building-columns"></i></span><span>Campus<span class="brand-light">Schedule</span></span></a>
    <div class="sidebar-label"><?= e(ucfirst($role)) ?> workspace</div>
    <nav class="nav flex-column">
        <?php foreach ($links as [$path, $icon, $label]): ?>
            <a class="nav-link" href="<?= e(url($path)) ?>"><i class="fa-solid fa-<?= e(strtolower($icon)) ?>"></i><span><?= e($label) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom"><span class="status-dot"></span> Academic operations</div>
</aside>