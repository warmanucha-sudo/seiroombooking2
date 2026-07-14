/**
 * ============================================================================
 * File: assets/js/profile.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการหน้าโปรไฟล์ส่วนตัว: Preview รูปโปรไฟล์, Submit ฟอร์มแก้ไขข้อมูล,
 *   และฟอร์มเปลี่ยนรหัสผ่าน (ตรวจสอบรหัสผ่านใหม่ตรงกันก่อน Submit ฝั่ง Client)
 * ============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    bindProfileAvatarPreview();
    bindProfileFormSubmit();
    bindChangePasswordSubmit();
});

/**
 * Preview รูปโปรไฟล์ทันทีที่เลือกไฟล์ใหม่
 */
function bindProfileAvatarPreview() {
    document.getElementById('profileAvatarInput').addEventListener('change', function () {
        const file = this.files[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('profileAvatarPreview').innerHTML = `<img src="${e.target.result}" alt="preview">`;
        };
        reader.readAsDataURL(file);
    });
}

/**
 * Submit ฟอร์มแก้ไขข้อมูลส่วนตัวแบบ AJAX
 */
function bindProfileFormSubmit() {
    document.getElementById('profileForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const btnSave = document.getElementById('btnSaveProfile');
        const btnSaveText = document.getElementById('btnSaveProfileText');
        const btnSaveSpinner = document.getElementById('btnSaveProfileSpinner');

        btnSave.disabled = true;
        btnSaveText.textContent = 'กำลังบันทึก...';
        btnSaveSpinner.classList.remove('d-none');

        const formData = new FormData(this);

        fetch(APP_URL + '/controllers/ProfileController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (result) {
                btnSave.disabled = false;
                btnSaveText.textContent = 'บันทึกโปรไฟล์';
                btnSaveSpinner.classList.add('d-none');

                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'บันทึกสำเร็จ',
                        text: result.message,
                        confirmButtonColor: '#3b82f6',
                        timer: 1500,
                        showConfirmButton: false,
                    }).then(function () {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({ icon: 'error', title: 'ไม่สามารถบันทึกได้', text: result.message, confirmButtonColor: '#3b82f6' });
                }
            })
            .catch(function () {
                btnSave.disabled = false;
                btnSaveText.textContent = 'บันทึกโปรไฟล์';
                btnSaveSpinner.classList.add('d-none');
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
            });
    });
}

/**
 * Submit ฟอร์มเปลี่ยนรหัสผ่านแบบ AJAX พร้อมตรวจสอบว่ารหัสผ่านใหม่กรอกตรงกันก่อนส่งจริง
 */
function bindChangePasswordSubmit() {
    document.getElementById('changePasswordForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmNewPassword').value;

        if (newPassword !== confirmPassword) {
            Swal.fire({ icon: 'warning', title: 'รหัสผ่านไม่ตรงกัน', text: 'กรุณากรอกรหัสผ่านใหม่และยืนยันรหัสผ่านให้ตรงกัน', confirmButtonColor: '#3b82f6' });
            return;
        }

        const btnChange = document.getElementById('btnChangePassword');
        const btnChangeText = document.getElementById('btnChangePasswordText');
        const btnChangeSpinner = document.getElementById('btnChangePasswordSpinner');

        btnChange.disabled = true;
        btnChangeText.textContent = 'กำลังเปลี่ยนรหัสผ่าน...';
        btnChangeSpinner.classList.remove('d-none');

        const formData = new FormData(this);

        fetch(APP_URL + '/controllers/ProfileController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (result) {
                btnChange.disabled = false;
                btnChangeText.textContent = 'เปลี่ยนรหัสผ่าน';
                btnChangeSpinner.classList.add('d-none');

                if (result.success) {
                    document.getElementById('changePasswordForm').reset();
                    showToast('success', result.message);
                } else {
                    Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: result.message, confirmButtonColor: '#3b82f6' });
                }
            })
            .catch(function () {
                btnChange.disabled = false;
                btnChangeText.textContent = 'เปลี่ยนรหัสผ่าน';
                btnChangeSpinner.classList.add('d-none');
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
            });
    });
}
