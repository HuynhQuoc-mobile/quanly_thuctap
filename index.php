<?php
// index.php - Trang chủ hệ thống (FR-06)
require_once __DIR__ . '/config/database.php';

$page_title = 'Trang Chủ';

// Lấy thống kê tổng quan
$stats = [
    'jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'approved'")->fetchColumn(),
    'companies' => $pdo->query("SELECT COUNT(*) FROM companies WHERE status = 'approved'")->fetchColumn(),
    'students' => $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn(),
    'internships' => $pdo->query("SELECT COUNT(*) FROM internships WHERE status = 'Đang thực tập'")->fetchColumn(),
];

// Lấy danh sách việc làm thực tập mới nhất (FR-06)
$stmt = $pdo->query("
    SELECT j.*, c.name as company_name, c.address as company_address, c.logo, s.name as semester_name
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    LEFT JOIN semesters s ON j.semester_id = s.id
    WHERE j.status = 'approved' AND j.deadline >= CURDATE()
    ORDER BY j.created_at DESC
    LIMIT 6
");
$latest_jobs = $stmt->fetchAll();

// Lấy danh sách doanh nghiệp đối tác tiêu biểu
$partner_companies = $pdo->query("
    SELECT c.*, (SELECT COUNT(*) FROM jobs WHERE company_id = c.id AND status = 'approved') as job_count
    FROM companies c
    WHERE c.status = 'approved'
    LIMIT 4
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<div class="p-5 mb-4 bg-primary-subtle border rounded-3 shadow-sm">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <span class="badge bg-primary px-3 py-2 rounded-pill mb-2">
                <i class="fa-solid fa-handshake me-1"></i> Cầu nối Sinh viên & Doanh nghiệp
            </span>
            <h1 class="display-6 fw-bold text-primary-emphasis mb-3">
                Hệ Thống Quản Lý Thực Tập & Kết Nối Doanh Nghiệp
            </h1>
            <p class="lead text-secondary mb-4">
                Nền tảng số hóa toàn diện quy trình thực tập tốt nghiệp của Khoa Công nghệ Thông tin - Trường Đại học Quy Nhơn. Kết nối sinh viên với các tập đoàn công nghệ hàng đầu, theo dõi tiến độ và chấm điểm minh bạch.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>jobs.php" class="btn btn-primary btn-lg px-4 fw-semibold">
                    <i class="fa-solid fa-magnifying-glass me-2"></i>Tìm việc thực tập ngay
                </a>
                <?php if (!$is_logged): ?>
                    <a href="<?= BASE_URL ?>register.php" class="btn btn-outline-primary btn-lg px-4 fw-semibold">
                        <i class="fa-solid fa-building me-2"></i>Doanh nghiệp hợp tác
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-4 text-center d-none d-lg-block">
            <i class="fa-solid fa-laptop-code text-primary" style="font-size: 8rem; opacity: 0.85;"></i>
        </div>
    </div>
</div>

<!-- Thanh tìm kiếm nhanh (FR-07) -->
<div class="card card-custom p-4 mb-5">
    <form action="<?= BASE_URL ?>jobs.php" method="GET" class="row g-3">
        <div class="col-md-5">
            <label class="form-label fw-medium"><i class="fa-solid fa-magnifying-glass me-1 text-primary"></i> Từ khóa tìm kiếm</label>
            <input type="text" name="q" class="form-control" placeholder="Tên vị trí (PHP, Tester, Web Developer...)">
        </div>
        <div class="col-md-4">
            <label class="form-label fw-medium"><i class="fa-solid fa-location-dot me-1 text-danger"></i> Địa điểm làm việc</label>
            <input type="text" name="location" class="form-control" placeholder="Quy Nhơn, Hà Nội, TP.HCM, Remote...">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
                <i class="fa-solid fa-filter me-1"></i> Tìm Kiếm Vị Trí
            </button>
        </div>
    </form>
</div>

<!-- Khối số liệu thống kê tổng quan (FR-06) -->
<div class="row g-4 mb-5">
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-primary border-4">
            <div class="text-primary mb-2"><i class="fa-solid fa-briefcase fa-2x"></i></div>
            <h3 class="fw-bold mb-0"><?= $stats['jobs'] ?></h3>
            <p class="text-secondary small mb-0">Vị trí đang tuyển</p>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-success border-4">
            <div class="text-success mb-2"><i class="fa-solid fa-building fa-2x"></i></div>
            <h3 class="fw-bold mb-0"><?= $stats['companies'] ?></h3>
            <p class="text-secondary small mb-0">Doanh nghiệp đối tác</p>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-info border-4">
            <div class="text-info mb-2"><i class="fa-solid fa-user-graduate fa-2x"></i></div>
            <h3 class="fw-bold mb-0"><?= $stats['students'] ?></h3>
            <p class="text-secondary small mb-0">Sinh viên tham gia</p>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-warning border-4">
            <div class="text-warning mb-2"><i class="fa-solid fa-spinner fa-2x"></i></div>
            <h3 class="fw-bold mb-0"><?= $stats['internships'] ?></h3>
            <p class="text-secondary small mb-0">Đang thực tập</p>
        </div>
    </div>
</div>

<!-- Danh sách vị trí thực tập mới nhất -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-0"><i class="fa-solid fa-fire text-danger me-2"></i>Vị Trí Thực Tập Mới Nhất</h3>
        <p class="text-secondary small mb-0">Các cơ hội thực tập được nhà trường kiểm duyệt và bảo trợ</p>
    </div>
    <a href="<?= BASE_URL ?>jobs.php" class="btn btn-outline-primary btn-sm">Xem tất cả <i class="fa-solid fa-arrow-right ms-1"></i></a>
</div>

<div class="row g-4 mb-5">
    <?php if (empty($latest_jobs)): ?>
        <div class="col-12">
            <div class="alert alert-secondary text-center py-4">
                <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i>
                Hiện tại chưa có tin tuyển dụng nào được công bố.
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($latest_jobs as $job): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 p-3 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                <i class="fa-solid fa-users me-1"></i> Tuyển <?= $job['slots'] ?> bạn
                            </span>
                            <span class="text-danger small fw-semibold">
                                <i class="fa-regular fa-clock me-1"></i> Hạn: <?= date('d/m/Y', strtotime($job['deadline'])) ?>
                            </span>
                        </div>
                        <h5 class="fw-bold mb-2">
                            <a href="<?= BASE_URL ?>job_detail.php?id=<?= $job['id'] ?>" class="text-decoration-none text-body stretched-link">
                                <?= htmlspecialchars($job['title']) ?>
                            </a>
                        </h5>
                        <p class="text-primary fw-medium small mb-2">
                            <i class="fa-solid fa-building me-1"></i> <?= htmlspecialchars($job['company_name']) ?>
                        </p>
                        <p class="text-secondary small mb-2">
                            <i class="fa-solid fa-location-dot me-1"></i> <?= htmlspecialchars($job['company_address'] ?? 'Đang cập nhật') ?>
                        </p>
                        <p class="text-secondary small mb-0 text-truncate-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                            <?= htmlspecialchars(mb_substr($job['description'], 0, 120)) ?>...
                        </p>
                    </div>
                    <div class="pt-3 border-top mt-3 d-flex justify-content-between align-items-center position-relative" style="z-index: 2;">
                        <span class="badge bg-success-subtle text-success">
                            <i class="fa-solid fa-circle-check me-1"></i> Đã kiểm duyệt
                        </span>
                        <a href="<?= BASE_URL ?>job_detail.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary btn-sm">
                            Xem chi tiết & Nộp CV
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Doanh nghiệp đối tác tiêu biểu -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="fw-bold mb-0"><i class="fa-solid fa-building-circle-check text-success me-2"></i>Doanh Nghiệp Hợp Tác Tiêu Biểu</h3>
        <p class="text-secondary small mb-0">Các tập đoàn, công ty công nghệ gắn kết chặt chẽ cùng sinh viên ĐH Quy Nhơn</p>
    </div>
    <a href="<?= BASE_URL ?>companies.php" class="btn btn-outline-success btn-sm">Xem tất cả doanh nghiệp <i class="fa-solid fa-arrow-right ms-1"></i></a>
</div>

<div class="row g-3 mb-5">
    <?php foreach ($partner_companies as $pc): ?>
        <div class="col-md-6 col-lg-3">
            <div class="card card-custom p-3 text-center h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="p-3 bg-body-tertiary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center text-primary" style="width: 65px; height: 65px;">
                        <i class="fa-solid fa-building fa-2x"></i>
                    </div>
                    <h6 class="fw-bold mb-1">
                        <a href="<?= BASE_URL ?>company_detail.php?id=<?= $pc['id'] ?>" class="text-decoration-none text-body">
                            <?= htmlspecialchars($pc['name']) ?>
                        </a>
                    </h6>
                    <p class="text-secondary small mb-2 text-truncate" title="<?= htmlspecialchars($pc['address'] ?? '') ?>">
                        <?= htmlspecialchars($pc['address'] ?? 'Đang cập nhật') ?>
                    </p>
                </div>
                <div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                        <?= $pc['job_count'] ?> cơ hội thực tập
                    </span>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Quy trình thực tập 7 giai đoạn (Mục 2.2 trong tài liệu) -->
<div class="card card-custom p-4 mb-4 bg-body-tertiary">
    <h4 class="fw-bold mb-3 text-center"><i class="fa-solid fa-timeline me-2 text-primary"></i>Quy Trình 7 Giai Đoạn Thực Tập Tốt Nghiệp</h4>
    <div class="row g-3 text-center small">
        <div class="col-md">
            <div class="p-2 border rounded bg-body">
                <span class="badge bg-primary mb-1">Bước 1</span>
                <div class="fw-bold">Công bố đợt</div>
                <div class="text-secondary">Nhà trường mở đợt</div>
            </div>
        </div>
        <div class="col-md">
            <div class="p-2 border rounded bg-body">
                <span class="badge bg-primary mb-1">Bước 2</span>
                <div class="fw-bold">Đăng & Duyệt tin</div>
                <div class="text-secondary">Doanh nghiệp đăng tin</div>
            </div>
        </div>
        <div class="col-md">
            <div class="p-2 border rounded bg-body">
                <span class="badge bg-primary mb-1">Bước 3</span>
                <div class="fw-bold">Ứng tuyển</div>
                <div class="text-secondary">SV nộp CV trực tuyến</div>
            </div>
        </div>
        <div class="col-md">
            <div class="p-2 border rounded bg-body">
                <span class="badge bg-primary mb-1">Bước 4</span>
                <div class="fw-bold">Phỏng vấn</div>
                <div class="text-secondary">Doanh nghiệp xếp lịch</div>
            </div>
        </div>
        <div class="col-md">
            <div class="p-2 border rounded bg-body">
                <span class="badge bg-primary mb-1">Bước 5</span>
                <div class="fw-bold">Đăng ký & Phân công</div>
                <div class="text-secondary">Gán GVHD theo dõi</div>
            </div>
        </div>
        <div class="col-md">
            <div class="p-2 border rounded bg-body">
                <span class="badge bg-primary mb-1">Bước 6</span>
                <div class="fw-bold">Nhật ký tuần</div>
                <div class="text-secondary">SV nộp báo cáo định kỳ</div>
            </div>
        </div>
        <div class="col-md">
            <div class="p-2 border rounded bg-body">
                <span class="badge bg-success mb-1">Bước 7</span>
                <div class="fw-bold">Đánh giá & Điểm</div>
                <div class="text-secondary">DN & GV chấm điểm</div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


