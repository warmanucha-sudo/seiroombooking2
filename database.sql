-- ============================================================================
-- Room Booking System - Database Schema
-- ============================================================================
-- Engine   : MySQL 5.7+ / MariaDB 10.3+
-- Charset  : utf8mb4 (รองรับภาษาไทยและ emoji เต็มรูปแบบ)
-- Author   : Senior Full Stack Developer
-- Description:
--   สคีมาฐานข้อมูลทั้งหมดของระบบจองห้องประชุมภายในองค์กร
--   ประกอบด้วยตาราง users, rooms, bookings, activity_logs, settings
-- ============================================================================

-- ----------------------------------------------------------------------------
-- สร้างฐานข้อมูล (แก้ชื่อได้ตามต้องการ)
-- ----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `room_booking_db`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `room_booking_db`;

-- ============================================================================
-- ตาราง: users
-- คำอธิบาย: เก็บข้อมูลผู้ใช้งานระบบทั้งหมด (Admin และ User)
-- ============================================================================
CREATE TABLE `users` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `fullname`        VARCHAR(150)   NOT NULL COMMENT 'ชื่อ-นามสกุลผู้ใช้',
    `username`        VARCHAR(50)    NOT NULL COMMENT 'ชื่อผู้ใช้สำหรับ Login',
    `password`        VARCHAR(255)   NOT NULL COMMENT 'รหัสผ่านที่ผ่านการ Hash แล้ว (bcrypt)',
    `role`             ENUM('Admin','User') NOT NULL DEFAULT 'User' COMMENT 'สิทธิ์การใช้งาน',
    `department`      VARCHAR(150)   DEFAULT NULL COMMENT 'แผนก/หน่วยงานที่สังกัด',
    `email`           VARCHAR(150)   DEFAULT NULL COMMENT 'อีเมลสำหรับติดต่อ/แจ้งเตือน',
    `phone`           VARCHAR(20)    DEFAULT NULL COMMENT 'เบอร์โทรศัพท์',
    `avatar`          VARCHAR(255)   DEFAULT NULL COMMENT 'พาธรูปโปรไฟล์',
    `remember_token`  VARCHAR(255)   DEFAULT NULL COMMENT 'Token สำหรับฟีเจอร์ Remember Login',
    `is_active`       TINYINT(1)     NOT NULL DEFAULT 1 COMMENT '1=ใช้งานได้, 0=ถูกระงับ',
    `last_login_at`   DATETIME       DEFAULT NULL COMMENT 'เวลาล็อกอินล่าสุด',
    `created_at`      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_department` (`department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางเก็บข้อมูลผู้ใช้งานระบบ';

-- ============================================================================
-- ตาราง: rooms
-- คำอธิบาย: เก็บข้อมูลห้องประชุมทั้งหมดในองค์กร
-- ============================================================================
CREATE TABLE `rooms` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_name`    VARCHAR(150)  NOT NULL COMMENT 'ชื่อห้องประชุม',
    `location`     VARCHAR(255)  DEFAULT NULL COMMENT 'ที่ตั้งของห้อง เช่น ชั้น/อาคาร',
    `capacity`     INT UNSIGNED  NOT NULL DEFAULT 0 COMMENT 'จำนวนที่นั่งสูงสุด',
    `description`  TEXT          DEFAULT NULL COMMENT 'รายละเอียด/อุปกรณ์ในห้อง',
    `image`        VARCHAR(255)  DEFAULT NULL COMMENT 'พาธรูปภาพห้อง',
    `caretaker_name`  VARCHAR(150) DEFAULT NULL COMMENT 'ชื่อผู้ดูแลห้อง',
    `caretaker_phone` VARCHAR(10)  DEFAULT NULL COMMENT 'เบอร์โทรผู้ดูแลห้อง (ตัวเลข 10 หลัก)',
    `color`        VARCHAR(20)   NOT NULL DEFAULT '#0d6efd' COMMENT 'สีประจำห้อง แสดงบน Calendar (HEX)',
    `status`       ENUM('Active','Disable') NOT NULL DEFAULT 'Active' COMMENT 'สถานะการใช้งานห้อง',
    `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_rooms_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางเก็บข้อมูลห้องประชุม';

-- ============================================================================
-- ตาราง: bookings
-- คำอธิบาย: เก็บข้อมูลการจองห้องประชุมทั้งหมด
-- ============================================================================
CREATE TABLE `bookings` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_id`          INT UNSIGNED NOT NULL COMMENT 'อ้างอิงห้องที่จอง',
    `user_id`          INT UNSIGNED NOT NULL COMMENT 'อ้างอิงผู้จอง',
    `title`            VARCHAR(255) NOT NULL COMMENT 'หัวข้อการประชุม',
    `objective`        TEXT         DEFAULT NULL COMMENT 'วัตถุประสงค์การประชุม',
    `start_datetime`   DATETIME     NOT NULL COMMENT 'วันเวลาเริ่มประชุม',
    `end_datetime`     DATETIME     NOT NULL COMMENT 'วันเวลาสิ้นสุดประชุม',
    `participant`      INT UNSIGNED DEFAULT 0 COMMENT 'จำนวนผู้เข้าร่วมประชุม',
    `remark`           TEXT         DEFAULT NULL COMMENT 'หมายเหตุเพิ่มเติม',
    `status`           ENUM('Waiting','Approved','Cancel') NOT NULL DEFAULT 'Waiting' COMMENT 'สถานะการจอง',
    `cancelled_by`     INT UNSIGNED DEFAULT NULL COMMENT 'ผู้ที่ทำการยกเลิก (ถ้ามี)',
    `cancelled_reason` VARCHAR(255) DEFAULT NULL COMMENT 'เหตุผลการยกเลิก',
    `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_bookings_room_id` (`room_id`),
    KEY `idx_bookings_user_id` (`user_id`),
    KEY `idx_bookings_status` (`status`),
    -- Index ผสมเพื่อเร่งความเร็วการตรวจสอบเวลาซ้อนกัน (room + ช่วงเวลา)
    KEY `idx_bookings_overlap_check` (`room_id`, `status`, `start_datetime`, `end_datetime`),
    CONSTRAINT `fk_bookings_room`
        FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_bookings_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางเก็บข้อมูลการจองห้องประชุม';

-- ============================================================================
-- ตาราง: activity_logs
-- คำอธิบาย: เก็บประวัติการใช้งานระบบ (Login/Logout/CRUD/Booking)
-- ============================================================================
CREATE TABLE `activity_logs` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED DEFAULT NULL COMMENT 'ผู้ทำรายการ (NULL ได้ถ้าผู้ใช้ถูกลบไปแล้ว)',
    `action`       VARCHAR(50)   NOT NULL COMMENT 'ประเภทการกระทำ เช่น LOGIN, LOGOUT, CREATE, UPDATE, DELETE, BOOKING',
    `module`       VARCHAR(50)   DEFAULT NULL COMMENT 'โมดูลที่เกี่ยวข้อง เช่น user, room, booking',
    `description`  VARCHAR(500)  DEFAULT NULL COMMENT 'รายละเอียดการกระทำ',
    `ip_address`   VARCHAR(45)   DEFAULT NULL COMMENT 'IP Address ของผู้ทำรายการ',
    `user_agent`   VARCHAR(255)  DEFAULT NULL COMMENT 'Browser/Device ของผู้ทำรายการ',
    `created_at`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_logs_user_id` (`user_id`),
    KEY `idx_logs_action` (`action`),
    KEY `idx_logs_created_at` (`created_at`),
    CONSTRAINT `fk_logs_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางเก็บ Log การใช้งานระบบ';

-- ============================================================================
-- ตาราง: settings
-- คำอธิบาย: เก็บค่าคอนฟิกของระบบ (แถวเดียว - Single Row Config Table)
-- ============================================================================
CREATE TABLE `settings` (
    `id`            TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_name`  VARCHAR(255) NOT NULL DEFAULT 'บริษัทของฉัน' COMMENT 'ชื่อองค์กร/บริษัท',
    `logo`          VARCHAR(255) DEFAULT NULL COMMENT 'พาธโลโก้บริษัท',
    `timezone`      VARCHAR(100) NOT NULL DEFAULT 'Asia/Bangkok' COMMENT 'เขตเวลาของระบบ',
    `language`      VARCHAR(10)  NOT NULL DEFAULT 'th' COMMENT 'ภาษาเริ่มต้นของระบบ (th/en)',
    `date_format`   VARCHAR(20)  NOT NULL DEFAULT 'thai' COMMENT 'รูปแบบวันที่ (thai=พ.ศ. / ad=ค.ศ.)',
    `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='ตารางเก็บค่าคอนฟิกของระบบ (มีแค่ 1 แถว)';

-- ============================================================================
-- SEED DATA (ข้อมูลเริ่มต้น)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- ผู้ใช้เริ่มต้น: Admin
-- Username: admin
-- Password: admin123   (ผ่านการ Hash ด้วย PHP password_hash() / bcrypt แล้ว)
-- >>> กรุณาเปลี่ยนรหัสผ่านทันทีหลัง Login ครั้งแรก <<<
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`fullname`, `username`, `password`, `role`, `department`, `email`, `is_active`)
VALUES
('ผู้ดูแลระบบ', 'admin', '$2b$10$X07.BDDjQvmlfCKpT8RWLOiRnpBd8BIMAvmd4zfOYT4CsrakAau1C', 'Admin', 'ฝ่าย IT', 'admin@company.local', 1),
('พนักงานทดสอบ', 'user1', '$2b$10$X07.BDDjQvmlfCKpT8RWLOiRnpBd8BIMAvmd4zfOYT4CsrakAau1C', 'User', 'ฝ่ายบุคคล', 'user1@company.local', 1);

-- ----------------------------------------------------------------------------
-- ห้องประชุมตัวอย่าง
-- ----------------------------------------------------------------------------
INSERT INTO `rooms` (`room_name`, `location`, `capacity`, `description`, `caretaker_name`, `caretaker_phone`, `color`, `status`)
VALUES
('ห้องประชุมสัตตบงกช', 'ชั้น 2 อาคารสำนักงาน', 20, 'ห้องประชุมใหญ่ พร้อมโปรเจคเตอร์และระบบเสียง', 'สมชาย ใจดี', '0812345678', '#0d6efd', 'Active'),
('ห้องประชุมบัวหลวง', 'ชั้น 3 อาคารสำนักงาน', 10, 'ห้องประชุมขนาดกลาง เหมาะสำหรับประชุมทีม', 'สมหญิง รักงาน', '0823456789', '#198754', 'Active'),
('ห้องประชุมจามจุรี', 'ชั้น 3 อาคารสำนักงาน', 6, 'ห้องประชุมเล็ก เหมาะสำหรับ Interview หรือ Discussion', 'สมหญิง รักงาน', '0823456789', '#fd7e14', 'Active'),
('ห้องประชุม VIP', 'ชั้น 5 อาคารสำนักงาน', 8, 'ห้องประชุมสำหรับผู้บริหารและแขก VIP', 'วิชัย มั่นคง', '0834567890', '#6f42c1', 'Active');

-- ----------------------------------------------------------------------------
-- ค่าคอนฟิกเริ่มต้นของระบบ
-- ----------------------------------------------------------------------------
INSERT INTO `settings` (`company_name`, `logo`, `timezone`, `language`, `date_format`)
VALUES
('องค์กรของฉัน', NULL, 'Asia/Bangkok', 'th', 'thai');

-- ============================================================================
-- จบไฟล์ database.sql
-- ============================================================================
