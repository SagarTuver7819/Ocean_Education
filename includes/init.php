<?php
require_once __DIR__ . '/../config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
if (session_status() === PHP_SESSION_NONE) {
    session_name('OCEANEDU');
    session_start();
}

/* ---------- Database helpers (prepared statements) ---------- */
function db(): mysqli {
    static $c = null;
    if ($c === null) {
        $c = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $c->set_charset('utf8mb4');
    }
    return $c;
}
function q(string $sql, array $p = []): mysqli_stmt {
    $st = db()->prepare($sql);
    if ($p) {
        $vals = array_values($p);
        $st->bind_param(str_repeat('s', count($vals)), ...$vals);
    }
    $st->execute();
    return $st;
}
function rows(string $sql, array $p = []): array {
    $r = q($sql, $p)->get_result();
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}
function row(string $sql, array $p = []): ?array { $r = rows($sql, $p); return $r[0] ?? null; }
function val(string $sql, array $p = []) { $r = row($sql, $p); return $r ? reset($r) : null; }
function run(string $sql, array $p = []): int { $st = q($sql, $p); return db()->insert_id ?: $st->affected_rows; }

/* ---------- General helpers ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return '₹ ' . number_format((float)$n, 2); }
function post($k, $d = '') { return isset($_POST[$k]) ? trim((string)$_POST[$k]) : $d; }
function get($k, $d = '') { return isset($_GET[$k]) ? trim((string)$_GET[$k]) : $d; }
function nul($v) { return ($v === '' || $v === null) ? null : $v; }
function redirect(string $url): void { header('Location: ' . $url); exit; }
function fdate($d): string { return $d ? date('d-m-Y', strtotime($d)) : '-'; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): string {
    // Rendered as toast notifications (see assets/js/app.js)
    $list = array_map(fn($f) => ['type' => $f[0], 'msg' => $f[1]], $_SESSION['flash'] ?? []);
    unset($_SESSION['flash']);
    return '<div id="toastBox"></div><script>window.__toasts=' . json_encode($list, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>';
}

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); exit('Invalid form token. Please go back and try again.');
    }
}

function require_login(): void {
    if (empty($_SESSION['uid'])) redirect('login.php');
    check_csrf();
}

function company(): array {
    static $c = null;
    if ($c === null) $c = row("SELECT * FROM company WHERE id=1") ?? ['name' => APP_NAME];
    return $c;
}
function logo_url(): string {
    $l = company()['logo'] ?? '';
    return ($l && is_file(__DIR__ . '/../' . $l)) ? $l : 'assets/img/logo.svg';
}
function company_address(): string {
    $c = company();
    $parts = array_filter([$c['address'] ?? '', $c['city'] ?? '', trim(($c['state'] ?? '') . ' ' . ($c['pincode'] ?? ''))]);
    return implode(', ', $parts);
}

/** Save an uploaded image, return relative path or null. */
function upload_image(string $field, string $prefix): ?string {
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
    $allowed = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $mime = mime_content_type($_FILES[$field]['tmp_name']);
    if (!isset($allowed[$mime])) { flash('danger', 'Only PNG, JPG, GIF or WEBP images are allowed.'); return null; }
    if ($_FILES[$field]['size'] > 2 * 1024 * 1024) { flash('danger', 'Image must be under 2 MB.'); return null; }
    $name = 'uploads/' . $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $allowed[$mime];
    move_uploaded_file($_FILES[$field]['tmp_name'], __DIR__ . '/../' . $name);
    return $name;
}

function student_name(array $s): string {
    return trim(preg_replace('/\s+/', ' ', ($s['first_name'] ?? '') . ' ' . ($s['middle_name'] ?? '') . ' ' . ($s['last_name'] ?? '')));
}
function std_label($name, $section): string { return $name ? $name . ($section ? ' - ' . $section : '') : '-'; }

/** Copy the standard's fee set to a student (adds missing heads, updates amounts if $overwrite). */
function assign_standard_fees(int $studentId, ?int $standardId, bool $overwrite = false): void {
    if (!$standardId) return;
    if ($overwrite) {
        // remove heads no longer in the standard, unless something was already paid against them
        run("DELETE sf FROM student_fees sf WHERE sf.student_id=?
             AND sf.fee_head_id NOT IN (SELECT fee_head_id FROM standard_fees WHERE standard_id=?)
             AND NOT EXISTS (SELECT 1 FROM payment_items pi JOIN payments p ON p.id=pi.payment_id
                             WHERE p.student_id=sf.student_id AND pi.fee_head_id=sf.fee_head_id)", [$studentId, $standardId]);
    }
    foreach (rows("SELECT fee_head_id, amount FROM standard_fees WHERE standard_id=?", [$standardId]) as $f) {
        if ($overwrite) {
            run("INSERT INTO student_fees (student_id, fee_head_id, amount) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE amount=VALUES(amount)", [$studentId, $f['fee_head_id'], $f['amount']]);
        } else {
            run("INSERT IGNORE INTO student_fees (student_id, fee_head_id, amount) VALUES (?,?,?)", [$studentId, $f['fee_head_id'], $f['amount']]);
        }
    }
}

/** Per-head ledger for one student: amount, concession, paid, due. */
function student_ledger(int $studentId): array {
    return rows("SELECT fh.id AS fee_head_id, fh.name, sf.amount, sf.concession,
            COALESCE((SELECT SUM(pi.amount) FROM payment_items pi JOIN payments p ON p.id=pi.payment_id
                      WHERE p.student_id=sf.student_id AND pi.fee_head_id=sf.fee_head_id),0) AS paid
        FROM student_fees sf JOIN fee_heads fh ON fh.id=sf.fee_head_id
        WHERE sf.student_id=? ORDER BY fh.sort_order, fh.name", [$studentId]);
}

/** SQL fragment giving total / paid per student (used in lists). */
const STUDENT_TOTALS_SQL = "
    COALESCE((SELECT SUM(amount - concession) FROM student_fees WHERE student_id=s.id),0) AS net_fee,
    COALESCE((SELECT SUM(amount) FROM payments WHERE student_id=s.id),0) AS paid";

/** Number to words (Indian numbering) for receipts. */
function amount_words($num): string {
    $num = round((float)$num, 2);
    $rupees = (int)floor($num);
    $paise = (int)round(($num - $rupees) * 100);
    $w = $rupees ? words_in($rupees) . ' Rupees' : 'Zero Rupees';
    if ($paise) $w .= ' and ' . words_in($paise) . ' Paise';
    return $w . ' Only';
}
function words_in(int $n): string {
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
        'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $two = function ($n) use ($ones, $tens) { return $n < 20 ? $ones[$n] : trim($tens[intdiv($n, 10)] . ' ' . $ones[$n % 10]); };
    $out = [];
    foreach ([['Crore', 10000000], ['Lakh', 100000], ['Thousand', 1000]] as [$label, $div]) {
        if ($n >= $div) { $out[] = ($div === 10000000 ? words_in(intdiv($n, $div)) : $two(intdiv($n, $div))) . ' ' . $label; $n %= $div; }
    }
    if ($n >= 100) { $out[] = $ones[intdiv($n, 100)] . ' Hundred'; $n %= 100; }
    if ($n) $out[] = $two($n);
    return implode(' ', $out);
}
