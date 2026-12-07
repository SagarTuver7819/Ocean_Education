<?php
require __DIR__ . '/includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = row("SELECT * FROM users WHERE id=?", [$_SESSION['uid']]);
    if (!password_verify(post('current'), $u['password'])) {
        flash('danger', 'Current password is wrong.');
    } elseif (strlen(post('new')) < 6) {
        flash('danger', 'New password must be at least 6 characters.');
    } elseif (post('new') !== post('confirm')) {
        flash('danger', 'New password and confirm password do not match.');
    } else {
        run("UPDATE users SET password=?, name=? WHERE id=?", [password_hash(post('new'), PASSWORD_DEFAULT), post('name') ?: $u['name'], $u['id']]);
        $_SESSION['uname'] = post('name') ?: $u['name'];
        flash('success', 'Password changed successfully.');
    }
    redirect('profile.php');
}
$u = row("SELECT * FROM users WHERE id=?", [$_SESSION['uid']]);
$pageTitle = 'Change Password';
$active = 'profile';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:520px">
  <div class="card-head"><h3><i class="bi bi-shield-lock"></i> Account</h3></div>
  <form method="post" class="card-body grid" style="gap:14px">
    <?= csrf() ?>
    <div><label>Display Name</label><input class="input" name="name" value="<?= e($u['name']) ?>"></div>
    <div><label>Username</label><input class="input" value="<?= e($u['username']) ?>" readonly></div>
    <div><label>Current Password</label><input class="input" type="password" name="current" required></div>
    <div><label>New Password</label><input class="input" type="password" name="new" required></div>
    <div><label>Confirm New Password</label><input class="input" type="password" name="confirm" required></div>
    <div class="form-actions" style="margin:0"><button class="btn btn-primary"><i class="bi bi-check2"></i> Update</button></div>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
