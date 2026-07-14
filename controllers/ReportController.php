<?php
/**
 * ============================================================================
 * File: controllers/ReportController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller หน้ารายงานการจอง — ค้นหา/กรองข้อมูล, Export Excel, พิมพ์ / Export PDF
 *
 *   GET:
 *     - list          : ค้นหาข้อมูลตามตัวกรอง ส่งกลับเป็น JSON (สำหรับตาราง AJAX)
 *     - export_excel  : ส่งออกไฟล์ Excel (.xls) ตามตัวกรองปัจจุบัน (ดาวน์โหลดไฟล์)
 *     - print         : เปิดหน้าสำหรับพิมพ์/บันทึกเป็น PDF ผ่านฟังก์ชัน Print ของ Browser
 *
 *   สิทธิ์การเข้าถึง: User ทั่วไปเห็นได้เฉพาะการจองของตัวเอง, Admin เห็นได้ทั้งหมด
 *   (บังคับ Filter user_id ฝั่ง Server เสมอ ไม่ยอมให้ Client ส่งค่ามาลบล้าง)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/Booking.php';

require_login();

$bookingModel = new Booking();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'list':
        handle_list($bookingModel);
        break;
    case 'export_excel':
        handle_export_excel($bookingModel);
        break;
    case 'print':
        handle_print($bookingModel);
        break;
    default:
        json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
}

/**
 * อ่านตัวกรองทั้งหมดจาก Query String และบังคับจำกัดสิทธิ์ User ทั่วไปให้เห็นเฉพาะของตัวเอง
 *
 * @return array
 */
function get_report_filters(): array
{
    $filters = [
        'date_from'  => $_GET['date_from'] ?? '',
        'date_to'    => $_GET['date_to'] ?? '',
        'room_id'    => $_GET['room_id'] ?? '',
        'keyword'    => sanitize($_GET['keyword'] ?? ''),
        'department' => sanitize($_GET['department'] ?? ''),
        'status'     => $_GET['status'] ?? '',
    ];

    // User ทั่วไปเห็นได้เฉพาะการจองของตัวเองเท่านั้น ไม่ว่าจะพยายามส่งค่าอื่นมาทาง URL ก็ตาม
    if (!is_admin()) {
        $filters['user_id'] = current_user_id();
    }

    return $filters;
}

/**
 * แปลงข้อมูลดิบจากฐานข้อมูลให้อยู่ในรูปแบบพร้อมแสดงผล (วันที่ไทย, ช่วงเวลา, ป้ายสถานะ)
 *
 * @param array $rows
 * @return array
 */
function format_report_rows(array $rows): array
{
    $statusLabel = ['Waiting' => 'รอดำเนินการ', 'Approved' => 'อนุมัติแล้ว', 'Cancel' => 'ยกเลิก'];

    return array_map(function ($item) use ($statusLabel) {
        return [
            'id'            => $item['id'],
            'title'         => $item['title'],
            'room_name'     => $item['room_name'],
            'booker_name'   => $item['booker_name'],
            'department'    => $item['department'] ?? '-',
            'date_thai'     => thai_date($item['start_datetime']),
            'time_range'    => date('H:i', strtotime($item['start_datetime'])) . ' - ' . date('H:i', strtotime($item['end_datetime'])) . ' น.',
            'participant'   => (int) $item['participant'],
            'status'        => $item['status'],
            'status_label'  => $statusLabel[$item['status']] ?? $item['status'],
        ];
    }, $rows);
}

/**
 * ค้นหาข้อมูลรายงานตามตัวกรอง ส่งกลับเป็น JSON สำหรับตาราง AJAX
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_list(Booking $bookingModel): void
{
    $rows = $bookingModel->getFiltered(get_report_filters());
    $formatted = format_report_rows($rows);

    // สรุปจำนวนแยกตามสถานะ ใช้แสดงเป็นการ์ดสรุปด้านบนตาราง
    $summary = ['Waiting' => 0, 'Approved' => 0, 'Cancel' => 0];
    foreach ($rows as $row) {
        if (isset($summary[$row['status']])) {
            $summary[$row['status']]++;
        }
    }

    json_response(true, '', [
        'rows'    => $formatted,
        'total'   => count($formatted),
        'summary' => $summary,
    ]);
}

/**
 * Export ข้อมูลรายงานเป็นไฟล์ Excel (.xls) ตามตัวกรองปัจจุบัน
 * ใช้เทคนิค HTML Table + Content-Type ของ Excel (ไม่ต้องพึ่ง Library ภายนอก เปิดได้ทันทีบน Excel/LibreOffice)
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_export_excel(Booking $bookingModel): void
{
    $rows = format_report_rows($bookingModel->getFiltered(get_report_filters()));

    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="rayngan-kan-jong-' . date('Ymd_His') . '.xls"');
    header('Cache-Control: max-age=0');

    // ใส่ BOM เพื่อให้ Excel อ่านภาษาไทยแบบ UTF-8 ได้ถูกต้อง ไม่เพี้ยนเป็นตัวอักษรมั่ว
    echo "\xEF\xBB\xBF";
    ?>
<table border="1">
    <thead>
        <tr style="background:#0b2b4c; color:#ffffff; font-weight:bold;">
            <th>วันที่</th>
            <th>เวลา</th>
            <th>ห้องประชุม</th>
            <th>หัวข้อ/วัตถุประสงค์</th>
            <th>ผู้จอง</th>
            <th>แผนก</th>
            <th>จำนวนผู้เข้าร่วม</th>
            <th>สถานะ</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row['date_thai'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['time_range'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['room_name'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['booker_name'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?php echo (int) $row['participant']; ?></td>
            <td><?php echo htmlspecialchars($row['status_label'], ENT_QUOTES, 'UTF-8'); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
    <?php
    exit;
}

/**
 * เปิดหน้าสำหรับพิมพ์รายงาน (ใช้ฟังก์ชัน Print ของ Browser ในการ Save เป็น PDF ได้ด้วย
 * ผ่านตัวเลือก "Save as PDF" ในหน้าต่างพิมพ์ ไม่ต้องพึ่ง Library สร้าง PDF ฝั่ง Server)
 *
 * @param Booking $bookingModel
 * @return void
 */
function handle_print(Booking $bookingModel): void
{
    $rows = format_report_rows($bookingModel->getFiltered(get_report_filters()));
    $filters = get_report_filters();
    require __DIR__ . '/../views/report/print.php';
    exit;
}
