<?php
require 'config.php';
require_login();
$page_title = 'โครงงานทั้งหมด';
$active = 'projects';

$classes = q('SELECT * FROM classes ORDER BY class_name')->fetchAll();
$cid = (int)($_GET['class'] ?? 0);
$st  = $_GET['status'] ?? '';
$kw  = trim($_GET['q'] ?? '');
$cat = trim($_GET['cat'] ?? '');

$where = []; $args = [];
if ($cid)                      { $where[] = 'p.class_id=?'; $args[] = $cid; }
if (isset(STATUS[$st]))        { $where[] = 'p.status=?';   $args[] = $st; }
if ($cat !== '')               { $where[] = 'p.category=?'; $args[] = $cat; }
if ($kw !== '')                { $where[] = '(p.title LIKE ? OR s.full_name LIKE ?)'; $args[] = "%$kw%"; $args[] = "%$kw%"; }
$sql = 'SELECT p.*, c.class_name, s.full_name submitter, t.full_name advisor,
        (SELECT COUNT(*) FROM project_members m WHERE m.project_id=p.project_id) nmem
        FROM projects p JOIN classes c ON c.class_id=p.class_id
        JOIN students s ON s.student_id=p.submitted_by
        LEFT JOIN teachers t ON t.teacher_id=p.advisor_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.created_at DESC';
$rows = q($sql, $args)->fetchAll();
include 'includes/header.php';
?>
<div class="card">
  <form class="row" method="get" style="margin-bottom:14px">
    <select name="class" style="width:auto"><option value="">ทุกห้อง</option>
      <?php foreach ($classes as $c): ?><option value="<?= $c['class_id'] ?>" <?= $cid == $c['class_id'] ? 'selected' : '' ?>><?= h($c['class_name']) ?></option><?php endforeach; ?>
    </select>
    <select name="cat" style="width:auto"><option value="">ทุกประเภท</option>
      <?php foreach (all_categories() as $c): ?><option <?= $cat === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?>
    </select>
    <select name="status" style="width:auto"><option value="">ทุกสถานะ</option>
      <?php foreach (STATUS as $k => [$t]): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
    </select>
    <input type="text" name="q" value="<?= h($kw) ?>" placeholder="ค้นหาชื่อโครงงาน / ชื่อนักศึกษา" style="flex:1;min-width:200px">
    <button class="btn">ค้นหา</button>
  </form>
  <small>พบ <?= count($rows) ?> โครงงาน</small>
  <div class="wrap"><table class="tbl" style="margin-top:8px">
    <tr><th>ชื่อโครงงาน</th><th>ประเภท</th><th>ห้อง</th><th>ผู้ส่ง</th><th>สมาชิก</th><th>ครูที่ปรึกษา</th><th>ส่งเมื่อ</th><th>สถานะ</th><th></th></tr>
    <?php foreach ($rows as $p): ?>
    <tr>
      <td><b><?= h($p['title']) ?></b></td>
      <td><?= h($p['category'] ?: '-') ?></td>
      <td><?= h($p['class_name']) ?></td>
      <td><?= h($p['submitter']) ?></td>
      <td><?= (int)$p['nmem'] ?> คน</td>
      <td><?= h($p['advisor'] ?? '-') ?></td>
      <td><?= thai_date($p['created_at']) ?></td>
      <td><?= status_badge($p['status']) ?></td>
      <td><a class="btn sm ghost" href="project.php?id=<?= $p['project_id'] ?>">เปิด</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="9" class="empty">ไม่พบโครงงาน</td></tr><?php endif; ?>
  </table></div>
</div>
<?php include 'includes/footer.php'; ?>
