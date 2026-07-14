<?php
/**
 * ============================================================================
 * File: controllers/AuthController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller จัดการการเข้าสู่ระบบ (Login) รับ Request แบบ AJAX (POST) เท่านั้น
 *   จาก views/login/index.php ตอบกลับเป็น JSON เสมอผ่าน json_response()
 *
 *   ขั้นตอนการทำงาน:
 *     1. ตรวจสอบ CSRF Token
 *     2. ตรวจสอบว่าถูกล็อกจากการพยายาม Login ผิดหลายครั้งหรือไม่ (Brute-force Protection)
 *     3. Validate ข้อมูลนำเข้า
 *     4. ตรวจสอบ Username/Password กับฐานข้อมูล (password_verify แบบ bcrypt)
 *     5. สร้าง Session และ (ถ้าเลือก) Remember Me Cookie
 *     6. บันทึก Activity Log และตอบกลับ Client เป็น JSON
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';

// อนุญาตเฉพาะ Method POST เท่านั้น ป้องกันการเรียกไฟล์นี้ตรงๆ ผ่าน URL
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, 'ไม่อนุญาตให้เข้าถึงในรูปแบบนี้');
}

// หากผู้ใช้ Login อยู่แล้ว ไม่ต้องประมวลผลซ้ำ ส่ง Redirect กลับไปเลย
if (is_logged_in()) {
    json_response(true, 'คุณเข้าสู่ระบบอยู่แล้ว', ['redirect' => APP_URL . '/views/dashboard/index.php']);
}

/**
 * ตรวจสอบว่า IP ปัจจุบันถูกล็อกชั่วคราวจากการพยายาม Login ผิดหลายครั้งหรือไม่
 * นับจากประวัติ LOGIN_FAILED ในตาราง activity_logs ภายใน 15 นาทีล่าสุด
 * (ใช้ activity_logs ที่มีอยู่แล้วแทนการสร้างตารางใหม่)
 * ล็อกเมื่อพยายามผิดตั้งแต่ 5 ครั้งขึ้นไปภายในช่วงเวลาดังกล่าว
 *
 * @return bool true หากถูกล็อก
 */
function is_login_locked_out(): bool
{
    try {
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS attempts
             FROM activity_logs
             WHERE action = 'LOGIN_FAILED'
               AND ip_address = :ip
               AND created_at > (NOW() - INTERVAL 15 MINUTE)"
        );
        $stmt->execute([':ip' => get_client_ip()]);
        $result = $stmt->fetch();
        return (int) ($result['attempts'] ?? 0) >= 5;
    } catch (Exception $e) {
        error_log('is_login_locked_out failed: ' . $e->getMessage());
        // หากตรวจสอบไม่ได้เพราะปัญหาระบบ ไม่ควรบล็อกผู้ใช้ที่บริสุทธิ์
        return false;
    }
}

// 1) ตรวจสอบ CSRF Token ก่อนทำอย่างอื่นทั้งหมด
require_csrf($_POST['csrf_token'] ?? null);

// 2) ตรวจสอบ Brute-force Lockout
if (is_login_locked_out()) {
    log_activity('LOGIN_BLOCKED', 'auth', 'ถูกบล็อกชั่วคราวจากการพยายามเข้าสู่ระบบผิดหลายครั้ง');
    json_response(false, 'พยายามเข้าสู่ระบบผิดพลาดหลายครั้งเกินไป กรุณาลองใหม่อีกครั้งใน 15 นาที');
}

$username = sanitize($_POST['username'] ?? '');
$password = (string) ($_POST['password'] ?? ''); // ไม่ sanitize password เพราะอาจมีอักขระพิเศษที่ตั้งใจใช้จริง
$remember = isset($_POST['remember']) && $_POST['remember'] === '1';

// 3) Validate ข้อมูลนำเข้าเบื้องต้น
$errors = [];
if ($username === '') {
    $errors[] = 'กรุณากรอกชื่อผู้ใช้';
}
if ($password === '') {
    $errors[] = 'กรุณากรอกรหัสผ่าน';
}
if (!empty($errors)) {
    json_response(false, implode(' / ', $errors));
}

// 4) ตรวจสอบ Username/Password กับฐานข้อมูล
try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare(
        'SELECT id, fullname, username, password, role, department, avatar, is_active
         FROM users WHERE username = :username LIMIT 1'
    );
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    // ใช้ข้อความ Error แบบเดียวกันทั้งกรณี "ไม่พบผู้ใช้" และ "รหัสผ่านผิด"
    // เพื่อไม่เปิดเผยว่า Username นี้มีอยู่ในระบบหรือไม่ (ป้องกัน User Enumeration)
    if (!$user || !password_verify($password, $user['password'])) {
        log_activity('LOGIN_FAILED', 'auth', "เข้าสู่ระบบไม่สำเร็จ: username={$username}");
        json_response(false, 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
    }

    if ((int) $user['is_active'] !== 1) {
        log_activity('LOGIN_FAILED', 'auth', "บัญชีถูกระงับ: username={$username}");
        json_response(false, 'บัญชีนี้ถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ');
    }

    // 5) เข้าสู่ระบบสำเร็จ -> สุ่ม Session ID ใหม่ป้องกัน Session Fixation
    session_regenerate_id(true);

    $_SESSION['user_id']         = $user['id'];
    $_SESSION['username']        = $user['username'];
    $_SESSION['fullname']        = $user['fullname'];
    $_SESSION['role']            = $user['role'];
    $_SESSION['department']      = $user['department'];
    $_SESSION['avatar']          = $user['avatar'];
    $_SESSION['fingerprint']     = rbs_fingerprint();
    $_SESSION['last_regenerate'] = time();

    // อัปเดตเวลา Login ล่าสุด
    $updateStmt = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
    $updateStmt->execute([':id' => $user['id']]);

    // 6) Remember Me: สร้าง Token สุ่ม เก็บดิบไว้ที่ Cookie ฝั่ง Client เก็บ Hash (SHA-256) ไว้ในฐานข้อมูล
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $hashedToken = hash('sha256', $token);

        $tokenStmt = $pdo->prepare('UPDATE users SET remember_token = :token WHERE id = :id');
        $tokenStmt->execute([':token' => $hashedToken, ':id' => $user['id']]);

        setcookie(
            REMEMBER_COOKIE_NAME,
            $token,
            [
                'expires'  => time() + REMEMBER_COOKIE_LIFETIME,
                'path'     => '/',
                'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }

    log_activity('LOGIN', 'auth', "เข้าสู่ระบบสำเร็จ: username={$username}");

    json_response(true, 'เข้าสู่ระบบสำเร็จ', ['redirect' => APP_URL . '/views/dashboard/index.php']);
} catch (Exception $e) {
    error_log('AuthController login failed: ' . $e->getMessage());
    json_response(false, 'เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง');
}
