<?php
/**
 * ============================================================================
 * File: views/setting/index.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าตั้งค่าระบบ (Admin เท่านั้น) — ชื่อองค์กร, โลโก้, Timezone, ภาษา, รูปแบบวันที่
 * ============================================================================
 */

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../models/Setting.php';
require_admin();

$pageTitle  = 'ตั้งค่าระบบ';
$activeMenu = 'setting';

$settingModel = new Setting();
$settings     = $settingModel->get();
$logoUrl      = !empty($settings['logo']) ? UPLOAD_LOGO_URL . $settings['logo'] : null;

require __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="dashboard-card">
            <div class="card-header-custom"><i class="bi bi-gear me-2"></i>ตั้งค่าทั่วไปของระบบ</div>

            <form id="settingForm" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="update">

                <div class="row g-3">
                    <div class="col-md-3 text-center">
                        <label class="form-label d-block">โลโก้องค์กร</label>
                        <div class="room-image-preview mb-2" id="logoPreview">
                            <?php if ($logoUrl): ?>
                                <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="logo">
                            <?php else: ?>
                                <i class="bi bi-image"></i>
                            <?php endif; ?>
                        </div>
                        <input type="file" class="form-control form-control-sm" name="logo" id="logoInput" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG, WEBP ไม่เกิน 2MB</div>
                    </div>

                    <div class="col-md-9">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">ชื่อองค์กร/บริษัท <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="company_name" id="companyName"
                                       value="<?php echo htmlspecialchars($settings['company_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required maxlength="255">
                                <div class="form-text">ใช้แสดงในแถบเมนูด้านข้างและหน้าเข้าสู่ระบบ</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">เขตเวลา (Timezone)</label>
                                <select class="form-select" name="timezone" id="timezone">
                                    <?php
                                    $timezoneOptions = [
                                        'Asia/Bangkok'     => 'Asia/Bangkok (ไทย, GMT+7)',
                                        'Asia/Vientiane'   => 'Asia/Vientiane (ลาว, GMT+7)',
                                        'Asia/Jakarta'     => 'Asia/Jakarta (อินโดนีเซีย, GMT+7)',
                                        'Asia/Kuala_Lumpur'=> 'Asia/Kuala_Lumpur (มาเลเซีย, GMT+8)',
                                        'Asia/Singapore'   => 'Asia/Singapore (สิงคโปร์, GMT+8)',
                                        'Asia/Ho_Chi_Minh' => 'Asia/Ho_Chi_Minh (เวียดนาม, GMT+7)',
                                        'Asia/Yangon'      => 'Asia/Yangon (เมียนมา, GMT+6:30)',
                                    ];
                                    $currentTz = $settings['timezone'] ?? 'Asia/Bangkok';
                                    foreach ($timezoneOptions as $value => $label):
                                    ?>
                                        <option value="<?php echo $value; ?>" <?php echo $currentTz === $value ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">
                                    <i class="bi bi-info-circle"></i> การเปลี่ยนค่านี้จะบันทึกไว้เป็นข้อมูลระบบ
                                    แต่เขตเวลาจริงของ Server ต้องตั้งค่าคงที่ <code>APP_TIMEZONE</code> ใน
                                    <code>config/constants.php</code> เพิ่มเติมด้วยตนเองจึงจะมีผลสมบูรณ์
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">ภาษา</label>
                                <select class="form-select" name="language" id="language">
                                    <option value="th" <?php echo ($settings['language'] ?? 'th') === 'th' ? 'selected' : ''; ?>>ไทย (Thai)</option>
                                    <option value="en" <?php echo ($settings['language'] ?? 'th') === 'en' ? 'selected' : ''; ?>>English</option>
                                </select>
                                <div class="form-text">
                                    <i class="bi bi-info-circle"></i> ปัจจุบันระบบรองรับหน้าจอภาษาไทยเท่านั้น
                                    ตัวเลือกนี้บันทึกไว้เป็นค่ากำหนดสำหรับการพัฒนาภาษาอังกฤษในอนาคต
                                </div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">รูปแบบวันที่</label>
                                <select class="form-select" name="date_format" id="dateFormat">
                                    <option value="thai" <?php echo ($settings['date_format'] ?? 'thai') === 'thai' ? 'selected' : ''; ?>>ปี พ.ศ. (เช่น 13 กรกฎาคม 2569)</option>
                                    <option value="ad" <?php echo ($settings['date_format'] ?? 'thai') === 'ad' ? 'selected' : ''; ?>>ปี ค.ศ. (เช่น 13 July 2026)</option>
                                </select>
                                <div class="form-text">
                                    <i class="bi bi-info-circle"></i> ปัจจุบันระบบแสดงผลวันที่แบบ พ.ศ. ทุกจุดเป็นค่าเริ่มต้น
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-rbs-primary" id="btnSaveSetting">
                        <span id="btnSaveSettingText">บันทึกการตั้งค่า</span>
                        <span id="btnSaveSettingSpinner" class="spinner-border spinner-border-sm ms-2 d-none"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraScripts = [APP_URL . '/assets/js/setting.js'];
require __DIR__ . '/../../includes/footer.php';
