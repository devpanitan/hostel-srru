-- ============================================================
-- demo_data.sql : ข้อมูลตัวอย่างสำหรับเดโม่/ถ่าย screenshot
-- วิธีใช้: import database.sql ก่อน แล้วค่อย import ไฟล์นี้ตามใน phpMyAdmin
-- (รหัสผ่านนักศึกษาที่เพิ่ม = student123 เหมือนกันทุกคน)
-- ============================================================
USE hostel_srru;

-- 1) นักศึกษาตัวอย่างเพิ่ม
INSERT INTO students (student_code, password, name, gender, faculty, phone) VALUES
('64123457', '$2b$12$p0DdvXbe9tjde65xAqSKC.ZW/CF1e0Sa3qWyC.WDiC4dMi6pqa3rK', 'อาทิตย์ แสงทอง', 'M', 'วิทยาศาสตร์และเทคโนโลยี', '0890000002'),
('64123458', '$2b$12$p0DdvXbe9tjde65xAqSKC.ZW/CF1e0Sa3qWyC.WDiC4dMi6pqa3rK', 'ภานุพงศ์ มั่นคง', 'M', 'วิศวกรรมศาสตร์', '0890000003'),
('65123001', '$2b$12$p0DdvXbe9tjde65xAqSKC.ZW/CF1e0Sa3qWyC.WDiC4dMi6pqa3rK', 'ศิริพร ดอกไม้', 'F', 'มนุษยศาสตร์และสังคมศาสตร์', '0890000004');

-- 2) คำขอจองที่อนุมัติแล้ว (ชาย 3 คน → หอชาย 1) + คำขอที่ยังรออนุมัติ 1 รายการ
INSERT INTO bookings (student_id, dorm_id, status, reviewed_by) VALUES
((SELECT student_id FROM students WHERE student_code='64123456'), 1, 'อนุมัติ', 1),
((SELECT student_id FROM students WHERE student_code='64123457'), 1, 'อนุมัติ', 1),
((SELECT student_id FROM students WHERE student_code='64123458'), 1, 'อนุมัติ', 1);
INSERT INTO bookings (student_id, dorm_id, status) VALUES
((SELECT student_id FROM students WHERE student_code='65123001'), 2, 'รออนุมัติ');

-- 3) บันทึกการเข้าพักจริง 3 คน ในห้อง A101
INSERT INTO stays (student_id, room_id, user_id, check_in, stay_status)
SELECT s.student_id, (SELECT room_id FROM rooms WHERE room_number='A101'), 1, CURDATE(), 'กำลังพัก'
FROM students s WHERE s.student_code IN ('64123456','64123457','64123458');
UPDATE rooms SET occupied=3, status='ว่าง' WHERE room_number='A101';

-- 4) ออกบิลค่าหอ (สมชายชำระแล้ว, อีก 2 คนค้างชำระ)
INSERT INTO payments (stay_id, student_id, amount, type, method, payment_status, payment_date)
SELECT st.stay_id, st.student_id, 2800, 'เหมาจ่าย', 'โอน',
       CASE WHEN s.student_code='64123456' THEN 'ชำระแล้ว' ELSE 'ค้างชำระ' END,
       CASE WHEN s.student_code='64123456' THEN CURDATE() ELSE NULL END
FROM stays st JOIN students s ON s.student_id = st.student_id
WHERE s.student_code IN ('64123456','64123457','64123458');

-- 5) รายการแจ้งซ่อม (สถานะหลากหลาย)
INSERT INTO repairs (student_id, room_id, description, status, user_id) VALUES
((SELECT student_id FROM students WHERE student_code='64123456'), (SELECT room_id FROM rooms WHERE room_number='A101'), 'หลอดไฟห้องน้ำเสีย เปิดไม่ติด', 'แจ้งใหม่', NULL),
((SELECT student_id FROM students WHERE student_code='64123457'), (SELECT room_id FROM rooms WHERE room_number='A101'), 'ก๊อกน้ำอ่างล้างหน้ารั่วซึม', 'กำลังดำเนินการ', 2),
((SELECT student_id FROM students WHERE student_code='64123458'), (SELECT room_id FROM rooms WHERE room_number='A101'), 'พัดลมเพดานมีเสียงดังผิดปกติ', 'เสร็จสิ้น', 2);
