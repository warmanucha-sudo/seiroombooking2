<?php
/**
 * ============================================================================
 * File: views/room/index.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าจัดการห้องประชุม (Admin เท่านั้น) — เพิ่ม/แก้ไข/ลบ/ปิดการใช้งานห้อง
 *   ค้นหาแบบ Real-time + แบ่งหน้า ทุกการทำงานผ่าน AJAX ไปยัง RoomController.php
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_admin();

$pageTitle  = 'จัดการห้องประชุม';
$activeMenu = 'room';
require __DIR__ . '/../../includes/header.php';
?>

<!-- ============================== Toolbar ============================== -->
<div class="dashboard-card mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="position-relative" style="max-width: 320px; width:100%;">
            <i class="bi bi-search position-absolute" style="left:12px; top:50%; transform:translateY(-50%); color:var(--rbs-text-muted);"></i>
            <input type="text" class="form-control ps-5" id="roomSearchInput" autocomplete="off" placeholder="ค้นหาชื่อห้อง หรือที่ตั้ง...">
        </div>
        <button type="button" class="btn btn-rbs-primary" id="btnNewRoom">
            <i class="bi bi-plus-lg me-1"></i>เพิ่มห้องประชุม
        </button>
    </div>
</div>

<!-- ============================== Room Table ============================== -->
<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th style="width:70px;">รูปภาพ</th>
                    <th>ชื่อห้อง</th>
                    <th>ที่ตั้ง</th>
                    <th class="text-center">ความจุ</th>
                    <th class="text-center">สถานะ</th>
                    <th class="text-end">จัดการ</th>
                </tr>
            </thead>
            <tbody id="roomTableBody">
                <tr><td colspan="6" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div>กำลังโหลดข้อมูล...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
        <div class="text-muted" style="font-size:13px;" id="roomTableSummary"></div>
        <nav><ul class="pagination pagination-sm mb-0" id="roomPagination"></ul></nav>
    </div>
</div>

<!-- ============================== Modal: เพิ่ม/แก้ไขห้องประชุม ============================== -->
<div class="modal fade" id="roomFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="roomForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id" id="roomId">
                <input type="hidden" name="action" id="roomFormAction" value="create">

                <div class="modal-header">
                    <h5 class="modal-title" id="roomFormTitle"><i class="bi bi-door-open me-2"></i>เพิ่มห้องประชุม</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4 text-center">
                            <label class="form-label d-block">รูปภาพห้อง</label>
                            <div class="room-image-preview mb-2" id="roomImagePreview">
                                <i class="bi bi-image"></i>
                            </div>
                            <input type="file" class="form-control form-control-sm" name="image" id="roomImageInput" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">JPG, PNG, WEBP ไม่เกิน 2MB</div>
                        </div>

                        <div class="col-md-8">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">ชื่อห้องประชุม <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="room_name" id="roomName" required maxlength="150">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">ที่ตั้ง</label>
                                    <input type="text" class="form-control" name="location" id="roomLocation" placeholder="เช่น ชั้น 3 อาคารสำนักงาน" maxlength="255">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">ความจุ (ที่นั่ง) <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" name="capacity" id="roomCapacity" min="1" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">สีประจำห้อง (แสดงบนปฏิทิน)</label>
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="color" class="form-control form-control-color" name="color" id="roomColor" value="#0d6efd" title="เลือกสีห้อง">
                                        <input type="text" class="form-control" id="roomColorHex" value="#0d6efd" maxlength="7" style="max-width:120px;">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">ผู้ดูแลห้อง</label>
                                    <input type="text" class="form-control" name="caretaker_name" id="roomCaretakerName" placeholder="ชื่อผู้ดูแลห้องประชุม" maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">เบอร์โทรผู้ดูแลห้อง</label>
                                    <input type="text" class="form-control" name="caretaker_phone" id="roomCaretakerPhone" placeholder="เช่น 0812345678" inputmode="numeric" maxlength="10" pattern="[0-9]{10}">
                                    <div class="form-text">ตัวเลขเท่านั้น 10 หลัก</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">รายละเอียด / อุปกรณ์ภายในห้อง</label>
                            <textarea class="form-control" name="description" id="roomDescription" rows="3" placeholder="เช่น โปรเจคเตอร์, ระบบเสียง, จอทีวี"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-rbs-primary" id="btnSaveRoom">
                        <span id="btnSaveRoomText">บันทึก</span>
                        <span id="btnSaveRoomSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/room.js'];
require __DIR__ . '/../../includes/footer.php';
