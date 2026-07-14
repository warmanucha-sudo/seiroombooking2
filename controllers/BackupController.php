<?php
/**
 * ============================================================================
 * File: controllers/BackupController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller สำรอง/กู้คืนฐานข้อมูล (Admin เท่านั้น)
 *   สร้างไฟล์ Backup ด้วย PHP ล้วนๆ (PDO) ไม่พึ่งคำสั่ง mysqldump หรือ shell_exec
 *   เพื่อให้ทำงานได้บน Shared Hosting ที่มักปิดการใช้งาน Shell Access
 *
 *   GET:
 *     - download : สร้างและดาวน์โหลดไฟล์ .sql ของฐานข้อมูลทั้งหมด
 *
 *   POST (multipart/form-data):
 *     - restore : อัปโหลดไฟล์ .sql แล้วรันคำสั่งกู้คืนข้อมูล (ต้องพิมพ์คำยืนยันให้ถูกต้อง)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';

require_login();

if (!is_admin()) {
    json_response(false, 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (สำหรับผู้ดูแลระบบเท่านั้น)');
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'download':
        handle_download();
        break;
    case 'restore':
        handle_restore();
        break;
    default:
        json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
}

/**
 * สร้างไฟล์ SQL Dump ของฐานข้อมูลทั้งหมด (โครงสร้าง + ข้อมูล) แล้วส่งให้ Browser ดาวน์โหลดทันที
 *
 * @return void
 */
function handle_download(): void
{
    $pdo = Database::getInstance()->getConnection();
    $filename = 'room-booking-backup-' . date('Ymd_His') . '.sql';

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    echo "-- ============================================================================\n";
    echo "-- Room Booking System - Database Backup\n";
    echo "-- สร้างเมื่อ: " . date('Y-m-d H:i:s') . " โดย: " . ($_SESSION['username'] ?? '-') . "\n";
    echo "-- ============================================================================\n\n";
    echo "SET FOREIGN_KEY_CHECKS=0;\n";
    echo "SET NAMES utf8mb4;\n\n";

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        // ---------- โครงสร้างตาราง ----------
        echo "-- ----------------------------------------------------------------------------\n";
        echo "-- Table structure for `{$table}`\n";
        echo "-- ----------------------------------------------------------------------------\n";
        echo "DROP TABLE IF EXISTS `{$table}`;\n";

        $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_ASSOC);
        echo $createRow['Create Table'] . ";\n\n";

        // ---------- ข้อมูลในตาราง ----------
        $rowsStmt = $pdo->query("SELECT * FROM `{$table}`");
        $hasData = false;

        while ($row = $rowsStmt->fetch(PDO::FETCH_ASSOC)) {
            if (!$hasData) {
                echo "-- Data for `{$table}`\n";
                $hasData = true;
            }
            $columns = '`' . implode('`, `', array_keys($row)) . '`';
            $values = array_map(function ($value) use ($pdo) {
                return $value === null ? 'NULL' : $pdo->quote((string) $value);
            }, array_values($row));
            echo "INSERT INTO `{$table}` ({$columns}) VALUES (" . implode(', ', $values) . ");\n";
        }
        echo "\n";
    }

    echo "SET FOREIGN_KEY_CHECKS=1;\n";

    log_activity('CREATE', 'backup', "สำรองข้อมูลฐานข้อมูล: {$filename}");
    exit;
}

/**
 * แยกไฟล์ .sql ออกเป็นคำสั่งย่อยๆ ตาม Semicolon (ตัด Comment บรรทัดเดี่ยว -- ออกก่อน)
 * รองรับไฟล์ Backup ทั่วไปที่ไม่มี Stored Procedure/Trigger ซับซ้อน
 *
 * @param string $sql
 * @return array
 */
function split_sql_statements(string $sql): array
{
    $lines = explode("\n", $sql);
    $cleanedLines = array_filter($lines, function ($line) {
        return strpos(ltrim($line), '--') !== 0;
    });
    $sql = implode("\n", $cleanedLines);

    $statements = array_map('trim', explode(';', $sql));
    return array_filter($statements, function ($stmt) {
        return $stmt !== '';
    });
}

/**
 * กู้คืนฐานข้อมูลจากไฟล์ .sql ที่อัปโหลด — ต้องพิมพ์คำยืนยัน "RESTORE" ให้ถูกต้องเท่านั้นจึงจะทำงาน
 * เป็นคำสั่งที่ทำลายข้อมูลเดิมทั้งหมด (DROP TABLE + สร้างใหม่) จึงมีการป้องกันหลายชั้น
 *
 * @return void
 */
function handle_restore(): void
{
    if (($_POST['confirm_text'] ?? '') !== 'RESTORE') {
        json_response(false, 'กรุณาพิมพ์คำว่า RESTORE ให้ถูกต้องครบถ้วนเพื่อยืนยันการกู้คืนข้อมูล');
    }

    if (empty($_FILES['sql_file']['name'])) {
        json_response(false, 'กรุณาเลือกไฟล์ .sql ที่ต้องการกู้คืน');
    }

    $file = $_FILES['sql_file'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        json_response(false, 'เกิดข้อผิดพลาดระหว่างอัปโหลดไฟล์');
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($extension !== 'sql') {
        json_response(false, 'รองรับเฉพาะไฟล์นามสกุล .sql เท่านั้น');
    }

    if ($file['size'] > 20 * 1024 * 1024) {
        json_response(false, 'ไฟล์มีขนาดใหญ่เกินไป (จำกัดไม่เกิน 20MB)');
    }

    $sqlContent = file_get_contents($file['tmp_name']);
    if ($sqlContent === false || trim($sqlContent) === '') {
        json_response(false, 'ไม่สามารถอ่านไฟล์ได้ หรือไฟล์ว่างเปล่า');
    }

    $statements = split_sql_statements($sqlContent);
    if (empty($statements)) {
        json_response(false, 'ไม่พบคำสั่ง SQL ที่สามารถรันได้ในไฟล์นี้');
    }

    $pdo = Database::getInstance()->getConnection();
    $executedCount = 0;

    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');

        foreach ($statements as $statement) {
            $pdo->exec($statement);
            $executedCount++;
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    } catch (Exception $e) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        error_log('Database restore failed: ' . $e->getMessage());
        json_response(false, "กู้คืนข้อมูลไม่สำเร็จที่คำสั่งลำดับที่ " . ($executedCount + 1) . ": " . $e->getMessage());
    }

    // Log ไว้ก่อน Session จะถูกทำลาย (ข้อมูล user ปัจจุบันอาจไม่ตรงกับหลัง Restore แล้ว)
    error_log("Database restored by user_id={$_SESSION['user_id']} at " . date('Y-m-d H:i:s') . " ({$executedCount} statements) from file {$file['name']}");

    // บังคับออกจากระบบทันทีเพื่อความปลอดภัย เพราะข้อมูล Session อาจไม่ตรงกับฐานข้อมูลที่เพิ่ง Restore
    session_unset();
    session_destroy();

    json_response(true, "กู้คืนข้อมูลสำเร็จ ({$executedCount} คำสั่ง) ระบบจะพาไปหน้าเข้าสู่ระบบใหม่เพื่อความปลอดภัย");
}
