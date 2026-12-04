<?php
// student/dashboard.php - Bảng điều khiển sinh viên (FR-17, Hình 1.6)
require_once __DIR__ . '/../config/database.php';
require_role('student');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
$st->execute([$user_id]);
$student = $st->fetch();
$student_id = $student['id'];

// Lấy thống kê
$total_apps = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ?");
$total_apps->execute([$student_id]);
$count_apps = $total_apps->fetchColumn();

// Kiểm tra đợt thực tập hiện tại
$internship_stmt = $pdo->prepare("
    SELECT i.*, ir.position, c.name as company_name, l.full_name as lecturer_name, l.email as lecturer_email,
           ev.final_score
    FROM internships i
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN companies c ON ir.company_id = c.id
    JOIN lecturers l ON i.lecturer_id = l.id
    LEFT JOIN evaluations ev ON i.id = ev.internship_id
    WHERE ir.student_id = ?
    ORDER BY i.id DESC LIMIT 1
");
$internship_stmt->execute([$student_id]);
$current_internship = $internship_stmt->fetch();

// Đếm số tuần nhật ký đã nộp
$diaries_count = 0;
if ($current_internship) {
    $dc = $pdo->prepare("SELECT COUNT(*) FROM diaries WHERE internship_id = ?");
    $dc->execute([$current_internship['id']]);
    $diaries_count = $dc->fetchColumn();
}

// Lấy thông tin ứng tuyển gần nhất
$apps_stmt = $pdo->prepare("
    SELECT a.*, j.title as job_title, c.name as company_name, iv.interview_time, iv.location as interview_location
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN companies c ON j.company_id = c.id
    LEFT JOIN interviews iv ON a.id = iv.application_id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC LIMIT 3
");
$apps_stmt->execute([$student_id]);
$recent_apps = $apps_stmt->fetchAll();

$page_title = 'Bảng điều khiển Sinh viên';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card card-custom p-4 bg-primary text-white">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h3 class="fw-bold mb-1">Xin chào, <?= htmlspecialchars($student['full_name']) ?>!</h3>
                    <p class="mb-0 opacity-75">
                        MSSV: <b><?= htmlspecialchars($student['student_code']) ?></b> | Lớp: <b><?= htmlspecialchars($student['class']) ?></b> | Khoa: Công nghệ Thông tin
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= BASE_URL ?>jobs.php" class="btn btn-light text-primary fw-semibold">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Tìm Vị Trí Thực Tập
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 4 Thẻ thống kê nhanh (Hình 1.6 trong tài liệu) -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card card-custom p-4 text-center border-start border-primary border-4 h-100">
            <div class="text-primary mb-2"><i class="fa-solid fa-file-signature fa-2x"></i></div>
            <h3 class="fw-bold mb-1"><?= $count_apps ?></h3>
            <div class="text-secondary small">Hồ sơ đã ứng tuyển</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card card-custom p-4 text-center border-start border-success border-4 h-100">
            <div class="text-success mb-2"><i class="fa-solid fa-calendar-check fa-2x"></i></div>
            <h3 class="fw-bold mb-1"><?= $diaries_count ?> / 8</h3>
            <div class="text-secondary small">Tuần nhật ký đã nộp</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card card-custom p-4 text-center border-start border-info border-4 h-100">
            <div class="text-info mb-2"><i class="fa-solid fa-business-time fa-2x"></i></div>
            <h3 class="fw-bold mb-1 fs-4"><?= $current_internship ? $current_internship['status'] : 'Chưa có' ?></h3>
            <div class="text-secondary small">Trạng thái thực tập</div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-12">
        <div class="card card-custom p-4 text-center border-start border-warning border-4 h-100">
            <div class="text-warning mb-2"><i class="fa-solid fa-award fa-2x"></i></div>
            <?php if ($current_internship && $current_internship['final_score'] !== null): ?>
                <h3 class="fw-bold mb-1 fs-4 text-success"><?= number_format((float)$current_internship['final_score'], 1) ?> / 10</h3>
            <?php else: ?>
                <h3 class="fw-bold mb-1 fs-4">Đang cập nhật</h3>
            <?php endif; ?>
            <div class="text-secondary small">Điểm thực tập</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Cột trái: Tiến trình thực tập hiện tại -->
    <div class="col-lg-7">
        <div class="card card-custom p-4 mb-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-route me-2"></i>Tiến Trình Thực Tập Tốt Nghiệp</h5>
                <?php if ($current_internship): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                        <i class="fa-solid fa-circle-check me-1"></i> <?= $current_internship['status'] ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($current_internship): ?>
                <div class="p-4 bg-body-tertiary rounded-3 border mb-4">
                    <div class="text-secondary small mb-2">
                        <i class="fa-regular fa-calendar me-1"></i> Thời gian: <b><?= date('d/m/Y', strtotime($current_internship['start_date'])) ?></b> đến <b><?= date('d/m/Y', strtotime($current_internship['end_date'])) ?></b>
                    </div>
                    <h4 class="fw-bold text-primary mb-2"><?= htmlspecialchars($current_internship['position']) ?></h4>
                    <div class="fw-semibold mb-3 fs-6">
                        <i class="fa-solid fa-building me-1 text-secondary"></i> <?= htmlspecialchars($current_internship['company_name']) ?>
                    </div>
                    <div class="p-3 bg-body rounded border small text-secondary">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-chalkboard-user text-info fs-5"></i>
                            <div>
                                Giảng viên hướng dẫn: <b class="text-body"><?= htmlspecialchars($current_internship['lecturer_name']) ?></b>
                                <span class="text-muted ms-1">(<?= htmlspecialchars($current_internship['lecturer_email']) ?>)</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-auto">
                    <a href="<?= BASE_URL ?>student/diaries.php" class="btn btn-outline-primary px-3">
                        <i class="fa-solid fa-book-journal-whills me-1"></i> Viết nhật ký tuần
                    </a>
                    <a href="<?= BASE_URL ?>student/registration.php" class="btn btn-outline-secondary px-3">
                        <i class="fa-solid fa-file-contract me-1"></i> Xem thông tin đăng ký
                    </a>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mb-0">
                    <i class="fa-solid fa-circle-exclamation me-1"></i> Bạn chưa có quá trình thực tập chính thức nào được kích hoạt. Hãy tìm việc thực tập và nộp đơn đăng ký nơi thực tập!
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Cột phải: Hồ sơ ứng tuyển gần đây (FR-17) -->
    <div class="col-lg-5">
        <div class="card card-custom p-4 mb-4 h-100 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h5 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-clock-rotate-left me-2"></i>Hồ Sơ Ứng Tuyển</h5>
                <a href="<?= BASE_URL ?>student/my_applications.php" class="btn btn-sm btn-link text-decoration-none">Xem tất cả &rarr;</a>
            </div>

            <?php if (empty($recent_apps)): ?>
                <div class="text-secondary small text-center py-4 my-auto">Bạn chưa nộp hồ sơ vào vị trí nào.</div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($recent_apps as $app): ?>
                        <div class="list-group-item px-0 py-3">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <h6 class="fw-bold mb-0"><?= htmlspecialchars($app['job_title']) ?></h6>
                                <?php
                                    $badge_class = 'bg-secondary';
                                    if ($app['status'] === 'Trúng tuyển') $badge_class = 'bg-success';
                                    elseif ($app['status'] === 'Hẹn phỏng vấn') $badge_class = 'bg-info text-dark';
                                    elseif ($app['status'] === 'Từ chối') $badge_class = 'bg-danger';
                                    elseif ($app['status'] === 'Đang xem xét') $badge_class = 'bg-warning text-dark';
                                ?>
                                <span class="badge <?= $badge_class ?>"><?= $app['status'] ?></span>
                            </div>
                            <div class="text-secondary small mb-1"><?= htmlspecialchars($app['company_name']) ?></div>
                            <?php if ($app['interview_time']): ?>
                                <div class="p-2 bg-info-subtle border border-info rounded small mt-2">
                                    <i class="fa-solid fa-calendar-day text-info me-1"></i>
                                    <b>Lịch phỏng vấn:</b> <?= date('d/m/Y H:i', strtotime($app['interview_time'])) ?><br>
                                    <i class="fa-solid fa-location-dot text-danger me-1"></i> <?= htmlspecialchars($app['interview_location']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


<?php // Ki?m tra r�ng bu?c d? li?u d?u v�o ph�n h? sinh vi�n ?>
