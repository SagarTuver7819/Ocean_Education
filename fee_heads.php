<?php
require __DIR__ . '/includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = post('action');
    if ($act === 'save') {
        $id = (int)post('id');
        $data = [post('name'), (int)post('sort_order'), post('status') === '0' ? 0 : 1];
        if ($data[0] === '') { flash('danger', 'Fee head name is required.'); redirect('fee_heads.php'); }
        if (val("SELECT id FROM fee_heads WHERE name=? AND id<>?", [$data[0], $id])) { flash('danger', 'Fee head already exists.'); redirect('fee_heads.php'); }
        if ($id) { run("UPDATE fee_heads SET name=?, sort_order=?, status=? WHERE id=?", [...$data, $id]); flash('success', 'Fee head updated.'); }
        else { run("INSERT INTO fee_heads (name, sort_order, status) VALUES (?,?,?)", $data); flash('success', 'Fee head added.'); }
    } elseif ($act === 'delete') {
        $id = (int)post('id');
        if (val("SELECT COUNT(*) FROM payment_items WHERE fee_head_id=?", [$id])) flash('danger', 'Cannot delete: fees already collected under this head. Mark it Inactive instead.');
        else { run("DELETE FROM fee_heads WHERE id=?", [$id]); flash('success', 'Fee head deleted.'); }
    }
    redirect('fee_heads.php');
}

$edit = get('edit') ? row("SELECT * FROM fee_heads WHERE id=?", [(int)get('edit')]) : null;
$list = rows("SELECT * FROM fee_heads ORDER BY sort_order, name");
$pageTitle = 'Fee Heads';
$active = 'fee_heads';
require __DIR__ . '/includes/header.php';
?>
<div class="grid g-3">
  <div class="card">
    <div class="card-head"><h3><i class="bi bi-tag"></i> <?= $edit ? 'Edit Fee Head' : 'Add Fee Head' ?></h3></div>
    <form method="post" class="card-body grid" style="gap:14px">
      <?= csrf() ?>
      <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
      <div><label>Fee Head Name <span class="req">*</span></label><input class="input" name="name" value="<?= e($edit['name'] ?? '') ?>" placeholder="e.g. Tuition Fee" required></div>
      <div class="grid g-2" style="gap:12px">
        <div><label>Display Order</label><input class="input" type="number" name="sort_order" value="<?= e($edit['sort_order'] ?? count($list) + 1) ?>"></div>
        <div><label>Status</label><select class="input" name="status"><option value="1">Active</option><option value="0" <?= isset($edit) && !$edit['status'] ? 'selected' : '' ?>>Inactive</option></select></div>
      </div>
      <div class="form-actions" style="margin:0">
        <?php if ($edit): ?><a href="fee_heads.php" class="btn btn-light">Cancel</a><?php endif; ?>
        <button class="btn btn-primary"><i class="bi bi-check2"></i> Save</button>
      </div>
    </form>
  </div>
  <div class="card span-2">
    <div class="card-head"><h3><i class="bi bi-tags"></i> Fee Heads (<?= count($list) ?>)</h3></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>#</th><th>Fee Head</th><th>Order</th><th>Status</th><th class="text-right">Action</th></tr></thead>
        <tbody>
        <?php foreach ($list as $i => $h): ?>
          <tr>
            <td><?= $i + 1 ?></td><td class="fw"><?= e($h['name']) ?></td><td><?= (int)$h['sort_order'] ?></td>
            <td><?= $h['status'] ? '<span class="badge b-green">Active</span>' : '<span class="badge b-gray">Inactive</span>' ?></td>
            <td><div class="actions">
              <a class="btn btn-light btn-xs" href="?edit=<?= $h['id'] ?>"><i class="bi bi-pencil"></i></a>
              <form method="post" data-confirm="Delete this fee head?"><?= csrf() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $h['id'] ?>"><button class="btn btn-danger btn-xs"><i class="bi bi-trash"></i></button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
