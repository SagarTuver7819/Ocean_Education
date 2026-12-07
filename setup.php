<?php
// One-time installer: creates the database, tables and default data.
// Run once: http://localhost:8090/setup.php  (or: php setup.php)
require __DIR__ . '/config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$cli = PHP_SAPI === 'cli';
$out = [];
try {
    $c = new mysqli(DB_HOST, DB_USER, DB_PASS);
    $c->set_charset('utf8mb4');
    // Safety for live: once installed, the web installer is locked (CLI can still run it)
    if (!$cli && $c->query("SHOW DATABASES LIKE '" . $c->real_escape_string(DB_NAME) . "'")->num_rows) {
        $c->select_db(DB_NAME);
        if ($c->query("SHOW TABLES LIKE 'users'")->num_rows && $c->query("SELECT id FROM users LIMIT 1")->num_rows) {
            throw new RuntimeException('Already installed. Installer is locked. Go to login.php');
        }
    }
    $sql = file_get_contents(__DIR__ . '/database/schema.sql');
    $sql = str_replace('ocean_education', DB_NAME, $sql);
    $c->multi_query($sql);
    while ($c->more_results() && $c->next_result()) { /* flush */ }
    $c->select_db(DB_NAME);
    $out[] = 'Database and tables ready.';

    if (!$c->query("SELECT id FROM users LIMIT 1")->num_rows) {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $st = $c->prepare("INSERT INTO users (name, username, password, role) VALUES ('Administrator','admin',?,'admin')");
        $st->bind_param('s', $hash); $st->execute();
        $out[] = 'Admin user created (admin / admin123).';
    }
    if (!$c->query("SELECT id FROM company WHERE id=1")->num_rows) {
        $c->query("INSERT INTO company (id,name,tagline,address,city,state,pincode,phone,email,website,principal_name,academic_year,receipt_prefix,letterhead_footer)
            VALUES (1,'Ocean Education','Learn · Grow · Shine','101, Ocean Hub, Main Road','Ahmedabad','Gujarat','380001',
            '+91 98765 43210','info@oceaneducation.in','www.oceaneducation.in','Principal','2026-27','OE',
            'Thank you for being a part of Ocean Education family.')");
        $out[] = 'Company profile created.';
    }
    if (!$c->query("SELECT id FROM fee_heads LIMIT 1")->num_rows) {
        $c->query("INSERT INTO fee_heads (name, sort_order) VALUES
            ('Admission Fee',1),('Tuition Fee',2),('Exam Fee',3),('Computer Fee',4),('Activity Fee',5),('Transport Fee',6)");
        $out[] = 'Default fee heads added.';
    }
    if (!$c->query("SELECT id FROM standards LIMIT 1")->num_rows) {
        $names = ['Nursery','Jr. KG','Sr. KG','Std 1','Std 2','Std 3','Std 4','Std 5','Std 6','Std 7','Std 8','Std 9','Std 10'];
        $st = $c->prepare("INSERT INTO standards (name, section, sort_order) VALUES (?, 'A', ?)");
        foreach ($names as $i => $n) { $o = $i + 1; $st->bind_param('si', $n, $o); $st->execute(); }
        $out[] = 'Default standards added.';
    }
    $ok = true;
} catch (Throwable $e) {
    $out[] = 'ERROR: ' . $e->getMessage();
    $ok = false;
}

if ($cli) { echo implode(PHP_EOL, $out) . PHP_EOL; exit($ok ? 0 : 1); }
?><!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Setup · <?= APP_NAME ?></title>
<link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth-body"><div class="auth-card"><h2>Installer</h2>
<ul><?php foreach ($out as $o) echo '<li>' . htmlspecialchars($o) . '</li>'; ?></ul>
<?php if ($ok): ?><a class="btn btn-primary btn-block" href="login.php">Go to Login</a><?php endif; ?>
</div></body></html>
