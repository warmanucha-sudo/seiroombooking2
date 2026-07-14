<?php
/**
 * ============================================================================
 * File: includes/footer.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   ส่วนท้ายที่ใช้ร่วมกันทุกหน้าหลัง Login ปิด Layout Wrapper ที่เปิดไว้ใน header.php
 *   และโหลด JavaScript ส่วนกลางทั้งหมด (Bootstrap, SweetAlert2, FullCalendar, common.js)
 *
 *   ไฟล์ที่เรียกใช้ไฟล์นี้ สามารถกำหนดตัวแปร $extraScripts (array ของพาธไฟล์ .js)
 *   ก่อน require เพื่อโหลด JavaScript เฉพาะหน้านั้นเพิ่มเติมได้ เช่น
 *   $extraScripts = [APP_URL . '/assets/js/dashboard.js'];
 * ============================================================================
 */

if (!defined('APP_INITIALIZED')) {
    http_response_code(403);
    exit('Forbidden');
}

$extraScripts = $extraScripts ?? [];
?>
        </main>
        <!-- /main-content -->
    </div>
    <!-- /main-wrapper -->
</div>
<!-- /app-wrapper -->

<!-- Bootstrap 5 Bundle (รวม Popper) - Self-hosted -->
<script src="<?php echo APP_URL; ?>/assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 - Self-hosted -->
<script src="<?php echo APP_URL; ?>/assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<!-- FullCalendar - Self-hosted -->
<script src="<?php echo APP_URL; ?>/assets/vendor/fullcalendar/index.global.min.js"></script>
<!-- JavaScript ส่วนกลาง (Sidebar Toggle ฯลฯ) -->
<script src="<?php echo APP_URL; ?>/assets/js/common.js"></script>

<?php foreach ($extraScripts as $scriptSrc): ?>
    <script src="<?php echo htmlspecialchars($scriptSrc, ENT_QUOTES, 'UTF-8'); ?>"></script>
<?php endforeach; ?>

</body>
</html>
