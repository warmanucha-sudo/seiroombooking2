/**
 * ============================================================================
 * File: assets/js/activity_log.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการหน้าประวัติการใช้งานระบบ: ค้นหา/กรองแบบ Real-time และแบ่งหน้า
 * ============================================================================
 */

let currentLogPage = 1;
let logSearchTimer = null;
let actionOptionsLoaded = false;

document.addEventListener('DOMContentLoaded', function () {
    loadActivityLogs(1);
    bindActivityLogEvents();
});

/**
 * ผูก Event ของตัวกรองทั้งหมด
 */
function bindActivityLogEvents() {
    ['logDateFrom', 'logDateTo', 'logActionType'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', function () {
            loadActivityLogs(1);
        });
    });

    document.getElementById('logKeyword').addEventListener('input', function () {
        clearTimeout(logSearchTimer);
        logSearchTimer = setTimeout(function () { loadActivityLogs(1); }, 400);
    });
}

/**
 * สร้าง Query String จากตัวกรองปัจจุบันทั้งหมด
 * @param {number} page
 * @returns {string}
 */
function buildLogQueryString(page) {
    const params = new URLSearchParams();
    params.append('action', 'list');
    params.append('page', page);

    const dateFrom = document.getElementById('logDateFrom').value;
    const dateTo = document.getElementById('logDateTo').value;
    const actionType = document.getElementById('logActionType').value;
    const keyword = document.getElementById('logKeyword').value;

    if (dateFrom) params.append('date_from', dateFrom);
    if (dateTo) params.append('date_to', dateTo);
    if (actionType) params.append('action_type', actionType);
    if (keyword) params.append('keyword', keyword);

    return params.toString();
}

/**
 * โหลดประวัติการใช้งานตามตัวกรอง+หน้าปัจจุบัน แล้ว Render ตาราง + Pagination
 * @param {number} page
 */
function loadActivityLogs(page) {
    currentLogPage = page;

    fetch(APP_URL + '/controllers/ActivityLogController.php?' + buildLogQueryString(page), {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                showToast('error', result.message);
                return;
            }

            if (!actionOptionsLoaded) {
                populateActionOptions(result.data.actions);
                actionOptionsLoaded = true;
            }

            renderLogTable(result.data.logs);
            renderLogPagination(result.data.page, result.data.total_pages);
            document.getElementById('logTableSummary').textContent = `พบทั้งหมด ${result.data.total_rows} รายการ`;
        })
        .catch(function () {
            showToast('error', 'ไม่สามารถโหลดประวัติการใช้งานได้');
        });
}

/**
 * เติมตัวเลือก Dropdown ประเภทการกระทำจากรายการที่มีอยู่จริงในระบบ (โหลดครั้งแรกครั้งเดียว)
 * @param {Array} actions
 */
function populateActionOptions(actions) {
    const select = document.getElementById('logActionType');
    const labelMap = {
        LOGIN: 'เข้าสู่ระบบ', LOGIN_FAILED: 'เข้าสู่ระบบไม่สำเร็จ', LOGIN_BLOCKED: 'ถูกบล็อกการเข้าสู่ระบบ',
        LOGOUT: 'ออกจากระบบ', CREATE: 'เพิ่มข้อมูล', UPDATE: 'แก้ไขข้อมูล', DELETE: 'ลบข้อมูล',
    };
    actions.forEach(function (action) {
        const option = document.createElement('option');
        option.value = action;
        option.textContent = labelMap[action] || action;
        select.appendChild(option);
    });
}

/**
 * แปลงชื่อ Action เป็น Class สีของ Badge ที่เหมาะสม
 * @param {string} action
 * @returns {string}
 */
function logActionBadgeClass(action) {
    if (action === 'LOGIN' || action === 'CREATE') return 'badge-status-Approved';
    if (action === 'DELETE' || action === 'LOGIN_FAILED' || action === 'LOGIN_BLOCKED') return 'badge-status-Cancel';
    return 'badge-status-Waiting';
}

/**
 * Render ตารางประวัติการใช้งานทั้งหมด
 * @param {Array} logs
 */
function renderLogTable(logs) {
    const tbody = document.getElementById('logTableBody');

    if (!logs || logs.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">ไม่พบประวัติการใช้งานตามเงื่อนไขที่เลือก</td></tr>';
        return;
    }

    tbody.innerHTML = '';
    logs.forEach(function (log) {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td style="white-space:nowrap; font-size:13px;">${escapeHtmlLog(log.datetime)}</td>
            <td style="font-size:13.5px;">${escapeHtmlLog(log.user_name)}</td>
            <td><span class="badge ${logActionBadgeClass(log.action)}">${escapeHtmlLog(log.action_label)}</span></td>
            <td style="font-size:13px;">${escapeHtmlLog(log.description)}</td>
            <td style="font-size:12.5px; color:var(--rbs-text-muted);">${escapeHtmlLog(log.ip_address)}</td>
        `;
        tbody.appendChild(row);
    });
}

/**
 * Render ปุ่ม Pagination ตามจำนวนหน้าทั้งหมด
 * @param {number} currentPage
 * @param {number} totalPages
 */
function renderLogPagination(currentPage, totalPages) {
    const pagination = document.getElementById('logPagination');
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
                loadActivityLogs(page);
            }
        });
        li.appendChild(a);
        return li;
    };

    pagination.appendChild(createPageItem('«', currentPage - 1, currentPage === 1, false));

    // แสดงเลขหน้าแบบจำกัดช่วง (ไม่เกิน 7 ปุ่ม) กันกรณีมีหลายร้อยหน้า
    const maxButtons = 7;
    let startPage = Math.max(1, currentPage - Math.floor(maxButtons / 2));
    let endPage = Math.min(totalPages, startPage + maxButtons - 1);
    startPage = Math.max(1, endPage - maxButtons + 1);

    for (let p = startPage; p <= endPage; p++) {
        pagination.appendChild(createPageItem(String(p), p, false, p === currentPage));
    }

    pagination.appendChild(createPageItem('»', currentPage + 1, currentPage === totalPages, false));
}

/**
 * แปลงข้อความ Escape HTML พื้นฐาน ป้องกัน XSS ตอนแทรกข้อมูลลง innerHTML
 * @param {string} str
 * @returns {string}
 */
function escapeHtmlLog(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}
