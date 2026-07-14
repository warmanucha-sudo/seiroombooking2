<?php
/**
 * ============================================================================
 * File: includes/session.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จุดเริ่มต้น Session ของทุกหน้าในระบบ ต้อง require_once ไฟล์นี้เป็นไฟล์แรกสุด
 *   ก่อน Output ใดๆ ออกไปยัง Browser (ก่อน HTML/echo ทุกชนิด)
 *
 *   หน้าที่ของไฟล์นี้:
 *     1. ตั้งค่า Session Cookie ให้ปลอดภัย (HttpOnly, SameSite, Secure)
 *     2. เริ่ม Session
 *     3. ป้องกัน Session Hijacking ด้วยการผูก Session เข้ากับ IP + User Agent
 *     4. สุ่ม Session ID ใหม่เป็นระยะ ป้องกัน Session Fixation
 *     5. ตรวจสอบ Cookie "จดจำการเข้าสู่ระบบ" (Remember Me) และ Login อัตโนมัติ
 * ============================================================================
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
// functions.php มีฟังก์ชันที่ไฟล์นี้ต้องใช้ เช่น is_logged_in(), get_client_ip(), set_flash(), redirect(), log_activity()
require_once __DIR__ . '/functions.php';

// ----------------------------------------------------------------------------
// 1) ตั้งค่า Session Cookie ให้ปลอดภัย ก่อนเรียก session_start()
// ----------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    session_name(SESSION_NAME);

    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,   // ส่ง Cookie ผ่าน HTTPS เท่านั้นเมื่อใช้งานจริงบน Hosting ที่มี SSL
        'httponly' => true,       // ป้องกัน JavaScript อ่าน Cookie นี้ได้ (ป้องกัน XSS ขโมย Session)
        'samesite' => 'Lax',      // ป้องกัน CSRF จากการฝัง Request ข้ามเว็บไซต์
    ]);

    ini_set('session.use_strict_mode', '1'); // ปฏิเสธ Session ID ที่ Client ส่งมาเองโดยไม่เคยถูกสร้างจาก Server
    ini_set('session.use_only_cookies', '1'); // ห้ามส่ง Session ID ผ่าน URL เด็ดขาด

    session_start();
}

// ----------------------------------------------------------------------------
// 2) ป้องกัน Session Hijacking: ผูก Session เข้ากับลายนิ้วมือของผู้ใช้ (IP + User Agent)
//    หากลายนิ้วมือไม่ตรงกับตอน Login แสดงว่า Session อาจถูกขโมยไปใช้งานที่อื่น
// ----------------------------------------------------------------------------
function rbs_fingerprint(): string
{
    $ip = get_client_ip();
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    return hash('sha256', $ip . '|' . $ua);
}

if (is_logged_in()) {
    if (empty($_SESSION['fingerprint'])) {
        // กรณี Session เก่าที่ยังไม่มี Fingerprint (เช่นอัปเกรดระบบ) ให้สร้างใหม่ครั้งแรก
        $_SESSION['fingerprint'] = rbs_fingerprint();
    } elseif ($_SESSION['fingerprint'] !== rbs_fingerprint()) {
        // ลายนิ้วมือไม่ตรงกัน -> ทำลาย Session ทันทีเพื่อความปลอดภัย
        session_unset();
        session_destroy();
        setcookie(session_name(), '', time() - 3600, '/');
        setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');
        session_start();
        set_flash('error', 'ตรวจพบความผิดปกติของ Session กรุณาเข้าสู่ระบบใหม่อีกครั้ง');
        redirect(APP_URL . '/login.php');
    }
}

// ----------------------------------------------------------------------------
// 3) สุ่ม Session ID ใหม่เป็นระยะ (ทุก SESSION_REGENERATE_INTERVAL วินาที)
//    ป้องกัน Session Fixation โดยไม่ทำให้ผู้ใช้ต้อง Login ใหม่บ่อยเกินไป
// ----------------------------------------------------------------------------
if (is_logged_in()) {
    if (empty($_SESSION['last_regenerate'])) {
        $_SESSION['last_regenerate'] = time();
    } elseif (time() - $_SESSION['last_regenerate'] > SESSION_REGENERATE_INTERVAL) {
        session_regenerate_id(true); // true = ลบ Session ID เก่าทิ้งทันที
        $_SESSION['last_regenerate'] = time();
    }
}

// ----------------------------------------------------------------------------
// 4) ตรวจสอบ Remember Me Cookie และ Login อัตโนมัติ หากยังไม่ได้ Login
//    Cookie เก็บ Token แบบสุ่ม ส่วนในฐานข้อมูลเก็บเฉพาะค่า Hash ของ Token เท่านั้น
//    (แม้ฐานข้อมูลรั่วไหล ก็ไม่สามารถนำค่าที่เก็บไว้ไปใช้เป็น Cookie ได้โดยตรง)
// ----------------------------------------------------------------------------
if (!is_logged_in() && !empty($_COOKIE[REMEMBER_COOKIE_NAME])) {
    attempt_remember_login($_COOKIE[REMEMBER_COOKIE_NAME]);
}

/**
 * พยายาม Login อัตโนมัติจาก Remember Me Token ที่เก็บใน Cookie
 *
 * @param string $token Token ดิบที่อ่านได้จาก Cookie ของผู้ใช้
 * @return void
 */
function attempt_remember_login(string $token): void
{
    try {
        $hashedToken = hash('sha256', $token);
        $pdo = Database::getInstance()->getConnection();

        $stmt = $pdo->prepare(
            "SELECT id, username, fullname, role, department, avatar
             FROM users
             WHERE remember_token = :token AND is_active = 1
             LIMIT 1"
        );
        $stmt->execute([':token' => $hashedToken]);
        $user = $stmt->fetch();

        if ($user) {
            // Login สำเร็จอัตโนมัติ -> สุ่ม Session ID ใหม่เพื่อป้องกัน Fixation
            session_regenerate_id(true);

            $_SESSION['user_id']         = $user['id'];
            $_SESSION['username']        = $user['username'];
            $_SESSION['fullname']        = $user['fullname'];
            $_SESSION['role']            = $user['role'];
            $_SESSION['department']      = $user['department'];
            $_SESSION['avatar']          = $user['avatar'];
            $_SESSION['fingerprint']     = rbs_fingerprint();
            $_SESSION['last_regenerate'] = time();

            $updateStmt = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
            $updateStmt->execute([':id' => $user['id']]);

            log_activity('LOGIN', 'auth', 'เข้าสู่ระบบอัตโนมัติผ่าน Remember Me: ' . $user['username']);
        } else {
            // Token ไม่ถูกต้องหรือหมดอายุ -> ลบ Cookie ทิ้ง
            setcookie(REMEMBER_COOKIE_NAME, '', time() - 3600, '/');
        }
    } catch (Exception $e) {
        error_log('attempt_remember_login failed: ' . $e->getMessage());
    }
}
