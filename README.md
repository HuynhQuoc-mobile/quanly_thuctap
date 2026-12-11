# HỆ THỐNG QUẢN LÝ THỰC TẬP VÀ KẾT NỐI DOANH NGHIỆP (QNU - INTERNSHIP)

> **Học phần:** Thực hành làm việc nhóm (THLVN28)  
> **Đơn vị:** Khoa Công nghệ Thông tin – Trường Đại học Quy Nhơn  
> **Giảng viên hướng dẫn:** ThS. Đinh Thị Mỹ Cảnh  
> **Nhóm thực hiện:** Nhóm 1  

---

## 👥 THÀNH VIÊN NHÓM THỰC HIỆN

| STT | Họ và tên | Mã sinh viên (MSSV) | Vai trò | Nhiệm vụ chính |
|:---:|:---|:---:|:---:|:---|
| 1 | **Huỳnh Kiến Quốc** | `4751050256` | **Nhóm trưởng** | Quản lý dự án, thiết kế CSDL, phân hệ Sinh viên & Doanh nghiệp |
| 2 | **Nguyễn Đại Nhật** | `4751050218` | Thành viên | Phân hệ Giảng viên, kiểm thử chức năng (Test cases), thiết kế Wireframe |
| 3 | **Nguyễn Thanh Tân** | `4751050276` | Thành viên | Phân hệ Quản trị viên (Admin), giao diện Responsive & Dark/Light mode |

---

## 📖 GIỚI THIỆU DỰ ÁN

Dự án nhằm giải quyết bài toán số hóa toàn diện quy trình thực tập tốt nghiệp và kết nối việc làm giữa sinh viên Khoa CNTT – ĐH Quy Nhơn với các doanh nghiệp công nghệ (FPT Software, Viettel, VNPT...):
- **Loại bỏ hồ sơ giấy và bảng tính Excel rời rạc**: Mọi thông tin ứng tuyển, lịch phỏng vấn, nhật ký và chấm điểm đều lưu trữ tập trung.
- **Quy trình 7 bước khép kín**: Từ công bố đợt thực tập -> Đăng & duyệt tin tuyển dụng -> Nộp CV trực tuyến -> Phỏng vấn -> Đăng ký nơi thực tập & gán GVHD -> Nhật ký tuần 8 tuần -> Chấm điểm tổng kết tốt nghiệp.
- **Phân quyền 4 vai trò rõ ràng**: Sinh viên, Doanh nghiệp, Giảng viên hướng dẫn, Quản trị viên nhà trường.

---

## 🛠️ CÔNG NGHỆ SỬ DỤNG (TECH STACK)

- **Ngôn ngữ Backend:** PHP 8.x (Kiến trúc MVC, xử lý dữ liệu qua PDO an toàn)
- **Cơ sở dữ liệu:** MySQL 8.0 (15 bảng chuẩn hóa 3NF, hỗ trợ UTF-8mb4)
- **Frontend & Giao diện:** HTML5, CSS3, JavaScript (ES6)
- **UI Frameworks:** Bootstrap 5.3, FontAwesome 6.5, Google Fonts Inter
- **Biểu đồ thống kê:** Chart.js 4.4 (Doughnut Chart, Bar Chart)
- **Môi trường triển khai:** Apache / MySQL trên XAMPP Server
- **Quản lý mã nguồn:** Git & GitHub

---

## 📂 CẤU TRÚC THƯ MỤC DỰ ÁN

```text
quanly_thuctap/
├── admin/                      # Phân hệ Quản trị viên nhà trường
│   ├── dashboard.php           # Bảng điều khiển & thống kê tổng quan
│   ├── manage_jobs.php         # Kiểm duyệt tin tuyển dụng của doanh nghiệp
│   ├── manage_semesters.php    # Quản lý đợt thực tập & phân công GVHD
│   ├── manage_users.php        # Quản lý tài khoản (khóa, mở, đặt lại MK)
│   └── statistics.php          # Báo cáo thống kê trực quan với Chart.js
├── company/                    # Phân hệ Doanh nghiệp tiếp nhận
│   ├── applicants.php          # Duyệt hồ sơ CV & xếp lịch phỏng vấn
│   ├── dashboard.php           # Thống kê tin và ứng viên của công ty
│   ├── evaluate.php            # Phiếu đánh giá 4 tiêu chí cho thực tập sinh
│   ├── jobs.php                # Quản lý danh sách tin tuyển dụng
│   ├── post_job.php            # Đăng tin tuyển dụng mới
│   └── profile.php             # Hồ sơ doanh nghiệp
├── lecturer/                   # Phân hệ Giảng viên hướng dẫn
│   ├── dashboard.php           # Bảng điều khiển công việc giảng viên
│   ├── diaries.php             # Đọc và gửi nhận xét nhật ký tuần
│   ├── grading.php             # Chấm điểm & tính điểm tổng kết (40% DN + 60% GV)
│   ├── reports.php             # Duyệt báo cáo tiến độ và báo cáo cuối kỳ
│   └── students.php            # Danh sách sinh viên được phân công phụ trách
├── student/                    # Phân hệ Sinh viên
│   ├── dashboard.php           # Bảng điều khiển tiến trình thực tập cá nhân
│   ├── diaries.php             # Lộ trình 8 tuần, nộp nhật ký tuần chi tiết
│   ├── my_applications.php     # Theo dõi trạng thái ứng tuyển & lịch phỏng vấn
│   ├── print_referral.php      # Mẫu Giấy giới thiệu thực tập chuẩn A4 ĐH Quy Nhơn
│   ├── profile.php             # Cập nhật hồ sơ sinh viên
│   ├── registration.php        # Đăng ký nơi thực tập chính thức
│   └── reports.php             # Tải lên file Báo cáo tiến độ / Cuối kỳ
├── config/                     # Cấu hình kết nối hệ thống
│   └── database.php            # Kết nối PDO, kiểm tra đăng nhập & phân quyền
├── includes/                   # Các thành phần giao diện dùng chung
│   ├── header.php              # Thanh điều hướng Navbar, chuông thông báo, Dark mode
│   └── footer.php              # Chân trang và thông tin khoa / nhóm
├── uploads/                    # Thư mục lưu trữ tệp người dùng tải lên
│   ├── cvs/                    # File CV của sinh viên
│   ├── diaries/                # Minh chứng nhật ký tuần
│   ├── reports/                # File báo cáo thực tập (Word/PDF)
│   └── confirmations/          # Giấy tiếp nhận từ doanh nghiệp
├── database.sql                # Script tạo 15 bảng và dữ liệu mẫu kiểm thử
├── index.php                   # Trang chủ hệ thống & việc làm mới nhất
├── jobs.php                    # Bộ lọc và danh sách việc làm
├── job_detail.php              # Chi tiết tuyển dụng & modal nộp CV trực tuyến
├── companies.php               # Danh bạ các doanh nghiệp đối tác liên kết
├── company_detail.php          # Hồ sơ doanh nghiệp & các vị trí đang tuyển
├── login.php                   # Đăng nhập hợp nhất (kèm 4 nút test nhanh)
├── register.php                # Đăng ký tài khoản Sinh viên / Doanh nghiệp
├── logout.php                  # Đăng xuất phiên làm việc
├── forgot_password.php         # Khôi phục mật khẩu (Token 15 phút)
├── reset_password.php          # Đặt lại mật khẩu mới
├── notifications.php           # Trung tâm thông báo hệ thống
├── .gitignore                  # Cấu hình bỏ qua file rác khi đẩy lên Git
└── README.md                   # Tài liệu hướng dẫn dự án
```

---

## 🚀 HƯỚNG DẪN CÀI ĐẶT VÀ CHẠY DỰ ÁN

### Bước 1: Chuẩn bị môi trường
1. Tải và cài đặt phần mềm **XAMPP** (hỗ trợ PHP 8.x trở lên).
2. Khởi động **Apache** và **MySQL** trong XAMPP Control Panel.

### Bước 2: Tải mã nguồn về máy
Sao chép thư mục dự án vào thư mục `htdocs` của XAMPP:
```bash
cd C:\xampp\htdocs
git clone <URL_REPO_GITHUB_CUA_NHOM> quanly_thuctap
```

### Bước 3: Tạo và Import Cơ sở dữ liệu
1. Mở trình duyệt và truy cập: `http://localhost/phpmyadmin`
2. Tạo mới một database tên: `quanlythuctap_db` (bảng mã `utf8mb4_unicode_ci`).
3. Chọn database `quanlythuctap_db` -> bấm tab **Import (Nhập)**.
4. Chọn tệp `database.sql` trong thư mục dự án và bấm **Import**.

### Bước 4: Truy cập ứng dụng
Mở trình duyệt và truy cập đường dẫn:
👉 **`http://localhost/quanly_thuctap/`**

---

## 🔑 TÀI KHOẢN MẪU ĐỂ BÁO CÁO & KIỂM THỬ (MẬT KHẨU: 123456)

| Vai trò | Email đăng nhập | Mật khẩu mặc định | Ghi chú |
|:---|:---|:---:|:---|
| **Sinh viên (Nhóm trưởng)** | `quoc.hk@student.qnu.edu.vn` | `123456` | Huỳnh Kiến Quốc (K47 CNTT) |
| **Doanh nghiệp đối tác** | `tuyendung@fpt.com` | `123456` | FPT Software Quy Nhơn |
| **Giảng viên hướng dẫn** | `gv_canh@qnu.edu.vn` | `123456` | ThS. Đinh Thị Mỹ Cảnh |
| **Quản trị viên nhà trường** | `admin@qnu.edu.vn` | `123456` | Admin Khoa CNTT - ĐH Quy Nhơn |

---

## 🌿 QUY TRÌNH LÀM VIỆC NHÓM VỚI GIT & GITHUB

Để bảo đảm tính chuyên nghiệp môn **Thực hành làm việc nhóm**, các thành viên tuân thủ quy trình Git Flow:
- Nhánh `main`: Mã nguồn ổn định nhất để nộp cho Giảng viên.
- Nhánh `develop`: Nhánh tích hợp các tính năng mới trước khi merge vào main.
- Nhánh tính năng (`feature/*`):
  - `feature/auth`: Đăng ký, đăng nhập, quên mật khẩu
  - `feature/student`: Nộp CV, nhật ký tuần, đăng ký nơi thực tập
  - `feature/company`: Đăng tin, duyệt CV, hẹn phỏng vấn, chấm điểm
  - `feature/lecturer`: Theo dõi sinh viên, nhận xét nhật ký, tính điểm
  - `feature/admin`: Quản lý tài khoản, duyệt tin, phân công GVHD, thống kê Chart.js

```bash
# Quy trình commit và push nhánh tính năng:
git checkout -b feature/ten-tinh-nang
git add .
git commit -m "feat: mo ta cong viec da hoan thanh"
git push origin feature/ten-tinh-nang
# Tạo Pull Request (PR) trên GitHub để nhóm trưởng review và merge
```

---
&copy; 2026 Khoa CNTT - Trường Đại học Quy Nhơn. Đề tài Báo cáo môn Thực hành làm việc nhóm - Nhóm 1.


