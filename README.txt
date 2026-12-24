ระบบจัดเก็บไฟล์โครงงาน (PHP + MySQL สำหรับ XAMPP)
วิทยาลัยเทคนิคประจวบคีรีขันธ์ · แผนกคอมพิวเตอร์
==========================================================

วิธีติดตั้ง
----------
1) ติดตั้ง XAMPP (https://www.apachefriends.org)
2) เปิด XAMPP Control Panel แล้วกด Start ที่ Apache และ MySQL
3) แตกไฟล์ zip แล้วคัดลอกโฟลเดอร์ "project-storage" ไปไว้ที่
      C:\xampp\htdocs\project-storage
4) เปิด http://localhost/phpmyadmin
   แท็บ Import > Choose File > เลือก database\project_storage.sql > กด Import
5) เปิดเว็บที่ http://localhost/project-storage

เข้าสู่ระบบ
----------
- นักศึกษา : ใช้รหัสนักศึกษา (มีรายชื่อ พท.3/1 และ พท.3/2 ครบ 58 คนแล้ว)
- ผู้ดูแลระบบ : ชื่อผู้ใช้ admin  รหัสผ่าน admin1234
  ** เปลี่ยนรหัสผ่านทันทีที่หน้า "จัดการอาจารย์" **

ไฟล์แต่ละหน้า
-------------
index.php         หน้าแรก (พาไปหน้าเข้าสู่ระบบ / หน้าหลัก)
login.php         เข้าสู่ระบบ (นักศึกษา / อาจารย์)
logout.php        ออกจากระบบ
dashboard.php     หน้าหลัก สรุปตัวเลข งานที่ต้องทำ กิจกรรมล่าสุด
submit.php        ส่งโครงงานใหม่ (นักศึกษา) แนบไฟล์รวมไม่เกิน 10 MB
projects.php      โครงงานทั้งหมด ค้นหา/กรองตามห้องและสถานะ (อาจารย์)
project.php       รายละเอียดโครงงาน ไฟล์ ความคิดเห็น ตรวจ/อนุมัติ ให้คะแนน
download.php      ดาวน์โหลด / เปิดดูไฟล์ (ตรวจสิทธิ์ก่อน)
review_queue.php  คิวตรวจโครงงาน
tracking.php      ติดตามการส่งงาน ใครส่งแล้ว / ยังไม่ส่ง แยกตามห้อง
grades.php        กรอกคะแนนหลายโครงงาน + ส่งออก Excel (CSV)
reports.php       รายงานและสถิติ
students.php      จัดการรายชื่อนักศึกษา เพิ่ม/แก้ไข/ลบ/วางจาก Excel (ผู้ดูแล)
teachers.php      จัดการบัญชีอาจารย์ (ผู้ดูแล)
settings.php      ตั้งค่าระบบ ห้องเรียน กำหนดส่ง ล็อกการส่ง (ผู้ดูแล)
help.php          วิธีใช้งาน

config.php            ตั้งค่าการเชื่อมต่อฐานข้อมูล + ฟังก์ชันที่ใช้ร่วมกัน
includes/header.php   ส่วนหัวและเมนูด้านซ้าย
includes/footer.php   ส่วนท้าย
assets/style.css      หน้าตาเว็บ (ธีมส้มพีช)
uploads/              โฟลเดอร์เก็บไฟล์ที่อัปโหลด
database/project_storage.sql   ไฟล์ฐานข้อมูล

ตารางในฐานข้อมูล (project_storage)
---------------------------------
settings, classes, students, teachers, projects,
project_members, files, comments, reviews, grades

ปัญหาที่พบบ่อย
--------------
- "เชื่อมต่อฐานข้อมูลไม่ได้" : ยังไม่ได้ Start MySQL หรือยังไม่ได้ Import ไฟล์ .sql
- อัปโหลดไฟล์ใหญ่ไม่ได้ : ไฟล์ .htaccess ตั้งค่าให้ 12 MB ไว้แล้ว ถ้ายังไม่ได้
  ให้แก้ C:\xampp\php\php.ini  upload_max_filesize = 12M และ post_max_size = 14M แล้ว Restart Apache
- ถ้า MySQL ตั้งรหัสผ่าน root ไว้ ให้แก้ DB_PASS ใน config.php

ถ้าเคย Import ฐานข้อมูลเวอร์ชันก่อนไปแล้ว
--------------------------------------
Import ไฟล์ database\update_add_category.sql เพิ่มอีกไฟล์เดียว
(เพิ่มช่อง "ประเภทโครงงาน" โดยข้อมูลเดิมไม่หาย)

สำรองข้อมูล
-----------
phpMyAdmin > เลือก project_storage > Export > Go
และคัดลอกโฟลเดอร์ uploads เก็บไว้ด้วย
