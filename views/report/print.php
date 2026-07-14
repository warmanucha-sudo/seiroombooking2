<?php
/**
 * ============================================================================
 * File: views/report/print.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   หน้าสำหรับพิมพ์รายงานการจอง / บันทึกเป็น PDF ผ่านฟังก์ชัน Print ของ Browser
 *   ถูกเรียกจาก controllers/ReportController.php เท่านั้น (ตัวแปร $rows, $filters
 *   ถูกส่งเข้ามาจากไฟล์นั้นแล้ว) ไม่มี Sidebar/Topbar เพราะออกแบบมาให้พิมพ์ล้วนๆ
 * ============================================================================
 */

if (!defined('APP_INITIALIZED')) {
    http_response_code(403);
    exit('Forbidden');
}

$reportDateRange = '';
if (!empty($filters['date_from']) || !empty($filters['date_to'])) {
    $reportDateRange = ($filters['date_from'] ? thai_date($filters['date_from']) : 'เริ่มต้น')
        . ' — ' . ($filters['date_to'] ? thai_date($filters['date_to']) : 'ปัจจุบัน');
} else {
    $reportDateRange = 'ทั้งหมด';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายงานการจองห้องประชุม</title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/vendor/fonts/kanit/kanit.css">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Kanit', sans-serif;
            padding: 32px;
            color: #1e293b;
        }
        .print-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0b2b4c;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .print-header h1 {
            font-size: 20px;
            margin: 0 0 6px;
            color: #0b2b4c;
        }
        .print-header .meta {
            font-size: 13px;
            color: #64748b;
        }
        .print-toolbar {
            text-align: right;
            margin-bottom: 16px;
        }
        .print-toolbar button {
            font-family: 'Kanit', sans-serif;
            background: #3b82f6;
            color: #fff;
            border: none;
            padding: 8px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background: #0b2b4c;
            color: #fff;
        }
        tbody tr:nth-child(even) {
            background: #f4f6fb;
        }
        .summary-line {
            margin-top: 16px;
            font-size: 13px;
            color: #475569;
        }
        @media print {
            .print-toolbar { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>

<div class="print-toolbar">
    <button onclick="window.print()">🖨️ พิมพ์ / บันทึกเป็น PDF</button>
</div>

<div class="print-header">
    <div>
        <h1>รายงานการจองห้องประชุม</h1>
        <div class="meta">
            <?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> — ช่วงข้อมูล: <?php echo htmlspecialchars($reportDateRange, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    </div>
    <div class="meta text-end">
        พิมพ์เมื่อ: <?php echo thai_date(date('Y-m-d H:i:s'), true); ?>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>วันที่</th>
            <th>เวลา</th>
            <th>ห้องประชุม</th>
            <th>หัวข้อ/วัตถุประสงค์</th>
            <th>ผู้จอง</th>
            <th>แผนก</th>
            <th>ผู้เข้าร่วม</th>
            <th>สถานะ</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="8" style="text-align:center; color:#94a3b8;">ไม่พบข้อมูลตามเงื่อนไขที่เลือก</td></tr>
        <?php else: ?>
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
        <?php endif; ?>
    </tbody>
</table>

<div class="summary-line">
    รวมทั้งหมด <?php echo count($rows); ?> รายการ
</div>

<script>
    // เปิดหน้าต่างพิมพ์อัตโนมัติทันทีที่โหลดหน้าเสร็จ (ผู้ใช้เลือก "Save as PDF" เป็นปลายทางได้จากหน้าต่างพิมพ์ของ Browser)
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 300);
    });
</script>

</body>
</html>
