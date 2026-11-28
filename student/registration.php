<?php
// student/registration.php - Đăng ký nơi thực tập (FR-18)
require_once __DIR__ . '/../config/database.php';
require_role('student');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM students WHERE user_id = ?");
$st->execute([$user_id]);
$student_id = $st->fetchColumn();

$error = '';
$success = '';

// Xử lý nộp đơn đăng ký nơi thực tập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_registration'])) {
    $company_id = intval($_POST['company_id'] ?? 0);
    $semester_id = intval($_POST['semester_id'] ?? 0);
    $position = trim($_POST['position'] ?? '');

    if (empty($position) || $company_id <= 0 || $semester_id <= 0) {
        $error = 'Vui lòng điền đầy đủ thông tin vị trí, doanh nghiệp và học kỳ thực tập!';
    } else {
        // Kiểm tra sinh viên đã có đơn Chờ duyệt hoặc Đã duyệt trong học kỳ này chưa
        $dup_chk = $pdo->prepare("SELECT id FROM internship_registrations WHERE student_id = ? AND semester_id = ? AND status IN ('Chờ duyệt', 'Đã duyệt')");
        $dup_chk->execute([$student_id, $semester_id]);
        if ($dup_chk->fetch()) {
            $error = 'Bạn đã có đơn đăng ký thực tập trong học kỳ này rồi (đang chờ duyệt hoặc đã được duyệt)!';
        } else {
            $upload = handle_file_upload('confirmation_file', 'confirmations', 'XacNhan_' . $student_id, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'], 5, false);
            if ($upload['error']) {
                $error = $upload['error'];
            } else {
                $ins = $pdo->prepare("INSERT INTO internship_registrations (student_id, semester_id, company_id, position, confirmation_file, status) VALUES (?, ?, ?, ?, ?, 'Chờ duyệt')");
                $ins->execute([$student_id, $semester_id, $company_id, $position, $upload['path']]);

                set_flash('success', 'Nộp đơn đăng ký nơi thực tập thành công! Đang chờ Khoa / Giảng viên phê duyệt.');
                header('Location: ' . BASE_URL . 'student/registration.php');
                exit;
            }
        }
    }
}

// Lấy danh sách đăng ký của sinh viên
$stmt = $pdo->prepare("
    SELECT ir.*, c.name as company_name, s.name as semester_name, u.email as approver_email
    FROM internship_registrations ir
    JOIN companies c ON ir.company_id = c.id
    JOIN semesters s ON ir.semester_id = s.id
    LEFT JOIN users u ON ir.approved_by = u.id
    WHERE ir.student_id = ?
    ORDER BY ir.created_at DESC
");
$stmt->execute([$student_id]);
$registrations = $stmt->fetchAll();

// Lấy danh sách công ty và học kỳ đang mở
$companies = $pdo->query("SELECT id, name FROM companies WHERE status = 'approved' ORDER BY name ASC")->fetchAll();
$semesters = $pdo->query("SELECT id, name FROM semesters WHERE status = 'open' ORDER BY id DESC")->fetchAll();

$page_title = 'Đăng ký nơi thực tập';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-file-contract text-primary me-2"></i>Đăng Ký Nơi Thực Tập</h3>
        <p class="text-secondary small mb-0">Khai báo doanh nghiệp tiếp nhận thực tập để nhà trường phê duyệt và phân công giảng viên</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#regModal">
        <i class="fa-solid fa-plus me-1"></i> Làm đơn đăng ký mới
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (empty($registrations)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-solid fa-building-circle-check fa-3x text-secondary mb-3"></i>
        <h5>Bạn chưa gửi đơn đăng ký nơi thực tập nào</h5>
        <p class="text-secondary small mb-3">Sau khi trúng tuyển hoặc có giấy tiếp nhận của doanh nghiệp, hãy bấm nút đăng ký bên dưới.</p>
        <div>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#regModal">
                <i class="fa-solid fa-plus me-1"></i> Điền đơn đăng ký ngay
            </button>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($registrations as $r): ?>
            <div class="col-12">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="fw-bold mb-1 text-primary"><?= htmlspecialchars($r['position']) ?></h5>
                            <div class="text-secondary small">
                                <i class="fa-solid fa-building me-1"></i> <b><?= htmlspecialchars($r['company_name']) ?></b> | 
                                <i class="fa-solid fa-calendar me-1"></i> <?= htmlspecialchars($r['semester_name']) ?>
                            </div>
                        </div>
                        <?php
                            $badge = 'bg-warning text-dark';
                            if ($r['status'] === 'Đã duyệt') $badge = 'bg-success';
                            elseif ($r['status'] === 'Từ chối') $badge = 'bg-danger';
                        ?>
                        <span class="badge <?= $badge ?> px-3 py-2"><?= $r['status'] ?></span>
                    </div>

                    <div class="text-secondary small mb-2">
                        <i class="fa-regular fa-clock me-1"></i> Ngày gửi đơn: <?= date('d/m/Y H:i', strtotime($r['created_at'])) ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top">
                        <?php if ($r['confirmation_file']): ?>
                            <a href="<?= BASE_URL . htmlspecialchars($r['confirmation_file']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                                <i class="fa-solid fa-paperclip me-1"></i> Xem tệp tiếp nhận
                            </a>
                        <?php endif; ?>

                        <?php if ($r['status'] === 'Đã duyệt'): ?>
                            <a href="<?= BASE_URL ?>student/print_referral.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-success btn-sm fw-semibold">
                                <i class="fa-solid fa-print me-1"></i> In Giấy Giới Thiệu Thực Tập (ĐH Quy Nhơn)
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Đăng Ký Mới Nâng Cấp -->
<div class="modal fade" id="regModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="submit_registration" value="1">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-file-pen me-2"></i>Đăng Ký Nơi Thực Tập Mới
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Đợt thực tập (Học kỳ): <span class="text-danger">*</span></label>
                            <select name="semester_id" class="form-select" required>
                                <?php foreach ($semesters as $s): ?>
                                    <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Doanh nghiệp tiếp nhận: <span class="text-danger">*</span></label>
                            <select name="company_id" class="form-select" required>
                                <option value="">-- Chọn doanh nghiệp đối tác --</option>
                                <?php foreach ($companies as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Vị trí thực tập: <span class="text-danger">*</span></label>
                        <input type="text" name="position" class="form-control" placeholder="Ví dụ: Lập trình viên PHP Fullstack / Tester / AI Engineer" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Thời gian dự kiến bắt đầu:</label>
                            <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Thời gian dự kiến kết thúc:</label>
                            <input type="date" name="end_date" class="form-control" value="<?= date('Y-m-d', strtotime('+8 weeks')) ?>">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small">Giấy tiếp nhận / Hợp đồng thực tập (nếu có):</label>
                        <input type="file" name="confirmation_file" class="form-control">
                        <div class="text-secondary small mt-1">(Tải lên ảnh chụp giấy xác nhận hoặc hợp đồng tiếp nhận từ công ty)</div>
                    </div>
                </div>
                <div class="modal-footer bg-body-tertiary">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Gửi Đăng Ký Phê Duyệt
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
