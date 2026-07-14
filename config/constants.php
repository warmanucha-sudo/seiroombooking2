<?php
/**
 * ============================================================================
 * File: config/constants.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   ไฟล์รวมค่าคงที่ (Constants) ทั้งหมดของระบบ Room Booking System
 *   ไฟล์นี้เป็นไฟล์แรกที่ควรถูกเรียกใช้ (require_once) ก่อนไฟล์อื่นๆ ทั้งหมด
 *   เพราะไฟล์อื่นในระบบพึ่งพาค่าคงที่ที่ประกาศไว้ที่นี่
 *
 * วิธีติดตั้ง:
 *   1. แก้ไขค่า DB_HOST, DB_NAME, DB_USER, DB_PASS ให้ตรงกับฐานข้อมูลของคุณ
 *   2. แก้ไขค่า APP_URL ให้ตรงกับ URL ที่ใช้เข้าถึงระบบจริง
 * ============================================================================
 */

// ป้องกันการเรียกไฟล์นี้ซ้ำ (กรณีถูก include หลายครั้งจากหลายจุด)
if (defined('APP_INITIALIZED')) {
    return;
}
define('APP_INITIALIZED', true);

// ----------------------------------------------------------------------------
// โหมดการทำงาน (Environment)
// ----------------------------------------------------------------------------
// true  = แสดง Error ทั้งหมดบนหน้าจอ (ใช้ตอนพัฒนา / XAMPP)
// false = ซ่อน Error จากผู้ใช้ และบันทึกลงไฟล์ log แทน (ใช้ตอน Deploy จริงบน Hosting)
define('APP_DEBUG', true);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', __DIR__ . '/../storage/php_errors.log');
}

// ----------------------------------------------------------------------------
// ค่าเชื่อมต่อฐานข้อมูล (Database Connection)
// >>> แก้ไขค่าเหล่านี้ให้ตรงกับเซิร์ฟเวอร์ของคุณ <<<
// ----------------------------------------------------------------------------
define('DB_HOST', 'localhost');      // Host ของฐานข้อมูล (XAMPP ปกติใช้ localhost)
define('DB_NAME', 'room_booking_db'); // ชื่อฐานข้อมูล (ต้องตรงกับใน database.sql)
define('DB_USER', 'root');           // Username ฐานข้อมูล (XAMPP ปกติใช้ root)
define('DB_PASS', '');               // Password ฐานข้อมูล (XAMPP ปกติเว้นว่าง)
define('DB_CHARSET', 'utf8mb4');     // Charset การเชื่อมต่อ

// ----------------------------------------------------------------------------
// ข้อมูลทั่วไปของระบบ (Application Info)
// ----------------------------------------------------------------------------
define('APP_NAME', 'Room Booking System');
define('APP_VERSION', '1.0.0');

// URL หลักของระบบ (ไม่ต้องมี / ปิดท้าย)
// ตัวอย่าง XAMPP     : http://localhost/RoomBooking
// ตัวอย่าง Hosting   : https://booking.yourcompany.com
define('APP_URL', 'http://localhost/RoomBooking');

// เขตเวลาและการแสดงผลวันที่
define('APP_TIMEZONE', 'Asia/Bangkok');
date_default_timezone_set(APP_TIMEZONE);

// ----------------------------------------------------------------------------
// การตั้งค่า Session และความปลอดภัย
// ----------------------------------------------------------------------------
define('SESSION_NAME', 'RBS_SESSION');           // ชื่อ Cookie ของ Session
define('SESSION_LIFETIME', 7200);                // อายุ Session (วินาที) = 2 ชั่วโมง
define('SESSION_REGENERATE_INTERVAL', 300);      // ช่วงเวลาสร้าง Session ID ใหม่ (วินาที) = 5 นาที ป้องกัน Session Fixation
define('REMEMBER_COOKIE_NAME', 'RBS_REMEMBER');  // ชื่อ Cookie สำหรับ Remember Login
define('REMEMBER_COOKIE_LIFETIME', 60 * 60 * 24 * 30); // อายุ Cookie Remember Login = 30 วัน

// ----------------------------------------------------------------------------
// การตั้งค่า Path สำหรับอัปโหลดไฟล์
// ----------------------------------------------------------------------------
define('ROOT_PATH', dirname(__DIR__));                    // พาธ root ของโปรเจกต์บน Server
define('UPLOAD_ROOM_PATH', ROOT_PATH . '/assets/images/rooms/');
define('UPLOAD_AVATAR_PATH', ROOT_PATH . '/assets/images/avatars/');
define('UPLOAD_LOGO_PATH', ROOT_PATH . '/assets/images/logo/');
define('UPLOAD_ROOM_URL', APP_URL . '/assets/images/rooms/');
define('UPLOAD_AVATAR_URL', APP_URL . '/assets/images/avatars/');
define('UPLOAD_LOGO_URL', APP_URL . '/assets/images/logo/');

// จำกัดขนาดไฟล์อัปโหลดสูงสุด (ไบต์) = 2MB
define('UPLOAD_MAX_SIZE', 2 * 1024 * 1024);
// ชนิดไฟล์รูปภาพที่อนุญาต
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// ----------------------------------------------------------------------------
// ค่าคงที่เกี่ยวกับ Booking
// ----------------------------------------------------------------------------
define('BOOKING_SLOT_MINUTES', 30);   // ขนาด Slot การจอง (นาที)
define('BOOKING_OPEN_TIME', '08:00'); // เวลาเปิดให้จองเริ่มต้นของวัน
define('BOOKING_CLOSE_TIME', '17:30'); // เวลาปิดรับจองของวัน
