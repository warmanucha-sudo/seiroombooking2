/**
 * ============================================================================
 * File: assets/js/login.js
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   จัดการการทำงานของหน้า Login ทั้งหมด:
 *     - Submit ฟอร์มแบบ AJAX ไปยัง controllers/AuthController.php
 *     - แสดงผลลัพธ์ด้วย SweetAlert2
 *     - Toggle การแสดง/ซ่อนรหัสผ่าน
 * ============================================================================
 */

document.addEventListener('DOMContentLoaded', function () {
    const loginForm      = document.getElementById('loginForm');
    const btnLogin        = document.getElementById('btnLogin');
    const btnLoginText     = document.getElementById('btnLoginText');
    const btnLoginSpinner  = document.getElementById('btnLoginSpinner');

    // ------------------------------------------------------------------------
    // Toggle แสดง/ซ่อนรหัสผ่าน (คลิกไอคอนรูปตา)
    // ------------------------------------------------------------------------
    document.querySelectorAll('.toggle-password').forEach(function (icon) {
        icon.addEventListener('click', function () {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            const iconEl = this.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                iconEl.classList.remove('bi-eye');
                iconEl.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                iconEl.classList.remove('bi-eye-slash');
                iconEl.classList.add('bi-eye');
            }
        });
    });

    // ------------------------------------------------------------------------
    // Submit ฟอร์ม Login แบบ AJAX
    // ------------------------------------------------------------------------
    loginForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        // ตรวจสอบข้อมูลเบื้องต้นฝั่ง Client ก่อนส่งไป Server
        if (username === '' || password === '') {
            Swal.fire({
                icon: 'warning',
                title: 'กรอกข้อมูลไม่ครบ',
                text: 'กรุณากรอกชื่อผู้ใช้และรหัสผ่านให้ครบถ้วน',
                confirmButtonColor: '#3b82f6',
            });
            return;
        }

        setLoginLoading(true);

        const formData = new FormData(loginForm);

        fetch(APP_URL + '/controllers/AuthController.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin', // ส่ง Cookie ของ Session ไปด้วยเสมอ
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (result) {
                setLoginLoading(false);

                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'เข้าสู่ระบบสำเร็จ',
                        text: result.message,
                        confirmButtonColor: '#3b82f6',
                        timer: 1200,
                        showConfirmButton: false,
                    }).then(function () {
                        window.location.href = result.data.redirect;
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'เข้าสู่ระบบไม่สำเร็จ',
                        text: result.message,
                        confirmButtonColor: '#3b82f6',
                    });
                }
            })
            .catch(function (error) {
                setLoginLoading(false);
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง',
                    confirmButtonColor: '#3b82f6',
                });
                console.error('Login request failed:', error);
            });
    });

    /**
     * สลับสถานะปุ่ม Login ระหว่างกำลังโหลด และพร้อมใช้งาน
     * @param {boolean} isLoading
     */
    function setLoginLoading(isLoading) {
        btnLogin.disabled = isLoading;
        btnLoginText.textContent = isLoading ? 'กำลังเข้าสู่ระบบ...' : 'เข้าสู่ระบบ';
        btnLoginSpinner.classList.toggle('d-none', !isLoading);
    }
});
