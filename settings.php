<?php
require __DIR__ . '/includes/init.php';
require_login();

$fields = ['name', 'tagline', 'address', 'city', 'state', 'pincode', 'phone', 'email', 'website', 'reg_no', 'gst_no',
    'principal_name', 'academic_year', 'receipt_prefix', 'letterhead_footer'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('name') === '') {
        flash('danger', 'Company name is required.');
    } else {
        $vals = [];
        foreach ($fields as $f) $vals[] = nul(post($f));
        run("UPDATE company SET " . implode('=?, ', $fields) . "=? WHERE id=1", $vals);
        if ($logo = upload_image('logo', 'logo')) run("UPDATE company SET logo=? WHERE id=1", [$logo]);
        if (isset($_POST['remove_logo'])) run("UPDATE company SET logo=NULL WHERE id=1");
        flash('success', 'Company profile saved.');
    }
    redirect('settings.php');
}

$c = company();
$pageTitle = 'Company Profile';
$active = 'settings';
require __DIR__ . '/includes/header.php';
?>
<form method="post" enctype="multipart/form-data">
<?= csrf() ?>
<div class="grid g-3">
  <div class="card span-2">
    <div class="card-head"><h3><i class="bi bi-building"></i> Basic Details</h3></div>
    <div class="card-body grid g-2">
      <div class="span-all"><label>School / Company Name <span class="req">*</span></label><input class="input" name="name" value="<?= e($c['name']) ?>" required></div>
      <div><label>Tagline</label><input class="input" name="tagline" value="<?= e($c['tagline']) ?>"></div>
      <div><label>Academic Year</label><input class="input" name="academic_year" value="<?= e($c['academic_year']) ?>" placeholder="2026-27"></div>
      <div class="span-all"><label>Address</label><input class="input" name="address" value="<?= e($c['address']) ?>"></div>
      <div><label>City</label><input class="input" name="city" value="<?= e($c['city']) ?>"></div>
      <div class="grid g-2" style="gap:12px">
        <div><label>State</label><input class="input" name="state" value="<?= e($c['state']) ?>"></div>
        <div><label>Pincode</label><input class="input" name="pincode" value="<?= e($c['pincode']) ?>"></div>
      </div>
      <div><label>Phone</label><input class="input" name="phone" value="<?= e($c['phone']) ?>"></div>
      <div><label>Email</label><input class="input" type="email" name="email" value="<?= e($c['email']) ?>"></div>
      <div><label>Website</label><input class="input" name="website" value="<?= e($c['website']) ?>"></div>
      <div><label>Principal / Authorised Signatory</label><input class="input" name="principal_name" value="<?= e($c['principal_name']) ?>"></div>
      <div><label>Registration No.</label><input class="input" name="reg_no" value="<?= e($c['reg_no']) ?>"></div>
      <div><label>GST No.</label><input class="input" name="gst_no" value="<?= e($c['gst_no']) ?>"></div>
    </div>
  </div>
  <div>
    <div class="card">
      <div class="card-head"><h3><i class="bi bi-image"></i> Logo</h3></div>
      <div class="card-body text-center">
        <img id="logoPrev" src="<?= e(logo_url()) ?>" style="width:140px;height:140px;object-fit:contain;border:1px dashed var(--primary-line);border-radius:16px;padding:10px;background:#fffdf9">
        <input class="input" type="file" name="logo" accept="image/*" data-preview="#logoPrev" style="margin-top:12px">
        <div class="hint">PNG / JPG, max 2 MB. Used on sidebar, login, receipts and letterhead.</div>
        <?php if (!empty($c['logo'])): ?><label style="margin-top:10px;font-weight:400"><input type="checkbox" name="remove_logo"> Use default logo</label><?php endif; ?>
      </div>
    </div>
    <div class="card">
      <div class="card-head"><h3><i class="bi bi-receipt"></i> Receipt &amp; Letterhead</h3></div>
      <div class="card-body">
        <label>Receipt No. Prefix</label><input class="input" name="receipt_prefix" value="<?= e($c['receipt_prefix']) ?>">
        <div class="hint">Example: <?= e(($c['receipt_prefix'] ?: 'OE') . '/' . date('Y') . '/0001') ?></div>
        <label style="margin-top:12px">Letterhead Footer Text</label>
        <textarea class="input" name="letterhead_footer"><?= e($c['letterhead_footer']) ?></textarea>
      </div>
    </div>
  </div>
</div>
<div class="form-actions"><a href="letterhead.php" class="btn btn-light"><i class="bi bi-eye"></i> Preview Letterhead</a><button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Save Profile</button></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
