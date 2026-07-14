<?php
/**
 * ============================================================================
 * File: login.php  (Entry Point)
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จุดเข้าถึงหน้า Login ของระบบ (Public Page - ไม่ต้อง Login ก็เข้าได้)
 *   หากผู้ใช้ Login ค้างอยู่แล้ว จะถูก Redirect ไป Dashboard ทันที
 * ============================================================================
 */

require_once __DIR__ . '/includes/session.php';

// ถ้า Login อยู่แล้ว ไม่ต้องแสดงหน้า Login ซ้ำ ให้เด้งไป Dashboard ทันที
if (is_logged_in()) {
    redirect(APP_URL . '/views/dashboard/index.php');
}

require __DIR__ . '/views/login/index.php';
