<?php
// lecturer/dashboard.php - Bảng điều khiển giảng viên hướng dẫn (FR-22)
require_once __DIR__ . '/../config/database.php';
require_role('lecturer');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT * FROM lecturers WHERE user_id = ?");
$st->execute([$user_id]);
$lecturer = $st->fetch();
$lecturer_id = $lecturer['id'];

// Thống kê sinh viên được phân công hướng dẫn
$assigned_stmt = $pdo->prepare("SELECT COUNT(*) FROM internships WHERE lecturer_id = ?");
$assigned_stmt->execute([$lecturer_id]);
$total_assigned = $assigned_stmt->fetchColumn();

// Nhật ký tuần đang chờ giảng viên nhận xét
$pending_diaries_stmt = $pdo->prepare("
    SELECT COUNT(*) FROM diaries d
    JOIN internships i ON d.internship_id = i.id
    WHERE i.lecturer_id = ? AND d.status = 'Chờ nhận xét'
");
$pending_diaries_stmt->execute([$lecturer_id]);
$pending_diaries = $pending_diaries_stmt->fetchColumn();

// Đăng ký nơi thực tập đang chờ duyệt
$pending_regs_stmt = $pdo->prepare("SELECT COUNT(*) FROM internship_registrations WHERE status = 'Chờ duyệt'");
$pending_regs_stmt->execute();
$pending_regs = $pending_regs_stmt->fetchColumn();

// Danh sách sinh viên đang hướng dẫn
$students_stmt = $pdo->prepare("
    SELECT i.*, s.full_name, s.student_code, s.class, s.phone, c.name as company_name, ir.position,
           (SELECT COUNT(*) FROM diaries WHERE internship_id = i.id) as diaries_submitted
    FROM internships i
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN students s ON ir.student_id = s.id
    JOIN companies c ON ir.company_id = c.id
    WHERE i.lecturer_id = ?
    ORDER BY i.id DESC
");
$students_stmt->execute([$lecturer_id]);
$my_students = $students_stmt->fetchAll();

$page_title = 'Cổng Giảng Viên Hướng Dẫn';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card card-custom p-4 bg-success-subtle border border-success-subtle">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h3 class="fw-bold mb-1 text-success-emphasis">Giảng Viên: <?= htmlspecialchars($lecturer['full_name']) ?></h3>
                    <p class="mb-0 text-secondary">
                        Mã GV: <b><?= htmlspecialchars($lecturer['lecturer_code']) ?></b> | Bộ môn: <b><?= htmlspecialchars($lecturer['department']) ?></b> | Email: <b><?= htmlspecialchars($lecturer['email']) ?></b>
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= BASE_URL ?>lecturer/diaries.php" class="btn btn-success fw-semibold">
                        <i class="fa-solid fa-comment-dots me-1"></i> Nhận Xét Nhật Ký Tuần
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 3 Thẻ thống kê -->
<div class="row g-3 mb-4">
    <div class="col-md-4 col-12">
        <div class="card card-custom p-3 text-center border-start border-success border-4">
            <div class="text-success mb-1"><i class="fa-solid fa-user-graduate fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $total_assigned ?></h4>
            <div class="text-secondary small">Sinh viên hướng dẫn</div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="card card-custom p-3 text-center border-start border-warning border-4">
            <div class="text-warning mb-1"><i class="fa-solid fa-book-open-reader fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $pending_diaries ?></h4>
            <div class="text-secondary small">Nhật ký chờ nhận xét</div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="card card-custom p-3 text-center border-start border-primary border-4">
            <div class="text-primary mb-1"><i class="fa-solid fa-file-circle-check fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $pending_regs ?></h4>
            <div class="text-secondary small">Đơn đăng ký chờ duyệt</div>
        </div>
    </div>
</div>

<!-- Danh sách sinh viên phụ trách -->
<div class="card card-custom p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="fa-solid fa-list-check me-2 text-success"></i>Danh Sách Sinh Viên Đang Hướng Dẫn</h5>
        <a href="<?= BASE_URL ?>lecturer/diaries.php" class="btn btn-outline-success btn-sm">Xem nhật ký tuần</a>
    </div>

    <?php if (empty($my_students)): ?>
        <div class="text-secondary small text-center py-4">Hiện chưa có sinh viên nào được phân công cho Thầy/Cô.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Họ và tên sinh viên</th>
                        <th>MSSV / Lớp</th>
                        <th>Doanh nghiệp thực tập</th>
                        <th>Vị trí</th>
                        <th>Tiến độ nhật ký</th>
                        <th>Trạng thái</th>
                        <th class="text-end">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_students as $st): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($st['full_name']) ?></div>
                                <div class="text-secondary small"><?= htmlspecialchars($st['phone'] ?: 'Chưa cập nhật') ?></div>
                            </td>
                            <td>
                                <div><b><?= htmlspecialchars($st['student_code']) ?></b></div>
                                <div class="text-secondary small"><?= htmlspecialchars($st['class']) ?></div>
                            </td>
                            <td><?= htmlspecialchars($st['company_name']) ?></td>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($st['position']) ?></span></td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary">
                                    <?= $st['diaries_submitted'] ?> / 8 tuần
                                </span>
                            </td>
                            <td><span class="badge bg-success"><?= $st['status'] ?></span></td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>lecturer/diaries.php?internship_id=<?= $st['id'] ?>" class="btn btn-sm btn-outline-success">
                                    <i class="fa-solid fa-comment me-1"></i> Nhật ký
                                </a>
                                <a href="<?= BASE_URL ?>lecturer/grading.php?internship_id=<?= $st['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-award me-1"></i> Cho điểm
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


<?php // T?i uu truy v?n hi?n th? danh s�ch v� ch?m di?m th?c t?p ?>
