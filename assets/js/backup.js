/**
 * ============================================================================
 * File: assets/js/backup.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการหน้าสำรอง/กู้คืนฐานข้อมูล:
 *     - ปุ่มดาวน์โหลด Backup (.sql)
 *     - ฟอร์ม Restore ที่ต้องพิมพ์คำยืนยัน "RESTORE" ให้ตรงก่อนปุ่มจะกดได้
 *       และมี SweetAlert2 ยืนยันอีกชั้นก่อนรันจริง (ป้องกันการกดพลาด เพราะเป็นคำสั่งทำลายข้อมูลเดิม)
 * ============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('btnDownloadBackup').addEventListener('click', function () {
        window.location.href = APP_URL + '/controllers/BackupController.php?action=download';
    });

    const confirmInput = document.getElementById('confirmText');
    const fileInput = document.getElementById('restoreFile');
    const btnRestore = document.getElementById('btnRestore');

    function updateRestoreButtonState() {
        btnRestore.disabled = !(confirmInput.value === 'RESTORE' && fileInput.files.length > 0);
    }

    confirmInput.addEventListener('input', updateRestoreButtonState);
    fileInput.addEventListener('change', updateRestoreButtonState);

    document.getElementById('restoreForm').addEventListener('submit', function (e) {
        e.preventDefault();

        Swal.fire({
            icon: 'warning',
            title: 'ยืนยันการกู้คืนข้อมูลครั้งสุดท้าย',
            html: 'ข้อมูลปัจจุบัน<strong>ทั้งหมดจะถูกลบทิ้งถาวร</strong> และแทนที่ด้วยไฟล์ที่เลือก<br>คุณแน่ใจหรือไม่?',
            showCancelButton: true,
            confirmButtonText: 'ใช่ ฉันเข้าใจความเสี่ยง กู้คืนเลย',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }
            submitRestoreForm();
        });
    });

    function submitRestoreForm() {
        const form = document.getElementById('restoreForm');
        const btnRestoreText = document.getElementById('btnRestoreText');
        const btnRestoreSpinner = document.getElementById('btnRestoreSpinner');

        btnRestore.disabled = true;
        btnRestoreText.textContent = 'กำลังกู้คืนข้อมูล กรุณารอสักครู่...';
        btnRestoreSpinner.classList.remove('d-none');

        const formData = new FormData(form);

        fetch(APP_URL + '/controllers/BackupController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (result) {
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'กู้คืนข้อมูลสำเร็จ',
                        text: result.message,
                        confirmButtonText: 'เข้าสู่ระบบใหม่',
                        confirmButtonColor: '#3b82f6',
                        allowOutsideClick: false,
                    }).then(function () {
                        // Session ถูกทำลายไปแล้วฝั่ง Server หลัง Restore สำเร็จ ต้อง Login ใหม่เสมอ
                        window.location.href = APP_URL + '/login.php';
                    });
                } else {
                    btnRestoreText.textContent = 'กู้คืนข้อมูล';
                    btnRestoreSpinner.classList.add('d-none');
                    updateRestoreButtonState();
                    Swal.fire({ icon: 'error', title: 'กู้คืนข้อมูลไม่สำเร็จ', text: result.message, confirmButtonColor: '#3b82f6' });
                }
            })
            .catch(function () {
                btnRestoreText.textContent = 'กู้คืนข้อมูล';
                btnRestoreSpinner.classList.add('d-none');
                updateRestoreButtonState();
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
            });
    }
});
