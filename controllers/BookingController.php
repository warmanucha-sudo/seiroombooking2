<?php
/**
 * ============================================================================
 * File: controllers/BookingController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller หลักของระบบจองห้องประชุม รับ Request แบบ AJAX ทั้ง GET และ POST
 *   รองรับคำสั่ง (action) ดังนี้:
 *
 *   GET:
 *     - events        : ดึงข้อมูล Event สำหรับ FullCalendar (JSON Array ดิบ)
 *     - detail        : ดึงรายละเอียดการจอง 1 รายการ พร้อมสิทธิ์การจัดการ (แก้ไข/ยกเลิก/อนุมัติ)
 *     - check_overlap : ตรวจสอบเวลาซ้อนกันแบบ Real-time ก่อนบันทึกจริง
 *
 *   POST:
 *     - create        : สร้างการจองใหม่
 *     - update        : แก้ไขรายละเอียดการจอง (เจ้าของ หรือ Admin เท่านั้น)
 *     - reschedule    : เปลี่ยนเวลาจากการลาก/ปรับขนาด Event บน Calendar
 *     - cancel        : ยกเลิกการจอง (เจ้าของ หรือ Admin เท่านั้น)
 *     - approve       : อนุมัติการจอง (Admin เท่านั้น)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/Booking.php';
require_once __DIR__ . '/../models/Room.php';

require_login();

$bookingModel = new Booking();
$roomModel    = new Room();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET') {
    switch ($action) {
        case 'events':
            handle_get_events($bookingModel);
            break;
        case 'detail':
            handle_get_detail($bookingModel);
            break;
        case 'check_overlap':
            handle_check_overlap($bookingModel);
            break;
        default:
            json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
    }
} elseif ($method === 'POST') {
    // ทุกคำสั่งที่มีผลเปลี่ยนแปลงข้อมูล ต้องตรวจสอบ CSRF Token ก่อนเสมอ
    require_csrf($_POST['csrf_token'] ?? null);

    switch ($action) {
        case 'create':
            handle_create($bookingModel, $roomModel);
            break;
        case 'update':
            handle_update($bookingModel, $roomModel);
            break;
        case 'reschedule':
            handle_reschedule($bookingModel);
            break;
        case 'cancel':
            handle_cancel($bookingModel);
            break;
        case 'approve':
            handle_approve($bookingModel);
            break;
        default:
            json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
    }
} else {
    json_response(false, 'ไม่อนุญาตให้เข้าถึงในรูปแบบนี้');
}

// ============================================================================
// GET Handlers
// ============================================================================

/**
 * ดึงข้อมูล Event สำหรับ FullCalendar ในช่วงวันที่ที่ร้องขอ รองรับการกรองตามห้อง
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_get_events(Booking $bookingModel): void
{
    $start  = substr($_GET['start'] ?? date('Y-m-01'), 0, 10);
    $end    = substr($_GET['end'] ?? date('Y-m-t'), 0, 10);
    $roomId = isset($_GET['room_id']) && $_GET['room_id'] !== '' ? (int) $_GET['room_id'] : null;

    $events = $bookingModel->getEventsBetween($start, $end);

    if ($roomId !== null) {
        $events = array_values(array_filter($events, function ($e) use ($roomId, $bookingModel) {
            $booking = $bookingModel->findById((int) $e['id']);
            return $booking && (int) $booking['room_id'] === $roomId;
        }));
    }

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($events, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * ดึงรายละเอียดการจอง 1 รายการ พร้อมคำนวณสิทธิ์การจัดการของผู้ใช้ปัจจุบัน
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_get_detail(Booking $bookingModel): void
{
    $id = (int) ($_GET['id'] ?? 0);
    $booking = $bookingModel->findById($id);

    if (!$booking) {
        json_response(false, 'ไม่พบข้อมูลการจองนี้');
    }

    $isOwner = (int) $booking['user_id'] === current_user_id();
    $isAdmin = is_admin();

    $booking['can_edit']    = $isOwner || $isAdmin;
    $booking['can_cancel']  = ($isOwner || $isAdmin) && $booking['status'] !== 'Cancel';
    $booking['can_approve'] = $isAdmin && $booking['status'] === 'Waiting';

    json_response(true, '', $booking);
}

/**
 * ตรวจสอบเวลาซ้อนกันแบบ Real-time (ใช้ตอนกรอกฟอร์ม ก่อนกดบันทึกจริง)
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_check_overlap(Booking $bookingModel): void
{
    $roomId    = (int) ($_GET['room_id'] ?? 0);
    $start     = $_GET['start'] ?? '';
    $end       = $_GET['end'] ?? '';
    $excludeId = isset($_GET['exclude_id']) && $_GET['exclude_id'] !== '' ? (int) $_GET['exclude_id'] : null;

    if ($roomId <= 0 || $start === '' || $end === '') {
        json_response(true, '', ['overlap' => false]);
    }

    $overlap = $bookingModel->hasOverlap($roomId, $start, $end, $excludeId);
    json_response(true, '', ['overlap' => $overlap]);
}

// ============================================================================
// POST Handlers
// ============================================================================

/**
 * Validate ข้อมูลฟอร์มการจองเบื้องต้น (ใช้ร่วมกันทั้ง create และ update)
 *
 * @return array{errors: array, data: array} รายการ Error และข้อมูลที่ผ่านการทำความสะอาดแล้ว
 */
function validate_booking_input(): array
{
    $errors = [];

    $roomId    = (int) ($_POST['room_id'] ?? 0);
    $title     = sanitize($_POST['title'] ?? '');
    $objective = sanitize($_POST['objective'] ?? '');
    $start     = $_POST['start_datetime'] ?? '';
    $end       = $_POST['end_datetime'] ?? '';
    $participant = (int) ($_POST['participant'] ?? 0);
    $remark    = sanitize($_POST['remark'] ?? '');

    if ($roomId <= 0) {
        $errors[] = 'กรุณาเลือกห้องประชุม';
    }
    if ($title === '') {
        $errors[] = 'กรุณากรอกหัวข้อการประชุม';
    }
    if ($start === '' || $end === '') {
        $errors[] = 'กรุณาระบุวันเวลาเริ่มต้นและสิ้นสุด';
    } else {
        // แปลงรูปแบบจาก HTML datetime-local (Y-m-dTH:i) เป็นรูปแบบฐานข้อมูล (Y-m-d H:i:s)
        $startTs = strtotime($start);
        $endTs   = strtotime($end);

        if ($startTs === false || $endTs === false) {
            $errors[] = 'รูปแบบวันเวลาไม่ถูกต้อง';
        } elseif ($endTs <= $startTs) {
            $errors[] = 'เวลาสิ้นสุดต้องอยู่หลังเวลาเริ่มต้น';
        } elseif ($startTs < strtotime('-1 minute')) {
            $errors[] = 'ไม่สามารถจองเวลาที่ผ่านมาแล้วได้';
        }
    }
    if ($participant < 0) {
        $errors[] = 'จำนวนผู้เข้าร่วมต้องไม่ติดลบ';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'room_id'        => $roomId,
            'title'          => $title,
            'objective'      => $objective,
            'start_datetime' => isset($startTs) && $startTs !== false ? date('Y-m-d H:i:s', $startTs) : null,
            'end_datetime'   => isset($endTs) && $endTs !== false ? date('Y-m-d H:i:s', $endTs) : null,
            'participant'    => $participant,
            'remark'         => $remark,
        ],
    ];
}

/**
 * สร้างการจองใหม่ — User สร้างจะได้สถานะ "Waiting" (รออนุมัติ), Admin สร้างจะได้สถานะ "Approved" ทันที
 *
 * @param Booking $bookingModel
 * @param Room    $roomModel
 * @return void
 */
function handle_create(Booking $bookingModel, Room $roomModel): void
{
    $validation = validate_booking_input();
    if (!empty($validation['errors'])) {
        json_response(false, implode(' / ', $validation['errors']));
    }
    $data = $validation['data'];

    $room = $roomModel->findById($data['room_id']);
    if (!$room || $room['status'] !== 'Active') {
        json_response(false, 'ห้องประชุมนี้ไม่พร้อมให้บริการในขณะนี้');
    }

    // ตรวจสอบเวลาซ้อนกันของห้องเดียวกันอีกครั้งฝั่ง Server ก่อนบันทึกจริงเสมอ (ห้ามเชื่อผลเช็คฝั่ง Client)
    if ($bookingModel->hasOverlap($data['room_id'], $data['start_datetime'], $data['end_datetime'])) {
        json_response(false, 'ห้องนี้มีการจองในช่วงเวลาดังกล่าวแล้ว กรุณาเลือกเวลาอื่น');
    }

    $data['user_id'] = current_user_id();
    $data['status']  = is_admin() ? 'Approved' : 'Waiting';

    $bookingId = $bookingModel->create($data);

    log_activity('CREATE', 'booking', "สร้างการจองใหม่: {$data['title']} (ห้อง: {$room['room_name']}) รหัส #{$bookingId}");

    json_response(true, is_admin()
        ? 'สร้างการจองสำเร็จ (อนุมัติอัตโนมัติ)'
        : 'สร้างการจองสำเร็จ กรุณารอการอนุมัติจากผู้ดูแลระบบ', ['id' => $bookingId]);
}

/**
 * แก้ไขรายละเอียดการจอง — เจ้าของการจอง หรือ Admin เท่านั้นที่แก้ไขได้
 *
 * @param Booking $bookingModel
 * @param Room    $roomModel
 * @return void
 */
function handle_update(Booking $bookingModel, Room $roomModel): void
{
    $id = (int) ($_POST['id'] ?? 0);
    $booking = $bookingModel->findById($id);

    if (!$booking) {
        json_response(false, 'ไม่พบข้อมูลการจองนี้');
    }
    if ((int) $booking['user_id'] !== current_user_id() && !is_admin()) {
        json_response(false, 'คุณไม่มีสิทธิ์แก้ไขการจองนี้');
    }
    if ($booking['status'] === 'Cancel') {
        json_response(false, 'การจองนี้ถูกยกเลิกไปแล้ว ไม่สามารถแก้ไขได้');
    }

    $validation = validate_booking_input();
    if (!empty($validation['errors'])) {
        json_response(false, implode(' / ', $validation['errors']));
    }
    $data = $validation['data'];

    $room = $roomModel->findById($data['room_id']);
    if (!$room || $room['status'] !== 'Active') {
        json_response(false, 'ห้องประชุมนี้ไม่พร้อมให้บริการในขณะนี้');
    }

    if ($bookingModel->hasOverlap($data['room_id'], $data['start_datetime'], $data['end_datetime'], $id)) {
        json_response(false, 'ห้องนี้มีการจองในช่วงเวลาดังกล่าวแล้ว กรุณาเลือกเวลาอื่น');
    }

    $bookingModel->update($id, $data);

    log_activity('UPDATE', 'booking', "แก้ไขการจอง #{$id}: {$data['title']}");

    json_response(true, 'บันทึกการแก้ไขสำเร็จ');
}

/**
 * เปลี่ยนเวลาการจองจากการลาก/ปรับขนาด Event บน FullCalendar โดยตรง
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_reschedule(Booking $bookingModel): void
{
    $id    = (int) ($_POST['id'] ?? 0);
    $start = $_POST['start_datetime'] ?? '';
    $end   = $_POST['end_datetime'] ?? '';

    $booking = $bookingModel->findById($id);
    if (!$booking) {
        json_response(false, 'ไม่พบข้อมูลการจองนี้');
    }
    if ((int) $booking['user_id'] !== current_user_id() && !is_admin()) {
        json_response(false, 'คุณไม่มีสิทธิ์แก้ไขการจองนี้');
    }
    if ($booking['status'] === 'Cancel') {
        json_response(false, 'การจองนี้ถูกยกเลิกไปแล้ว ไม่สามารถแก้ไขได้');
    }

    $startTs = strtotime($start);
    $endTs   = strtotime($end);
    if ($startTs === false || $endTs === false || $endTs <= $startTs) {
        json_response(false, 'ข้อมูลเวลาไม่ถูกต้อง');
    }

    $startDatetime = date('Y-m-d H:i:s', $startTs);
    $endDatetime   = date('Y-m-d H:i:s', $endTs);

    if ($bookingModel->hasOverlap((int) $booking['room_id'], $startDatetime, $endDatetime, $id)) {
        json_response(false, 'ช่วงเวลาใหม่นี้ซ้อนทับกับการจองอื่นของห้องเดียวกัน');
    }

    $bookingModel->updateSchedule($id, $startDatetime, $endDatetime);

    log_activity('UPDATE', 'booking', "เปลี่ยนเวลาการจอง #{$id} เป็น {$startDatetime} - {$endDatetime}");

    json_response(true, 'ปรับเวลาการจองสำเร็จ');
}

/**
 * ยกเลิกการจอง — เจ้าของการจอง หรือ Admin เท่านั้นที่ยกเลิกได้
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_cancel(Booking $bookingModel): void
{
    $id     = (int) ($_POST['id'] ?? 0);
    $reason = sanitize($_POST['reason'] ?? '');

    $booking = $bookingModel->findById($id);
    if (!$booking) {
        json_response(false, 'ไม่พบข้อมูลการจองนี้');
    }
    if ((int) $booking['user_id'] !== current_user_id() && !is_admin()) {
        json_response(false, 'คุณไม่มีสิทธิ์ยกเลิกการจองนี้');
    }
    if ($booking['status'] === 'Cancel') {
        json_response(false, 'การจองนี้ถูกยกเลิกไปแล้ว');
    }

    $bookingModel->updateStatus($id, 'Cancel', current_user_id(), $reason ?: null);

    log_activity('DELETE', 'booking', "ยกเลิกการจอง #{$id}: {$booking['title']}" . ($reason !== '' ? " เหตุผล: {$reason}" : ''));

    json_response(true, 'ยกเลิกการจองสำเร็จ');
}

/**
 * อนุมัติการจอง (Admin เท่านั้น) — เปลี่ยนสถานะจาก Waiting เป็น Approved
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_approve(Booking $bookingModel): void
{
    if (!is_admin()) {
        json_response(false, 'คุณไม่มีสิทธิ์อนุมัติการจอง');
    }

    $id = (int) ($_POST['id'] ?? 0);
    $booking = $bookingModel->findById($id);

    if (!$booking) {
        json_response(false, 'ไม่พบข้อมูลการจองนี้');
    }
    if ($booking['status'] !== 'Waiting') {
        json_response(false, 'สามารถอนุมัติได้เฉพาะรายการที่สถานะ "รอดำเนินการ" เท่านั้น');
    }

    $bookingModel->updateStatus($id, 'Approved');

    log_activity('UPDATE', 'booking', "อนุมัติการจอง #{$id}: {$booking['title']}");

    json_response(true, 'อนุมัติการจองสำเร็จ');
}
