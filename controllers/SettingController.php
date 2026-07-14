<?php
/**
 * ============================================================================
 * File: controllers/SettingController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller จัดการบันทึกค่าตั้งค่าระบบ (Admin เท่านั้น)
 *
 *   POST (multipart/form-data เพราะมีการอัปโหลดโลโก้):
 *     - update : บันทึกค่าตั้งค่าทั้งหมด
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/Setting.php';

require_login();

if (!is_admin()) {
    json_response(false, 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (สำหรับผู้ดูแลระบบเท่านั้น)');
}

$settingModel = new Setting();
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $action !== 'update') {
    json_response(false, 'ไม่พบคำสั่งที่ต้องการ');
}

require_csrf($_POST['csrf_token'] ?? null);

$companyName = sanitize($_POST['company_name'] ?? '');
$timezone    = sanitize($_POST['timezone'] ?? 'Asia/Bangkok');
$language    = ($_POST['language'] ?? 'th') === 'en' ? 'en' : 'th';
$dateFormat  = ($_POST['date_format'] ?? 'thai') === 'ad' ? 'ad' : 'thai';

if ($companyName === '') {
    json_response(false, 'กรุณากรอกชื่อองค์กร/บริษัท');
}

$logoFilename = null;
if (!empty($_FILES['logo']['name'])) {
    $current = $settingModel->get();
    $uploadResult = upload_image($_FILES['logo'], UPLOAD_LOGO_PATH, 'logo_');
    if (!$uploadResult['success']) {
        json_response(false, $uploadResult['message']);
    }
    $logoFilename = $uploadResult['filename'];
    delete_image(UPLOAD_LOGO_PATH, $current['logo'] ?? null);
}

$settingModel->update([
    'company_name' => $companyName,
    'timezone'     => $timezone,
    'language'     => $language,
    'date_format'  => $dateFormat,
    'logo'         => $logoFilename,
]);

log_activity('UPDATE', 'setting', "แก้ไขค่าตั้งค่าระบบ: ชื่อองค์กร={$companyName}");

json_response(true, 'บันทึกค่าตั้งค่าสำเร็จ');
