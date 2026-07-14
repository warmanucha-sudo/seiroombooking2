<?php
/**
 * ============================================================================
 * File: models/Room.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Model จัดการข้อมูลห้องประชุมทั้งหมด (ตาราง rooms)
 *   ทุก Query ใช้ PDO Prepared Statement เพื่อป้องกัน SQL Injection
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Room
{
    /** @var PDO */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * นับจำนวนห้องทั้งหมดในระบบ (ทุกสถานะ)
     *
     * @return int
     */
    public function countAll(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) AS cnt FROM rooms');
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * นับจำนวนห้องที่เปิดใช้งานอยู่ (status = Active)
     *
     * @return int
     */
    public function countActive(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) AS cnt FROM rooms WHERE status = 'Active'");
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * นับจำนวนห้องที่ "ว่าง ณ เวลาปัจจุบัน" คือห้อง Active ที่ไม่มีการจอง
     * สถานะ Waiting หรือ Approved คาบเกี่ยวกับเวลาปัจจุบันอยู่
     *
     * @return int
     */
    public function countAvailableNow(): int
    {
        $sql = "SELECT COUNT(*) AS cnt
                FROM rooms r
                WHERE r.status = 'Active'
                  AND r.id NOT IN (
                      SELECT b.room_id FROM bookings b
                      WHERE b.status IN ('Waiting','Approved')
                        AND NOW() BETWEEN b.start_datetime AND b.end_datetime
                  )";
        $stmt = $this->db->query($sql);
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * ดึงรายชื่อห้องที่เปิดใช้งานทั้งหมด เรียงตามชื่อห้อง
     * ใช้กับ Dropdown เลือกห้องตอนสร้างการจอง และแสดงบน Calendar Filter
     *
     * @return array
     */
    public function getAllActive(): array
    {
        $stmt = $this->db->query("SELECT * FROM rooms WHERE status = 'Active' ORDER BY room_name ASC");
        return $stmt->fetchAll();
    }

    /**
     * ดึงข้อมูลห้องทั้งหมดในระบบ (ทุกสถานะ) พร้อมแบ่งหน้า สำหรับหน้า Room Management
     *
     * @param int $limit  จำนวนต่อหน้า
     * @param int $offset ตำแหน่งเริ่มต้น
     * @param string $keyword คำค้นหาชื่อห้องหรือที่ตั้ง (ค้นหาแบบ LIKE)
     * @return array
     */
    public function getPaginated(int $limit = 10, int $offset = 0, string $keyword = ''): array
    {
        $sql = "SELECT * FROM rooms WHERE room_name LIKE :kw1 OR location LIKE :kw2
                ORDER BY id DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':kw1', '%' . $keyword . '%', PDO::PARAM_STR);
        $stmt->bindValue(':kw2', '%' . $keyword . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * นับจำนวนห้องทั้งหมดที่ตรงกับคำค้นหา (ใช้คู่กับ getPaginated สำหรับคำนวณจำนวนหน้า)
     *
     * @param string $keyword
     * @return int
     */
    public function countByKeyword(string $keyword = ''): int
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM rooms WHERE room_name LIKE :kw1 OR location LIKE :kw2");
        $stmt->execute([':kw1' => '%' . $keyword . '%', ':kw2' => '%' . $keyword . '%']);
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * ค้นหาห้องประชุมจาก ID
     *
     * @param int $id
     * @return array|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rooms WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $room = $stmt->fetch();
        return $room ?: null;
    }

    /**
     * เพิ่มห้องประชุมใหม่
     *
     * @param array $data (room_name, location, capacity, description, image, color, status)
     * @return int ID ของห้องที่เพิ่งสร้าง
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO rooms (room_name, location, capacity, description, image, caretaker_name, caretaker_phone, color, status, created_at)
                VALUES (:room_name, :location, :capacity, :description, :image, :caretaker_name, :caretaker_phone, :color, :status, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':room_name'        => $data['room_name'],
            ':location'         => $data['location'],
            ':capacity'         => $data['capacity'],
            ':description'      => $data['description'],
            ':image'            => $data['image'],
            ':caretaker_name'   => $data['caretaker_name'],
            ':caretaker_phone'  => $data['caretaker_phone'],
            ':color'            => $data['color'],
            ':status'           => $data['status'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * แก้ไขข้อมูลห้องประชุม
     * หาก $data['image'] เป็น null แปลว่าไม่ได้อัปโหลดรูปใหม่ -> คงรูปเดิมไว้ (ใช้ COALESCE)
     *
     * @param int   $id
     * @param array $data (room_name, location, capacity, description, image, color)
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE rooms SET
                    room_name = :room_name,
                    location = :location,
                    capacity = :capacity,
                    description = :description,
                    caretaker_name = :caretaker_name,
                    caretaker_phone = :caretaker_phone,
                    color = :color,
                    image = COALESCE(:image, image)
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':room_name'        => $data['room_name'],
            ':location'         => $data['location'],
            ':capacity'         => $data['capacity'],
            ':description'      => $data['description'],
            ':caretaker_name'   => $data['caretaker_name'],
            ':caretaker_phone'  => $data['caretaker_phone'],
            ':color'            => $data['color'],
            ':image'            => $data['image'],
            ':id'               => $id,
        ]);
    }

    /**
     * เปลี่ยนสถานะห้องประชุม (Active / Disable)
     *
     * @param int    $id
     * @param string $status
     * @return bool
     */
    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE rooms SET status = :status WHERE id = :id');
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    /**
     * ลบห้องประชุมออกจากระบบถาวร (ใช้เมื่อไม่มีประวัติการจองเกี่ยวข้องแล้วเท่านั้น)
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM rooms WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * ตรวจสอบว่าห้องนี้เคยมีประวัติการจอง (ไม่ว่าสถานะใดก็ตาม) หรือไม่
     * ใช้ป้องกันการลบห้องที่มีประวัติเกี่ยวข้องกับรายงาน/ตาราง bookings อยู่แล้ว
     * (ตาราง bookings ตั้งค่า ON DELETE CASCADE ไว้ ถ้าลบห้องจะลบประวัติการจองทั้งหมดตามไปด้วย)
     *
     * @param int $id
     * @return bool
     */
    public function hasBookingHistory(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) AS cnt FROM bookings WHERE room_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) ($stmt->fetch()['cnt'] ?? 0) > 0;
    }
}
