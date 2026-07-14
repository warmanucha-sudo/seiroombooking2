<?php
/**
 * ============================================================================
 * File: controllers/ActivityLogController.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Controller หน้าประวัติการใช้งานระบบ (Admin เท่านั้น)
 *
 *   GET:
 *     - list : ดึงประวัติแบบแบ่งหน้า พร้อมตัวกรอง (วันที่, ประเภทการกระทำ, คำค้นหา)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../models/ActivityLog.php';

require_login();

if (!is_admin()) {
    json_response(false, 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้ (สำหรับผู้ดูแลระบบเท่านั้น)');
}

$logModel = new ActivityLog();
$action   = $_GET['action'] ?? '';

if ($action === 'list') {
    handle_list($logModel);
} else {
    json_response(false, 'ไม่พบคำสั่งที่ต้องการ (action)');
}

/**
 * แปลงรหัส Action เป็นข้อความภาษาไทยที่อ่านเข้าใจง่าย
 *
 * @param string $action
 * @return string
 */
function action_label(string $action): string
{
    $map = [
        'LOGIN'         => 'เข้าสู่ระบบ',
        'LOGIN_FAILED'  => 'เข้าสู่ระบบไม่สำเร็จ',
        'LOGIN_BLOCKED' => 'ถูกบล็อกการเข้าสู่ระบบ',
        'LOGOUT'        => 'ออกจากระบบ',
        'CREATE'        => 'เพิ่มข้อมูล',
        'UPDATE'        => 'แก้ไขข้อมูล',
        'DELETE'        => 'ลบข้อมูล',
    ];
    return $map[$action] ?? $action;
}

/**
 * ดึงประวัติการใช้งานแบบแบ่งหน้าตามตัวกรองที่ระบุ
 *
 * @param ActivityLog $logModel
 * @return void
 */
function handle_list(ActivityLog $logModel): void
{
    $page    = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 15;
    $offset  = ($page - 1) * $perPage;

    $filters = [
        'date_from' => $_GET['date_from'] ?? '',
        'date_to'   => $_GET['date_to'] ?? '',
        'action'    => $_GET['action_type'] ?? '',
        'keyword'   => sanitize($_GET['keyword'] ?? ''),
    ];

    $logs       = $logModel->getPaginated($perPage, $offset, $filters);
    $totalRows  = $logModel->countByFilters($filters);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));

    $formatted = array_map(function ($log) {
        return [
            'id'          => $log['id'],
            'datetime'    => thai_date($log['created_at'], true),
            'user_name'   => $log['user_fullname'] ?? 'ไม่ทราบผู้ใช้ (ถูกลบแล้ว)',
            'action'      => $log['action'],
            'action_label'=> action_label($log['action']),
            'module'      => $log['module'],
            'description' => $log['description'],
            'ip_address'  => $log['ip_address'],
        ];
    }, $logs);

    json_response(true, '', [
        'logs'        => $formatted,
        'page'        => $page,
        'total_pages' => $totalPages,
        'total_rows'  => $totalRows,
        'actions'     => $logModel->getDistinctActions(),
    ]);
}
