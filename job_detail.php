<?php
// job_detail.php - Chi tiết tin tuyển dụng & Nộp CV (FR-08, FR-16)
require_once __DIR__ . '/config/database.php';

$job_id = intval($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT j.*, c.name as company_name, c.tax_code, c.address as company_address, 
           c.website as company_website, c.description as company_desc, c.logo,
           s.name as semester_name
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    LEFT JOIN semesters s ON j.semester_id = s.id
    WHERE j.id = ? AND j.status = 'approved'
");
$stmt->execute([$job_id]);
$job = $stmt->fetch();

if (!$job) {
    set_flash('danger', 'Tin tuyển dụng không tồn tại hoặc đã bị gỡ!');
    header('Location: ' . BASE_URL . 'jobs.php');
    exit;
}

$is_student = isset($_SESSION['role']) && $_SESSION['role'] === 'student';
$has_applied = false;
$student_id = null;

if ($is_student) {
    $st = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
    $st->execute([$_SESSION['user_id']]);
    $student_id = $st->fetchColumn();

    if ($student_id) {
        $chk = $pdo->prepare("SELECT id, status, applied_at FROM applications WHERE job_id = ? AND student_id = ?");
        $chk->execute([$job_id, $student_id]);
        $existing_app = $chk->fetch();
        if ($existing_app) {
            $has_applied = true;
        }
    }
}

// Xử lý nộp đơn ứng tuyển (FR-16)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_job'])) {
    if (!$is_student) {
        set_flash('warning', 'Vui lòng đăng nhập bằng tài khoản Sinh viên để nộp hồ sơ!');
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }

    if ($has_applied) {
        $error = 'Bạn đã nộp hồ sơ ứng tuyển vào vị trí này rồi!';
    } else {
        $cover_letter = trim($_POST['cover_letter'] ?? '');
        $cv_path = '';

        // Xử lý tải lên tệp CV (PDF / DOCX, tối đa 5MB)
        if (isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['cv_file']['tmp_name'];
            $file_name = $_FILES['cv_file']['name'];
            $file_size = $_FILES['cv_file']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_ext = ['pdf', 'doc', 'docx'];
            if (!in_array($file_ext, $allowed_ext)) {
                $error = 'Chỉ chấp nhận tệp định dạng PDF, DOC hoặc DOCX!';
            } elseif ($file_size > 5 * 1024 * 1024) {
                $error = 'Dung lượng tệp CV không được vượt quá 5 MB!';
            } else {
                $upload_dir = __DIR__ . '/uploads/cvs/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                $new_file_name = 'CV_' . $student_id . '_' . time() . '.' . $file_ext;
                $target_path = $upload_dir . $new_file_name;

                if (move_uploaded_file($file_tmp, $target_path)) {
                    $cv_path = 'uploads/cvs/' . $new_file_name;
                } else {
                    $error = 'Không thể lưu tệp CV tải lên máy chủ!';
                }
            }
        } else {
            $error = 'Vui lòng đính kèm tệp CV ứng tuyển!';
        }

        if (empty($error)) {
            $ins = $pdo->prepare("INSERT INTO applications (job_id, student_id, cv_path, cover_letter, status) VALUES (?, ?, ?, ?, 'Đã nộp')");
            $ins->execute([$job_id, $student_id, $cv_path, $cover_letter]);

            set_flash('success', 'Nộp hồ sơ ứng tuyển thành công! Bạn có thể theo dõi tiến độ trong Bảng điều khiển.');
            header('Location: ' . BASE_URL . 'student/my_applications.php');
            exit;
        }
    }
}

$page_title = $job['title'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-custom p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                    <i class="fa-solid fa-users me-1"></i> Số lượng tuyển: <?= $job['slots'] ?> sinh viên
                </span>
                <span class="text-danger fw-semibold">
                    <i class="fa-regular fa-clock me-1"></i> Hạn chót: <?= date('d/m/Y', strtotime($job['deadline'])) ?>
                </span>
            </div>

            <h3 class="fw-bold mb-2"><?= htmlspecialchars($job['title']) ?></h3>
            <div class="text-primary fw-medium mb-3">
                <i class="fa-solid fa-building me-1"></i> <?= htmlspecialchars($job['company_name']) ?>
            </div>

            <hr>

            <h5 class="fw-bold mt-4 mb-3 text-primary"><i class="fa-solid fa-file-lines me-2"></i>Mô Tả Công Việc</h5>
            <div class="text-body mb-4" style="white-space: pre-line; line-height: 1.7;">
                <?= htmlspecialchars($job['description']) ?>
            </div>

            <h5 class="fw-bold mb-3 text-primary"><i class="fa-solid fa-user-check me-2"></i>Yêu Cầu Ứng Viên</h5>
            <div class="text-body mb-4" style="white-space: pre-line; line-height: 1.7;">
                <?= htmlspecialchars($job['requirements']) ?>
            </div>

            <div class="mt-4 pt-3 border-top">
                <?php if ($has_applied): ?>
                    <div class="alert alert-info d-flex align-items-center">
                        <i class="fa-solid fa-circle-check fa-2x me-3"></i>
                        <div>
                            <b>Bạn đã nộp hồ sơ vào vị trí này!</b><br>
                            Trạng thái hiện tại: <span class="badge bg-primary"><?= $existing_app['status'] ?></span>
                            (Nộp lúc: <?= date('d/m/Y H:i', strtotime($existing_app['applied_at'])) ?>)
                        </div>
                    </div>
                <?php else: ?>
                    <button type="button" class="btn btn-primary btn-lg px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#applyModal">
                        <i class="fa-solid fa-paper-plane me-2"></i> Nộp Hồ Sơ Ứng Tuyển
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Thông tin doanh nghiệp bên phải -->
    <div class="col-lg-4">
        <div class="card card-custom p-4 sticky-top" style="top: 80px;">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-circle-info me-2 text-primary"></i>Thông Tin Doanh Nghiệp</h5>
            <div class="mb-3">
                <h6 class="fw-bold mb-1"><?= htmlspecialchars($job['company_name']) ?></h6>
                <?php if ($job['tax_code']): ?>
                    <div class="text-secondary small">Mã số thuế: <?= htmlspecialchars($job['tax_code']) ?></div>
                <?php endif; ?>
            </div>

            <ul class="list-unstyled small mb-3">
                <li class="mb-2">
                    <i class="fa-solid fa-location-dot text-danger me-2"></i>
                    <?= htmlspecialchars($job['company_address']) ?>
                </li>
                <?php if ($job['company_website']): ?>
                    <li class="mb-2">
                        <i class="fa-solid fa-globe text-primary me-2"></i>
                        <a href="<?= htmlspecialchars($job['company_website']) ?>" target="_blank" class="text-decoration-none">
                            <?= htmlspecialchars($job['company_website']) ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="text-secondary small border-top pt-3">
                <p class="mb-0"><?= nl2br(htmlspecialchars($job['company_desc'])) ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Nộp CV Ứng Tuyển (FR-16) -->
<div class="modal fade" id="applyModal" tabindex="-1" aria-labelledby="applyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="apply_job" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="applyModalLabel">
                        <i class="fa-solid fa-file-arrow-up me-2 text-primary"></i>Nộp Hồ Sơ Ứng Tuyển
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (!$is_student): ?>
                        <div class="alert alert-warning mb-0">
                            Bạn cần <a href="<?= BASE_URL ?>login.php" class="fw-bold">đăng nhập tài khoản Sinh viên</a> để ứng tuyển vị trí này.
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Vị trí ứng tuyển:</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($job['title']) ?>" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Đính kèm tệp CV (PDF / DOCX, tối đa 5MB) <span class="text-danger">*</span></label>
                            <input type="file" name="cv_file" class="form-control" accept=".pdf,.doc,.docx" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium">Thư giới thiệu / Lời nhắn tới nhà tuyển dụng:</label>
                            <textarea name="cover_letter" class="form-control" rows="4" placeholder="Giới thiệu bản thân, kỹ năng và lý do muốn thực tập tại quý công ty..."></textarea>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <?php if ($is_student): ?>
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="fa-solid fa-paper-plane me-1"></i> Gửi Hồ Sơ
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
