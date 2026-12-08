<?php
// lecturer/reports.php - Giảng viên duyệt báo cáo thực tập của sinh viên (FR-20)
require_once __DIR__ . '/../config/database.php';
require_role('lecturer');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM lecturers WHERE user_id = ?");
$st->execute([$user_id]);
$lecturer_id = $st->fetchColumn();

// Xử lý duyệt hoặc yêu cầu sửa báo cáo
if (isset($_GET['action']) && isset($_GET['id'])) {
    $report_id = intval($_GET['id']);
    $action = $_GET['action'];

    if (in_array($action, ['approve', 'reject'], true)) {
        $new_status = ($action === 'approve') ? 'approved' : 'rejected';
        $stmt = $pdo->prepare("
            UPDATE reports r
            JOIN internships i ON r.internship_id = i.id
            SET r.status = ?
            WHERE r.id = ? AND i.lecturer_id = ?
        ");
        $stmt->execute([$new_status, $report_id, $lecturer_id]);

        if ($stmt->rowCount() > 0) {
            $stu = $pdo->prepare("
                SELECT s.user_id, r.title
                FROM reports r
                JOIN internships i ON r.internship_id = i.id
                JOIN internship_registrations ir ON i.registration_id = ir.id
                JOIN students s ON ir.student_id = s.id
                WHERE r.id = ?
            ");
            $stu->execute([$report_id]);
            $stu_info = $stu->fetch();
            if ($stu_info) {
                $status_text = ($new_status === 'approved') ? 'đã được phê duyệt' : 'cần chỉnh sửa lại';
                add_notification($pdo, $stu_info['user_id'], "Cập nhật trạng thái báo cáo", "Báo cáo '{$stu_info['title']}' của bạn $status_text bởi Giảng viên hướng dẫn.");
            }
            set_flash('success', 'Đã cập nhật trạng thái báo cáo thành công!');
        }
    }
    header('Location: ' . BASE_URL . 'lecturer/reports.php');
    exit;
}

// Lấy danh sách báo cáo của sinh viên được phân công
$stmt = $pdo->prepare("
    SELECT r.*, s.full_name as student_name, s.student_code, s.class, c.name as company_name
    FROM reports r
    JOIN internships i ON r.internship_id = i.id
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN students s ON ir.student_id = s.id
    JOIN companies c ON ir.company_id = c.id
    WHERE i.lecturer_id = ?
    ORDER BY r.submitted_at DESC
");
$stmt->execute([$lecturer_id]);
$reports = $stmt->fetchAll();

$page_title = 'Duyệt báo cáo thực tập';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-file-contract text-success me-2"></i>Duyệt Báo Cáo Thực Tập Sinh Viên</h3>
        <p class="text-secondary small mb-0">Kiểm tra và đánh giá các tệp báo cáo tiến độ và báo cáo tốt nghiệp cuối kỳ</p>
    </div>
</div>

<?php if (empty($reports)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-solid fa-folder-open fa-3x text-secondary mb-3"></i>
        <h5>Chưa có báo cáo nào được nộp</h5>
        <p class="text-secondary small mb-0">Khi sinh viên tải lên tệp báo cáo tiến độ hoặc cuối kỳ, dữ liệu sẽ hiển thị ở đây để Thầy/Cô kiểm tra.</p>
    </div>
<?php else: ?>
    <div class="card card-custom p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Sinh viên</th>
                        <th>MSSV / Lớp</th>
                        <th>Tiêu đề báo cáo</th>
                        <th>Loại báo cáo</th>
                        <th>Ngày nộp</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $rp): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold"><?= htmlspecialchars($rp['student_name']) ?></div>
                                <div class="text-secondary small"><?= htmlspecialchars($rp['company_name']) ?></div>
                            </td>
                            <td>
                                <div><b><?= htmlspecialchars($rp['student_code']) ?></b></div>
                                <div class="text-secondary small"><?= htmlspecialchars($rp['class']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-primary"><?= htmlspecialchars($rp['title']) ?></div>
                            </td>
                            <td>
                                <?php if ($rp['type'] === 'progress'): ?>
                                    <span class="badge bg-info-subtle text-info">Tiến độ</span>
                                <?php else: ?>
                                    <span class="badge bg-primary-subtle text-primary">Cuối kỳ</span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= date('d/m/Y H:i', strtotime($rp['submitted_at'])) ?></td>
                            <td>
                                <?php if ($rp['status'] === 'approved'): ?>
                                    <span class="badge bg-success">Đã duyệt</span>
                                <?php elseif ($rp['status'] === 'rejected'): ?>
                                    <span class="badge bg-danger">Cần sửa lại</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Chờ duyệt</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= BASE_URL . htmlspecialchars($rp['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary me-1">
                                    <i class="fa-solid fa-download"></i> Tải về
                                </a>
                                <?php if ($rp['status'] !== 'approved'): ?>
                                    <a href="<?= BASE_URL ?>lecturer/reports.php?action=approve&id=<?= $rp['id'] ?>" class="btn btn-sm btn-success me-1">
                                        <i class="fa-solid fa-check"></i> Duyệt
                                    </a>
                                <?php endif; ?>
                                <?php if ($rp['status'] !== 'rejected'): ?>
                                    <a href="<?= BASE_URL ?>lecturer/reports.php?action=reject&id=<?= $rp['id'] ?>" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-xmark"></i> Trả lại
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
