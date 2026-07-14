<?php
/**
 * ============================================================================
 * File: controllers/UserController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller จัดการผู้ใช้งานทั้งหมด (Admin เท่านั้นทุกคำสั่ง)
 *
 *   GET:
 *     - list   : รายการผู้ใช้ พร้อมค้นหา + แบ่งหน้า
 *     - detail : รายละเอียดผู้ใช้ 1 รายการ (ใช้เติมฟอร์มแก้ไข)
 *
 *   POST (multipart/form-data เพราะมีการอัปโหลดรูปโปรไฟล์):
 *     - create        : เพิ่มผู้ใช้ใหม่
 *     - update        : แก้ไขข้อมูลผู้ใช้ (ไม่รวมรหัสผ่าน)
 *     - reset_password: ตั้งรหัสผ่านใหม่ให้ผู้ใช้ (Admin กำหนดเอง)
 *     - delete        : ลบผู้ใช้ (บล็อกหากมีประวัติการจอง / เป็นตัวเอง / เป็น Admin คนสุดท้าย)
 *     - toggle_status  : สลับสถานะเปิด/ปิดการใช้งาน (บล็อกกรณีเดียวกับ delete)
 *
 *   มาตรการความปลอดภัยพิเศษ: ห้าม Admin ลบ/ปิดใช้งานบัญชีตัวเอง
 *   และห้ามลบ/ปิดใช้งาน Admin คนสุดท้ายที่เหลืออยู่ในระบบ (ป้องกันระบบไม่มีใครดูแลถาวร)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/User.php';

require_login();

if (!is_admin()) {
    json_response(false, 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (สำหรับผู้ดูแลระบบเท่านั้น)');
}

$userModel = new User();
$method    = $_SERVER['REQUEST_METHOD'];
$action    = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET') {
    switch ($action) {
        case 'list':
            handle_list($userModel);
            break;
        case 'detail':
            handle_detail($userModel);
            break;
        default:
            json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
    }
} elseif ($method === 'POST') {
    require_csrf($_POST['csrf_token'] ?? null);

    switch ($action) {
        case 'create':
            handle_create($userModel);
            break;
        case 'update':
            handle_update($userModel);
            break;
        case 'reset_password':
            handle_reset_password($userModel);
            break;
        case 'delete':
            handle_delete($userModel);
            break;
        case 'toggle_status':
            handle_toggle_status($userModel);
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
 * ดึงรายชื่อผู้ใช้แบบแบ่งหน้า พร้อมค้นหา
 *
 * @param User $userModel
 * @return void
 */
function handle_list(User $userModel): void
{
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 10;
    $keyword = sanitize($_GET['keyword'] ?? '');
    $offset  = ($page - 1) * $perPage;

    $users      = $userModel->getPaginated($perPage, $offset, $keyword);
    $totalRows  = $userModel->countByKeyword($keyword);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));

    foreach ($users as &$user) {
        $user['avatar_url'] = $user['avatar'] ? UPLOAD_AVATAR_URL . $user['avatar'] : null;
        $user['is_self']    = (int) $user['id'] === current_user_id();
    }
    unset($user);

    json_response(true, '', [
        'users'       => $users,
        'page'        => $page,
        'total_pages' => $totalPages,
        'total_rows'  => $totalRows,
    ]);
}

/**
 * ดึงรายละเอียดผู้ใช้ 1 รายการ (ใช้เติมฟอร์มแก้ไข)
 *
 * @param User $userModel
 * @return void
 */
function handle_detail(User $userModel): void
{
    $id   = (int) ($_GET['id'] ?? 0);
    $user = $userModel->findById($id);

    if (!$user) {
        json_response(false, 'ไม่พบข้อมูลผู้ใช้นี้');
    }

    $user['avatar_url'] = $user['avatar'] ? UPLOAD_AVATAR_URL . $user['avatar'] : null;

    json_response(true, '', $user);
}

// ============================================================================
// POST Handlers
// ============================================================================

/**
 * Validate ข้อมูลฟอร์มผู้ใช้เบื้องต้น (ใช้ร่วมกันทั้ง create และ update)
 * ไม่รวม Validate รหัสผ่าน (แยกจัดการเฉพาะตอน create และ reset_password)
 *
 * @return array{errors: array, data: array}
 */
function validate_user_input(): array
{
    $errors = [];

    $fullname   = sanitize($_POST['fullname'] ?? '');
    $username   = sanitize($_POST['username'] ?? '');
    $role       = ($_POST['role'] ?? '') === 'Admin' ? 'Admin' : 'User';
    $department = sanitize($_POST['department'] ?? '');
    $email      = sanitize($_POST['email'] ?? '');
    $phone      = sanitize($_POST['phone'] ?? '');

    if ($fullname === '') {
        $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
    }
    if ($username === '') {
        $errors[] = 'กรุณากรอกชื่อผู้ใช้ (Username)';
    } elseif (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $username)) {
        $errors[] = 'ชื่อผู้ใช้ต้องเป็นตัวอักษร a-z, ตัวเลข, . หรือ _ ความยาว 3-50 ตัวอักษร';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'รูปแบบอีเมลไม่ถูกต้อง';
    }

    return [
        'errors' => $errors,
        'data'   => [
            'fullname'   => $fullname,
            'username'   => $username,
            'role'       => $role,
            'department' => $department,
            'email'      => $email,
            'phone'      => $phone,
        ],
    ];
}

/**
 * เพิ่มผู้ใช้งานใหม่ พร้อมตั้งรหัสผ่านเริ่มต้นและอัปโหลดรูปโปรไฟล์ (ถ้ามี)
 *
 * @param User $userModel
 * @return void
 */
function handle_create(User $userModel): void
{
    $validation = validate_user_input();
    $errors = $validation['errors'];
    $data   = $validation['data'];

    $password = (string) ($_POST['password'] ?? '');
    if (strlen($password) < 8) {
        $errors[] = 'รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร';
    }

    if ($data['username'] !== '' && $userModel->findByUsername($data['username'])) {
        $errors[] = 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว กรุณาใช้ชื่ออื่น';
    }

    if (!empty($errors)) {
        json_response(false, implode(' / ', $errors));
    }

    $avatarFilename = null;
    if (!empty($_FILES['avatar']['name'])) {
        $uploadResult = upload_image($_FILES['avatar'], UPLOAD_AVATAR_PATH, 'avatar_');
        if (!$uploadResult['success']) {
            json_response(false, $uploadResult['message']);
        }
        $avatarFilename = $uploadResult['filename'];
    }

    $data['password_hash'] = password_hash($password, PASSWORD_BCRYPT);
    $data['avatar']        = $avatarFilename;

    $userId = $userModel->create($data);

    log_activity('CREATE', 'user', "เพิ่มผู้ใช้งานใหม่: {$data['username']} (#{$userId})");

    json_response(true, 'เพิ่มผู้ใช้งานสำเร็จ', ['id' => $userId]);
}

/**
 * แก้ไขข้อมูลผู้ใช้ (ไม่รวมรหัสผ่าน) พร้อมป้องกันการลดสิทธิ์ Admin คนสุดท้ายของระบบ
 *
 * @param User $userModel
 * @return void
 */
function handle_update(User $userModel): void
{
    $id   = (int) ($_POST['id'] ?? 0);
    $user = $userModel->findById($id);

    if (!$user) {
        json_response(false, 'ไม่พบข้อมูลผู้ใช้นี้');
    }

    $validation = validate_user_input();
    $errors = $validation['errors'];
    $data   = $validation['data'];

    if ($data['username'] !== '' && $userModel->findByUsername($data['username'], $id)) {
        $errors[] = 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว กรุณาใช้ชื่ออื่น';
    }

    // ป้องกันการลดสิทธิ์ Admin คนสุดท้ายที่เหลืออยู่ในระบบให้กลายเป็น User ธรรมดา
    if ($user['role'] === 'Admin' && $data['role'] !== 'Admin' && $userModel->countActiveAdmins() <= 1) {
        $errors[] = 'ไม่สามารถลดสิทธิ์ผู้ดูแลระบบคนสุดท้ายได้ ระบบต้องมีผู้ดูแลระบบอย่างน้อย 1 คนเสมอ';
    }

    if (!empty($errors)) {
        json_response(false, implode(' / ', $errors));
    }

    $avatarFilename = null;
    if (!empty($_FILES['avatar']['name'])) {
        $uploadResult = upload_image($_FILES['avatar'], UPLOAD_AVATAR_PATH, 'avatar_');
        if (!$uploadResult['success']) {
            json_response(false, $uploadResult['message']);
        }
        $avatarFilename = $uploadResult['filename'];
        delete_image(UPLOAD_AVATAR_PATH, $user['avatar']);
    }

    $data['avatar'] = $avatarFilename;

    $userModel->update($id, $data);

    log_activity('UPDATE', 'user', "แก้ไขข้อมูลผู้ใช้ #{$id}: {$data['username']}");

    json_response(true, 'บันทึกการแก้ไขสำเร็จ');
}

/**
 * ตั้งรหัสผ่านใหม่ให้ผู้ใช้ (Admin เป็นผู้กำหนดโดยตรง)
 *
 * @param User $userModel
 * @return void
 */
function handle_reset_password(User $userModel): void
{
    $id          = (int) ($_POST['id'] ?? 0);
    $newPassword = (string) ($_POST['new_password'] ?? '');

    $user = $userModel->findById($id);
    if (!$user) {
        json_response(false, 'ไม่พบข้อมูลผู้ใช้นี้');
    }

    if (strlen($newPassword) < 8) {
        json_response(false, 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร');
    }

    $userModel->updatePassword($id, password_hash($newPassword, PASSWORD_BCRYPT));

    log_activity('UPDATE', 'user', "รีเซ็ตรหัสผ่านผู้ใช้ #{$id}: {$user['username']}");

    json_response(true, 'ตั้งรหัสผ่านใหม่สำเร็จ');
}

/**
 * ลบผู้ใช้ — บล็อกหากมีประวัติการจอง, เป็นบัญชีตัวเอง, หรือเป็น Admin คนสุดท้าย
 *
 * @param User $userModel
 * @return void
 */
function handle_delete(User $userModel): void
{
    $id   = (int) ($_POST['id'] ?? 0);
    $user = $userModel->findById($id);

    if (!$user) {
        json_response(false, 'ไม่พบข้อมูลผู้ใช้นี้');
    }
    if ($id === current_user_id()) {
        json_response(false, 'ไม่สามารถลบบัญชีของตัวเองได้');
    }
    if ($user['role'] === 'Admin' && $userModel->countActiveAdmins() <= 1) {
        json_response(false, 'ไม่สามารถลบผู้ดูแลระบบคนสุดท้ายได้ ระบบต้องมีผู้ดูแลระบบอย่างน้อย 1 คนเสมอ');
    }
    if ($userModel->hasBookingHistory($id)) {
        json_response(false, 'ผู้ใช้นี้มีประวัติการจองอยู่ในระบบ ไม่สามารถลบได้ กรุณาใช้ปุ่ม "ปิดการใช้งาน" แทน');
    }

    delete_image(UPLOAD_AVATAR_PATH, $user['avatar']);
    $userModel->delete($id);

    log_activity('DELETE', 'user', "ลบผู้ใช้งาน: {$user['username']} (#{$id})");

    json_response(true, 'ลบผู้ใช้งานสำเร็จ');
}

/**
 * สลับสถานะผู้ใช้ระหว่างเปิด/ปิดการใช้งาน — บล็อกกรณีเดียวกับการลบ (ตนเอง / Admin คนสุดท้าย)
 *
 * @param User $userModel
 * @return void
 */
function handle_toggle_status(User $userModel): void
{
    $id   = (int) ($_POST['id'] ?? 0);
    $user = $userModel->findById($id);

    if (!$user) {
        json_response(false, 'ไม่พบข้อมูลผู้ใช้นี้');
    }
    if ($id === current_user_id()) {
        json_response(false, 'ไม่สามารถปิดการใช้งานบัญชีของตัวเองได้');
    }

    $newStatus = (int) $user['is_active'] === 1 ? 0 : 1;

    if ($newStatus === 0 && $user['role'] === 'Admin' && $userModel->countActiveAdmins() <= 1) {
        json_response(false, 'ไม่สามารถปิดการใช้งานผู้ดูแลระบบคนสุดท้ายได้ ระบบต้องมีผู้ดูแลระบบอย่างน้อย 1 คนเสมอ');
    }

    $userModel->updateStatus($id, $newStatus);

    log_activity('UPDATE', 'user', "เปลี่ยนสถานะผู้ใช้ {$user['username']} เป็น " . ($newStatus === 1 ? 'เปิดใช้งาน' : 'ปิดใช้งาน'));

    json_response(true, $newStatus === 1 ? 'เปิดใช้งานผู้ใช้แล้ว' : 'ปิดใช้งานผู้ใช้แล้ว', ['is_active' => $newStatus]);
}
