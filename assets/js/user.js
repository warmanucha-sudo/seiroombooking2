/**
 * ============================================================================
 * File: assets/js/user.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการหน้าจัดการผู้ใช้งานทั้งหมด:
 *     - โหลดตารางผู้ใช้ พร้อมค้นหาแบบ Real-time (Debounce) และแบ่งหน้า
 *     - เปิด Modal เพิ่ม/แก้ไขผู้ใช้ (ซ่อนช่องรหัสผ่านตอนแก้ไข เพราะแก้ผ่าน Reset Password แยก)
 *     - รีเซ็ตรหัสผ่าน / ลบผู้ใช้ / สลับสถานะเปิด-ปิดการใช้งาน ผ่าน AJAX
 * ============================================================================
 */

let userFormModalEl = null;
let currentUserPage = 1;
let userSearchTimer = null;

document.addEventListener('DOMContentLoaded', function () {
    userFormModalEl = new bootstrap.Modal(document.getElementById('userFormModal'));

    loadUsers(1, '');
    bindUserEvents();
});

/**
 * ผูก Event ต่างๆ ของหน้า: ค้นหา, ปุ่มเพิ่มผู้ใช้, ฟอร์ม, Preview รูปโปรไฟล์
 */
function bindUserEvents() {
    document.getElementById('userSearchInput').addEventListener('input', function () {
        clearTimeout(userSearchTimer);
        const keyword = this.value;
        userSearchTimer = setTimeout(function () {
            loadUsers(1, keyword);
        }, 400);
    });

    document.getElementById('btnNewUser').addEventListener('click', openCreateUserModal);
    document.getElementById('userForm').addEventListener('submit', submitUserForm);

    document.getElementById('userAvatarInput').addEventListener('change', function () {
        const file = this.files[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('userAvatarPreview').innerHTML = `<img src="${e.target.result}" alt="preview">`;
        };
        reader.readAsDataURL(file);
    });
}

/**
 * โหลดรายชื่อผู้ใช้จาก Server ตามหน้าและคำค้นหาที่ระบุ แล้ว Render ตาราง + Pagination
 *
 * @param {number} page
 * @param {string} keyword
 */
function loadUsers(page, keyword) {
    currentUserPage = page;

    fetch(APP_URL + '/controllers/UserController.php?action=list&page=' + page + '&keyword=' + encodeURIComponent(keyword), {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                showToast('error', result.message);
                return;
            }
            renderUserTable(result.data.users);
            renderUserPagination(result.data.page, result.data.total_pages, keyword);
            document.getElementById('userTableSummary').textContent = `พบทั้งหมด ${result.data.total_rows} คน`;
        })
        .catch(function () {
            showToast('error', 'ไม่สามารถโหลดข้อมูลผู้ใช้งานได้');
        });
}

/**
 * Render แถวข้อมูลผู้ใช้งานทั้งหมดลงในตาราง
 *
 * @param {Array} users
 */
function renderUserTable(users) {
    const tbody = document.getElementById('userTableBody');

    if (!users || users.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูลผู้ใช้งาน</td></tr>';
        return;
    }

    tbody.innerHTML = '';
    users.forEach(function (user) {
        const avatar = user.avatar_url
            ? `<img src="${user.avatar_url}" class="user-table-avatar" alt="">`
            : `<div class="user-table-avatar user-table-avatar-placeholder">${escapeHtmlUser((user.fullname || '?').charAt(0))}</div>`;

        const roleBadge = user.role === 'Admin'
            ? '<span class="badge" style="background:#ede9fe; color:#5b21b6;">ผู้ดูแลระบบ</span>'
            : '<span class="badge" style="background:#e0f2fe; color:#075985;">ผู้ใช้งานทั่วไป</span>';

        const statusBadge = Number(user.is_active) === 1
            ? '<span class="badge badge-status-Approved">เปิดใช้งาน</span>'
            : '<span class="badge badge-status-Cancel">ปิดใช้งาน</span>';

        // ป้องกันผู้ดูแลระบบลบ/ปิดใช้งานบัญชีตัวเองผ่านหน้าจอ (Server ก็บล็อกซ้ำอีกชั้นอยู่แล้ว)
        const disabledSelfAttr = user.is_self ? 'disabled title="ไม่สามารถทำรายการกับบัญชีตัวเองได้"' : '';

        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${avatar}</td>
            <td>
                <div style="font-weight:500;">${escapeHtmlUser(user.fullname)}</div>
                ${user.is_self ? '<div style="font-size:11.5px; color:var(--rbs-accent);">(บัญชีของคุณ)</div>' : ''}
            </td>
            <td style="font-size:13.5px;">${escapeHtmlUser(user.username)}</td>
            <td style="font-size:13.5px; color:var(--rbs-text-muted);">${escapeHtmlUser(user.department || '-')}</td>
            <td class="text-center">${roleBadge}</td>
            <td class="text-center">${statusBadge}</td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-secondary" title="รีเซ็ตรหัสผ่าน" onclick="resetUserPassword(${user.id})">
                    <i class="bi bi-key"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" title="สลับสถานะ" onclick="toggleUserStatus(${user.id})" ${disabledSelfAttr}>
                    <i class="bi bi-toggle2-${Number(user.is_active) === 1 ? 'on' : 'off'}"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" title="แก้ไข" onclick="openEditUserModal(${user.id})">
                    <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" title="ลบ" onclick="deleteUser(${user.id})" ${disabledSelfAttr}>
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
function renderUserPagination(currentPage, totalPages, keyword) {
    const pagination = document.getElementById('userPagination');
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
                loadUsers(page, keyword);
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
 * เปิด Modal สำหรับเพิ่มผู้ใช้งานใหม่ (แสดงช่องรหัสผ่าน เพราะจำเป็นตอนสร้าง)
 */
function openCreateUserModal() {
    const form = document.getElementById('userForm');
    form.reset();

    document.getElementById('userId').value = '';
    document.getElementById('userFormAction').value = 'create';
    document.getElementById('userFormTitle').innerHTML = '<i class="bi bi-person-plus me-2"></i>เพิ่มผู้ใช้งาน';
    document.getElementById('userAvatarPreview').innerHTML = '<i class="bi bi-person"></i>';

    document.getElementById('passwordFieldWrapper').classList.remove('d-none');
    document.getElementById('userPassword').setAttribute('required', 'required');
    document.getElementById('userUsername').removeAttribute('disabled');

    userFormModalEl.show();
}

/**
 * เปิด Modal สำหรับแก้ไขผู้ใช้งาน (ซ่อนช่องรหัสผ่าน เพราะแก้ผ่านปุ่ม "รีเซ็ตรหัสผ่าน" แยกต่างหาก)
 *
 * @param {number} id
 */
function openEditUserModal(id) {
    fetch(APP_URL + '/controllers/UserController.php?action=detail&id=' + id, {
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (result) {
            if (!result.success) {
                showToast('error', result.message);
                return;
            }

            const u = result.data;
            const form = document.getElementById('userForm');
            form.reset();

            document.getElementById('userId').value = u.id;
            document.getElementById('userFormAction').value = 'update';
            document.getElementById('userFormTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>แก้ไขข้อมูลผู้ใช้งาน';

            document.getElementById('userFullname').value = u.fullname;
            document.getElementById('userUsername').value = u.username;
            document.getElementById('userRole').value = u.role;
            document.getElementById('userDepartment').value = u.department || '';
            document.getElementById('userPhone').value = u.phone || '';
            document.getElementById('userEmail').value = u.email || '';

            document.getElementById('userAvatarPreview').innerHTML = u.avatar_url
                ? `<img src="${u.avatar_url}" alt="preview">`
                : '<i class="bi bi-person"></i>';

            // ซ่อนช่องรหัสผ่านตอนแก้ไข (ไม่บังคับกรอก และไม่ส่งค่าไปกับฟอร์มนี้)
            document.getElementById('passwordFieldWrapper').classList.add('d-none');
            document.getElementById('userPassword').removeAttribute('required');
            document.getElementById('userPassword').value = '';

            userFormModalEl.show();
        })
        .catch(function () {
            showToast('error', 'ไม่สามารถโหลดข้อมูลผู้ใช้งานได้');
        });
}

/**
 * Submit ฟอร์มเพิ่ม/แก้ไขผู้ใช้งานแบบ AJAX (multipart/form-data เพราะมีไฟล์รูปโปรไฟล์)
 *
 * @param {Event} e
 */
function submitUserForm(e) {
    e.preventDefault();

    const form = document.getElementById('userForm');
    const btnSave = document.getElementById('btnSaveUser');
    const btnSaveText = document.getElementById('btnSaveUserText');
    const btnSaveSpinner = document.getElementById('btnSaveUserSpinner');

    btnSave.disabled = true;
    btnSaveText.textContent = 'กำลังบันทึก...';
    btnSaveSpinner.classList.remove('d-none');

    const formData = new FormData(form);

    fetch(APP_URL + '/controllers/UserController.php', {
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
                userFormModalEl.hide();
                loadUsers(currentUserPage, document.getElementById('userSearchInput').value);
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
 * รีเซ็ตรหัสผ่านผู้ใช้ (Admin กำหนดรหัสผ่านใหม่เองผ่าน SweetAlert2)
 *
 * @param {number} id
 */
function resetUserPassword(id) {
    Swal.fire({
        icon: 'question',
        title: 'ตั้งรหัสผ่านใหม่',
        input: 'password',
        inputPlaceholder: 'รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร)',
        inputAttributes: {
            autocomplete: 'new-password',
        },
        showCancelButton: true,
        confirmButtonText: 'บันทึกรหัสผ่านใหม่',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#3b82f6',
        cancelButtonColor: '#64748b',
        inputValidator: function (value) {
            if (!value || value.length < 8) {
                return 'รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร';
            }
        },
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }

        const formData = new FormData();
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('action', 'reset_password');
        formData.append('id', id);
        formData.append('new_password', result.value);

        fetch(APP_URL + '/controllers/UserController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (res) {
                // หน่วงเวลาเล็กน้อยก่อนเรียก Swal.fire() ใหม่ (Toast) เพราะ Dialog กรอกรหัสผ่านก่อนหน้า
                // ยังมี Animation ปิดตัวเองอยู่ (~300ms) หากยิง Swal.fire() ซ้อนทันทีจะชนกันเอง
                // ทำให้แอตทริบิวต์ aria-hidden ของ SweetAlert2 ค้างอยู่บนตาราง มองเห็นเป็นแถวหายไปชั่วคราว
                setTimeout(function () {
                    // Reload ตารางใหม่เสมอ เพื่อ Re-render แถวให้สะอาด ไม่ให้มี State ค้าง แม้ข้อมูลจะไม่เปลี่ยนก็ตาม
                    loadUsers(currentUserPage, document.getElementById('userSearchInput').value);

                    if (res.success) {
                        showToast('success', res.message);
                    } else {
                        Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: res.message, confirmButtonColor: '#3b82f6' });
                    }
                }, 300);
            })
            .catch(function () {
                setTimeout(function () { showToast('error', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้'); }, 300);
            });
    });
}

/**
 * ลบผู้ใช้งาน (มี SweetAlert2 ยืนยันก่อนเสมอ เพราะเป็นการลบถาวร)
 *
 * @param {number} id
 */
function deleteUser(id) {
    Swal.fire({
        icon: 'warning',
        title: 'ยืนยันการลบผู้ใช้งาน?',
        text: 'การลบไม่สามารถย้อนกลับได้ หากผู้ใช้นี้มีประวัติการจองอยู่ ระบบจะไม่อนุญาตให้ลบ',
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

        fetch(APP_URL + '/controllers/UserController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (res) {
                if (res.success) {
                    loadUsers(currentUserPage, document.getElementById('userSearchInput').value);
                    showToast('success', res.message);
                } else {
                    Swal.fire({ icon: 'error', title: 'ไม่สามารถลบได้', text: res.message, confirmButtonColor: '#3b82f6' });
                }
            })
            .catch(function () { showToast('error', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้'); });
    });
}

/**
 * สลับสถานะผู้ใช้งานระหว่าง เปิดใช้งาน / ปิดใช้งาน
 *
 * @param {number} id
 */
function toggleUserStatus(id) {
    const formData = new FormData();
    formData.append('csrf_token', CSRF_TOKEN);
    formData.append('action', 'toggle_status');
    formData.append('id', id);

    fetch(APP_URL + '/controllers/UserController.php', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
    })
        .then(function (res) { return res.json(); })
        .then(function (res) {
            if (res.success) {
                loadUsers(currentUserPage, document.getElementById('userSearchInput').value);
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
function escapeHtmlUser(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
}
