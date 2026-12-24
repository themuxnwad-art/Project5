<?php
require 'config.php';
require_teacher();
$page_title = 'คิวตรวจโครงงาน';
$active = 'review_queue';
$mine_only = !empty($_GET['mine']);
$sql = "SELECT p.*, c.class_name, s.full_name submitter, t.full_name advisor,
        (SELECT COUNT(*) FROM files f WHERE f.project_id=p.project_id) nfiles
        FROM projects p JOIN classes c ON c.class_id=p.class_id
        JOIN students s ON s.student_id=p.submitted_by
        LEFT JOIN teachers t ON t.teacher_id=p.advisor_id
        WHERE p.status='pending'" . ($mine_only ? ' AND p.advisor_id=?' : '') . ' ORDER BY p.created_at';
$rows = q($sql, $mine_only ? [user()['id']] : [])->fetchAll();
include 'includes/header.php';
?>
<div class="tabs">
  <a href="review_queue.php" class="<?= $mine_only ? '' : 'on' ?>">รอตรวจทั้งหมด</a>
  <a href="review_queue.php?mine=1" class="<?= $mine_only ? 'on' : '' ?>">เฉพาะที่ฉันเป็นที่ปรึกษา</a>
</div>
<div class="card">
  <h2><span class="i">✓</span>รอตรวจ <?= count($rows) ?> โครงงาน
    <?php if ($rows): ?><a class="btn sm" style="margin-left:auto" href="project.php?id=<?= $rows[0]['project_id'] ?>">เริ่มตรวจจากงานแรก →</a><?php endif; ?></h2>
  <?php if (!$rows): ?><div class="empty">ไม่มีโครงงานรอตรวจ 🎉</div><?php endif; ?>
  <?php foreach ($rows as $i => $p): ?>
    <div class="list-item">
      <b style="width:26px;color:var(--pri)"><?= $i + 1 ?></b>
      <div class="grow"><b><?= h($p['title']) ?></b>
        <small><?= h($p['class_name']) ?> · <?= h($p['submitter']) ?> · <?= (int)$p['nfiles'] ?> ไฟล์ · ที่ปรึกษา <?= h($p['advisor'] ?? '-') ?> · <?= thai_date($p['created_at']) ?></small></div>
      <a class="btn sm" href="project.php?id=<?= $p['project_id'] ?>">ตรวจ</a>
    </div>
  <?php endforeach; ?>
</div>
<?php include 'includes/footer.php'; ?>
