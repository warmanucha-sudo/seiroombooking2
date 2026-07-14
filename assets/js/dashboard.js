/**
 * ============================================================================
 * File: assets/js/dashboard.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   ดึงข้อมูลสถิติและรายการจองวันนี้จาก DashboardController (action=stats)
 *   และ Render FullCalendar โดยดึง Event จาก DashboardController (action=events)
 * ============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    loadDashboardStats();
    initDashboardCalendar();
});

/**
 * แปลงรหัสสถานะการจอง (Waiting/Approved/Cancel) เป็นป้ายภาษาไทยพร้อม Class สี
 *
 * @param {string} status
 * @returns {string} HTML ของ Badge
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
 * ดึงข้อมูลสรุปการ์ดสถิติ + ตารางรายการจองวันนี้ แล้วนำมาแสดงผลบนหน้า Dashboard
 */
function loadDashboardStats() {
    fetch(APP_URL + '/controllers/DashboardController.php?action=stats', {
        credentials: 'same-origin',
    })
        .then(function (response) { return response.json(); })
        .then(function (result) {
            if (!result.success) {
                showToast('error', result.message || 'ไม่สามารถโหลดข้อมูลแดชบอร์ดได้');
                return;
            }

            const data = result.data;
            document.getElementById('statTotalRooms').textContent = data.total_rooms;
            document.getElementById('statTodayBookings').textContent = data.today_bookings;
            document.getElementById('statTotalBookings').textContent = data.total_bookings;
            document.getElementById('statAvailableNow').textContent = data.available_now;

            renderTodayBookingsTable(data.today_list);
        })
        .catch(function (error) {
            console.error('loadDashboardStats failed:', error);
            showToast('error', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
        });
}

/**
 * Render ตารางรายการจองวันนี้จากข้อมูลที่ได้รับ
 *
 * @param {Array} list รายการจองวันนี้
 */
function renderTodayBookingsTable(list) {
    const tbody = document.getElementById('todayBookingsBody');
    tbody.innerHTML = '';

    if (!list || list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-4">ยังไม่มีรายการจองในวันนี้</td></tr>';
        return;
    }

    list.forEach(function (item) {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td style="white-space:nowrap; font-size:13px;">${item.time_range}</td>
            <td>
                <div style="font-weight:500; font-size:13.5px;">
                    <span class="badge" style="background:${item.color}; width:8px; height:8px; padding:0; border-radius:50%; display:inline-block; margin-right:6px;"></span>
                    ${item.room_name}
                </div>
                <div style="font-size:12.5px; color:var(--rbs-text-muted);">${item.title}</div>
            </td>
            <td style="font-size:13px;">${item.booker_name}</td>
            <td>${renderStatusBadge(item.status)}</td>
        `;
        tbody.appendChild(row);
    });
}

/**
 * เตรียมใช้งาน FullCalendar บน Dashboard (มุมมองภาพรวมแบบ Month)
 * คลิกวันที่ / Event จะพาไปยังหน้า จองห้องประชุม (Booking Module) ในขั้นตอนถัดไป
 */
function initDashboardCalendar() {
    const calendarEl = document.getElementById('dashboardCalendar');
    if (!calendarEl) {
        return;
    }

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'th',
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: '',
        },
        buttonText: { today: 'วันนี้' },
        events: {
            url: APP_URL + '/controllers/DashboardController.php?action=events',
            method: 'GET',
            failure: function () {
                showToast('error', 'ไม่สามารถโหลดข้อมูลปฏิทินได้');
            },
        },
        eventDisplay: 'block',
        dayMaxEvents: 3,

        // คลิกวันที่ว่าง -> ไปหน้าจองห้องประชุมพร้อมส่งวันที่ที่เลือกไปด้วย
        dateClick: function (info) {
            window.location.href = APP_URL + '/views/booking/index.php?date=' + info.dateStr;
        },

        // คลิกรายการจองที่มีอยู่ -> ไปหน้าจองห้องประชุมเพื่อดูรายละเอียด/แก้ไข
        eventClick: function (info) {
            window.location.href = APP_URL + '/views/booking/index.php?booking_id=' + info.event.id;
        },
    });

    calendar.render();
}
