<?php
require 'config.php';
require_teacher();
$classes = q('SELECT * FROM classes ORDER BY class_name')->fetchAll();
$cid = (int)($_GET['class'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $n = 0;
    foreach ((array)($_POST['score'] ?? []) as $pid => $score) {
        $pid = (int)$pid;
        if ($score === '') { q('DELETE FROM grades WHERE project_id=?', [$pid]); continue; }
        if (!is_numeric($score) || $score < 0 || $score > 100) continue;
        q('DELETE FROM grades WHERE project_id=?', [$pid]);
        q('INSERT INTO grades (project_id, teacher_id, score, graded_at) VALUES (?,?,?,?)', [$pid, user()['id'], $score, now()]);
        $n++;
    }
    flash("บันทึกคะแนน $n โครงงานแล้ว");
    redirect('grades.php' . ($cid ? "?class=$cid" : ''));
}

$rows = q('SELECT p.project_id, p.title, p.category, p.status, c.class_name, g.score,
           (SELECT GROUP_CONCAT(s.full_name ORDER BY s.no_in_class SEPARATOR \', \') FROM project_members m JOIN students s ON s.student_id=m.student_id WHERE m.project_id=p.project_id) members
           FROM projects p JOIN classes c ON c.class_id=p.class_id LEFT JOIN grades g ON g.project_id=p.project_id'
         . ($cid ? ' WHERE p.class_id=?' : '') . ' ORDER BY c.class_name, p.title', $cid ? [$cid] : [])->fetchAll();

// ส่งออกเป็น CSV (เปิดใน Excel ได้)
if (!empty($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="grades.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ห้อง', 'ชื่อโครงงาน', 'ประเภท', 'สมาชิก', 'สถานะ', 'คะแนน']);
    foreach ($rows as $r) fputcsv($out, [$r['class_name'], $r['title'], $r['category'], $r['members'], STATUS[$r['status']][0], $r['score']]);
    exit;
}

$page_title = 'กรอกคะแนน';
$active = 'grades';
include 'includes/header.php';
?>
<div class="tabs">
  <a href="grades.php" class="<?= $cid ? '' : 'on' ?>">ทุกห้อง</a>
  <?php foreach ($classes as $c): ?><a href="?class=<?= $c['class_id'] ?>" class="<?= $cid == $c['class_id'] ? 'on' : '' ?>"><?= h($c['class_name']) ?></a><?php endforeach; ?>
</div>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="row" style="margin-bottom:10px"><h2 style="margin:0"><span class="i">✎</span>ตารางคะแนน (เต็ม 100)</h2>
    <a class="btn ghost sm" style="margin-left:auto" href="?export=1<?= $cid ? "&class=$cid" : '' ?>">ส่งออก Excel (CSV)</a>
    <button class="btn sm">บันทึกทั้งหมด</button></div>
  <div class="wrap"><table class="tbl">
    <tr><th>ห้อง</th><th>ชื่อโครงงาน</th><th>สมาชิก</th><th>สถานะ</th><th style="width:120px">คะแนน</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= h($r['class_name']) ?></td>
      <td><a href="project.php?id=<?= $r['project_id'] ?>"><?= h($r['title']) ?></a></td>
      <td><small><?= h($r['members']) ?></small></td>
      <td><?= status_badge($r['status']) ?></td>
      <td><input type="number" name="score[<?= $r['project_id'] ?>]" min="0" max="100" step="0.5" value="<?= h($r['score'] ?? '') ?>"></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">ยังไม่มีโครงงาน</td></tr><?php endif; ?>
  </table></div>
</form>
<?php include 'includes/footer.php'; ?>
