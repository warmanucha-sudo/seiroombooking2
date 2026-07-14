/**
 * ============================================================================
 * File: assets/js/booking.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการหน้าปฏิทิน/จองห้องประชุมทั้งหมด:
 *     - Render FullCalendar (Month/Week/Day/List) พร้อมกรองตามห้อง
 *     - เปิด Modal สร้าง/แก้ไขการจอง พร้อมตรวจสอบเวลาซ้อนกันแบบ Real-time
 *     - เปิด Modal ดูรายละเอียด พร้อมปุ่ม แก้ไข/ยกเลิก/อนุมัติ ตามสิทธิ์ผู้ใช้
 *     - ลาก Event เปลี่ยนวัน/เวลา (Drag & Resize) พร้อมตรวจสอบเวลาซ้อนกันก่อนบันทึกจริง
 * ============================================================================
 */

let bookingCalendar        = null;
let bookingFormModalEl     = null;
let bookingDetailModalEl   = null;
let overlapCheckTimer      = null;

document.addEventListener('DOMContentLoaded', function () {
    bookingFormModalEl   = new bootstrap.Modal(document.getElementById('bookingFormModal'));
    bookingDetailModalEl = new bootstrap.Modal(document.getElementById('bookingDetailModal'));

    initBookingCalendar();
    bindToolbarEvents();
    bindFormEvents();
    handleUrlParamsOnLoad();
});

// ============================================================================
// FullCalendar Setup
// ============================================================================

/**
 * เตรียมใช้งาน FullCalendar แบบเต็มรูปแบบ (Month/Week/Day/List)
 * รองรับ Drag & Resize เพื่อเปลี่ยนเวลาการจองโดยตรงบนปฏิทิน
 */
function initBookingCalendar() {
    const calendarEl = document.getElementById('bookingCalendar');

    bookingCalendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'th',
        height: 'auto',
        nowIndicator: true,
        dayMaxEvents: true,
        editable: true,
        eventStartEditable: true,
        eventDurationEditable: true,
        slotDuration: '00:30:00',
        slotMinTime: '07:00:00',
        slotMaxTime: '19:00:00',

        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
        },
        buttonText: {
            today: 'วันนี้',
            month: 'เดือน',
            week: 'สัปดาห์',
            day: 'วัน',
            list: 'รายการ',
        },

        // ดึง Event แบบ Dynamic เพื่อให้รองรับตัวกรองห้อง (roomFilter) ที่เปลี่ยนได้ตลอดเวลา
        events: function (fetchInfo, successCallback, failureCallback) {
            const roomId = document.getElementById('roomFilter').value;
            let url = APP_URL + '/controllers/BookingController.php?action=events'
                + '&start=' + fetchInfo.startStr
                + '&end=' + fetchInfo.endStr;
            if (roomId) {
                url += '&room_id=' + roomId;
            }

            fetch(url, { credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (events) { successCallback(events); })
                .catch(function (err) {
                    console.error('Load events failed:', err);
                    failureCallback(err);
                });
        },

        // คลิกวันที่ว่าง -> เปิดฟอร์มสร้างการจองใหม่ พร้อมวันเวลาที่เลือกไว้ล่วงหน้า
        dateClick: function (info) {
            let startDate;
            if (info.view.type === 'dayGridMonth') {
                // มุมมองเดือนไม่มีเวลา -> ตั้งเวลาเริ่มต้นมาตรฐานที่ 09:00
                startDate = new Date(info.date);
                startDate.setHours(9, 0, 0, 0);
            } else {
                startDate = info.date;
            }
            const endDate = new Date(startDate.getTime() + 60 * 60 * 1000); // +1 ชั่วโมง
            openCreateModal(startDate, endDate);
        },

        // คลิก Event ที่มีอยู่ -> เปิด Modal ดูรายละเอียด
        eventClick: function (info) {
            openDetailModal(info.event.id);
        },

        // ลาก Event ไปวันเวลาอื่น -> เปลี่ยนเวลาการจองทันที (พร้อมตรวจสอบเวลาซ้อนกัน)
        eventDrop: function (info) {
            handleReschedule(info.event, info.revert);
        },

        // ปรับขนาด Event (ยืด/หด) -> เปลี่ยนเวลาสิ้นสุดการจอง
        eventResize: function (info) {
            handleReschedule(info.event, info.revert);
        },
    });

    bookingCalendar.render();
}

/**
 * ผูก Event ของแถบเครื่องมือด้านบน (ตัวกรองห้อง, ปุ่มจองห้องประชุม)
 */
function bindToolbarEvents() {
    document.getElementById('roomFilter').addEventListener('change', function () {
        bookingCalendar.refetchEvents();
    });

    document.getElementById('btnNewBooking').addEventListener('click', function () {
        const now = new Date();
        now.setMinutes(now.getMinutes() < 30 ? 30 : 60, 0, 0);
        const end = new Date(now.getTime() + 60 * 60 * 1000);
        openCreateModal(now, end);
    });
}

/**
 * เมื่อมาจากลิงก์ Dashboard ที่ส่ง ?date=YYYY-MM-DD หรือ ?booking_id=X มาด้วย
 * ให้เปิด Modal ที่เกี่ยวข้องให้อัตโนมัติ
 */
function handleUrlParamsOnLoad() {
    const params = new URLSearchParams(window.location.search);

    const bookingId = params.get('booking_id');
    if (bookingId) {
        openDetailModal(bookingId);
        return;
    }

    const dateParam = params.get('date');
    if (dateParam) {
        const start = new Date(dateParam + 'T09:00:00');
        const end = new Date(start.getTime() + 60 * 60 * 1000);
        openCreateModal(start, end);
        bookingCalendar.gotoDate(dateParam);
    }
}

// ============================================================================
// Modal: สร้าง/แก้ไขการจอง
// ============================================================================

/**
 * แปลง Date Object เป็นข้อความวันที่รูปแบบ YYYY-MM-DD (ใช้กับ input[type=date])
 * @param {Date} date
 * @returns {string}
 */
function toDateValue(date) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/**
 * ปัดเวลาให้ตรงกับช่วง 30 นาทีที่ใกล้ที่สุด แล้วคืนค่าเป็นข้อความ HH:mm
 * ใช้ตอนเซ็ตค่าเริ่มต้นให้ Dropdown เวลา (ซึ่งมีตัวเลือกเฉพาะทุกๆ 30 นาที)
 *
 * @param {Date} date
 * @returns {string}
 */
function roundToNearestSlot(date) {
    const pad = (n) => String(n).padStart(2, '0');
    let hours = date.getHours();
    let roundedMinutes = Math.round(date.getMinutes() / 30) * 30;
    if (roundedMinutes === 60) {
        roundedMinutes = 0;
        hours += 1;
    }
    return `${pad(hours)}:${pad(roundedMinutes)}`;
}

/**
 * บวกจำนวนนาทีให้กับเวลารูปแบบ HH:mm แล้วคืนค่าข้อความ HH:mm ใหม่ (วนรอบ 24 ชั่วโมง)
 *
 * @param {string} timeStr เวลาเริ่มต้น เช่น "09:00"
 * @param {number} minutesToAdd จำนวนนาทีที่ต้องการบวก
 * @returns {string}
 */
function addMinutesToTimeStr(timeStr, minutesToAdd) {
    const pad = (n) => String(n).padStart(2, '0');
    const [h, m] = timeStr.split(':').map(Number);
    let total = ((h * 60 + m + minutesToAdd) % (24 * 60) + 24 * 60) % (24 * 60);
    return `${pad(Math.floor(total / 60))}:${pad(total % 60)}`;
}

/**
 * อ่านค่าวันที่ + เวลาเริ่มต้น/สิ้นสุดจากฟอร์ม แล้วอัปเดตลง Hidden Field
 * (start_datetime / end_datetime) ให้เป็นรูปแบบที่ Controller ต้องการ (Y-m-d H:i:s)
 * ต้องเรียกทุกครั้งที่วันที่หรือเวลาในฟอร์มเปลี่ยน
 */
function updateHiddenDatetimeFields() {
    const date      = document.getElementById('bookingDate').value;
    const startTime = document.getElementById('startTimeSelect').value;
    const endTime   = document.getElementById('endTimeSelect').value;

    document.getElementById('startDatetimeHidden').value = (date && startTime) ? `${date} ${startTime}:00` : '';
    document.getElementById('endDatetimeHidden').value   = (date && endTime) ? `${date} ${endTime}:00` : '';
}

/**
 * ตั้งค่าวันที่ + เวลาเริ่มต้น/สิ้นสุดในฟอร์ม จาก Date Object (ใช้ตอนเปิดฟอร์มพร้อมค่าล่วงหน้า)
 *
 * @param {Date} startDate
 * @param {Date} endDate
 */
function setDateTimeFields(startDate, endDate) {
    document.getElementById('bookingDate').value = toDateValue(startDate);
    document.getElementById('startTimeSelect').value = roundToNearestSlot(startDate);
    document.getElementById('endTimeSelect').value = roundToNearestSlot(endDate);
    updateHiddenDatetimeFields();
}

/**
 * เปิด Modal สำหรับสร้างการจองใหม่ พร้อมวันเวลาเริ่มต้นที่กำหนดไว้ล่วงหน้า (ถ้ามี)
 *
 * @param {Date|null} startDate
 * @param {Date|null} endDate
 */
function openCreateModal(startDate, endDate) {
    const form = document.getElementById('bookingForm');
    form.reset();

    document.getElementById('bookingId').value = '';
    document.getElementById('bookingFormAction').value = 'create';
    document.getElementById('bookingFormTitle').innerHTML = '<i class="bi bi-calendar2-plus me-2"></i>จองห้องประชุม';
    document.getElementById('overlapWarning').classList.add('d-none');

    if (startDate && endDate) {
        setDateTimeFields(startDate, endDate);
    }

    bookingFormModalEl.show();
}

/**
 * เปิด Modal สำหรับแก้ไขการจองเดิม โดยดึงข้อมูลปัจจุบันมาเติมในฟอร์มก่อน
 *
 * @param {string|number} bookingId
 */
function openEditModal(bookingId) {
    fetch(APP_URL + '/controllers/BookingController.php?action=detail&id=' + bookingId, {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                showToast('error', result.message);
                return;
            }

            const b = result.data;
            const form = document.getElementById('bookingForm');
            form.reset();

            document.getElementById('bookingId').value = b.id;
            document.getElementById('bookingFormAction').value = 'update';
            document.getElementById('bookingFormTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>แก้ไขการจอง';
            document.getElementById('overlapWarning').classList.add('d-none');

            document.getElementById('roomSelect').value = b.room_id;
            document.getElementById('title').value = b.title;
            document.getElementById('remark').value = b.remark || '';
            document.getElementById('participant').value = b.participant || 0;

            // b.start_datetime / b.end_datetime มาในรูปแบบ "YYYY-MM-DD HH:MM:SS" จากฐานข้อมูล
            const startParts = b.start_datetime.split(' ');
            const endParts   = b.end_datetime.split(' ');
            document.getElementById('bookingDate').value = startParts[0];
            document.getElementById('startTimeSelect').value = startParts[1].substring(0, 5);
            document.getElementById('endTimeSelect').value = endParts[1].substring(0, 5);
            updateHiddenDatetimeFields();

            bookingDetailModalEl.hide();
            bookingFormModalEl.show();
        })
        .catch(function () {
            showToast('error', 'ไม่สามารถโหลดข้อมูลการจองได้');
        });
}

/**
 * ผูก Event ของฟอร์มสร้าง/แก้ไขการจอง (Submit, Auto-update เวลาสิ้นสุด, ตรวจสอบเวลาซ้อนกันแบบ Real-time)
 */
function bindFormEvents() {
    document.getElementById('bookingForm').addEventListener('submit', submitBookingForm);

    document.getElementById('roomSelect').addEventListener('change', scheduleOverlapCheck);

    document.getElementById('bookingDate').addEventListener('change', function () {
        updateHiddenDatetimeFields();
        scheduleOverlapCheck();
    });

    // เมื่อเปลี่ยนเวลาเริ่มต้น -> เวลาสิ้นสุดเลื่อนตามอัตโนมัติ +30 นาทีเสมอ (ตามที่ผู้ใช้ระบุ)
    document.getElementById('startTimeSelect').addEventListener('change', function () {
        if (this.value) {
            document.getElementById('endTimeSelect').value = addMinutesToTimeStr(this.value, 30);
        }
        updateHiddenDatetimeFields();
        scheduleOverlapCheck();
    });

    document.getElementById('endTimeSelect').addEventListener('change', function () {
        updateHiddenDatetimeFields();
        scheduleOverlapCheck();
    });
}

/**
 * ตั้งเวลาหน่วง (Debounce) ก่อนเรียกตรวจสอบเวลาซ้อนกันจริง ป้องกันการยิง Request ถี่เกินไปขณะผู้ใช้กำลังเลือกค่า
 */
function scheduleOverlapCheck() {
    clearTimeout(overlapCheckTimer);
    overlapCheckTimer = setTimeout(checkOverlapLive, 350);
}

/**
 * ตรวจสอบเวลาซ้อนกันแบบ Real-time ทันทีที่กรอกห้อง+เวลาครบ (แจ้งเตือนล่วงหน้าก่อนกดบันทึกจริง)
 */
function checkOverlapLive() {
    const roomId = document.getElementById('roomSelect').value;
    const start  = document.getElementById('startDatetimeHidden').value;
    const end    = document.getElementById('endDatetimeHidden').value;
    const excludeId = document.getElementById('bookingId').value;
    const warningBox = document.getElementById('overlapWarning');

    if (!roomId || !start || !end) {
        warningBox.classList.add('d-none');
        return;
    }

    let url = APP_URL + '/controllers/BookingController.php?action=check_overlap'
        + '&room_id=' + roomId
        + '&start=' + encodeURIComponent(start)
        + '&end=' + encodeURIComponent(end);
    if (excludeId) {
        url += '&exclude_id=' + excludeId;
    }

    fetch(url, { credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (result.success && result.data.overlap) {
                warningBox.classList.remove('d-none');
            } else {
                warningBox.classList.add('d-none');
            }
        })
        .catch(function () { /* เงียบไว้ ไม่รบกวนผู้ใช้หากตรวจสอบล่วงหน้าไม่สำเร็จ */ });
}

/**
 * Submit ฟอร์มสร้าง/แก้ไขการจองแบบ AJAX พร้อมตรวจสอบผลลัพธ์และแจ้งเตือนทันที
 *
 * @param {Event} e
 */
function submitBookingForm(e) {
    e.preventDefault();

    const form = document.getElementById('bookingForm');
    const btnSave = document.getElementById('btnSaveBooking');
    const btnSaveText = document.getElementById('btnSaveBookingText');
    const btnSaveSpinner = document.getElementById('btnSaveBookingSpinner');

    btnSave.disabled = true;
    btnSaveText.textContent = 'กำลังบันทึก...';
    btnSaveSpinner.classList.remove('d-none');

    const formData = new FormData(form);

    fetch(APP_URL + '/controllers/BookingController.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            btnSave.disabled = false;
            btnSaveText.textContent = 'บันทึกการจอง';
            btnSaveSpinner.classList.add('d-none');

            if (result.success) {
                bookingFormModalEl.hide();
                bookingCalendar.refetchEvents();
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: result.message,
                    confirmButtonColor: '#3b82f6',
                    timer: 2000,
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถบันทึกได้',
                    text: result.message,
                    confirmButtonColor: '#3b82f6',
                });
            }
        })
        .catch(function () {
            btnSave.disabled = false;
            btnSaveText.textContent = 'บันทึกการจอง';
            btnSaveSpinner.classList.add('d-none');
            Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
        });
}

// ============================================================================
// Modal: รายละเอียดการจอง
// ============================================================================

/**
 * แปลงรหัสสถานะเป็นป้ายภาษาไทยพร้อม Class สี
 * @param {string} status
 * @returns {string}
 */
function renderStatusBadge(status) {
    const map = {
        Waiting:  { label: 'รอดำเนินการ', cls: 'badge-status-Waiting' },
        Approved: { label: 'อนุมัติแล้ว',  cls: 'badge-status-Approved' },
        Cancel:   { label: 'ยกเลิก',       cls: 'badge-status-Cancel' },
    };
    const info = map[status] || { label: status, cls: '' };
    return `<span class="badge ${info.cls}">${info.label}</span>`;
}

/**
 * เปิด Modal แสดงรายละเอียดการจอง พร้อมสร้างปุ่ม Action ตามสิทธิ์ที่ Server ส่งกลับมา
 *
 * @param {string|number} bookingId
 */
function openDetailModal(bookingId) {
    document.getElementById('bookingDetailBody').innerHTML = `
        <div class="text-center py-4"><div class="spinner-border text-secondary"></div></div>
    `;
    document.getElementById('bookingDetailFooter').innerHTML = '';
    bookingDetailModalEl.show();

    fetch(APP_URL + '/controllers/BookingController.php?action=detail&id=' + bookingId, {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                document.getElementById('bookingDetailBody').innerHTML = `<p class="text-danger mb-0">${result.message}</p>`;
                return;
            }
            renderBookingDetail(result.data);
        })
        .catch(function () {
            document.getElementById('bookingDetailBody').innerHTML = '<p class="text-danger mb-0">ไม่สามารถโหลดข้อมูลได้</p>';
        });
}

/**
 * Render เนื้อหารายละเอียดการจอง + ปุ่ม Action ลงใน Modal
 *
 * @param {Object} b ข้อมูลการจองจาก Server (รวม can_edit, can_cancel, can_approve)
 */
function renderBookingDetail(b) {
    const startFormatted = formatThaiDatetime(b.start_datetime);
    const endFormatted = formatThaiDatetime(b.end_datetime);

    document.getElementById('bookingDetailBody').innerHTML = `
        <div class="d-flex justify-content-between align-items-start mb-3">
            <h5 class="mb-0">${escapeHtml(b.title)}</h5>
            ${renderStatusBadge(b.status)}
        </div>
        <div class="detail-row"><i class="bi bi-door-open"></i> <span>${escapeHtml(b.room_name)}</span></div>
        <div class="detail-row"><i class="bi bi-clock"></i> <span>${startFormatted} — ${endFormatted}</span></div>
        <div class="detail-row"><i class="bi bi-person"></i> <span>${escapeHtml(b.booker_name)}</span></div>
        <div class="detail-row"><i class="bi bi-people"></i> <span>${b.participant || 0} คน</span></div>
        ${b.caretaker_name ? `<div class="detail-row"><i class="bi bi-person-badge"></i> <span>ผู้ดูแลห้อง: ${escapeHtml(b.caretaker_name)}${b.caretaker_phone ? ' (' + escapeHtml(b.caretaker_phone) + ')' : ''}</span></div>` : ''}
        ${b.remark ? `<div class="detail-row"><i class="bi bi-sticky"></i> <span>${escapeHtml(b.remark)}</span></div>` : ''}
        ${b.status === 'Cancel' && b.cancelled_reason ? `<div class="detail-row text-danger"><i class="bi bi-x-circle"></i> <span>เหตุผลยกเลิก: ${escapeHtml(b.cancelled_reason)}</span></div>` : ''}
    `;

    const footer = document.getElementById('bookingDetailFooter');
    footer.innerHTML = '';

    if (b.can_approve) {
        footer.innerHTML += `<button type="button" class="btn btn-success btn-sm" onclick="approveBooking(${b.id})"><i class="bi bi-check-lg me-1"></i>อนุมัติ</button>`;
    }
    if (b.can_edit && b.status !== 'Cancel') {
        footer.innerHTML += `<button type="button" class="btn btn-rbs-primary btn-sm" onclick="openEditModal(${b.id})"><i class="bi bi-pencil me-1"></i>แก้ไข</button>`;
    }
    if (b.can_cancel) {
        footer.innerHTML += `<button type="button" class="btn btn-outline-danger btn-sm" onclick="cancelBooking(${b.id})"><i class="bi bi-x-lg me-1"></i>ยกเลิกการจอง</button>`;
    }
    footer.innerHTML += `<button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">ปิด</button>`;
}

/**
 * แปลงข้อความ Escape HTML พื้นฐาน ป้องกัน XSS ตอนแทรกข้อมูลลง innerHTML
 * @param {string} str
 * @returns {string}
 */
function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}

/**
 * แปลงวันเวลารูปแบบฐานข้อมูล (Y-m-d H:i:s) เป็นข้อความอ่านง่าย (ไม่แปลงเป็น พ.ศ. ฝั่ง Client เพื่อความเรียบง่าย)
 * @param {string} datetimeStr
 * @returns {string}
 */
function formatThaiDatetime(datetimeStr) {
    const d = new Date(datetimeStr.replace(' ', 'T'));
    const days = ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'];
    const months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    const pad = (n) => String(n).padStart(2, '0');
    return `${days[d.getDay()]} ${d.getDate()} ${months[d.getMonth()]} ${d.getFullYear() + 543} ${pad(d.getHours())}:${pad(d.getMinutes())} น.`;
}

/**
 * ยกเลิกการจอง (มี SweetAlert2 ให้ยืนยันและกรอกเหตุผลก่อนเสมอ)
 * @param {number} id
 */
function cancelBooking(id) {
    Swal.fire({
        icon: 'warning',
        title: 'ยืนยันการยกเลิกการจอง?',
        input: 'text',
        inputPlaceholder: 'เหตุผลการยกเลิก (ไม่บังคับ)',
        showCancelButton: true,
        confirmButtonText: 'ยืนยันยกเลิก',
        cancelButtonText: 'กลับไปก่อน',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        const formData = new FormData();
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('action', 'cancel');
        formData.append('id', id);
        formData.append('reason', result.value || '');

        fetch(APP_URL + '/controllers/BookingController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (res) {
                // หน่วงเวลาเล็กน้อยก่อนเรียก Swal/Toast ใหม่ ป้องกัน SweetAlert2 ชนกันเองระหว่างที่
                // Dialog กรอกเหตุผลก่อนหน้ายังปิดตัวไม่สมบูรณ์ (Animation ค้าง ~300ms)
                setTimeout(function () {
                    if (res.success) {
                        bookingDetailModalEl.hide();
                        bookingCalendar.refetchEvents();
                        showToast('success', res.message);
                    } else {
                        showToast('error', res.message);
                    }
                }, 300);
            })
            .catch(function () { showToast('error', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้'); });
    });
}

/**
 * อนุมัติการจอง (Admin เท่านั้น เห็นปุ่มนี้)
 * @param {number} id
 */
function approveBooking(id) {
    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'approve');
    formData.append('id', id);

    fetch(APP_URL + '/controllers/BookingController.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (res) {
            if (res.success) {
                bookingDetailModalEl.hide();
                bookingCalendar.refetchEvents();
                showToast('success', res.message);
            } else {
                showToast('error', res.message);
            }
        })
        .catch(function () { showToast('error', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้'); });
}

/**
 * แปลง Date Object เป็นข้อความรูปแบบฐานข้อมูล (Y-m-d H:i:s) โดยใช้เวลาท้องถิ่นของเบราว์เซอร์ตรงๆ
 * ห้ามใช้ .toISOString() เพราะจะแปลงเป็นเวลา UTC ทำให้เวลาคลาดเคลื่อนจากที่มองเห็นบนปฏิทิน
 * (ประเทศไทยคือ UTC+7 ถ้าใช้ toISOString() เวลาจะเพี้ยนไป 7 ชั่วโมงทันที)
 *
 * @param {Date} date
 * @returns {string}
 */
function toMysqlDatetime(date) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
}

/**
 * เปลี่ยนเวลาการจองจากการลาก/ปรับขนาด Event บน Calendar โดยตรง
 *
 * @param {Object} event  Event Object ของ FullCalendar ที่ถูกย้าย/ปรับขนาด
 * @param {Function} revertFn ฟังก์ชันสำหรับย้อนกลับ หากบันทึกไม่สำเร็จ
 */
function handleReschedule(event, revertFn) {
    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'reschedule');
    formData.append('id', event.id);
    formData.append('start_datetime', toMysqlDatetime(event.start));
    formData.append('end_datetime', toMysqlDatetime(event.end || event.start));

    fetch(APP_URL + '/controllers/BookingController.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (res) {
            if (res.success) {
                showToast('success', res.message);
            } else {
                showToast('error', res.message);
                revertFn();
            }
        })
        .catch(function () {
            showToast('error', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
            revertFn();
        });
}
