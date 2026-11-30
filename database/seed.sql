-- SIFARTI sample data (fictional, for demonstration only). Import AFTER database.sql.
-- Demo password for ALL accounts: Demo@1234
USE sifarti_db;
SET NAMES utf8mb4;

INSERT INTO employees (employee_id, name, role, phone, password) VALUES
  (1, 'أحمد المدني', 'admin', '0500000001', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (2, 'سارة العتيبي', 'employee', '0500000002', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (3, 'خالد الحربي', 'employee', '0500000003', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS');

INSERT INTO users (user_id, name, nationality, phone, group_number, password) VALUES
  (1, 'محمد عبدالله', 'مصر', '0555000001', 'G-100', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (2, 'فاطمة الزهراء', 'باكستان', '0555000002', 'G-100', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (3, 'يوسف إبراهيم', 'إندونيسيا', '0555000003', NULL, '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (4, 'عائشة خان', 'الهند', '0555000004', 'G-101', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (5, 'عمر فاروق', 'بنغلاديش', '0555000005', 'G-101', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (6, 'نورة السالم', 'ماليزيا', '0555000006', NULL, '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (7, 'أحمد رضا', 'تركيا', '0555000007', 'G-102', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (8, 'مريم حسين', 'السودان', '0555000008', 'G-102', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (9, 'سليمان بخاري', 'المغرب', '0555000009', NULL, '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (10, 'زينب أحمد', 'اليمن', '0555000010', 'G-103', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (11, 'إدريس مصطفى', 'الأردن', '0555000011', 'G-103', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (12, 'خديجة علي', 'نيجيريا', '0555000012', NULL, '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (13, 'عبدالرحمن سعيد', 'مصر', '0555000013', 'G-104', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (14, 'آمنة يوسف', 'باكستان', '0555000014', 'G-104', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (15, 'بلال محمود', 'إندونيسيا', '0555000015', NULL, '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (16, 'هدى كريم', 'الهند', '0555000016', 'G-105', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (17, 'طارق منصور', 'بنغلاديش', '0555000017', 'G-105', '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS'),
  (18, 'سلمى عمر', 'ماليزيا', '0555000018', NULL, '$2y$10$M8rSbZpTbCU.uYr0XGpuv.DBwtlejRtevIkDT3bMUAx9fpR/4iEgS');

INSERT INTO hotels (hotel_id, name, location, city, stars, contact_phone) VALUES
  (1, 'فندق دار الطيبة', 'حي العوالي، المدينة المنورة', 'madinah', 4, '0148000001'),
  (2, 'فندق أنوار طيبة', 'المنطقة المركزية، المدينة المنورة', 'madinah', 5, '0148000002'),
  (3, 'فندق نخيل المدينة', 'طريق قباء، المدينة المنورة', 'madinah', 3, '0148000003'),
  (4, 'فندق ضيافة الهجرة', 'حي العزيزية، المدينة المنورة', 'madinah', 3, '0148000004'),
  (5, 'فندق برج الصفا', 'أجياد، مكة المكرمة', 'makkah', 5, '0125000005'),
  (6, 'فندق سلام مكة', 'العزيزية، مكة المكرمة', 'makkah', 4, '0125000006');

INSERT INTO rooms (room_id, hotel_id, room_type, beds, capacity, total_rooms) VALUES
  (1, 1, 'double', 2, 2, 10),
  (2, 1, 'triple', 3, 3, 20),
  (3, 1, 'quad', 4, 4, 40),
  (4, 1, 'suite', 4, 6, 8),
  (5, 2, 'single', 1, 1, 10),
  (6, 2, 'double', 2, 2, 15),
  (7, 2, 'quad', 4, 4, 40),
  (8, 2, 'suite', 4, 6, 8),
  (9, 3, 'double', 2, 2, 40),
  (10, 3, 'triple', 3, 3, 30),
  (11, 3, 'quad', 4, 4, 40),
  (12, 3, 'suite', 4, 6, 8),
  (13, 4, 'single', 1, 1, 30),
  (14, 4, 'double', 2, 2, 40),
  (15, 4, 'quad', 4, 4, 30),
  (16, 4, 'suite', 4, 6, 3),
  (17, 5, 'double', 2, 2, 10),
  (18, 5, 'triple', 3, 3, 40),
  (19, 5, 'quad', 4, 4, 10),
  (20, 5, 'suite', 4, 6, 3),
  (21, 6, 'single', 1, 1, 20),
  (22, 6, 'double', 2, 2, 10),
  (23, 6, 'quad', 4, 4, 30),
  (24, 6, 'suite', 4, 6, 3);

INSERT INTO campaigns (id, campaign_code, campaign_name, trip_type, capacity, employee_id, notes, madinah_hotel_id, makkah_hotel_id, start_date, end_date, status) VALUES
  (1, 'UMR-1448-A', 'حملة عمرة رمضان', 'umrah', 120, 2, 'برنامج عمرة مع إقامة في مكة والمدينة.', 1, 5, '2027-02-10', '2027-02-24', 'planned'),
  (2, 'VIS-1448-B', 'حملة زيارة المدينة الشتوية', 'visit', 80, 3, 'زيارة المسجد النبوي والمعالم.', 2, NULL, '2026-12-01', '2026-12-10', 'planned'),
  (3, 'UMR-1447-C', 'حملة عمرة الخريف', 'umrah', 100, 2, 'حملة جارية.', 1, 6, '2026-11-15', '2026-11-30', 'active'),
  (4, 'HAJ-1447-D', 'حملة الحج الموسعة', 'hajj', 150, 3, 'برنامج الحج الكامل.', 2, 5, '2026-05-20', '2026-06-05', 'closed');

INSERT INTO bookings (booking_id, user_id, num_people, start_date, end_date, status, employee_id, booking_type, trip_type, campaign_code, extra_services, phone, room_type, transport_type, hotel_id) VALUES
  (1, 16, 30, '2026-11-01', '2027-03-01', 'in_progress', 2, 'visit', 'group', NULL, NULL, '0555000016', 'suite', 'van', 4),
  (2, 10, 3, '2026-11-01', '2027-03-01', 'in_progress', 2, 'visit', 'individual', NULL, 'خدمة استقبال بالمطار', '0555000010', 'suite', 'car', 3),
  (3, 4, 41, '2026-11-01', '2027-03-01', 'in_progress', 2, 'hajj', 'group', 'HAJ-1447-D', 'زيارة المعالم التاريخية', '0555000004', 'suite', 'none', 3),
  (4, 5, 35, '2026-11-02', '2026-11-13', 'completed', 2, 'umrah', 'group', 'UMR-1447-C', NULL, '0555000005', 'double', 'bus', 4),
  (5, 15, 33, '2026-11-22', '2026-12-02', 'completed', 2, 'visit', 'group', 'VIS-1448-B', 'تذاكر مواصلات داخلية', '0555000015', 'suite', 'car', 3),
  (6, 9, 39, '2026-11-01', '2026-11-04', 'pending', NULL, 'hajj', 'group', 'HAJ-1447-D', 'خدمة استقبال بالمطار', '0555000009', 'quad', 'car', 3),
  (7, 17, 28, '2026-08-14', '2026-08-25', 'completed', 3, 'umrah', 'group', 'UMR-1447-C', 'وجبات إضافية', '0555000017', 'double', 'van', 4),
  (8, 14, 14, '2026-12-16', '2026-12-20', 'completed', 3, 'hajj', 'group', 'HAJ-1447-D', 'مرشد سياحي', '0555000014', 'suite', 'bus', 2),
  (9, 3, 20, '2026-01-15', '2026-01-27', 'in_progress', 3, 'umrah', 'group', 'UMR-1448-A', NULL, '0555000003', 'double', 'none', 2),
  (10, 12, 16, '2026-03-01', '2026-03-09', 'completed', 2, 'hajj', 'group', NULL, 'خدمة استقبال بالمطار', '0555000012', 'quad', 'van', 2),
  (11, 6, 2, '2026-03-19', '2026-03-26', 'in_progress', 3, 'hajj', 'individual', NULL, 'مرشد سياحي', '0555000006', 'double', 'none', 4),
  (12, 2, 4, '2026-06-21', '2026-06-29', 'cancelled', 3, 'umrah', 'individual', NULL, 'مرشد سياحي', '0555000002', 'triple', 'car', 3),
  (13, 16, 41, '2026-08-19', '2026-08-31', 'completed', 3, 'umrah', 'group', 'UMR-1448-A', NULL, '0555000016', 'quad', 'van', 2),
  (14, 8, 19, '2026-11-03', '2026-11-14', 'confirmed', 3, 'umrah', 'group', 'UMR-1447-C', NULL, '0555000008', 'double', 'bus', 1),
  (15, 5, 2, '2026-11-17', '2026-11-23', 'completed', 3, 'umrah', 'individual', NULL, 'زيارة المعالم التاريخية', '0555000005', 'quad', 'car', 4),
  (16, 3, 39, '2026-07-10', '2026-07-15', 'confirmed', 3, 'visit', 'group', 'VIS-1448-B', NULL, '0555000003', 'quad', 'bus', 4),
  (17, 15, 2, '2026-02-17', '2026-02-28', 'completed', 3, 'umrah', 'individual', NULL, 'خدمة استقبال بالمطار', '0555000015', 'double', 'car', 1),
  (18, 18, 43, '2026-11-06', '2026-11-09', 'confirmed', 2, 'umrah', 'group', 'UMR-1448-A', NULL, '0555000018', 'double', 'van', 2),
  (19, 9, 4, '2026-11-18', '2026-11-23', 'pending', NULL, 'visit', 'individual', NULL, 'مرشد سياحي', '0555000009', 'double', 'van', 2),
  (20, 12, 12, '2026-12-06', '2026-12-10', 'in_progress', 3, 'visit', 'group', NULL, 'مرشد سياحي', '0555000012', 'triple', 'van', 3),
  (21, 14, 3, '2026-05-14', '2026-05-17', 'pending', NULL, 'umrah', 'individual', NULL, NULL, '0555000014', 'double', 'van', 1),
  (22, 12, 28, '2026-06-15', '2026-06-27', 'completed', 2, 'umrah', 'group', 'UMR-1447-C', NULL, '0555000012', 'suite', 'car', 2),
  (23, 12, 4, '2026-09-22', '2026-09-29', 'confirmed', 3, 'visit', 'individual', NULL, 'تذاكر مواصلات داخلية', '0555000012', 'triple', 'van', 1),
  (24, 10, 1, '2026-07-11', '2026-07-23', 'completed', 2, 'visit', 'individual', NULL, 'مرشد سياحي', '0555000010', 'quad', 'van', 1),
  (25, 2, 4, '2026-03-17', '2026-03-25', 'in_progress', 3, 'visit', 'individual', NULL, 'خدمة استقبال بالمطار', '0555000002', 'quad', 'car', 2),
  (26, 14, 42, '2026-11-08', '2026-11-13', 'pending', NULL, 'umrah', 'group', NULL, 'مرشد سياحي', '0555000014', 'quad', 'bus', 4),
  (27, 1, 1, '2026-05-18', '2026-05-28', 'confirmed', 3, 'visit', 'individual', NULL, 'تذاكر مواصلات داخلية', '0555000001', 'suite', 'none', 2),
  (28, 17, 23, '2026-12-11', '2026-12-14', 'completed', 3, 'umrah', 'group', NULL, NULL, '0555000017', 'double', 'bus', 4),
  (29, 12, 30, '2026-04-18', '2026-04-25', 'confirmed', 3, 'umrah', 'group', 'UMR-1447-C', 'وجبات إضافية', '0555000012', 'suite', 'car', 4),
  (30, 14, 2, '2026-03-16', '2026-03-19', 'cancelled', 3, 'hajj', 'individual', NULL, 'وجبات إضافية', '0555000014', 'triple', 'car', 1);

INSERT INTO rooms_booking (room_booking_id, booking_id, room_id, rooms_count, start_date, end_date) VALUES
  (1, 1, 16, 2, '2026-11-01', '2027-03-01'),
  (2, 2, 12, 1, '2026-11-01', '2027-03-01'),
  (3, 3, 12, 2, '2026-11-01', '2027-03-01'),
  (4, 4, 14, 3, '2026-11-02', '2026-11-13'),
  (5, 5, 12, 3, '2026-11-22', '2026-12-02'),
  (6, 7, 14, 3, '2026-08-14', '2026-08-25'),
  (7, 8, 8, 3, '2026-12-16', '2026-12-20'),
  (8, 9, 6, 3, '2026-01-15', '2026-01-27'),
  (9, 10, 7, 3, '2026-03-01', '2026-03-09'),
  (10, 11, 14, 1, '2026-03-19', '2026-03-26'),
  (11, 13, 7, 3, '2026-08-19', '2026-08-31'),
  (12, 14, 1, 3, '2026-11-03', '2026-11-14'),
  (13, 15, 15, 1, '2026-11-17', '2026-11-23'),
  (14, 16, 15, 3, '2026-07-10', '2026-07-15'),
  (15, 17, 1, 1, '2026-02-17', '2026-02-28'),
  (16, 18, 6, 3, '2026-11-06', '2026-11-09'),
  (17, 20, 10, 3, '2026-12-06', '2026-12-10'),
  (18, 22, 8, 3, '2026-06-15', '2026-06-27'),
  (19, 23, 2, 2, '2026-09-22', '2026-09-29'),
  (20, 24, 3, 1, '2026-07-11', '2026-07-23'),
  (21, 25, 7, 1, '2026-03-17', '2026-03-25'),
  (22, 27, 8, 1, '2026-05-18', '2026-05-28'),
  (23, 28, 14, 3, '2026-12-11', '2026-12-14'),
  (24, 29, 16, 3, '2026-04-18', '2026-04-25');

INSERT INTO transport (transport_id, type, name, capacity, total_count, available_count) VALUES
  (1, 'bus', 'حافلة سياحية VIP', 49, 12, 11),
  (2, 'bus', 'حافلة متوسطة', 30, 8, 7),
  (3, 'van', 'فان عائلي', 12, 10, 6),
  (4, 'car', 'سيارة سيدان', 4, 15, 12);

INSERT INTO transport_assignments (assignment_id, booking_id, transport_id, vehicles_count, assigned_by) VALUES
  (1, 1, 3, 1, 2),
  (2, 2, 4, 1, 2),
  (3, 14, 1, 1, 3),
  (4, 16, 2, 1, 3),
  (5, 18, 3, 1, 2),
  (6, 20, 3, 1, 3),
  (7, 23, 3, 1, 3),
  (8, 25, 4, 1, 3),
  (9, 29, 4, 1, 3);

INSERT INTO complaints (complaint_id, user_id, booking_id, complaint_type, notes, status, admin_response, handled_by) VALUES
  (1, 4, 3, 'accommodation', 'الغرفة لم تكن جاهزة عند الوصول وتأخر التسليم ساعتين.', 'new', NULL, NULL),
  (2, 15, 5, 'transport', 'تأخرت الحافلة عن موعد الانطلاق إلى المسجد النبوي.', 'in_review', NULL, 2),
  (3, 14, 8, 'service', 'لم يتم الرد على استفساري حول جدول الزيارة.', 'resolved', 'تم التواصل مع العميل وتزويده بالجدول.', 2),
  (4, 10, 2, 'staff', 'أشكر الموظفة على التعاون، ونأمل تحسين وقت الاستجابة.', 'resolved', 'شكراً لك، تم رفع الملاحظة للإدارة.', 2),
  (5, 6, 11, 'accommodation', 'مكيف الغرفة لا يعمل بشكل جيد.', 'new', NULL, NULL),
  (6, 8, 14, 'transport', 'طلب تغيير نوع المركبة بعد بدء الرحلة.', 'rejected', 'لا يمكن تغيير المركبة بعد بدء الرحلة.', 2),
  (7, 9, 6, 'other', 'أرغب في تعديل أسماء المرافقين في الحجز.', 'in_review', NULL, 2),
  (8, 15, 17, 'service', 'وجبات الإفطار تنقصها خيارات متنوعة.', 'new', NULL, NULL);
