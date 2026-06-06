# ระบบจัดการหอพักนักศึกษา ม.ราชภัฏสุรินทร์ (ครบทุกฟังก์ชันตามเอกสาร)

## ฟังก์ชันที่ทำครบแล้ว
- **Auth 3 ระดับ**: Admin / Staff / Student (กันสิทธิ์ทุกหน้า)
- **จองหอ**: นักศึกษาจอง (เลือกหอตามเพศ, กันจองซ้ำ, บันทึกเวลา) → เช็คสถานะ
- **อนุมัติ+จัดห้อง**: แอดมินดูคิวเรียงตามเวลา “มาก่อน–ได้ก่อน” → อนุมัติ+เลือกห้อง (transaction กันจองทับ) / ปฏิเสธ
- **จัดการห้อง/หอ**: เพิ่มหอ, เพิ่ม/ลบห้อง, ปิดปรับปรุง↔เปิดใช้
- **ค่าใช้จ่าย**: ออกบิลเหมาจ่าย 2,800/คน, รับชำระ, นักศึกษาดูยอดค้าง
- **แจ้งซ่อม**: นักศึกษาแจ้ง → เจ้าหน้าที่รับเรื่อง+อัปเดตสถานะ
- **รายงานสรุป + Export Excel (CSV)**

## โครงสร้างไฟล์
```
hostel/
├─ database.sql          # โครงสร้าง 8 ตาราง + ข้อมูลตัวอย่าง
├─ index.php  login.php  logout.php
├─ config/db.php         # การเชื่อมต่อ PDO (พอร์ต 3307 สำหรับ CAMPP)
├─ includes/
│  ├─ auth.php           # login, session, require_role, base_url
│  └─ layout.php         # navbar + header/footer ใช้ร่วม
├─ admin/
│  ├─ dashboard.php  bookings.php   # คิวอนุมัติ+จัดห้อง
│  ├─ rooms.php                     # จัดการห้อง/หอ
│  ├─ payments.php                  # ออกบิล/รับชำระ
│  └─ reports.php  report_export.php
├─ staff/
│  ├─ dashboard.php
│  └─ repairs.php                   # จัดการแจ้งซ่อม (Staff+Admin)
└─ student/
   ├─ dashboard.php  book.php  status.php
   ├─ repair.php                    # แจ้งซ่อม + ดูของตน
   └─ payments.php                  # ดูค่าใช้จ่าย
```

## วิธีติดตั้ง (CAMPP — Caddy + MariaDB + PHP)
1. ในแอป CAMPP กด **Start** ทั้ง 3 บริการ: Caddy, PHP-FPM, MariaDB
2. กดปุ่ม **Projects** ในแอป CAMPP เพื่อเปิดโฟลเดอร์โปรเจกต์ แล้วคัดลอกโฟลเดอร์ `hostel` เข้าไป
   (หรือวางไฟล์ทั้งหมดเป็นรากโปรเจกต์ก็ได้ — `base_url()` ปรับ path อัตโนมัติ)
3. เปิด **phpMyAdmin** (ปุ่มในแอป) → เมนู Import → เลือก `database.sql` → Go
4. กด **Open Site** หรือเปิด `http://localhost:8080/hostel/` (Caddy ใช้พอร์ต **8080**)

> **MariaDB ของ CAMPP ใช้พอร์ต 3307** — ตั้งไว้ใน `config/db.php` แล้ว
> ถ้าเชื่อม DB ไม่ได้ ให้เช็ค user/รหัสผ่าน MariaDB ในแอป CAMPP > Settings แล้วแก้ใน `config/db.php`

### ติดตั้งบน XAMPP (ทางเลือก)
คัดลอก `hostel` ไป `C:\xampp\htdocs\` → Start Apache+MySQL → import ที่ phpMyAdmin →
เปิด `http://localhost/hostel/` (XAMPP ใช้ MySQL พอร์ต 3306 — แก้ `DB_PORT` ใน `config/db.php` เป็น `3306`)

## บัญชีทดสอบ
| บทบาท | ชื่อผู้ใช้ | รหัสผ่าน |
|-------|-----------|----------|
| Admin | admin@srru.ac.th | admin123 |
| Staff | staff@srru.ac.th | staff123 |
| นักศึกษา | 64123456 | student123 |

> นักศึกษาล็อกอินด้วย **รหัสนักศึกษา** · เจ้าหน้าที่/แอดมินด้วย **อีเมล**

## ความปลอดภัยที่ใส่ไว้แล้ว
- PDO + prepared statement ทุก query (กัน SQL injection)
- เก็บรหัสผ่านเป็น bcrypt hash + ตรวจด้วย `password_verify()`
- `session_regenerate_id()` ตอนล็อกอิน (กัน session fixation)
- `require_role()` กันเข้าหน้าข้ามสิทธิ์ทุกหน้า

## ทดลองใช้ทั้งระบบ (end-to-end)
1. นักศึกษา `64123456` → จองหอ → ออกจากระบบ
2. แอดมิน `admin@srru.ac.th` → จัดการการจอง → อนุมัติ+เลือกห้อง → ออกบิล → ดูรายงาน
3. นักศึกษากลับมา → เห็นห้องที่ได้ + ยอดค้างชำระ → แจ้งซ่อม
4. เจ้าหน้าที่ `staff@srru.ac.th` → จัดการแจ้งซ่อม → อัปเดตสถานะ

## แนวทางพัฒนาต่อ (optional)
อัปโหลดเอกสารหนังสือรับรอง, แก้ไขโปรไฟล์นักศึกษา, ออก/พิมพ์ใบเสร็จ PDF, กราฟในรายงาน

---

## 📸 ภาพตัวอย่าง (Screenshots)
> วางไฟล์รูปในโฟลเดอร์ `screenshots/` โดยตั้งชื่อตามนี้ แล้วรูปจะแสดงอัตโนมัติ

| หน้าเข้าสู่ระบบ | แดชบอร์ดแอดมิน (ตัวเลขสด) |
|:---:|:---:|
| ![login](screenshots/login.png) | ![dashboard](screenshots/dashboard.png) |

| รายงาน + กราฟ | ใบเสร็จ |
|:---:|:---:|
| ![report](screenshots/report.png) | ![receipt](screenshots/receipt.png) |

## 🛠 เทคโนโลยี
PHP · MySQL/MariaDB (PDO) · Bootstrap 5 · Bootstrap Icons · Chart.js

## 🔐 หมายเหตุด้านความปลอดภัย (สำหรับเดโม่)
- บัญชีและรหัสผ่านในไฟล์นี้เป็น **ข้อมูลทดสอบ** เท่านั้น — ก่อนใช้งานจริงให้เปลี่ยนรหัสทั้งหมด
- ทุก query ใช้ prepared statement, รหัสผ่านเก็บเป็น bcrypt hash
- หากนำไปใช้จริง: ตั้งรหัส MariaDB, เปิด HTTPS, จำกัดสิทธิ์ผู้ใช้ฐานข้อมูล

## 🚀 เริ่มใช้งานด่วน (Quick Start)
```bash
git clone https://github.com/<username>/hostel-srru.git
# วางในโฟลเดอร์ web server (CAMPP projects / XAMPP htdocs)
# import database.sql ที่ phpMyAdmin
# เปิด http://localhost:8080/hostel/  (หรือ /hostel ตาม server)
```

## 📄 License
เผยแพร่ภายใต้สัญญาอนุญาต MIT — ดูไฟล์ `LICENSE`

## 🙏 เครดิต
พัฒนาเป็นกรณีศึกษาระบบจัดการหอพักนักศึกษา มหาวิทยาลัยราชภัฏสุรินทร์
สาขาวิชาวิทยาการคอมพิวเตอร์ คณะวิทยาศาสตร์และเทคโนโลยี

**เจ้าของผลงานต้นฉบับ (ปริญญานิพนธ์):**
- สงกรานต์ ไวยเนตร์ — [Facebook](https://www.facebook.com/sngkrant.wiy.netr)
- เจษฎา วรนุช — [Facebook](https://www.facebook.com/jetsada.woranut)

ขอบคุณสำหรับการอนุญาตให้นำมาต่อยอดและเผยแพร่เป็นผลงานตัวอย่าง
