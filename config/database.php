<?php
/**
 * ============================================================================
 * File: config/database.php
 * ----------------------------------------------------------------------------
 * คำอธิบาย:
 *   คลาสสำหรับจัดการการเชื่อมต่อฐานข้อมูลด้วย PDO (PHP Data Objects)
 *   ใช้รูปแบบ Singleton Pattern เพื่อให้ทั้งระบบใช้ Connection เดียวกัน
 *   ไม่เปิดการเชื่อมต่อซ้ำซ้อนโดยไม่จำเป็น (ประหยัดทรัพยากร Server)
 *
 *   ห้ามใช้ mysqli ในระบบนี้ทุกกรณี ให้ใช้ PDO + Prepared Statement เท่านั้น
 *   เพื่อป้องกัน SQL Injection
 * ============================================================================
 */

require_once __DIR__ . '/constants.php';

class Database
{
    /**
     * @var Database|null เก็บ Instance เดียวของคลาสนี้ (Singleton)
     */
    private static ?Database $instance = null;

    /**
     * @var PDO เก็บ Object การเชื่อมต่อฐานข้อมูล
     */
    private PDO $connection;

    /**
     * Constructor ถูกกำหนดเป็น private เพื่อป้องกันการสร้าง Object
     * โดยตรงจากภายนอกคลาส (บังคับให้ใช้ผ่าน getInstance() เท่านั้น)
     */
    private function __construct()
    {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        // ตัวเลือกการเชื่อมต่อ PDO เพื่อความปลอดภัยและประสิทธิภาพ
        $options = [
            // แสดง Error ในรูปแบบ Exception เพื่อดักจับด้วย try/catch ได้
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // ดึงข้อมูลกลับมาเป็น Associative Array เสมอ (['column' => 'value'])
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // ปิดการจำลอง Prepared Statement ฝั่ง Client เพื่อใช้ Prepared Statement จริงของ MySQL
            // (ป้องกัน SQL Injection ได้แน่นหนากว่า)
            PDO::ATTR_EMULATE_PREPARES => false,
            // คง Connection แบบ Persistent ไว้ปิด เพื่อป้องกันปัญหา Connection ค้างบน Shared Hosting
            PDO::ATTR_PERSISTENT => false,
        ];

        try {
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // หากเชื่อมต่อไม่สำเร็จ ให้หยุดการทำงานทันทีพร้อมข้อความที่เข้าใจง่าย
            // ไม่แสดง Error ดิบของ PDO ต่อผู้ใช้งานทั่วไปเพื่อความปลอดภัย (ป้องกัน Information Disclosure)
            if (APP_DEBUG) {
                die('Database Connection Failed: ' . $e->getMessage());
            } else {
                error_log('Database Connection Failed: ' . $e->getMessage());
                die('ขออภัย ไม่สามารถเชื่อมต่อฐานข้อมูลได้ในขณะนี้ กรุณาติดต่อผู้ดูแลระบบ');
            }
        }
    }

    /**
     * ดึง Instance เดียวของคลาส Database (สร้างใหม่ครั้งแรกเท่านั้น)
     *
     * @return Database
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * ดึง Object PDO เพื่อนำไปใช้ query ข้อมูล
     *
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    /**
     * ป้องกันการ Clone Object (Singleton ต้องมีแค่ Instance เดียวเท่านั้น)
     */
    private function __clone()
    {
    }

    /**
     * ป้องกันการ Unserialize Object (Singleton ต้องมีแค่ Instance เดียวเท่านั้น)
     */
    public function __wakeup()
    {
        throw new Exception('ไม่สามารถ Unserialize Singleton Class ได้');
    }
}
