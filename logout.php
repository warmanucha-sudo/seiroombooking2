<?php
/**
 * ============================================================================
 * File: logout.php  (Entry Point)
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   ออกจากระบบ (Logout) — ลบ Session, ลบ Remember Me Token ทั้งใน Cookie
 *   และในฐานข้อมูล, บันทึก Activity Log แล้ว Redirect กลับไปหน้า Login
 * ============================================================================
 */

require_once __DIR__ . '/includes/session.php';
require_login();

$userId   = current_user_id();
$username = $_SESSION['username'] ?? '';

// ลบ Remember Me Token ออกจากฐานข้อมูล (ถ้ามีการเปิดใช้งานไว้) และลบ Cookie ฝั่ง Client
if (!empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
    try {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = :id');
        $stmt->execute([':id' => $userId]);
    } catch (Exception $e) {
        error_log('logout: remove remember token failed: ' . $e->getMessage());
    }
    setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');
}

// บันทึก Activity Log ก่อนทำลาย Session (ต้องบันทึกก่อน เพราะ log_activity ต้องใช้ current_user_id())
log_activity('LOGOUT', 'auth', 'ออกจากระบบ: ' . $username);

// ทำลาย Session ทั้งหมด
session_unset();
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');

redirect(APP_URL . '/login.php');
