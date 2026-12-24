<?php
require 'config.php';
require_login();
$pid = (int)($_GET['id'] ?? 0);
$p = q('SELECT p.*, c.class_name, c.deadline, c.is_locked, t.full_name advisor, s.full_name submitter
        FROM projects p JOIN classes c ON c.class_id=p.class_id
        JOIN students s ON s.student_id=p.submitted_by
        LEFT JOIN teachers t ON t.teacher_id=p.advisor_id WHERE p.project_id=?', [$pid])->fetch();
if (!$p || !can_view_project($pid)) { flash('ไม่พบโครงงาน หรือคุณไม่มีสิทธิ์ดู', 'err'); redirect('dashboard.php'); }

$u = user();
// นักศึกษาแก้ไข/เพิ่มไฟล์ได้เมื่อยังไม่อนุมัติ และห้องยังไม่ปิดรับ (ยกเว้นถูกส่งกลับแก้ไข)
$is_member = is_student() && (bool)q('SELECT 1 FROM project_members WHERE project_id=? AND student_id=?', [$pid, $u['id']])->fetch();
$student_can_edit = $is_member && $p['status'] !== 'approved' && ($p['status'] === 'revise' || !class_closed($p));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['action'] ?? '';
    $back = 'project.php?id=' . $pid;

    if ($a === 'comment' && trim($_POST['message'] ?? '') !== '') {
        q('INSERT INTO comments (project_id, author_name, author_role, message, created_at) VALUES (?,?,?,?,?)',
          [$pid, $u['name'], $u['type'], trim($_POST['message']), now()]);
        flash('ส่งความคิดเห็นแล้ว');
    }
    elseif ($a === 'upload' && $student_can_edit) {
        [$n, $err] = save_uploads($pid);
        if ($err) flash($err, 'err');
        elseif ($n) {
            q('UPDATE projects SET status=?, updated_at=? WHERE project_id=?', ['pending', now(), $pid]);
            flash("เพิ่ม $n ไฟล์แล้ว สถานะกลับเป็น “รอตรวจ”");
        }
    }
    elseif ($a === 'delete_file' && ($student_can_edit || is_admin())) {
        $f = q('SELECT * FROM files WHERE file_id=? AND project_id=?', [(int)$_POST['file_id'], $pid])->fetch();
        if ($f) {
            @unlink(UPLOAD_DIR . $f['stored_name']);
            q('DELETE FROM files WHERE file_id=?', [$f['file_id']]);
            flash('ลบไฟล์ ' . $f['file_name'] . ' แล้ว');
        }
    }
    elseif ($a === 'edit' && $student_can_edit) {
        $title = trim($_POST['title'] ?? '');
        if ($title !== '') {
            q('UPDATE projects SET title=?, abstract=?, category=?, updated_at=? WHERE project_id=?', [$title, trim($_POST['abstract'] ?? ''), mb_substr(trim($_POST['category'] ?? ''), 0, 60), now(), $pid]);
            flash('บันทึกการแก้ไขแล้ว');
        }
    }
    elseif ($a === 'review' && is_teacher() && in_array($_POST['status'] ?? '', ['approved', 'revise', 'rejected'], true)) {
        $note = trim($_POST['note'] ?? '');
        q('UPDATE projects SET status=?, updated_at=? WHERE project_id=?', [$_POST['status'], now(), $pid]);
        q('INSERT INTO reviews (project_id, teacher_id, status, note, reviewed_at) VALUES (?,?,?,?,?)', [$pid, $u['id'], $_POST['status'], $note, now()]);
        if ($note !== '') q('INSERT INTO comments (project_id, author_name, author_role, message, created_at) VALUES (?,?,?,?,?)', [$pid, $u['name'], 'teacher', $note, now()]);
        flash('บันทึกผลการตรวจ: ' . STATUS[$_POST['status']][0]);
        // ไปโครงงานถัดไปที่รอตรวจ
        if (!empty($_POST['next'])) {
            $nx = q("SELECT project_id FROM projects WHERE status='pending' ORDER BY created_at LIMIT 1")->fetch();
            if ($nx) $back = 'project.php?id=' . $nx['project_id'];
            else { flash('ตรวจครบทุกโครงงานแล้ว 🎉'); $back = 'review_queue.php'; }
        }
    }
    elseif ($a === 'grade' && is_teacher()) {
        $score = $_POST['score'] ?? '';
        if ($score === '') q('DELETE FROM grades WHERE project_id=?', [$pid]);
        elseif (is_numeric($score) && $score >= 0 && $score <= 100) {
            q('DELETE FROM grades WHERE project_id=?', [$pid]);
            q('INSERT INTO grades (project_id, teacher_id, score, graded_at) VALUES (?,?,?,?)', [$pid, $u['id'], $score, now()]);
            flash('บันทึกคะแนนแล้ว');
        } else flash('คะแนนต้องอยู่ระหว่าง 0–100', 'err');
    }
    elseif ($a === 'delete_project' && is_admin()) {
        foreach (q('SELECT stored_name FROM files WHERE project_id=?', [$pid])->fetchAll() as $f) @unlink(UPLOAD_DIR . $f['stored_name']);
        q('DELETE FROM projects WHERE project_id=?', [$pid]);
        flash('ลบโครงงานแล้ว');
        redirect('projects.php');
    }
    redirect($back);
}

$files    = q('SELECT * FROM files WHERE project_id=? ORDER BY uploaded_at', [$pid])->fetchAll();
$members  = q('SELECT s.* FROM project_members m JOIN students s ON s.student_id=m.student_id WHERE m.project_id=? ORDER BY s.no_in_class', [$pid])->fetchAll();
$comments = q('SELECT * FROM comments WHERE project_id=? ORDER BY created_at', [$pid])->fetchAll();
$reviews  = q('SELECT r.*, t.full_name FROM reviews r JOIN teachers t ON t.teacher_id=r.teacher_id WHERE r.project_id=? ORDER BY r.reviewed_at DESC', [$pid])->fetchAll();
$grade    = q('SELECT * FROM grades WHERE project_id=?', [$pid])->fetch();
$used     = array_sum(array_column($files, 'file_size'));

$page_title = 'รายละเอียดโครงงาน';
$active = 'projects';
include 'includes/header.php';
?>
<div class="grid g2">
  <div>
    <div class="card">
      <div class="row" style="align-items:flex-start">
        <div style="flex:1"><h2 style="font-size:21px;margin-bottom:4px"><?= h($p['title']) ?></h2>
          <small><?php if ($p['category']): ?><span class="badge" style="background:var(--soft2);color:var(--priT)"><?= h($p['category']) ?></span> · <?php endif; ?><?= h($p['class_name']) ?> · ส่งโดย <?= h($p['submitter']) ?> · <?= thai_date($p['created_at']) ?></small></div>
        <?= status_badge($p['status']) ?>
      </div>
      <p style="white-space:pre-line;margin:14px 0 0"><?= $p['abstract'] !== '' && $p['abstract'] !== null ? h($p['abstract']) : '<small>ไม่มีบทคัดย่อ</small>' ?></p>
      <p><small>ครูที่ปรึกษา:</small> <?= h($p['advisor'] ?? '-') ?>
        <?php if ($grade): ?> · <small>คะแนน:</small> <b><?= h($grade['score']) ?></b>/100<?php endif; ?></p>
      <?php if ($student_can_edit): ?>
        <details><summary style="cursor:pointer;color:var(--priT)">แก้ไขชื่อ / บทคัดย่อ</summary>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="edit">
            <label class="f">ชื่อโครงงาน</label><input type="text" name="title" value="<?= h($p['title']) ?>" required>
            <label class="f">ประเภทโครงงาน</label><input type="text" name="category" list="catDL" maxlength="60" value="<?= h($p['category']) ?>"><?= category_datalist() ?>
            <label class="f">บทคัดย่อ</label><textarea name="abstract"><?= h($p['abstract']) ?></textarea>
            <button class="btn sm" style="margin-top:10px">บันทึก</button></form>
        </details>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2><span class="i">▣</span>ไฟล์โครงงาน <small style="margin-left:auto;font-weight:400"><?= fsize($used) ?> / 10 MB</small></h2>
      <div class="bar" style="margin-bottom:12px"><i style="width:<?= min(100, round($used / MAX_PROJECT_BYTES * 100)) ?>%"></i></div>
      <?php if (!$files): ?><div class="empty">ยังไม่มีไฟล์</div><?php endif; ?>
      <?php foreach ($files as $f): ?>
        <div class="list-item">
          <div class="grow"><b><?= h($f['file_name']) ?></b><small><?= fsize($f['file_size']) ?> · <?= thai_date($f['uploaded_at']) ?></small></div>
          <a class="btn sm ghost" href="download.php?id=<?= $f['file_id'] ?>">ดาวน์โหลด</a>
          <?php if (strtolower(pathinfo($f['file_name'], PATHINFO_EXTENSION)) === 'pdf' || preg_match('/\.(jpe?g|png|gif)$/i', $f['file_name'])): ?>
            <a class="btn sm ghost" href="download.php?id=<?= $f['file_id'] ?>&view=1" target="_blank">ดู</a>
          <?php endif; ?>
          <?php if ($student_can_edit || is_admin()): ?>
            <form method="post" onsubmit="return confirm('ลบไฟล์นี้?')"><?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_file"><input type="hidden" name="file_id" value="<?= $f['file_id'] ?>">
              <button class="btn sm bad">ลบ</button></form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if ($student_can_edit): ?>
        <form method="post" enctype="multipart/form-data" class="drop" style="margin-top:12px"><?= csrf_field() ?>
          <input type="hidden" name="action" value="upload">
          <input type="file" name="files[]" multiple required>
          <button class="btn sm">อัปโหลดเพิ่ม</button>
          <div class="hint">อัปโหลดไฟล์แก้ไขแล้ว สถานะจะกลับเป็น “รอตรวจ”</div>
        </form>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2><span class="i">✉</span>ความคิดเห็น</h2>
      <?php if (!$comments): ?><div class="empty">ยังไม่มีความคิดเห็น</div><?php endif; ?>
      <?php foreach ($comments as $c): ?>
        <div class="comment <?= $c['author_role'] === 'teacher' ? 't' : '' ?>">
          <b><?= h($c['author_name']) ?></b> <small><?= $c['author_role'] === 'teacher' ? 'อาจารย์' : 'นักศึกษา' ?> · <?= thai_date($c['created_at']) ?></small>
          <div style="white-space:pre-line"><?= h($c['message']) ?></div>
        </div>
      <?php endforeach; ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="comment">
        <textarea name="message" placeholder="พิมพ์ความคิดเห็น / คำถาม" required style="min-height:70px"></textarea>
        <button class="btn sm" style="margin-top:8px">ส่งความคิดเห็น</button></form>
    </div>
  </div>

  <div>
    <?php if (is_teacher()): ?>
    <div class="card">
      <h2><span class="i">✓</span>ตรวจโครงงาน</h2>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="review">
        <textarea name="note" placeholder="ความเห็นถึงนักศึกษา (ไม่บังคับ)" style="min-height:80px"></textarea>
        <label style="display:flex;gap:6px;margin:8px 0;font-size:14px"><input type="checkbox" name="next" value="1" checked> ไปโครงงานถัดไปที่รอตรวจ</label>
        <div class="row">
          <button class="btn ok" name="status" value="approved">✓ อนุมัติ</button>
          <button class="btn warn" name="status" value="revise">↺ ส่งกลับแก้ไข</button>
          <button class="btn bad" name="status" value="rejected">✕ ไม่อนุมัติ</button>
        </div>
      </form>
    </div>
    <div class="card">
      <h2><span class="i">✎</span>คะแนน</h2>
      <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="action" value="grade">
        <input type="number" name="score" min="0" max="100" step="0.5" value="<?= h($grade['score'] ?? '') ?>" style="width:120px" placeholder="0–100">
        <span>/ 100</span><button class="btn sm">บันทึก</button></form>
    </div>
    <?php endif; ?>

    <div class="card">
      <h2><span class="i">☰</span>สมาชิก (<?= count($members) ?> คน)</h2>
      <?php foreach ($members as $m): ?>
        <div style="padding:6px 0;border-bottom:1px solid var(--line)"><?= h($m['full_name']) ?><br><small><?= h($m['student_id']) ?></small></div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <h2><span class="i">◷</span>ประวัติการตรวจ</h2>
      <?php if (!$reviews): ?><div class="empty">ยังไม่ได้ตรวจ</div><?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <div style="margin-bottom:10px"><?= status_badge($r['status']) ?> <small><?= h($r['full_name']) ?> · <?= thai_date($r['reviewed_at']) ?></small>
          <?php if ($r['note']): ?><div style="font-size:14px;margin-top:3px"><?= h($r['note']) ?></div><?php endif; ?></div>
      <?php endforeach; ?>
    </div>

    <?php if (is_admin()): ?>
      <form method="post" onsubmit="return confirm('ลบโครงงานนี้และไฟล์ทั้งหมดถาวร?')"><?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_project"><button class="btn bad sm">ลบโครงงานนี้</button></form>
    <?php endif; ?>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
