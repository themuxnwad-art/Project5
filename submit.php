<?php
require 'config.php';
require_login();
if (!is_student()) redirect('projects.php');
$page_title = 'ส่งโครงงานใหม่';
$active = 'submit';
$u = user();
$class = q('SELECT * FROM classes WHERE class_id=?', [$u['class_id']])->fetch();
$classmates = q('SELECT student_id, no_in_class, full_name FROM students WHERE class_id=? AND student_id<>? ORDER BY no_in_class', [$u['class_id'], $u['id']])->fetchAll();
$teachers = q('SELECT teacher_id, full_name FROM teachers ORDER BY full_name')->fetchAll();
$closed = class_closed($class);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$closed) {
    check_csrf();
    $title = trim($_POST['title'] ?? '');
    $abstract = trim($_POST['abstract'] ?? '');
    $category = mb_substr(trim($_POST['category'] ?? ''), 0, 60);
    $advisor = (int)($_POST['advisor_id'] ?? 0) ?: null;
    $members = array_unique(array_merge([$u['id']], (array)($_POST['members'] ?? [])));
    $hasFile = !empty($_FILES['files']['name'][0]);

    if ($title === '')      $error = 'กรุณากรอกชื่อโครงงาน';
    elseif ($category === '') $error = 'กรุณาพิมพ์ประเภทโครงงาน (โครงงานนี้ทำอะไร)';
    elseif (!$hasFile)      $error = 'กรุณาแนบไฟล์อย่างน้อย 1 ไฟล์';
    else {
        $pdo->beginTransaction();
        q('INSERT INTO projects (title, abstract, category, class_id, advisor_id, submitted_by, status, created_at) VALUES (?,?,?,?,?,?,?,?)',
          [$title, $abstract, $category, $u['class_id'], $advisor, $u['id'], 'pending', now()]);
        $pid = (int)$pdo->lastInsertId();
        foreach ($members as $sid) {
            // รับเฉพาะเพื่อนในห้องเดียวกัน
            if (q('SELECT 1 FROM students WHERE student_id=? AND class_id=?', [$sid, $u['class_id']])->fetch()) {
                q('INSERT INTO project_members (project_id, student_id) VALUES (?,?)', [$pid, $sid]);
            }
        }
        [$n, $err] = save_uploads($pid);
        if ($err) {
            $pdo->rollBack();
            foreach (glob(UPLOAD_DIR . $pid . '_*') as $f) @unlink($f);
            $error = $err;
        } else {
            $pdo->commit();
            flash("ส่งโครงงานเรียบร้อย ($n ไฟล์) รออาจารย์ตรวจ");
            redirect('project.php?id=' . $pid);
        }
    }
}
include 'includes/header.php';
?>
<?php if ($closed): ?>
  <div class="flash err">ห้อง <?= h($class['class_name']) ?> ปิดรับโครงงานแล้ว<?= $class['deadline'] ? ' (กำหนดส่ง ' . thai_date($class['deadline']) . ')' : '' ?> กรุณาติดต่ออาจารย์</div>
<?php else: ?>
<?php if ($error): ?><div class="flash err"><?= h($error) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="grid g2">
  <?= csrf_field() ?>
  <div class="card" style="margin:0">
    <h2><span class="i">✎</span>ข้อมูลโครงงาน</h2>
    <label class="f">ชื่อโครงงาน *</label>
    <input type="text" name="title" maxlength="200" required value="<?= h($_POST['title'] ?? '') ?>" placeholder="เช่น ระบบรดน้ำต้นไม้อัตโนมัติด้วย IoT">
    <label class="f">ประเภทโครงงาน (โครงงานนี้ทำอะไร) *</label>
    <input type="text" name="category" list="catDL" maxlength="60" required autocomplete="off" value="<?= h($_POST['category'] ?? '') ?>" placeholder="พิมพ์เอง เช่น สื่อการสอน, เว็บไซต์, เกม">
    <?= category_datalist() ?>
    <div class="hint">เลือกจากคำแนะนำ หรือพิมพ์ประเภทใหม่เองได้</div>
    <label class="f">บทคัดย่อ</label>
    <textarea name="abstract" placeholder="อธิบายที่มา วัตถุประสงค์ และผลที่ได้โดยย่อ"><?= h($_POST['abstract'] ?? '') ?></textarea>
    <label class="f">ครูที่ปรึกษา</label>
    <select name="advisor_id">
      <option value="">— เลือกครูที่ปรึกษา —</option>
      <?php foreach ($teachers as $t): ?>
        <option value="<?= $t['teacher_id'] ?>" <?= ($_POST['advisor_id'] ?? '') == $t['teacher_id'] ? 'selected' : '' ?>><?= h($t['full_name']) ?></option>
      <?php endforeach; ?>
    </select>
    <label class="f">ไฟล์โครงงาน * <small>(รวมไม่เกิน 10 MB)</small></label>
    <div class="drop">
      <input type="file" name="files[]" multiple required>
      <div class="hint">เลือกได้หลายไฟล์ เช่น รูปเล่ม .pdf / .docx, สไลด์ .pptx, โค้ด .zip</div>
    </div>
    <div class="hint">กำหนดส่ง: <?= $class['deadline'] ? thai_date($class['deadline']) : 'ยังไม่กำหนด' ?></div>
  </div>
  <div class="card" style="margin:0">
    <h2><span class="i">☰</span>สมาชิกในกลุ่ม</h2>
    <div class="list-item"><div class="grow"><b><?= h($u['name']) ?></b><small><?= h($u['id']) ?> · ผู้ส่ง</small></div>✓</div>
    <label class="f">เลือกเพื่อนในกลุ่ม (<?= h($class['class_name']) ?>)</label>
    <div class="members">
      <?php $sel = (array)($_POST['members'] ?? []); foreach ($classmates as $s): ?>
        <label><input type="checkbox" name="members[]" value="<?= h($s['student_id']) ?>" <?= in_array($s['student_id'], $sel, true) ? 'checked' : '' ?>>
          <?= (int)$s['no_in_class'] ?>. <?= h($s['full_name']) ?></label>
      <?php endforeach; ?>
    </div>
    <button class="btn" style="margin-top:16px;width:100%;justify-content:center">ส่งโครงงาน</button>
  </div>
</form>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
