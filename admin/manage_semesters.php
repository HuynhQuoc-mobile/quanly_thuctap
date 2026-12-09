<?php
// admin/manage_semesters.php - Quản lý đợt thực tập và phân công GVHD (FR-30)
require_once __DIR__ . '/../config/database.php';
require_role('admin');

$error = '';
// Xử lý tạo đợt thực tập mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_semester'])) {
    $name = trim($_POST['name'] ?? '');
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';

    if (empty($name) || empty($start_date) || empty($end_date)) {
        $error = 'Vui lòng điền đầy đủ thông tin đợt thực tập!';
    } elseif (strtotime($end_date) < strtotime($start_date)) {
        $error = 'Ngày kết thúc đợt thực tập phải lớn hơn hoặc bằng ngày bắt đầu!';
    } else {
        $ins = $pdo->prepare("INSERT INTO semesters (name, start_date, end_date, status) VALUES (?, ?, ?, 'open')");
        $ins->execute([$name, $start_date, $end_date]);
        set_flash('success', 'Tạo đợt thực tập mới thành công!');
        header('Location: ' . BASE_URL . 'admin/manage_semesters.php');
        exit;
    }
}

// Xử lý phân công giảng viên hướng dẫn cho đơn đăng ký thực tập
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_lecturer'])) {
    $registration_id = intval($_POST['registration_id']);
    $lecturer_id = intval($_POST['lecturer_id']);
    $start_date = $_POST['start_date'] ?? date('Y-m-d');
    $end_date = $_POST['end_date'] ?? date('Y-m-d', strtotime('+3 months'));

    if ($registration_id > 0 && $lecturer_id > 0) {
        $pdo->beginTransaction();
        try {
            // Duyệt đơn đăng ký
            $up = $pdo->prepare("UPDATE internship_registrations SET status = 'Đã duyệt', approved_by = ? WHERE id = ?");
            $up->execute([$_SESSION['user_id'], $registration_id]);

            // Tạo quá trình thực tập chính thức (internships)
            $ins = $pdo->prepare("
                INSERT INTO internships (registration_id, lecturer_id, start_date, end_date, status)
                VALUES (?, ?, ?, ?, 'Đang thực tập')
                ON DUPLICATE KEY UPDATE lecturer_id = VALUES(lecturer_id), start_date = VALUES(start_date), end_date = VALUES(end_date)
            ");
            $ins->execute([$registration_id, $lecturer_id, $start_date, $end_date]);

            $pdo->commit();
            set_flash('success', 'Phê duyệt nơi thực tập và phân công Giảng viên hướng dẫn thành công!');
        } catch (Exception $e) {
            $pdo->rollBack();
            set_flash('danger', 'Lỗi: ' . $e->getMessage());
        }
    }
    header('Location: ' . BASE_URL . 'admin/manage_semesters.php');
    exit;
}

// Lấy danh sách đợt thực tập
$semesters = $pdo->query("SELECT * FROM semesters ORDER BY id DESC")->fetchAll();

// Lấy danh sách đăng ký thực tập đang chờ phân công hoặc duyệt
$registrations = $pdo->query("
    SELECT ir.*, s.full_name as student_name, s.student_code, s.class, c.name as company_name, sem.name as semester_name,
           i.lecturer_id, l.full_name as lecturer_name
    FROM internship_registrations ir
    JOIN students s ON ir.student_id = s.id
    JOIN companies c ON ir.company_id = c.id
    JOIN semesters sem ON ir.semester_id = sem.id
    LEFT JOIN internships i ON ir.id = i.registration_id
    LEFT JOIN lecturers l ON i.lecturer_id = l.id
    ORDER BY ir.created_at DESC
")->fetchAll();

// Lấy danh sách giảng viên để phân công
$lecturers = $pdo->query("SELECT id, full_name, lecturer_code FROM lecturers ORDER BY full_name ASC")->fetchAll();

$page_title = 'Quản lý đợt thực tập & Phân công GVHD';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-calendar-check text-danger me-2"></i>Đợt Thực Tập & Phân Công GVHD</h3>
        <p class="text-secondary small mb-0">Quản lý các đợt thực tập theo học kỳ và gán Giảng viên hướng dẫn cho sinh viên</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newSemesterModal">
        <i class="fa-solid fa-plus me-1"></i> Tạo đợt thực tập mới
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Khối 1: Danh sách các đợt thực tập -->
<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card card-custom p-4">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-calendar-days text-primary me-2"></i>Danh Sách Đợt Thực Tập</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tên đợt (Học kỳ)</th>
                            <th>Ngày bắt đầu</th>
                            <th>Ngày kết thúc</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($semesters as $s): ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($s['name']) ?></td>
                                <td><?= date('d/m/Y', strtotime($s['start_date'])) ?></td>
                                <td><?= date('d/m/Y', strtotime($s['end_date'])) ?></td>
                                <td>
                                    <span class="badge <?= $s['status'] === 'open' ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $s['status'] === 'open' ? 'Đang mở' : 'Đã đóng' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Khối 2: Danh sách đăng ký nơi thực tập & Phân công GVHD -->
<div class="card card-custom p-4">
    <h5 class="fw-bold mb-3"><i class="fa-solid fa-user-tag text-success me-2"></i>Duyệt Đăng Ký Nơi Thực Tập & Phân Công GVHD</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Sinh viên</th>
                    <th>MSSV / Lớp</th>
                    <th>Doanh nghiệp & Vị trí</th>
                    <th>Đợt thực tập</th>
                    <th>GVHD được gán</th>
                    <th>Trạng thái</th>
                    <th class="text-end">Phân công</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($registrations as $r): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($r['student_name']) ?></td>
                        <td><?= htmlspecialchars($r['student_code']) ?> (<?= htmlspecialchars($r['class']) ?>)</td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($r['company_name']) ?></div>
                            <div class="text-secondary small"><?= htmlspecialchars($r['position']) ?></div>
                        </td>
                        <td><?= htmlspecialchars($r['semester_name']) ?></td>
                        <td>
                            <?php if ($r['lecturer_name']): ?>
                                <span class="badge bg-success-subtle text-success fs-6">
                                    <i class="fa-solid fa-chalkboard-user me-1"></i><?= htmlspecialchars($r['lecturer_name']) ?>
                                </span>
                            <?php else: ?>
                                <span class="text-secondary small">Chưa phân công</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php
                                $b = 'bg-secondary';
                                if ($r['status'] === 'Đã duyệt') $b = 'bg-success';
                                elseif ($r['status'] === 'Chờ duyệt') $b = 'bg-warning text-dark';
                            ?>
                            <span class="badge <?= $b ?>"><?= $r['status'] ?></span>
                        </td>
                        <td class="text-end">
                            <button class="btn btn-outline-primary btn-sm" onclick="openAssignModal(<?= $r['id'] ?>, <?= htmlspecialchars(json_encode($r['student_name']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($r['company_name']), ENT_QUOTES, 'UTF-8') ?>, <?= $r['lecturer_id'] ?: 0 ?>)">
                                <i class="fa-solid fa-user-plus me-1"></i> Gán GVHD
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal tạo đợt thực tập mới -->
<div class="modal fade" id="newSemesterModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="add_semester" value="1">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Tạo Đợt Thực Tập Mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Tên đợt (Học kỳ):</label>
                        <input type="text" name="name" class="form-control" placeholder="Ví dụ: Học kỳ 2 (2026 - 2027)" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Ngày bắt đầu:</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Ngày kết thúc:</label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary fw-semibold">Lưu Đợt Thực Tập</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal phân công GVHD -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="assign_lecturer" value="1">
                <input type="hidden" name="registration_id" id="assignRegId" value="">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Phân Công Giảng Viên Hướng Dẫn</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Sinh viên:</label>
                        <input type="text" id="assignStudentName" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Doanh nghiệp:</label>
                        <input type="text" id="assignCompanyName" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Chọn Giảng viên hướng dẫn: <span class="text-danger">*</span></label>
                        <select name="lecturer_id" id="assignLecturerSelect" class="form-select" required>
                            <option value="">-- Chọn Giảng viên --</option>
                            <?php foreach ($lecturers as $l): ?>
                                <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['full_name']) ?> (<?= htmlspecialchars($l['lecturer_code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-success fw-semibold">Xác Nhận Phân Công</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAssignModal(regId, studentName, companyName, lecturerId) {
    document.getElementById('assignRegId').value = regId;
    document.getElementById('assignStudentName').value = studentName;
    document.getElementById('assignCompanyName').value = companyName;
    if (lecturerId > 0) {
        document.getElementById('assignLecturerSelect').value = lecturerId;
    }
    new bootstrap.Modal(document.getElementById('assignModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
