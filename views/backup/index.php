<?php
/**
 * ============================================================================
 * File: views/backup/index.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าสำรอง/กู้คืนฐานข้อมูล (Admin เท่านั้น)
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_admin();

$pageTitle  = 'สำรอง/กู้คืนข้อมูล';
$activeMenu = 'backup';
require __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center g-3">
    <div class="col-lg-8">

        <!-- ============================== Backup ============================== -->
        <div class="dashboard-card mb-3">
            <div class="card-header-custom"><i class="bi bi-cloud-arrow-down me-2"></i>สำรองข้อมูล (Backup)</div>
            <p class="text-muted" style="font-size:14px;">
                ดาวน์โหลดไฟล์ฐานข้อมูลทั้งหมด (โครงสร้าง + ข้อมูล) เป็นไฟล์ <code>.sql</code> เก็บไว้ในเครื่องของคุณ
                แนะนำให้สำรองข้อมูลเป็นประจำ โดยเฉพาะก่อนทำการอัปเดตระบบหรือกู้คืนข้อมูลครั้งใหญ่
            </p>
            <button type="button" class="btn btn-rbs-primary" id="btnDownloadBackup">
                <i class="bi bi-download me-1"></i>ดาวน์โหลดฐานข้อมูล (.sql)
            </button>
        </div>

        <!-- ============================== Restore ============================== -->
        <div class="dashboard-card">
            <div class="card-header-custom text-danger"><i class="bi bi-exclamation-triangle me-2"></i>กู้คืนข้อมูล (Restore)</div>

            <div class="alert alert-danger py-2 px-3" style="font-size:13.5px;">
                <strong>คำเตือน:</strong> การกู้คืนข้อมูลจะ<strong>ลบข้อมูลปัจจุบันทั้งหมดทิ้งถาวร</strong>
                แล้วแทนที่ด้วยข้อมูลจากไฟล์ที่อัปโหลด ไม่สามารถย้อนกลับได้
                กรุณาสำรองข้อมูลปัจจุบันไว้ก่อนเสมอ และตรวจสอบให้แน่ใจว่าไฟล์ที่อัปโหลดถูกต้อง
            </div>

            <form id="restoreForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="restore">

                <div class="mb-3">
                    <label class="form-label">เลือกไฟล์ .sql ที่ต้องการกู้คืน</label>
                    <input type="file" class="form-control" name="sql_file" id="restoreFile" accept=".sql" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">
                        พิมพ์คำว่า <code>RESTORE</code> (ตัวพิมพ์ใหญ่ทั้งหมด) เพื่อยืนยันว่าต้องการกู้คืนข้อมูลจริง
                    </label>
                    <input type="text" class="form-control" id="confirmText" name="confirm_text" placeholder="พิมพ์ RESTORE ที่นี่" autocomplete="off" required>
                </div>

                <button type="submit" class="btn btn-danger" id="btnRestore" disabled>
                    <span id="btnRestoreText"><i class="bi bi-arrow-counterclockwise me-1"></i>กู้คืนข้อมูล</span>
                    <span id="btnRestoreSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
                </button>
            </form>
        </div>

    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/backup.js'];
require __DIR__ . '/../../includes/footer.php';
