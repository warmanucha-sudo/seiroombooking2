-- ============================================================================
-- Migration: เพิ่มฟิลด์ผู้ดูแลห้องประชุม (caretaker_name, caretaker_phone)
-- ----------------------------------------------------------------------------
-- ใช้กับฐานข้อมูลที่ติดตั้ง database.sql ไปแล้วก่อนหน้านี้ (ไม่ลบข้อมูลเดิม)
-- วิธีใช้: เปิด phpMyAdmin -> เลือกฐานข้อมูล room_booking_db -> แท็บ SQL
--         -> วางคำสั่งด้านล่างทั้งหมด -> กด Go
-- ============================================================================

USE `room_booking_db`;

ALTER TABLE `rooms`
    ADD COLUMN `caretaker_name`  VARCHAR(150) DEFAULT NULL COMMENT 'ชื่อผู้ดูแลห้อง' AFTER `image`,
    ADD COLUMN `caretaker_phone` VARCHAR(10)  DEFAULT NULL COMMENT 'เบอร์โทรผู้ดูแลห้อง (ตัวเลข 10 หลัก)' AFTER `caretaker_name`;

-- (ไม่บังคับ) ใส่ข้อมูลผู้ดูแลห้องตัวอย่างให้ห้องที่มีอยู่แล้ว จะข้ามขั้นตอนนี้ก็ได้
-- UPDATE `rooms` SET `caretaker_name` = 'สมชาย ใจดี', `caretaker_phone` = '0812345678' WHERE `id` = 1;
