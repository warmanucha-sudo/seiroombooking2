<?php
/**
 * ============================================================================
 * File: views/login/index.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าจอเข้าสู่ระบบ (Login Page) — ถูกเรียกใช้งานผ่าน login.php เท่านั้น
 *   ฟอร์มนี้ Submit แบบ AJAX ไปที่ controllers/AuthController.php
 *   ไม่มีการ Reload หน้าเว็บ ใช้ SweetAlert2 แสดงผลลัพธ์
 * ============================================================================
 */

// ป้องกันการเปิดไฟล์นี้ตรงๆ โดยไม่ผ่าน login.php
if (!defined('APP_INITIALIZED')) {
    http_response_code(403);
    exit('Forbidden');
}

$csrfToken = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | <?php echo htmlspecialchars(app_display_name(), ENT_QUOTES, 'UTF-8'); ?></title>

    <!-- Font: Kanit (Self-hosted ไม่พึ่ง Google Fonts CDN) -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/vendor/fonts/kanit/kanit.css">

    <!-- Bootstrap 5 (Self-hosted) -->
    <link href="<?php echo APP_URL; ?>/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons (Self-hosted) -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">
</head>
<body>

<div class="login-page">
    <div class="login-wrapper">

        <!-- ฝั่งซ้าย: Branding -->
        <div class="login-brand">
            <?php $loginLogoUrl = app_logo_url(); ?>
            <?php if ($loginLogoUrl): ?>
                <img src="<?php echo htmlspecialchars($loginLogoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" style="width:64px; height:64px; border-radius:16px; object-fit:cover; margin-bottom:24px; position:relative; z-index:1;">
            <?php else: ?>
                <div class="brand-icon">
                    <i class="bi bi-calendar2-check"></i>
                </div>
            <?php endif; ?>
            <h1><?php echo htmlspecialchars(app_display_name(), ENT_QUOTES, 'UTF-8'); ?></h1>
            <p>ระบบจองห้องประชุมภายในองค์กร บริหารจัดการห้องประชุม ตรวจสอบเวลาว่าง และอนุมัติการจองได้ในที่เดียว</p>

            <ul class="list-unstyled brand-features">
                <li><i class="bi bi-check-circle-fill"></i> ตรวจสอบห้องว่างแบบเรียลไทม์</li>
                <li><i class="bi bi-check-circle-fill"></i> ปฏิทินการจองแบบ Drag & Drop</li>
                <li><i class="bi bi-check-circle-fill"></i> แจ้งเตือนอัตโนมัติทุกขั้นตอน</li>
            </ul>
        </div>

        <!-- ฝั่งขวา: ฟอร์ม Login -->
        <div class="login-form-side">
            <h2>เข้าสู่ระบบ</h2>
            <p class="subtitle">กรอกชื่อผู้ใช้และรหัสผ่านเพื่อเข้าใช้งานระบบ</p>

            <form id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" id="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="mb-3">
                    <label for="username" class="form-label">ชื่อผู้ใช้</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username"
                               placeholder="กรอกชื่อผู้ใช้" autocomplete="username" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">รหัสผ่าน</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="กรอกรหัสผ่าน" autocomplete="current-password" required>
                        <span class="input-group-text toggle-password" data-target="password">
                            <i class="bi bi-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                        <label class="form-check-label" for="remember" style="font-size: 14px;">
                            จดจำการเข้าสู่ระบบ
                        </label>
                    </div>
                </div>

                <button type="submit" id="btnLogin" class="btn btn-login btn-primary w-100 text-white">
                    <span id="btnLoginText">เข้าสู่ระบบ</span>
                    <span id="btnLoginSpinner" class="spinner-border spinner-border-sm ms-2 d-none" role="status"></span>
                </button>
            </form>

            <p class="login-footer-note">
                &copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(app_display_name(), ENT_QUOTES, 'UTF-8'); ?> — สงวนลิขสิทธิ์
            </p>
        </div>

    </div>
</div>

<!-- Bootstrap 5 Bundle (รวม Popper) - Self-hosted -->
<script src="<?php echo APP_URL; ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 - Self-hosted -->
<script src="<?php echo APP_URL; ?>/assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>

<script>
    // ตัวแปร Global ใช้อ้างอิง Base URL ของระบบในไฟล์ JavaScript ภายนอก
    const APP_URL = "<?php echo APP_URL; ?>";
</script>
<!-- Custom JavaScript สำหรับหน้า Login -->
<script src="<?php echo APP_URL; ?>/assets/js/login.js"></script>

</body>
</html>
