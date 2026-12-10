<?php
// admin/dashboard.php - Bảng điều khiển quản trị viên nhà trường (FR-27 đến FR-33)
require_once __DIR__ . '/../config/database.php';
require_role('admin');

// Thống kê tổng quan hệ thống
$stats = [
    'users' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'students' => $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn(),
    'companies' => $pdo->query("SELECT COUNT(*) FROM companies")->fetchColumn(),
    'lecturers' => $pdo->query("SELECT COUNT(*) FROM lecturers")->fetchColumn(),
    'jobs' => $pdo->query("SELECT COUNT(*) FROM jobs")->fetchColumn(),
    'pending_jobs' => $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'pending'")->fetchColumn(),
    'applications' => $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn(),
    'internships' => $pdo->query("SELECT COUNT(*) FROM internships WHERE status = 'Đang thực tập'")->fetchColumn(),
    'completed' => $pdo->query("SELECT COUNT(*) FROM evaluations WHERE final_score IS NOT NULL")->fetchColumn(),
];

// Danh sách đợt thực tập
$semesters = $pdo->query("SELECT * FROM semesters ORDER BY id DESC LIMIT 5")->fetchAll();

// Danh sách người dùng mới đăng ký
$recent_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 6")->fetchAll();

$page_title = 'Quản Trị Hệ Thống - ĐH Quy Nhơn';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card card-custom p-4 bg-danger-subtle border border-danger-subtle">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h3 class="fw-bold mb-1 text-danger-emphasis"><i class="fa-solid fa-shield-halved me-2"></i>Cổng Quản Trị Hệ Thống</h3>
                    <p class="mb-0 text-secondary">
                        Đơn vị: <b>Khoa Công nghệ Thông tin - Trường Đại học Quy Nhơn</b> | Quản lý vòng đời thực tập
                    </p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= BASE_URL ?>admin/manage_users.php" class="btn btn-danger fw-semibold">
                        <i class="fa-solid fa-user-gear me-1"></i> Quản Lý Tài Khoản
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Các khối số liệu thống kê (FR-32) -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-primary border-4">
            <div class="text-primary mb-1"><i class="fa-solid fa-users fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $stats['students'] ?></h4>
            <div class="text-secondary small">Tổng số Sinh viên</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-success border-4">
            <div class="text-success mb-1"><i class="fa-solid fa-building fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $stats['companies'] ?></h4>
            <div class="text-secondary small">Doanh nghiệp đối tác</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-info border-4">
            <div class="text-info mb-1"><i class="fa-solid fa-chalkboard-user fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $stats['lecturers'] ?></h4>
            <div class="text-secondary small">Giảng viên hướng dẫn</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-warning border-4">
            <div class="text-warning mb-1"><i class="fa-solid fa-award fa-2x"></i></div>
            <h4 class="fw-bold mb-0"><?= $stats['completed'] ?></h4>
            <div class="text-secondary small">Sinh viên hoàn thành</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Cột trái: Đợt thực tập -->
    <div class="col-lg-6">
        <div class="card card-custom p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fa-solid fa-calendar-days text-primary me-2"></i>Đợt Thực Tập (Học Kỳ)</h5>
                <a href="<?= BASE_URL ?>admin/manage_semesters.php" class="small text-decoration-none">Cấu hình</a>
            </div>
            <div class="list-group list-group-flush">
                <?php foreach ($semesters as $sem): ?>
                    <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($sem['name']) ?></h6>
                            <div class="text-secondary small">
                                <i class="fa-regular fa-clock me-1"></i>
                                <?= date('d/m/Y', strtotime($sem['start_date'])) ?> - <?= date('d/m/Y', strtotime($sem['end_date'])) ?>
                            </div>
                        </div>
                        <span class="badge <?= $sem['status'] === 'open' ? 'bg-success' : 'bg-secondary' ?>">
                            <?= $sem['status'] === 'open' ? 'Đang mở' : 'Đã đóng' ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Cột phải: Tài khoản mới nhất -->
    <div class="col-lg-6">
        <div class="card card-custom p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0"><i class="fa-solid fa-user-plus text-danger me-2"></i>Tài Khoản Mới Nhất</h5>
                <a href="<?= BASE_URL ?>admin/manage_users.php" class="small text-decoration-none">Quản lý</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Email</th>
                            <th>Vai trò</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_users as $u): ?>
                            <tr>
                                <td class="small fw-semibold"><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <span class="role-badge role-<?= $u['role'] ?>"><?= $u['role'] ?></span>
                                </td>
                                <td>
                                    <span class="badge <?= $u['status'] === 'active' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>">
                                        <?= $u['status'] ?>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

