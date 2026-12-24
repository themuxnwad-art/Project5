<?php
// ดาวน์โหลด / เปิดดูไฟล์ (ตรวจสิทธิ์ก่อนทุกครั้ง)
require 'config.php';
require_login();
$f = q('SELECT * FROM files WHERE file_id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$f || !can_view_project($f['project_id'])) { http_response_code(404); exit('ไม่พบไฟล์'); }
$path = UPLOAD_DIR . $f['stored_name'];
if (!is_file($path)) { http_response_code(404); exit('ไม่พบไฟล์ในโฟลเดอร์ uploads'); }

$ext = strtolower(pathinfo($f['file_name'], PATHINFO_EXTENSION));
$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
$inline = !empty($_GET['view']) && isset($types[$ext]);

header('Content-Type: ' . ($inline ? $types[$ext] : 'application/octet-stream'));
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($f['file_name']));
readfile($path);
