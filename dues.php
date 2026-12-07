<?php
require __DIR__ . '/includes/init.php';
require_login();

$std = (int)get('standard_id');
$where = 's.status=1' . ($std ? ' AND s.standard_id=?' : '');
$list = rows("SELECT * FROM (SELECT s.id, s.admission_no, s.first_name, s.middle_name, s.last_name, s.father_name, s.mobile, s.roll_no,
        st.name std_name, st.section, st.sort_order, " . STUDENT_TOTALS_SQL . "
    FROM students s LEFT JOIN standards st ON st.id=s.standard_id WHERE $where) x
    WHERE net_fee - paid > 0 ORDER BY sort_order, first_name", $std ? [$std] : []);
$totalDue = array_sum(array_map(fn($r) => $r['net_fee'] - $r['paid'], $list));
$standards = rows("SELECT * FROM standards WHERE status=1 ORDER BY sort_order, name");

$pageTitle = 'Pending Dues';
$active = 'dues';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-head">
    <h3><i class="bi bi-hourglass-split"></i> Students with Pending Fees <span class="badge b-red"><?= count($list) ?></span> &nbsp; <span class="text-red"><?= money($totalDue) ?></span></h3>
    <form class="row-flex no-print" method="get">
      <select class="input" name="standard_id" onchange="this.form.submit()" style="width:190px"><option value="">All Standards</option>
        <?php foreach ($standards as $s): ?><option value="<?= $s['id'] ?>" <?= $std == $s['id'] ? 'selected' : '' ?>><?= e(std_label($s['name'], $s['section'])) ?></option><?php endforeach; ?></select>
      <input class="input" placeholder="Search..." data-filter="#dueTable" style="width:180px">
      <button type="button" class="btn btn-light" onclick="window.print()"><i class="bi bi-printer"></i></button>
    </form>
  </div>
  <div class="table-wrap"><table class="table" id="dueTable">
    <thead><tr><th>#</th><th>Student</th><th>Standard</th><th>Father / Mobile</th><th class="text-right">Net Fee</th><th class="text-right">Paid</th><th>Progress</th><th class="text-right">Due</th><th class="no-print"></th></tr></thead>
    <tbody>
    <?php foreach ($list as $i => $r): $due = $r['net_fee'] - $r['paid']; $pct = $r['net_fee'] > 0 ? min(100, round($r['paid'] / $r['net_fee'] * 100)) : 0; ?>
      <tr><td><?= $i + 1 ?></td>
        <td><a href="student_view.php?id=<?= $r['id'] ?>" class="fw"><?= e(student_name($r)) ?></a><br><small><?= e($r['admission_no']) ?></small></td>
        <td><?= e(std_label($r['std_name'], $r['section'])) ?></td>
        <td><?= e($r['father_name'] ?: '-') ?><br><small><?= e($r['mobile'] ?: '') ?></small></td>
        <td class="text-right"><?= money($r['net_fee']) ?></td>
        <td class="text-right text-green"><?= money($r['paid']) ?></td>
        <td><div class="progress" title="<?= $pct ?>%"><span style="width:<?= $pct ?>%"></span></div><small><?= $pct ?>%</small></td>
        <td class="text-right text-red fw"><?= money($due) ?></td>
        <td class="no-print"><a class="btn btn-primary btn-xs" href="fee_collect.php?student_id=<?= $r['id'] ?>"><i class="bi bi-wallet2"></i> Collect</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="9" class="empty"><i class="bi bi-emoji-smile"></i>No pending dues. All clear!</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
