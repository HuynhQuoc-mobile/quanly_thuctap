<?php
// student/reports.php - Nộp báo cáo tiến độ và báo cáo cuối kỳ (FR-20)
require_once __DIR__ . '/../config/database.php';
require_role('student');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
$st->execute([$user_id]);
$student_id = $st->fetchColumn();

// Lấy thông tin thực tập
$intern_stmt = $pdo->prepare("
    SELECT i.*, ir.position, c.name as company_name, l.full_name as lecturer_name
    FROM internships i
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN companies c ON ir.company_id = c.id
    JOIN lecturers l ON i.lecturer_id = l.id
    WHERE ir.student_id = ? AND i.status = 'Đang thực tập'
    LIMIT 1
");
$intern_stmt->execute([$student_id]);
$internship = $intern_stmt->fetch();

$error = '';

// Xử lý nộp báo cáo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_report'])) {
    if (!$internship) {
        $error = 'Bạn chưa có quá trình thực tập chính thức để nộp báo cáo!';
    } else {
        $type = $_POST['type'] ?? 'progress';
        $title = trim($_POST['title'] ?? '');

        if (empty($title)) {
            $error = 'Vui lòng nhập tên tiêu đề báo cáo!';
        } elseif (!isset($_FILES['report_file']) || $_FILES['report_file']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Vui lòng đính kèm tệp báo cáo (PDF hoặc Word)!';
        } else {
            $ext = strtolower(pathinfo($_FILES['report_file']['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf', 'doc', 'docx'];

            if (!in_array($ext, $allowed)) {
                $error = 'Chỉ chấp nhận tệp định dạng PDF, DOC hoặc DOCX!';
            } elseif ($_FILES['report_file']['size'] > 10 * 1024 * 1024) {
                $error = 'Dung lượng tệp không được vượt quá 10 MB!';
            } else {
                $upload_dir = __DIR__ . '/../uploads/reports/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                $file_name = 'BaoCao_' . $student_id . '_' . $type . '_' . time() . '.' . $ext;
                $file_path = 'uploads/reports/' . $file_name;

                if (move_uploaded_file($_FILES['report_file']['tmp_name'], $upload_dir . $file_name)) {
                    $ins = $pdo->prepare("INSERT INTO reports (internship_id, type, title, file_path, status) VALUES (?, ?, ?, ?, 'pending')");
                    $ins->execute([$internship['id'], $type, $title, $file_path]);

                    set_flash('success', 'Nộp tệp báo cáo thành công! Giảng viên hướng dẫn sẽ kiểm tra và phản hồi.');
                    header('Location: ' . BASE_URL . 'student/reports.php');
                    exit;
                } else {
                    $error = 'Không thể lưu file trên máy chủ!';
                }
            }
        }
    }
}

// Lấy danh sách báo cáo đã nộp
$reports = [];
if ($internship) {
    $r_stmt = $pdo->prepare("SELECT * FROM reports WHERE internship_id = ? ORDER BY submitted_at DESC");
    $r_stmt->execute([$internship['id']]);
    $reports = $r_stmt->fetchAll();
}

$page_title = 'Nộp báo cáo thực tập';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-file-lines text-primary me-2"></i>Báo Cáo Thực Tập Tốt Nghiệp</h3>
        <p class="text-secondary small mb-0">Nộp báo cáo tiến độ và báo cáo tổng kết cuối kỳ (FR-20)</p>
    </div>
    <?php if ($internship): ?>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#reportModal">
            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Tải lên báo cáo mới
        </button>
    <?php endif; ?>
</div>

<?php if (!$internship): ?>
    <div class="alert alert-warning">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>
        Bạn hiện chưa có quá trình thực tập chính thức nào ở trạng thái "Đang thực tập".
    </div>
<?php else: ?>
    <!-- Danh sách báo cáo đã nộp -->
    <?php if (empty($reports)): ?>
        <div class="card card-custom p-5 text-center">
            <i class="fa-solid fa-folder-open fa-3x text-secondary mb-3"></i>
            <h5>Bạn chưa nộp tệp báo cáo nào</h5>
            <p class="text-secondary small mb-3">Hãy chuẩn bị file Báo cáo tiến độ (Word/PDF) và nộp lên hệ thống để Giảng viên theo dõi.</p>
            <div>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#reportModal">
                    <i class="fa-solid fa-cloud-arrow-up me-1"></i> Nộp báo cáo ngay
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="card card-custom p-0 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Tên tiêu đề báo cáo</th>
                            <th>Loại báo cáo</th>
                            <th>Ngày nộp</th>
                            <th>Trạng thái duyệt</th>
                            <th class="text-end pe-4">Tải về</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $rp): ?>
                            <tr>
                                <td class="ps-4 fw-bold"><?= htmlspecialchars($rp['title']) ?></td>
                                <td>
                                    <?php if ($rp['type'] === 'progress'): ?>
                                        <span class="badge bg-info-subtle text-info">Báo cáo tiến độ giữa kỳ</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary">Báo cáo cuối kỳ tốt nghiệp</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($rp['submitted_at'])) ?></td>
                                <td>
                                    <?php if ($rp['status'] === 'approved'): ?>
                                        <span class="badge bg-success">Đã phê duyệt</span>
                                    <?php elseif ($rp['status'] === 'rejected'): ?>
                                        <span class="badge bg-danger">Yêu cầu sửa lại</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Chờ GV duyệt</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="<?= BASE_URL . htmlspecialchars($rp['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="fa-solid fa-download me-1"></i> Tải về tệp
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Modal Nộp Báo Cáo Mới -->
    <div class="modal fade" id="reportModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="submit_report" value="1">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            <i class="fa-solid fa-file-arrow-up me-2 text-primary"></i>Nộp Báo Cáo Thực Tập
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-medium">Loại báo cáo: <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                <option value="progress">Báo cáo tiến độ giữa kỳ</option>
                                <option value="final">Báo cáo tổng kết cuối kỳ (Khóa luận)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Tiêu đề báo cáo: <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="Ví dụ: Báo cáo thực tập giữa kỳ - FPT Software" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Đính kèm tệp báo cáo (PDF, DOC, DOCX - Tối đa 10MB): <span class="text-danger">*</span></label>
                            <input type="file" name="report_file" class="form-control" accept=".pdf,.doc,.docx" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Tải Lên Báo Cáo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
