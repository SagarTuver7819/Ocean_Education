<?php
require __DIR__ . '/includes/init.php';
require_login();

$id = (int)(get('id') ?: post('id'));
$s = $id ? row("SELECT * FROM students WHERE id=?", [$id]) : null;
if ($id && !$s) { flash('danger', 'Student not found.'); redirect('students.php'); }

$fields = ['admission_no', 'first_name', 'middle_name', 'last_name', 'gender', 'dob', 'standard_id', 'roll_no', 'admission_date',
    'father_name', 'mother_name', 'mobile', 'alt_mobile', 'email', 'address', 'city', 'blood_group', 'aadhar_no', 'status'];

function next_admission_no(): string {
    $y = date('Y');
    $last = val("SELECT admission_no FROM students WHERE admission_no LIKE ? ORDER BY id DESC LIMIT 1", ["ADM$y%"]);
    $n = $last ? (int)substr($last, 7) + 1 : 1;
    return 'ADM' . $y . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = [];
    foreach ($fields as $f) $d[$f] = nul(post($f));
    $d['status'] = post('status') === '0' ? 0 : 1;
    $errors = [];
    if (!$d['first_name']) $errors[] = 'First name is required.';
    if (!$d['standard_id']) $errors[] = 'Please select a standard.';
    if (!$d['admission_no']) $d['admission_no'] = next_admission_no();
    if (val("SELECT id FROM students WHERE admission_no=? AND id<>?", [$d['admission_no'], $id])) $errors[] = 'Admission number already exists.';
    if ($d['mobile'] && !preg_match('/^[0-9+\-\s]{10,15}$/', $d['mobile'])) $errors[] = 'Enter a valid mobile number.';

    if ($errors) {
        foreach ($errors as $er) flash('danger', $er);
        $s = array_merge($s ?? [], $d);
    } else {
        db()->begin_transaction();
        if ($id) {
            run("UPDATE students SET " . implode('=?, ', $fields) . "=? WHERE id=?", [...array_values($d), $id]);
            if ((int)$s['standard_id'] !== (int)$d['standard_id']) assign_standard_fees($id, (int)$d['standard_id'], true);
        } else {
            $id = run("INSERT INTO students (" . implode(',', $fields) . ") VALUES (" . rtrim(str_repeat('?,', count($fields)), ',') . ")", array_values($d));
            assign_standard_fees($id, (int)$d['standard_id']);
        }
        if ($photo = upload_image('photo', 'student')) run("UPDATE students SET photo=? WHERE id=?", [$photo, $id]);
        db()->commit();
        flash('success', 'Student saved successfully.');
        redirect(isset($_POST['collect']) ? "fee_collect.php?student_id=$id" : "student_view.php?id=$id");
    }
}

$s = $s ?? ['admission_no' => next_admission_no(), 'admission_date' => date('Y-m-d'), 'status' => 1, 'standard_id' => get('standard_id')];
$standards = rows("SELECT * FROM standards WHERE status=1 ORDER BY sort_order, name, section");
$fees = rows("SELECT standard_id, SUM(amount) t FROM standard_fees GROUP BY standard_id");
$feeMap = array_column($fees, 't', 'standard_id');

$pageTitle = $id ? 'Edit Student' : 'Add Student';
$active = $id ? 'students' : 'student_add';
require __DIR__ . '/includes/header.php';
$v = fn($k) => e($s[$k] ?? '');
$sel = fn($k, $val) => (string)($s[$k] ?? '') === (string)$val ? 'selected' : '';
?>
<form method="post" enctype="multipart/form-data">
<?= csrf() ?><input type="hidden" name="id" value="<?= $id ?: '' ?>">
<div class="grid g-3">
  <div class="card span-2">
    <div class="card-head"><h3><i class="bi bi-person-vcard"></i> Student Details</h3><span class="badge b-orange"><?= $v('admission_no') ?></span></div>
    <div class="card-body grid g-3">
      <div class="span-all section-title">Personal Information</div>
      <div><label>First Name <span class="req">*</span></label><input class="input" name="first_name" value="<?= $v('first_name') ?>" required></div>
      <div><label>Middle Name</label><input class="input" name="middle_name" value="<?= $v('middle_name') ?>"></div>
      <div><label>Last Name / Surname</label><input class="input" name="last_name" value="<?= $v('last_name') ?>"></div>
      <div><label>Gender</label><select class="input" name="gender"><option value="">Select</option>
        <?php foreach (['Male', 'Female', 'Other'] as $g): ?><option <?= $sel('gender', $g) ?>><?= $g ?></option><?php endforeach; ?></select></div>
      <div><label>Date of Birth</label><input class="input" type="date" name="dob" value="<?= $v('dob') ?>"></div>
      <div><label>Blood Group</label><select class="input" name="blood_group"><option value="">Select</option>
        <?php foreach (['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'] as $b): ?><option <?= $sel('blood_group', $b) ?>><?= $b ?></option><?php endforeach; ?></select></div>
      <div><label>Aadhar No.</label><input class="input" name="aadhar_no" value="<?= $v('aadhar_no') ?>" maxlength="14"></div>

      <div class="span-all section-title">Academic Information</div>
      <div><label>Admission No.</label><input class="input" name="admission_no" value="<?= $v('admission_no') ?>"><div class="hint">Auto generated, you can change it.</div></div>
      <div><label>Admission Date</label><input class="input" type="date" name="admission_date" value="<?= $v('admission_date') ?>"></div>
      <div><label>Standard <span class="req">*</span></label>
        <select class="input" name="standard_id" id="stdSel" required><option value="">Select Standard</option>
        <?php foreach ($standards as $st): ?><option value="<?= $st['id'] ?>" data-fee="<?= (float)($feeMap[$st['id']] ?? 0) ?>" <?= $sel('standard_id', $st['id']) ?>><?= e(std_label($st['name'], $st['section'])) ?></option><?php endforeach; ?>
        </select><div class="hint" id="stdFee"></div></div>
      <div><label>Roll No.</label><input class="input" name="roll_no" value="<?= $v('roll_no') ?>"></div>
      <div><label>Status</label><select class="input" name="status"><option value="1">Active</option><option value="0" <?= $sel('status', 0) ?>>Inactive / Left</option></select></div>

      <div class="span-all section-title">Parent &amp; Contact</div>
      <div><label>Father's Name</label><input class="input" name="father_name" value="<?= $v('father_name') ?>"></div>
      <div><label>Mother's Name</label><input class="input" name="mother_name" value="<?= $v('mother_name') ?>"></div>
      <div><label>Mobile No.</label><input class="input" name="mobile" value="<?= $v('mobile') ?>"></div>
      <div><label>Alternate Mobile</label><input class="input" name="alt_mobile" value="<?= $v('alt_mobile') ?>"></div>
      <div><label>Email</label><input class="input" type="email" name="email" value="<?= $v('email') ?>"></div>
      <div><label>City</label><input class="input" name="city" value="<?= $v('city') ?>"></div>
      <div class="span-all"><label>Address</label><textarea class="input" name="address"><?= $v('address') ?></textarea></div>
    </div>
  </div>
  <div>
    <div class="card">
      <div class="card-head"><h3><i class="bi bi-camera"></i> Photo</h3></div>
      <div class="card-body text-center">
        <img id="photoPrev" class="profile-photo" src="<?= !empty($s['photo']) ? e($s['photo']) : 'assets/img/logo.svg' ?>">
        <input class="input" type="file" name="photo" accept="image/*" data-preview="#photoPrev" style="margin-top:12px">
        <div class="hint">JPG / PNG, max 2 MB</div>
      </div>
    </div>
    <div class="card corner">
      <div class="card-body">
        <p class="text-muted" style="margin-top:0">On save, the selected standard's fee set is assigned to this student automatically. You can give concession from the student's profile.</p>
        <button class="btn btn-primary btn-block"><i class="bi bi-check2-circle"></i> Save Student</button>
        <button class="btn btn-light btn-block" name="collect" value="1" style="margin-top:8px"><i class="bi bi-wallet2"></i> Save &amp; Collect Fees</button>
        <a href="students.php" class="btn btn-light btn-block" style="margin-top:8px">Cancel</a>
      </div>
    </div>
  </div>
</div>
</form>
<script>
(function(){var s=document.getElementById('stdSel'),h=document.getElementById('stdFee');
function u(){var o=s.options[s.selectedIndex],f=parseFloat(o&&o.dataset.fee||0);
 h.textContent=s.value?(f>0?'Yearly fee: ₹ '+f.toLocaleString('en-IN'):'Fees not set for this standard yet'):'';}
s.addEventListener('change',u);u();})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
