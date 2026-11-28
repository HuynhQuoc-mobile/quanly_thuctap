<?php
// admin/manage_users.php - Quản lý tài khoản người dùng (FR-27)
require_once __DIR__ . '/../config/database.php';
require_role('admin');

// Xử lý khóa hoặc mở khóa / duyệt tài khoản
if (isset($_GET['toggle_status'])) {
    $user_id = intval($_GET['toggle_status']);
    if ($user_id !== $_SESSION['user_id']) { // Không cho tự khóa chính mình
        $stmt = $pdo->prepare("SELECT role, status FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $target = $stmt->fetch();

        if ($target) {
            $new_status = ($target['status'] === 'active') ? 'locked' : 'active';
            $up = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $up->execute([$new_status, $user_id]);

            // Đồng bộ trạng thái hồ sơ doanh nghiệp khi Admin duyệt hoặc khóa tài khoản
            if ($target['role'] === 'company') {
                $company_status = ($new_status === 'active') ? 'approved' : 'rejected';
                $pdo->prepare("UPDATE companies SET status = ? WHERE user_id = ?")->execute([$company_status, $user_id]);
            }

            set_flash('success', "Đã chuyển trạng thái tài khoản thành: $new_status");
        }
    }
    header('Location: ' . BASE_URL . 'admin/manage_users.php');
    exit;
}

// Xử lý đặt lại mật khẩu về mặc định (123456)
if (isset($_GET['reset_pwd'])) {
    $user_id = intval($_GET['reset_pwd']);
    $default_hash = password_hash('123456', PASSWORD_DEFAULT);
    $up = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $up->execute([$default_hash, $user_id]);

    set_flash('success', 'Đã đặt lại mật khẩu tài khoản về mặc định: 123456');
    header('Location: ' . BASE_URL . 'admin/manage_users.php');
    exit;
}

// Lấy danh sách tài khoản
$role_filter = trim($_GET['role'] ?? '');
$sql = "SELECT * FROM users WHERE 1=1";
$params = [];
if (!empty($role_filter)) {
    $sql .= " AND role = ?";
    $params[] = $role_filter;
}
$sql .= " ORDER BY id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$page_title = 'Quản lý tài khoản người dùng';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-users-gear text-danger me-2"></i>Quản Lý Tài Khoản Người Dùng</h3>
        <p class="text-secondary small mb-0">Quản lý phân quyền, trạng thái hoạt động và bảo mật tài khoản cho 4 vai trò</p>
    </div>
</div>

<!-- Bộ lọc theo vai trò -->
<div class="card card-custom p-3 mb-4">
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="small fw-bold text-secondary me-2">Lọc vai trò:</span>
        <a href="<?= BASE_URL ?>admin/manage_users.php" class="btn btn-sm <?= empty($role_filter) ? 'btn-primary' : 'btn-outline-secondary' ?>">Tất cả</a>
        <a href="<?= BASE_URL ?>admin/manage_users.php?role=student" class="btn btn-sm <?= $role_filter === 'student' ? 'btn-primary' : 'btn-outline-secondary' ?>">Sinh viên</a>
        <a href="<?= BASE_URL ?>admin/manage_users.php?role=company" class="btn btn-sm <?= $role_filter === 'company' ? 'btn-primary' : 'btn-outline-secondary' ?>">Doanh nghiệp</a>
        <a href="<?= BASE_URL ?>admin/manage_users.php?role=lecturer" class="btn btn-sm <?= $role_filter === 'lecturer' ? 'btn-primary' : 'btn-outline-secondary' ?>">Giảng viên</a>
        <a href="<?= BASE_URL ?>admin/manage_users.php?role=admin" class="btn btn-sm <?= $role_filter === 'admin' ? 'btn-primary' : 'btn-outline-secondary' ?>">Quản trị viên</a>
    </div>
</div>

<div class="card card-custom p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">ID</th>
                    <th>Email đăng nhập</th>
                    <th>Vai trò</th>
                    <th>Trạng thái</th>
                    <th>Ngày tạo</th>
                    <th class="text-end pe-4">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="ps-4 fw-bold">#<?= $u['id'] ?></td>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($u['email']) ?></div>
                        </td>
                        <td>
                            <span class="role-badge role-<?= $u['role'] ?>">
                                <?php
                                    switch($u['role']) {
                                        case 'admin': echo 'Quản trị viên'; break;
                                        case 'lecturer': echo 'Giảng viên'; break;
                                        case 'company': echo 'Doanh nghiệp'; break;
                                        case 'student': echo 'Sinh viên'; break;
                                        default: echo $u['role'];
                                    }
                                ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($u['status'] === 'active'): ?>
                                <span class="badge bg-success-subtle text-success">Hoạt động</span>
                            <?php elseif ($u['status'] === 'pending'): ?>
                                <span class="badge bg-warning-subtle text-warning">Chờ duyệt</span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger">Bị khóa</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-secondary"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                        <td class="text-end pe-4">
                            <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                <a href="<?= BASE_URL ?>admin/manage_users.php?toggle_status=<?= $u['id'] ?>" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="Khóa hoặc mở khóa tài khoản">
                                    <?= $u['status'] === 'active' ? '<i class="fa-solid fa-lock"></i> Khóa' : '<i class="fa-solid fa-unlock"></i> Mở' ?>
                                </a>
                                <a href="<?= BASE_URL ?>admin/manage_users.php?reset_pwd=<?= $u['id'] ?>" class="btn btn-sm btn-outline-warning" title="Đặt lại mật khẩu về 123456" onclick="return confirm('Bạn có chắc muốn đặt lại mật khẩu tài khoản này về 123456?')">
                                    <i class="fa-solid fa-key"></i> Đặt lại MK
                                </a>
                            <?php else: ?>
                                <span class="badge bg-secondary">Tài khoản hiện tại</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
