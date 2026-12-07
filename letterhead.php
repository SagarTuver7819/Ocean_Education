<?php
require __DIR__ . '/includes/init.php';
require_login();
$pageTitle = 'Letterhead';
$active = 'letterhead';
require __DIR__ . '/includes/header.php';
$co = company();
?>
<div class="print-bar">
  <span class="alert alert-info" style="margin:0;display:inline-block!important">Click inside the page to type your letter, then print.</span>
  <button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print Letterhead</button>
  <a href="settings.php" class="btn btn-light"><i class="bi bi-pencil"></i> Edit Details</a>
</div>
<div class="paper">
  <?php require __DIR__ . '/includes/lh_head.php'; ?>
  <div class="lh-body" contenteditable="true">
    <p style="text-align:right">Date: <?= date('d-m-Y') ?></p>
    <p>To,<br>&nbsp;</p>
    <p><b>Subject:</b> </p>
    <p>Respected Sir / Madam,</p>
    <p>&nbsp;</p>
  </div>
  <div class="rc-sign" style="justify-content:flex-end;margin:0 0 24px"><div><?= e($co['principal_name'] ?: 'Authorised Signatory') ?><br><small><?= e($co['name']) ?></small></div></div>
  <div class="lh-foot"><span><?= e($co['letterhead_footer']) ?></span><span><?= e($co['website']) ?></span></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
