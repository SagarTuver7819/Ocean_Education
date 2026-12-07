<?php
require __DIR__ . '/includes/init.php';
if (!empty($_SESSION['uid'])) redirect('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = row("SELECT * FROM users WHERE username=?", [post('username')]);
    if ($u && password_verify(post('password'), $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        $_SESSION['uname'] = $u['name'];
        flash('success', 'Welcome back, ' . $u['name'] . '!');
        redirect('index.php');
    }
    flash('danger', 'Invalid username or password.');
    redirect('login.php');
}
$co = company();
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · <?= e($co['name']) ?></title>
<link rel="icon" href="<?= e(logo_url()) ?>">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/login.css">
</head>
<body class="login-page">
  <!-- soft background glows + floating education icons -->
  <div class="glow g1"></div><div class="glow g2"></div>
  <i class="bi bi-backpack2 fl" style="top:16%;left:7%"></i>
  <i class="bi bi-calendar2-check fl s" style="top:24%;left:30%"></i>
  <i class="bi bi-calculator fl s" style="top:38%;left:14%"></i>
  <i class="bi bi-person-video3 fl" style="top:50%;left:5%"></i>
  <i class="bi bi-currency-rupee fl s" style="top:66%;left:17%"></i>
  <i class="bi bi-graph-up-arrow fl s" style="top:19%;left:69%"></i>
  <i class="bi bi-journal-bookmark fl" style="top:28%;right:9%"></i>
  <i class="bi bi-award fl s" style="top:45%;right:21%"></i>
  <i class="bi bi-laptop fl s" style="top:58%;right:10%"></i>
  <i class="bi bi-mortarboard-fill fl big" style="top:6%;right:4%"></i>

  <main class="login-wrap">
    <div class="auth-card corner" style="position:relative">
      <span class="tag">SCHOOL HUB</span>
      <div class="eyebrow"><?= e($co['name']) ?></div>
      <img class="logo" src="<?= e(logo_url()) ?>" alt="logo">
      <h2>School Management System</h2>
      <small><?= e($co['tagline'] ?? '') ?> · Students &amp; Fees Node</small>

      <form method="post" autocomplete="off">
        <?= csrf() ?>
        <label>Login as</label>
        <div class="role-pick">
          <label class="role"><input type="radio" name="role" value="admin" checked>
            <span class="ri"><i class="bi bi-shield-check"></i></span><b>Admin Login</b><small>Principal &amp; office</small><span class="dot"></span></label>
          <label class="role"><input type="radio" name="role" value="staff">
            <span class="ri"><i class="bi bi-person-workspace"></i></span><b>Staff Login</b><small>Accounts &amp; teachers</small><span class="dot"></span></label>
        </div>
        <div class="field">
          <label>Username</label>
          <div class="input-icon"><i class="bi bi-person-badge"></i><input class="input" name="username" placeholder="Enter username" required autofocus></div>
        </div>
        <div class="field">
          <label>Password</label>
          <div class="input-icon"><i class="bi bi-lock-fill"></i><input class="input" type="password" name="password" id="pwd" placeholder="Enter password" required>
            <button type="button" class="eye" onclick="var p=document.getElementById('pwd');p.type=p.type==='password'?'text':'password';this.firstElementChild.className=p.type==='password'?'bi bi-eye-fill':'bi bi-eye-slash-fill'"><i class="bi bi-eye-fill"></i></button></div>
        </div>
        <button class="btn btn-primary btn-block btn-lg">SIGN IN &amp; START SESSION <i class="bi bi-lightning-charge-fill"></i></button>
      </form>
      <div class="auth-foot">Designed &amp; Developed by<strong>Ocean Infotech</strong></div>
    </div>
    <div class="copy">© <?= date('Y') ?> <?= e($co['name']) ?> · Secure School ERP portal</div>
  </main>

  <!-- education conveyor animation -->
  <div class="scene" aria-hidden="true">
    <div class="desk"><div class="screen"><i class="bi bi-mortarboard"></i></div><div class="leg l"></div><div class="leg r"></div><div class="paper-sheet"></div><span class="lamp"></span></div>
    <div class="belt"><div class="ticks"></div></div>
    <div class="gate"><span class="gtag">EXAM</span><div class="scan"></div></div>
    <div class="items">
      <div class="item" style="--d:0s"><div class="card-i ci-doc"><i class="bi bi-file-earmark-person"></i></div><span>ADMISSION</span></div>
      <div class="item" style="--d:-3s"><div class="card-i ci-id"><i class="bi bi-person-vcard"></i></div><span>ID CARD</span></div>
      <div class="item" style="--d:-6s"><div class="card-i ci-book"><i class="bi bi-book-half"></i></div><span>CLASS</span></div>
      <div class="item" style="--d:-9s"><div class="card-i ci-exam"><i class="bi bi-pencil-square"></i></div><span>EXAM</span></div>
      <div class="item" style="--d:-12s"><div class="card-i ci-res"><i class="bi bi-trophy"></i></div><span>RESULT</span></div>
      <div class="item" style="--d:-15s"><div class="card-i ci-fee"><i class="bi bi-currency-rupee"></i></div><span>FEES</span></div>
    </div>
    <div class="receipt-stack"><div class="rs"><i class="bi bi-receipt"></i></div><span class="paid">PAID</span></div>
    <div class="done-badge">FEES<br><small>DONE</small></div>
  </div>

  <?= flashes() ?>
  <script src="assets/js/app.js"></script>
</body>
</html>
