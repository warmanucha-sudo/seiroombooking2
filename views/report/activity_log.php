<?php
/**
 * ============================================================================
 * File: views/report/activity_log.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าประวัติการใช้งานระบบ (Admin เท่านั้น) — ดู Log การ Login/Logout/CRUD/Booking
 *   ค้นหาตามช่วงวันที่, ประเภทการกระทำ, และคำค้นหา พร้อมแบ่งหน้า
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_admin();

$pageTitle  = 'ประวัติการใช้งาน';
$activeMenu = 'activity_log';
require __DIR__ . '/../../includes/header.php';
?>

<!-- ============================== ตัวกรอง ============================== -->
<div class="dashboard-card mb-3">
    <div class="card-header-custom"><i class="bi bi-funnel me-2"></i>ค้นหา/กรองข้อมูล</div>
    <div class="row g-3">
        <div class="col-md-3 col-6">
            <label class="form-label">วันที่เริ่มต้น</label>
            <input type="date" class="form-control form-control-sm" id="logDateFrom">
        </div>
        <div class="col-md-3 col-6">
            <label class="form-label">วันที่สิ้นสุด</label>
            <input type="date" class="form-control form-control-sm" id="logDateTo">
        </div>
        <div class="col-md-3 col-6">
            <label class="form-label">ประเภทการกระทำ</label>
            <select class="form-select form-select-sm" id="logActionType">
                <option value="">— ทุกประเภท —</option>
            </select>
        </div>
        <div class="col-md-3 col-6">
            <label class="form-label">ค้นหา (ผู้ใช้/รายละเอียด)</label>
            <input type="text" class="form-control form-control-sm" id="logKeyword" autocomplete="off" placeholder="พิมพ์เพื่อค้นหา...">
        </div>
    </div>
</div>

<!-- ============================== ตารางประวัติ ============================== -->
<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table align-middle table-sm">
            <thead>
                <tr>
                    <th style="white-space:nowrap;">วันที่/เวลา</th>
                    <th>ผู้ใช้</th>
                    <th>การกระทำ</th>
                    <th>รายละเอียด</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody id="logTableBody">
                <tr><td colspan="5" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div>กำลังโหลดข้อมูล...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
        <div class="text-muted" style="font-size:13px;" id="logTableSummary"></div>
        <nav><ul class="pagination pagination-sm mb-0" id="logPagination"></ul></nav>
    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/activity_log.js'];
require __DIR__ . '/../../includes/footer.php';
