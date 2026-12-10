<?php
// jobs.php - Danh sách tin tuyển dụng & Bộ lọc (FR-07)
require_once __DIR__ . '/config/database.php';

$page_title = 'Tìm việc thực tập';

$q = trim($_GET['q'] ?? '');
$location = trim($_GET['location'] ?? '');
$company_id = intval($_GET['company_id'] ?? 0);

// Xây dựng câu truy vấn có lọc
$sql = "SELECT j.*, c.name as company_name, c.address as company_address, c.logo, s.name as semester_name
        FROM jobs j
        JOIN companies c ON j.company_id = c.id
        LEFT JOIN semesters s ON j.semester_id = s.id
        WHERE j.status = 'approved' AND j.deadline >= CURDATE()";
$params = [];

if (!empty($q)) {
    $sql .= " AND (j.title LIKE ? OR j.description LIKE ? OR j.requirements LIKE ?)";
    $searchTerm = "%$q%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if (!empty($location)) {
    $sql .= " AND c.address LIKE ?";
    $params[] = "%$location%";
}

if ($company_id > 0) {
    $sql .= " AND j.company_id = ?";
    $params[] = $company_id;
}

$sql .= " ORDER BY j.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// Lấy danh sách doanh nghiệp để lọc
$companies = $pdo->query("SELECT id, name FROM companies WHERE status = 'approved' ORDER BY name ASC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <!-- Cột bộ lọc bên trái -->
    <div class="col-lg-3 col-md-4">
        <div class="card card-custom p-3 sticky-top" style="top: 80px; z-index: 1;">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-filter me-2 text-primary"></i>Bộ Lọc Tìm Kiếm</h5>
            <form action="" method="GET">
                <div class="mb-3">
                    <label class="form-label small fw-medium">Từ khóa vị trí</label>
                    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" class="form-control form-control-sm" placeholder="PHP, React, QA...">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-medium">Địa điểm làm việc</label>
                    <input type="text" name="location" value="<?= htmlspecialchars($location) ?>" class="form-control form-control-sm" placeholder="Quy Nhơn, Hà Nội...">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-medium">Doanh nghiệp tiếp nhận</label>
                    <select name="company_id" class="form-select form-select-sm">
                        <option value="0">-- Tất cả công ty --</option>
                        <?php foreach ($companies as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $company_id === $c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-medium">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Áp dụng bộ lọc
                    </button>
                    <a href="<?= BASE_URL ?>jobs.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-rotate-left me-1"></i> Xóa bộ lọc
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Cột danh sách tin tuyển dụng bên phải -->
    <div class="col-lg-9 col-md-8">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="fw-bold mb-0">Cơ Hội Thực Tập Doanh Nghiệp</h4>
            <span class="badge bg-secondary-subtle text-secondary-emphasis">
                Tìm thấy <?= count($jobs) ?> vị trí
            </span>
        </div>

        <?php if (empty($jobs)): ?>
            <div class="card card-custom p-5 text-center">
                <i class="fa-solid fa-folder-open fa-3x text-secondary mb-3"></i>
                <h5>Không tìm thấy vị trí tuyển dụng phù hợp</h5>
                <p class="text-secondary small mb-3">Hãy thử thay đổi từ khóa hoặc xóa bớt tiêu chí lọc.</p>
                <div>
                    <a href="<?= BASE_URL ?>jobs.php" class="btn btn-outline-primary btn-sm">Xem tất cả việc làm</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($jobs as $job): ?>
                    <div class="col-12">
                        <div class="card card-custom p-4">
                            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                            <i class="fa-solid fa-users me-1"></i> Tuyển <?= $job['slots'] ?> chỉ tiêu
                                        </span>
                                        <?php if ($job['semester_name']): ?>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle">
                                                <?= htmlspecialchars($job['semester_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="text-danger small fw-semibold ms-auto">
                                            <i class="fa-regular fa-clock me-1"></i> Hạn nộp: <?= date('d/m/Y', strtotime($job['deadline'])) ?>
                                        </span>
                                    </div>

                                    <h5 class="fw-bold mb-1">
                                        <a href="<?= BASE_URL ?>job_detail.php?id=<?= $job['id'] ?>" class="text-decoration-none text-body">
                                            <?= htmlspecialchars($job['title']) ?>
                                        </a>
                                    </h5>
                                    <div class="text-primary fw-medium small mb-2">
                                        <i class="fa-solid fa-building me-1"></i> <?= htmlspecialchars($job['company_name']) ?>
                                        <span class="text-secondary ms-3"><i class="fa-solid fa-location-dot me-1"></i> <?= htmlspecialchars($job['company_address'] ?? 'Đang cập nhật') ?></span>
                                    </div>
                                    <p class="text-secondary small mb-3">
                                        <?= htmlspecialchars(mb_substr($job['description'], 0, 180)) ?>...
                                    </p>

                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="<?= BASE_URL ?>job_detail.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm px-3">
                                            Xem chi tiết & Nộp CV
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>



<?php // �?ng b? b? l?c tr?ng th�i tin tuy?n d?ng th?c t?p ?>
