<?php
// company/post_job.php - Đăng tin tuyển dụng thực tập mới (FR-10)
require_once __DIR__ . '/../config/database.php';
require_role('company');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM companies WHERE user_id = ?");
$st->execute([$user_id]);
$company_id = $st->fetchColumn();

$error = '';
$title = '';
$slots = 2;
$deadline = '';
$description = '';
$requirements = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $semester_id = intval($_POST['semester_id'] ?? 0);
    $slots = intval($_POST['slots'] ?? 1);
    $deadline = $_POST['deadline'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $requirements = trim($_POST['requirements'] ?? '');

    if (empty($title) || empty($deadline) || empty($description) || empty($requirements)) {
        $error = 'Vui lòng điền đầy đủ các thông tin bắt buộc!';
    } elseif ($slots < 1) {
        $error = 'Chỉ tiêu tuyển dụng phải từ 1 sinh viên trở lên!';
    } elseif (strtotime($deadline) < strtotime(date('Y-m-d'))) {
        $error = 'Hạn nộp hồ sơ không được nhỏ hơn ngày hôm nay!';
    } else {
        $sem_val = ($semester_id > 0) ? $semester_id : null;
        $stmt = $pdo->prepare("
            INSERT INTO jobs (company_id, semester_id, title, description, requirements, slots, deadline, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')
        ");
        $stmt->execute([$company_id, $sem_val, $title, $description, $requirements, $slots, $deadline]);

        set_flash('success', 'Đăng tin tuyển dụng thực tập thành công!');
        header('Location: ' . BASE_URL . 'company/jobs.php');
        exit;
    }
}

$semesters = $pdo->query("SELECT id, name FROM semesters WHERE status = 'open' ORDER BY id DESC")->fetchAll();

$page_title = 'Đăng tin tuyển dụng mới';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-custom p-4 shadow-sm">
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Đăng Tin Tuyển Dụng Thực Tập</h4>
            <p class="text-secondary small mb-4">Tin đăng sẽ được hiển thị công khai để sinh viên toàn khoa có thể ứng tuyển</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-medium">Tiêu đề vị trí tuyển dụng: <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" value="<?= htmlspecialchars($title) ?>" placeholder="Ví dụ: Thực tập sinh Lập trình Web Fullstack (PHP/Laravel)" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Đợt thực tập (Học kỳ): <span class="text-danger">*</span></label>
                        <select name="semester_id" class="form-select" required>
                            <?php if (empty($semesters)): ?>
                                <option value="0">-- Chưa có học kỳ mở --</option>
                            <?php else: ?>
                                <?php foreach ($semesters as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= (isset($semester_id) && $semester_id == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Chỉ tiêu tuyển (Số SV):</label>
                        <input type="number" name="slots" class="form-control" value="<?= htmlspecialchars((string)$slots) ?>" min="1" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-medium">Hạn nộp hồ sơ: <span class="text-danger">*</span></label>
                        <input type="date" name="deadline" class="form-control" value="<?= htmlspecialchars($deadline) ?>" min="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Mô tả công việc & Trách nhiệm: <span class="text-danger">*</span></label>
                    <textarea name="description" class="form-control" rows="5" placeholder="- Tham gia phát triển hệ thống...&#10;- Được đào tạo kỹ năng thực tế...&#10;- Mức trợ cấp / Quyền lợi sinh viên nhận được..." required><?= htmlspecialchars($description) ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-medium">Yêu cầu đối với ứng viên: <span class="text-danger">*</span></label>
                    <textarea name="requirements" class="form-control" rows="5" placeholder="- Sinh viên năm 3, năm cuối chuyên ngành CNTT...&#10;- Nắm vững kiến thức lập trình cơ bản...&#10;- Tinh thần chủ động, ham học hỏi..." required><?= htmlspecialchars($requirements) ?></textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="<?= BASE_URL ?>company/jobs.php" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-arrow-left me-1"></i> Quay lại
                    </a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Đăng Tin Tuyển Dụng
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
