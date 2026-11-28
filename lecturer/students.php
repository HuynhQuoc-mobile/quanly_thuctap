<?php
// lecturer/students.php - Danh sách sinh viên hướng dẫn (FR-22)
require_once __DIR__ . '/../config/database.php';
require_role('lecturer');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM lecturers WHERE user_id = ?");
$st->execute([$user_id]);
$lecturer_id = $st->fetchColumn();

// Lấy danh sách sinh viên được phân công
$stmt = $pdo->prepare("
    SELECT i.*, s.full_name, s.student_code, s.class, s.phone, s.major, s.cv_path,
           c.name as company_name, c.address as company_address, ir.position,
           (SELECT COUNT(*) FROM diaries WHERE internship_id = i.id) as diaries_count,
           ev.final_score
    FROM internships i
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN students s ON ir.student_id = s.id
    JOIN companies c ON ir.company_id = c.id
    LEFT JOIN evaluations ev ON i.id = ev.internship_id
    WHERE i.lecturer_id = ?
    ORDER BY s.student_code ASC
");
$stmt->execute([$lecturer_id]);
$students = $stmt->fetchAll();

$page_title = 'Sinh viên hướng dẫn';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-user-graduate text-success me-2"></i>Danh Sách Sinh Viên Hướng Dẫn</h3>
        <p class="text-secondary small mb-0">Theo dõi chi tiết thông tin và tiến trình thực tập của từng sinh viên</p>
    </div>
</div>

<?php if (empty($students)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-solid fa-users-slash fa-3x text-secondary mb-3"></i>
        <h5>Chưa có sinh viên nào được phân công</h5>
        <p class="text-secondary small mb-0">Danh sách sẽ hiển thị khi Quản trị viên nhà trường phân công sinh viên cho Thầy/Cô.</p>
    </div>
<?php else: ?>
    <div class="card card-custom p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Họ và tên sinh viên</th>
                        <th>MSSV / Lớp</th>
                        <th>Doanh nghiệp tiếp nhận</th>
                        <th>Vị trí</th>
                        <th>Nhật ký tuần</th>
                        <th>Điểm tổng kết</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $st): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold"><?= htmlspecialchars($st['full_name']) ?></div>
                                <div class="text-secondary small"><i class="fa-solid fa-phone me-1"></i><?= htmlspecialchars($st['phone'] ?: 'Chưa cập nhật') ?></div>
                            </td>
                            <td>
                                <div><b><?= htmlspecialchars($st['student_code']) ?></b></div>
                                <div class="text-secondary small"><?= htmlspecialchars($st['class']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= htmlspecialchars($st['company_name']) ?></div>
                                <div class="text-secondary small"><?= htmlspecialchars($st['company_address']) ?></div>
                            </td>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($st['position']) ?></span></td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary">
                                    <?= $st['diaries_count'] ?> / 8 tuần
                                </span>
                            </td>
                            <td>
                                <?php if ($st['final_score'] !== null): ?>
                                    <span class="badge bg-success-subtle text-success fs-6 fw-bold">
                                        <?= number_format($st['final_score'], 1) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary small">Chưa tổng kết</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-success"><?= $st['status'] ?></span></td>
                            <td class="text-end pe-4">
                                <a href="<?= BASE_URL ?>lecturer/diaries.php?internship_id=<?= $st['id'] ?>" class="btn btn-sm btn-outline-success">
                                    <i class="fa-solid fa-comment me-1"></i> Nhật ký
                                </a>
                                <a href="<?= BASE_URL ?>lecturer/grading.php?internship_id=<?= $st['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-award me-1"></i> Chấm điểm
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
