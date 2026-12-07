<?php $co = company(); ?>
<div class="lh-head">
  <img src="<?= e(logo_url()) ?>" alt="logo">
  <div class="co">
    <h2><?= e($co['name']) ?></h2>
    <?php if (!empty($co['tagline'])): ?><div class="tagline"><?= e($co['tagline']) ?></div><?php endif; ?>
    <div class="addr"><?= e(company_address()) ?></div>
    <?php if (!empty($co['reg_no']) || !empty($co['gst_no'])): ?>
      <div class="addr"><?= !empty($co['reg_no']) ? 'Reg. No: ' . e($co['reg_no']) : '' ?><?= (!empty($co['reg_no']) && !empty($co['gst_no'])) ? ' &nbsp;|&nbsp; ' : '' ?><?= !empty($co['gst_no']) ? 'GSTIN: ' . e($co['gst_no']) : '' ?></div>
    <?php endif; ?>
  </div>
  <div class="contact">
    <?php if (!empty($co['phone'])): ?><div><i class="bi bi-telephone"></i> <?= e($co['phone']) ?></div><?php endif; ?>
    <?php if (!empty($co['email'])): ?><div><i class="bi bi-envelope"></i> <?= e($co['email']) ?></div><?php endif; ?>
    <?php if (!empty($co['website'])): ?><div><i class="bi bi-globe"></i> <?= e($co['website']) ?></div><?php endif; ?>
  </div>
</div>
<div class="lh-strip"></div>
