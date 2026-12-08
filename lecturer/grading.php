<?php
// lecturer/grading.php - Đánh giá và tổng hợp điểm thực tập (FR-25, Mục 4.10)
require_once __DIR__ . '/../config/database.php';
require_role('lecturer');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM lecturers WHERE user_id = ?");
$st->execute([$user_id]);
$lecturer_id = $st->fetchColumn();

$internship_id = intval($_GET['internship_id'] ?? 0);

// Lấy thông tin sinh viên và thực tập
$stmt = $pdo->prepare("
    SELECT i.*, s.full_name, s.student_code, s.class, c.name as company_name, ir.position,
           ev.company_score, ev.company_comment, ev.lecturer_score, ev.lecturer_comment, ev.final_score
    FROM internships i
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN students s ON ir.student_id = s.id
    JOIN companies c ON ir.company_id = c.id
    LEFT JOIN evaluations ev ON i.id = ev.internship_id
    WHERE i.id = ? AND i.lecturer_id = ?
");
$stmt->execute([$internship_id, $lecturer_id]);
$intern = $stmt->fetch();

if (!$intern) {
    set_flash('danger', 'Không tìm thấy thông tin sinh viên thực tập!');
    header('Location: ' . BASE_URL . 'lecturer/students.php');
    exit;
}

$error = '';

// Xử lý lưu điểm đánh giá
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lecturer_score = floatval($_POST['lecturer_score'] ?? 0);
    $lecturer_comment = trim($_POST['lecturer_comment'] ?? '');
    $company_score = floatval($_POST['company_score'] ?? ($intern['company_score'] ?: 8.0));
    $company_comment = trim($_POST['company_comment'] ?? ($intern['company_comment'] ?: ''));

    if ($lecturer_score < 0 || $lecturer_score > 10 || $company_score < 0 || $company_score > 10) {
        $error = 'Điểm số phải nằm trong thang điểm từ 0.0 đến 10.0!';
    } else {
        // Công thức tính điểm tổng kết: 40% Điểm Doanh Nghiệp + 60% Điểm Giảng Viên (theo Mục 4.10)
        $final_score = round(($company_score * 0.4) + ($lecturer_score * 0.6), 2);

        $save = $pdo->prepare("
            INSERT INTO evaluations (internship_id, company_score, company_comment, lecturer_score, lecturer_comment, final_score)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                company_score = VALUES(company_score),
                company_comment = VALUES(company_comment),
                lecturer_score = VALUES(lecturer_score),
                lecturer_comment = VALUES(lecturer_comment),
                final_score = VALUES(final_score)
        ");
        $save->execute([$internship_id, $company_score, $company_comment, $lecturer_score, $lecturer_comment, $final_score]);

        set_flash('success', "Đã lưu điểm thành công! Điểm tổng kết: $final_score / 10");
        header('Location: ' . BASE_URL . 'lecturer/students.php');
        exit;
    }
}

$page_title = 'Chấm điểm sinh viên: ' . $intern['full_name'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-custom p-4 shadow-sm">
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-award text-success me-2"></i>Đánh Giá & Chấm Điểm Thực Tập</h4>
            <p class="text-secondary small mb-4">Tổng hợp điểm từ Doanh nghiệp (40%) và Điểm Giảng viên hướng dẫn (60%)</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Thông tin sinh viên -->
            <div class="p-3 bg-body-tertiary rounded-3 border mb-4">
                <div class="row g-2 small">
                    <div class="col-md-6"><b>Họ và tên:</b> <?= htmlspecialchars($intern['full_name']) ?></div>
                    <div class="col-md-6"><b>MSSV:</b> <?= htmlspecialchars($intern['student_code']) ?> (<?= htmlspecialchars($intern['class']) ?>)</div>
                    <div class="col-md-6"><b>Doanh nghiệp:</b> <?= htmlspecialchars($intern['company_name']) ?></div>
                    <div class="col-md-6"><b>Vị trí thực tập:</b> <?= htmlspecialchars($intern['position']) ?></div>
                </div>
            </div>

            <form method="POST" action="">
                <!-- Phần điểm Doanh nghiệp -->
                <div class="card p-3 mb-3 border-info-subtle bg-info-subtle">
                    <h6 class="fw-bold text-info-emphasis mb-2"><i class="fa-solid fa-building me-1"></i> 1. Đánh giá từ Doanh nghiệp (Trọng số 40%)</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Điểm doanh nghiệp (0 - 10):</label>
                            <input type="number" step="0.1" min="0" max="10" name="company_score" class="form-control" value="<?= htmlspecialchars($intern['company_score'] ?? '8.5') ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-medium">Nhận xét của Doanh nghiệp:</label>
                            <input type="text" name="company_comment" class="form-control" value="<?= htmlspecialchars($intern['company_comment'] ?? 'Sinh viên tiếp thu nhanh, hòa đồng, hoàn thành tốt nhiệm vụ được giao.') ?>">
                        </div>
                    </div>
                </div>

                <!-- Phần điểm Giảng viên -->
                <div class="card p-3 mb-4 border-success-subtle bg-success-subtle">
                    <h6 class="fw-bold text-success-emphasis mb-2"><i class="fa-solid fa-chalkboard-user me-1"></i> 2. Đánh giá của Giảng viên hướng dẫn (Trọng số 60%)</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-medium">Điểm GVHD (0 - 10): <span class="text-danger">*</span></label>
                            <input type="number" step="0.1" min="0" max="10" name="lecturer_score" class="form-control" value="<?= htmlspecialchars($intern['lecturer_score'] ?? '9.0') ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-medium">Nhận xét chi tiết của Thầy/Cô: <span class="text-danger">*</span></label>
                            <textarea name="lecturer_comment" class="form-control" rows="3" placeholder="Đánh giá thái độ nộp nhật ký, tinh thần học hỏi, chất lượng báo cáo..." required><?= htmlspecialchars($intern['lecturer_comment'] ?? 'Sinh viên nghiêm túc thực hiện nộp nhật ký đúng hạn, tiến độ đồ án đạt yêu cầu.') ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="<?= BASE_URL ?>lecturer/students.php" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Quay lại
                    </a>
                    <button type="submit" class="btn btn-success px-4 fw-semibold">
                        <i class="fa-solid fa-calculator me-1"></i> Tính Điểm & Hoàn Tất
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
