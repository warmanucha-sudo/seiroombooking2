<?php
/**
 * ============================================================================
 * File: controllers/NotificationController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller ขนาดเล็กสำหรับระบบแจ้งเตือน แสดงผลที่ไอคอนกระดิ่งบน Topbar
 *   (includes/header.php) ซึ่งถูกเรียกใช้ทุกหน้าหลัง Login จึงแยก Controller
 *   ออกจาก DashboardController.php เพื่อไม่ให้ผูกติดกับหน้า Dashboard เพียงหน้าเดียว
 *
 *   GET:
 *     - pending_approvals : จำนวน + รายการจองที่รอการอนุมัติ (Admin เท่านั้น)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/Booking.php';

require_login();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'pending_approvals':
        handle_pending_approvals();
        break;
    default:
        json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
}

/**
 * ดึงจำนวนและรายการจองที่รอการอนุมัติ (สถานะ Waiting)
 * ผู้ใช้ทั่วไป (User) จะได้ค่าว่างเสมอ (count = 0) ไม่ใช่ Error เพราะ Topbar เรียก API นี้ทุกหน้าเหมือนกันหมด
 *
 * @return void
 */
function handle_pending_approvals(): void
{
    if (!is_admin()) {
        json_response(true, '', ['count' => 0, 'list' => []]);
    }

    $bookingModel = new Booking();
    $pending = $bookingModel->getPendingApprovals(8);

    $list = array_map(function ($item) {
        return [
            'id'         => $item['id'],
            'title'      => $item['title'],
            'room_name'  => $item['room_name'],
            'time_range' => date('d/m/Y H:i', strtotime($item['start_datetime'])) . ' น.',
        ];
    }, $pending);

    json_response(true, '', [
        'count' => $bookingModel->countPending(),
        'list'  => $list,
    ]);
}
