# Room Booking System

ระบบจองห้องประชุมภายในองค์กร พัฒนาด้วย PHP 8+ / MySQL / Bootstrap 5 แบบ MVC อย่างง่าย
ออกแบบให้ติดตั้งง่าย รันได้ทันทีทั้งบน XAMPP (พัฒนา) และ Shared Hosting ทั่วไป (ใช้งานจริง)
ไม่มี Dependency ภายนอกที่ต้องพึ่ง Composer หรือ Node.js ตอนรัน (ไลบรารีฝั่งหน้าเว็บถูกดาวน์โหลดมาเก็บไว้ในโปรเจกต์แล้ว)

---

## สารบัญ

1. [เทคโนโลยีที่ใช้](#เทคโนโลยีที่ใช้)
2. [ฟีเจอร์ทั้งหมด](#ฟีเจอร์ทั้งหมด)
3. [โครงสร้างโฟลเดอร์](#โครงสร้างโฟลเดอร์)
4. [วิธีติดตั้งบน XAMPP (เครื่อง Development)](#วิธีติดตั้งบน-xampp-เครื่อง-development)
5. [วิธี Deploy ขึ้น Shared Hosting (ใช้งานจริง)](#วิธี-deploy-ขึ้น-shared-hosting-ใช้งานจริง)
6. [บัญชีผู้ใช้เริ่มต้น](#บัญชีผู้ใช้เริ่มต้น)
7. [หมายเหตุการออกแบบที่ควรทราบ](#หมายเหตุการออกแบบที่ควรทราบ)
8. [แก้ปัญหาที่พบบ่อย](#แก้ปัญหาที่พบบ่อย)

---

## เทคโนโลยีที่ใช้

| ส่วน | เทคโนโลยี |
|---|---|
| Backend | PHP 8+, PDO (Prepared Statement ทุก Query, ห้าม mysqli) |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Frontend | Bootstrap 5, Bootstrap Icons, FullCalendar 6, SweetAlert2, Kanit Font |
| Architecture | MVC อย่างง่าย (config / models / controllers / views / includes) |
| Server | Apache (XAMPP หรือ Shared Hosting ทั่วไป) |

ไลบรารีฝั่ง Frontend ทั้งหมด (Bootstrap, Bootstrap Icons, SweetAlert2, FullCalendar, ฟอนต์ Kanit) ถูกดาวน์โหลดมาเก็บไว้ที่
`assets/vendor/` ในโปรเจกต์แล้ว **ไม่ต้องเชื่อมต่ออินเทอร์เน็ตตอนใช้งานระบบเลย** เหมาะกับเครือข่ายองค์กรที่มี Firewall เข้ม

---

## ฟีเจอร์ทั้งหมด

**ระบบสมาชิก**
- Login/Logout ด้วย Password Hash (bcrypt), ป้องกัน Session Hijacking (ผูก Session กับ IP+User Agent), Session Fixation, Remember Me, Brute-force Lockout (ผิด 5 ครั้ง/15 นาทีถูกบล็อกชั่วคราว)
- โปรไฟล์ส่วนตัว: แก้ไขข้อมูล/รูปโปรไฟล์, เปลี่ยนรหัสผ่านเอง

**Dashboard**
- การ์ดสรุป (จำนวนห้อง, การจองวันนี้, การจองทั้งหมด, ห้องว่าง ณ ขณะนี้) กดได้ทุกใบ
- ปฏิทินภาพรวม + ตารางรายการจองวันนี้
- กระดิ่งแจ้งเตือนรายการรออนุมัติ (Admin)

**ปฏิทิน/จองห้องประชุม**
- FullCalendar ครบ 4 มุมมอง (เดือน/สัปดาห์/วัน/รายการ)
- คลิกวันที่สร้างการจอง, ลาก/ปรับขนาด Event เปลี่ยนเวลาได้ทันที
- ตรวจสอบเวลาซ้อนกัน 2 ชั้น (Real-time ระหว่างกรอกฟอร์ม + ตรวจซ้ำฝั่ง Server ก่อนบันทึกเสมอ)
- Workflow อนุมัติ: User จองได้สถานะ "รอดำเนินการ", Admin จองอัตโนมัติอนุมัติ, Admin อนุมัติ/ยกเลิกได้ทุกรายการ

**จัดการห้องประชุม (Admin)**
- เพิ่ม/แก้ไข/ลบ/ปิดใช้งาน, อัปโหลดรูป, กำหนดสีประจำห้อง, ผู้ดูแลห้อง+เบอร์โทร
- ค้นหา Real-time + แบ่งหน้า
- บล็อกการลบห้องที่มีประวัติการจองอยู่แล้ว (ป้องกันข้อมูลรายงานเสียหาย)

**จัดการผู้ใช้งาน (Admin)**
- เพิ่ม/แก้ไข/ลบ/ปิดใช้งาน, Reset รหัสผ่าน, ค้นหา + แบ่งหน้า
- ป้องกันลบ/ปิดใช้งานบัญชีตัวเอง และป้องกันเหลือ Admin 0 คนในระบบ

**รายงาน (รวม Search)**
- ค้นหา/กรอง: วันที่, ห้อง, ผู้จอง, แผนก, สถานะ + ปุ่มลัดวันนี้/เดือนนี้/ปีนี้
- Export Excel (.xls), พิมพ์/บันทึกเป็น PDF ผ่าน Browser
- User เห็นเฉพาะของตัวเอง, Admin เห็นทั้งหมด

**ประวัติการใช้งาน (Admin)**
- Log ทุก Login/Logout/CRUD/Booking พร้อมค้นหา + แบ่งหน้า

**ตั้งค่าระบบ (Admin)**
- ชื่อองค์กร + โลโก้ (มีผลจริงที่ Sidebar/หน้า Login), Timezone/ภาษา/รูปแบบวันที่ (บันทึกเป็นค่ากำหนด)

**สำรอง/กู้คืนข้อมูล (Admin)**
- Backup เป็นไฟล์ .sql ด้วย PHP ล้วนๆ (ไม่พึ่ง mysqldump ใช้ได้บน Shared Hosting)
- Restore จากไฟล์ .sql พร้อมยืนยันหลายชั้น (พิมพ์คำยืนยัน + SweetAlert2 + Logout อัตโนมัติหลังกู้คืน)

**ความปลอดภัย**
- PDO Prepared Statement ทุก Query, CSRF Token ทุกฟอร์ม, XSS Protection (sanitize/htmlspecialchars), Input Validation ทั้ง Frontend/Backend

---

## โครงสร้างโฟลเดอร์

```
RoomBooking/
├── index.php                   จุดเข้าหลัก เช็ค Login แล้ว Redirect
├── login.php / logout.php      เข้า/ออกจากระบบ
├── database.sql                สคีมาฐานข้อมูล + ข้อมูลตัวอย่าง (ติดตั้งใหม่ใช้ไฟล์นี้)
├── migration_add_caretaker.sql Migration เสริม (รันเฉพาะถ้าเคย import database.sql เวอร์ชันเก่าก่อนมีผู้ดูแลห้อง)
│
├── config/
│   ├── constants.php           ค่าคงที่ทั้งหมด (DB Credentials, APP_URL, Session, Upload Path)
│   └── database.php            คลาส PDO Connection (Singleton)
│
├── includes/                   ไฟล์ที่ใช้ร่วมกันทุกหน้า
│   ├── session.php             Bootstrap Session ปลอดภัย + Remember Me
│   ├── functions.php           ฟังก์ชันกลาง (sanitize, CSRF, log_activity, thai_date ฯลฯ)
│   ├── header.php / footer.php Layout หลัก (Topbar, โหลด CSS/JS)
│   └── sidebar.php             เมนูข้าง (Role-based)
│
├── models/                     Query ฐานข้อมูลทั้งหมด (1 คลาส = 1 ตาราง)
│   ├── Room.php, Booking.php, User.php, Setting.php, ActivityLog.php
│
├── controllers/                รับ Request แบบ AJAX ตอบกลับ JSON
│   ├── AuthController.php, DashboardController.php, BookingController.php
│   ├── RoomController.php, UserController.php, ProfileController.php
│   ├── ReportController.php, ActivityLogController.php
│   ├── SettingController.php, BackupController.php, NotificationController.php
│
├── views/                      หน้าเว็บทั้งหมด (แยกโฟลเดอร์ตามโมดูล)
│   ├── login/, dashboard/, booking/, room/, user/, report/, setting/, backup/
│
└── assets/
    ├── css/style.css           สไตล์หลักทั้งระบบ (Dark Blue Theme)
    ├── js/                     JavaScript แยกไฟล์ตามหน้า
    ├── vendor/                 Bootstrap, SweetAlert2, FullCalendar, ฟอนต์ Kanit (Self-hosted)
    └── images/                 rooms/, avatars/, logo/ (โฟลเดอร์อัปโหลด ต้อง Writable)
```

---

## วิธีติดตั้งบน XAMPP (เครื่อง Development)

1. ติดตั้ง [XAMPP](https://www.apachefriends.org) แล้วเปิด Apache + MySQL จาก XAMPP Control Panel
2. คัดลอกโฟลเดอร์ `RoomBooking` ทั้งหมดไปไว้ที่ `C:\xampp\htdocs\RoomBooking`
3. เปิด `http://localhost/phpmyadmin` → แท็บ **SQL** → วางเนื้อหาไฟล์ `database.sql` ทั้งหมด → กด **Go**
4. เปิดไฟล์ `config/constants.php`:
   - ค่าเริ่มต้น (`DB_USER=root`, `DB_PASS=''`) ใช้ได้ทันทีถ้า MySQL ของ XAMPP เป็นค่า Default
   - ตรวจสอบ `APP_URL` ให้ตรงกับพาธจริง (ปกติ `http://localhost/RoomBooking`)
5. เปิด `http://localhost/RoomBooking/` — ควรเจอหน้า Login ทันที

---

## วิธี Deploy ขึ้น Shared Hosting (ใช้งานจริง)

### ขั้นตอนที่ 1: เตรียมฐานข้อมูลบน Hosting

1. เข้า **cPanel** (หรือ Control Panel ที่ Hosting ให้มา) → หา **MySQL Databases**
2. สร้างฐานข้อมูลใหม่ (เช่น `yourcpanel_roombooking`) — จดชื่อไว้
3. สร้าง MySQL User ใหม่ พร้อมรหัสผ่านที่ปลอดภัย แล้ว **ผูก User เข้ากับ Database** ให้สิทธิ์ครบ (All Privileges)
4. เข้า **phpMyAdmin** จาก cPanel → เลือกฐานข้อมูลที่สร้างไว้ → แท็บ **Import** → เลือกไฟล์ `database.sql` → กด Go

### ขั้นตอนที่ 2: อัปโหลดไฟล์โปรเจกต์

- ใช้ **File Manager** ใน cPanel หรือโปรแกรม FTP (เช่น FileZilla) เชื่อมต่อไปยัง Hosting
- อัปโหลดไฟล์ทั้งหมดในโฟลเดอร์ `RoomBooking/` ไปไว้ที่ `public_html/` (หรือ `public_html/roombooking/` ถ้าต้องการแยกโฟลเดอร์ย่อย)

### ขั้นตอนที่ 3: แก้ไข `config/constants.php` ให้ตรงกับ Hosting จริง

```php
define('DB_HOST', 'localhost');              // ส่วนใหญ่ Shared Hosting ใช้ localhost อยู่แล้ว
define('DB_NAME', 'yourcpanel_roombooking');  // ชื่อฐานข้อมูลที่สร้างไว้ในขั้นตอนที่ 1
define('DB_USER', 'yourcpanel_dbuser');       // Username ที่สร้างไว้
define('DB_PASS', 'รหัสผ่านที่ตั้งไว้');

define('APP_URL', 'https://booking.yourcompany.com'); // Domain จริง (แนะนำใช้ https)
define('APP_DEBUG', false); // *** สำคัญมาก: ต้องเป็น false เสมอบน Production ***
```

**สำคัญ:** `APP_DEBUG` ต้องตั้งเป็น `false` บนเซิร์ฟเวอร์จริงเสมอ เพื่อไม่ให้ข้อความ Error ทางเทคนิค (เช่น รายละเอียดการเชื่อมต่อฐานข้อมูล) หลุดไปแสดงต่อผู้ใช้งานทั่วไป

### ขั้นตอนที่ 4: ตั้งค่าสิทธิ์โฟลเดอร์อัปโหลด (Permission)

โฟลเดอร์ต่อไปนี้ต้องเขียนไฟล์ได้ (เก็บรูปที่อัปโหลด) — ตั้งเป็น **755** (หรือ 775 ถ้า 755 แล้วอัปโหลดไม่ได้) ผ่าน File Manager หรือ FTP:

```
assets/images/rooms/
assets/images/avatars/
assets/images/logo/
```

### ขั้นตอนที่ 5: ตรวจสอบ PHP Version และ Extension

Shared Hosting ส่วนใหญ่ตั้ง PHP Version ผ่านเมนู **MultiPHP Manager** ใน cPanel — เลือก **PHP 8.0 ขึ้นไป**
ตรวจสอบว่ามี Extension `pdo_mysql`, `mbstring`, `fileinfo` เปิดใช้งานอยู่ (ปกติ Hosting ทั่วไปเปิดให้อยู่แล้วโดยไม่ต้องทำอะไรเพิ่ม)

### ขั้นตอนที่ 6: เปลี่ยนรหัสผ่าน Admin ทันที

Login ด้วยบัญชี Admin เริ่มต้น (ดูหัวข้อถัดไป) แล้วไปที่โปรไฟล์ของฉัน → เปลี่ยนรหัสผ่านทันที **ก่อนเปิดให้พนักงานคนอื่นใช้งาน**

### ขั้นตอนที่ 7 (แนะนำ): ตั้งค่า SSL/HTTPS

ถ้า Hosting มี **Let's Encrypt** หรือ SSL ฟรีให้ในเมนู cPanel ควรเปิดใช้งานและตั้ง `APP_URL` เป็น `https://` เสมอ เพื่อให้ Cookie Session ทำงานแบบ `Secure` เต็มรูปแบบ (ระบบตรวจจับ HTTPS อัตโนมัติอยู่แล้วใน `includes/session.php`)

---

## บัญชีผู้ใช้เริ่มต้น

| Username | Password | สิทธิ์ |
|---|---|---|
| `admin` | `admin123` | ผู้ดูแลระบบ (Admin) |
| `user1` | `admin123` | ผู้ใช้งานทั่วไป (User) |

⚠️ **เปลี่ยนรหัสผ่านทันทีหลังติดตั้งจริง** โดยเฉพาะก่อน Deploy ขึ้น Production

---

## หมายเหตุการออกแบบที่ควรทราบ

เพื่อความโปร่งใส มีบางจุดที่ออกแบบให้เรียบง่ายโดยตั้งใจ ไม่ใช่ข้อจำกัดที่มองข้าม:

- **Export PDF**: ใช้ฟังก์ชัน Print ของ Browser (เลือก "Save as PDF" ในหน้าต่างพิมพ์) แทนการใช้ Library สร้าง PDF ฝั่ง Server เพราะ Library เหล่านั้นส่วนใหญ่ต้องพึ่ง Composer ซึ่งขัดกับเป้าหมาย "รันบน Shared Hosting ได้ทันที"
- **Export Excel**: ใช้เทคนิค HTML Table + Content-Type ของ Excel (ไฟล์ `.xls`) แทนการใช้ Library เช่น PhpSpreadsheet ด้วยเหตุผลเดียวกัน เปิดได้ปกติทั้ง Excel และ LibreOffice
- **ตารางแบบ Search/แบ่งหน้า** (Room, User, Report, Activity Log): เขียนขึ้นเองด้วย Vanilla JavaScript แทนการใช้ Library DataTables.net เพื่อไม่ต้องพึ่ง jQuery เป็น Dependency เพิ่ม
- **Timezone/ภาษา ในหน้าตั้งค่าระบบ**: บันทึกเป็นค่ากำหนดในฐานข้อมูล แต่เขตเวลาจริงของ Server ยังคงต้องแก้ที่ค่าคงที่ `APP_TIMEZONE` ใน `config/constants.php` จึงจะมีผลสมบูรณ์ และหน้าจอภาษาอังกฤษยังไม่ได้พัฒนา (ระบบเป็นภาษาไทยเต็มรูปแบบ)

---

## แก้ปัญหาที่พบบ่อย

**หน้าเว็บไม่มีสไตล์ (CSS ไม่ขึ้น)**
ตรวจสอบว่าโฟลเดอร์ `assets/vendor/` ถูกอัปโหลดครบทุกไฟล์ (โดยเฉพาะบน Shared Hosting ที่บางทีไฟล์ขนาดเล็กในโฟลเดอร์ย่อยหลุดหายระหว่างอัปโหลดผ่าน FTP)

**อัปโหลดรูปภาพไม่ได้**
ตรวจสอบสิทธิ์โฟลเดอร์ `assets/images/rooms/`, `avatars/`, `logo/` ต้องเป็น 755 หรือ 775 (ดูขั้นตอนที่ 4 ในหัวข้อ Deploy)

**ภาษาไทยในฐานข้อมูลเพี้ยนเป็นตัวอักษรมั่ว**
เกิดจาก Import ฐานข้อมูลโดยไม่ได้ระบุ Character Set เป็น utf8mb4 — ให้ Import ผ่าน phpMyAdmin ตามขั้นตอนในคู่มือ (phpMyAdmin จัดการ Charset ให้อัตโนมัติอยู่แล้ว) หรือถ้า Import ผ่าน Command Line ให้ระบุ `--default-character-set=utf8mb4`

**Error `Call to undefined function mb_substr()`**
เซิร์ฟเวอร์ไม่ได้เปิด PHP Extension `mbstring` — ติดต่อ Hosting ให้เปิดใช้งาน (XAMPP มีมาให้ตั้งแต่ต้นอยู่แล้ว ปกติจะไม่เจอปัญหานี้บนเครื่อง Development)

**ลืมรหัสผ่าน Admin ทุกคนในระบบ**
เข้า phpMyAdmin → ตาราง `users` → แก้ไขแถว Admin → ใส่ค่าใหม่ในช่อง `password` เป็นค่า Hash ที่สร้างจาก `password_hash('รหัสผ่านใหม่', PASSWORD_BCRYPT)` ผ่าน PHP (ห้ามพิมพ์รหัสผ่านตรงๆ ลงในฐานข้อมูล)

---

**เวอร์ชัน:** 1.0.0
**พัฒนาโดย:** Claude (Anthropic) ตามสเปคที่ผู้ใช้กำหนด
