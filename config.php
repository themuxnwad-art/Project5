<?php
// ============================================================
//  ตั้งค่าการเชื่อมต่อฐานข้อมูล (ค่าเริ่มต้นของ XAMPP)
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'project_storage');
define('DB_USER', 'root');
define('DB_PASS', '');            // XAMPP ค่าเริ่มต้นไม่มีรหัสผ่าน

define('MAX_PROJECT_BYTES', 10 * 1024 * 1024);   // ไฟล์รวมต่อโครงงานไม่เกิน 10 MB
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('ALLOWED_EXT', ['pdf','doc','docx','ppt','pptx','xls','xlsx','zip','rar','7z','jpg','jpeg','png','gif','txt','sql','php','html','css','js','py','c','cpp','java','mp4']);

date_default_timezone_set('Asia/Bangkok');
session_start();

// ---------- เชื่อมต่อฐานข้อมูล ----------
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<div style="font-family:sans-serif;max-width:560px;margin:60px auto;padding:24px;border:1px solid #f3dcc6;border-radius:14px;background:#fff7ef">';
    echo '<h2 style="color:#c2410c">เชื่อมต่อฐานข้อมูลไม่ได้</h2>';
    echo '<p>1) เปิด XAMPP Control Panel แล้วกด Start ที่ <b>MySQL</b><br>2) Import ไฟล์ <b>database/project_storage.sql</b> ใน phpMyAdmin<br>3) ตรวจค่าใน <b>config.php</b></p>';
    echo '<small style="color:#7a5d48">' . htmlspecialchars($e->getMessage()) . '</small></div>';
    exit;
}

// ---------- ฟังก์ชันช่วย ----------
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function now() { return date('Y-m-d H:i:s'); }
function redirect($url) { header('Location: ' . $url); exit; }

function q($sql, $params = []) {
    global $pdo;
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st;
}

function setting($key, $default = '') {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (q('SELECT skey, svalue FROM settings')->fetchAll() as $r) $cache[$r['skey']] = $r['svalue'];
    }
    return $cache[$key] ?? $default;
}

function flash($msg = null, $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
    if (!empty($_SESSION['flash'])) {
        [$m, $t] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="flash ' . h($t) . '">' . h($m) . '</div>';
    }
}

// ---------- ผู้ใช้ที่ล็อกอิน ----------
function user()       { return $_SESSION['user'] ?? null; }
function is_student() { return (user()['type'] ?? '') === 'student'; }
function is_teacher() { return (user()['type'] ?? '') === 'teacher'; }
function is_admin()   { return is_teacher() && (user()['role'] ?? '') === 'admin'; }

function require_login() { if (!user()) redirect('login.php'); }
function require_teacher() { require_login(); if (!is_teacher()) { flash('หน้านี้สำหรับอาจารย์เท่านั้น', 'err'); redirect('dashboard.php'); } }
function require_admin()   { require_login(); if (!is_admin())   { flash('หน้านี้สำหรับผู้ดูแลระบบเท่านั้น', 'err'); redirect('dashboard.php'); } }

// ---------- CSRF ----------
function csrf_field() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function check_csrf() {
    // ไฟล์ใหญ่เกิน post_max_size ของ PHP จะทำให้ข้อมูลฟอร์มหายทั้งหมด
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('ไฟล์ใหญ่เกินไป (รวมต้องไม่เกิน 10 MB)', 'err');
        redirect($_SERVER['REQUEST_URI']);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '-'))) {
        http_response_code(400); exit('คำขอไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง');
    }
}

// ---------- สถานะ ----------
const STATUS = [
    'pending'  => ['รอตรวจ',        'st-pending'],
    'approved' => ['อนุมัติแล้ว',     'st-approved'],
    'revise'   => ['ส่งกลับแก้ไข',    'st-revise'],
    'rejected' => ['ไม่อนุมัติ',       'st-rejected'],
];
function status_badge($s) { [$t, $c] = STATUS[$s] ?? [$s, '']; return '<span class="badge ' . $c . '">' . h($t) . '</span>'; }

function fsize($b) {
    if ($b >= 1048576) return number_format($b / 1048576, 1) . ' MB';
    if ($b >= 1024)    return number_format($b / 1024, 0) . ' KB';
    return $b . ' B';
}
function thai_date($d) {
    if (!$d) return '-';
    $m = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $t = strtotime($d);
    $s = date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . (date('Y', $t) + 543);
    if (strlen($d) > 10) $s .= ' ' . date('H:i', $t) . ' น.';
    return $s;
}

// ประเภทโครงงานที่แนะนำ + ประเภทที่เคยมีคนพิมพ์ไว้
const CATEGORY_SUGGEST = ['สื่อการสอน','เว็บไซต์','แอปพลิเคชันมือถือ','เกม','ระบบสารสนเทศ','IoT / สมองกลฝังตัว','หุ่นยนต์ / สิ่งประดิษฐ์','ปัญญาประดิษฐ์ (AI)','อื่น ๆ'];
function all_categories() {
    $used = array_column(q("SELECT DISTINCT category FROM projects WHERE category IS NOT NULL AND category<>'' ORDER BY category")->fetchAll(), 'category');
    $out = []; foreach (array_merge(CATEGORY_SUGGEST, $used) as $c) { $k = mb_strtolower(trim($c)); if ($c !== '' && !isset($out[$k])) $out[$k] = trim($c); }
    return array_values($out);
}
function category_datalist() {
    $h = '<datalist id="catDL">'; foreach (all_categories() as $c) $h .= '<option value="' . h($c) . '">'; return $h . '</datalist>';
}

// สิทธิ์ดูโครงงาน: ทุกคนที่ล็อกอินดูได้ (แก้ไขได้เฉพาะสมาชิกในกลุ่ม)
function can_view_project($pid) {
    return (bool)user();   // ทุกคนที่ล็อกอินดูโครงงานได้ (แก้ไขได้เฉพาะสมาชิก/อาจารย์)
}

// ห้องล็อกการส่งหรือเลยกำหนดแล้วหรือไม่
function class_closed($class) {
    if (!$class) return false;
    if (!empty($class['is_locked'])) return true;
    return !empty($class['deadline']) && date('Y-m-d') > $class['deadline'];
}

// บันทึกไฟล์อัปโหลด คืนค่า [จำนวนที่บันทึก, ข้อความผิดพลาด]
function save_uploads($pid, $field = 'files') {
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) return [0, null];
    $used = (int)q('SELECT COALESCE(SUM(file_size),0) s FROM files WHERE project_id=?', [$pid])->fetch()['s'];
    $incoming = 0; $list = [];
    foreach ($_FILES[$field]['name'] as $i => $name) {
        if ($name === '' || $_FILES[$field]['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        if ($_FILES[$field]['error'][$i] !== UPLOAD_ERR_OK) return [0, "อัปโหลด $name ไม่สำเร็จ (ไฟล์อาจใหญ่เกินที่ PHP อนุญาต)"];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXT, true)) return [0, "ไม่รองรับไฟล์ชนิด .$ext ($name)"];
        $incoming += $_FILES[$field]['size'][$i];
        $list[] = [$name, $_FILES[$field]['tmp_name'][$i], $_FILES[$field]['size'][$i], $ext];
    }
    if (!$list) return [0, null];
    if ($used + $incoming > MAX_PROJECT_BYTES) {
        return [0, 'ไฟล์รวมเกิน 10 MB (ใช้ไปแล้ว ' . fsize($used) . ' จะเพิ่มอีก ' . fsize($incoming) . ')'];
    }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
    $n = 0;
    foreach ($list as [$name, $tmp, $size, $ext]) {
        $stored = $pid . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        if (!move_uploaded_file($tmp, UPLOAD_DIR . $stored)) return [$n, "บันทึก $name ไม่สำเร็จ"];
        q('INSERT INTO files (project_id, file_name, stored_name, file_size, uploaded_at) VALUES (?,?,?,?,?)', [$pid, basename($name), $stored, $size, now()]);
        $n++;
    }
    return [$n, null];
}
