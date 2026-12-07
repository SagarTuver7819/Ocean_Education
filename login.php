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
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/login.css">
<link rel="stylesheet" href="assets/css/utilities.css">
</head>
<body class="login-page">
  <!-- soft background glows + floating education icons -->
  <div class="glow g1"></div><div class="glow g2"></div>
  <i class="bi bi-backpack2 fl top-16p left-7p"></i>
  <i class="bi bi-calendar2-check fl s top-24p left-30p"></i>
  <i class="bi bi-calculator fl s top-38p left-14p"></i>
  <i class="bi bi-person-video3 fl top-50p left-5p"></i>
  <i class="bi bi-currency-rupee fl s top-66p left-17p"></i>
  <i class="bi bi-graph-up-arrow fl s top-19p left-69p"></i>
  <i class="bi bi-journal-bookmark fl top-28p right-9p"></i>
  <i class="bi bi-award fl s top-45p right-21p"></i>
  <i class="bi bi-laptop fl s top-58p right-10p"></i>
  <i class="bi bi-mortarboard-fill fl big top-6p right-4p"></i>

  <main class="login-wrap">
    <div class="auth-card corner pos-relative">
      <span class="tag">SCHOOL HUB</span>
      <div class="eyebrow"><?= e($co['name']) ?></div>
      <img class="logo" src="<?= e(logo_url()) ?>" alt="logo">
      <h2>School Management System</h2>
      <small><?= e($co['tagline'] ?? '') ?> · Students &amp; Fees Node</small>

      <form method="post" autocomplete="off">
        <?= csrf() ?>
        <label>Login as</label>
        <div class="role-pick single">
          <label class="role"><input type="radio" name="role" value="admin" checked>
            <span class="ri"><i class="bi bi-shield-check"></i></span><div><b>Admin Login</b><small>Principal, office &amp; accounts</small></div><span class="dot"></span></label>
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
      <div class="item delay-0s"><div class="card-i ci-doc"><i class="bi bi-file-earmark-person"></i></div><span>ADMISSION</span></div>
      <div class="item delay-3s"><div class="card-i ci-id"><i class="bi bi-person-vcard"></i></div><span>ID CARD</span></div>
      <div class="item delay-6s"><div class="card-i ci-book"><i class="bi bi-book-half"></i></div><span>CLASS</span></div>
      <div class="item delay-9s"><div class="card-i ci-exam"><i class="bi bi-pencil-square"></i></div><span>EXAM</span></div>
      <div class="item delay-12s"><div class="card-i ci-res"><i class="bi bi-trophy"></i></div><span>RESULT</span></div>
      <div class="item delay-15s"><div class="card-i ci-fee"><i class="bi bi-currency-rupee"></i></div><span>FEES</span></div>
    </div>
    <div class="receipt-stack"><div class="rs"><i class="bi bi-receipt"></i></div><span class="paid">PAID</span></div>
    <div class="done-badge">FEES<br><small>DONE</small></div>
  </div>

  <?= flashes() ?>
  <script src="assets/js/app.js"></script>
</body>
</html>
