<?php
// company/jobs.php - Quản lý tin tuyển dụng của doanh nghiệp (FR-10)
require_once __DIR__ . '/../config/database.php';
require_role('company');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM companies WHERE user_id = ?");
$st->execute([$user_id]);
$company_id = $st->fetchColumn();

// Xử lý đóng hoặc mở lại tin
if (isset($_GET['toggle_status'])) {
    $job_id = intval($_GET['toggle_status']);
    $stmt = $pdo->prepare("SELECT status FROM jobs WHERE id = ? AND company_id = ?");
    $stmt->execute([$job_id, $company_id]);
    $curr_status = $stmt->fetchColumn();

    if ($curr_status) {
        $new_status = ($curr_status === 'approved') ? 'closed' : 'approved';
        $up = $pdo->prepare("UPDATE jobs SET status = ? WHERE id = ?");
        $up->execute([$new_status, $job_id]);
        set_flash('success', 'Cập nhật trạng thái tin tuyển dụng thành công!');
        header('Location: ' . BASE_URL . 'company/jobs.php');
        exit;
    }
}

// Lấy danh sách tin
$stmt = $pdo->prepare("
    SELECT j.*, s.name as semester_name,
           (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as total_applicants
    FROM jobs j
    LEFT JOIN semesters s ON j.semester_id = s.id
    WHERE j.company_id = ?
    ORDER BY j.created_at DESC
");
$stmt->execute([$company_id]);
$jobs = $stmt->fetchAll();

$page_title = 'Quản lý tin tuyển dụng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-list-check text-primary me-2"></i>Quản Lý Tin Tuyển Dụng</h3>
        <p class="text-secondary small mb-0">Theo dõi số lượng ứng viên và điều chỉnh trạng thái các vị trí tuyển</p>
    </div>
    <a href="<?= BASE_URL ?>company/post_job.php" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1"></i> Đăng tin mới
    </a>
</div>

<?php if (empty($jobs)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-solid fa-briefcase fa-3x text-secondary mb-3"></i>
        <h5>Doanh nghiệp chưa đăng tin tuyển dụng nào</h5>
        <p class="text-secondary small mb-3">Hãy tạo tin tuyển dụng để sinh viên có thể xem và ứng tuyển.</p>
        <div>
            <a href="<?= BASE_URL ?>company/post_job.php" class="btn btn-primary btn-sm">Đăng tin ngay</a>
        </div>
    </div>
<?php else: ?>
    <div class="card card-custom p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Tiêu đề vị trí</th>
                        <th>Học kỳ</th>
                        <th>Chỉ tiêu</th>
                        <th>Hạn nộp</th>
                        <th>Số ứng viên</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $job): ?>
                        <tr>
                            <td class="ps-4">
                                <a href="<?= BASE_URL ?>job_detail.php?id=<?= $job['id'] ?>" class="fw-bold text-decoration-none text-body">
                                    <?= htmlspecialchars($job['title']) ?>
                                </a>
                                <div class="text-secondary small">Đăng ngày: <?= date('d/m/Y', strtotime($job['created_at'])) ?></div>
                            </td>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($job['semester_name'] ?: 'Chưa gán') ?></span></td>
                            <td><?= $job['slots'] ?> bạn</td>
                            <td>
                                <span class="<?= strtotime($job['deadline']) < time() ? 'text-danger fw-bold' : '' ?>">
                                    <?= date('d/m/Y', strtotime($job['deadline'])) ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>company/applicants.php?job_id=<?= $job['id'] ?>" class="badge bg-primary-subtle text-primary text-decoration-none">
                                    <i class="fa-solid fa-users me-1"></i> <?= $job['total_applicants'] ?> hồ sơ
                                </a>
                            </td>
                            <td>
                                <?php if ($job['status'] === 'approved'): ?>
                                    <span class="badge bg-success">Đang mở tuyển</span>
                                <?php elseif ($job['status'] === 'closed'): ?>
                                    <span class="badge bg-secondary">Đã đóng</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><?= $job['status'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= BASE_URL ?>company/jobs.php?toggle_status=<?= $job['id'] ?>" class="btn btn-sm <?= $job['status'] === 'approved' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="Đổi trạng thái">
                                    <?= $job['status'] === 'approved' ? '<i class="fa-solid fa-lock me-1"></i>Đóng tin' : '<i class="fa-solid fa-lock-open me-1"></i>Mở lại' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
