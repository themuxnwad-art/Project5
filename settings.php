<?php
require 'config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    if ($a === 'general') {
        foreach (['school', 'department', 'year'] as $k) {
            q('DELETE FROM settings WHERE skey=?', [$k]);
            q('INSERT INTO settings (skey, svalue) VALUES (?,?)', [$k, trim($_POST[$k] ?? '')]);
        }
        flash('บันทึกการตั้งค่าแล้ว');
    } elseif ($a === 'class_add' && trim($_POST['class_name'] ?? '') !== '') {
        q('INSERT INTO classes (class_name, deadline, is_locked) VALUES (?,?,0)', [trim($_POST['class_name']), $_POST['deadline'] ?: null]);
        flash('เพิ่มห้องแล้ว');
    } elseif ($a === 'class_update') {
        q('UPDATE classes SET class_name=?, deadline=?, is_locked=? WHERE class_id=?',
          [trim($_POST['class_name']), $_POST['deadline'] ?: null, !empty($_POST['is_locked']) ? 1 : 0, (int)$_POST['class_id']]);
        flash('บันทึกห้องแล้ว');
    } elseif ($a === 'class_delete') {
        $cid = (int)$_POST['class_id'];
        $used = q('SELECT (SELECT COUNT(*) FROM students WHERE class_id=?) + (SELECT COUNT(*) FROM projects WHERE class_id=?) n', [$cid, $cid])->fetch()['n'];
        if ($used) flash('ลบไม่ได้: ยังมีนักศึกษาหรือโครงงานในห้องนี้', 'err');
        else { q('DELETE FROM classes WHERE class_id=?', [$cid]); flash('ลบห้องแล้ว'); }
    }
    redirect('settings.php');
}

$classes = q('SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id=c.class_id) n FROM classes c ORDER BY class_name')->fetchAll();
$page_title = 'ตั้งค่าระบบ';
$active = 'settings';
include 'includes/header.php';
?>
<div class="grid g2">
  <div class="card" style="margin:0">
    <h2><span class="i">⌂</span>ห้องเรียน · กำหนดส่ง · ล็อกการส่ง</h2>
    <?php foreach ($classes as $c): ?>
      <form method="post" class="list-item" style="flex-wrap:wrap"><?= csrf_field() ?>
        <input type="hidden" name="action" value="class_update"><input type="hidden" name="class_id" value="<?= $c['class_id'] ?>">
        <input type="text" name="class_name" value="<?= h($c['class_name']) ?>" style="width:120px">
        <input type="date" name="deadline" value="<?= h($c['deadline']) ?>" style="width:160px" title="กำหนดส่ง">
        <label style="display:flex;gap:5px;font-size:14px"><input type="checkbox" name="is_locked" value="1" <?= $c['is_locked'] ? 'checked' : '' ?>> ล็อกการส่ง</label>
        <small><?= (int)$c['n'] ?> คน</small>
        <button class="btn sm" style="margin-left:auto">บันทึก</button>
        <button class="btn sm bad" name="action" value="class_delete" onclick="return confirm('ลบห้องนี้?')">ลบ</button>
      </form>
    <?php endforeach; ?>
    <form method="post" class="row" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="action" value="class_add">
      <input type="text" name="class_name" placeholder="ชื่อห้อง เช่น พท.3/3" style="flex:1" required>
      <input type="date" name="deadline" style="width:160px">
      <button class="btn sm">＋ เพิ่มห้อง</button></form>
    <div class="hint">เลยกำหนดส่งหรือกดล็อกแล้ว นักศึกษาจะส่งงานใหม่ไม่ได้ (ยกเว้นงานที่ถูกส่งกลับแก้ไข)</div>
  </div>
  <form method="post" class="card" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="general">
    <h2><span class="i">⚙</span>ข้อมูลทั่วไป</h2>
    <label class="f">ชื่อสถานศึกษา</label><input type="text" name="school" value="<?= h(setting('school')) ?>">
    <label class="f">แผนก</label><input type="text" name="department" value="<?= h(setting('department')) ?>">
    <label class="f">ปีการศึกษา</label><input type="text" name="year" value="<?= h(setting('year')) ?>">
    <button class="btn" style="margin-top:14px">บันทึก</button>
    <div class="hint" style="margin-top:14px"><b>สำรองข้อมูล:</b> phpMyAdmin → เลือกฐานข้อมูล project_storage → แท็บ Export → Go และคัดลอกโฟลเดอร์ uploads/ เก็บไว้ด้วย</div>
  </form>
</div>
<?php include 'includes/footer.php'; ?>
