/**
 * ============================================================================
 * File: assets/js/setting.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการหน้าตั้งค่าระบบ: Preview โลโก้ก่อนอัปโหลด และ Submit ฟอร์มแบบ AJAX
 * ============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('logoInput').addEventListener('change', function () {
        const file = this.files[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('logoPreview').innerHTML = `<img src="${e.target.result}" alt="preview">`;
        };
        reader.readAsDataURL(file);
    });

    document.getElementById('settingForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const btnSave = document.getElementById('btnSaveSetting');
        const btnSaveText = document.getElementById('btnSaveSettingText');
        const btnSaveSpinner = document.getElementById('btnSaveSettingSpinner');

        btnSave.disabled = true;
        btnSaveText.textContent = 'กำลังบันทึก...';
        btnSaveSpinner.classList.remove('d-none');

        const formData = new FormData(this);

        fetch(APP_URL + '/controllers/SettingController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (res) { return res.json(); })
            .then(function (result) {
                btnSave.disabled = false;
                btnSaveText.textContent = 'บันทึกการตั้งค่า';
                btnSaveSpinner.classList.add('d-none');

                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'บันทึกสำเร็จ',
                        text: 'กำลังรีเฟรชหน้าเพื่อแสดงผลการเปลี่ยนแปลง...',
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
                btnSaveText.textContent = 'บันทึกการตั้งค่า';
                btnSaveSpinner.classList.add('d-none');
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
            });
    });
});
