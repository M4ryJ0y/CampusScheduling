<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');

$configs = [
    'faculty' => [
        'title' => 'Faculty', 'subtitle' => 'Faculty accounts and teaching assignments', 'table' => 'faculty', 'key' => 'id',
        'fields' => [
            'name' => ['Full name', 'text', 'users'], 'email' => ['Email address', 'email', 'users'], 'password' => ['Temporary password', 'password', 'users'],
            'employee_no' => ['Employee number', 'text', 'faculty'], 'department' => ['Department', 'text', 'faculty'], 'phone' => ['Phone', 'text', 'faculty'],
        ],
        'list' => 'SELECT f.id, f.employee_no, f.department, f.phone, u.name, u.email FROM faculty f LEFT JOIN users u ON u.id = f.user_id ORDER BY u.name',
        'columns' => ['employee_no' => 'Employee no.', 'name' => 'Name', 'email' => 'Email', 'department' => 'Department', 'phone' => 'Phone'], 'profile' => 'faculty',
    ],
    'students' => [
        'title' => 'Students', 'subtitle' => 'Student accounts, course sections, and enrollment counts', 'table' => 'students', 'key' => 'id',
        'fields' => [
            'name' => ['Full name', 'text', 'users'], 'email' => ['Email address', 'email', 'users'], 'password' => ['Temporary password', 'password', 'users'],
            'student_no' => ['Student number', 'text', 'students'], 'section_id' => ['Section', 'select', 'students'], 'phone' => ['Phone', 'text', 'students'],
        ],
        'list' => 'SELECT st.id, st.student_no, st.phone, u.name, u.email, c.code AS course, sec.year_level, sec.name AS section FROM students st LEFT JOIN users u ON u.id = st.user_id LEFT JOIN sections sec ON sec.id = st.section_id LEFT JOIN courses c ON c.id = sec.course_id ORDER BY u.name',
        'columns' => ['student_no' => 'Student no.', 'name' => 'Name', 'course' => 'Course', 'year_level' => 'Year', 'section' => 'Section', 'email' => 'Email'], 'profile' => 'students',
    ],
    'courses' => [
        'title' => 'Courses', 'subtitle' => 'Manage academic programs', 'table' => 'courses', 'key' => 'id',
        'fields' => ['code' => ['Course code', 'text', 'courses'], 'name' => ['Course name', 'text', 'courses']],
        'list' => 'SELECT id, code, name FROM courses ORDER BY code', 'columns' => ['code' => 'Code', 'name' => 'Course name'],
    ],
    'sections' => [
        'title' => 'Sections', 'subtitle' => 'Organize cohorts and expected class sizes', 'table' => 'sections', 'key' => 'id',
        'fields' => ['course_id' => ['Course', 'select', 'sections'], 'year_level' => ['Year level', 'number', 'sections'], 'name' => ['Section name', 'text', 'sections'], 'student_count' => ['Student count', 'number', 'sections']],
        'list' => 'SELECT sec.id, c.code AS course, sec.year_level, sec.name, sec.student_count FROM sections sec JOIN courses c ON c.id = sec.course_id ORDER BY c.code, sec.year_level, sec.name',
        'columns' => ['course' => 'Course', 'year_level' => 'Year', 'name' => 'Section', 'student_count' => 'Students'],
    ],
    'subjects' => [
        'title' => 'Subjects', 'subtitle' => 'Catalog subjects and teaching hours', 'table' => 'subjects', 'key' => 'id',
        'fields' => ['course_id' => ['Course', 'select', 'subjects'], 'year_level' => ['Year level', 'number', 'subjects'], 'code' => ['Subject code', 'text', 'subjects'], 'name' => ['Subject name', 'text', 'subjects'], 'description' => ['Description', 'text', 'subjects'], 'units' => ['Units', 'number', 'subjects'], 'lecture_hours' => ['Lecture hours', 'number', 'subjects'], 'laboratory_hours' => ['Laboratory hours', 'number', 'subjects']],
        'list' => 'SELECT s.id, c.code AS course, s.year_level, s.code, s.name, s.description, s.units, s.lecture_hours, s.laboratory_hours FROM subjects s JOIN courses c ON c.id = s.course_id ORDER BY s.code',
        'columns' => ['code' => 'Code', 'name' => 'Subject', 'description' => 'Description', 'course' => 'Course', 'year_level' => 'Year', 'units' => 'Units', 'lecture_hours' => 'Lecture h', 'laboratory_hours' => 'Lab h'],
    ],
    'classrooms' => [
        'title' => 'Classrooms', 'subtitle' => 'Rooms, laboratories, capacity, and availability', 'table' => 'classrooms', 'key' => 'id',
        'fields' => ['room_code' => ['Room code', 'text', 'classrooms'], 'building' => ['Building', 'text', 'classrooms'], 'capacity' => ['Capacity', 'number', 'classrooms'], 'room_type' => ['Room type', 'select', 'classrooms'], 'is_active' => ['Active', 'select', 'classrooms']],
        'list' => 'SELECT id, room_code, building, capacity, room_type, is_active FROM classrooms ORDER BY room_code',
        'columns' => ['room_code' => 'Room', 'building' => 'Building', 'capacity' => 'Capacity', 'room_type' => 'Type', 'is_active' => 'Status'],
    ],
];

$entity = (string) ($_GET['entity'] ?? 'faculty');
if (!isset($configs[$entity])) {
    http_response_code(404);
    exit('Unknown record type.');
}
$config = $configs[$entity];
$recordId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
$record = null;
$error = '';

function field_options(string $entity, string $field): array
{
    if ($field === 'course_id') {
        return db()->query("SELECT id, CONCAT(code, ' · ', name) AS label FROM courses ORDER BY code")->fetchAll();
    }
    if ($field === 'section_id') {
        return db()->query("SELECT s.id, CONCAT(c.code, ' · Year ', s.year_level, ' / ', s.name) AS label FROM sections s JOIN courses c ON c.id = s.course_id ORDER BY c.code, s.year_level, s.name")->fetchAll();
    }
    if ($field === 'room_type') {
        return array_map(static fn(string $value): array => ['id' => $value, 'label' => $value], ['Classroom', 'Laboratory', 'Lecture Hall', 'Other']);
    }
    if ($field === 'is_active') {
        return [['id' => 1, 'label' => 'Active'], ['id' => 0, 'label' => 'Inactive']];
    }
    return [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'save');
    try {
        if ($action === 'delete') {
            $delete = db()->prepare('DELETE FROM ' . $config['table'] . ' WHERE ' . $config['key'] . ' = ?');
            $delete->execute([(int) ($_POST['id'] ?? 0)]);
            log_activity('Deleted ' . rtrim($config['title'], 's'));
            flash('success', rtrim($config['title'], 's') . ' record deleted.');
            redirect('admin/manage.php?entity=' . urlencode($entity));
        }

        $id = (int) ($_POST['id'] ?? 0);
        $data = [];
        foreach ($config['fields'] as $name => [$label, $type, $table]) {
            if ($table === $config['table']) {
                $data[$name] = trim((string) ($_POST[$name] ?? ''));
            }
        }
        if (in_array($entity, ['faculty', 'students'], true)) {
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
            $password = (string) ($_POST['password'] ?? '');
            if ($name === '' || !$email || (!$id && strlen($password) < 10) || ($password !== '' && strlen($password) < 10)) {
                throw new RuntimeException('Enter a name, valid email, and a password of at least 10 characters for new accounts.');
            }
        }
        foreach ($config['fields'] as $field => [$label, $type]) {
            if ($field === 'password' && $id) continue;
            if ($type !== 'select' && trim((string) ($_POST[$field] ?? '')) === '') {
                throw new RuntimeException($label . ' is required.');
            }
        }

        $pdo = db();
        $pdo->beginTransaction();
        if (in_array($entity, ['faculty', 'students'], true)) {
            $profile = $entity;
            $profileData = array_filter($data, static fn($key): bool => !in_array($key, ['name', 'email', 'password'], true), ARRAY_FILTER_USE_KEY);
            if ($id) {
                $lookup = $pdo->prepare('SELECT user_id FROM ' . $profile . ' WHERE id = ?');
                $lookup->execute([$id]);
                $userId = (int) $lookup->fetchColumn();
                $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?')->execute([$name, $email, $userId]);
                if ($password !== '') $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                $assignments = array_map(static fn($field): string => $field . ' = ?', array_keys($profileData));
                $pdo->prepare('UPDATE ' . $profile . ' SET ' . implode(', ', $assignments) . ' WHERE id = ?')->execute([...array_values($profileData), $id]);
            } else {
                $userInsert = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?) RETURNING id');
                $userInsert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $entity === 'faculty' ? 'faculty' : 'student']);
                $userId = (int) $userInsert->fetchColumn();
                $fields = array_merge(['user_id' => $userId], $profileData);
                $pdo->prepare('INSERT INTO ' . $profile . ' (' . implode(', ', array_keys($fields)) . ') VALUES (' . implode(', ', array_fill(0, count($fields), '?')) . ')')->execute(array_values($fields));
            }
        } elseif ($id) {
            $assignments = array_map(static fn($field): string => $field . ' = ?', array_keys($data));
            $pdo->prepare('UPDATE ' . $config['table'] . ' SET ' . implode(', ', $assignments) . ' WHERE ' . $config['key'] . ' = ?')->execute([...array_values($data), $id]);
        } else {
            $pdo->prepare('INSERT INTO ' . $config['table'] . ' (' . implode(', ', array_keys($data)) . ') VALUES (' . implode(', ', array_fill(0, count($data), '?')) . ')')->execute(array_values($data));
        }
        $pdo->commit();
        log_activity(($id ? 'Updated ' : 'Added ') . rtrim($config['title'], 's'));
        flash('success', $config['title'] . ' record ' . ($id ? 'updated' : 'added') . ' successfully.');
        redirect('admin/manage.php?entity=' . urlencode($entity));
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        $error = $exception instanceof PDOException ? 'Could not save this record. Check for duplicate values or records that are still in use.' : $exception->getMessage();
    }
}

if ($recordId) {
    $statement = db()->prepare('SELECT * FROM ' . $config['table'] . ' WHERE ' . $config['key'] . ' = ?');
    $statement->execute([$recordId]);
    $record = $statement->fetch();
    if (!$record) {
        $recordId = 0;
    } elseif (in_array($entity, ['faculty', 'students'], true) && $record['user_id']) {
        $userQuery = db()->prepare('SELECT name, email FROM users WHERE id = ?');
        $userQuery->execute([$record['user_id']]);
        $record = array_merge($record, $userQuery->fetch() ?: []);
    }
}
$rows = db()->query($config['list'])->fetchAll();
$pageTitle = $config['title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Directory</div><h1><?= e($config['title']) ?></h1><p><?= e($config['subtitle']) ?></p></div></div>
<?php if ($error): ?><div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i><?= e($error) ?></div><?php endif; ?>
<div class="row g-4 align-items-start"><div class="col-xxl-4"><section class="panel form-panel"><div class="panel-heading"><div><h2><?= $recordId ? 'Edit record' : 'Add record' ?></h2><p><?= $recordId ? 'Update the selected entry.' : 'Fields marked by the form are required.' ?></p></div></div>
    <form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $recordId ?>">
    <?php foreach ($config['fields'] as $field => [$label, $type]): $value = $record[$field] ?? ''; if ($field === 'password' && $recordId) $label = 'New password (leave blank to keep current)'; ?>
        <div class="col-12"><label class="form-label" for="field-<?= e($field) ?>"><?= e($label) ?></label>
        <?php if ($type === 'select'): ?><select class="form-select" id="field-<?= e($field) ?>" name="<?= e($field) ?>" required><option value="">Choose...</option><?php foreach (field_options($entity, $field) as $option): ?><option value="<?= e($option['id']) ?>" <?= (string) $value === (string) $option['id'] ? 'selected' : '' ?>><?= e($option['label']) ?></option><?php endforeach; ?></select>
        <?php else: ?><input class="form-control" id="field-<?= e($field) ?>" name="<?= e($field) ?>" type="<?= e($type) ?>" value="<?= $type === 'password' ? '' : e($value) ?>" <?= $field === 'password' && $recordId ? '' : 'required' ?> <?= $type === 'number' ? 'step="0.5" min="0"' : '' ?>><?php endif; ?></div>
    <?php endforeach; ?>
    <div class="col-12 d-flex gap-2"><button class="btn btn-primary flex-grow-1"><i class="fa-solid fa-floppy-disk me-2"></i><?= $recordId ? 'Save changes' : 'Add ' . e(rtrim($config['title'], 's')) ?></button><?php if ($recordId): ?><a class="btn btn-light" href="<?= e(url('admin/manage.php?entity=' . $entity)) ?>">Cancel</a><?php endif; ?></div></form>
</section></div>
<div class="col-xxl-8"><section class="panel table-panel"><div class="panel-heading"><div><h2><?= e($config['title']) ?> list</h2><p><?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?></p></div><div class="table-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" class="form-control form-control-sm" placeholder="Filter records" data-table-filter="recordsTable"></div></div>
    <div class="table-responsive"><table class="table align-middle" id="recordsTable"><thead><tr><?php foreach ($config['columns'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th class="text-end">Actions</th></tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><?php foreach ($config['columns'] as $key => $label): ?><td><?php if ($key === 'is_active'): ?><span class="badge <?= $row[$key] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $row[$key] ? 'Active' : 'Inactive' ?></span><?php else: ?><?= e($row[$key] ?? '—') ?><?php endif; ?></td><?php endforeach; ?><td class="text-end text-nowrap"><a class="btn btn-sm btn-light" href="<?= e(url('admin/manage.php?entity=' . $entity . '&edit=' . $row['id'])) ?>" title="Edit"><i class="fa-solid fa-pen"></i></a> <form method="post" class="d-inline" data-confirm="Delete this record? Records in use by schedules cannot be deleted."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-light text-danger" title="Delete"><i class="fa-solid fa-trash"></i></button></form></td></tr><?php endforeach; ?>
    <?php if (!$rows): ?><tr><td class="empty-state" colspan="<?= count($config['columns']) + 1 ?>">No records yet. Add the first entry using the form.</td></tr><?php endif; ?></tbody></table></div>
</section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>