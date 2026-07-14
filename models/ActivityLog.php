<?php
/**
 * ============================================================================
 * File: models/ActivityLog.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Model จัดการข้อมูลประวัติการใช้งานระบบ (ตาราง activity_logs)
 *   ใช้แสดงในหน้า "ประวัติการใช้งาน" สำหรับ Admin เท่านั้น
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class ActivityLog
{
    /** @var PDO */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * สร้างเงื่อนไข WHERE ร่วมกันสำหรับทั้ง getPaginated() และ countByFilters()
     *
     * @param array $filters {date_from, date_to, action, keyword}
     * @return array{sql: string, params: array}
     */
    private function buildWhereClause(array $filters): array
    {
        $sql = ' WHERE 1 = 1';
        $params = [];

        if (!empty($filters['date_from'])) {
            $sql .= ' AND DATE(l.created_at) >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND DATE(l.created_at) <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['action'])) {
            $sql .= ' AND l.action = :action';
            $params[':action'] = $filters['action'];
        }
        if (!empty($filters['keyword'])) {
            $sql .= ' AND (u.fullname LIKE :kw1 OR l.description LIKE :kw2)';
            $params[':kw1'] = '%' . $filters['keyword'] . '%';
            $params[':kw2'] = '%' . $filters['keyword'] . '%';
        }

        return ['sql' => $sql, 'params' => $params];
    }

    /**
     * ดึงประวัติการใช้งานแบบแบ่งหน้า พร้อมตัวกรอง เรียงจากล่าสุดไปเก่าสุด
     *
     * @param int   $limit
     * @param int   $offset
     * @param array $filters
     * @return array
     */
    public function getPaginated(int $limit, int $offset, array $filters = []): array
    {
        $where = $this->buildWhereClause($filters);

        $sql = "SELECT l.*, u.fullname AS user_fullname
                FROM activity_logs l
                LEFT JOIN users u ON u.id = l.user_id"
                . $where['sql'] .
                " ORDER BY l.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($where['params'] as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * นับจำนวนประวัติทั้งหมดที่ตรงกับตัวกรอง (ใช้คำนวณจำนวนหน้า)
     *
     * @param array $filters
     * @return int
     */
    public function countByFilters(array $filters = []): int
    {
        $where = $this->buildWhereClause($filters);
        $sql = "SELECT COUNT(*) AS cnt
                FROM activity_logs l
                LEFT JOIN users u ON u.id = l.user_id"
                . $where['sql'];

        $stmt = $this->db->prepare($sql);
        $stmt->execute($where['params']);
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * ดึงรายการ Action ทั้งหมดที่เคยเกิดขึ้นในระบบ (ใช้สร้าง Dropdown ตัวกรอง)
     *
     * @return array
     */
    public function getDistinctActions(): array
    {
        $stmt = $this->db->query('SELECT DISTINCT action FROM activity_logs ORDER BY action ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
