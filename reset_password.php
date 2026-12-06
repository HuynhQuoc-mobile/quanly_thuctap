<?php
// reset_password.php - Màn hình đặt lại mật khẩu mới (FR-03, Mục 4.3)
require_once __DIR__ . '/config/database.php';

$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$email = trim($_GET['email'] ?? ($_POST['email'] ?? ''));

$error = '';
$is_valid = false;

if (empty($token) || empty($email)) {
    $error = 'Liên kết đặt lại mật khẩu không hợp lệ hoặc thiếu thông tin!';
} else {
    // Kiểm tra tính hợp lệ và thời hạn 15 phút của token
    $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND token = ? AND expired_at > NOW()");
    $stmt->execute([$email, $token]);
    $reset_entry = $stmt->fetch();

    if (!$reset_entry) {
        $error = 'Liên kết này không hợp lệ hoặc đã hết hạn (quá 15 phút)! Vui lòng yêu cầu lại.';
    } else {
        $is_valid = true;
    }
}

// Xử lý đổi mật khẩu mới
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_valid) {
    $password = $_POST['password'] ?? '';
    $repassword = $_POST['repassword'] ?? '';

    if (empty($password) || empty($repassword)) {
        $error = 'Vui lòng nhập đầy đủ mật khẩu mới!';
    } elseif ($password !== $repassword) {
        $error = 'Mật khẩu xác nhận không trùng khớp!';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải từ 6 ký tự trở lên!';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);

        // Cập nhật mật khẩu mới cho tài khoản
        $up = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
        $up->execute([$hashed, $email]);

        // Xóa token đã sử dụng
        $del = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
        $del->execute([$email]);

        set_flash('success', 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.');
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

$page_title = 'Đặt lại mật khẩu mới';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-lg-5 col-md-8">
        <div class="card card-custom p-4 shadow-sm">
            <div class="text-center mb-4">
                <div class="text-success mb-2">
                    <i class="fa-solid fa-shield-halved fa-3x"></i>
                </div>
                <h4 class="fw-bold">TẠO MẬT KHẨU MỚI</h4>
                <p class="text-secondary small">Tài khoản: <b><?= htmlspecialchars($email) ?></b></p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small mb-3">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
                <?php if (!$is_valid): ?>
                    <div class="text-center">
                        <a href="<?= BASE_URL ?>forgot_password.php" class="btn btn-outline-primary btn-sm">
                            <i class="fa-solid fa-rotate-left me-1"></i> Gửi lại yêu cầu khác
                        </a>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($is_valid): ?>
                <form method="POST" action="">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">

                    <div class="mb-3">
                        <label class="form-label fw-medium"><i class="fa-solid fa-lock me-1"></i> Mật khẩu mới</label>
                        <input type="password" name="password" class="form-control" placeholder="Từ 6 ký tự trở lên" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium"><i class="fa-solid fa-check-double me-1"></i> Xác nhận mật khẩu mới</label>
                        <input type="password" name="repassword" class="form-control" placeholder="Nhập lại mật khẩu mới" required>
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="fa-solid fa-check me-1"></i> Xác Nhận Đổi Mật Khẩu
                    </button>
                </form>
            <?php endif; ?>

            <div class="text-center mt-3 pt-3 border-top small">
                <a href="<?= BASE_URL ?>login.php" class="fw-semibold text-decoration-none">
                    <i class="fa-solid fa-arrow-left me-1"></i> Quay lại Đăng nhập
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


