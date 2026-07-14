/**
 * ============================================================================
 * File: assets/js/common.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   JavaScript ส่วนกลางที่ใช้ร่วมกันทุกหน้าหลัง Login
 *   ตอนนี้ครอบคลุม: การเปิด/ปิด Sidebar บนหน้าจอมือถือ (Off-canvas)
 * ============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    const sidebar        = document.getElementById('rbsSidebar');
    const sidebarToggle  = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (sidebar && sidebarToggle && sidebarOverlay) {
        /**
         * เปิด Sidebar บนมือถือ พร้อมแสดง Overlay ด้านหลัง
         */
        function openSidebar() {
            sidebar.classList.add('show');
            sidebarOverlay.classList.add('show');
        }

        /**
         * ปิด Sidebar บนมือถือ พร้อมซ่อน Overlay
         */
        function closeSidebar() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
        }

        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.contains('show') ? closeSidebar() : openSidebar();
        });

        sidebarOverlay.addEventListener('click', closeSidebar);

        // ปิด Sidebar อัตโนมัติเมื่อคลิกเลือกเมนูใดๆ บนมือถือ (ให้ประสบการณ์เหมือนแอป)
        sidebar.querySelectorAll('a.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) {
                    closeSidebar();
                }
            });
        });
    }

    // ----------------------------------------------------------------------
    // ระบบแจ้งเตือนรายการรออนุมัติ (Admin เท่านั้น) — โหลดตอนเปิดหน้า + รีเฟรชทุก 60 วินาที
    // ----------------------------------------------------------------------
    if (document.getElementById('notificationBell')) {
        loadPendingApprovals();
        setInterval(loadPendingApprovals, 60000);
    }
});

/**
 * ดึงจำนวน + รายการจองที่รอการอนุมัติ แล้วอัปเดต Badge และ Dropdown บนกระดิ่งแจ้งเตือน
 */
function loadPendingApprovals() {
    fetch(APP_URL + '/controllers/NotificationController.php?action=pending_approvals', {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                return;
            }
            renderNotificationBadge(result.data.count);
            renderNotificationList(result.data.list);
        })
        .catch(function () { /* เงียบไว้ ไม่รบกวนผู้ใช้หากแจ้งเตือนโหลดไม่สำเร็จ */ });
}

/**
 * อัปเดตตัวเลข Badge สีแดงบนไอคอนกระดิ่ง (ซ่อนถ้าไม่มีรายการรออนุมัติ)
 *
 * @param {number} count
 */
function renderNotificationBadge(count) {
    const badge = document.getElementById('notificationBadge');
    if (!badge) {
        return;
    }
    if (count > 0) {
        badge.textContent = count > 99 ? '99+' : String(count);
        badge.classList.remove('d-none');
    } else {
        badge.classList.add('d-none');
    }
}

/**
 * Render รายการจองที่รอการอนุมัติลงใน Dropdown ของกระดิ่งแจ้งเตือน
 * แต่ละรายการคลิกแล้วพาไปหน้าปฏิทินพร้อมเปิดรายละเอียดการจองนั้นทันที
 *
 * @param {Array} list
 */
function renderNotificationList(list) {
    const container = document.getElementById('notificationList');
    if (!container) {
        return;
    }

    if (!list || list.length === 0) {
        container.innerHTML = '<div class="text-center text-muted py-3" style="font-size:13px;">ไม่มีรายการรออนุมัติ</div>';
        return;
    }

    let html = '';
    list.forEach(function (item) {
        html += `
            <a href="${APP_URL}/views/booking/index.php?booking_id=${item.id}" class="dropdown-item notification-item">
                <div style="font-weight:500; font-size:13.5px;">${escapeHtmlCommon(item.title)}</div>
                <div style="font-size:12px; color:var(--rbs-text-muted);">
                    <i class="bi bi-door-open"></i> ${escapeHtmlCommon(item.room_name)} &middot; ${escapeHtmlCommon(item.time_range)}
                </div>
            </a>
        `;
    });
    container.innerHTML = html;
}

/**
 * แปลงข้อความ Escape HTML พื้นฐาน ป้องกัน XSS ตอนแทรกข้อมูลลง innerHTML
 * @param {string} str
 * @returns {string}
 */
function escapeHtmlCommon(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}

/**
 * Helper กลาง: แสดง Toast แจ้งเตือนมุมขวาบน ใช้ได้จากทุกหน้า (ต้องโหลด SweetAlert2 ก่อน)
 *
 * @param {string} icon    'success' | 'error' | 'warning' | 'info'
 * @param {string} title   ข้อความที่ต้องการแสดง
 */
function showToast(icon, title) {
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true,
    });
    Toast.fire({ icon: icon, title: title });
}
