<?php
require __DIR__ . '/includes/init.php';
require_login();

$sid = (int)(get('student_id') ?: post('student_id'));
$modes = ['Cash', 'UPI', 'Cheque', 'Bank Transfer', 'Card'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sid) {
    $ledger = array_column(student_ledger($sid), null, 'fee_head_id');
    $items = []; $total = 0; $errors = [];
    foreach ($_POST['pay'] ?? [] as $hid => $amt) {
        $amt = round((float)$amt, 2);
        if ($amt <= 0) continue;
        $hid = (int)$hid;
        if (!isset($ledger[$hid])) continue;
        $due = $ledger[$hid]['amount'] - $ledger[$hid]['concession'] - $ledger[$hid]['paid'];
        if ($amt > round($due, 2)) $errors[] = $ledger[$hid]['name'] . ': amount is more than due (' . money($due) . ').';
        $items[$hid] = $amt; $total += $amt;
    }
    $mode = in_array(post('mode'), $modes, true) ? post('mode') : 'Cash';
    $date = post('payment_date') ?: date('Y-m-d');
    if ($total <= 0) $errors[] = 'Enter amount to collect.';
    if ($mode !== 'Cash' && post('reference') === '') $errors[] = 'Enter Transaction / Cheque reference for ' . $mode . ' payment.';

    if ($errors) {
        foreach ($errors as $er) flash('danger', $er);
        redirect("fee_collect.php?student_id=$sid");
    }
    db()->begin_transaction();
    $pid = run("INSERT INTO payments (student_id, payment_date, amount, mode, reference, remarks, created_by) VALUES (?,?,?,?,?,?,?)",
        [$sid, $date, $total, $mode, nul(post('reference')), nul(post('remarks')), $_SESSION['uid']]);
    $prefix = company()['receipt_prefix'] ?: 'OE';
    run("UPDATE payments SET receipt_no=? WHERE id=?", [$prefix . '/' . date('Y', strtotime($date)) . '/' . str_pad((string)$pid, 4, '0', STR_PAD_LEFT), $pid]);
    foreach ($items as $hid => $amt) run("INSERT INTO payment_items (payment_id, fee_head_id, amount) VALUES (?,?,?)", [$pid, $hid, $amt]);
    db()->commit();
    flash('success', 'Fees collected: ' . money($total));
    redirect("fee_collect.php?student_id=$sid&done=$pid");
}

$students = rows("SELECT s.id, s.admission_no, s.first_name, s.middle_name, s.last_name, s.mobile, st.name std_name, st.section
    FROM students s LEFT JOIN standards st ON st.id=s.standard_id WHERE s.status=1 ORDER BY s.first_name");
$s = $sid ? row("SELECT s.*, st.name std_name, st.section FROM students s LEFT JOIN standards st ON st.id=s.standard_id WHERE s.id=?", [$sid]) : null;
$ledger = $s ? student_ledger($sid) : [];
$recent = $s ? rows("SELECT * FROM payments WHERE student_id=? ORDER BY id DESC LIMIT 5", [$sid]) : [];
$done = (int)get('done');

$pageTitle = 'Collect Fees';
$active = 'fee_collect';
require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="card-body row-flex">
    <strong style="color:var(--ink)"><i class="bi bi-search" style="color:var(--primary)"></i> Find Student</strong>
    <form method="get" style="flex:1;min-width:260px" class="row-flex">
      <input class="input" list="stuList" id="stuSearch" placeholder="Type name, admission no. or mobile…" style="flex:1" autocomplete="off">
      <input type="hidden" name="student_id" id="stuId">
      <datalist id="stuList">
        <?php foreach ($students as $x): ?><option data-id="<?= $x['id'] ?>" value="<?= e(student_name($x) . ' | ' . $x['admission_no'] . ' | ' . std_label($x['std_name'], $x['section']) . ($x['mobile'] ? ' | ' . $x['mobile'] : '')) ?>"></option><?php endforeach; ?>
      </datalist>
      <button class="btn btn-primary"><i class="bi bi-arrow-right-circle"></i> Open</button>
    </form>
  </div>
</div>

<?php if ($done): ?>
  <div class="alert alert-info row-flex" style="justify-content:space-between">
    <span><i class="bi bi-check-circle"></i> Payment saved. Print the receipt for the parent.</span>
    <a class="btn btn-primary btn-sm" href="receipt.php?id=<?= $done ?>" target="_blank"><i class="bi bi-printer"></i> Print Receipt</a>
  </div>
<?php endif; ?>

<?php if (!$s): ?>
  <div class="card"><div class="empty"><i class="bi bi-person-check"></i>Search and select a student above to collect fees.<br><small><?= count($students) ?> active students</small></div></div>
<?php else:
  $tot = ['amount' => 0, 'concession' => 0, 'paid' => 0];
  foreach ($ledger as $l) { $tot['amount'] += $l['amount']; $tot['concession'] += $l['concession']; $tot['paid'] += $l['paid']; }
  $due = $tot['amount'] - $tot['concession'] - $tot['paid'];
?>
<div class="grid g-3">
  <div class="card corner">
    <div class="card-body">
      <div class="who" style="margin-bottom:14px">
        <?php if ($s['photo']): ?><img class="thumb" style="width:56px;height:56px" src="<?= e($s['photo']) ?>"><?php else: ?><span class="thumb" style="width:56px;height:56px;font-size:20px"><?= e(strtoupper(substr($s['first_name'], 0, 1))) ?></span><?php endif; ?>
        <div><strong style="font-size:16px"><?= e(student_name($s)) ?></strong><small><?= e($s['admission_no']) ?> · <?= e(std_label($s['std_name'], $s['section'])) ?></small></div>
      </div>
      <dl class="kv">
        <dt>Father</dt><dd><?= e($s['father_name'] ?: '-') ?></dd>
        <dt>Mobile</dt><dd><?= e($s['mobile'] ?: '-') ?></dd>
        <dt>Roll No.</dt><dd><?= e($s['roll_no'] ?: '-') ?></dd>
      </dl>
      <div class="summary-box" style="margin-top:16px">
        <div><span>Net Fee</span><b><?= money($tot['amount'] - $tot['concession']) ?></b></div>
        <div><span>Paid</span><b class="text-green"><?= money($tot['paid']) ?></b></div>
        <div style="flex-basis:100%"><span>Balance Due</span><b class="<?= $due > 0 ? 'text-red' : 'text-green' ?>" style="font-size:22px"><?= money($due) ?></b></div>
      </div>
      <a href="student_view.php?id=<?= $sid ?>" class="btn btn-light btn-block btn-sm" style="margin-top:14px"><i class="bi bi-person"></i> View Profile / Concession</a>
      <?php if ($recent): ?>
        <div class="section-title" style="margin-top:18px">Recent Receipts</div>
        <?php foreach ($recent as $r): ?>
          <div class="row-flex" style="justify-content:space-between;padding:7px 0;border-bottom:1px dashed var(--line)">
            <span><a href="receipt.php?id=<?= $r['id'] ?>" target="_blank" class="fw"><?= e($r['receipt_no']) ?></a><br><small><?= fdate($r['payment_date']) ?> · <?= e($r['mode']) ?></small></span>
            <b><?= money($r['amount']) ?></b>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="card span-2">
    <div class="card-head"><h3><i class="bi bi-wallet2"></i> Fee Collection</h3>
      <div class="row-flex">
        <input class="input" type="number" step="0.01" min="0" id="quickAmt" placeholder="Enter total amount" style="width:180px">
        <button type="button" class="btn btn-light btn-sm" onclick="allocate()">Auto Allocate</button>
        <button type="button" class="btn btn-light btn-sm" onclick="payAll()">Full Due</button>
      </div>
    </div>
    <?php if (!$ledger): ?>
      <div class="empty"><i class="bi bi-exclamation-circle"></i>No fees assigned to this student. Set the <a href="fee_structure.php?standard_id=<?= (int)$s['standard_id'] ?>">standard fees</a> first.</div>
    <?php else: ?>
    <form method="post">
      <?= csrf() ?><input type="hidden" name="student_id" value="<?= $sid ?>">
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Fee Head</th><th class="text-right">Fee</th><th class="text-right">Concession</th><th class="text-right">Paid</th><th class="text-right">Due</th><th style="width:150px">Pay Now</th></tr></thead>
        <tbody>
        <?php foreach ($ledger as $l): $d = round($l['amount'] - $l['concession'] - $l['paid'], 2); ?>
          <tr><td class="fw"><?= e($l['name']) ?></td>
            <td class="text-right"><?= money($l['amount']) ?></td>
            <td class="text-right"><?= money($l['concession']) ?></td>
            <td class="text-right text-green"><?= money($l['paid']) ?></td>
            <td class="text-right <?= $d > 0 ? 'text-red fw' : '' ?>"><?= money($d) ?></td>
            <td><input class="input text-right pay" type="number" step="0.01" min="0" max="<?= $d ?>" data-due="<?= $d ?>" name="pay[<?= $l['fee_head_id'] ?>]" placeholder="0.00" <?= $d <= 0 ? 'disabled' : '' ?>></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="5" class="text-right">Amount to Collect</td><td class="text-right" id="payTotal" style="font-size:16px;color:var(--primary-dark)">₹ 0.00</td></tr></tfoot>
      </table></div>
      <div class="card-body grid g-4">
        <div><label>Payment Date</label><input class="input" type="date" name="payment_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
        <div><label>Payment Mode</label><select class="input" name="mode"><?php foreach ($modes as $m): ?><option><?= $m ?></option><?php endforeach; ?></select></div>
        <div><label>Txn / Cheque Ref.</label><input class="input" name="reference" placeholder="UPI ID / Cheque No."></div>
        <div><label>Remarks</label><input class="input" name="remarks" placeholder="Optional"></div>
      </div>
      <div class="card-body text-right" style="padding-top:0">
        <button class="btn btn-primary btn-lg" <?= $due <= 0 ? 'disabled' : '' ?>><i class="bi bi-check2-circle"></i> Collect &amp; Generate Receipt</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<script>
(function(){
  var inp=document.getElementById('stuSearch'),hid=document.getElementById('stuId'),list=document.getElementById('stuList');
  if(inp){inp.addEventListener('input',function(){hid.value='';for(var o of list.options){if(o.value===inp.value){hid.value=o.dataset.id;inp.form.submit();break;}}});
    inp.form.addEventListener('submit',function(e){if(!hid.value){e.preventDefault();inp.focus();}});}
})();
function fmt(n){return '₹ '+n.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
function total(){var t=0;document.querySelectorAll('.pay').forEach(function(i){t+=parseFloat(i.value)||0});var el=document.getElementById('payTotal');if(el)el.textContent=fmt(t);}
function payAll(){document.querySelectorAll('.pay:not([disabled])').forEach(function(i){i.value=i.dataset.due});total();}
function allocate(){var left=parseFloat(document.getElementById('quickAmt').value)||0;
  document.querySelectorAll('.pay:not([disabled])').forEach(function(i){var d=parseFloat(i.dataset.due),a=Math.min(d,left);i.value=a>0?a.toFixed(2):'';left=Math.round((left-a)*100)/100;});
  total(); if(left>0) alert('Amount is more than total due. Extra: '+fmt(left));}
document.querySelectorAll('.pay').forEach(function(i){i.addEventListener('input',total)});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
