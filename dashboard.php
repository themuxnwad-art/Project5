<?php
require 'config.php';
require_login();
$page_title = 'หน้าหลัก';
$active = 'dashboard';
$u = user();

if (is_student()) {
    $mine = q('SELECT p.* FROM projects p JOIN project_members m ON m.project_id=p.project_id WHERE m.student_id=? ORDER BY p.created_at DESC', [$u['id']])->fetchAll();
    $class = q('SELECT * FROM classes WHERE class_id=?', [$u['class_id']])->fetch();
    $count = fn($s) => count(array_filter($mine, fn($p) => $p['status'] === $s));
    $stats = [
        ['▤', 'c1', 'โครงงานที่ส่ง', count($mine), 'โครงงาน'],
        ['⏳', 'c2', 'รอตรวจ', $count('pending'), 'โครงงาน'],
        ['✓', 'c3', 'อนุมัติแล้ว', $count('approved'), 'โครงงาน'],
        ['↺', 'c4', 'ต้องแก้ไข', $count('revise'), 'โครงงาน'],
    ];
} else {
    $all = q('SELECT status, COUNT(*) c FROM projects GROUP BY status')->fetchAll();
    $by = array_column($all, 'c', 'status');
    $total = array_sum($by);
    $files = q('SELECT COUNT(*) n, COALESCE(SUM(file_size),0) s FROM files')->fetch();
    $stats = [
        ['▤', 'c1', 'โครงงานทั้งหมด', $total, 'โครงงาน'],
        ['⏳', 'c2', 'รอตรวจ', $by['pending'] ?? 0, 'โครงงาน'],
        ['✓', 'c3', 'อนุมัติแล้ว', $by['approved'] ?? 0, 'โครงงาน'],
        ['▣', 'c4', 'ไฟล์ทั้งหมด', $files['n'], 'ไฟล์ · ' . fsize($files['s'])],
    ];
    $todo = q("SELECT p.*, c.class_name FROM projects p JOIN classes c ON c.class_id=p.class_id WHERE p.status='pending' ORDER BY p.created_at LIMIT 6")->fetchAll();
    $recent = q('SELECT p.project_id, p.title, p.created_at, s.full_name FROM projects p JOIN students s ON s.student_id=p.submitted_by ORDER BY p.created_at DESC LIMIT 6')->fetchAll();
}
include 'includes/header.php';
?>
<section class="hero">
  <span class="badge" style="background:rgba(255,255,255,.2);color:#fff"><?= is_student() ? 'นักศึกษา' : (is_admin() ? 'ผู้ดูแลระบบ' : 'อาจารย์') ?></span>
  <h2>สวัสดี, <?= h(preg_replace('/^(นาย|นางสาว|นาง)/u', '', $u['name'])) ?></h2>
  <?php if (is_student()): ?>
    <p>ส่งโครงงานและติดตามผลการตรวจได้ที่นี่
      <?php if ($class && $class['deadline']): ?> · กำหนดส่ง <b><?= thai_date($class['deadline']) ?></b><?php endif; ?>
      <?php if (class_closed($class)): ?> · <b>ปิดรับงานแล้ว</b><?php endif; ?></p>
    <div class="row">
      <a class="btn" href="submit.php">＋ ส่งโครงงานใหม่</a>
      <a class="btn ghost" href="projects.php">ดูโครงงานทั้งหมด</a>
    </div>
  <?php else: ?>
    <p>ตรวจสอบโครงงานที่รอคุณ ให้ความเห็น และอนุมัติได้ทันที พร้อมรายงานสรุป</p>
    <div class="row">
      <a class="btn" href="review_queue.php">✓ ไปที่คิวตรวจ</a>
      <a class="btn ghost" href="tracking.php">ติดตามการส่งงาน</a>
    </div>
  <?php endif; ?>
</section>

<div class="grid g4" style="margin-bottom:18px">
  <?php foreach ($stats as [$ic, $c, $label, $n, $unit]): ?>
    <div class="card stat" style="margin:0"><div class="i <?= $c ?>"><?= $ic ?></div>
      <div><small><?= h($label) ?></small><b><?= (int)$n ?></b> <small style="display:inline"><?= h($unit) ?></small></div></div>
  <?php endforeach; ?>
</div>

<?php if (is_student()): ?>
  <div class="card">
    <h2><span class="i">▤</span>สถานะโครงงานที่ส่ง</h2>
    <?php if (!$mine): ?>
      <div class="empty">ยังไม่มีโครงงาน · <a href="submit.php">ส่งโครงงานแรก</a></div>
    <?php else: foreach ($mine as $p): ?>
      <a class="list-item" href="project.php?id=<?= $p['project_id'] ?>" style="color:inherit;text-decoration:none">
        <div class="grow"><b><?= h($p['title']) ?></b><small>ส่งเมื่อ <?= thai_date($p['created_at']) ?></small></div>
        <?= status_badge($p['status']) ?>
      </a>
    <?php endforeach; endif; ?>
  </div>
<?php else: ?>
  <div class="grid g2">
    <div class="card">
      <h2><span class="i">✓</span>งานที่ต้องทำ</h2>
      <?php if (!$todo): ?><div class="empty">ไม่มีโครงงานรอตรวจ 🎉</div><?php endif; ?>
      <?php foreach ($todo as $p): ?>
        <a class="list-item" href="project.php?id=<?= $p['project_id'] ?>" style="color:inherit;text-decoration:none">
          <div class="grow"><b><?= h($p['title']) ?></b><small><?= h($p['class_name']) ?> · <?= thai_date($p['created_at']) ?></small></div>
          <?= status_badge($p['status']) ?>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="card">
      <h2><span class="i">◷</span>กิจกรรมล่าสุด</h2>
      <?php if (!$recent): ?><div class="empty">ยังไม่มีการส่งงาน</div><?php endif; ?>
      <?php foreach ($recent as $r): ?>
        <div style="margin-bottom:12px"><b><?= h($r['full_name']) ?></b> ส่งโครงงาน
          “<a href="project.php?id=<?= $r['project_id'] ?>"><?= h($r['title']) ?></a>”<br><small><?= thai_date($r['created_at']) ?></small></div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
