<?php
// company_detail.php - Chi tiết doanh nghiệp và danh sách việc làm của doanh nghiệp
require_once __DIR__ . '/config/database.php';

$company_id = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ? AND status = 'approved'");
$stmt->execute([$company_id]);
$company = $stmt->fetch();

if (!$company) {
    set_flash('danger', 'Doanh nghiệp không tồn tại hoặc chưa được duyệt!');
    header('Location: ' . BASE_URL . 'companies.php');
    exit;
}

// Lấy danh sách tin tuyển dụng của doanh nghiệp
$jobs_stmt = $pdo->prepare("
    SELECT j.*, s.name as semester_name
    FROM jobs j
    LEFT JOIN semesters s ON j.semester_id = s.id
    WHERE j.company_id = ? AND j.status = 'approved' AND j.deadline >= CURDATE()
    ORDER BY j.created_at DESC
");
$jobs_stmt->execute([$company_id]);
$jobs = $jobs_stmt->fetchAll();

$page_title = $company['name'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="card card-custom p-4 mb-4 bg-body-tertiary">
    <div class="row align-items-center">
        <div class="col-md-9">
            <div class="d-flex align-items-center gap-3 mb-2">
                <div class="p-3 bg-primary text-white rounded-3 d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                    <i class="fa-solid fa-building fa-2x"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-1"><?= htmlspecialchars($company['name']) ?></h3>
                    <span class="badge bg-success-subtle text-success">
                        <i class="fa-solid fa-circle-check me-1"></i> Doanh nghiệp đối tác trường ĐH Quy Nhơn
                    </span>
                </div>
            </div>
            <ul class="list-unstyled small text-secondary mb-0 mt-3">
                <li class="mb-1"><i class="fa-solid fa-location-dot me-2 text-danger"></i><?= htmlspecialchars($company['address'] ?: 'Đang cập nhật') ?></li>
                <?php if ($company['tax_code']): ?>
                    <li class="mb-1"><i class="fa-solid fa-id-badge me-2 text-secondary"></i>Mã số thuế: <?= htmlspecialchars($company['tax_code']) ?></li>
                <?php endif; ?>
                <?php if ($company['website']): ?>
                    <li><i class="fa-solid fa-globe me-2 text-primary"></i><a href="<?= htmlspecialchars($company['website']) ?>" target="_blank"><?= htmlspecialchars($company['website']) ?></a></li>
                <?php endif; ?>
            </ul>
        </div>
        <div class="col-md-3 text-md-end mt-3 mt-md-0">
            <a href="<?= BASE_URL ?>companies.php" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Tất cả doanh nghiệp
            </a>
        </div>
    </div>
</div>

<div class="row g-4 mb-5">
    <!-- Cột trái: Giới thiệu công ty -->
    <div class="col-lg-4">
        <div class="card card-custom p-4 sticky-top" style="top: 80px;">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-circle-info me-2 text-primary"></i>Giới Thiệu Doanh Nghiệp</h5>
            <div class="text-body small" style="line-height: 1.7; white-space: pre-line;">
                <?= htmlspecialchars($company['description'] ?: 'Thông tin giới thiệu về doanh nghiệp đang được cập nhật.') ?>
            </div>
        </div>
    </div>

    <!-- Cột phải: Vị trí tuyển dụng đang mở -->
    <div class="col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">
                <i class="fa-solid fa-briefcase text-primary me-2"></i>Vị Trí Tuyển Dụng Đang Mở (<?= count($jobs) ?>)
            </h4>
        </div>

        <?php if (empty($jobs)): ?>
            <div class="card card-custom p-5 text-center">
                <i class="fa-solid fa-inbox fa-3x text-secondary mb-3"></i>
                <h5>Hiện tại doanh nghiệp chưa có vị trí tuyển dụng mới</h5>
                <p class="text-secondary small mb-0">Vui lòng quay lại sau để cập nhật các cơ hội thực tập tiếp theo.</p>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($jobs as $job): ?>
                    <div class="col-12">
                        <div class="card card-custom p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="fw-bold mb-0">
                                    <a href="<?= BASE_URL ?>job_detail.php?id=<?= $job['id'] ?>" class="text-decoration-none text-body">
                                        <?= htmlspecialchars($job['title']) ?>
                                    </a>
                                </h5>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                    Tuyển <?= $job['slots'] ?> bạn
                                </span>
                            </div>
                            <div class="text-danger small fw-semibold mb-2">
                                <i class="fa-regular fa-clock me-1"></i> Hạn chót: <?= date('d/m/Y', strtotime($job['deadline'])) ?>
                            </div>
                            <p class="text-secondary small mb-3">
                                <?= htmlspecialchars(mb_substr($job['description'], 0, 150)) ?>...
                            </p>
                            <div>
                                <a href="<?= BASE_URL ?>job_detail.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm">
                                    Xem chi tiết & Nộp CV
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


