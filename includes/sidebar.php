<?php
/**
 * ============================================================================
 * File: includes/sidebar.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   เมนูด้านข้าง (Sidebar) ของทุกหน้าหลัง Login
 *   แสดงเมนูตามสิทธิ์ผู้ใช้งาน (Role-based Menu) — เมนูจัดการระบบแสดงเฉพาะ Admin
 *   ถูก include จาก includes/header.php เท่านั้น ไม่ควรเรียกไฟล์นี้ตรงๆ
 * ============================================================================
 */

if (!defined('APP_INITIALIZED')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * ตรวจสอบว่าเมนูนี้กำลัง Active อยู่หรือไม่ เพื่อใส่ Class ไฮไลต์
 *
 * @param string $menuKey รหัสเมนูที่ต้องการตรวจสอบ
 * @return string คืนค่า 'active' หากตรงกับหน้าปัจจุบัน มิฉะนั้นคืนค่าว่าง
 */
function rbs_menu_active(string $menuKey): string
{
    global $activeMenu;
    return $activeMenu === $menuKey ? 'active' : '';
}
?>
<aside class="sidebar" id="rbsSidebar">
    <div class="sidebar-brand">
        <?php $logoUrl = app_logo_url(); ?>
        <?php if ($logoUrl): ?>
            <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" style="width:40px; height:40px; border-radius:10px; object-fit:cover;">
        <?php else: ?>
            <div class="brand-icon" style="width:40px; height:40px; font-size:20px;">
                <i class="bi bi-calendar2-check"></i>
            </div>
        <?php endif; ?>
        <div>
            <div style="font-weight:600; font-size:15px; color:#fff; line-height:1.2;"><?php echo htmlspecialchars(app_display_name(), ENT_QUOTES, 'UTF-8'); ?></div>
            <div style="font-size:11.5px; color:rgba(255,255,255,.5);">v<?php echo APP_VERSION; ?></div>
        </div>
    </div>

    <ul class="sidebar-nav list-unstyled">

        <li>
            <a href="<?php echo APP_URL; ?>/views/dashboard/index.php" class="nav-link <?php echo rbs_menu_active('dashboard'); ?>">
                <i class="bi bi-speedometer2"></i> แดชบอร์ด
            </a>
        </li>

        <li>
            <a href="<?php echo APP_URL; ?>/views/booking/index.php" class="nav-link <?php echo rbs_menu_active('booking'); ?>">
                <i class="bi bi-calendar2-week"></i> ปฏิทิน / จองห้องประชุม
            </a>
        </li>

        <li>
            <a href="<?php echo APP_URL; ?>/views/report/index.php" class="nav-link <?php echo rbs_menu_active('report'); ?>">
                <i class="bi bi-bar-chart-line"></i> รายงาน
            </a>
        </li>

        <?php if (is_admin()): ?>
            <li class="nav-section-title">จัดการระบบ (Admin)</li>

            <li>
                <a href="<?php echo APP_URL; ?>/views/room/index.php" class="nav-link <?php echo rbs_menu_active('room'); ?>">
                    <i class="bi bi-door-open"></i> จัดการห้องประชุม
                </a>
            </li>

            <li>
                <a href="<?php echo APP_URL; ?>/views/user/index.php" class="nav-link <?php echo rbs_menu_active('user'); ?>">
                    <i class="bi bi-people"></i> จัดการผู้ใช้งาน
                </a>
            </li>

            <li>
                <a href="<?php echo APP_URL; ?>/views/report/activity_log.php" class="nav-link <?php echo rbs_menu_active('activity_log'); ?>">
                    <i class="bi bi-clock-history"></i> ประวัติการใช้งาน
                </a>
            </li>

            <li>
                <a href="<?php echo APP_URL; ?>/views/setting/index.php" class="nav-link <?php echo rbs_menu_active('setting'); ?>">
                    <i class="bi bi-gear"></i> ตั้งค่าระบบ
                </a>
            </li>

            <li>
                <a href="<?php echo APP_URL; ?>/views/backup/index.php" class="nav-link <?php echo rbs_menu_active('backup'); ?>">
                    <i class="bi bi-cloud-arrow-down"></i> สำรอง/กู้คืนข้อมูล
                </a>
            </li>
        <?php endif; ?>

    </ul>
</aside>
