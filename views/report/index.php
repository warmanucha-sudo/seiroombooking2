<?php
/**
 * ============================================================================
 * File: views/report/index.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้ารายงานการจองห้องประชุม — ค้นหา/กรองข้อมูล (ชื่อห้อง, ผู้จอง, วันที่, แผนก, สถานะ)
 *   พร้อมปุ่ม Export Excel และพิมพ์/บันทึกเป็น PDF
 *   User ทั่วไปเห็นเฉพาะการจองของตัวเอง, Admin เห็นได้ทั้งหมด
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../models/Room.php';

require_login();

$pageTitle  = 'รายงานการจอง';
$activeMenu = 'report';

$roomModel   = new Room();
$activeRooms = $roomModel->getAllActive();

require __DIR__ . '/../../includes/header.php';
?>

<!-- ============================== ตัวกรองค้นหา ============================== -->
<div class="dashboard-card mb-3">
    <div class="card-header-custom"><i class="bi bi-funnel me-2"></i>ค้นหา/กรองข้อมูล</div>

    <form id="reportFilterForm">
        <div class="row g-3">
            <div class="col-md-3 col-6">
                <label class="form-label">วันที่เริ่มต้น</label>
                <input type="date" class="form-control form-control-sm" id="filterDateFrom">
            </div>
            <div class="col-md-3 col-6">
                <label class="form-label">วันที่สิ้นสุด</label>
                <input type="date" class="form-control form-control-sm" id="filterDateTo">
            </div>
            <div class="col-md-3 col-6">
                <label class="form-label">ห้องประชุม</label>
                <select class="form-select form-select-sm" id="filterRoom">
                    <option value="">— ทุกห้อง —</option>
                    <?php foreach ($activeRooms as $room): ?>
                        <option value="<?php echo (int) $room['id']; ?>"><?php echo htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="form-label">สถานะ</label>
                <select class="form-select form-select-sm" id="filterStatus">
                    <option value="">— ทุกสถานะ —</option>
                    <option value="Waiting">รอดำเนินการ</option>
                    <option value="Approved">อนุมัติแล้ว</option>
                    <option value="Cancel">ยกเลิก</option>
                </select>
            </div>
            <div class="col-md-4 col-6">
                <label class="form-label">ผู้จอง / หัวข้อการประชุม</label>
                <input type="text" class="form-control form-control-sm" id="filterKeyword" placeholder="ค้นหาชื่อผู้จองหรือหัวข้อ...">
            </div>
            <?php if (is_admin()): ?>
            <div class="col-md-4 col-6">
                <label class="form-label">แผนก</label>
                <input type="text" class="form-control form-control-sm" id="filterDepartment" placeholder="ค้นหาแผนก...">
            </div>
            <?php endif; ?>
            <div class="col-md-4 col-12 d-flex align-items-end gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-period="today">วันนี้</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-period="month">เดือนนี้</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-period="year">ปีนี้</button>
                <button type="button" class="btn btn-sm btn-outline-danger" id="btnClearFilter">ล้างตัวกรอง</button>
            </div>
        </div>
    </form>
</div>

<!-- ============================== สรุปผล + ปุ่ม Export ============================== -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div id="reportSummary" class="text-muted" style="font-size:13.5px;">กำลังโหลดข้อมูล...</div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-success" id="btnExportExcel">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnPrint">
            <i class="bi bi-printer me-1"></i>พิมพ์ / PDF
        </button>
    </div>
</div>

<!-- ============================== ตารางผลลัพธ์ ============================== -->
<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table align-middle table-sm">
            <thead>
                <tr>
                    <th>วันที่</th>
                    <th>เวลา</th>
                    <th>ห้องประชุม</th>
                    <th>หัวข้อ</th>
                    <th>ผู้จอง</th>
                    <?php if (is_admin()): ?><th>แผนก</th><?php endif; ?>
                    <th class="text-center">ผู้เข้าร่วม</th>
                    <th class="text-center">สถานะ</th>
                </tr>
            </thead>
            <tbody id="reportTableBody">
                <tr><td colspan="8" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div>กำลังโหลดข้อมูล...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/report.js'];
require __DIR__ . '/../../includes/footer.php';
