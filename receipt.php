<?php
require __DIR__ . '/includes/init.php';
require_login();

$p = row("SELECT p.*, s.admission_no, s.first_name, s.middle_name, s.last_name, s.father_name, s.mobile, s.roll_no, s.id sid,
    st.name std_name, st.section, u.name collected_by
    FROM payments p JOIN students s ON s.id=p.student_id LEFT JOIN standards st ON st.id=s.standard_id
    LEFT JOIN users u ON u.id=p.created_by WHERE p.id=?", [(int)get('id')]);
if (!$p) exit('Receipt not found.');
$items = rows("SELECT pi.amount, fh.name FROM payment_items pi JOIN fee_heads fh ON fh.id=pi.fee_head_id WHERE pi.payment_id=? ORDER BY fh.sort_order", [$p['id']]);
$bal = 0;
foreach (student_ledger((int)$p['sid']) as $l) $bal += $l['amount'] - $l['concession'] - $l['paid'];
$co = company();
$copies = get('copies') === '1' ? ['Student Copy'] : ['Student Copy', 'Office Copy'];
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<title>Receipt <?= e($p['receipt_no']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<style>body{padding:20px 0}.copy-tag{position:absolute;top:10mm;right:14mm;font-size:10px;letter-spacing:.15em;text-transform:uppercase;color:var(--muted)}
.rc{position:relative;padding-bottom:4px}@media print{body{padding:0}}</style>
</head><body>
<div class="print-bar">
  <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
  <a class="btn btn-light" href="?id=<?= $p['id'] ?>&copies=<?= count($copies) === 2 ? '1' : '2' ?>"><?= count($copies) === 2 ? 'Single copy' : 'Student + Office copy' ?></a>
  <a class="btn btn-light" href="fee_collect.php?student_id=<?= $p['sid'] ?>"><i class="bi bi-arrow-left"></i> Back</a>
</div>
<div class="paper">
<?php foreach ($copies as $ci => $copy): ?>
  <?php if ($ci): ?><div class="cut"></div><?php endif; ?>
  <div class="rc">
    <div style="text-align:right;font-size:10px;letter-spacing:.15em;text-transform:uppercase;color:var(--muted);margin-bottom:4px"><?= $copy ?></div>
    <?php require __DIR__ . '/includes/lh_head.php'; ?>
    <div class="rc-title"><span>FEE RECEIPT</span></div>
    <div class="rc-meta">
      <div>Receipt No: <b><?= e($p['receipt_no']) ?></b></div>
      <div style="text-align:right">Date: <b><?= fdate($p['payment_date']) ?></b></div>
      <div>Student: <b><?= e(student_name($p)) ?></b></div>
      <div style="text-align:right">Adm. No: <b><?= e($p['admission_no']) ?></b></div>
      <div>Father: <b><?= e($p['father_name'] ?: '-') ?></b></div>
      <div style="text-align:right">Standard: <b><?= e(std_label($p['std_name'], $p['section'])) ?></b><?= $p['roll_no'] ? ' · Roll: <b>' . e($p['roll_no']) . '</b>' : '' ?></div>
    </div>
    <table class="rc-table">
      <thead><tr><th style="width:50px">#</th><th>Particulars</th><th style="width:160px;text-align:right">Amount (₹)</th></tr></thead>
      <tbody>
      <?php foreach ($items as $i => $it): ?><tr><td><?= $i + 1 ?></td><td><?= e($it['name']) ?></td><td style="text-align:right"><?= number_format($it['amount'], 2) ?></td></tr><?php endforeach; ?>
      <tr><td colspan="2" style="text-align:right"><b>Total Paid</b></td><td style="text-align:right"><b><?= number_format($p['amount'], 2) ?></b></td></tr>
      </tbody>
    </table>
    <div class="rc-words"><b>In words:</b> <?= e(amount_words($p['amount'])) ?></div>
    <div class="rc-meta" style="margin-top:10px">
      <div>Payment Mode: <b><?= e($p['mode']) ?></b><?= $p['reference'] ? ' (' . e($p['reference']) . ')' : '' ?></div>
      <div style="text-align:right">Balance Due: <b><?= money($bal) ?></b></div>
      <?php if ($p['remarks']): ?><div class="span-all">Remarks: <?= e($p['remarks']) ?></div><?php endif; ?>
    </div>
    <div class="rc-sign" style="margin-top:<?= count($copies) === 2 ? '30px' : '60px' ?>">
      <div>Parent's Signature</div>
      <div>Received by: <?= e($p['collected_by'] ?: '') ?><br><small><?= e($co['principal_name'] ?: 'Authorised Signatory') ?></small></div>
    </div>
    <div class="lh-foot" style="margin-top:14px"><span><?= e($co['letterhead_footer']) ?></span><span>Computer generated receipt</span></div>
  </div>
<?php endforeach; ?>
</div>
</body></html>
