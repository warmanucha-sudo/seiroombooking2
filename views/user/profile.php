<?php
/**
 * ============================================================================
 * File: views/user/profile.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าโปรไฟล์ส่วนตัว — แก้ไขข้อมูลของตัวเอง + เปลี่ยนรหัสผ่าน (ทุก Role เข้าถึงได้)
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../models/User.php';
require_login();

$pageTitle  = 'โปรไฟล์ของฉัน';
$activeMenu = '';

$userModel  = new User();
$myProfile  = $userModel->findById(current_user_id());
$avatarUrl  = !empty($myProfile['avatar']) ? UPLOAD_AVATAR_URL . $myProfile['avatar'] : null;

require __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center g-3">
    <div class="col-lg-8">

        <!-- ============================== ข้อมูลส่วนตัว ============================== -->
        <div class="dashboard-card mb-3">
            <div class="card-header-custom"><i class="bi bi-person me-2"></i>ข้อมูลส่วนตัว</div>

            <form id="profileForm" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="update_profile">

                <div class="row g-3">
                    <div class="col-md-3 text-center">
                        <label class="form-label d-block">รูปโปรไฟล์</label>
                        <div class="room-image-preview mb-2" id="profileAvatarPreview" style="height:100px; border-radius:50%;">
                            <?php if ($avatarUrl): ?>
                                <img src="<?php echo htmlspecialchars($avatarUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="avatar">
                            <?php else: ?>
                                <i class="bi bi-person"></i>
                            <?php endif; ?>
                        </div>
                        <input type="file" class="form-control form-control-sm" name="avatar" id="profileAvatarInput" accept="image/jpeg,image/png,image/webp">
                    </div>

                    <div class="col-md-9">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="fullname" required maxlength="150"
                                       value="<?php echo htmlspecialchars($myProfile['fullname'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($myProfile['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" disabled>
                                <div class="form-text">ไม่สามารถแก้ไข Username เองได้ กรุณาติดต่อผู้ดูแลระบบ</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">แผนก</label>
                                <input type="text" class="form-control" name="department" maxlength="150"
                                       value="<?php echo htmlspecialchars($myProfile['department'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">เบอร์โทรศัพท์</label>
                                <input type="text" class="form-control" name="phone" maxlength="20"
                                       value="<?php echo htmlspecialchars($myProfile['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">อีเมล</label>
                                <input type="email" class="form-control" name="email" maxlength="150"
                                       value="<?php echo htmlspecialchars($myProfile['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-rbs-primary" id="btnSaveProfile">
                        <span id="btnSaveProfileText">บันทึกโปรไฟล์</span>
                        <span id="btnSaveProfileSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
                    </button>
                </div>
            </form>
        </div>

        <!-- ============================== เปลี่ยนรหัสผ่าน ============================== -->
        <div class="dashboard-card">
            <div class="card-header-custom"><i class="bi bi-shield-lock me-2"></i>เปลี่ยนรหัสผ่าน</div>

            <form id="changePasswordForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">รหัสผ่านปัจจุบัน <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="current_password" id="currentPassword" required autocomplete="current-password">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">รหัสผ่านใหม่ <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" name="new_password" id="newPassword" required minlength="8" autocomplete="new-password" placeholder="อย่างน้อย 8 ตัวอักษร">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">ยืนยันรหัสผ่านใหม่ <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="confirmNewPassword" required minlength="8" autocomplete="new-password">
                    </div>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-rbs-primary" id="btnChangePassword">
                        <span id="btnChangePasswordText">เปลี่ยนรหัสผ่าน</span>
                        <span id="btnChangePasswordSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/profile.js'];
require __DIR__ . '/../../includes/footer.php';
