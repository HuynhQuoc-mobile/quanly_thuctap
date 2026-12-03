<?php
// forgot_password.php - Quên mật khẩu và tạo liên kết đặt lại mật khẩu (FR-03)
require_once __DIR__ . '/config/database.php';

$error = '';
$success = '';
$reset_link = '';
$simulation_email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $error = 'Vui lòng nhập địa chỉ email của bạn!';
    } else {
        // Kiểm tra xem email có tồn tại trong hệ thống không
        $stmt = $pdo->prepare("SELECT id, email, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Không tìm thấy tài khoản nào gắn với địa chỉ email này!';
        } else {
            // Sinh mã token bảo mật ngẫu nhiên (64 ký tự hex)
            $token = bin2hex(random_bytes(32));
            // Thời hạn token là 15 phút theo đúng đặc tả yêu cầu FR-03
            $expired_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));

            // Xóa các token cũ của email này nếu có
            $del = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
            $del->execute([$email]);

            // Lưu token mới vào bảng password_resets
            $ins = $pdo->prepare("INSERT INTO password_resets (email, token, expired_at) VALUES (?, ?, ?)");
            $ins->execute([$email, $token, $expired_at]);

            // Tạo link đặt lại mật khẩu
            $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
            $host = $_SERVER['HTTP_HOST'];
            $reset_link = $protocol . $host . BASE_URL . "reset_password.php?token=" . urlencode($token) . "&email=" . urlencode($email);

            $simulation_email = $email;
            $success = 'Yêu cầu đặt lại mật khẩu đã được xử lý thành công!';
        }
    }
}

$page_title = 'Quên mật khẩu';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-lg-6 col-md-8">
        <div class="card card-custom p-4 shadow-sm">
            <div class="text-center mb-4">
                <div class="text-primary mb-2">
                    <i class="fa-solid fa-key fa-3x"></i>
                </div>
                <h4 class="fw-bold">KHÔI PHỤC MẬT KHẨU</h4>
                <p class="text-secondary small">Nhập email tài khoản để nhận liên kết đặt lại mật khẩu (hiệu lực 15 phút)</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success py-2 small mb-3">
                    <i class="fa-solid fa-circle-check me-1"></i> <?= htmlspecialchars($success) ?>
                </div>

                <!-- Mô phỏng hộp thư gửi về người dùng trên môi trường Localhost để báo cáo đồ án -->
                <div class="p-3 bg-body-tertiary rounded-3 border mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-primary"><i class="fa-solid fa-envelope-circle-check me-1"></i> Mô phỏng Hộp Thư Email Đến</span>
                        <span class="badge bg-danger">Thời hạn 15 phút</span>
                    </div>
                    <div class="small text-secondary mb-2">
                        <b>Người nhận:</b> <?= htmlspecialchars($simulation_email) ?><br>
                        <b>Tiêu đề:</b> [ĐH Quy Nhơn] Yêu cầu đặt lại mật khẩu hệ thống quản lý thực tập
                    </div>
                    <p class="small text-body mb-3">
                        Xin chào, chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn. Vui lòng bấm vào liên kết bên dưới để tạo mật khẩu mới:
                    </p>
                    <div class="text-center">
                        <a href="<?= $reset_link ?>" class="btn btn-success btn-sm px-4 fw-semibold">
                            <i class="fa-solid fa-unlock-keyhole me-1"></i> Đặt Lại Mật Khẩu Ngay
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label fw-medium"><i class="fa-solid fa-envelope me-1"></i> Email của bạn</label>
                        <input type="email" name="email" class="form-control" placeholder="Ví dụ: quoc.hk@student.qnu.edu.vn" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Gửi Liên Kết Đặt Lại Mật Khẩu
                    </button>
                </form>
            <?php endif; ?>

            <div class="text-center mt-3 pt-3 border-top small">
                Nhớ mật khẩu rồi? <a href="<?= BASE_URL ?>login.php" class="fw-semibold text-decoration-none">Quay lại Đăng nhập</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


