<?php
require __DIR__ . '/includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action');
    if ($act === 'save') {
        $id = (int)post('id');
        $data = [post('name'), nul(post('section')), (int)post('sort_order'), post('status') === '0' ? 0 : 1];
        if ($data[0] === '') { flash('danger', 'Standard name is required.'); redirect('standards.php'); }
        $dup = val("SELECT id FROM standards WHERE name=? AND COALESCE(section,'')=COALESCE(?, '') AND id<>?", [$data[0], $data[1], $id]);
        if ($dup) { flash('danger', 'This standard and section already exists.'); redirect('standards.php' . ($id ? "?edit=$id" : '')); }
        if ($id) { run("UPDATE standards SET name=?, section=?, sort_order=?, status=? WHERE id=?", [...$data, $id]); flash('success', 'Standard updated.'); }
        else { run("INSERT INTO standards (name, section, sort_order, status) VALUES (?,?,?,?)", $data); flash('success', 'Standard added.'); }
    } elseif ($act === 'delete') {
        $id = (int)post('id');
        if (val("SELECT COUNT(*) FROM students WHERE standard_id=?", [$id])) flash('danger', 'Cannot delete: students are assigned to this standard.');
        else { run("DELETE FROM standards WHERE id=?", [$id]); flash('success', 'Standard deleted.'); }
    }
    redirect('standards.php');
}

$edit = get('edit') ? row("SELECT * FROM standards WHERE id=?", [(int)get('edit')]) : null;
$list = rows("SELECT st.*,
    (SELECT COUNT(*) FROM students WHERE standard_id=st.id AND status=1) AS students,
    (SELECT COALESCE(SUM(amount),0) FROM standard_fees WHERE standard_id=st.id) AS total_fee
    FROM standards st ORDER BY sort_order, name, section");

$pageTitle = 'Standard Master';
$active = 'standards';
require __DIR__ . '/includes/header.php';
?>
<div class="grid g-3">
  <div class="card">
    <div class="card-head"><h3><i class="bi bi-<?= $edit ? 'pencil-square' : 'plus-circle' ?>"></i> <?= $edit ? 'Edit Standard' : 'Add Standard' ?></h3></div>
    <form method="post" class="card-body grid" style="gap:14px">
      <?= csrf() ?>
      <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
      <div><label>Standard Name <span class="req">*</span></label><input class="input" name="name" value="<?= e($edit['name'] ?? '') ?>" placeholder="e.g. Std 5" required></div>
      <div class="grid g-2" style="gap:12px">
        <div><label>Section / Division</label><input class="input" name="section" value="<?= e($edit['section'] ?? '') ?>" placeholder="A"></div>
        <div><label>Display Order</label><input class="input" type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? count($list) + 1) ?>"></div>
      </div>
      <div><label>Status</label>
        <select class="input" name="status"><option value="1">Active</option><option value="0" <?= isset($edit) && !$edit['status'] ? 'selected' : '' ?>>Inactive</option></select>
      </div>
      <div class="form-actions" style="margin:0">
        <?php if ($edit): ?><a href="standards.php" class="btn btn-light">Cancel</a><?php endif; ?>
        <button class="btn btn-primary"><i class="bi bi-check2"></i> Save</button>
      </div>
    </form>
  </div>

  <div class="card span-2">
    <div class="card-head">
      <h3><i class="bi bi-diagram-3"></i> Standards (<?= count($list) ?>)</h3>
      <input class="input" style="max-width:220px" placeholder="Search..." data-filter="#stdTable">
    </div>
    <div class="table-wrap">
      <table class="table" id="stdTable">
        <thead><tr><th>#</th><th>Standard</th><th>Students</th><th class="text-right">Total Fee / Year</th><th>Status</th><th class="text-right">Action</th></tr></thead>
        <tbody>
        <?php foreach ($list as $i => $s): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td class="fw"><?= e(std_label($s['name'], $s['section'])) ?></td>
            <td><span class="badge b-blue"><?= (int)$s['students'] ?></span></td>
            <td class="text-right"><?= $s['total_fee'] > 0 ? money($s['total_fee']) : '<span class="badge b-orange">Not set</span>' ?></td>
            <td><?= $s['status'] ? '<span class="badge b-green">Active</span>' : '<span class="badge b-gray">Inactive</span>' ?></td>
            <td><div class="actions">
              <a class="btn btn-light btn-xs" href="fee_structure.php?standard_id=<?= $s['id'] ?>" title="Set Fees"><i class="bi bi-cash-stack"></i> Fees</a>
              <a class="btn btn-light btn-xs" href="?edit=<?= $s['id'] ?>"><i class="bi bi-pencil"></i></a>
              <form method="post" data-confirm="Delete this standard?"><?= csrf() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn btn-danger btn-xs"><i class="bi bi-trash"></i></button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$list): ?><tr><td colspan="6" class="empty"><i class="bi bi-inbox"></i>No standards yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
