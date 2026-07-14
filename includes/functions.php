<?php
/**
 * ============================================================================
 * File: includes/functions.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   รวมฟังก์ชันช่วยเหลือ (Helper Functions) ที่ใช้ร่วมกันทั่วทั้งระบบ
 *   ครอบคลุม: การป้องกัน XSS/CSRF, การจัดการ Session/สิทธิ์การใช้งาน,
 *   Flash Message, การแปลงวันที่ไทย, การอัปโหลดไฟล์, Activity Log, และ AJAX Response
 * ============================================================================
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';

// ============================================================================
// กลุ่มฟังก์ชัน: ความปลอดภัย (Security)
// ============================================================================

/**
 * ทำความสะอาดข้อมูลที่รับเข้ามาจากผู้ใช้ (ป้องกัน XSS)
 * ตัดช่องว่างหัวท้าย, ลบ Tag HTML, แปลงอักขระพิเศษเป็น HTML Entities
 *
 * @param string $data ข้อมูลดิบที่รับมาจาก Form/AJAX
 * @return string ข้อมูลที่ผ่านการทำความสะอาดแล้ว
 */
function sanitize(string $data): string
{
    $data = trim($data);
    $data = strip_tags($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * สร้าง CSRF Token และเก็บไว้ใน Session (ใช้ครั้งเดียวต่อ Session จนกว่าจะหมดอายุ)
 * นำ Token นี้ไปฝังในทุกฟอร์ม เพื่อป้องกัน Cross-Site Request Forgery
 *
 * @return string CSRF Token
 */
function generate_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * ตรวจสอบความถูกต้องของ CSRF Token ที่ส่งมาจาก Client
 * ใช้ hash_equals() เพื่อป้องกัน Timing Attack
 *
 * @param string|null $token Token ที่ส่งมาจาก Form หรือ Header ของ AJAX
 * @return bool true หากถูกต้อง, false หากไม่ถูกต้องหรือไม่มี Token ใน Session
 */
function verify_csrf_token(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * ตรวจสอบ CSRF Token และหยุดการทำงานทันทีพร้อมส่ง JSON Error กลับไป หากไม่ถูกต้อง
 * เรียกใช้ที่ต้นไฟล์ Controller ทุกไฟล์ที่รับข้อมูลแบบ POST ผ่าน AJAX
 *
 * @param string|null $token Token ที่ส่งมาจาก Client
 * @return void
 */
function require_csrf(?string $token): void
{
    if (!verify_csrf_token($token)) {
        json_response(false, 'CSRF Token ไม่ถูกต้อง หรือ Session หมดอายุ กรุณารีเฟรชหน้าเว็บใหม่');
    }
}

// ============================================================================
// กลุ่มฟังก์ชัน: การยืนยันตัวตนและสิทธิ์การใช้งาน (Authentication & Authorization)
// ============================================================================

/**
 * ตรวจสอบว่าผู้ใช้ Login อยู่หรือไม่
 *
 * @return bool
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/**
 * ตรวจสอบว่าผู้ใช้ปัจจุบันมีสิทธิ์เป็น Admin หรือไม่
 *
 * @return bool
 */
function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'Admin';
}

/**
 * บังคับให้ผู้ใช้ต้อง Login ก่อนเข้าถึงหน้านี้ หากยังไม่ Login จะ Redirect ไปหน้า Login ทันที
 *
 * @return void
 */
function require_login(): void
{
    if (!is_logged_in()) {
        redirect(APP_URL . '/login.php');
    }
}

/**
 * บังคับให้ผู้ใช้ต้องเป็น Admin เท่านั้นจึงเข้าถึงหน้านี้ได้
 * หากไม่ใช่ Admin จะแสดงข้อความปฏิเสธและ Redirect กลับ Dashboard
 *
 * @return void
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('error', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
        redirect(APP_URL . '/views/dashboard/index.php');
    }
}

/**
 * ดึงรหัสผู้ใช้ (user_id) ที่ Login อยู่ในปัจจุบัน
 *
 * @return int|null
 */
function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/**
 * ดึงข้อมูลผู้ใช้ที่ Login อยู่ในปัจจุบันแบบสรุป (จาก Session ไม่ Query ฐานข้อมูลซ้ำ)
 *
 * @return array{id:int,username:string,fullname:string,role:string,department:string}|null
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'         => (int) $_SESSION['user_id'],
        'username'   => $_SESSION['username'] ?? '',
        'fullname'   => $_SESSION['fullname'] ?? '',
        'role'       => $_SESSION['role'] ?? 'User',
        'department' => $_SESSION['department'] ?? '',
        'avatar'     => $_SESSION['avatar'] ?? null,
    ];
}

// ============================================================================
// กลุ่มฟังก์ชัน: การนำทางและข้อความแจ้งเตือน (Redirect & Flash Message)
// ============================================================================

/**
 * Redirect ไปยัง URL ที่กำหนด แล้วหยุดการทำงานของ Script ทันที
 *
 * @param string $url ปลายทางที่ต้องการ Redirect ไป
 * @return void
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * เก็บข้อความแจ้งเตือนไว้ใน Session เพื่อแสดงผลในหน้าถัดไปหลัง Redirect (Flash Message)
 *
 * @param string $type    ประเภทข้อความ: success, error, warning, info
 * @param string $message เนื้อหาข้อความที่ต้องการแสดง
 * @return void
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * ดึงข้อความแจ้งเตือนที่เก็บไว้ออกมาแสดง แล้วลบทิ้งทันที (แสดงได้ครั้งเดียว)
 *
 * @return array{type:string,message:string}|null
 */
function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// ============================================================================
// กลุ่มฟังก์ชัน: AJAX Response
// ============================================================================

/**
 * ส่งค่ากลับไปยัง Client ในรูปแบบ JSON มาตรฐานของระบบ แล้วหยุดการทำงานทันที
 * ใช้กับทุก Controller ที่รับ Request แบบ AJAX
 *
 * @param bool   $success สถานะความสำเร็จของคำสั่ง
 * @param string $message ข้อความอธิบายผลลัพธ์
 * @param array  $data    ข้อมูลเพิ่มเติมที่ต้องการส่งกลับ (เช่น ข้อมูลที่เพิ่ง Insert)
 * @return void
 */
function json_response(bool $success, string $message = '', array $data = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// กลุ่มฟังก์ชัน: วันที่แบบไทย (Thai Date Formatting)
// ============================================================================

/**
 * แปลงวันที่จากรูปแบบฐานข้อมูล (Y-m-d H:i:s) ให้เป็นวันที่ภาษาไทยแบบอ่านง่าย
 * ตัวอย่าง: 2026-07-13 09:30:00 -> "13 กรกฎาคม 2569" หรือ "13 กรกฎาคม 2569 09:30 น."
 *
 * @param string $datetime  วันที่รูปแบบฐานข้อมูล
 * @param bool   $withTime  true = แสดงเวลาด้วย, false = แสดงเฉพาะวันที่
 * @return string
 */
function thai_date(string $datetime, bool $withTime = false): string
{
    $months = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return '-';
    }

    $day       = (int) date('j', $timestamp);
    $month     = (int) date('n', $timestamp);
    $buddhistYear = (int) date('Y', $timestamp) + 543;

    $result = "{$day} {$months[$month]} {$buddhistYear}";

    if ($withTime) {
        $result .= ' ' . date('H:i', $timestamp) . ' น.';
    }

    return $result;
}

/**
 * แปลงตัวเลขปี ค.ศ. เป็น พ.ศ.
 *
 * @param int $christianYear
 * @return int
 */
function to_buddhist_year(int $christianYear): int
{
    return $christianYear + 543;
}

// ============================================================================
// กลุ่มฟังก์ชัน: Activity Log
// ============================================================================

/**
 * บันทึกประวัติการใช้งานระบบลงตาราง activity_logs
 * เรียกใช้ทุกครั้งที่มีการ Login, Logout, เพิ่ม/แก้ไข/ลบข้อมูล หรือทำรายการจอง
 *
 * @param string $action      ประเภทการกระทำ เช่น LOGIN, LOGOUT, CREATE, UPDATE, DELETE, BOOKING
 * @param string $module      โมดูลที่เกี่ยวข้อง เช่น user, room, booking, auth
 * @param string $description รายละเอียดการกระทำที่มนุษย์อ่านเข้าใจได้
 * @return void
 */
function log_activity(string $action, string $module, string $description): void
{
    try {
        $pdo = Database::getInstance()->getConnection();
        $sql = "INSERT INTO activity_logs (user_id, action, module, description, ip_address, user_agent, created_at)
                VALUES (:user_id, :action, :module, :description, :ip_address, :user_agent, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id'     => current_user_id(),
            ':action'      => $action,
            ':module'      => $module,
            ':description' => $description,
            ':ip_address'  => get_client_ip(),
            ':user_agent'  => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        ]);
    } catch (Exception $e) {
        // การบันทึก Log ไม่ควรทำให้ระบบหลักหยุดทำงาน จึงดักจับ Error ไว้เฉยๆ และบันทึกลง error_log แทน
        error_log('log_activity failed: ' . $e->getMessage());
    }
}

/**
 * ดึง IP Address จริงของผู้ใช้งาน (รองรับกรณีอยู่หลัง Proxy/Load Balancer)
 *
 * @return string
 */
function get_client_ip(): string
{
    $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ipList = explode(',', $_SERVER[$key]);
            return trim($ipList[0]);
        }
    }
    return '0.0.0.0';
}

// ============================================================================
// กลุ่มฟังก์ชัน: อัปโหลดไฟล์รูปภาพ (Image Upload)
// ============================================================================

/**
 * อัปโหลดไฟล์รูปภาพอย่างปลอดภัย พร้อมตรวจสอบชนิดไฟล์และขนาดไฟล์
 * ตั้งชื่อไฟล์ใหม่แบบสุ่มเสมอ เพื่อป้องกันการเดาชื่อไฟล์และการเขียนทับไฟล์เดิม
 *
 * @param array  $file      ค่าจาก $_FILES['field_name']
 * @param string $targetDir พาธปลายทางที่จะเก็บไฟล์ (ต้องลงท้ายด้วย /)
 * @param string $prefix    คำนำหน้าชื่อไฟล์ เช่น 'room_', 'avatar_'
 * @return array{success:bool,message:string,filename:?string}
 */
function upload_image(array $file, string $targetDir, string $prefix = ''): array
{
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'message' => 'ไม่พบไฟล์ที่อัปโหลด', 'filename' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'เกิดข้อผิดพลาดระหว่างอัปโหลดไฟล์', 'filename' => null];
    }

    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'message' => 'ขนาดไฟล์ต้องไม่เกิน 2MB', 'filename' => null];
    }

    // ตรวจสอบชนิดไฟล์จริงจากเนื้อหาไฟล์ (ไม่เชื่อ Extension ที่ Client ส่งมาเพียงอย่างเดียว)
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, UPLOAD_ALLOWED_TYPES, true)) {
        return ['success' => false, 'message' => 'รองรับเฉพาะไฟล์รูปภาพ JPG, PNG, WEBP เท่านั้น', 'filename' => null];
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $extensionMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $extension    = $extensionMap[$mimeType];
    $newFilename  = $prefix . bin2hex(random_bytes(12)) . '.' . $extension;
    $destination  = rtrim($targetDir, '/') . '/' . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'message' => 'ไม่สามารถบันทึกไฟล์ลงเซิร์ฟเวอร์ได้', 'filename' => null];
    }

    return ['success' => true, 'message' => 'อัปโหลดสำเร็จ', 'filename' => $newFilename];
}

/**
 * ลบไฟล์รูปภาพเดิมออกจากเซิร์ฟเวอร์ (ใช้ตอนแก้ไข/ลบข้อมูลที่มีรูปภาพแนบ)
 *
 * @param string $directory พาธโฟลเดอร์ที่เก็บไฟล์
 * @param string|null $filename ชื่อไฟล์ที่ต้องการลบ
 * @return void
 */
function delete_image(string $directory, ?string $filename): void
{
    if (empty($filename)) {
        return;
    }
    $path = rtrim($directory, '/') . '/' . basename($filename);
    if (is_file($path)) {
        unlink($path);
    }
}

/**
 * ดึงค่า Settings ปัจจุบันของระบบจากฐานข้อมูล (Cache ไว้ในตัวแปร static ไม่ให้ Query ซ้ำในหน้าเดียวกัน)
 *
 * @return array
 */
function get_app_settings(): array
{
    static $settings = null;
    if ($settings === null) {
        try {
            $pdo = Database::getInstance()->getConnection();
            $stmt = $pdo->query('SELECT * FROM settings ORDER BY id ASC LIMIT 1');
            $settings = $stmt->fetch() ?: [];
        } catch (Exception $e) {
            $settings = [];
        }
    }
    return $settings;
}

/**
 * ดึงชื่อองค์กร/บริษัทที่ใช้แสดงผล — ใช้ค่าจากหน้า Settings ถ้ามีการตั้งค่าไว้ มิฉะนั้น Fallback เป็น APP_NAME
 *
 * @return string
 */
function app_display_name(): string
{
    $settings = get_app_settings();
    return !empty($settings['company_name']) ? $settings['company_name'] : APP_NAME;
}

/**
 * ดึง URL โลโก้ที่อัปโหลดไว้จากหน้า Settings (คืนค่า null หากยังไม่ได้อัปโหลด ให้ใช้ไอคอนเริ่มต้นแทน)
 *
 * @return string|null
 */
function app_logo_url(): ?string
{
    $settings = get_app_settings();
    return !empty($settings['logo']) ? UPLOAD_LOGO_URL . $settings['logo'] : null;
}

// ============================================================================
// กลุ่มฟังก์ชัน: การจดจำค่าฟอร์มเดิมเมื่อ Validation ไม่ผ่าน (Old Input)
// ============================================================================

/**
 * เก็บข้อมูลฟอร์มเดิมไว้ใน Session เพื่อแสดงกลับให้ผู้ใช้เมื่อ Validation ไม่ผ่าน
 *
 * @param array $data ข้อมูลฟอร์มทั้งหมด (มักมาจาก $_POST)
 * @return void
 */
function set_old_input(array $data): void
{
    $_SESSION['old_input'] = $data;
}

/**
 * ดึงค่าฟอร์มเดิมที่เคยกรอกไว้ (ใช้ตอน Re-render ฟอร์มหลัง Validation ผิดพลาด)
 *
 * @param string $key
 * @param string $default
 * @return string
 */
function old(string $key, string $default = ''): string
{
    return htmlspecialchars($_SESSION['old_input'][$key] ?? $default, ENT_QUOTES, 'UTF-8');
}

/**
 * ล้างข้อมูลฟอร์มเดิมที่เก็บไว้ทิ้ง (เรียกหลังจากแสดงผลแล้ว หรือหลัง Submit สำเร็จ)
 *
 * @return void
 */
function clear_old_input(): void
{
    unset($_SESSION['old_input']);
}
