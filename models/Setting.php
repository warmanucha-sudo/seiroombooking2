<?php
/**
 * ============================================================================
 * File: models/Setting.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   Model จัดการค่าตั้งค่าของระบบ (ตาราง settings — มีแถวเดียวเสมอ)
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Setting
{
    /** @var PDO */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * ดึงค่าตั้งค่าปัจจุบันของระบบ (แถวเดียว)
     *
     * @return array
     */
    public function get(): array
    {
        $stmt = $this->db->query('SELECT * FROM settings ORDER BY id ASC LIMIT 1');
        return $stmt->fetch() ?: [];
    }

    /**
     * แก้ไขค่าตั้งค่าของระบบ
     * หาก $data['logo'] เป็น null แปลว่าไม่ได้อัปโหลดโลโก้ใหม่ -> คงรูปเดิมไว้ (ใช้ COALESCE)
     *
     * @param array $data (company_name, timezone, language, date_format, logo)
     * @return bool
     */
    public function update(array $data): bool
    {
        $current = $this->get();
        $id = $current['id'] ?? 1;

        $sql = "UPDATE settings SET
                    company_name = :company_name,
                    timezone = :timezone,
                    language = :language,
                    date_format = :date_format,
                    logo = COALESCE(:logo, logo)
                WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':company_name' => $data['company_name'],
            ':timezone'     => $data['timezone'],
            ':language'     => $data['language'],
            ':date_format'  => $data['date_format'],
            ':logo'         => $data['logo'],
            ':id'           => $id,
        ]);
    }
}
