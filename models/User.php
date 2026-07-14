<?php
/**
 * ============================================================================
 * File: models/User.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Model จัดการข้อมูลผู้ใช้งานทั้งหมด (ตาราง users)
 *   ทุก Query ใช้ PDO Prepared Statement เพื่อป้องกัน SQL Injection
 *   รหัสผ่านทุกจุดใช้ password_hash()/password_verify() (bcrypt) เท่านั้น
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class User
{
    /** @var PDO */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * ดึงรายชื่อผู้ใช้แบบแบ่งหน้า พร้อมค้นหาจากชื่อ-นามสกุล / Username / แผนก
     *
     * @param int    $limit
     * @param int    $offset
     * @param string $keyword
     * @return array
     */
    public function getPaginated(int $limit = 10, int $offset = 0, string $keyword = ''): array
    {
        $sql = "SELECT id, fullname, username, role, department, email, phone, avatar, is_active, last_login_at, created_at
                FROM users
                WHERE fullname LIKE :kw1 OR username LIKE :kw2 OR department LIKE :kw3
                ORDER BY id DESC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':kw1', '%' . $keyword . '%', PDO::PARAM_STR);
        $stmt->bindValue(':kw2', '%' . $keyword . '%', PDO::PARAM_STR);
        $stmt->bindValue(':kw3', '%' . $keyword . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * นับจำนวนผู้ใช้ทั้งหมดที่ตรงกับคำค้นหา (ใช้คู่กับ getPaginated สำหรับคำนวณจำนวนหน้า)
     *
     * @param string $keyword
     * @return int
     */
    public function countByKeyword(string $keyword = ''): int
    {
        $sql = "SELECT COUNT(*) AS cnt FROM users WHERE fullname LIKE :kw1 OR username LIKE :kw2 OR department LIKE :kw3";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':kw1' => '%' . $keyword . '%',
            ':kw2' => '%' . $keyword . '%',
            ':kw3' => '%' . $keyword . '%',
        ]);
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }

    /**
     * ค้นหาผู้ใช้จาก ID (ไม่คืนค่า password)
     *
     * @param int $id
     * @return array|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, fullname, username, role, department, email, phone, avatar, is_active, last_login_at, created_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * ค้นหาผู้ใช้จาก Username (ใช้ตรวจสอบความซ้ำซ้อนก่อนสร้าง/แก้ไข)
     *
     * @param string $username
     * @param int|null $excludeId ไม่นับรวม ID นี้ (ใช้ตอนแก้ไขข้อมูลตัวเอง)
     * @return array|null
     */
    public function findByUsername(string $username, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT id FROM users WHERE username = :username';
        $params = [':username' => $username];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * สร้างผู้ใช้งานใหม่ (Hash รหัสผ่านให้เรียบร้อยก่อนเรียกเมธอดนี้)
     *
     * @param array $data (fullname, username, password_hash, role, department, email, phone, avatar)
     * @return int ID ของผู้ใช้ที่เพิ่งสร้าง
     */
    public function create(array $data): int
    {
        $sql = "INSERT INTO users (fullname, username, password, role, department, email, phone, avatar, is_active, created_at)
                VALUES (:fullname, :username, :password, :role, :department, :email, :phone, :avatar, 1, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':fullname'   => $data['fullname'],
            ':username'   => $data['username'],
            ':password'   => $data['password_hash'],
            ':role'       => $data['role'],
            ':department' => $data['department'],
            ':email'      => $data['email'],
            ':phone'      => $data['phone'],
            ':avatar'     => $data['avatar'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * แก้ไขข้อมูลผู้ใช้ (ไม่รวมรหัสผ่าน — ใช้ updatePassword() แยกต่างหากสำหรับ Reset Password)
     * หาก $data['avatar'] เป็น null แปลว่าไม่ได้อัปโหลดรูปใหม่ -> คงรูปเดิมไว้
     *
     * @param int   $id
     * @param array $data (fullname, username, role, department, email, phone, avatar)
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE users SET
                    fullname = :fullname,
                    username = :username,
                    role = :role,
                    department = :department,
                    email = :email,
                    phone = :phone,
                    avatar = COALESCE(:avatar, avatar)
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':fullname'   => $data['fullname'],
            ':username'   => $data['username'],
            ':role'       => $data['role'],
            ':department' => $data['department'],
            ':email'      => $data['email'],
            ':phone'      => $data['phone'],
            ':avatar'     => $data['avatar'],
            ':id'         => $id,
        ]);
    }

    /**
     * ค้นหาผู้ใช้จาก ID พร้อม password hash (ใช้เฉพาะตอนตรวจสอบรหัสผ่านปัจจุบันก่อนเปลี่ยนรหัสผ่านเท่านั้น)
     *
     * @param int $id
     * @return array|null
     */
    public function findByIdWithPassword(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    /**
     * แก้ไขโปรไฟล์ของตัวเอง (ไม่รวม username/role — จุดนั้นแก้ได้เฉพาะผ่าน Admin เท่านั้น)
     *
     * @param int   $id
     * @param array $data (fullname, email, phone, department, avatar)
     * @return bool
     */
    public function updateOwnProfile(int $id, array $data): bool
    {
        $sql = "UPDATE users SET
                    fullname = :fullname,
                    email = :email,
                    phone = :phone,
                    department = :department,
                    avatar = COALESCE(:avatar, avatar)
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':fullname'   => $data['fullname'],
            ':email'      => $data['email'],
            ':phone'      => $data['phone'],
            ':department' => $data['department'],
            ':avatar'     => $data['avatar'],
            ':id'         => $id,
        ]);
    }

    /**
     * ตั้งรหัสผ่านใหม่ให้ผู้ใช้ (Admin Reset Password) พร้อมล้าง Remember Token เดิมทิ้ง
     * เพื่อบังคับให้ Session ที่จดจำไว้ก่อนหน้าใช้รหัสผ่านเก่าไม่ได้อีกต่อไป
     *
     * @param int    $id
     * @param string $hashedPassword
     * @return bool
     */
    public function updatePassword(int $id, string $hashedPassword): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET password = :password, remember_token = NULL WHERE id = :id');
        return $stmt->execute([':password' => $hashedPassword, ':id' => $id]);
    }

    /**
     * เปลี่ยนสถานะผู้ใช้ (เปิด/ปิดการใช้งาน)
     *
     * @param int $id
     * @param int $isActive 1 = เปิดใช้งาน, 0 = ปิดใช้งาน
     * @return bool
     */
    public function updateStatus(int $id, int $isActive): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET is_active = :is_active WHERE id = :id');
        return $stmt->execute([':is_active' => $isActive, ':id' => $id]);
    }

    /**
     * ลบผู้ใช้ออกจากระบบถาวร (ใช้เมื่อไม่มีประวัติการจองเกี่ยวข้องแล้วเท่านั้น)
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * ตรวจสอบว่าผู้ใช้นี้เคยมีประวัติการจอง (ไม่ว่าสถานะใดก็ตาม) หรือไม่
     * ใช้ป้องกันการลบผู้ใช้ที่มีประวัติเกี่ยวข้องกับตาราง bookings อยู่แล้ว (ON DELETE CASCADE)
     *
     * @param int $id
     * @return bool
     */
    public function hasBookingHistory(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) AS cnt FROM bookings WHERE user_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) ($stmt->fetch()['cnt'] ?? 0) > 0;
    }

    /**
     * นับจำนวนผู้ดูแลระบบ (Admin) ที่ยังเปิดใช้งานอยู่ในระบบ
     * ใช้ป้องกันไม่ให้ระบบเหลือ Admin 0 คน (ล็อกทุกคนออกจากการจัดการระบบถาวร)
     *
     * @return int
     */
    public function countActiveAdmins(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'Admin' AND is_active = 1");
        return (int) ($stmt->fetch()['cnt'] ?? 0);
    }
}
