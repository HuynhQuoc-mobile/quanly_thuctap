<?php
// lecturer/diaries.php - Theo dõi và nhận xét nhật ký tuần (FR-24)
require_once __DIR__ . '/../config/database.php';
require_role('lecturer');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM lecturers WHERE user_id = ?");
$st->execute([$user_id]);
$lecturer_id = $st->fetchColumn();

// Xử lý giảng viên gửi nhận xét & duyệt nhật ký
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    $diary_id = intval($_POST['diary_id']);
    $feedback = trim($_POST['feedback'] ?? '');
    $status = $_POST['status'] ?? 'Đã duyệt';

    $up = $pdo->prepare("
        UPDATE diaries d
        JOIN internships i ON d.internship_id = i.id
        SET d.feedback = ?, d.status = ?
        WHERE d.id = ? AND i.lecturer_id = ?
    ");
    $up->execute([$feedback, $status, $diary_id, $lecturer_id]);

    // Gửi thông báo tới sinh viên
    $stu = $pdo->prepare("SELECT s.user_id, d.week_no, l.full_name as lecturer_name 
                          FROM diaries d 
                          JOIN internships i ON d.internship_id = i.id 
                          JOIN internship_registrations ir ON i.registration_id = ir.id 
                          JOIN students s ON ir.student_id = s.id 
                          JOIN lecturers l ON i.lecturer_id = l.id 
                          WHERE d.id = ?");
    $stu->execute([$diary_id]);
    $stu_info = $stu->fetch();
    if ($stu_info) {
        add_notification($pdo, $stu_info['user_id'], "GVHD đã nhận xét nhật ký Tuần {$stu_info['week_no']}!", "Thầy/Cô {$stu_info['lecturer_name']} vừa gửi nhận xét cho nhật ký thực tập của bạn. Trạng thái: $status.");
    }

    set_flash('success', 'Đã lưu nhận xét và cập nhật trạng thái nhật ký tuần!');
    header('Location: ' . BASE_URL . 'lecturer/diaries.php');
    exit;
}

$internship_filter = intval($_GET['internship_id'] ?? 0);

$sql = "
    SELECT d.*, s.full_name as student_name, s.student_code, s.class, c.name as company_name
    FROM diaries d
    JOIN internships i ON d.internship_id = i.id
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN students s ON ir.student_id = s.id
    JOIN companies c ON ir.company_id = c.id
    WHERE i.lecturer_id = ?
";
$params = [$lecturer_id];

if ($internship_filter > 0) {
    $sql .= " AND i.id = ?";
    $params[] = $internship_filter;
}

$sql .= " ORDER BY d.submitted_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$diaries = $stmt->fetchAll();

$page_title = 'Nhận xét nhật ký thực tập';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-book-journal-whills text-success me-2"></i>Nhận Xét Nhật Ký Thực Tập Tuần</h3>
        <p class="text-secondary small mb-0">Theo dõi tiến độ học tập và ghi nhận xét đánh giá cho từng sinh viên</p>
    </div>
</div>

<?php if (empty($diaries)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-solid fa-inbox fa-3x text-secondary mb-3"></i>
        <h5>Chưa có nhật ký nào được nộp</h5>
        <p class="text-secondary small mb-0">Khi sinh viên nộp nhật ký theo tuần, dữ liệu sẽ hiển thị ở đây để Thầy/Cô nhận xét.</p>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($diaries as $d): ?>
            <div class="col-12">
                <div class="card card-custom p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="fw-bold mb-1 text-primary">
                                <?= htmlspecialchars($d['student_name']) ?> (<?= htmlspecialchars($d['student_code']) ?> - <?= htmlspecialchars($d['class']) ?>)
                            </h5>
                            <div class="text-secondary small">
                                <i class="fa-solid fa-building me-1"></i> Thực tập tại: <b><?= htmlspecialchars($d['company_name']) ?></b> | 
                                <span class="badge bg-primary-subtle text-primary">Tuần <?= $d['week_no'] ?></span>
                            </div>
                        </div>
                        <?php
                            $badge = 'bg-primary';
                            if ($d['status'] === 'Đã duyệt') $badge = 'bg-success';
                            elseif ($d['status'] === 'Yêu cầu bổ sung') $badge = 'bg-warning text-dark';
                        ?>
                        <span class="badge <?= $badge ?> px-3 py-2"><?= $d['status'] ?></span>
                    </div>

                    <div class="text-secondary small mb-3">
                        <i class="fa-regular fa-clock me-1"></i> Ngày sinh viên nộp: <?= date('d/m/Y H:i', strtotime($d['submitted_at'])) ?>
                    </div>

                    <!-- Nội dung sinh viên nộp -->
                    <div class="p-3 bg-body-tertiary rounded-3 border mb-3">
                        <h6 class="fw-bold small text-secondary mb-1">Nội dung báo cáo công việc của sinh viên:</h6>
                        <p class="mb-0 text-body" style="white-space: pre-line;"><?= htmlspecialchars($d['content']) ?></p>
                        <?php if ($d['file_path']): ?>
                            <div class="mt-2 pt-2 border-top">
                                <a href="<?= BASE_URL . htmlspecialchars($d['file_path']) ?>" target="_blank" class="small text-decoration-none">
                                    <i class="fa-solid fa-paperclip me-1"></i> Xem minh chứng đính kèm
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Form nhận xét của giảng viên -->
                    <form method="POST" action="" class="p-3 bg-success-subtle border border-success rounded-3">
                        <input type="hidden" name="submit_feedback" value="1">
                        <input type="hidden" name="diary_id" value="<?= $d['id'] ?>">

                        <label class="form-label fw-bold text-success-emphasis small">
                            <i class="fa-solid fa-pen-fancy me-1"></i> Nhận xét & Đánh giá của Giảng viên hướng dẫn:
                        </label>
                        <textarea name="feedback" class="form-control mb-2" rows="2" placeholder="Ghi nhận xét, định hướng hoặc yêu cầu sinh viên bổ sung..." required><?= htmlspecialchars($d['feedback'] ?? '') ?></textarea>

                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <label class="small fw-medium">Trạng thái:</label>
                                <select name="status" class="form-select form-select-sm" style="width: auto;">
                                    <option value="Đã duyệt" <?= $d['status'] === 'Đã duyệt' ? 'selected' : '' ?>>✅ Đã duyệt</option>
                                    <option value="Yêu cầu bổ sung" <?= $d['status'] === 'Yêu cầu bổ sung' ? 'selected' : '' ?>>⚠️ Yêu cầu bổ sung</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Nhận Xét
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
