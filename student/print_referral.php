<?php
// student/print_referral.php - Mẫu Giấy giới thiệu thực tập chuẩn ĐH Quy Nhơn
require_once __DIR__ . '/../config/database.php';
require_role(['student', 'admin', 'lecturer']);

$reg_id = intval($_GET['id'] ?? 0);

$sql = "
    SELECT ir.*, s.full_name, s.student_code, s.class, s.major, s.phone,
           c.name as company_name, c.address as company_address, sem.name as semester_name
    FROM internship_registrations ir
    JOIN students s ON ir.student_id = s.id
    JOIN companies c ON ir.company_id = c.id
    JOIN semesters sem ON ir.semester_id = sem.id
    WHERE ir.id = ? AND ir.status = 'Đã duyệt'
";
$params = [$reg_id];
if ($_SESSION['role'] === 'student') {
    $sql .= " AND s.user_id = ?";
    $params[] = $_SESSION['user_id'];
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$info = $stmt->fetch();

if (!$info) {
    die("Không tìm thấy giấy giới thiệu hợp lệ hoặc đơn đăng ký chưa được phê duyệt!");
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giấy Giới Thiệu Thực Tập - <?= htmlspecialchars($info['full_name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #f8f9fa;
            padding: 30px 0;
        }
        .page-a4 {
            width: 210mm;
            min-height: 297mm;
            padding: 25mm 20mm 20mm 25mm;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            font-size: 14pt;
            line-height: 1.6;
        }
        @media print {
            body { background: white; padding: 0; }
            .page-a4 { box-shadow: none; margin: 0; width: 100%; min-height: auto; padding: 15mm 15mm; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="text-center mb-3 no-print">
    <button onclick="window.print()" class="btn btn-primary px-4 py-2 fw-bold shadow-sm">
        <i class="fa-solid fa-print me-2"></i> In Giấy Giới Thiệu Này
    </button>
    <button onclick="window.close()" class="btn btn-outline-secondary px-3 py-2 ms-2">
        Đóng cửa sổ
    </button>
</div>

<div class="page-a4">
    <!-- Header chuẩn công văn -->
    <div class="row text-center mb-4">
        <div class="col-5">
            <div class="fw-bold text-uppercase" style="font-size: 12pt;">BỘ GIÁO DỤC VÀ ĐÀO TẠO</div>
            <div class="fw-bold text-uppercase" style="font-size: 12pt;">TRƯỜNG ĐẠI HỌC QUY NHƠN</div>
            <div class="fw-bold" style="font-size: 12pt;">KHOA CÔNG NGHỆ THÔNG TIN</div>
            <hr class="w-50 mx-auto my-1 border-2">
            <div class="small fst-italic" style="font-size: 11pt;">Số: 128/GGT-CNTT</div>
        </div>
        <div class="col-7">
            <div class="fw-bold text-uppercase" style="font-size: 12pt;">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
            <div class="fw-bold" style="font-size: 12pt;">Độc lập - Tự do - Hạnh phúc</div>
            <hr class="w-50 mx-auto my-1 border-2">
            <div class="fst-italic" style="font-size: 11pt;">Quy Nhơn, ngày <?= date('d') ?> tháng <?= date('m') ?> năm <?= date('Y') ?></div>
        </div>
    </div>

    <!-- Tiêu đề văn bản -->
    <div class="text-center my-4">
        <h2 class="fw-bold text-uppercase mb-1" style="font-size: 18pt;">GIẤY GIỚI THIỆU THỰC TẬP</h2>
        <div class="fst-italic">(V/v Tiếp nhận sinh viên thực tập tốt nghiệp)</div>
    </div>

    <!-- Kính gửi -->
    <div class="mb-4">
        <div class="fw-bold text-center" style="font-size: 14pt;">
            KÍNH GỬI: BAN GIÁM ĐỐC / PHÒNG NHÂN SỰ<br>
            <span class="text-uppercase"><?= htmlspecialchars($info['company_name']) ?></span>
        </div>
    </div>

    <!-- Nội dung chính -->
    <p style="text-indent: 1.2cm; text-align: justify;">
        Nhằm tạo điều kiện cho sinh viên củng cố kiến thức lý thuyết đã học, rèn luyện kỹ năng thực tế và tiếp cận môi trường làm việc chuyên nghiệp tại doanh nghiệp, Khoa Công nghệ Thông tin - Trường Đại học Quy Nhơn trân trọng giới thiệu sinh viên:
    </p>

    <div class="ms-4 mb-3" style="line-height: 1.8;">
        <div>- Họ và tên sinh viên: <b><?= htmlspecialchars($info['full_name']) ?></b></div>
        <div>- Mã số sinh viên: <b><?= htmlspecialchars($info['student_code']) ?></b></div>
        <div>- Lớp sinh hoạt: <b><?= htmlspecialchars($info['class']) ?></b></div>
        <div>- Ngành đào tạo: <b><?= htmlspecialchars($info['major']) ?></b></div>
        <div>- Số điện thoại liên hệ: <b><?= htmlspecialchars($info['phone'] ?: '0901234567') ?></b></div>
    </div>

    <p style="text-indent: 1.2cm; text-align: justify;">
        Được đến liên hệ thực tập tốt nghiệp tại Quý Công ty vào vị trí: <b><?= htmlspecialchars($info['position']) ?></b> thuộc đợt: <b><?= htmlspecialchars($info['semester_name']) ?></b>.
    </p>

    <p style="text-indent: 1.2cm; text-align: justify;">
        Kính mong Quý Cơ quan / Doanh nghiệp tạo điều kiện tiếp nhận, hỗ trợ và phân công cán bộ hướng dẫn chuyên môn để sinh viên hoàn thành tốt kế hoạch thực tập theo quy định của nhà trường.
    </p>

    <p style="text-indent: 1.2cm; text-align: justify;">
        Khoa Công nghệ Thông tin - Trường Đại học Quy Nhơn xin chân thành cảm ơn sự phối hợp và hỗ trợ quý báu của Quý Doanh nghiệp!
    </p>

    <!-- Ký tên đóng dấu -->
    <div class="row mt-5 pt-3">
        <div class="col-6 text-center">
            <div class="fw-bold" style="font-size: 12pt;">XÁC NHẬN CỦA DOANH NGHIỆP</div>
            <div class="fst-italic" style="font-size: 11pt;">(Ký, ghi rõ họ tên và đóng dấu)</div>
        </div>
        <div class="col-6 text-center">
            <div class="fw-bold" style="font-size: 12pt;">TRƯỞNG KHOA CÔNG NGHỆ THÔNG TIN</div>
            <div class="fst-italic" style="font-size: 11pt;">(Ký, ghi rõ họ tên và đóng dấu)</div>
            <div style="height: 70px;"></div>
            <div class="fw-bold text-uppercase" style="font-size: 12pt;">TS. TRƯƠNG ĐỨC VĂN</div>
        </div>
    </div>
</div>

</body>
</html>
