<?php
require 'config.php';
require_teacher();
$page_title = 'รายงานและสถิติ';
$active = 'reports';

$byStatus = array_column(q('SELECT status, COUNT(*) c FROM projects GROUP BY status')->fetchAll(), 'c', 'status');
$total = array_sum($byStatus);
$perClass = q('SELECT c.class_id, c.class_name,
               (SELECT COUNT(*) FROM students s WHERE s.class_id=c.class_id) nstu,
               (SELECT COUNT(DISTINCT m.student_id) FROM project_members m JOIN students s ON s.student_id=m.student_id WHERE s.class_id=c.class_id) nsent,
               (SELECT COUNT(*) FROM projects p WHERE p.class_id=c.class_id) nproj,
               (SELECT COUNT(*) FROM projects p WHERE p.class_id=c.class_id AND p.status=\'approved\') nok,
               (SELECT AVG(g.score) FROM grades g JOIN projects p ON p.project_id=g.project_id WHERE p.class_id=c.class_id) avg
               FROM classes c ORDER BY c.class_name')->fetchAll();
$perAdvisor = q('SELECT t.full_name, COUNT(p.project_id) n,
                 SUM(CASE WHEN p.status=\'pending\' THEN 1 ELSE 0 END) np
                 FROM teachers t LEFT JOIN projects p ON p.advisor_id=t.teacher_id GROUP BY t.teacher_id, t.full_name ORDER BY n DESC')->fetchAll();
$perCat = q("SELECT COALESCE(NULLIF(category,''),'ไม่ระบุ') cat, COUNT(*) n, SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) nok FROM projects GROUP BY COALESCE(NULLIF(category,''),'ไม่ระบุ') ORDER BY n DESC")->fetchAll();
$storage = q('SELECT COUNT(*) n, COALESCE(SUM(file_size),0) s FROM files')->fetch();
include 'includes/header.php';
?>
<div class="grid g4" style="margin-bottom:18px">
  <?php foreach (STATUS as $k => [$label, $cls]): $n = (int)($byStatus[$k] ?? 0); ?>
    <div class="card" style="margin:0"><span class="badge <?= $cls ?>"><?= $label ?></span>
      <div style="font-size:28px;font-weight:700;margin-top:6px"><?= $n ?></div>
      <div class="bar"><i style="width:<?= $total ? round($n / $total * 100) : 0 ?>%"></i></div></div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2><span class="i">▥</span>สรุปรายห้อง</h2>
  <div class="wrap"><table class="tbl">
    <tr><th>ห้อง</th><th>นักศึกษา</th><th>ส่งแล้ว</th><th>ความคืบหน้า</th><th>โครงงาน</th><th>อนุมัติ</th><th>คะแนนเฉลี่ย</th></tr>
    <?php foreach ($perClass as $c): $pct = $c['nstu'] ? round($c['nsent'] / $c['nstu'] * 100) : 0; ?>
    <tr>
      <td><b><?= h($c['class_name']) ?></b></td>
      <td><?= (int)$c['nstu'] ?> คน</td>
      <td><?= (int)$c['nsent'] ?> คน</td>
      <td style="min-width:140px"><div class="bar"><i style="width:<?= $pct ?>%"></i></div><small><?= $pct ?>%</small></td>
      <td><?= (int)$c['nproj'] ?></td>
      <td><?= (int)$c['nok'] ?></td>
      <td><?= $c['avg'] !== null ? number_format($c['avg'], 1) : '-' ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>

<div class="card">
  <h2><span class="i">▦</span>แยกตามประเภทโครงงาน</h2>
  <?php if (!$perCat): ?><div class="empty">ยังไม่มีโครงงาน</div><?php endif; ?>
  <?php $mx = max(array_column($perCat, 'n') ?: [1]); foreach ($perCat as $c): ?>
    <div style="margin-bottom:10px"><div class="row"><b><?= h($c['cat']) ?></b><small style="margin-left:auto"><?= (int)$c['n'] ?> โครงงาน · อนุมัติ <?= (int)$c['nok'] ?></small></div>
      <div class="bar"><i style="width:<?= round($c['n'] / $mx * 100) ?>%"></i></div></div>
  <?php endforeach; ?>
</div>

<div class="grid g2">
  <div class="card" style="margin:0">
    <h2><span class="i">◉</span>ภาระงานครูที่ปรึกษา</h2>
    <table class="tbl"><tr><th>ครู</th><th>โครงงาน</th><th>รอตรวจ</th></tr>
      <?php foreach ($perAdvisor as $a): ?><tr><td><?= h($a['full_name']) ?></td><td><?= (int)$a['n'] ?></td><td><?= (int)$a['np'] ?></td></tr><?php endforeach; ?>
    </table>
  </div>
  <div class="card" style="margin:0">
    <h2><span class="i">▣</span>พื้นที่จัดเก็บ</h2>
    <p style="font-size:26px;font-weight:700;margin:0"><?= fsize($storage['s']) ?></p>
    <small><?= (int)$storage['n'] ?> ไฟล์ · โฟลเดอร์ uploads/</small>
    <p><button class="btn ghost sm" onclick="window.print()">พิมพ์รายงาน</button></p>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
