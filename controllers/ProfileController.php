<?php
/**
 * ============================================================================
 * File: controllers/ProfileController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller จัดการโปรไฟล์ส่วนตัวของผู้ใช้ที่ Login อยู่ (ทุก Role ใช้ได้)
 *
 *   POST (multipart/form-data เพราะมีการอัปโหลดรูปโปรไฟล์):
 *     - update_profile  : แก้ไขข้อมูลส่วนตัว (ชื่อ, อีเมล, เบอร์โทร, แผนก, รูปโปรไฟล์)
 *     - change_password : เปลี่ยนรหัสผ่านของตัวเอง (ต้องกรอกรหัสผ่านปัจจุบันให้ถูกต้องก่อน)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/User.php';

require_login();

$userModel = new User();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'ไม่อนุญาตให้เข้าถึงในรูปแบบนี้');
}

require_csrf($_POST['csrf_token'] ?? null);

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'update_profile':
        handle_update_profile($userModel);
        break;
    case 'change_password':
        handle_change_password($userModel);
        break;
    default:
        json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
}

/**
 * แก้ไขข้อมูลโปรไฟล์ของตัวเอง (ไม่รวม Username/Role ซึ่งแก้ได้เฉพาะผ่าน Admin เท่านั้น)
 *
 * @param User $userModel
 * @return void
 */
function handle_update_profile(User $userModel): void
{
    $id = current_user_id();

    $fullname   = sanitize($_POST['fullname'] ?? '');
    $email      = sanitize($_POST['email'] ?? '');
    $phone      = sanitize($_POST['phone'] ?? '');
    $department = sanitize($_POST['department'] ?? '');

    if ($fullname === '') {
        json_response(false, 'กรุณากรอกชื่อ-นามสกุล');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(false, 'รูปแบบอีเมลไม่ถูกต้อง');
    }

    $avatarFilename = null;
    if (!empty($_FILES['avatar']['name'])) {
        $current = $userModel->findById($id);
        $uploadResult = upload_image($_FILES['avatar'], UPLOAD_AVATAR_PATH, 'avatar_');
        if (!$uploadResult['success']) {
            json_response(false, $uploadResult['message']);
        }
        $avatarFilename = $uploadResult['filename'];
        delete_image(UPLOAD_AVATAR_PATH, $current['avatar'] ?? null);
    }

    $userModel->updateOwnProfile($id, [
        'fullname'   => $fullname,
        'email'      => $email,
        'phone'      => $phone,
        'department' => $department,
        'avatar'     => $avatarFilename,
    ]);

    // อัปเดตค่าใน Session ทันที เพื่อให้ Topbar/Sidebar แสดงชื่อ-รูปใหม่โดยไม่ต้อง Login ใหม่
    $_SESSION['fullname']   = $fullname;
    $_SESSION['department'] = $department;
    if ($avatarFilename !== null) {
        $_SESSION['avatar'] = $avatarFilename;
    }

    log_activity('UPDATE', 'user', "แก้ไขโปรไฟล์ตัวเอง: {$fullname}");

    json_response(true, 'บันทึกโปรไฟล์สำเร็จ');
}

/**
 * เปลี่ยนรหัสผ่านของตัวเอง — ต้องกรอกรหัสผ่านปัจจุบันให้ถูกต้องก่อนเสมอ (ป้องกันคนอื่นใช้เครื่องที่ยัง Login ค้าง)
 *
 * @param User $userModel
 * @return void
 */
function handle_change_password(User $userModel): void
{
    $id              = current_user_id();
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword     = (string) ($_POST['new_password'] ?? '');

    $user = $userModel->findByIdWithPassword($id);
    if (!$user || !password_verify($currentPassword, $user['password'])) {
        json_response(false, 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
    }

    if (strlen($newPassword) < 8) {
        json_response(false, 'รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร');
    }

    $userModel->updatePassword($id, password_hash($newPassword, PASSWORD_BCRYPT));

    log_activity('UPDATE', 'user', 'เปลี่ยนรหัสผ่านของตัวเอง');

    json_response(true, 'เปลี่ยนรหัสผ่านสำเร็จ');
}
