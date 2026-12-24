<?php
require 'config.php';
require_teacher();
$page_title = 'ติดตามการส่งงาน';
$active = 'tracking';
$classes = q('SELECT * FROM classes ORDER BY class_name')->fetchAll();
$cid = (int)($_GET['class'] ?? ($classes[0]['class_id'] ?? 0));
$class = q('SELECT * FROM classes WHERE class_id=?', [$cid])->fetch();
$show = $_GET['show'] ?? 'all';

// นักศึกษาแต่ละคน + สถานะโครงงานล่าสุดที่เป็นสมาชิก
$rows = q('SELECT s.*, (SELECT p.status FROM project_members m JOIN projects p ON p.project_id=m.project_id
                         WHERE m.student_id=s.student_id ORDER BY p.created_at DESC LIMIT 1) status,
                       (SELECT p.project_id FROM project_members m JOIN projects p ON p.project_id=m.project_id
                         WHERE m.student_id=s.student_id ORDER BY p.created_at DESC LIMIT 1) pid,
                       (SELECT p.title FROM project_members m JOIN projects p ON p.project_id=m.project_id
                         WHERE m.student_id=s.student_id ORDER BY p.created_at DESC LIMIT 1) title
           FROM students s WHERE s.class_id=? ORDER BY s.no_in_class', [$cid])->fetchAll();
$sent = count(array_filter($rows, fn($r) => $r['status']));
$total = count($rows);
$list = array_filter($rows, fn($r) => $show === 'all' || ($show === 'no' ? !$r['status'] : (bool)$r['status']));
include 'includes/header.php';
?>
<div class="tabs">
  <?php foreach ($classes as $c): ?>
    <a href="?class=<?= $c['class_id'] ?>" class="<?= $c['class_id'] == $cid ? 'on' : '' ?>"><?= h($c['class_name']) ?></a>
  <?php endforeach; ?>
</div>
<?php if ($class): ?>
<div class="grid g3" style="margin-bottom:18px">
  <div class="card stat" style="margin:0"><div class="i c1">☰</div><div><small>นักศึกษาทั้งหมด</small><b><?= $total ?></b> คน</div></div>
  <div class="card stat" style="margin:0"><div class="i c3">✓</div><div><small>ส่งแล้ว</small><b><?= $sent ?></b> คน</div></div>
  <div class="card stat" style="margin:0"><div class="i c2">!</div><div><small>ยังไม่ส่ง</small><b><?= $total - $sent ?></b> คน</div></div>
</div>
<div class="card">
  <div class="row" style="margin-bottom:10px">
    <h2 style="margin:0"><span class="i">◎</span><?= h($class['class_name']) ?></h2>
    <small>กำหนดส่ง <?= thai_date($class['deadline']) ?><?= $class['is_locked'] ? ' · ล็อกการส่งแล้ว' : '' ?></small>
    <div class="tabs" style="margin:0 0 0 auto">
      <a href="?class=<?= $cid ?>&show=all" class="<?= $show === 'all' ? 'on' : '' ?>">ทั้งหมด</a>
      <a href="?class=<?= $cid ?>&show=no" class="<?= $show === 'no' ? 'on' : '' ?>">ยังไม่ส่ง</a>
      <a href="?class=<?= $cid ?>&show=yes" class="<?= $show === 'yes' ? 'on' : '' ?>">ส่งแล้ว</a>
    </div>
  </div>
  <div class="bar" style="margin-bottom:14px"><i style="width:<?= $total ? round($sent / $total * 100) : 0 ?>%"></i></div>
  <div class="wrap"><table class="tbl">
    <tr><th>เลขที่</th><th>รหัสนักศึกษา</th><th>ชื่อ-นามสกุล</th><th>โครงงาน</th><th>สถานะ</th></tr>
    <?php foreach ($list as $r): ?>
    <tr>
      <td><?= (int)$r['no_in_class'] ?></td>
      <td><?= h($r['student_id']) ?></td>
      <td><?= h($r['full_name']) ?></td>
      <td><?= $r['pid'] ? '<a href="project.php?id=' . $r['pid'] . '">' . h($r['title']) . '</a>' : '-' ?></td>
      <td><?= $r['status'] ? status_badge($r['status']) : '<span class="badge st-none">ยังไม่ส่ง</span>' ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <button class="btn ghost sm" style="margin-top:12px" onclick="window.print()">พิมพ์รายชื่อ</button>
</div>
<?php else: ?>
  <div class="card empty">ยังไม่มีห้องเรียน</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
