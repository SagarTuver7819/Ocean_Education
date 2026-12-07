<?php
require __DIR__ . '/includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    $id = (int)post('id');
    if (val("SELECT COUNT(*) FROM payments WHERE student_id=?", [$id])) flash('danger', 'Cannot delete: fee payments exist for this student. Mark as Inactive instead.');
    else { run("DELETE FROM students WHERE id=?", [$id]); flash('success', 'Student deleted.'); }
    redirect('students.php');
}

$std = (int)get('standard_id');
$status = get('status', '1');
$search = get('q');
$where = ['1=1']; $p = [];
if ($std) { $where[] = 's.standard_id=?'; $p[] = $std; }
if ($status !== '') { $where[] = 's.status=?'; $p[] = (int)$status; }
if ($search !== '') {
    $where[] = "(CONCAT_WS(' ', s.first_name, s.middle_name, s.last_name) LIKE ? OR s.admission_no LIKE ? OR s.mobile LIKE ? OR s.father_name LIKE ?)";
    array_push($p, "%$search%", "%$search%", "%$search%", "%$search%");
}
$list = rows("SELECT s.*, st.name std_name, st.section, " . STUDENT_TOTALS_SQL . "
    FROM students s LEFT JOIN standards st ON st.id=s.standard_id
    WHERE " . implode(' AND ', $where) . " ORDER BY st.sort_order, s.first_name LIMIT 500", $p);
$standards = rows("SELECT * FROM standards ORDER BY sort_order, name, section");

$pageTitle = 'Students';
$active = 'students';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-head">
    <h3><i class="bi bi-people"></i> Student List <span class="badge b-orange"><?= count($list) ?></span></h3>
    <form class="row-flex" method="get">
      <input class="input" name="q" value="<?= e($search) ?>" placeholder="Name / Adm No / Mobile" style="width:220px">
      <select class="input" name="standard_id" style="width:170px"><option value="">All Standards</option>
        <?php foreach ($standards as $s): ?><option value="<?= $s['id'] ?>" <?= $std == $s['id'] ? 'selected' : '' ?>><?= e(std_label($s['name'], $s['section'])) ?></option><?php endforeach; ?></select>
      <select class="input" name="status" style="width:130px">
        <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Active</option><option value="0" <?= $status === '0' ? 'selected' : '' ?>>Inactive</option><option value="" <?= $status === '' ? 'selected' : '' ?>>All</option></select>
      <button class="btn btn-light"><i class="bi bi-funnel"></i> Filter</button>
      <a href="student_form.php" class="btn btn-primary"><i class="bi bi-person-plus"></i> Add Student</a>
    </form>
  </div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Student</th><th>Standard</th><th>Father / Mobile</th><th class="text-right">Total Fee</th><th class="text-right">Paid</th><th class="text-right">Due</th><th>Status</th><th class="text-right">Action</th></tr></thead>
      <tbody>
      <?php foreach ($list as $s): $due = $s['net_fee'] - $s['paid']; ?>
        <tr>
          <td><div class="who">
            <?php if ($s['photo']): ?><img class="thumb" src="<?= e($s['photo']) ?>"><?php else: ?><span class="thumb"><?= e(strtoupper(substr($s['first_name'], 0, 1))) ?></span><?php endif; ?>
            <div><a href="student_view.php?id=<?= $s['id'] ?>"><strong><?= e(student_name($s)) ?></strong></a><small><?= e($s['admission_no']) ?><?= $s['roll_no'] ? ' · Roll ' . e($s['roll_no']) : '' ?></small></div>
          </div></td>
          <td><?= e(std_label($s['std_name'], $s['section'])) ?></td>
          <td><?= e($s['father_name'] ?: '-') ?><br><small><?= e($s['mobile'] ?: '') ?></small></td>
          <td class="text-right"><?= money($s['net_fee']) ?></td>
          <td class="text-right text-green"><?= money($s['paid']) ?></td>
          <td class="text-right"><?= $due > 0 ? '<span class="text-red fw">' . money($due) . '</span>' : '<span class="badge b-green">Paid</span>' ?></td>
          <td><?= $s['status'] ? '<span class="badge b-green">Active</span>' : '<span class="badge b-gray">Inactive</span>' ?></td>
          <td><div class="actions">
            <a class="btn btn-primary btn-xs" href="fee_collect.php?student_id=<?= $s['id'] ?>" title="Collect Fees"><i class="bi bi-wallet2"></i></a>
            <a class="btn btn-light btn-xs" href="student_view.php?id=<?= $s['id'] ?>" title="View"><i class="bi bi-eye"></i></a>
            <a class="btn btn-light btn-xs" href="student_form.php?id=<?= $s['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></a>
            <form method="post" data-confirm="Delete this student?"><?= csrf() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-danger btn-xs"><i class="bi bi-trash"></i></button></form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="8" class="empty"><i class="bi bi-person-x"></i>No students found. <a href="student_form.php">Add a student</a></td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
