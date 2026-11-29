<?php
// login.php - Đăng nhập và phân quyền 4 vai trò (FR-02)
require_once __DIR__ . '/config/database.php';

// Nếu đã đăng nhập thì điều hướng theo vai trò
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'student': header('Location: ' . BASE_URL . 'student/dashboard.php'); break;
        case 'company': header('Location: ' . BASE_URL . 'company/dashboard.php'); break;
        case 'lecturer': header('Location: ' . BASE_URL . 'lecturer/dashboard.php'); break;
        case 'admin': header('Location: ' . BASE_URL . 'admin/dashboard.php'); break;
        default: header('Location: ' . BASE_URL); break;
    }
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ Email và Mật khẩu!';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Kiểm tra mật khẩu chuẩn bcrypt (chỉ hỗ trợ chuyển đổi tự động từ hash mẫu cũ nếu DB chưa re-import)
        $legacy_seed_hash = '$2y$10$wTfkQ31O4KjOaT4e2GfK3.F41kYJt2xZ1hD3R0v.fG7.hR6wL7W9i';
        $is_valid_password = false;
        if ($user) {
            $is_valid_password = password_verify($password, $user['password']);
            if (!$is_valid_password && $user['password'] === $legacy_seed_hash && $password === '123456') {
                $is_valid_password = true;
                $new_hash = password_hash('123456', PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$new_hash, $user['id']]);
            }
        }

        if ($user && $is_valid_password) {
            if ($user['status'] === 'locked') {
                $error = 'Tài khoản của bạn đã bị khóa bởi Quản trị viên!';
            } elseif ($user['status'] === 'pending' && $user['role'] === 'company') {
                $error = 'Tài khoản doanh nghiệp đang chờ Quản trị viên duyệt hồ sơ!';
            } else {
                // Đăng nhập thành công, lưu session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Lấy tên hiển thị theo vai trò
                if ($user['role'] === 'student') {
                    $st = $pdo->prepare("SELECT full_name FROM students WHERE user_id = ?");
                    $st->execute([$user['id']]);
                    $_SESSION['full_name'] = $st->fetchColumn() ?: 'Sinh viên';
                    set_flash('success', 'Chào mừng bạn quay trở lại!');
                    header('Location: ' . BASE_URL . 'student/dashboard.php');
                } elseif ($user['role'] === 'company') {
                    $st = $pdo->prepare("SELECT name FROM companies WHERE user_id = ?");
                    $st->execute([$user['id']]);
                    $_SESSION['full_name'] = $st->fetchColumn() ?: 'Doanh nghiệp';
                    set_flash('success', 'Chào mừng Quý Doanh nghiệp!');
                    header('Location: ' . BASE_URL . 'company/dashboard.php');
                } elseif ($user['role'] === 'lecturer') {
                    $st = $pdo->prepare("SELECT full_name FROM lecturers WHERE user_id = ?");
                    $st->execute([$user['id']]);
                    $_SESSION['full_name'] = $st->fetchColumn() ?: 'Giảng viên';
                    set_flash('success', 'Chào mừng Thầy/Cô đăng nhập hệ thống!');
                    header('Location: ' . BASE_URL . 'lecturer/dashboard.php');
                } else {
                    $_SESSION['full_name'] = 'Quản trị viên Nhà Trường';
                    set_flash('success', 'Đăng nhập trang Quản trị thành công!');
                    header('Location: ' . BASE_URL . 'admin/dashboard.php');
                }
                exit;
            }
        } else {
            $error = 'Email hoặc mật khẩu không chính xác!';
        }
    }
}

$page_title = 'Đăng nhập hệ thống';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-lg-5 col-md-8">
        <div class="card card-custom p-4 shadow-sm">
            <div class="text-center mb-4">
                <div class="text-primary mb-2">
                    <i class="fa-solid fa-graduation-cap fa-3x"></i>
                </div>
                <h4 class="fw-bold">ĐĂNG NHẬP HỆ THỐNG</h4>
                <p class="text-secondary small">Cổng thông tin Quản lý Thực tập - ĐH Quy Nhơn</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-medium"><i class="fa-solid fa-envelope me-1"></i> Email đăng nhập</label>
                    <input type="email" name="email" id="inputEmail" class="form-control" placeholder="vidu@qnu.edu.vn" required>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <label class="form-label fw-medium"><i class="fa-solid fa-lock me-1"></i> Mật khẩu</label>
                        <a href="<?= BASE_URL ?>forgot_password.php" class="small text-decoration-none">Quên mật khẩu?</a>
                    </div>
                    <input type="password" name="password" id="inputPassword" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> Đăng Nhập
                </button>
            </form>

            <div class="text-center mt-3 pt-3 border-top small">
                Chưa có tài khoản? <a href="<?= BASE_URL ?>register.php" class="fw-semibold text-decoration-none">Đăng ký tài khoản mới</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


