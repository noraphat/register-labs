-- ตารางของ register lab
-- ที่มา: อ่านคำสั่ง SQL ทุกบรรทัดที่โค้ดรันจริงใน _core/ แล้วถอดคอลัมน์ออกมา
--   _core/api.php     INSERT lab_members (ON DUPLICATE KEY) · SELECT lab_students · SELECT lab_members
--   _core/flow.php    INSERT/SELECT/UPDATE lab_reg_flows
--   _core/data.php    SELECT ที่หน้า data/ ใช้
-- ชนิดคอลัมน์เป็นของชุดนี้เอง ถ้าของจริงบนโฮสต์ต่างไป ให้ยึดของจริง

SET NAMES utf8mb4;

-- รายชื่อที่ "อยู่ในฐานข้อมูลของบริษัท" (กฎ roster) และธงบัญชีม้า (กฎ mule)
CREATE TABLE IF NOT EXISTS lab_students (
    student_id  VARCHAR(20)  NOT NULL,
    first_name  VARCHAR(100) NOT NULL DEFAULT '',
    last_name   VARCHAR(100) NOT NULL DEFAULT '',
    is_mule     TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ใบสมัครที่สมัครสำเร็จแล้ว หนึ่งแถวต่อ (เวอร์ชัน, รหัสนักศึกษา)
-- uk_version_student จำเป็น: api.php ใช้ ON DUPLICATE KEY UPDATE พึ่งคีย์นี้
CREATE TABLE IF NOT EXISTS lab_members (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    version       VARCHAR(4)   NOT NULL,
    student_id    VARCHAR(20)  NOT NULL,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL,
    phone         VARCHAR(20)  NOT NULL,
    photo         VARCHAR(80)      NULL,
    password_hash VARCHAR(255) NOT NULL,
    auth_id       CHAR(32)     NOT NULL,
    owner         CHAR(32)         NULL,
    source        VARCHAR(20)      NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_version_student (version, student_id),
    KEY idx_owner (owner),
    KEY idx_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- สถานะใบสมัครที่กำลังกรอก (step 1 เริ่ม · 2 ยอมรับข้อตกลง · 3 สมัครเสร็จ)
CREATE TABLE IF NOT EXISTS lab_reg_flows (
    auth_id    CHAR(32)         NOT NULL,
    version    VARCHAR(4)       NOT NULL,
    step       TINYINT UNSIGNED NOT NULL DEFAULT 1,
    accepted   TINYINT(1)       NOT NULL DEFAULT 0,
    student_id VARCHAR(20)          NULL,
    owner      CHAR(32)             NULL,
    created_at DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME         NOT NULL,
    PRIMARY KEY (auth_id),
    KEY idx_owner (owner),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
