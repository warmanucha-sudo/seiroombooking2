<?php
/**
 * ============================================================================
 * File: controllers/RoomController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller จัดการห้องประชุมทั้งหมด (Admin เท่านั้นทุกคำสั่ง)
 *
 *   GET:
 *     - list   : รายการห้อง พร้อมค้นหา + แบ่งหน้า
 *     - detail : รายละเอียดห้อง 1 รายการ (ใช้เติมฟอร์มแก้ไข)
 *
 *   POST (multipart/form-data เพราะมีการอัปโหลดรูปภาพ):
 *     - create        : เพิ่มห้องใหม่
 *     - update        : แก้ไขห้อง
 *     - delete        : ลบห้อง (บล็อกหากมีประวัติการจองอยู่)
 *     - toggle_status : สลับสถานะ Active/Disable
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/Room.php';

require_login();

// ทุกคำสั่งในไฟล์นี้ใช้ได้เฉพาะ Admin เท่านั้น (ตอบกลับ JSON แทนการ Redirect เพราะเป็น AJAX ล้วน)
if (!is_admin()) {
    json_response(false, 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (สำหรับผู้ดูแลระบบเท่านั้น)');
}

$roomModel = new Room();
$method    = $_SERVER['REQUEST_METHOD'];
$action    = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET') {
    switch ($action) {
        case 'list':
            handle_list($roomModel);
            break;
        case 'detail':
            handle_detail($roomModel);
            break;
        default:
            json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
    }
} elseif ($method === 'POST') {
    require_csrf($_POST['csrf_token'] ?? null);

    switch ($action) {
        case 'create':
            handle_create($roomModel);
            break;
        case 'update':
            handle_update($roomModel);
            break;
        case 'delete':
            handle_delete($roomModel);
            break;
        case 'toggle_status':
            handle_toggle_status($roomModel);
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
 * ดึงรายการห้องประชุมแบบแบ่งหน้า พร้อมค้นหาจากชื่อห้อง/ที่ตั้ง
 *
 * @param Room $roomModel
 * @return void
 */
function handle_list(Room $roomModel): void
{
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 10;
    $keyword = sanitize($_GET['keyword'] ?? '');
    $offset  = ($page - 1) * $perPage;

    $rooms      = $roomModel->getPaginated($perPage, $offset, $keyword);
    $totalRows  = $roomModel->countByKeyword($keyword);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));

    // แนบ URL รูปภาพเต็มให้พร้อมใช้งานฝั่ง Client เลย ไม่ต้องประกอบเองใน JavaScript
    foreach ($rooms as &$room) {
        $room['image_url'] = $room['image'] ? UPLOAD_ROOM_URL . $room['image'] : null;
    }
    unset($room);

    json_response(true, '', [
        'rooms'       => $rooms,
        'page'        => $page,
        'total_pages' => $totalPages,
        'total_rows'  => $totalRows,
    ]);
}

/**
 * ดึงรายละเอียดห้องประชุม 1 รายการ (ใช้เติมฟอร์มแก้ไข)
 *
 * @param Room $roomModel
 * @return void
 */
function handle_detail(Room $roomModel): void
{
    $id   = (int) ($_GET['id'] ?? 0);
    $room = $roomModel->findById($id);

    if (!$room) {
        json_response(false, 'ไม่พบข้อมูลห้องประชุมนี้');
    }

    $room['image_url'] = $room['image'] ? UPLOAD_ROOM_URL . $room['image'] : null;

    json_response(true, '', $room);
}

// ============================================================================
// POST Handlers
// ============================================================================

/**
 * Validate ข้อมูลฟอร์มห้องประชุมเบื้องต้น (ใช้ร่วมกันทั้ง create และ update)
 *
 * @return array{errors: array, data: array}
 */
function validate_room_input(): array
{
    $errors = [];

    $roomName       = sanitize($_POST['room_name'] ?? '');
    $location       = sanitize($_POST['location'] ?? '');
    $capacity       = (int) ($_POST['capacity'] ?? 0);
    $description    = sanitize($_POST['description'] ?? '');
    $caretakerName  = sanitize($_POST['caretaker_name'] ?? '');
    $caretakerPhone = preg_replace('/\D/', '', $_POST['caretaker_phone'] ?? ''); // ตัดอักขระที่ไม่ใช่ตัวเลขทิ้งทั้งหมด
    $color          = sanitize($_POST['color'] ?? '#0d6efd');

    if ($roomName === '') {
        $errors[] = 'กรุณากรอกชื่อห้องประชุม';
    }
    if ($capacity <= 0) {
        $errors[] = 'จำนวนที่นั่งต้องมากกว่า 0';
    }
    if ($caretakerPhone !== '' && !preg_match('/^[0-9]{10}$/', $caretakerPhone)) {
        $errors[] = 'เบอร์โทรผู้ดูแลห้องต้องเป็นตัวเลข 10 หลักเท่านั้น';
    }
    if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
        $color = '#0d6efd'; // หากค่าสีผิดรูปแบบ ใช้ค่าเริ่มต้นแทนเงียบๆ แทนการปฏิเสธทั้งฟอร์ม
    }

    return [
        'errors' => $errors,
        'data'   => [
            'room_name'        => $roomName,
            'location'         => $location,
            'capacity'         => $capacity,
            'description'      => $description,
            'caretaker_name'   => $caretakerName !== '' ? $caretakerName : null,
            'caretaker_phone'  => $caretakerPhone !== '' ? $caretakerPhone : null,
            'color'            => $color,
        ],
    ];
}

/**
 * เพิ่มห้องประชุมใหม่ พร้อมอัปโหลดรูปภาพ (ถ้ามี)
 *
 * @param Room $roomModel
 * @return void
 */
function handle_create(Room $roomModel): void
{
    $validation = validate_room_input();
    if (!empty($validation['errors'])) {
        json_response(false, implode(' / ', $validation['errors']));
    }
    $data = $validation['data'];

    $imageFilename = null;
    if (!empty($_FILES['image']['name'])) {
        $uploadResult = upload_image($_FILES['image'], UPLOAD_ROOM_PATH, 'room_');
        if (!$uploadResult['success']) {
            json_response(false, $uploadResult['message']);
        }
        $imageFilename = $uploadResult['filename'];
    }

    $data['image']  = $imageFilename;
    $data['status'] = 'Active';

    $roomId = $roomModel->create($data);

    log_activity('CREATE', 'room', "เพิ่มห้องประชุมใหม่: {$data['room_name']} (#{$roomId})");

    json_response(true, 'เพิ่มห้องประชุมสำเร็จ', ['id' => $roomId]);
}

/**
 * แก้ไขห้องประชุม พร้อมเปลี่ยนรูปภาพ (ถ้ามีการอัปโหลดใหม่)
 *
 * @param Room $roomModel
 * @return void
 */
function handle_update(Room $roomModel): void
{
    $id   = (int) ($_POST['id'] ?? 0);
    $room = $roomModel->findById($id);

    if (!$room) {
        json_response(false, 'ไม่พบข้อมูลห้องประชุมนี้');
    }

    $validation = validate_room_input();
    if (!empty($validation['errors'])) {
        json_response(false, implode(' / ', $validation['errors']));
    }
    $data = $validation['data'];

    $imageFilename = null; // null = ไม่เปลี่ยนรูปเดิม
    if (!empty($_FILES['image']['name'])) {
        $uploadResult = upload_image($_FILES['image'], UPLOAD_ROOM_PATH, 'room_');
        if (!$uploadResult['success']) {
            json_response(false, $uploadResult['message']);
        }
        $imageFilename = $uploadResult['filename'];
        // ลบไฟล์รูปเดิมทิ้ง เพื่อไม่ให้ไฟล์ขยะสะสมบน Server
        delete_image(UPLOAD_ROOM_PATH, $room['image']);
    }

    $data['image'] = $imageFilename;

    $roomModel->update($id, $data);

    log_activity('UPDATE', 'room', "แก้ไขห้องประชุม #{$id}: {$data['room_name']}");

    json_response(true, 'บันทึกการแก้ไขสำเร็จ');
}

/**
 * ลบห้องประชุม — บล็อกทันทีหากห้องนี้มีประวัติการจองอยู่แล้ว (ป้องกันข้อมูลรายงานเสียหาย)
 *
 * @param Room $roomModel
 * @return void
 */
function handle_delete(Room $roomModel): void
{
    $id   = (int) ($_POST['id'] ?? 0);
    $room = $roomModel->findById($id);

    if (!$room) {
        json_response(false, 'ไม่พบข้อมูลห้องประชุมนี้');
    }

    if ($roomModel->hasBookingHistory($id)) {
        json_response(false, 'ห้องนี้มีประวัติการจองอยู่ในระบบ ไม่สามารถลบได้ กรุณาใช้ปุ่ม "ปิดการใช้งาน" แทน');
    }

    delete_image(UPLOAD_ROOM_PATH, $room['image']);
    $roomModel->delete($id);

    log_activity('DELETE', 'room', "ลบห้องประชุม: {$room['room_name']} (#{$id})");

    json_response(true, 'ลบห้องประชุมสำเร็จ');
}

/**
 * สลับสถานะห้องประชุมระหว่าง Active และ Disable
 *
 * @param Room $roomModel
 * @return void
 */
function handle_toggle_status(Room $roomModel): void
{
    $id   = (int) ($_POST['id'] ?? 0);
    $room = $roomModel->findById($id);

    if (!$room) {
        json_response(false, 'ไม่พบข้อมูลห้องประชุมนี้');
    }

    $newStatus = $room['status'] === 'Active' ? 'Disable' : 'Active';
    $roomModel->updateStatus($id, $newStatus);

    log_activity('UPDATE', 'room', "เปลี่ยนสถานะห้องประชุม {$room['room_name']} เป็น {$newStatus}");

    json_response(true, $newStatus === 'Active' ? 'เปิดใช้งานห้องประชุมแล้ว' : 'ปิดใช้งานห้องประชุมแล้ว', ['status' => $newStatus]);
}
