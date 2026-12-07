<?php
require __DIR__ . '/includes/init.php';
require_login();

$standards = rows("SELECT * FROM standards WHERE status=1 ORDER BY sort_order, name, section");
$sid = (int)(get('standard_id') ?: post('standard_id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sid) {
    db()->begin_transaction();
    foreach ($_POST['amount'] ?? [] as $headId => $amt) {
        $amt = (float)$amt;
        if ($amt > 0) run("INSERT INTO standard_fees (standard_id, fee_head_id, amount) VALUES (?,?,?) ON DUPLICATE KEY UPDATE amount=VALUES(amount)", [$sid, (int)$headId, $amt]);
        else run("DELETE FROM standard_fees WHERE standard_id=? AND fee_head_id=?", [$sid, (int)$headId]);
    }
    $applied = 0;
    if (isset($_POST['apply_existing'])) {
        foreach (rows("SELECT id FROM students WHERE standard_id=? AND status=1", [$sid]) as $s) { assign_standard_fees((int)$s['id'], $sid, true); $applied++; }
    }
    db()->commit();
    flash('success', 'Fee structure saved.' . ($applied ? " Applied to $applied existing student(s)." : ''));
    redirect('fee_structure.php?standard_id=' . $sid);
}

$heads = rows("SELECT fh.*, sf.amount FROM fee_heads fh LEFT JOIN standard_fees sf ON sf.fee_head_id=fh.id AND sf.standard_id=?
    WHERE fh.status=1 ORDER BY fh.sort_order, fh.name", [$sid]);
$overview = rows("SELECT st.id, st.name, st.section, COALESCE(SUM(sf.amount),0) total, COUNT(sf.id) heads
    FROM standards st LEFT JOIN standard_fees sf ON sf.standard_id=st.id WHERE st.status=1
    GROUP BY st.id ORDER BY st.sort_order, st.name, st.section");

$pageTitle = 'Standard Fee Setup';
$active = 'fee_structure';
require __DIR__ . '/includes/header.php';
?>
<div class="grid g-3">
  <div class="card span-2">
    <div class="card-head">
      <h3><i class="bi bi-cash-stack"></i> Set Fees for Standard</h3>
      <form method="get"><select class="input" name="standard_id" onchange="this.form.submit()" style="min-width:220px">
        <option value="">— Select Standard —</option>
        <?php foreach ($standards as $s): ?><option value="<?= $s['id'] ?>" <?= $sid == $s['id'] ? 'selected' : '' ?>><?= e(std_label($s['name'], $s['section'])) ?></option><?php endforeach; ?>
      </select></form>
    </div>
    <?php if (!$sid): ?>
      <div class="empty"><i class="bi bi-hand-index"></i>Select a standard to set its yearly fees.</div>
    <?php else: ?>
    <form method="post">
      <?= csrf() ?><input type="hidden" name="standard_id" value="<?= $sid ?>">
      <table class="table">
        <thead><tr><th>#</th><th>Fee Head</th><th style="width:220px">Amount (₹ / year)</th></tr></thead>
        <tbody>
        <?php foreach ($heads as $i => $h): ?>
          <tr><td><?= $i + 1 ?></td><td class="fw"><?= e($h['name']) ?></td>
            <td><input class="input fee-amt text-right" type="number" step="0.01" min="0" name="amount[<?= $h['id'] ?>]" value="<?= $h['amount'] !== null ? (float)$h['amount'] : '' ?>" placeholder="0.00"></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td></td><td>Total Yearly Fee</td><td class="text-right" id="feeTotal">₹ 0.00</td></tr></tfoot>
      </table>
      <div class="card-body row-flex" style="justify-content:space-between">
        <label style="margin:0;font-weight:400"><input type="checkbox" name="apply_existing" checked> Also update fees of existing students in this standard</label>
        <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Save Fee Structure</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
  <div class="card">
    <div class="card-head"><h3><i class="bi bi-list-columns"></i> Overview</h3></div>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Standard</th><th class="text-right">Total</th></tr></thead>
      <tbody><?php foreach ($overview as $o): ?>
        <tr><td><a href="?standard_id=<?= $o['id'] ?>" class="fw"><?= e(std_label($o['name'], $o['section'])) ?></a><br><small><?= (int)$o['heads'] ?> heads</small></td>
          <td class="text-right"><?= $o['total'] > 0 ? money($o['total']) : '<span class="badge b-orange">Not set</span>' ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div>
</div>
<script>
function sumFees(){var t=0;document.querySelectorAll('.fee-amt').forEach(function(i){t+=parseFloat(i.value)||0});
  var el=document.getElementById('feeTotal'); if(el) el.textContent='₹ '+t.toLocaleString('en-IN',{minimumFractionDigits:2});}
document.querySelectorAll('.fee-amt').forEach(function(i){i.addEventListener('input',sumFees)}); sumFees();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
