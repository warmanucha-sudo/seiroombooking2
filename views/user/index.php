<?php
/**
 * ============================================================================
 * File: views/user/index.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าจัดการผู้ใช้งาน (Admin เท่านั้น) — เพิ่ม/แก้ไข/รีเซ็ตรหัสผ่าน/ลบ/ปิดการใช้งาน
 *   ค้นหาแบบ Real-time + แบ่งหน้า ทุกการทำงานผ่าน AJAX ไปยัง UserController.php
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_admin();

$pageTitle  = 'จัดการผู้ใช้งาน';
$activeMenu = 'user';
require __DIR__ . '/../../includes/header.php';
?>

<!-- ============================== Toolbar ============================== -->
<div class="dashboard-card mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="position-relative" style="max-width: 320px; width:100%;">
            <i class="bi bi-search position-absolute" style="left:12px; top:50%; transform:translateY(-50%); color:var(--rbs-text-muted);"></i>
            <input type="text" class="form-control ps-5" id="userSearchInput" autocomplete="off" placeholder="ค้นหาชื่อ, Username หรือแผนก...">
        </div>
        <button type="button" class="btn btn-rbs-primary" id="btnNewUser">
            <i class="bi bi-person-plus me-1"></i>เพิ่มผู้ใช้งาน
        </button>
    </div>
</div>

<!-- ============================== User Table ============================== -->
<div class="dashboard-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th style="width:60px;"></th>
                    <th>ชื่อ-นามสกุล</th>
                    <th>Username</th>
                    <th>แผนก</th>
                    <th class="text-center">สิทธิ์</th>
                    <th class="text-center">สถานะ</th>
                    <th class="text-end">จัดการ</th>
                </tr>
            </thead>
            <tbody id="userTableBody">
                <tr><td colspan="7" class="text-center text-muted py-4"><div class="spinner-border spinner-border-sm me-2"></div>กำลังโหลดข้อมูล...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2 flex-wrap gap-2">
        <div class="text-muted" style="font-size:13px;" id="userTableSummary"></div>
        <nav><ul class="pagination pagination-sm mb-0" id="userPagination"></ul></nav>
    </div>
</div>

<!-- ============================== Modal: เพิ่ม/แก้ไขผู้ใช้งาน ============================== -->
<div class="modal fade" id="userFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="userForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id" id="userId">
                <input type="hidden" name="action" id="userFormAction" value="create">

                <div class="modal-header">
                    <h5 class="modal-title" id="userFormTitle"><i class="bi bi-person-plus me-2"></i>เพิ่มผู้ใช้งาน</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-3 text-center">
                            <label class="form-label d-block">รูปโปรไฟล์</label>
                            <div class="room-image-preview mb-2" id="userAvatarPreview" style="height:100px; border-radius:50%;">
                                <i class="bi bi-person"></i>
                            </div>
                            <input type="file" class="form-control form-control-sm" name="avatar" id="userAvatarInput" accept="image/jpeg,image/png,image/webp">
                        </div>

                        <div class="col-md-9">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="fullname" id="userFullname" required maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="username" id="userUsername" required maxlength="50" placeholder="a-z, 0-9, _ , .">
                                </div>
                                <div class="col-md-6" id="passwordFieldWrapper">
                                    <label class="form-label">รหัสผ่าน <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="password" id="userPassword" minlength="8" placeholder="อย่างน้อย 8 ตัวอักษร">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">สิทธิ์การใช้งาน</label>
                                    <select class="form-select" name="role" id="userRole">
                                        <option value="User">ผู้ใช้งานทั่วไป (User)</option>
                                        <option value="Admin">ผู้ดูแลระบบ (Admin)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">แผนก</label>
                                    <input type="text" class="form-control" name="department" id="userDepartment" maxlength="150">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">เบอร์โทรศัพท์</label>
                                    <input type="text" class="form-control" name="phone" id="userPhone" maxlength="20">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">อีเมล</label>
                                    <input type="email" class="form-control" name="email" id="userEmail" maxlength="150">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-rbs-primary" id="btnSaveUser">
                        <span id="btnSaveUserText">บันทึก</span>
                        <span id="btnSaveUserSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/user.js'];
require __DIR__ . '/../../includes/footer.php';
