<?php
/**
 * ============================================================================
 * File: models/Booking.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Model จัดการข้อมูลการจองห้องประชุมทั้งหมด (ตาราง bookings)
 *   ทุก Query ใช้ PDO Prepared Statement เพื่อป้องกัน SQL Injection
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Booking
{
    /** @var PDO */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * ค้นหาการจองตามเงื่อนไขต่างๆ สำหรับหน้ารายงาน (Report) และ Export
     * รองรับกรองตาม: ช่วงวันที่, ห้อง, คำค้นหา (ผู้จอง/หัวข้อ), แผนก, สถานะ, และเจ้าของการจอง
     *
     * @param array $filters {
     *     @type string $date_from  วันที่เริ่มต้น (Y-m-d)
     *     @type string $date_to    วันที่สิ้นสุด (Y-m-d)
     *     @type int    $room_id    กรองเฉพาะห้อง
     *     @type string $keyword    ค้นหาจากชื่อผู้จองหรือหัวข้อการประชุม
     *     @type string $department กรองตามแผนกของผู้จอง
     *     @type string $status     กรองตามสถานะ (Waiting/Approved/Cancel)
     *     @type int    $user_id    จำกัดเฉพาะการจองของผู้ใช้คนนี้ (ใช้กับ User ทั่วไปเท่านั้น)
     * }
     * @return array
     */
    public function getFiltered(array $filters): array
    {
        $sql = "SELECT b.id, b.title, b.start_datetime, b.end_datetime, b.participant, b.status,
                       r.room_name, u.fullname AS booker_name, u.department
                FROM bookings b
                INNER JOIN rooms r ON r.id = b.room_id
                INNER JOIN users u ON u.id = b.user_id
                WHERE 1 = 1";
        $params = [];

        if (!empty($filters['date_from'])) {
            $sql .= ' AND DATE(b.start_datetime) >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND DATE(b.start_datetime) <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['room_id'])) {
            $sql .= ' AND b.room_id = :room_id';
            $params[':room_id'] = $filters['room_id'];
        }
        if (!empty($filters['keyword'])) {
            $sql .= ' AND (u.fullname LIKE :kw1 OR b.title LIKE :kw2)';
            $params[':kw1'] = '%' . $filters['keyword'] . '%';
            $params[':kw2'] = '%' . $filters['keyword'] . '%';
        }
        if (!empty($filters['department'])) {
            $sql .= ' AND u.department LIKE :department';
            $params[':department'] = '%' . $filters['department'] . '%';
        }
        if (!empty($filters['status'])) {
            $sql .= ' AND b.status = :status';
            $params[':status'] = $filters['status'];
        }
        // User ทั่วไปจะถูกบังคับ Filter นี้จาก Controller เสมอ เพื่อเห็นเฉพาะการจองของตัวเอง
        if (!empty($filters['user_id'])) {
            $sql .= ' AND b.user_id = :user_id';
            $params[':user_id'] = $filters['user_id'];
        }

        $sql .= ' ORDER BY b.start_datetime DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * นับจำนวนการจองที่รอการอนุมัติ (สถานะ Waiting) ทั้งหมดในระบบ
     * ใช้แสดงตัวเลขที่ไอคอนกระดิ่งแจ้งเตือนสำหรับ Admin
     *
     * @return int
     */
    public function countPending(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) AS cnt FROM bookings WHERE status = 'Waiting'");
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * ดึงรายการจองที่รอการอนุมัติล่าสุด (เรียงตามเวลาประชุมที่ใกล้ถึงก่อน) สำหรับแสดงใน Dropdown แจ้งเตือน
     *
     * @param int $limit จำนวนรายการสูงสุดที่ต้องการ
     * @return array
     */
    public function getPendingApprovals(int $limit = 10): array
    {
        $sql = "SELECT b.id, b.title, b.start_datetime, r.room_name
                FROM bookings b
                INNER JOIN rooms r ON r.id = b.room_id
                WHERE b.status = 'Waiting'
                ORDER BY b.start_datetime ASC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * นับจำนวนการจองทั้งหมดในระบบ (ไม่นับรายการที่ถูกยกเลิก)
     *
     * @return int
     */
    public function countAll(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) AS cnt FROM bookings WHERE status != 'Cancel'");
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * นับจำนวนการจองของ "วันนี้" (ไม่นับรายการที่ถูกยกเลิก)
     *
     * @return int
     */
    public function countToday(): int
    {
        $sql = "SELECT COUNT(*) AS cnt FROM bookings
                WHERE status != 'Cancel' AND DATE(start_datetime) = CURDATE()";
        $stmt = $this->db->query($sql);
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * ดึงรายการจองของวันนี้ทั้งหมด พร้อมชื่อห้องและชื่อผู้จอง เรียงตามเวลาเริ่มประชุม
     * ใช้แสดงในตาราง "รายการจองวันนี้" บนหน้า Dashboard
     *
     * @return array
     */
    public function getTodayList(): array
    {
        $sql = "SELECT b.id, b.title, b.start_datetime, b.end_datetime, b.status,
                       r.room_name, r.color, u.fullname AS booker_name, u.department
                FROM bookings b
                INNER JOIN rooms r ON r.id = b.room_id
                INNER JOIN users u ON u.id = b.user_id
                WHERE DATE(b.start_datetime) = CURDATE() AND b.status != 'Cancel'
                ORDER BY b.start_datetime ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * ดึงข้อมูลการจองในช่วงเวลาที่กำหนด สำหรับนำไปแสดงบน FullCalendar
     * คืนค่าเป็น Array รูปแบบที่ FullCalendar เข้าใจได้ทันที (id, title, start, end, color, extendedProps)
     *
     * @param string $start วันที่เริ่มต้นช่วงที่ต้องการ (Y-m-d)
     * @param string $end   วันที่สิ้นสุดช่วงที่ต้องการ (Y-m-d)
     * @return array
     */
    public function getEventsBetween(string $start, string $end): array
    {
        $sql = "SELECT b.id, b.title, b.start_datetime, b.end_datetime, b.status,
                       r.room_name, r.color, u.fullname AS booker_name
                FROM bookings b
                INNER JOIN rooms r ON r.id = b.room_id
                INNER JOIN users u ON u.id = b.user_id
                WHERE b.status != 'Cancel'
                  AND b.start_datetime < :end
                  AND b.end_datetime > :start
                ORDER BY b.start_datetime ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':start' => $start, ':end' => $end]);
        $rows = $stmt->fetchAll();

        $events = [];
        foreach ($rows as $row) {
            $events[] = [
                'id'    => (string) $row['id'],
                'title' => $row['room_name'] . ' — ' . $row['title'],
                'start' => $row['start_datetime'],
                'end'   => $row['end_datetime'],
                'color' => $row['color'],
                'extendedProps' => [
                    'status'      => $row['status'],
                    'room_name'   => $row['room_name'],
                    'booker_name' => $row['booker_name'],
                ],
            ];
        }
        return $events;
    }

    /**
     * ตรวจสอบว่าห้องเดียวกันมีการจองเวลาซ้อนกันหรือไม่ (ก่อนบันทึกการจองใหม่ทุกครั้ง)
     * นับเฉพาะรายการที่ยังไม่ถูกยกเลิก (Waiting, Approved)
     *
     * @param int      $roomId          ห้องที่ต้องการตรวจสอบ
     * @param string   $startDatetime   เวลาเริ่มต้นที่ต้องการจอง (Y-m-d H:i:s)
     * @param string   $endDatetime     เวลาสิ้นสุดที่ต้องการจอง (Y-m-d H:i:s)
     * @param int|null $excludeBookingId ไม่นับรวมรายการจองนี้ (ใช้ตอนแก้ไขการจองเดิม)
     * @return bool true หากมีเวลาซ้อนกัน
     */
    public function hasOverlap(int $roomId, string $startDatetime, string $endDatetime, ?int $excludeBookingId = null): bool
    {
        $sql = "SELECT COUNT(*) AS cnt FROM bookings
                WHERE room_id = :room_id
                  AND status IN ('Waiting','Approved')
                  AND start_datetime < :end_datetime
                  AND end_datetime > :start_datetime";

        $params = [
            ':room_id'        => $roomId,
            ':start_datetime' => $startDatetime,
            ':end_datetime'   => $endDatetime,
        ];

        if ($excludeBookingId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeBookingId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) ($stmt->fetch()['cnt'] ?? 0) > 0;
    }

    /**
     * ค้นหาการจองจาก ID พร้อมข้อมูลห้องและผู้จอง
     *
     * @param int $id
     * @return array|null
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT b.*, r.room_name, r.color, r.caretaker_name, r.caretaker_phone, u.fullname AS booker_name
                FROM bookings b
                INNER JOIN rooms r ON r.id = b.room_id
                INNER JOIN users u ON u.id = b.user_id
                WHERE b.id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $booking = $stmt->fetch();
        return $booking ?: null;
    }

    /**
     * สร้างการจองใหม่
     *
     * @param array $data ข้อมูลการจอง (room_id, user_id, title, objective, start_datetime, end_datetime, participant, remark, status)
     * @return int ID ของการจองที่เพิ่งสร้าง
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO bookings
                    (room_id, user_id, title, objective, start_datetime, end_datetime, participant, remark, status, created_at)
                VALUES
                    (:room_id, :user_id, :title, :objective, :start_datetime, :end_datetime, :participant, :remark, :status, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':room_id'        => $data['room_id'],
            ':user_id'        => $data['user_id'],
            ':title'          => $data['title'],
            ':objective'      => $data['objective'],
            ':start_datetime' => $data['start_datetime'],
            ':end_datetime'   => $data['end_datetime'],
            ':participant'    => $data['participant'],
            ':remark'         => $data['remark'],
            ':status'         => $data['status'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * แก้ไขรายละเอียดการจองที่มีอยู่ (ห้อง, หัวข้อ, เวลา, จำนวนผู้เข้าร่วม ฯลฯ)
     *
     * @param int   $id
     * @param array $data ข้อมูลใหม่ (room_id, title, objective, start_datetime, end_datetime, participant, remark)
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE bookings SET
                    room_id = :room_id,
                    title = :title,
                    objective = :objective,
                    start_datetime = :start_datetime,
                    end_datetime = :end_datetime,
                    participant = :participant,
                    remark = :remark
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':room_id'        => $data['room_id'],
            ':title'          => $data['title'],
            ':objective'      => $data['objective'],
            ':start_datetime' => $data['start_datetime'],
            ':end_datetime'   => $data['end_datetime'],
            ':participant'    => $data['participant'],
            ':remark'         => $data['remark'],
            ':id'             => $id,
        ]);
    }

    /**
     * แก้ไขเฉพาะเวลาเริ่ม/สิ้นสุดของการจอง (ใช้ตอนลาก Event บน Calendar เพื่อเปลี่ยนเวลา)
     *
     * @param int    $id
     * @param string $startDatetime
     * @param string $endDatetime
     * @return bool
     */
    public function updateSchedule(int $id, string $startDatetime, string $endDatetime): bool
    {
        $stmt = $this->db->prepare('UPDATE bookings SET start_datetime = :start, end_datetime = :end WHERE id = :id');
        return $stmt->execute([':start' => $startDatetime, ':end' => $endDatetime, ':id' => $id]);
    }

    /**
     * เปลี่ยนสถานะการจอง (Waiting -> Approved, หรือ ยกเลิก)
     *
     * @param int         $id
     * @param string      $status          สถานะใหม่: Waiting, Approved, Cancel
     * @param int|null    $cancelledBy     ผู้ทำการยกเลิก (กรอกเฉพาะกรณี status = Cancel)
     * @param string|null $cancelledReason เหตุผลการยกเลิก (กรอกเฉพาะกรณี status = Cancel)
     * @return bool
     */
    public function updateStatus(int $id, string $status, ?int $cancelledBy = null, ?string $cancelledReason = null): bool
    {
        if ($status === 'Cancel') {
            $sql = "UPDATE bookings SET status = :status, cancelled_by = :cancelled_by, cancelled_reason = :reason WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':status'      => $status,
                ':cancelled_by' => $cancelledBy,
                ':reason'      => $cancelledReason,
                ':id'          => $id,
            ]);
        }

        $stmt = $this->db->prepare('UPDATE bookings SET status = :status WHERE id = :id');
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }
}
