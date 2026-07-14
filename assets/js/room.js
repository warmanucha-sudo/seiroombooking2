/**
 * ============================================================================
 * File: assets/js/room.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการหน้าจัดการห้องประชุมทั้งหมด:
 *     - โหลดตารางห้อง พร้อมค้นหาแบบ Real-time (Debounce) และแบ่งหน้า
 *     - เปิด Modal เพิ่ม/แก้ไขห้อง พร้อม Preview รูปภาพและ Sync Color Picker
 *     - ลบห้อง / สลับสถานะ Active-Disable ผ่าน AJAX
 * ============================================================================
 */

let roomFormModalEl = null;
let currentRoomPage = 1;
let roomSearchTimer = null;

document.addEventListener('DOMContentLoaded', function () {
    roomFormModalEl = new bootstrap.Modal(document.getElementById('roomFormModal'));

    loadRooms(1, '');
    bindRoomEvents();
});

/**
 * ผูก Event ต่างๆ ของหน้า: ค้นหา, ปุ่มเพิ่มห้อง, ฟอร์ม, Color Picker, Preview รูปภาพ
 */
function bindRoomEvents() {
    document.getElementById('roomSearchInput').addEventListener('input', function () {
        clearTimeout(roomSearchTimer);
        const keyword = this.value;
        roomSearchTimer = setTimeout(function () {
            loadRooms(1, keyword);
        }, 400);
    });

    document.getElementById('btnNewRoom').addEventListener('click', openCreateRoomModal);

    document.getElementById('roomForm').addEventListener('submit', submitRoomForm);

    // Sync ระหว่าง Color Picker (input[type=color]) กับช่องกรอกรหัสสี Hex
    document.getElementById('roomColor').addEventListener('input', function () {
        document.getElementById('roomColorHex').value = this.value;
    });
    document.getElementById('roomColorHex').addEventListener('input', function () {
        if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
            document.getElementById('roomColor').value = this.value;
        }
    });

    // Preview รูปภาพทันทีที่เลือกไฟล์
    document.getElementById('roomImageInput').addEventListener('change', function () {
        const file = this.files[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('roomImagePreview').innerHTML = `<img src="${e.target.result}" alt="preview">`;
        };
        reader.readAsDataURL(file);
    });

    // จำกัดช่องเบอร์โทรผู้ดูแลห้องให้กรอกได้เฉพาะตัวเลข ไม่เกิน 10 หลัก
    document.getElementById('roomCaretakerPhone').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 10);
    });
}

/**
 * โหลดรายการห้องประชุมจาก Server ตามหน้าและคำค้นหาที่ระบุ แล้ว Render ตาราง + Pagination
 *
 * @param {number} page
 * @param {string} keyword
 */
function loadRooms(page, keyword) {
    currentRoomPage = page;

    fetch(APP_URL + '/controllers/RoomController.php?action=list&page=' + page + '&keyword=' + encodeURIComponent(keyword), {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                showToast('error', result.message);
                return;
            }
            renderRoomTable(result.data.rooms);
            renderRoomPagination(result.data.page, result.data.total_pages, keyword);

            const summary = document.getElementById('roomTableSummary');
            summary.textContent = `พบทั้งหมด ${result.data.total_rows} ห้อง`;
        })
        .catch(function () {
            showToast('error', 'ไม่สามารถโหลดข้อมูลห้องประชุมได้');
        });
}

/**
 * Render แถวข้อมูลห้องประชุมทั้งหมดลงในตาราง
 *
 * @param {Array} rooms
 */
function renderRoomTable(rooms) {
    const tbody = document.getElementById('roomTableBody');

    if (!rooms || rooms.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">ไม่พบข้อมูลห้องประชุม</td></tr>';
        return;
    }

    tbody.innerHTML = '';
    rooms.forEach(function (room) {
        const thumb = room.image_url
            ? `<img src="${room.image_url}" class="room-thumb" alt="">`
            : `<div class="room-thumb room-thumb-placeholder" style="background:${room.color};"><i class="bi bi-door-open"></i></div>`;

        const statusBadge = room.status === 'Active'
            ? '<span class="badge badge-status-Approved">เปิดใช้งาน</span>'
            : '<span class="badge badge-status-Cancel">ปิดใช้งาน</span>';

        const row = document.createElement('tr');
        const caretakerLine = room.caretaker_name
            ? `<div style="font-size:11.5px; color:var(--rbs-text-muted);"><i class="bi bi-person-badge"></i> ${escapeHtmlRoom(room.caretaker_name)}${room.caretaker_phone ? ' · ' + escapeHtmlRoom(room.caretaker_phone) : ''}</div>`
            : '';
        row.innerHTML = `
            <td>${thumb}</td>
            <td>
                <div style="font-weight:500;">
                    <span class="dot-inline" style="background:${room.color};"></span>
                    ${escapeHtmlRoom(room.room_name)}
                </div>
                ${caretakerLine}
            </td>
            <td style="font-size:13.5px; color:var(--rbs-text-muted);">${escapeHtmlRoom(room.location || '-')}</td>
            <td class="text-center">${room.capacity} ที่นั่ง</td>
            <td class="text-center">${statusBadge}</td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-secondary" title="สลับสถานะ" onclick="toggleRoomStatus(${room.id})">
                    <i class="bi bi-toggle2-${room.status === 'Active' ? 'on' : 'off'}"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" title="แก้ไข" onclick="openEditRoomModal(${room.id})">
                    <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" title="ลบ" onclick="deleteRoom(${room.id})">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

/**
 * Render ปุ่ม Pagination ตามจำนวนหน้าทั้งหมด
 *
 * @param {number} currentPage
 * @param {number} totalPages
 * @param {string} keyword
 */
function renderRoomPagination(currentPage, totalPages, keyword) {
    const pagination = document.getElementById('roomPagination');
    pagination.innerHTML = '';

    if (totalPages <= 1) {
        return;
    }

    const createPageItem = (label, page, disabled, active) => {
        const li = document.createElement('li');
        li.className = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');
        const a = document.createElement('a');
        a.className = 'page-link';
        a.href = '#';
        a.textContent = label;
        a.addEventListener('click', function (e) {
            e.preventDefault();
            if (!disabled && !active) {
                loadRooms(page, keyword);
            }
        });
        li.appendChild(a);
        return li;
    };

    pagination.appendChild(createPageItem('«', currentPage - 1, currentPage === 1, false));
    for (let p = 1; p <= totalPages; p++) {
        pagination.appendChild(createPageItem(String(p), p, false, p === currentPage));
    }
    pagination.appendChild(createPageItem('»', currentPage + 1, currentPage === totalPages, false));
}

/**
 * เปิด Modal สำหรับเพิ่มห้องประชุมใหม่ (ฟอร์มว่างเปล่า)
 */
function openCreateRoomModal() {
    const form = document.getElementById('roomForm');
    form.reset();

    document.getElementById('roomId').value = '';
    document.getElementById('roomFormAction').value = 'create';
    document.getElementById('roomFormTitle').innerHTML = '<i class="bi bi-door-open me-2"></i>เพิ่มห้องประชุม';
    document.getElementById('roomImagePreview').innerHTML = '<i class="bi bi-image"></i>';
    document.getElementById('roomColor').value = '#0d6efd';
    document.getElementById('roomColorHex').value = '#0d6efd';

    roomFormModalEl.show();
}

/**
 * เปิด Modal สำหรับแก้ไขห้องประชุม พร้อมดึงข้อมูลปัจจุบันมาเติมในฟอร์ม
 *
 * @param {number} id
 */
function openEditRoomModal(id) {
    fetch(APP_URL + '/controllers/RoomController.php?action=detail&id=' + id, {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                showToast('error', result.message);
                return;
            }

            const r = result.data;
            const form = document.getElementById('roomForm');
            form.reset();

            document.getElementById('roomId').value = r.id;
            document.getElementById('roomFormAction').value = 'update';
            document.getElementById('roomFormTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>แก้ไขห้องประชุม';

            document.getElementById('roomName').value = r.room_name;
            document.getElementById('roomLocation').value = r.location || '';
            document.getElementById('roomCapacity').value = r.capacity;
            document.getElementById('roomDescription').value = r.description || '';
            document.getElementById('roomCaretakerName').value = r.caretaker_name || '';
            document.getElementById('roomCaretakerPhone').value = r.caretaker_phone || '';
            document.getElementById('roomColor').value = r.color;
            document.getElementById('roomColorHex').value = r.color;

            document.getElementById('roomImagePreview').innerHTML = r.image_url
                ? `<img src="${r.image_url}" alt="preview">`
                : '<i class="bi bi-image"></i>';

            roomFormModalEl.show();
        })
        .catch(function () {
            showToast('error', 'ไม่สามารถโหลดข้อมูลห้องประชุมได้');
        });
}

/**
 * Submit ฟอร์มเพิ่ม/แก้ไขห้องประชุมแบบ AJAX (multipart/form-data เพราะมีไฟล์รูปภาพ)
 *
 * @param {Event} e
 */
function submitRoomForm(e) {
    e.preventDefault();

    const form = document.getElementById('roomForm');
    const btnSave = document.getElementById('btnSaveRoom');
    const btnSaveText = document.getElementById('btnSaveRoomText');
    const btnSaveSpinner = document.getElementById('btnSaveRoomSpinner');

    btnSave.disabled = true;
    btnSaveText.textContent = 'กำลังบันทึก...';
    btnSaveSpinner.classList.remove('d-none');

    const formData = new FormData(form);
    // input[type=color] มีอยู่แล้วใน Form แต่เผื่อผู้ใช้พิมพ์ Hex เองไม่ครบ ให้ยึดค่าจาก Color Picker เป็นหลัก
    formData.set('color', document.getElementById('roomColor').value);

    fetch(APP_URL + '/controllers/RoomController.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            btnSave.disabled = false;
            btnSaveText.textContent = 'บันทึก';
            btnSaveSpinner.classList.add('d-none');

            if (result.success) {
                roomFormModalEl.hide();
                loadRooms(currentRoomPage, document.getElementById('roomSearchInput').value);
                showToast('success', result.message);
            } else {
                Swal.fire({ icon: 'error', title: 'ไม่สามารถบันทึกได้', text: result.message, confirmButtonColor: '#3b82f6' });
            }
        })
        .catch(function () {
            btnSave.disabled = false;
            btnSaveText.textContent = 'บันทึก';
            btnSaveSpinner.classList.add('d-none');
            Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
        });
}

/**
 * ลบห้องประชุม (มี SweetAlert2 ยืนยันก่อนเสมอ เพราะเป็นการลบถาวร)
 *
 * @param {number} id
 */
function deleteRoom(id) {
    Swal.fire({
        icon: 'warning',
        title: 'ยืนยันการลบห้องประชุม?',
        text: 'การลบไม่สามารถย้อนกลับได้ หากห้องนี้มีประวัติการจองอยู่ ระบบจะไม่อนุญาตให้ลบ',
        showCancelButton: true,
        confirmButtonText: 'ยืนยันลบ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        const formData = new FormData();
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('action', 'delete');
        formData.append('id', id);

        fetch(APP_URL + '/controllers/RoomController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (res) {
                if (res.success) {
                    loadRooms(currentRoomPage, document.getElementById('roomSearchInput').value);
                    showToast('success', res.message);
                } else {
                    Swal.fire({ icon: 'error', title: 'ไม่สามารถลบได้', text: res.message, confirmButtonColor: '#3b82f6' });
                }
            })
            .catch(function () { showToast('error', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้'); });
    });
}

/**
 * สลับสถานะห้องประชุมระหว่าง เปิดใช้งาน / ปิดใช้งาน
 *
 * @param {number} id
 */
function toggleRoomStatus(id) {
    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'toggle_status');
    formData.append('id', id);

    fetch(APP_URL + '/controllers/RoomController.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (res) {
            if (res.success) {
                loadRooms(currentRoomPage, document.getElementById('roomSearchInput').value);
                showToast('success', res.message);
            } else {
                showToast('error', res.message);
            }
        })
        .catch(function () { showToast('error', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้'); });
}

/**
 * แปลงข้อความ Escape HTML พื้นฐาน ป้องกัน XSS ตอนแทรกข้อมูลลง innerHTML
 * @param {string} str
 * @returns {string}
 */
function escapeHtmlRoom(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}
