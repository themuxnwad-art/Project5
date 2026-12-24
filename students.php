<?php
require 'config.php';
require_admin();
$classes = q('SELECT * FROM classes ORDER BY class_name')->fetchAll();
$cid = (int)($_GET['class'] ?? ($classes[0]['class_id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    try {
        if ($a === 'add') {
            $sid = trim($_POST['student_id']); $name = trim($_POST['full_name']);
            if ($sid === '' || $name === '') throw new Exception('กรุณากรอกรหัสและชื่อ');
            $no = (int)($_POST['no_in_class'] ?: q('SELECT COALESCE(MAX(no_in_class),0)+1 n FROM students WHERE class_id=?', [$cid])->fetch()['n']);
            q('INSERT INTO students (student_id, no_in_class, full_name, class_id) VALUES (?,?,?,?)', [$sid, $no, $name, $cid]);
            flash("เพิ่ม $name แล้ว");
        } elseif ($a === 'update') {
            q('UPDATE students SET no_in_class=?, full_name=?, class_id=? WHERE student_id=?',
              [(int)$_POST['no_in_class'], trim($_POST['full_name']), (int)$_POST['class_id'], $_POST['student_id']]);
            flash('บันทึกการแก้ไขแล้ว');
        } elseif ($a === 'delete') {
            q('DELETE FROM students WHERE student_id=?', [$_POST['student_id']]);
            flash('ลบรายชื่อแล้ว');
        } elseif ($a === 'bulk') {
            // วางรายชื่อทีละบรรทัด: รหัส,ชื่อ-นามสกุล  (หรือคั่นด้วย Tab จาก Excel)
            $n = 0;
            $next = (int)q('SELECT COALESCE(MAX(no_in_class),0) n FROM students WHERE class_id=?', [$cid])->fetch()['n'];
            foreach (preg_split('/\r?\n/', $_POST['lines'] ?? '') as $line) {
                $parts = array_map('trim', preg_split('/[,\t]/', $line, 2));
                if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') continue;
                if (q('SELECT 1 FROM students WHERE student_id=?', [$parts[0]])->fetch()) continue;
                q('INSERT INTO students (student_id, no_in_class, full_name, class_id) VALUES (?,?,?,?)', [$parts[0], ++$next, $parts[1], $cid]);
                $n++;
            }
            flash("เพิ่มรายชื่อ $n คน");
        }
    } catch (PDOException $e) {
        flash('รหัสนักศึกษานี้มีอยู่แล้ว หรือข้อมูลไม่ถูกต้อง', 'err');
    } catch (Exception $e) {
        flash($e->getMessage(), 'err');
    }
    redirect("students.php?class=$cid");
}

$rows = q('SELECT s.*, (SELECT COUNT(*) FROM project_members m WHERE m.student_id=s.student_id) np FROM students s WHERE class_id=? ORDER BY no_in_class', [$cid])->fetchAll();
$page_title = 'รายชื่อนักศึกษา';
$active = 'students';
include 'includes/header.php';
?>
<div class="tabs">
  <?php foreach ($classes as $c): ?><a href="?class=<?= $c['class_id'] ?>" class="<?= $cid == $c['class_id'] ? 'on' : '' ?>"><?= h($c['class_name']) ?></a><?php endforeach; ?>
  <a href="settings.php">＋ เพิ่มห้อง</a>
</div>
<?php if ($cid): ?>
<div class="grid g2">
  <div class="card" style="margin:0">
    <h2><span class="i">☰</span>รายชื่อ (<?= count($rows) ?> คน)</h2>
    <div class="wrap"><table class="tbl">
      <tr><th style="width:70px">เลขที่</th><th>รหัส</th><th>ชื่อ-นามสกุล</th><th>ห้อง</th><th></th></tr>
      <?php foreach ($rows as $s): $fid = 'f' . h($s['student_id']); ?>
      <tr>
        <td><input form="<?= $fid ?>" type="number" name="no_in_class" value="<?= (int)$s['no_in_class'] ?>" style="padding:6px"></td>
        <td><small><?= h($s['student_id']) ?></small></td>
        <td><input form="<?= $fid ?>" type="text" name="full_name" value="<?= h($s['full_name']) ?>" style="padding:6px"></td>
        <td><select form="<?= $fid ?>" name="class_id" style="padding:6px">
          <?php foreach ($classes as $c): ?><option value="<?= $c['class_id'] ?>" <?= $c['class_id'] == $s['class_id'] ? 'selected' : '' ?>><?= h($c['class_name']) ?></option><?php endforeach; ?></select></td>
        <td style="white-space:nowrap">
          <form id="<?= $fid ?>" method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="update">
            <input type="hidden" name="student_id" value="<?= h($s['student_id']) ?>"><button class="btn sm ghost">บันทึก</button></form>
          <form method="post" style="display:inline" onsubmit="return confirm('ลบ <?= h($s['full_name']) ?>?<?= $s['np'] ? ' (มีโครงงานอยู่ ' . $s['np'] . ' โครงงาน)' : '' ?>')"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete"><input type="hidden" name="student_id" value="<?= h($s['student_id']) ?>"><button class="btn sm bad">ลบ</button></form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table></div>
  </div>
  <div>
    <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="add">
      <h2><span class="i">＋</span>เพิ่มนักศึกษา</h2>
      <label class="f">รหัสนักศึกษา</label><input type="text" name="student_id" required>
      <label class="f">ชื่อ-นามสกุล</label><input type="text" name="full_name" placeholder="นายสมชาย ใจดี" required>
      <label class="f">เลขที่ <small>(เว้นว่าง = ต่อท้าย)</small></label><input type="number" name="no_in_class">
      <button class="btn" style="margin-top:12px">เพิ่ม</button>
    </form>
    <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="bulk">
      <h2><span class="i">⇪</span>วางรายชื่อหลายคน</h2>
      <textarea name="lines" placeholder="67219100099,นายสมชาย ใจดี&#10;67219100100,นางสาวสมศรี มีสุข"></textarea>
      <div class="hint">บรรทัดละ 1 คน: รหัส,ชื่อ หรือคัดลอก 2 คอลัมน์จาก Excel มาวางได้เลย</div>
      <button class="btn" style="margin-top:10px">เพิ่มทั้งหมด</button>
    </form>
  </div>
</div>
<?php else: ?><div class="card empty">ยังไม่มีห้องเรียน · <a href="settings.php">เพิ่มห้อง</a></div><?php endif; ?>
<?php include 'includes/footer.php'; ?>
