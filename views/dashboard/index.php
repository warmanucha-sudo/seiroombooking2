<?php
/**
 * ============================================================================
 * File: views/dashboard/index.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าแดชบอร์ดหลักหลัง Login แสดงการ์ดสถิติ, รายการจองวันนี้ และปฏิทินภาพรวม
 *   ข้อมูลทั้งหมดดึงผ่าน AJAX จาก controllers/DashboardController.php
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_login();

$pageTitle  = 'แดชบอร์ด';
$activeMenu = 'dashboard';
require __DIR__ . '/../../includes/header.php';
?>

<!-- ============================== Stat Cards ============================== -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="<?php echo is_admin() ? APP_URL . '/views/room/index.php' : APP_URL . '/views/booking/index.php'; ?>" class="stat-card">
            <div class="stat-icon" style="background: var(--rbs-accent);"><i class="bi bi-door-open"></i></div>
            <div>
                <div class="stat-value" id="statTotalRooms">
                    <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
                </div>
                <div class="stat-label">จำนวนห้องทั้งหมด</div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="<?php echo APP_URL; ?>/views/booking/index.php" class="stat-card">
            <div class="stat-icon" style="background: var(--rbs-success);"><i class="bi bi-calendar2-check"></i></div>
            <div>
                <div class="stat-value" id="statTodayBookings">
                    <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
                </div>
                <div class="stat-label">การจองวันนี้</div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="<?php echo APP_URL; ?>/views/booking/index.php" class="stat-card">
            <div class="stat-icon" style="background: var(--rbs-info);"><i class="bi bi-collection"></i></div>
            <div>
                <div class="stat-value" id="statTotalBookings">
                    <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
                </div>
                <div class="stat-label">การจองทั้งหมด</div>
            </div>
        </a>
    </div>

    <div class="col-6 col-lg-3">
        <a href="<?php echo APP_URL; ?>/views/booking/index.php" class="stat-card">
            <div class="stat-icon" style="background: var(--rbs-warning);"><i class="bi bi-door-open-fill"></i></div>
            <div>
                <div class="stat-value" id="statAvailableNow">
                    <div class="spinner-border spinner-border-sm text-secondary" role="status"></div>
                </div>
                <div class="stat-label">ห้องว่าง ณ ขณะนี้</div>
            </div>
        </a>
    </div>
</div>

<!-- ============================== Calendar + Today List ============================== -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="dashboard-card">
            <div class="card-header-custom d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar3 me-2"></i>ปฏิทินการจอง</span>
                <a href="<?php echo APP_URL; ?>/views/booking/index.php" class="btn btn-sm btn-rbs-primary">
                    <i class="bi bi-plus-lg me-1"></i>จองห้องประชุม
                </a>
            </div>
            <div id="dashboardCalendar"></div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="dashboard-card h-100">
            <div class="card-header-custom">
                <i class="bi bi-list-check me-2"></i>รายการจองวันนี้
            </div>
            <div class="table-responsive">
                <table class="table align-middle table-sm">
                    <thead>
                        <tr>
                            <th>เวลา</th>
                            <th>ห้อง / หัวข้อ</th>
                            <th>ผู้จอง</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody id="todayBookingsBody">
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                <div class="spinner-border spinner-border-sm me-2"></div>กำลังโหลดข้อมูล...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/dashboard.js'];
require __DIR__ . '/../../includes/footer.php';
