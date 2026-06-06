-- ============================================================
-- ระบบจัดการหอพักนักศึกษา ม.ราชภัฏสุรินทร์
-- database.sql : โครงสร้างฐานข้อมูลฉบับแก้ไข (8 ตาราง) + ข้อมูลตัวอย่าง
-- import ผ่าน phpMyAdmin หรือ: mysql -u root < database.sql
-- ============================================================

DROP DATABASE IF EXISTS hostel_srru;
CREATE DATABASE hostel_srru CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hostel_srru;

-- ---------- 1) USERS : แอดมิน / เจ้าหน้าที่ ----------
CREATE TABLE users (
  user_id    INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('Admin','Staff') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- 2) STUDENTS : นักศึกษา (login ด้วย student_code) ----------
CREATE TABLE students (
  student_id    INT AUTO_INCREMENT PRIMARY KEY,
  student_code  VARCHAR(20) NOT NULL UNIQUE,   -- ใช้เป็น username
  password      VARCHAR(255) NOT NULL,
  name          VARCHAR(100) NOT NULL,
  gender        ENUM('M','F') NOT NULL,        -- จับคู่หอตามเพศ
  faculty       VARCHAR(100),
  phone         VARCHAR(20),
  address       TEXT,
  family_status VARCHAR(50),
  family_income FLOAT,
  doc_path      VARCHAR(255),                  -- ไฟล์หนังสือรับรอง
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- 3) DORMS : หอพัก ----------
CREATE TABLE dorms (
  dorm_id   INT AUTO_INCREMENT PRIMARY KEY,
  dorm_name VARCHAR(100) NOT NULL,
  gender    ENUM('M','F') NOT NULL,            -- หอนี้รับเพศใด
  capacity  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ---------- 4) ROOMS : ห้องพัก ----------
CREATE TABLE rooms (
  room_id     INT AUTO_INCREMENT PRIMARY KEY,
  dorm_id     INT NOT NULL,
  room_number VARCHAR(20) NOT NULL,
  capacity    INT NOT NULL DEFAULT 1,          -- จำนวนเตียง
  occupied    INT NOT NULL DEFAULT 0,          -- คนเข้าพักปัจจุบัน
  status      ENUM('ว่าง','เต็ม','ปิดปรับปรุง') DEFAULT 'ว่าง',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (dorm_id) REFERENCES dorms(dorm_id)
) ENGINE=InnoDB;

-- ---------- 5) BOOKINGS : คำขอจอง (หัวใจ มาก่อน-ได้ก่อน) ----------
CREATE TABLE bookings (
  booking_id  INT AUTO_INCREMENT PRIMARY KEY,
  student_id  INT NOT NULL,
  dorm_id     INT NOT NULL,
  booked_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,  -- ใช้เรียงลำดับสิทธิ์
  status      ENUM('รออนุมัติ','อนุมัติ','ปฏิเสธ') DEFAULT 'รออนุมัติ',
  reviewed_by INT,
  note        TEXT,
  FOREIGN KEY (student_id) REFERENCES students(student_id),
  FOREIGN KEY (dorm_id)    REFERENCES dorms(dorm_id),
  FOREIGN KEY (reviewed_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ---------- 6) STAYS : การเข้าพักจริง (หลังอนุมัติ) ----------
CREATE TABLE stays (
  stay_id     INT AUTO_INCREMENT PRIMARY KEY,
  booking_id  INT,
  student_id  INT NOT NULL,
  room_id     INT NOT NULL,
  user_id     INT,                              -- ผู้จัดห้อง
  check_in    DATE,
  check_out   DATE,
  stay_status ENUM('กำลังพัก','ย้ายออก') DEFAULT 'กำลังพัก',
  FOREIGN KEY (booking_id) REFERENCES bookings(booking_id),
  FOREIGN KEY (student_id) REFERENCES students(student_id),
  FOREIGN KEY (room_id)    REFERENCES rooms(room_id),
  FOREIGN KEY (user_id)    REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ---------- 7) PAYMENTS : การชำระเงิน (PK เดียว, stay_id เป็น FK) ----------
CREATE TABLE payments (
  payment_id     INT AUTO_INCREMENT PRIMARY KEY,
  stay_id        INT NOT NULL,
  student_id     INT NOT NULL,
  amount         FLOAT NOT NULL DEFAULT 2800,
  type           ENUM('เหมาจ่าย') DEFAULT 'เหมาจ่าย',
  method         ENUM('เงินสด','โอน') DEFAULT 'โอน',
  payment_status ENUM('ค้างชำระ','ชำระแล้ว') DEFAULT 'ค้างชำระ',
  payment_date   DATE,
  FOREIGN KEY (stay_id)    REFERENCES stays(stay_id),
  FOREIGN KEY (student_id) REFERENCES students(student_id)
) ENGINE=InnoDB;

-- ---------- 8) REPAIRS : แจ้งซ่อม ----------
CREATE TABLE repairs (
  repair_id   INT AUTO_INCREMENT PRIMARY KEY,
  student_id  INT NOT NULL,
  room_id     INT NOT NULL,
  user_id     INT,                              -- เจ้าหน้าที่ที่รับเรื่อง
  description TEXT NOT NULL,
  status      ENUM('แจ้งใหม่','กำลังดำเนินการ','เสร็จสิ้น') DEFAULT 'แจ้งใหม่',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(student_id),
  FOREIGN KEY (room_id)    REFERENCES rooms(room_id),
  FOREIGN KEY (user_id)    REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ============================================================
-- ข้อมูลตัวอย่าง (seed)
-- รหัสผ่านทดสอบ : admin123 / staff123 / student123  (เก็บเป็น bcrypt hash)
-- ============================================================

INSERT INTO users (name, email, password, role) VALUES
('ผู้ดูแลระบบ', 'admin@srru.ac.th', '$2b$12$RMm9FhLP89y6dzVdG0geP.mpAOHp1jVe2HuRPQoBsPy4gGMDrQMI2', 'Admin'),
('เจ้าหน้าที่หอพัก', 'staff@srru.ac.th', '$2b$12$i32r1BRcqSXBO7/RXrgHSuyRScN/Tb9.ibztWJLSYfksdzu4z03Ye', 'Staff');

-- หอพัก: ชาย 1 หอ (40) + หญิง 3 หอ (140) ตามเล่ม
INSERT INTO dorms (dorm_name, gender, capacity) VALUES
('หอพักชาย 1', 'M', 40),
('หอพักหญิง 1', 'F', 50),
('หอพักหญิง 2', 'F', 50),
('หอพักหญิง 3', 'F', 40);

INSERT INTO rooms (dorm_id, room_number, capacity, occupied, status) VALUES
(1, 'A101', 4, 0, 'ว่าง'),
(1, 'A102', 4, 2, 'ว่าง'),
(2, 'B201', 4, 4, 'เต็ม'),
(3, 'C301', 4, 0, 'ว่าง');

INSERT INTO students (student_code, password, name, gender, faculty, phone) VALUES
('64123456', '$2b$12$p0DdvXbe9tjde65xAqSKC.ZW/CF1e0Sa3qWyC.WDiC4dMi6pqa3rK', 'สมชาย ใจดี', 'M', 'วิทยาศาสตร์และเทคโนโลยี', '0812345678');
