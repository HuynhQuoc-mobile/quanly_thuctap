<?php
// student/my_applications.php - Theo dõi trạng thái hồ sơ ứng tuyển (FR-17)
require_once __DIR__ . '/../config/database.php';
require_role('student');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
$st->execute([$user_id]);
$student_id = $st->fetchColumn();

// Lấy danh sách hồ sơ đã nộp kèm thông tin công ty và lịch phỏng vấn (FR-17, Bảng 2.3)
$stmt = $pdo->prepare("
    SELECT a.*, j.title as job_title, j.id as job_id, c.name as company_name, c.address as company_address,
           iv.interview_time, iv.location as interview_location, iv.mode as interview_mode, iv.result as interview_result, iv.note as interview_note
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN companies c ON j.company_id = c.id
    LEFT JOIN interviews iv ON a.id = iv.application_id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->execute([$student_id]);
$applications = $stmt->fetchAll();

$page_title = 'Hồ sơ ứng tuyển của tôi';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-file-signature text-primary me-2"></i>Danh Sách Hồ Sơ Ứng Tuyển</h3>
        <p class="text-secondary small mb-0">Theo dõi trạng thái phản hồi và lịch phỏng vấn từ các doanh nghiệp</p>
    </div>
    <a href="<?= BASE_URL ?>jobs.php" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1"></i> Tìm thêm vị trí
    </a>
</div>

<?php if (empty($applications)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-solid fa-inbox fa-3x text-secondary mb-3"></i>
        <h5>Bạn chưa ứng tuyển vị trí nào</h5>
        <p class="text-secondary small mb-3">Hãy dạo xem các cơ hội thực tập đang tuyển dụng từ doanh nghiệp.</p>
        <div>
            <a href="<?= BASE_URL ?>jobs.php" class="btn btn-outline-primary btn-sm">Xem danh sách việc làm</a>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($applications as $app): ?>
            <div class="col-12">
                <div class="card card-custom p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <h5 class="fw-bold mb-0">
                                    <a href="<?= BASE_URL ?>job_detail.php?id=<?= $app['job_id'] ?>" class="text-decoration-none text-body">
                                        <?= htmlspecialchars($app['job_title']) ?>
                                    </a>
                                </h5>

                                <!-- Huy hiệu trạng thái theo đúng Bảng 2.3 trong tài liệu -->
                                <?php
                                    $badge_class = 'bg-secondary';
                                    if ($app['status'] === 'Trúng tuyển') $badge_class = 'bg-success';
                                    elseif ($app['status'] === 'Hẹn phỏng vấn') $badge_class = 'bg-info text-dark';
                                    elseif ($app['status'] === 'Từ chối') $badge_class = 'bg-danger';
                                    elseif ($app['status'] === 'Đang xem xét') $badge_class = 'bg-warning text-dark';
                                    elseif ($app['status'] === 'Đã nộp') $badge_class = 'bg-primary';
                                ?>
                                <span class="badge <?= $badge_class ?>"><?= $app['status'] ?></span>
                            </div>

                            <div class="text-primary fw-medium small mb-2">
                                <i class="fa-solid fa-building me-1"></i> <?= htmlspecialchars($app['company_name']) ?>
                                <span class="text-secondary ms-3"><i class="fa-solid fa-location-dot me-1"></i> <?= htmlspecialchars($app['company_address'] ?: 'Đang cập nhật') ?></span>
                            </div>

                            <div class="text-secondary small mb-2">
                                <i class="fa-regular fa-clock me-1"></i> Ngày nộp hồ sơ: <?= date('d/m/Y H:i', strtotime($app['applied_at'])) ?>
                            </div>

                            <?php if ($app['cover_letter']): ?>
                                <div class="p-2 bg-body-tertiary rounded small mb-2 border">
                                    <b>Thư giới thiệu:</b> <?= nl2br(htmlspecialchars($app['cover_letter'])) ?>
                                </div>
                            <?php endif; ?>

                            <!-- Khung hiển thị lịch phỏng vấn nếu có (FR-13, Bảng 2.3) -->
                            <?php if ($app['interview_time']): ?>
                                <div class="p-3 bg-info-subtle border border-info rounded-3 mt-3">
                                    <h6 class="fw-bold text-info-emphasis mb-2">
                                        <i class="fa-solid fa-calendar-check me-2"></i>LỊCH HẸN PHỎNG VẤN TỪ DOANH NGHIỆP
                                    </h6>
                                    <div class="row g-2 small">
                                        <div class="col-md-6">
                                            <b>Thời gian:</b> <?= date('d/m/Y H:i', strtotime($app['interview_time'])) ?>
                                        </div>
                                        <div class="col-md-6">
                                            <b>Hình thức:</b> <?= htmlspecialchars($app['interview_mode']) ?>
                                        </div>
                                        <div class="col-12">
                                            <b>Địa điểm / Liên kết:</b> <?= htmlspecialchars($app['interview_location']) ?>
                                        </div>
                                        <?php if ($app['interview_note']): ?>
                                            <div class="col-12">
                                                <b>Ghi chú:</b> <?= htmlspecialchars($app['interview_note']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="col-12 mt-2">
                                            <b>Kết quả:</b> <span class="badge bg-secondary"><?= htmlspecialchars($app['interview_result']) ?></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Cột thao tác -->
                        <div class="text-end">
                            <?php if ($app['cv_path']): ?>
                                <a href="<?= BASE_URL . htmlspecialchars($app['cv_path']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                                    <i class="fa-solid fa-file-arrow-down me-1"></i> Xem lại CV
                                </a>
                            <?php endif; ?>

                            <?php if ($app['status'] === 'Trúng tuyển'): ?>
                                <div class="mt-2">
                                    <a href="<?= BASE_URL ?>student/registration.php" class="btn btn-success btn-sm">
                                        <i class="fa-solid fa-circle-check me-1"></i> Đăng ký nơi thực tập
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
