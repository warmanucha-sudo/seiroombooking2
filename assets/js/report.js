/**
 * ============================================================================
 * File: assets/js/report.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการหน้ารายงานการจองทั้งหมด:
 *     - ค้นหา/กรองข้อมูลแบบ Real-time (Debounce) ตามช่องกรอกต่างๆ
 *     - ปุ่มลัดช่วงเวลา (วันนี้ / เดือนนี้ / ปีนี้) และล้างตัวกรอง
 *     - Export Excel และเปิดหน้าพิมพ์/บันทึกเป็น PDF ตามตัวกรองปัจจุบัน
 * ============================================================================
 */

let reportSearchTimer = null;

document.addEventListener('DOMContentLoaded', function () {
    loadReport();
    bindReportEvents();
});

/**
 * ผูก Event ของตัวกรองทั้งหมด, ปุ่มลัดช่วงเวลา, ปุ่มล้างตัวกรอง, และปุ่ม Export
 */
function bindReportEvents() {
    // ช่องวันที่/ห้อง/สถานะ -> โหลดใหม่ทันทีที่เปลี่ยน
    ['filterDateFrom', 'filterDateTo', 'filterRoom', 'filterStatus'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', function () { loadReport(); });
        }
    });

    // ช่องคำค้นหา -> Debounce ก่อนค้นหาจริง (ลดการยิง Request ถี่เกินไปขณะพิมพ์)
    ['filterKeyword', 'filterDepartment'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', function () {
                clearTimeout(reportSearchTimer);
                reportSearchTimer = setTimeout(loadReport, 400);
            });
        }
    });

    // ปุ่มลัดช่วงเวลา: วันนี้ / เดือนนี้ / ปีนี้
    document.querySelectorAll('[data-period]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyQuickPeriod(this.getAttribute('data-period'));
        });
    });

    document.getElementById('btnClearFilter').addEventListener('click', clearReportFilters);
    document.getElementById('btnExportExcel').addEventListener('click', exportExcel);
    document.getElementById('btnPrint').addEventListener('click', openPrintView);
}

/**
 * แปลง Date Object เป็นข้อความ YYYY-MM-DD
 * @param {Date} date
 * @returns {string}
 */
function formatDateForInput(date) {
    const pad = (n) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/**
 * ตั้งค่าช่วงวันที่ตามปุ่มลัดที่เลือก (วันนี้ / เดือนนี้ / ปีนี้) แล้วค้นหาใหม่ทันที
 * @param {string} period
 */
function applyQuickPeriod(period) {
    const now = new Date();
    let from, to;

    if (period === 'today') {
        from = to = now;
    } else if (period === 'month') {
        from = new Date(now.getFullYear(), now.getMonth(), 1);
        to = new Date(now.getFullYear(), now.getMonth() + 1, 0);
    } else if (period === 'year') {
        from = new Date(now.getFullYear(), 0, 1);
        to = new Date(now.getFullYear(), 11, 31);
    } else {
        return;
    }

    document.getElementById('filterDateFrom').value = formatDateForInput(from);
    document.getElementById('filterDateTo').value = formatDateForInput(to);
    loadReport();
}

/**
 * ล้างตัวกรองทั้งหมด แล้วค้นหาใหม่ (แสดงข้อมูลทั้งหมดที่มีสิทธิ์เห็น)
 */
function clearReportFilters() {
    document.getElementById('reportFilterForm').reset();
    loadReport();
}

/**
 * รวบรวมค่าตัวกรองปัจจุบันทั้งหมดเป็น Query String (ใช้ร่วมกันทั้ง list/export_excel/print)
 * @returns {string}
 */
function buildFilterQueryString() {
    const params = new URLSearchParams();
    const dateFrom = document.getElementById('filterDateFrom').value;
    const dateTo = document.getElementById('filterDateTo').value;
    const room = document.getElementById('filterRoom').value;
    const status = document.getElementById('filterStatus').value;
    const keyword = document.getElementById('filterKeyword').value;
    const departmentEl = document.getElementById('filterDepartment');

    if (dateFrom) params.append('date_from', dateFrom);
    if (dateTo) params.append('date_to', dateTo);
    if (room) params.append('room_id', room);
    if (status) params.append('status', status);
    if (keyword) params.append('keyword', keyword);
    if (departmentEl && departmentEl.value) params.append('department', departmentEl.value);

    return params.toString();
}

/**
 * โหลดข้อมูลรายงานตามตัวกรองปัจจุบัน แล้ว Render ตาราง + สรุปผล
 */
function loadReport() {
    const tbody = document.getElementById('reportTableBody');
    const colCount = document.querySelectorAll('#reportTableBody').length ? document.querySelectorAll('thead th').length : 8;
    tbody.innerHTML = `<tr><td colspan="${colCount}" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div>กำลังโหลดข้อมูล...</td></tr>`;

    fetch(APP_URL + '/controllers/ReportController.php?action=list&' + buildFilterQueryString(), {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                showToast('error', result.message);
                return;
            }
            renderReportTable(result.data.rows);
            renderReportSummary(result.data.total, result.data.summary);
        })
        .catch(function () {
            showToast('error', 'ไม่สามารถโหลดข้อมูลรายงานได้');
        });
}

/**
 * แปลงรหัสสถานะเป็นป้ายภาษาไทยพร้อม Class สี
 * @param {string} status
 * @param {string} label
 * @returns {string}
 */
function renderReportStatusBadge(status, label) {
    const clsMap = { Waiting: 'badge-status-Waiting', Approved: 'badge-status-Approved', Cancel: 'badge-status-Cancel' };
    return `<span class="badge ${clsMap[status] || ''}">${label}</span>`;
}

/**
 * Render ตารางผลลัพธ์รายงานทั้งหมด
 * @param {Array} rows
 */
function renderReportTable(rows) {
    const tbody = document.getElementById('reportTableBody');
    const isAdminView = document.querySelectorAll('thead th').length === 8;

    if (!rows || rows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${isAdminView ? 8 : 7}" class="text-center text-muted py-4">ไม่พบข้อมูลตามเงื่อนไขที่เลือก</td></tr>`;
        return;
    }

    tbody.innerHTML = '';
    rows.forEach(function (row) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td style="white-space:nowrap; font-size:13px;">${escapeHtmlReport(row.date_thai)}</td>
            <td style="white-space:nowrap; font-size:13px;">${escapeHtmlReport(row.time_range)}</td>
            <td>${escapeHtmlReport(row.room_name)}</td>
            <td>${escapeHtmlReport(row.title)}</td>
            <td>${escapeHtmlReport(row.booker_name)}</td>
            ${isAdminView ? `<td>${escapeHtmlReport(row.department)}</td>` : ''}
            <td class="text-center">${row.participant}</td>
            <td class="text-center">${renderReportStatusBadge(row.status, row.status_label)}</td>
        `;
        tbody.appendChild(tr);
    });
}

/**
 * แสดงข้อความสรุปผลรวมด้านบนตาราง (จำนวนทั้งหมด + แยกตามสถานะ)
 * @param {number} total
 * @param {Object} summary
 */
function renderReportSummary(total, summary) {
    const el = document.getElementById('reportSummary');
    el.innerHTML = `พบทั้งหมด <strong>${total}</strong> รายการ`
        + ` &middot; รอดำเนินการ ${summary.Waiting || 0}`
        + ` &middot; อนุมัติแล้ว ${summary.Approved || 0}`
        + ` &middot; ยกเลิก ${summary.Cancel || 0}`;
}

/**
 * เรียก Export Excel ตามตัวกรองปัจจุบัน (ดาวน์โหลดไฟล์ทันที)
 */
function exportExcel() {
    window.location.href = APP_URL + '/controllers/ReportController.php?action=export_excel&' + buildFilterQueryString();
}

/**
 * เปิดหน้าต่างใหม่สำหรับพิมพ์/บันทึกเป็น PDF ตามตัวกรองปัจจุบัน
 */
function openPrintView() {
    window.open(APP_URL + '/controllers/ReportController.php?action=print&' + buildFilterQueryString(), '_blank');
}

/**
 * แปลงข้อความ Escape HTML พื้นฐาน ป้องกัน XSS ตอนแทรกข้อมูลลง innerHTML
 * @param {string} str
 * @returns {string}
 */
function escapeHtmlReport(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}
