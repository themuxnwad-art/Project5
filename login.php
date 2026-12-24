<?php
require 'config.php';
if (user()) redirect('dashboard.php');

$mode = ($_GET['mode'] ?? 'student') === 'teacher' ? 'teacher' : 'student';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if ($mode === 'student') {
        // นักศึกษาเข้าด้วยรหัสนักศึกษา (ไม่ใช้รหัสผ่าน)
        $sid = trim($_POST['student_id'] ?? '');
        $s = q('SELECT s.*, c.class_name FROM students s JOIN classes c ON c.class_id=s.class_id WHERE s.student_id=?', [$sid])->fetch();
        if ($s) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['type' => 'student', 'id' => $s['student_id'], 'name' => $s['full_name'],
                                 'class_id' => (int)$s['class_id'], 'class_name' => $s['class_name']];
            redirect('dashboard.php');
        }
        $error = 'ไม่พบรหัสนักศึกษานี้ในรายชื่อ กรุณาติดต่ออาจารย์';
    } else {
        $t = q('SELECT * FROM teachers WHERE username=?', [trim($_POST['username'] ?? '')])->fetch();
        if ($t && password_verify($_POST['password'] ?? '', $t['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['type' => 'teacher', 'id' => (int)$t['teacher_id'], 'name' => $t['full_name'], 'role' => $t['role']];
            redirect('dashboard.php');
        }
        $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}
?><!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>เข้าสู่ระบบ · ระบบจัดเก็บไฟล์โครงงาน</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="login">
  <section class="art">
    <div class="row"><div class="chip">&lt;/&gt;</div><span><?= h(setting('school')) ?></span></div>
    <h1>ระบบจัดเก็บไฟล์โครงงาน</h1>
    <div style="font-family:monospace;opacity:.85">// <?= h(setting('department')) ?></div>
    <p>ส่งโครงงาน ติดตามสถานะการอนุมัติ และรับผลคะแนนจากอาจารย์ได้ในที่เดียว</p>
    <div class="term">
      <div class="t"><i style="background:#ef4444"></i><i style="background:#f59e0b"></i><i style="background:#22c55e"></i> project — bash</div>
      <div class="b"><span>$</span> submit report.pdf<br><span>✓</span> uploaded 2.4 MB</div>
    </div>
  </section>
  <section class="form">
    <div class="box">
      <h2>เข้าสู่ระบบ</h2>
      <small>ยินดีต้อนรับ เลือกประเภทผู้ใช้เพื่อเข้าสู่ระบบ</small>
      <div class="seg">
        <a href="?mode=student" class="<?= $mode === 'student' ? 'on' : '' ?>">นักศึกษา</a>
        <a href="?mode=teacher" class="<?= $mode === 'teacher' ? 'on' : '' ?>">อาจารย์ / ผู้ดูแล</a>
      </div>
      <?php if ($error): ?><div class="flash err"><?= h($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <?php if ($mode === 'student'): ?>
          <label class="f">รหัสนักศึกษา</label>
          <input type="text" name="student_id" inputmode="numeric" placeholder="เช่น 67219100001" required autofocus value="<?= h($_POST['student_id'] ?? '') ?>">
          <div class="hint">ใช้รหัสนักศึกษา 11 หลัก ไม่ต้องใช้รหัสผ่าน</div>
        <?php else: ?>
          <label class="f">ชื่อผู้ใช้</label>
          <input type="text" name="username" required autofocus value="<?= h($_POST['username'] ?? '') ?>">
          <label class="f">รหัสผ่าน</label>
          <input type="password" name="password" required>
        <?php endif; ?>
        <button class="btn" type="submit">เข้าสู่ระบบ</button>
      </form>
    </div>
  </section>
</div>
</body>
</html>
