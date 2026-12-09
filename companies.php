<?php
// companies.php - Danh bạ doanh nghiệp đối tác liên kết với ĐH Quy Nhơn
require_once __DIR__ . '/config/database.php';

$page_title = 'Doanh nghiệp đối tác';

// Lấy danh sách doanh nghiệp đã được duyệt kèm số lượng tin tuyển dụng đang mở
$stmt = $pdo->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM jobs WHERE company_id = c.id AND status = 'approved' AND deadline >= CURDATE()) as active_jobs_count
    FROM companies c
    WHERE c.status = 'approved'
    ORDER BY active_jobs_count DESC, c.name ASC
");
$companies = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 mb-4 bg-body-tertiary border rounded-3">
    <div class="row align-items-center">
        <div class="col-md-8">
            <span class="badge bg-success px-3 py-2 rounded-pill mb-2">
                <i class="fa-solid fa-handshake me-1"></i> Mạng lưới hợp tác
            </span>
            <h2 class="fw-bold text-body-emphasis mb-2">Doanh Nghiệp Đối Tác Chiến Lược</h2>
            <p class="text-secondary mb-0">
                Khoa Công nghệ Thông tin - Trường Đại học Quy Nhơn hợp tác chặt chẽ cùng các tập đoàn công nghệ hàng đầu nhằm mang đến môi trường thực tập thực chiến và cơ hội việc làm rộng mở cho sinh viên.
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <span class="badge bg-primary fs-5 px-3 py-2">
                <i class="fa-solid fa-building me-1"></i> <?= count($companies) ?> Doanh Nghiệp
            </span>
        </div>
    </div>
</div>

<div class="row g-4 mb-5">
    <?php if (empty($companies)): ?>
        <div class="col-12 text-center py-5">
            <i class="fa-solid fa-building-circle-exclamation fa-3x text-secondary mb-3"></i>
            <h5>Chưa có doanh nghiệp đối tác nào được công bố.</h5>
        </div>
    <?php else: ?>
        <?php foreach ($companies as $c): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="p-3 bg-primary-subtle rounded-3 text-primary d-flex align-items-center justify-content-center" style="width: 55px; height: 55px;">
                                <i class="fa-solid fa-building fa-2x"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1 text-truncate-2">
                                    <a href="<?= BASE_URL ?>company_detail.php?id=<?= $c['id'] ?>" class="text-decoration-none text-body">
                                        <?= htmlspecialchars($c['name']) ?>
                                    </a>
                                </h5>
                                <span class="badge bg-success-subtle text-success">
                                    <i class="fa-solid fa-circle-check me-1"></i> Đối tác chính thức
                                </span>
                            </div>
                        </div>

                        <ul class="list-unstyled small text-secondary mb-3">
                            <li class="mb-2 text-truncate" title="<?= htmlspecialchars($c['address']) ?>">
                                <i class="fa-solid fa-location-dot me-2 text-danger"></i><?= htmlspecialchars($c['address'] ?: 'Quy Nhơn, Bình Định') ?>
                            </li>
                            <?php if ($c['website']): ?>
                                <li class="mb-2">
                                    <i class="fa-solid fa-globe me-2 text-primary"></i>
                                    <a href="<?= htmlspecialchars($c['website']) ?>" target="_blank" class="text-decoration-none">
                                        <?= htmlspecialchars($c['website']) ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>

                        <p class="text-secondary small mb-0" style="display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.6;">
                            <?= htmlspecialchars($c['description'] ?: 'Doanh nghiệp công nghệ đối tác tiếp nhận và đào tạo thực tập sinh khoa CNTT.') ?>
                        </p>
                    </div>

                    <div class="pt-3 border-top mt-3 d-flex justify-content-between align-items-center">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                            <i class="fa-solid fa-briefcase me-1"></i> <?= $c['active_jobs_count'] ?> vị trí đang tuyển
                        </span>
                        <a href="<?= BASE_URL ?>company_detail.php?id=<?= $c['id'] ?>" class="btn btn-outline-primary btn-sm">
                            Xem việc làm <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


