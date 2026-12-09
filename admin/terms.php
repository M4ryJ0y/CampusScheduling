<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'add_year') {
            $label = trim((string) ($_POST['label'] ?? ''));
            if (!preg_match('/^\d{4}-\d{4}$/', $label)) throw new RuntimeException('Academic year must use the format 2026-2027.');
            db()->prepare('INSERT INTO academic_years (label) VALUES (?)')->execute([$label]);
            log_activity('Added academic year', $label);
            flash('success', 'Academic year added.');
        } elseif ($action === 'add_semester') {
            $name = trim((string) ($_POST['name'] ?? ''));
            if ($name === '' || strlen($name) > 30) throw new RuntimeException('Enter a semester name up to 30 characters.');
            db()->prepare('INSERT INTO semesters (name) VALUES (?)')->execute([$name]);
            log_activity('Added semester', $name);
            flash('success', 'Semester added.');
        } elseif (in_array($action, ['set_year', 'set_semester'], true)) {
            $table = $action === 'set_year' ? 'academic_years' : 'semesters';
            $id = (int) ($_POST['id'] ?? 0);
            db()->beginTransaction();
            $exists = db()->prepare('SELECT id FROM ' . $table . ' WHERE id = ?');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) throw new RuntimeException('That academic term no longer exists.');
            db()->exec('UPDATE ' . $table . ' SET is_current = 0');
            db()->prepare('UPDATE ' . $table . ' SET is_current = 1 WHERE id = ?')->execute([$id]);
            db()->commit();
            log_activity('Changed current academic term');
            flash('success', 'Current term updated.');
        }
        redirect('admin/terms.php');
    } catch (Throwable $exception) {
        if (db()->inTransaction()) db()->rollBack();
        $error = $exception instanceof PDOException ? 'That term already exists or could not be saved.' : $exception->getMessage();
    }
}
$years = db()->query('SELECT id, label, is_current FROM academic_years ORDER BY label DESC')->fetchAll();
$semesters = db()->query('SELECT id, name, is_current FROM semesters ORDER BY id')->fetchAll();
$pageTitle = 'Academic terms';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-heading"><div><div class="eyebrow">Configuration</div><h1>Academic terms</h1><p>Set the active academic year and semester used by schedule views.</p></div></div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<div class="row g-4"><div class="col-lg-6"><section class="panel"><div class="panel-heading"><div><h2>Academic years</h2><p>One year is marked current.</p></div></div><form method="post" class="d-flex gap-2 mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="add_year"><input class="form-control" name="label" placeholder="2027-2028" pattern="\d{4}-\d{4}" required><button class="btn btn-primary text-nowrap"><i class="fa-solid fa-plus me-1"></i>Add year</button></form><div class="table-responsive"><table class="table"><thead><tr><th>Academic year</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($years as $year): ?><tr><td><?= e($year['label']) ?></td><td><?= $year['is_current'] ? '<span class="badge text-bg-success">Current</span>' : '<span class="badge text-bg-light">Inactive</span>' ?></td><td class="text-end"><?php if (!$year['is_current']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="set_year"><input type="hidden" name="id" value="<?= (int) $year['id'] ?>"><button class="btn btn-sm btn-outline-primary">Set current</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section></div>
<div class="col-lg-6"><section class="panel"><div class="panel-heading"><div><h2>Semesters</h2><p>One semester is marked current.</p></div></div><form method="post" class="d-flex gap-2 mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="add_semester"><input class="form-control" name="name" placeholder="First Semester" maxlength="30" required><button class="btn btn-primary text-nowrap"><i class="fa-solid fa-plus me-1"></i>Add semester</button></form><div class="table-responsive"><table class="table"><thead><tr><th>Semester</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($semesters as $semester): ?><tr><td><?= e($semester['name']) ?></td><td><?= $semester['is_current'] ? '<span class="badge text-bg-success">Current</span>' : '<span class="badge text-bg-light">Inactive</span>' ?></td><td class="text-end"><?php if (!$semester['is_current']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="set_semester"><input type="hidden" name="id" value="<?= (int) $semester['id'] ?>"><button class="btn btn-sm btn-outline-primary">Set current</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>