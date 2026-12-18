-- ============================================================================
-- ระบบจัดการงานส่วนตัว (To-do List) - Database Schema & Seed Data
-- รองรับ MySQL 8.x / MariaDB 10.4+ (XAMPP)
-- Encoding: utf8mb4 / utf8mb4_unicode_ci (รองรับภาษาไทยและ Emoji สมบูรณ์)
-- ============================================================================

SET NAMES utf8mb4;

-- 1. สร้างฐานข้อมูล
CREATE DATABASE IF NOT EXISTS `dakanda_todo`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dakanda_todo`;

-- ลบตารางเดิมหากต้องการรันซ้ำใหม่ตั้งแต่ต้น (เรียงลำดับจากตารางลูก -> ตารางแม่)
DROP TABLE IF EXISTS `tasks`;
DROP TABLE IF EXISTS `users`;

-- ============================================================================
-- 2. ตาราง users (ข้อมูลผู้ใช้งานสำหรับเข้าสู่ระบบและแสดงโปรไฟล์)
-- ============================================================================
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'รหัสผู้ใช้ (Primary Key)',
  `username` VARCHAR(50) NOT NULL COMMENT 'บัญชีผู้ใช้สำหรับเข้าสู่ระบบ (ไม่ซ้ำกัน)',
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'รหัสผ่านที่เข้ารหัสแบบแฮช (Bcrypt)',
  `display_name` VARCHAR(100) NOT NULL COMMENT 'ชื่อที่แสดงบนหน้าจอและโปรไฟล์',
  `initials` VARCHAR(10) NOT NULL DEFAULT '' COMMENT 'อักษรย่อสำหรับ Avatar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันเวลาที่สร้างบัญชี',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'วันเวลาที่แก้ไขล่าสุด',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางจัดเก็บข้อมูลผู้ใช้งาน';

-- ============================================================================
-- 3. ตาราง tasks (ข้อมูลรายการงานส่วนตัว)
-- ============================================================================
CREATE TABLE `tasks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'รหัสงาน (Primary Key)',
  `user_id` INT UNSIGNED NOT NULL COMMENT 'รหัสผู้ใช้เจ้าของงาน (Foreign Key -> users.id)',
  `title` VARCHAR(120) NOT NULL COMMENT 'ชื่องาน (สูงสุด 120 ตัวอักษร)',
  `description` TEXT NULL COMMENT 'รายละเอียดเพิ่มเติมของงาน',
  `due_date` DATE NOT NULL COMMENT 'วันครบกำหนดส่งงาน',
  `priority` ENUM('สูง', 'ปานกลาง', 'ต่ำ') NOT NULL DEFAULT 'ปานกลาง' COMMENT 'ระดับความสำคัญของงาน',
  `category` ENUM('การเรียน', 'งานส่วนตัว', 'กิจกรรม') NOT NULL DEFAULT 'การเรียน' COMMENT 'หมวดหมู่งาน',
  `status` ENUM('ยังไม่เริ่ม', 'กำลังทำ', 'เสร็จแล้ว') NOT NULL DEFAULT 'ยังไม่เริ่ม' COMMENT 'สถานะปัจจุบันของงาน',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'วันเวลาที่สร้างงาน',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'วันเวลาที่อัปเดตงานล่าสุด',
  PRIMARY KEY (`id`),
  KEY `idx_tasks_user_status` (`user_id`, `status`),
  KEY `idx_tasks_user_due_date` (`user_id`, `due_date`),
  CONSTRAINT `fk_tasks_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางจัดเก็บรายการงานของผู้ใช้งาน';

-- ============================================================================
-- 4. ข้อมูลจำลองสำหรับทดสอบ (Seed Data สอดคล้องกับ js/mock-data.js)
-- ============================================================================

-- บัญชีทดสอบ: username = 'student01', password = '123456'
INSERT INTO `users` (`id`, `username`, `password_hash`, `display_name`, `initials`) VALUES
(1, 'student01', '$2y$10$NkSLwTUgdEcn9bK/dwIezOLuCf/rwaruKhfY8yyRdi9bJIacp29P2', 'นักศึกษา ทดสอบ', 'นศ');

-- รายการงานจำลอง 6 รายการ (ใช้วันที่สัมพัทธ์กับ CURDATE() เพื่อทดสอบตัวกรองวันและการแจ้งเตือน 3 วัน)
INSERT INTO `tasks` (`user_id`, `title`, `description`, `due_date`, `priority`, `category`, `status`) VALUES
(1, 'ทำรายงานวิชาออกแบบระบบ', 'สรุป Use Case, Sitemap และ Wireframe ส่งอาจารย์ประจำวิชา', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'สูง', 'การเรียน', 'กำลังทำ'),
(1, 'ส่งการบ้านคณิตศาสตร์', 'ทำแบบฝึกหัดบทที่ 4 ข้อ 1-10 ลงสมุด', DATE_ADD(CURDATE(), INTERVAL 2 DAY), 'สูง', 'การเรียน', 'ยังไม่เริ่ม'),
(1, 'อ่านหนังสือเตรียมสอบกลางภาค', 'ทบทวนบทที่ 1 ถึงบทที่ 3 และทำโน้ตสรุป', DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'ปานกลาง', 'การเรียน', 'ยังไม่เริ่ม'),
(1, 'จัดตารางอ่านหนังสือประจำสัปดาห์', 'แบ่งเวลาอ่านหนังสือช่วงเย็นวันละ 1 ชั่วโมง', CURDATE(), 'ปานกลาง', 'งานส่วนตัว', 'กำลังทำ'),
(1, 'ประชุมชมรมคอมพิวเตอร์', 'วางแผนกิจกรรมต้อนรับน้องใหม่ประจำภาคเรียน', DATE_ADD(CURDATE(), INTERVAL 6 DAY), 'ต่ำ', 'กิจกรรม', 'ยังไม่เริ่ม'),
(1, 'ส่งแบบฟอร์มลงทะเบียนกิจกรรม', 'ยื่นเอกสารที่ห้องกิจการนักศึกษาเรียบร้อยแล้ว', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'ต่ำ', 'กิจกรรม', 'เสร็จแล้ว');
