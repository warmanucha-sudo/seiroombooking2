<?php
/**
 * ============================================================================
 * File: controllers/DashboardController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller สำหรับหน้า Dashboard รับ Request แบบ AJAX (GET) เท่านั้น
 *   รองรับ 2 คำสั่ง (action):
 *     - stats  : ส่งข้อมูลสรุปการ์ดสถิติ + รายการจองวันนี้ กลับเป็น JSON มาตรฐาน
 *     - events : ส่งข้อมูล Event สำหรับ FullCalendar กลับเป็น JSON Array ดิบ
 *                (FullCalendar กำหนดรูปแบบนี้ไว้ตายตัว จึงไม่ผ่าน json_response())
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/Room.php';
require_once __DIR__ . '/../models/Booking.php';

// ต้อง Login ก่อนเท่านั้นจึงเรียกข้อมูล Dashboard ได้
require_login();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'stats':
        handle_get_stats();
        break;
    case 'events':
        handle_get_events();
        break;
    default:
        json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
}

/**
 * ดึงข้อมูลสรุปทั้งหมดสำหรับการ์ดสถิติและตารางรายการจองวันนี้บน Dashboard
 *
 * @return void
 */
function handle_get_stats(): void
{
    $roomModel    = new Room();
    $bookingModel = new Booking();

    $todayList = $bookingModel->getTodayList();

    // จัดรูปแบบวันที่/เวลาให้อ่านง่ายก่อนส่งกลับไปแสดงผล (ลด Logic ฝั่ง JavaScript)
    $formattedList = array_map(function ($item) {
        return [
            'id'           => $item['id'],
            'title'        => $item['title'],
            'room_name'    => $item['room_name'],
            'color'        => $item['color'],
            'booker_name'  => $item['booker_name'],
            'department'   => $item['department'],
            'status'       => $item['status'],
            'time_range'   => date('H:i', strtotime($item['start_datetime'])) . ' - ' . date('H:i', strtotime($item['end_datetime'])) . ' น.',
        ];
    }, $todayList);

    json_response(true, '', [
        'total_rooms'    => $roomModel->countActive(),
        'today_bookings' => $bookingModel->countToday(),
        'total_bookings' => $bookingModel->countAll(),
        'available_now'  => $roomModel->countAvailableNow(),
        'today_list'     => $formattedList,
    ]);
}

/**
 * ดึงข้อมูล Booking ในช่วงวันที่ที่ FullCalendar ร้องขอ (ส่งมาทาง Query String start/end อัตโนมัติ)
 * ต้องตอบกลับเป็น JSON Array ดิบตามรูปแบบที่ FullCalendar กำหนด ไม่ใช่ JSON Object แบบ json_response()
 *
 * @return void
 */
function handle_get_events(): void
{
    $start = $_GET['start'] ?? date('Y-m-01');
    $end   = $_GET['end'] ?? date('Y-m-t');

    // ตัดเฉพาะส่วนวันที่ ป้องกันข้อมูลผิดรูปแบบจาก Client
    $start = substr($start, 0, 10);
    $end   = substr($end, 0, 10);

    $bookingModel = new Booking();
    $events = $bookingModel->getEventsBetween($start, $end);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($events, JSON_UNESCAPED_UNICODE);
    exit;
}
