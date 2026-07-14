<?php
/**
 * ============================================================================
 * File: views/booking/index.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าปฏิทินและจองห้องประชุม — หัวใจหลักของระบบ
 *   แสดง FullCalendar (Month/Week/Day/List), กรองตามห้อง, สร้าง/แก้ไข/ยกเลิก/อนุมัติการจอง
 *   ทั้งหมดผ่าน AJAX ไปยัง controllers/BookingController.php
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../models/Room.php';

require_login();

/**
 * สร้าง <option> รายการเวลาทีละ 30 นาที ตั้งแต่ 07:00 ถึง 19:00 (ตรงกับช่วงเวลาที่ตั้งไว้บน FullCalendar)
 * ใช้ร่วมกันทั้ง Dropdown เวลาเริ่มต้นและเวลาสิ้นสุด
 *
 * @return string HTML ของ <option> ทั้งหมด
 */
function generate_booking_time_options(): string
{
    $options = '';
    $start = strtotime('07:00');
    $end   = strtotime('19:00');
    for ($t = $start; $t <= $end; $t += 1800) {
        $value = date('H:i', $t);
        $options .= '<option value="' . $value . '">' . $value . '</option>';
    }
    return $options;
}

$pageTitle  = 'ปฏิทิน / จองห้องประชุม';
$activeMenu = 'booking';

$roomModel  = new Room();
$activeRooms = $roomModel->getAllActive();

require __DIR__ . '/../../includes/header.php';
?>

<!-- ============================== Toolbar ============================== -->
<div class="dashboard-card mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">

        <div class="d-flex flex-wrap align-items-center gap-2">
            <label for="roomFilter" class="form-label mb-0 me-1" style="font-size:14px; font-weight:500;">กรองตามห้อง:</label>
            <select id="roomFilter" class="form-select form-select-sm" style="width:auto; min-width:200px;">
                <option value="">— ทุกห้อง —</option>
                <?php foreach ($activeRooms as $room): ?>
                    <option value="<?php echo (int) $room['id']; ?>"><?php echo htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>

            <div class="d-none d-lg-flex align-items-center gap-2 ms-2">
                <?php foreach ($activeRooms as $room): ?>
                    <span class="room-legend-chip" style="background: <?php echo htmlspecialchars($room['color'], ENT_QUOTES, 'UTF-8'); ?>1a; color: <?php echo htmlspecialchars($room['color'], ENT_QUOTES, 'UTF-8'); ?>; border-color: <?php echo htmlspecialchars($room['color'], ENT_QUOTES, 'UTF-8'); ?>4d;">
                        <span class="dot" style="background: <?php echo htmlspecialchars($room['color'], ENT_QUOTES, 'UTF-8'); ?>;"></span>
                        <?php echo htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="button" class="btn btn-rbs-primary" id="btnNewBooking">
            <i class="bi bi-plus-lg me-1"></i>จองห้องประชุม
        </button>
    </div>
</div>

<!-- ============================== Calendar ============================== -->
<div class="dashboard-card">
    <div id="bookingCalendar"></div>
</div>

<!-- ============================== Modal: สร้าง/แก้ไขการจอง ============================== -->
<div class="modal fade" id="bookingFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="bookingForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id" id="bookingId">
                <input type="hidden" name="action" id="bookingFormAction" value="create">

                <div class="modal-header">
                    <h5 class="modal-title" id="bookingFormTitle"><i class="bi bi-calendar2-plus me-2"></i>จองห้องประชุม</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div id="overlapWarning" class="alert alert-warning d-none py-2 px-3 mb-3" style="font-size:13.5px;">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        ช่วงเวลานี้อาจซ้อนทับกับการจองอื่นของห้องนี้ กรุณาตรวจสอบก่อนบันทึก
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">ห้องประชุม <span class="text-danger">*</span></label>
                            <select class="form-select" name="room_id" id="roomSelect" required>
                                <option value="">— เลือกห้องประชุม —</option>
                                <?php foreach ($activeRooms as $room): ?>
                                    <option value="<?php echo (int) $room['id']; ?>" data-color="<?php echo htmlspecialchars($room['color'], ENT_QUOTES, 'UTF-8'); ?>" data-capacity="<?php echo (int) $room['capacity']; ?>">
                                        <?php echo htmlspecialchars($room['room_name'], ENT_QUOTES, 'UTF-8'); ?> (จุ <?php echo (int) $room['capacity']; ?> ที่นั่ง)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">จำนวนผู้เข้าร่วม</label>
                            <input type="number" class="form-control" name="participant" id="participant" min="0" placeholder="ระบุจำนวนคน">
                        </div>

                        <div class="col-12">
                            <label class="form-label">วัตถุประสงค์การประชุม <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" id="title" placeholder="เช่น ประชุมทีมประจำสัปดาห์" required maxlength="255">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">วันที่ <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="bookingDate" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">เวลาเริ่มต้น <span class="text-danger">*</span></label>
                            <select class="form-select" id="startTimeSelect" required>
                                <option value="">-- เลือกเวลา --</option>
                                <?php echo generate_booking_time_options(); ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">เวลาสิ้นสุด <span class="text-danger">*</span></label>
                            <select class="form-select" id="endTimeSelect" required>
                                <option value="">-- เลือกเวลา --</option>
                                <?php echo generate_booking_time_options(); ?>
                            </select>
                        </div>

                        <!-- Hidden Fields: อัปเดตค่าอัตโนมัติจากวันที่ + เวลาด้านบนก่อน Submit เสมอ (รูปแบบที่ Controller ต้องการ) -->
                        <input type="hidden" name="start_datetime" id="startDatetimeHidden">
                        <input type="hidden" name="end_datetime" id="endDatetimeHidden">

                        <div class="col-12">
                            <label class="form-label">หมายเหตุ</label>
                            <textarea class="form-control" name="remark" id="remark" rows="2" placeholder="ข้อมูลเพิ่มเติม (ถ้ามี)"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-rbs-primary" id="btnSaveBooking">
                        <span id="btnSaveBookingText">บันทึกการจอง</span>
                        <span id="btnSaveBookingSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================== Modal: รายละเอียดการจอง ============================== -->
<div class="modal fade" id="bookingDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>รายละเอียดการจอง</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bookingDetailBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-secondary"></div>
                </div>
            </div>
            <div class="modal-footer" id="bookingDetailFooter">
                <!-- ปุ่ม Action จะถูกสร้างด้วย JavaScript ตามสิทธิ์ของผู้ใช้ -->
            </div>
        </div>
    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/booking.js'];
require __DIR__ . '/../../includes/footer.php';
