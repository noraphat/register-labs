-- ข้อมูลตั้งต้นสำหรับห้องแล็บใน Docker (ไม่ใช่ข้อมูลนักศึกษาจริง)
-- กฎ roster ของ v3/v4/v5 จะปฏิเสธรหัสที่ไม่อยู่ในตารางนี้ ชุดเทสต์จึงต้องมีรหัสของ BASELINE อยู่
--   BASELINE ในชุดเทสต์ที่แจก = 6604820001  <- แถวแรกข้างล่างนี้

SET NAMES utf8mb4;

-- 6604820001 .. 6604820030 : อยู่ในรายชื่อ ไม่ใช่บัญชีม้า
INSERT IGNORE INTO lab_students (student_id, first_name, last_name, is_mule)
WITH RECURSIVE seq(n) AS (
    SELECT 1 UNION ALL SELECT n + 1 FROM seq WHERE n < 30
)
SELECT CONCAT('66048200', LPAD(n, 2, '0')), CONCAT('ผู้เรียน', n), 'ทดสอบ', 0 FROM seq;

-- แถวของ BASELINE ให้ชื่อตรงกับชุดเทสต์ที่แจก
UPDATE lab_students SET first_name = 'สมชาย', last_name = 'ใจดี' WHERE student_id = '6604820001';

-- อยู่ในรายชื่อ แต่ถูกตั้งธงบัญชีม้า (ใช้ทดสอบกฎ mule)
INSERT IGNORE INTO lab_students (student_id, first_name, last_name, is_mule) VALUES
    ('6604829998', 'ผู้เรียน', 'ม้าหนึ่ง', 1),
    ('6604829999', 'ผู้เรียน', 'ม้าสอง', 1);

-- เพิ่มรหัสของตัวเองเข้ารายชื่อ (ถ้าจำเป็น):
--   INSERT INTO lab_students (student_id, first_name, last_name, is_mule)
--   VALUES ('<รหัสนักศึกษา>', '<ชื่อ>', '<นามสกุล>', 0);
