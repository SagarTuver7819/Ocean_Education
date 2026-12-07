<?php
require __DIR__ . '/includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'cancel') {
    run("DELETE FROM payments WHERE id=?", [(int)post('id')]);
    flash('success', 'Receipt cancelled and payment removed.');
    redirect('payments.php?' . http_build_query($_GET));
}

$from = get('from', date('Y-m-01'));
$to = get('to', date('Y-m-d'));
$mode = get('mode');
$std = (int)get('standard_id');
$where = ['p.payment_date BETWEEN ? AND ?']; $par = [$from, $to];
if ($mode) { $where[] = 'p.mode=?'; $par[] = $mode; }
if ($std) { $where[] = 's.standard_id=?'; $par[] = $std; }
$list = rows("SELECT p.*, s.first_name, s.middle_name, s.last_name, s.admission_no, st.name std_name, st.section
    FROM payments p JOIN students s ON s.id=p.student_id LEFT JOIN standards st ON st.id=s.standard_id
    WHERE " . implode(' AND ', $where) . " ORDER BY p.payment_date DESC, p.id DESC", $par);
$byMode = [];
$total = 0;
foreach ($list as $r) { $byMode[$r['mode']] = ($byMode[$r['mode']] ?? 0) + $r['amount']; $total += $r['amount']; }
$standards = rows("SELECT * FROM standards ORDER BY sort_order, name");

$pageTitle = 'Fee Collection Report';
$active = 'payments';
require __DIR__ . '/includes/header.php';
?>
<div class="card no-print">
  <form class="card-body row-flex" method="get">
    <div><label>From</label><input class="input" type="date" name="from" value="<?= e($from) ?>"></div>
    <div><label>To</label><input class="input" type="date" name="to" value="<?= e($to) ?>"></div>
    <div><label>Mode</label><select class="input" name="mode"><option value="">All</option>
      <?php foreach (['Cash', 'UPI', 'Cheque', 'Bank Transfer', 'Card'] as $m): ?><option <?= $mode === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?></select></div>
    <div><label>Standard</label><select class="input" name="standard_id"><option value="">All</option>
      <?php foreach ($standards as $s): ?><option value="<?= $s['id'] ?>" <?= $std == $s['id'] ? 'selected' : '' ?>><?= e(std_label($s['name'], $s['section'])) ?></option><?php endforeach; ?></select></div>
    <div style="align-self:flex-end" class="row-flex">
      <button class="btn btn-primary"><i class="bi bi-funnel"></i> Show</button>
      <button type="button" class="btn btn-light" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
    </div>
  </form>
</div>

<div class="grid g-4" style="margin-bottom:20px">
  <div class="stat"><div class="ic ic-o"><i class="bi bi-currency-rupee"></i></div><div><div class="lbl">Total Collected</div><div class="num"><?= money($total) ?></div></div></div>
  <div class="stat"><div class="ic ic-b"><i class="bi bi-receipt"></i></div><div><div class="lbl">Receipts</div><div class="num"><?= count($list) ?></div></div></div>
  <?php foreach (array_slice($byMode, 0, 2, true) as $m => $amt): ?>
    <div class="stat"><div class="ic ic-g"><i class="bi bi-<?= $m === 'Cash' ? 'cash' : 'phone' ?>"></i></div><div><div class="lbl"><?= e($m) ?></div><div class="num"><?= money($amt) ?></div></div></div>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-head"><h3><i class="bi bi-receipt"></i> Receipts from <?= fdate($from) ?> to <?= fdate($to) ?></h3>
    <span class="text-muted"><?php foreach ($byMode as $m => $a) echo e($m) . ': <b>' . money($a) . '</b> &nbsp; '; ?></span></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Receipt No.</th><th>Date</th><th>Student</th><th>Standard</th><th>Mode</th><th class="text-right">Amount</th><th class="text-right no-print">Action</th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <tr><td class="fw"><?= e($r['receipt_no']) ?></td><td><?= fdate($r['payment_date']) ?></td>
        <td><a href="student_view.php?id=<?= $r['student_id'] ?>"><?= e(student_name($r)) ?></a><br><small><?= e($r['admission_no']) ?></small></td>
        <td><?= e(std_label($r['std_name'], $r['section'])) ?></td>
        <td><span class="badge b-blue"><?= e($r['mode']) ?></span><?= $r['reference'] ? '<br><small>' . e($r['reference']) . '</small>' : '' ?></td>
        <td class="text-right fw"><?= money($r['amount']) ?></td>
        <td class="no-print"><div class="actions">
          <a class="btn btn-light btn-xs" href="receipt.php?id=<?= $r['id'] ?>" target="_blank"><i class="bi bi-printer"></i></a>
          <form method="post" data-confirm="Cancel receipt <?= e($r['receipt_no']) ?>? The payment will be removed."><?= csrf() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-danger btn-xs" title="Cancel receipt"><i class="bi bi-x-circle"></i></button></form>
        </div></td></tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="7" class="empty"><i class="bi bi-inbox"></i>No collections in this period.</td></tr><?php endif; ?>
    </tbody>
    <?php if ($list): ?><tfoot><tr><td colspan="5" class="text-right">Total</td><td class="text-right"><?= money($total) ?></td><td class="no-print"></td></tr></tfoot><?php endif; ?>
  </table></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
