<?php
require __DIR__ . '/includes/init.php';
require_login();

$students = (int)val("SELECT COUNT(*) FROM students WHERE status=1");
$standardsCount = (int)val("SELECT COUNT(*) FROM standards WHERE status=1");
$receivable = (float)val("SELECT COALESCE(SUM(sf.amount - sf.concession),0) FROM student_fees sf JOIN students s ON s.id=sf.student_id WHERE s.status=1");
$collected = (float)val("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN students s ON s.id=p.student_id WHERE s.status=1");
$today = (float)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_date=CURDATE()");
$month = (float)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')");
$pending = max(0, $receivable - $collected);
$pct = $receivable > 0 ? round($collected / $receivable * 100) : 0;

$recent = rows("SELECT p.*, s.first_name, s.middle_name, s.last_name, st.name std_name, st.section
    FROM payments p JOIN students s ON s.id=p.student_id LEFT JOIN standards st ON st.id=s.standard_id ORDER BY p.id DESC LIMIT 7");
$stdSummary = rows("SELECT st.id, st.name, st.section,
    (SELECT COUNT(*) FROM students s WHERE s.standard_id=st.id AND s.status=1) cnt,
    (SELECT COALESCE(SUM(sf.amount-sf.concession),0) FROM student_fees sf JOIN students s ON s.id=sf.student_id WHERE s.standard_id=st.id AND s.status=1) net,
    (SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN students s ON s.id=p.student_id WHERE s.standard_id=st.id AND s.status=1) paid
    FROM standards st WHERE st.status=1 ORDER BY st.sort_order, st.name");
$last7 = rows("SELECT payment_date d, SUM(amount) t FROM payments WHERE payment_date >= CURDATE() - INTERVAL 6 DAY GROUP BY payment_date");
$map = array_column($last7, 't', 'd');
$days = [];
for ($i = 6; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[] = [date('D', strtotime($d)), (float)($map[$d] ?? 0)]; }
$maxDay = max(1, max(array_column($days, 1)));

$pageTitle = 'Dashboard';
$active = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="card corner background-linear-gradient120degfff-55pfff4e6">
  <div class="card-body row-flex jc-space-between p-22px-26px">
    <div>
      <div class="text-muted fs-12px ls-_12em tt-uppercase">Welcome back</div>
      <h2 class="m-2px-0-4px fs-22px"><?= e($_SESSION['uname']) ?> 👋</h2>
      <span class="text-muted"><?= date('l, d F Y') ?> · Here is today's snapshot of <?= e(company()['name']) ?>.</span>
    </div>
    <div class="row-flex">
      <a href="student_form.php" class="btn btn-light"><i class="bi bi-person-plus"></i> New Admission</a>
      <a href="fee_collect.php" class="btn btn-primary"><i class="bi bi-wallet2"></i> Collect Fees</a>
    </div>
  </div>
</div>

<div class="grid g-4 mb-20px">
  <div class="stat"><div class="ic ic-b"><i class="bi bi-people"></i></div><div><div class="lbl">Active Students</div><div class="num"><?= $students ?></div><small><?= $standardsCount ?> standards</small></div></div>
  <div class="stat"><div class="ic ic-o"><i class="bi bi-journal-text"></i></div><div><div class="lbl">Total Receivable</div><div class="num"><?= money($receivable) ?></div><small>Net of concession</small></div></div>
  <div class="stat"><div class="ic ic-g"><i class="bi bi-cash-coin"></i></div><div><div class="lbl">Collected</div><div class="num"><?= money($collected) ?></div><small><?= $pct ?>% of receivable</small></div></div>
  <div class="stat"><div class="ic ic-r"><i class="bi bi-hourglass-split"></i></div><div><div class="lbl">Pending</div><div class="num"><?= money($pending) ?></div><small><a href="dues.php">View dues →</a></small></div></div>
</div>

<div class="grid g-3">
  <div class="card span-2">
    <div class="card-head"><h3><i class="bi bi-bar-chart"></i> Last 7 Days Collection</h3>
      <span class="text-muted">Today: <b class="fw"><?= money($today) ?></b> · This month: <b class="fw"><?= money($month) ?></b></span></div>
    <div class="card-body">
      <div class="d-flex align-items-flex-end gap-14px h-190px pt-10px">
        <?php foreach ($days as [$lbl, $amt]): $h = $amt > 0 ? max(4, round($amt / $maxDay * 150)) : 4; ?>
          <div class="flex-1 ta-center">
            <div class="fs-11px c-muted mb-4px"><?= $amt > 0 ? '₹' . number_format($amt) : '' ?></div>
            <div title="<?= money($amt) ?>" class="bar <?= $amt > 0 ? 'bar-on' : '' ?>" data-h="<?= $h ?>"></div>
            <div class="fs-12px mt-6px c-text"><?= $lbl ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-head"><h3><i class="bi bi-pie-chart"></i> Collection Status</h3></div>
    <div class="card-body text-center">
      <div class="donut" data-pct="<?= $pct ?>">
        <div class="w-112px h-112px border-radius-50p background-fff d-grid place-items-center"><div><b class="fs-26px c-ink"><?= $pct ?>%</b><br><small>collected</small></div></div>
      </div>
      <div class="row-flex jc-center gap-18px">
        <span><span class="badge b-orange">●</span> Collected</span><span><span class="badge b-gray">●</span> Pending</span>
      </div>
    </div>
  </div>
</div>

<div class="grid g-2">
  <div class="card">
    <div class="card-head"><h3><i class="bi bi-receipt"></i> Recent Payments</h3><a href="payments.php" class="btn btn-light btn-sm">View all</a></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Receipt</th><th>Student</th><th>Mode</th><th class="text-right">Amount</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr><td><a href="receipt.php?id=<?= $r['id'] ?>" target="_blank" class="fw"><?= e($r['receipt_no']) ?></a><br><small><?= fdate($r['payment_date']) ?></small></td>
          <td><?= e(student_name($r)) ?><br><small><?= e(std_label($r['std_name'], $r['section'])) ?></small></td>
          <td><span class="badge b-blue"><?= e($r['mode']) ?></span></td><td class="text-right fw"><?= money($r['amount']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="4" class="empty"><i class="bi bi-receipt"></i>No payments yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
  <div class="card">
    <div class="card-head"><h3><i class="bi bi-diagram-3"></i> Standard-wise Summary</h3><a href="standards.php" class="btn btn-light btn-sm">Manage</a></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Standard</th><th>Students</th><th class="text-right">Collected</th><th class="text-right">Due</th></tr></thead>
      <tbody>
      <?php foreach ($stdSummary as $r): if (!$r['cnt']) continue; ?>
        <tr><td class="fw"><a href="students.php?standard_id=<?= $r['id'] ?>"><?= e(std_label($r['name'], $r['section'])) ?></a></td><td><?= (int)$r['cnt'] ?></td>
          <td class="text-right text-green"><?= money($r['paid']) ?></td><td class="text-right text-red"><?= money($r['net'] - $r['paid']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!array_filter(array_column($stdSummary, 'cnt'))): ?><tr><td colspan="4" class="empty"><i class="bi bi-people"></i>No students yet. <a href="student_form.php">Add first student</a></td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
