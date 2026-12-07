<?php
require __DIR__ . '/includes/init.php';
require_login();

$id = (int)get('id');
$s = row("SELECT s.*, st.name std_name, st.section FROM students s LEFT JOIN standards st ON st.id=s.standard_id WHERE s.id=?", [$id]);
if (!$s) { flash('danger', 'Student not found.'); redirect('students.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action');
    if ($act === 'fees') {
        $ledger = array_column(student_ledger($id), null, 'fee_head_id');
        $bad = false;
        foreach ($_POST['amount'] ?? [] as $hid => $amt) {
            $hid = (int)$hid; $amt = max(0, (float)$amt); $con = max(0, (float)($_POST['concession'][$hid] ?? 0));
            if ($con > $amt) $con = $amt;
            if (isset($ledger[$hid]) && $amt - $con < $ledger[$hid]['paid']) { $bad = true; continue; }
            run("UPDATE student_fees SET amount=?, concession=? WHERE student_id=? AND fee_head_id=?", [$amt, $con, $id, $hid]);
        }
        flash($bad ? 'danger' : 'success', $bad ? 'Some rows were skipped: net fee cannot be less than amount already paid.' : 'Student fees updated.');
    } elseif ($act === 'add_head') {
        $hid = (int)post('fee_head_id');
        if ($hid) { run("INSERT IGNORE INTO student_fees (student_id, fee_head_id, amount) VALUES (?,?,?)", [$id, $hid, (float)post('head_amount')]); flash('success', 'Fee head added to student.'); }
    } elseif ($act === 'reset') {
        assign_standard_fees($id, (int)$s['standard_id'], true);
        flash('success', 'Fees reset from standard fee structure.');
    }
    redirect("student_view.php?id=$id");
}

$ledger = student_ledger($id);
$tot = ['amount' => 0, 'concession' => 0, 'paid' => 0];
foreach ($ledger as $l) { $tot['amount'] += $l['amount']; $tot['concession'] += $l['concession']; $tot['paid'] += $l['paid']; }
$net = $tot['amount'] - $tot['concession'];
$due = $net - $tot['paid'];
$payments = rows("SELECT * FROM payments WHERE student_id=? ORDER BY payment_date DESC, id DESC", [$id]);
$otherHeads = rows("SELECT * FROM fee_heads WHERE status=1 AND id NOT IN (SELECT fee_head_id FROM student_fees WHERE student_id=?) ORDER BY sort_order", [$id]);

$pageTitle = 'Student Profile';
$active = 'students';
require __DIR__ . '/includes/header.php';
?>
<div class="grid g-3">
  <div class="card corner">
    <div class="card-body text-center">
      <img class="profile-photo" src="<?= $s['photo'] ? e($s['photo']) : 'assets/img/logo.svg' ?>">
      <h3 style="margin:10px 0 2px"><?= e(student_name($s)) ?></h3>
      <span class="badge b-orange"><?= e($s['admission_no']) ?></span>
      <span class="badge b-blue"><?= e(std_label($s['std_name'], $s['section'])) ?></span>
      <?= $s['status'] ? '<span class="badge b-green">Active</span>' : '<span class="badge b-gray">Inactive</span>' ?>
      <dl class="kv" style="text-align:left;margin-top:18px">
        <dt>Roll No.</dt><dd><?= e($s['roll_no'] ?: '-') ?></dd>
        <dt>Gender</dt><dd><?= e($s['gender'] ?: '-') ?></dd>
        <dt>Date of Birth</dt><dd><?= fdate($s['dob']) ?></dd>
        <dt>Admission Date</dt><dd><?= fdate($s['admission_date']) ?></dd>
        <dt>Father</dt><dd><?= e($s['father_name'] ?: '-') ?></dd>
        <dt>Mother</dt><dd><?= e($s['mother_name'] ?: '-') ?></dd>
        <dt>Mobile</dt><dd><?= e($s['mobile'] ?: '-') ?><?= $s['alt_mobile'] ? ' / ' . e($s['alt_mobile']) : '' ?></dd>
        <dt>Email</dt><dd><?= e($s['email'] ?: '-') ?></dd>
        <dt>Blood Group</dt><dd><?= e($s['blood_group'] ?: '-') ?></dd>
        <dt>Aadhar</dt><dd><?= e($s['aadhar_no'] ?: '-') ?></dd>
        <dt>Address</dt><dd><?= e(trim(($s['address'] ?? '') . ' ' . ($s['city'] ?? '')) ?: '-') ?></dd>
      </dl>
      <div class="row-flex" style="justify-content:center;margin-top:16px">
        <a href="student_form.php?id=<?= $id ?>" class="btn btn-light btn-sm"><i class="bi bi-pencil"></i> Edit</a>
        <a href="fee_collect.php?student_id=<?= $id ?>" class="btn btn-primary btn-sm"><i class="bi bi-wallet2"></i> Collect Fees</a>
      </div>
    </div>
  </div>

  <div class="span-2">
    <div class="summary-box" style="margin-bottom:18px">
      <div><span>Total Fee</span><b><?= money($tot['amount']) ?></b></div>
      <div><span>Concession</span><b><?= money($tot['concession']) ?></b></div>
      <div><span>Paid</span><b class="text-green"><?= money($tot['paid']) ?></b></div>
      <div><span>Balance Due</span><b class="<?= $due > 0 ? 'text-red' : 'text-green' ?>"><?= money($due) ?></b></div>
    </div>

    <div class="card">
      <div class="card-head"><h3><i class="bi bi-cash-coin"></i> Student Fee Set</h3>
        <form method="post" data-confirm="Reset fees from the standard fee structure? Concessions will stay."><?= csrf() ?><input type="hidden" name="action" value="reset"><button class="btn btn-light btn-sm"><i class="bi bi-arrow-repeat"></i> Reset from Standard</button></form>
      </div>
      <form method="post">
        <?= csrf() ?><input type="hidden" name="action" value="fees">
        <div class="table-wrap"><table class="table">
          <thead><tr><th>Fee Head</th><th style="width:150px">Amount</th><th style="width:150px">Concession</th><th class="text-right">Paid</th><th class="text-right">Due</th></tr></thead>
          <tbody>
          <?php foreach ($ledger as $l): $d = $l['amount'] - $l['concession'] - $l['paid']; ?>
            <tr><td class="fw"><?= e($l['name']) ?></td>
              <td><input class="input text-right" type="number" step="0.01" min="0" name="amount[<?= $l['fee_head_id'] ?>]" value="<?= (float)$l['amount'] ?>"></td>
              <td><input class="input text-right" type="number" step="0.01" min="0" name="concession[<?= $l['fee_head_id'] ?>]" value="<?= (float)$l['concession'] ?>"></td>
              <td class="text-right text-green"><?= money($l['paid']) ?></td>
              <td class="text-right <?= $d > 0 ? 'text-red fw' : '' ?>"><?= money($d) ?></td></tr>
          <?php endforeach; ?>
          <?php if (!$ledger): ?><tr><td colspan="5" class="empty"><i class="bi bi-exclamation-circle"></i>No fees assigned. Set fees for the standard in <a href="fee_structure.php?standard_id=<?= (int)$s['standard_id'] ?>">Standard Fees</a>, then click "Reset from Standard".</td></tr><?php endif; ?>
          </tbody>
          <?php if ($ledger): ?><tfoot><tr><td>Total</td><td class="text-right"><?= money($tot['amount']) ?></td><td class="text-right"><?= money($tot['concession']) ?></td><td class="text-right"><?= money($tot['paid']) ?></td><td class="text-right"><?= money($due) ?></td></tr></tfoot><?php endif; ?>
        </table></div>
        <?php if ($ledger): ?><div class="card-body text-right" style="padding-top:12px"><button class="btn btn-primary btn-sm"><i class="bi bi-check2"></i> Save Fee Changes</button></div><?php endif; ?>
      </form>
      <?php if ($otherHeads): ?>
      <form method="post" class="card-body row-flex" style="border-top:1px dashed var(--line)">
        <?= csrf() ?><input type="hidden" name="action" value="add_head">
        <strong style="color:var(--ink)">Add extra fee:</strong>
        <select class="input" name="fee_head_id" style="width:200px"><?php foreach ($otherHeads as $h): ?><option value="<?= $h['id'] ?>"><?= e($h['name']) ?></option><?php endforeach; ?></select>
        <input class="input" type="number" step="0.01" min="0" name="head_amount" placeholder="Amount" style="width:140px" required>
        <button class="btn btn-light btn-sm"><i class="bi bi-plus"></i> Add</button>
      </form>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-head"><h3><i class="bi bi-clock-history"></i> Payment History</h3></div>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Receipt No.</th><th>Date</th><th>Mode</th><th class="text-right">Amount</th><th class="text-right">Action</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
          <tr><td class="fw"><?= e($p['receipt_no']) ?></td><td><?= fdate($p['payment_date']) ?></td><td><span class="badge b-blue"><?= e($p['mode']) ?></span></td>
            <td class="text-right"><?= money($p['amount']) ?></td>
            <td class="text-right"><a class="btn btn-light btn-xs" href="receipt.php?id=<?= $p['id'] ?>" target="_blank"><i class="bi bi-printer"></i> Receipt</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$payments): ?><tr><td colspan="5" class="empty"><i class="bi bi-receipt"></i>No payments yet.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
