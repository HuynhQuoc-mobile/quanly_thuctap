-- ============================================================
-- CƠ SỞ DỮ LIỆU: quanlythuctap_db
-- ĐỀ TÀI: HỆ THỐNG QUẢN LÝ THỰC TẬP VÀ KẾT NỐI DOANH NGHIỆP
-- ĐƠN VỊ: TRƯỜNG ĐẠI HỌC QUY NHƠN - KHOA CÔNG NGHỆ THÔNG TIN
-- NHÓM THỰC HIỆN: NHÓM 1 (GVHD: ThS. Đinh Thị Mỹ Cảnh)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `quanlythuctap_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `quanlythuctap_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `evaluations`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `diaries`;
DROP TABLE IF EXISTS `internships`;
DROP TABLE IF EXISTS `internship_registrations`;
DROP TABLE IF EXISTS `interviews`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `semesters`;
DROP TABLE IF EXISTS `lecturers`;
DROP TABLE IF EXISTS `companies`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. BẢNG USERS (Tài khoản người dùng chung cho 4 vai trò)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'company', 'lecturer', 'student') NOT NULL,
  `status` ENUM('active', 'pending', 'locked') DEFAULT 'active',
  `avatar` VARCHAR(255) DEFAULT 'assets/images/default-avatar.png',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. BẢNG STUDENTS (Hồ sơ sinh viên)
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `student_code` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Mã số sinh viên (MSSV)',
  `full_name` VARCHAR(100) NOT NULL,
  `class` VARCHAR(50) DEFAULT 'K47 CNTT',
  `major` VARCHAR(100) DEFAULT 'Công nghệ Thông tin',
  `phone` VARCHAR(20) DEFAULT NULL,
  `cv_path` VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. BẢNG COMPANIES (Hồ sơ doanh nghiệp)
CREATE TABLE `companies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `tax_code` VARCHAR(50) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `website` VARCHAR(100) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `logo` VARCHAR(255) DEFAULT 'assets/images/default-company.png',
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. BẢNG LECTURERS (Hồ sơ giảng viên)
CREATE TABLE `lecturers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `lecturer_code` VARCHAR(30) NOT NULL UNIQUE COMMENT 'Mã giảng viên',
  `full_name` VARCHAR(100) NOT NULL,
  `department` VARCHAR(100) DEFAULT 'Khoa Công nghệ Thông tin',
  `email` VARCHAR(100) NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. BẢNG SEMESTERS (Đợt thực tập theo học kỳ)
CREATE TABLE `semesters` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL COMMENT 'Ví dụ: Học kỳ 1 (2026-2027)',
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('upcoming', 'open', 'closed') DEFAULT 'open'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. BẢNG JOBS (Tin tuyển dụng thực tập)
CREATE TABLE `jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT NOT NULL,
  `semester_id` INT DEFAULT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `requirements` TEXT NOT NULL,
  `slots` INT DEFAULT 1 COMMENT 'Số lượng tuyển',
  `deadline` DATE NOT NULL,
  `status` ENUM('draft', 'pending', 'approved', 'rejected', 'closed') DEFAULT 'approved',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`semester_id`) REFERENCES `semesters`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. BẢNG APPLICATIONS (Hồ sơ ứng tuyển của sinh viên)
CREATE TABLE `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `cv_path` VARCHAR(255) DEFAULT NULL,
  `cover_letter` TEXT DEFAULT NULL,
  `status` ENUM('Đã nộp', 'Đang xem xét', 'Hẹn phỏng vấn', 'Trúng tuyển', 'Từ chối', 'Đã hủy') DEFAULT 'Đã nộp',
  `applied_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_app` (`job_id`, `student_id`),
  FOREIGN KEY (`job_id`) REFERENCES `jobs`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. BẢNG INTERVIEWS (Lịch và kết quả phỏng vấn)
CREATE TABLE `interviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL UNIQUE,
  `interview_time` DATETIME NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `mode` ENUM('Trực tiếp', 'Trực tuyến Google Meet / Zoom') DEFAULT 'Trực tiếp',
  `result` ENUM('Chờ phỏng vấn', 'Đạt', 'Không đạt') DEFAULT 'Chờ phỏng vấn',
  `note` TEXT DEFAULT NULL,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. BẢNG INTERNSHIP_REGISTRATIONS (Đăng ký nơi thực tập của sinh viên)
CREATE TABLE `internship_registrations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `semester_id` INT NOT NULL,
  `company_id` INT NOT NULL,
  `position` VARCHAR(150) NOT NULL,
  `confirmation_file` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Chờ duyệt', 'Đã duyệt', 'Từ chối') DEFAULT 'Chờ duyệt',
  `approved_by` INT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`semester_id`) REFERENCES `semesters`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. BẢNG INTERNSHIPS (Quá trình thực tập & phân công giảng viên)
CREATE TABLE `internships` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `registration_id` INT NOT NULL UNIQUE,
  `lecturer_id` INT NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('Đang thực tập', 'Tạm dừng', 'Hoàn thành', 'Hủy') DEFAULT 'Đang thực tập',
  FOREIGN KEY (`registration_id`) REFERENCES `internship_registrations`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. BẢNG DIARIES (Nhật ký thực tập theo tuần)
CREATE TABLE `diaries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `internship_id` INT NOT NULL,
  `week_no` INT NOT NULL,
  `content` TEXT NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Chờ nhận xét', 'Đã duyệt', 'Yêu cầu bổ sung') DEFAULT 'Chờ nhận xét',
  `feedback` TEXT DEFAULT NULL,
  `submitted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`internship_id`) REFERENCES `internships`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. BẢNG REPORTS (Báo cáo tiến độ và báo cáo cuối kỳ)
CREATE TABLE `reports` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `internship_id` INT NOT NULL,
  `type` ENUM('progress', 'final') NOT NULL COMMENT 'Báo cáo tiến độ hoặc cuối kỳ',
  `title` VARCHAR(200) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  `submitted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`internship_id`) REFERENCES `internships`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. BẢNG EVALUATIONS (Đánh giá và điểm tổng kết)
CREATE TABLE `evaluations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `internship_id` INT NOT NULL UNIQUE,
  `company_score` DECIMAL(4,2) DEFAULT NULL COMMENT 'Điểm doanh nghiệp (thang 10)',
  `company_comment` TEXT DEFAULT NULL,
  `lecturer_score` DECIMAL(4,2) DEFAULT NULL COMMENT 'Điểm giảng viên (thang 10)',
  `lecturer_comment` TEXT DEFAULT NULL,
  `final_score` DECIMAL(4,2) DEFAULT NULL COMMENT 'Điểm tổng kết (ví dụ 40% DN + 60% GV)',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`internship_id`) REFERENCES `internships`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. BẢNG NOTIFICATIONS (Thông báo hệ thống)
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. BẢNG PASSWORD_RESETS (Đặt lại mật khẩu)
CREATE TABLE `password_resets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expired_at` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- DỮ LIỆU MẪU ĐỂ TEST NGAY (MẬT KHẨU MẶC ĐỊNH LÀ: 123456)
-- Mã băm mật khẩu bcrypt của '123456':
-- $2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO
-- ============================================================

-- 1. Tài khoản users
INSERT INTO `users` (`id`, `email`, `password`, `role`, `status`) VALUES
(1, 'admin@qnu.edu.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'admin', 'active'),
(2, 'gv_canh@qnu.edu.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'lecturer', 'active'),
(3, 'tuyendung@fpt.com', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(4, 'tuyendung@viettel.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(5, 'quoc.hk@student.qnu.edu.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'student', 'active'),
(6, 'nhat.nd@student.qnu.edu.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'student', 'active'),
(7, 'tan.nt@student.qnu.edu.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'student', 'active'),
(8, 'tuyendung@tmasolutions.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(9, 'tuyendung@vnpt.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(10, 'careers@kms-technology.com', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(11, 'recruitment@vng.com.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(12, 'hr@misa.com.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(13, 'talent@nashtechglobal.com', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(14, 'tuyendung@cmctelecom.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(15, 'techcareers@techcombank.com.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active'),
(16, 'tuyendung@fpt.vn', '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO', 'company', 'active');

-- 2. Hồ sơ sinh viên (3 thành viên Nhóm 1)
INSERT INTO `students` (`id`, `user_id`, `student_code`, `full_name`, `class`, `major`, `phone`) VALUES
(1, 5, '4751050256', 'Huỳnh Kiến Quốc (Nhóm trưởng)', 'K47 CNTT', 'Công nghệ Thông tin', '0901234561'),
(2, 6, '4751050218', 'Nguyễn Đại Nhật', 'K47 CNTT', 'Công nghệ Thông tin', '0901234562'),
(3, 7, '4751050276', 'Nguyễn Thanh Tân', 'K47 CNTT', 'Công nghệ Thông tin', '0901234563');

-- 3. Hồ sơ doanh nghiệp
INSERT INTO `companies` (`id`, `user_id`, `name`, `tax_code`, `address`, `website`, `description`, `status`) VALUES
(1, 3, 'FPT Software Quy Nhơn', '0101778162', 'Khu đô thị An Phú Thịnh, TP. Quy Nhơn, Bình Định', 'https://fptsoftware.com', 'Trung tâm trí tuệ nhân tạo và chuyển đổi số hàng đầu khu vực miền Trung.', 'approved'),
(2, 4, 'Tập đoàn Công nghiệp - Viễn thông Quân đội (Viettel)', '0100109106', 'Số 01 Trần Hữu Dực, Mỹ Đình, Nam Từ Liêm, Hà Nội', 'https://viettel.com.vn', 'Tập đoàn viễn thông và công nghệ số hàng đầu Việt Nam.', 'approved'),
(3, 8, 'TMA Solutions Bình Định (TMA Innovation Park)', '0302324156', 'Công viên Sáng tạo TMA, Thung lũng Quy Hòa, TP. Quy Nhơn, Bình Định', 'https://tmasolutions.vn', 'Một trong những tập đoàn công nghệ phần mềm hàng đầu Việt Nam. Công viên Sáng tạo TMA tại Quy Nhơn là trung tâm nghiên cứu AI, IoT và Khoa học dữ liệu trọng điểm miền Trung.', 'approved'),
(4, 9, 'Viễn thông Bình Định - Tập đoàn VNPT', '0100684378', 'Số 01 Nguyễn Tất Thành, TP. Quy Nhơn, Tỉnh Bình Định', 'https://vnpt.com.vn', 'Tập đoàn Bưu chính Viễn thông Việt Nam chi nhánh Bình Định, đơn vị chủ lực triển khai các giải pháp Chính phủ số, Y tế số, Giáo dục thông minh cho địa phương.', 'approved'),
(5, 10, 'KMS Technology Vietnam', '0309101234', '28 Trường Sơn, Phường 2, Quận Tân Bình, TP. Hồ Chí Minh', 'https://kms-technology.com', 'Công ty dịch vụ phần mềm quốc tế hàng đầu với hơn 15 năm kinh nghiệm, chuyên cung cấp dịch vụ kỹ thuật phần mềm chất lượng cao cho khách hàng Hoa Kỳ.', 'approved'),
(6, 11, 'Công ty Cổ phần VNG (VNG Corporation)', '0303579486', 'VNG Campus, Đường số 13, KCX Tân Thuận, Quận 7, TP. Hồ Chí Minh', 'https://vng.com.vn', 'Kỳ lân công nghệ đầu tiên của Việt Nam với các sản phẩm quốc dân như Zalo, Zing MP3, ZaloPay và hàng loạt tựa game phát hành toàn cầu.', 'approved'),
(7, 12, 'Công ty Cổ phần MISA (MISA JSC)', '0101243150', 'Tòa nhà MISA, Công viên phần mềm Quang Trung, Quận 12, TP. Hồ Chí Minh', 'https://misa.vn', 'Doanh nghiệp CNTT hàng đầu Việt Nam cung cấp nền tảng kế toán tài chính, hóa đơn điện tử và phần mềm quản trị doanh nghiệp SME cho hàng trăm nghìn khách hàng.', 'approved'),
(8, 13, 'NashTech Vietnam (Harvey Nash Group)', '0302196658', 'Tòa nhà E-Town, 364 Cộng Hòa, Quận Tân Bình, TP. Hồ Chí Minh', 'https://nashtechglobal.com', 'Tập đoàn công nghệ toàn cầu có trụ sở chính tại Vương Quốc Anh, chuyên gia trong lĩnh vực chuyển đổi số, phát triển phần mềm và dịch vụ đám mây cho thị trường Châu Âu.', 'approved'),
(9, 14, 'Tập đoàn Công nghệ CMC (CMC Telecom)', '0102900741', 'Tòa nhà CMC, Phố Duy Tân, Dịch Vọng Hậu, Quận Cầu Giấy, Hà Nội', 'https://cmctelecom.vn', 'Tập đoàn công nghệ thông tin - viễn thông hàng đầu Việt Nam, sở hữu hệ thống Trung tâm Dữ liệu chuẩn quốc tế Tier III và nền tảng hạ tầng số vững mạnh.', 'approved'),
(10, 15, 'Techcombank Digital (Ngân hàng TMCP Kỹ Thương Việt Nam)', '0100230800', '6 Quang Trung, Phường Trần Hưng Đạo, Quận Hoàn Kiếm, Hà Nội', 'https://techcombank.com', 'Trung tâm Công nghệ Ngân hàng Số tiên phong kiến tạo trải nghiệm tài chính vượt trội, ứng dụng Big Data, Microservices và bảo mật tiêu chuẩn quốc tế.', 'approved'),
(11, 16, 'Công ty Cổ phần Viễn thông FPT (FPT Telecom Quy Nhơn)', '0101778163', '94 Phạm Hùng, Phường Lê Hồng Phong, TP. Quy Nhơn, Tỉnh Bình Định', 'https://fpt.vn', 'Chi nhánh FPT Telecom tại Bình Định, cung cấp hạ tầng Internet cáp quang tốc độ cao, hệ sinh thái Smart Home, truyền hình tương tác FPT Play và bảo mật mạng.', 'approved');

-- 4. Hồ sơ giảng viên (GVHD ThS. Đinh Thị Mỹ Cảnh)
INSERT INTO `lecturers` (`id`, `user_id`, `lecturer_code`, `full_name`, `department`, `email`) VALUES
(1, 2, 'GV_CNTT01', 'ThS. Đinh Thị Mỹ Cảnh', 'Khoa Công nghệ Thông tin - ĐH Quy Nhơn', 'gv_canh@qnu.edu.vn');

-- 5. Đợt thực tập
INSERT INTO `semesters` (`id`, `name`, `start_date`, `end_date`, `status`) VALUES
(1, 'Học kỳ 1 (2026 - 2027)', '2026-09-01', '2026-12-31', 'open');

-- 6. Tin tuyển dụng
INSERT INTO `jobs` (`id`, `company_id`, `semester_id`, `title`, `description`, `requirements`, `slots`, `deadline`, `status`) VALUES
(1, 1, 1, 'Thực tập sinh Lập trình Web Fullstack (PHP / MySQL / VueJS)', 'Tham gia phát triển hệ thống quản lý và ứng dụng web doanh nghiệp. Viết API chuẩn RESTful và xử lý nghiệp vụ cơ sở dữ liệu.', 'Sinh viên năm 3, năm 4 chuyên ngành CNTT. Có kiến thức về PHP, MySQL, HTML/CSS/JS. Nắm tư duy OOP và MVC.', 5, '2026-12-15', 'approved'),
(2, 1, 1, 'Thực tập sinh Kiểm thử Phần mềm (Tester / QA)', 'Xây dựng test case, thực hiện manual testing và automation testing cơ bản. Báo cáo lỗi trên Jira.', 'Cẩn thận, logic tốt. Đã học qua môn Kiểm thử phần mềm. Ưu tiên có chứng chỉ ISTQB cơ bản.', 3, '2026-12-28', 'approved'),
(3, 2, 1, 'Thực tập sinh An toàn Thông tin & Quản trị Mạng', 'Vận hành giám sát hệ thống mạng, phân tích log an ninh, cấu hình thiết bị Switch, Router Cisco.', 'Sinh viên chuyên ngành Mạng máy tính & Truyền thông hoặc ATTT. Hiểu biết giao thức mạng TCP/IP.', 2, '2026-12-20', 'approved'),
(4, 3, 1, 'Thực tập sinh Trí tuệ Nhân tạo & Khoa học Dữ liệu (AI / Data Science)', 'Tham gia nghiên cứu và phát triển các mô hình Computer Vision và NLP phục vụ phân tích dữ liệu thực tế. Xây dựng pipeline xử lý dữ liệu và huấn luyện mô hình học máy.', 'Sinh viên năm 3, năm 4 chuyên ngành CNTT/Khoa học dữ liệu. Thành thạo Python, hiểu các thư viện PyTorch/TensorFlow, OpenCV, Pandas.', 5, '2026-12-25', 'approved'),
(5, 3, 1, 'Thực tập sinh Lập trình Nhúng & IoT (Embedded / C / C++)', 'Phát triển phần mềm firmware cho các thiết bị IoT thông minh, giao tiếp UART, I2C, SPI. Tích hợp cảm biến và truyền dữ liệu lên nền tảng đám mây.', 'Sinh viên chuyên ngành CNTT, Kỹ thuật Máy tính hoặc Điện tử. Nắm chắc ngôn ngữ C/C++, tư duy lập trình phần cứng và giao thức mạng không dây.', 3, '2026-12-20', 'approved'),
(6, 4, 1, 'Thực tập sinh Triển khai Phần mềm & Giải pháp Số', 'Hỗ trợ cấu hình, triển khai và kiểm thử các giải pháp phần mềm quản lý công vụ, y tế, giáo dục cho các đơn vị hành chính và doanh nghiệp tại Bình Định.', 'Nắm vững kiến thức hệ thống cơ sở dữ liệu SQL Server/MySQL, kỹ năng giao tiếp tốt, cẩn thận và có tinh thần trách nhiệm cao.', 4, '2026-12-30', 'approved'),
(7, 5, 1, 'Thực tập sinh Lập trình Frontend (ReactJS / TypeScript)', 'Xây dựng giao diện ứng dụng web Single Page Application hiện đại với ReactJS, Next.js và TailwindCSS. Tối ưu trải nghiệm người dùng và hiệu năng tải trang.', 'Nắm chắc kiến thức HTML5, CSS3, JavaScript ES6+. Có sản phẩm mẫu hoặc hiểu biết về React Hook, Redux/Zustand, RESTful API.', 4, '2026-12-18', 'approved'),
(8, 6, 1, 'Thực tập sinh Kỹ sư Backend (Golang / Node.js / Distributed Systems)', 'Tham gia thiết kế và bảo trì hệ thống chịu tải cao (High Concurrency) phục vụ hàng triệu người dùng hàng ngày. Xử lý kiến trúc Microservices và cơ sở dữ liệu phân tán.', 'Tư duy thuật toán và cấu trúc dữ liệu xuất sắc. Có kinh nghiệm với Golang hoặc Node.js, hiểu biết về Redis, Kafka, Docker.', 6, '2026-12-28', 'approved'),
(9, 7, 1, 'Thực tập sinh Lập trình .NET Core / C# Backend', 'Phát triển các module nghiệp vụ tài chính - hóa đơn trên nền tảng .NET Core và SQL Server. Viết Unit Test và tối ưu câu truy vấn cơ sở dữ liệu lớn.', 'Nắm vững kiến thức C#, .NET Core, LINQ, Entity Framework. Tư duy hướng đối tượng OOP và thiết kế cơ sở dữ liệu quan hệ tốt.', 5, '2026-12-22', 'approved'),
(10, 8, 1, 'Thực tập sinh Kỹ sư Điện toán Đám mây & DevOps (AWS / Docker)', 'Tìm hiểu và thiết lập đường ống CI/CD tự động (GitLab CI, GitHub Actions), triển khai ứng dụng dạng container trên nền tảng đám mây AWS / Azure.', 'Có kiến thức về hệ điều hành Linux, mạng máy tính, Git và cơ bản về Docker. Khả năng đọc hiểu tài liệu tiếng Anh tốt.', 3, '2026-12-31', 'approved'),
(11, 9, 1, 'Thực tập sinh Quản trị Hệ thống & Hạ tầng Mạng (System Admin)', 'Tham gia quản trị, giám sát và vận hành máy chủ Linux/Windows, giải pháp ảo hóa VMware, Proxmox và hệ thống lưu trữ SAN/NAS.', 'Đam mê hạ tầng phần cứng, mạng và hệ thống. Ưu tiên sinh viên chuyên ngành Mạng máy tính & Truyền thông hoặc ATTT.', 3, '2026-12-15', 'approved'),
(12, 10, 1, 'Thực tập sinh Lập trình Di động Flutter / Native Mobile', 'Tham gia xây dựng các tính năng mới trên ứng dụng Mobile Banking hàng đầu, tích hợp API thanh toán, xác thực sinh trắc học và tối ưu giao diện.', 'Nắm vững kiến thức lập trình di động với Flutter (Dart) hoặc Kotlin/Swift. Hiểu biết về State Management (Bloc, Provider) và REST API.', 4, '2026-12-25', 'approved'),
(13, 11, 1, 'Thực tập sinh Phân tích Dữ liệu Kinh doanh (Data Analyst - SQL / PowerBI)', 'Thu thập, xử lý và làm sạch dữ liệu người dùng dịch vụ viễn thông. Xây dựng các báo cáo Dashboard trực quan trên Power BI phục vụ phân tích thị trường.', 'Thành thạo ngôn ngữ truy vấn SQL, có kỹ năng trực quan hóa dữ liệu với Power BI hoặc Tableau. Tư duy phân tích logic và nhạy bén với số liệu.', 4, '2026-12-20', 'approved');

-- 7. Ứng tuyển mẫu
INSERT INTO `applications` (`id`, `job_id`, `student_id`, `cover_letter`, `status`) VALUES
(1, 1, 1, 'Em mong muốn được thực tập tại FPT Software Quy Nhơn để rèn luyện kỹ năng thực tế với PHP và MVC.', 'Trúng tuyển'),
(2, 2, 2, 'Em muốn ứng tuyển vị trí kiểm thử phần mềm để phát triển kỹ năng QA.', 'Đang xem xét');

-- 8. Lịch phỏng vấn mẫu
INSERT INTO `interviews` (`id`, `application_id`, `interview_time`, `location`, `mode`, `result`, `note`) VALUES
(1, 1, '2026-10-15 09:00:00', 'Văn phòng FPT Software Quy Nhơn - Phòng Phỏng Vấn 2', 'Trực tiếp', 'Đạt', 'Ứng viên có kiến thức nền tảng tốt, giao tiếp tự tin.');

-- 9. Đăng ký nơi thực tập
INSERT INTO `internship_registrations` (`id`, `student_id`, `semester_id`, `company_id`, `position`, `status`, `approved_by`) VALUES
(1, 1, 1, 1, 'Thực tập sinh Lập trình Web Fullstack', 'Đã duyệt', 2);

-- 10. Quá trình thực tập
INSERT INTO `internships` (`id`, `registration_id`, `lecturer_id`, `start_date`, `end_date`, `status`) VALUES
(1, 1, 1, '2026-10-20', '2026-12-30', 'Đang thực tập');

-- 11. Nhật ký thực tập tuần mẫu
INSERT INTO `diaries` (`id`, `internship_id`, `week_no`, `content`, `status`, `feedback`) VALUES
(1, 1, 1, 'Tuần 1: Làm quen với quy trình làm việc tại công ty, cài đặt môi trường dự án XAMPP và làm quen với Git / Jira.', 'Đã duyệt', 'Sinh viên thực hiện tốt, tiếp tục phát huy!');

-- 12. Báo cáo thực tập mẫu
INSERT INTO `reports` (`id`, `internship_id`, `type`, `title`, `file_path`, `status`) VALUES
(1, 1, 'progress', 'Báo cáo tiến độ giữa kỳ - Xây dựng module đăng ký thực tập', 'uploads/reports/sample_report.pdf', 'approved');

-- 13. Đánh giá và chấm điểm mẫu
INSERT INTO `evaluations` (`id`, `internship_id`, `company_score`, `company_comment`, `lecturer_score`, `lecturer_comment`, `final_score`) VALUES
(1, 1, 9.0, 'Sinh viên tiếp thu nhanh, kỷ luật tốt, hoàn thành đúng hạn các task được giao.', 9.5, 'Nhật ký viết chi tiết, có minh chứng rõ ràng, tiến độ đảm bảo.', 9.3);

-- 14. Thông báo mẫu (Hiển thị chuông thông báo)
INSERT INTO `notifications` (`user_id`, `title`, `content`, `is_read`) VALUES
(5, 'Chúc mừng trúng tuyển phỏng vấn!', 'FPT Software Quy Nhơn đã phê duyệt hồ sơ và tiếp nhận bạn vào vị trí Thực tập sinh Lập trình Web.', 0),
(5, 'GVHD đã nhận xét nhật ký Tuần 1', 'ThS. Đinh Thị Mỹ Cảnh vừa duyệt nhật ký Tuần 1: "Sinh viên thực hiện tốt, tiếp tục phát huy!"', 1);


