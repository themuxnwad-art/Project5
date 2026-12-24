<?php
require 'config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    $tid = (int)($_POST['teacher_id'] ?? 0);
    try {
        if ($a === 'add') {
            if (strlen($_POST['password'] ?? '') < 6) throw new Exception('รหัสผ่านอย่างน้อย 6 ตัวอักษร');
            q('INSERT INTO teachers (full_name, username, password, role) VALUES (?,?,?,?)',
              [trim($_POST['full_name']), trim($_POST['username']), password_hash($_POST['password'], PASSWORD_DEFAULT),
               $_POST['role'] === 'admin' ? 'admin' : 'teacher']);
            flash('เพิ่มอาจารย์แล้ว');
        } elseif ($a === 'password') {
            if (strlen($_POST['password'] ?? '') < 6) throw new Exception('รหัสผ่านอย่างน้อย 6 ตัวอักษร');
            q('UPDATE teachers SET password=? WHERE teacher_id=?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $tid]);
            flash('เปลี่ยนรหัสผ่านแล้ว');
        } elseif ($a === 'update') {
            if ($tid === user()['id'] && $_POST['role'] !== 'admin') throw new Exception('ไม่สามารถลดสิทธิ์ตัวเองได้');
            q('UPDATE teachers SET full_name=?, username=?, role=? WHERE teacher_id=?',
              [trim($_POST['full_name']), trim($_POST['username']), $_POST['role'] === 'admin' ? 'admin' : 'teacher', $tid]);
            if ($tid === user()['id']) $_SESSION['user']['name'] = trim($_POST['full_name']);
            flash('บันทึกแล้ว');
        } elseif ($a === 'delete') {
            if ($tid === user()['id']) throw new Exception('ไม่สามารถลบบัญชีตัวเองได้');
            q('UPDATE projects SET advisor_id=NULL WHERE advisor_id=?', [$tid]);
            q('DELETE FROM teachers WHERE teacher_id=?', [$tid]);
            flash('ลบบัญชีแล้ว');
        }
    } catch (PDOException $e) {
        flash('ชื่อผู้ใช้นี้มีอยู่แล้ว', 'err');
    } catch (Exception $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('teachers.php');
}

$rows = q('SELECT t.*, (SELECT COUNT(*) FROM projects p WHERE p.advisor_id=t.teacher_id) np FROM teachers t ORDER BY role, full_name')->fetchAll();
$page_title = 'จัดการอาจารย์';
$active = 'teachers';
include 'includes/header.php';
?>
<div class="grid g2">
  <div class="card" style="margin:0">
    <h2><span class="i">◉</span>บัญชีอาจารย์ (<?= count($rows) ?>)</h2>
    <?php foreach ($rows as $t): ?>
      <div class="list-item" style="flex-wrap:wrap">
        <form method="post" class="row" style="flex:1;min-width:260px"><?= csrf_field() ?>
          <input type="hidden" name="action" value="update"><input type="hidden" name="teacher_id" value="<?= $t['teacher_id'] ?>">
          <input type="text" name="full_name" value="<?= h($t['full_name']) ?>" style="flex:2;min-width:140px">
          <input type="text" name="username" value="<?= h($t['username']) ?>" style="flex:1;min-width:90px">
          <select name="role" style="width:auto"><option value="teacher">อาจารย์</option><option value="admin" <?= $t['role'] === 'admin' ? 'selected' : '' ?>>ผู้ดูแลระบบ</option></select>
          <button class="btn sm ghost">บันทึก</button>
        </form>
        <details style="width:100%"><summary style="cursor:pointer;font-size:13px;color:var(--priT)">เปลี่ยนรหัสผ่าน / ลบ · ที่ปรึกษา <?= (int)$t['np'] ?> โครงงาน</summary>
          <div class="row" style="margin-top:8px">
            <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="teacher_id" value="<?= $t['teacher_id'] ?>">
              <input type="password" name="password" placeholder="รหัสผ่านใหม่" style="width:180px" required><button class="btn sm">เปลี่ยน</button></form>
            <?php if ($t['teacher_id'] != user()['id']): ?>
            <form method="post" onsubmit="return confirm('ลบบัญชี <?= h($t['full_name']) ?>?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete">
              <input type="hidden" name="teacher_id" value="<?= $t['teacher_id'] ?>"><button class="btn sm bad">ลบบัญชี</button></form>
            <?php endif; ?>
          </div>
        </details>
      </div>
    <?php endforeach; ?>
  </div>
  <form method="post" class="card" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="add">
    <h2><span class="i">＋</span>เพิ่มอาจารย์</h2>
    <label class="f">ชื่อ-นามสกุล</label><input type="text" name="full_name" placeholder="ครูสมศรี ใจดี" required>
    <label class="f">ชื่อผู้ใช้ (ใช้ล็อกอิน)</label><input type="text" name="username" required>
    <label class="f">รหัสผ่าน</label><input type="password" name="password" minlength="6" required>
    <label class="f">สิทธิ์</label>
    <select name="role"><option value="teacher">อาจารย์ (ตรวจ/ให้คะแนน)</option><option value="admin">ผู้ดูแลระบบ (จัดการทุกอย่าง)</option></select>
    <button class="btn" style="margin-top:14px">เพิ่มบัญชี</button>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
