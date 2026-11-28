<?php
// admin/manage_jobs.php - Kiểm duyệt tin tuyển dụng (FR-29)
require_once __DIR__ . '/../config/database.php';
require_role('admin');

// Xử lý duyệt hoặc từ chối tin
if (isset($_GET['action']) && isset($_GET['id'])) {
    $job_id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'approve') {
        $up = $pdo->prepare("UPDATE jobs SET status = 'approved' WHERE id = ?");
        $up->execute([$job_id]);
        set_flash('success', 'Đã phê duyệt tin tuyển dụng thành công!');
    } elseif ($action === 'reject') {
        $up = $pdo->prepare("UPDATE jobs SET status = 'rejected' WHERE id = ?");
        $up->execute([$job_id]);
        set_flash('warning', 'Đã từ chối tin tuyển dụng!');
    }
    header('Location: ' . BASE_URL . 'admin/manage_jobs.php');
    exit;
}

$stmt = $pdo->query("
    SELECT j.*, c.name as company_name, s.name as semester_name,
           (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as applicants_count
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    LEFT JOIN semesters s ON j.semester_id = s.id
    ORDER BY j.created_at DESC
");
$jobs = $stmt->fetchAll();

$page_title = 'Kiểm duyệt tin tuyển dụng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-check-double text-danger me-2"></i>Kiểm Duyệt Tin Tuyển Dụng</h3>
        <p class="text-secondary small mb-0">Quản trị viên kiểm tra nội dung trước khi cho phép tin hiển thị tới sinh viên</p>
    </div>
</div>

<div class="card card-custom p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Tiêu đề vị trí</th>
                    <th>Doanh nghiệp đăng</th>
                    <th>Học kỳ</th>
                    <th>Chỉ tiêu</th>
                    <th>Hạn nộp</th>
                    <th>Trạng thái</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td class="ps-4">
                            <a href="<?= BASE_URL ?>job_detail.php?id=<?= $job['id'] ?>" target="_blank" class="fw-bold text-decoration-none text-body">
                                <?= htmlspecialchars($job['title']) ?>
                            </a>
                            <div class="text-secondary small">Đăng lúc: <?= date('d/m/Y H:i', strtotime($job['created_at'])) ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($job['company_name']) ?></div>
                        </td>
                        <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($job['semester_name'] ?: 'Chưa gán') ?></span></td>
                        <td><?= $job['slots'] ?> bạn</td>
                        <td><?= date('d/m/Y', strtotime($job['deadline'])) ?></td>
                        <td>
                            <?php if ($job['status'] === 'approved'): ?>
                                <span class="badge bg-success">Đã duyệt</span>
                            <?php elseif ($job['status'] === 'pending'): ?>
                                <span class="badge bg-warning text-dark">Chờ duyệt</span>
                            <?php elseif ($job['status'] === 'rejected'): ?>
                                <span class="badge bg-danger">Từ chối</span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><?= $job['status'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-4">
                            <?php if ($job['status'] !== 'approved'): ?>
                                <a href="<?= BASE_URL ?>admin/manage_jobs.php?action=approve&id=<?= $job['id'] ?>" class="btn btn-sm btn-success">
                                    <i class="fa-solid fa-check me-1"></i> Duyệt
                                </a>
                            <?php endif; ?>
                            <?php if ($job['status'] !== 'rejected'): ?>
                                <a href="<?= BASE_URL ?>admin/manage_jobs.php?action=reject&id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-danger">
                                    <i class="fa-solid fa-xmark me-1"></i> Từ chối
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
