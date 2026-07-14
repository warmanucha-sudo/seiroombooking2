<?php
/**
 * ============================================================================
 * File: includes/header.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   ส่วนหัวที่ใช้ร่วมกันทุกหน้าหลัง Login (Dashboard, Booking, Room, User ฯลฯ)
 *   ประกอบด้วย: DOCTYPE/head/CSS, แถบ Topbar ด้านบน และเปิด Layout Wrapper
 *
 *   ไฟล์ที่เรียกใช้ไฟล์นี้ ต้องกำหนดตัวแปรก่อน require ดังนี้:
 *     $pageTitle  (string) ชื่อหัวข้อหน้า เช่น 'แดชบอร์ด'
 *     $activeMenu (string) รหัสเมนูที่ Active เช่น 'dashboard' (ใช้ Highlight Sidebar)
 *
 *   ต้อง require_login() ในไฟล์ที่เรียกใช้ก่อนเสมอ ก่อน include ไฟล์นี้
 * ============================================================================
 */

if (!defined('APP_INITIALIZED')) {
    http_response_code(403);
    exit('Forbidden');
}

$pageTitle  = $pageTitle ?? APP_NAME;
$activeMenu = $activeMenu ?? '';
$user       = current_user();
$flash      = get_flash();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> | <?php echo htmlspecialchars(app_display_name(), ENT_QUOTES, 'UTF-8'); ?></title>

    <!-- Font: Kanit (Self-hosted ไม่พึ่ง Google Fonts CDN) -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/vendor/fonts/kanit/kanit.css">

    <!-- Bootstrap 5 (Self-hosted) -->
    <link href="<?php echo APP_URL; ?>/assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons (Self-hosted) -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <!-- หมายเหตุ: FullCalendar v6 ฝัง CSS มาพร้อมกับไฟล์ JS อัตโนมัติแล้ว ไม่ต้องโหลด CSS แยก -->
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">

    <script>
        // ตัวแปร Global สำหรับใช้ใน JavaScript ทุกไฟล์หลังบ้าน
        const APP_URL = "<?php echo APP_URL; ?>";
        const CSRF_TOKEN = "<?php echo generate_csrf_token(); ?>";
        const CURRENT_USER_ROLE = "<?php echo htmlspecialchars($user['role'] ?? '', ENT_QUOTES, 'UTF-8'); ?>";
        const CURRENT_USER_ID = <?php echo (int) ($user['id'] ?? 0); ?>;
        const ROOM_IMAGE_URL = "<?php echo UPLOAD_ROOM_URL; ?>";
        const AVATAR_IMAGE_URL = "<?php echo UPLOAD_AVATAR_URL; ?>";
        const LOGO_IMAGE_URL = "<?php echo UPLOAD_LOGO_URL; ?>";
    </script>
</head>
<body>

<div class="app-wrapper">

    <!-- Sidebar Overlay สำหรับปิด Sidebar บนมือถือเมื่อคลิกนอกพื้นที่ -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="main-wrapper">

        <!-- Topbar -->
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="hamburger-btn btn" id="sidebarToggle" aria-label="เปิดเมนู">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <span class="page-title"><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>

            <div class="d-flex align-items-center gap-2">

                <?php if (is_admin()): ?>
                <!-- แจ้งเตือนรายการรออนุมัติ (Admin เท่านั้น) -->
                <div class="dropdown">
                    <button class="btn btn-icon-only position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="notificationBell" title="รายการรออนุมัติ">
                        <i class="bi bi-bell fs-5"></i>
                        <span class="badge rounded-pill bg-danger notification-badge d-none" id="notificationBadge">0</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm notification-dropdown" aria-labelledby="notificationBell">
                        <li class="d-flex justify-content-between align-items-center px-3 pt-1 pb-2">
                            <h6 class="dropdown-header p-0 m-0">รายการรออนุมัติ</h6>
                        </li>
                        <li id="notificationList">
                            <div class="text-center text-muted py-3" style="font-size:13px;">กำลังโหลด...</div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-center" style="font-size:13px;" href="<?php echo APP_URL; ?>/views/booking/index.php">ไปที่ปฏิทินการจอง</a></li>
                    </ul>
                </div>
                <?php endif; ?>

                <div class="dropdown">
                <button class="btn d-flex align-items-center gap-2 border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="user-avatar">
                        <?php if (!empty($user['avatar'])): ?>
                            <img src="<?php echo htmlspecialchars(UPLOAD_AVATAR_URL . $user['avatar'], ENT_QUOTES, 'UTF-8'); ?>" alt="avatar" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">
                        <?php else: ?>
                            <?php echo htmlspecialchars(mb_substr($user['fullname'] ?? '?', 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="d-none d-md-block text-start">
                        <div style="font-size:14px; font-weight:500; line-height:1.2;">
                            <?php echo htmlspecialchars($user['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div style="font-size:12px; color:var(--rbs-text-muted);">
                            <?php echo $user['role'] === 'Admin' ? 'ผู้ดูแลระบบ' : 'ผู้ใช้งานทั่วไป'; ?>
                        </div>
                    </div>
                    <i class="bi bi-chevron-down" style="font-size:12px; color:var(--rbs-text-muted);"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li><h6 class="dropdown-header"><?php echo htmlspecialchars($user['department'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h6></li>
                    <li><a class="dropdown-item" href="<?php echo APP_URL; ?>/views/user/profile.php"><i class="bi bi-person me-2"></i>โปรไฟล์ของฉัน</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="<?php echo APP_URL; ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>ออกจากระบบ</a></li>
                </ul>
                </div>

            </div>
        </header>

        <!-- Main Content: หน้าที่ include ไฟล์นี้จะเขียนเนื้อหาต่อจากบรรทัดนี้ -->
        <main class="main-content">

            <?php if ($flash): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        Swal.fire({
                            icon: '<?php echo $flash['type'] === 'error' ? 'error' : $flash['type']; ?>',
                            title: '<?php echo addslashes($flash['message']); ?>',
                            confirmButtonColor: '#3b82f6',
                            timer: 2500,
                        });
                    });
                </script>
            <?php endif; ?>
