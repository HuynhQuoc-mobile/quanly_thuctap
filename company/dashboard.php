<?php
// company/dashboard.php - Bảng điều khiển doanh nghiệp
require_once __DIR__ . '/../config/database.php';
require_role('company');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT * FROM companies WHERE user_id = ?");
$st->execute([$user_id]);
$company = $st->fetch();
$company_id = $company['id'];

// Thống kê số tin
$jobs_count = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE company_id = ?");
$jobs_count->execute([$company_id]);
$total_jobs = $jobs_count->fetchColumn();

// Thống kê số hồ sơ ứng tuyển
$apps_stmt = $pdo->prepare("
    SELECT COUNT(*) FROM applications a 
    JOIN jobs j ON a.job_id = j.id 
    WHERE j.company_id = ?
");
$apps_stmt->execute([$company_id]);
$total_apps = $apps_stmt->fetchColumn();

// Số hồ sơ đang chờ duyệt
$pending_apps_stmt = $pdo->prepare("
    SELECT COUNT(*) FROM applications a 
    JOIN jobs j ON a.job_id = j.id 
    WHERE j.company_id = ? AND a.status IN ('Đã nộp', 'Đang xem xét')
");
$pending_apps_stmt->execute([$company_id]);
$pending_apps = $pending_apps_stmt->fetchColumn();

// Danh sách ứng viên mới nhất
$recent_applicants_stmt = $pdo->prepare("
    SELECT a.*, s.full_name as student_name, s.student_code, s.class, s.phone, j.title as job_title
    FROM applications a
    JOIN students s ON a.student_id = s.id
    JOIN jobs j ON a.job_id = j.id
    WHERE j.company_id = ?
    ORDER BY a.applied_at DESC LIMIT 5
");
$recent_applicants_stmt->execute([$company_id]);
$recent_applicants = $recent_applicants_stmt->fetchAll();

$page_title = 'Bảng điều khiển Doanh nghiệp';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card card-custom p-4 bg-info-subtle border border-info-subtle">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h3 class="fw-bold mb-1 text-info-emphasis">Cổng Tuyển Dụng: <?= htmlspecialchars($company['name']) ?></h3>
                    <p class="mb-0 text-secondary">
                        Mã số thuế: <b><?= htmlspecialchars($company['tax_code'] ?: 'Đang cập nhật') ?></b> | Địa chỉ: <b><?= htmlspecialchars($company['address'] ?: 'Đang cập nhật') ?></b>
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= BASE_URL ?>company/post_job.php" class="btn btn-primary fw-semibold">
                        <i class="fa-solid fa-plus me-1"></i> Đăng Tin Tuyển Mới
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Thống kê nhanh -->
<div class="row g-3 mb-4">
    <div class="col-md-4 col-12">
        <div class="card card-custom p-3 text-center border-start border-primary border-4">
            <div class="text-primary mb-1"><i class="fa-solid fa-briefcase fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $total_jobs ?></h4>
            <div class="text-secondary small">Vị trí tuyển dụng đã đăng</div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="card card-custom p-3 text-center border-start border-success border-4">
            <div class="text-success mb-1"><i class="fa-solid fa-users fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $total_apps ?></h4>
            <div class="text-secondary small">Tổng số hồ sơ tiếp nhận</div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="card card-custom p-3 text-center border-start border-warning border-4">
            <div class="text-warning mb-1"><i class="fa-solid fa-hourglass-start fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $pending_apps ?></h4>
            <div class="text-secondary small">Hồ sơ đang chờ xử lý</div>
        </div>
    </div>
</div>

<!-- Danh sách ứng viên mới nộp -->
<div class="card card-custom p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="fa-solid fa-users-viewfinder me-2 text-primary"></i>Hồ Sơ Ứng Tuyển Mới Nhất</h5>
        <a href="<?= BASE_URL ?>company/applicants.php" class="small text-decoration-none">Xem toàn bộ ứng viên</a>
    </div>

    <?php if (empty($recent_applicants)): ?>
        <div class="text-secondary small text-center py-4">Chưa có ứng viên nào nộp hồ sơ.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Họ và tên sinh viên</th>
                        <th>MSSV / Lớp</th>
                        <th>Vị trí ứng tuyển</th>
                        <th>Ngày nộp</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_applicants as $app): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($app['student_name']) ?></div>
                                <div class="text-secondary small"><?= htmlspecialchars($app['phone'] ?: 'Chưa cập nhật') ?></div>
                            </td>
                            <td>
                                <div><?= htmlspecialchars($app['student_code']) ?></div>
                                <div class="text-secondary small"><?= htmlspecialchars($app['class']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($app['job_title']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($app['applied_at'])) ?></td>
                            <td>
                                <?php
                                    $badge = 'bg-secondary';
                                    if ($app['status'] === 'Trúng tuyển') $badge = 'bg-success';
                                    elseif ($app['status'] === 'Hẹn phỏng vấn') $badge = 'bg-info text-dark';
                                    elseif ($app['status'] === 'Từ chối') $badge = 'bg-danger';
                                    elseif ($app['status'] === 'Đang xem xét') $badge = 'bg-warning text-dark';
                                    elseif ($app['status'] === 'Đã nộp') $badge = 'bg-primary';
                                ?>
                                <span class="badge <?= $badge ?>"><?= $app['status'] ?></span>
                            </td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>company/applicants.php" class="btn btn-outline-primary btn-sm">
                                    Xử lý hồ sơ
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
