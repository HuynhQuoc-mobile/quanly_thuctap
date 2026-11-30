<?php
// config/database.php - Kết nối cơ sở dữ liệu và các hàm trợ giúp
if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    session_start();
}

// Cấu hình kết nối MySQL XAMPP
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'quanlythuctap_db');
define('BASE_URL', '/quanly_thuctap/');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Tự động kiểm tra và thêm 9 doanh nghiệp đối tác nếu hệ thống có ít hơn 5 công ty
    $company_count = (int)$pdo->query("SELECT COUNT(*) FROM companies WHERE status = 'approved'")->fetchColumn();
    if ($company_count < 5 && file_exists(__DIR__ . '/auto_seed.php')) {
        require_once __DIR__ . '/auto_seed.php';
    }
} catch (PDOException $e) {
    die("<div style='font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 25px; border: 1px solid #dc3545; border-radius: 8px; background: #fff5f5;'>
        <h3 style='color: #dc3545; margin-top:0;'>⚠️ Chưa kết nối được Cơ sở dữ liệu!</h3>
        <p>Lỗi kết nối: <b>" . htmlspecialchars($e->getMessage()) . "</b></p>
        <hr style='border: 0; border-top: 1px solid #ddd; margin: 15px 0;'>
        <p><b>Cách khắc phục:</b></p>
        <ol style='line-height: 1.8;'>
            <li>Mở trình duyệt vào: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>
            <li>Tạo cơ sở dữ liệu tên: <code>quanlythuctap_db</code></li>
            <li>Chọn tab <b>Import (Nhập)</b> ➡️ Chọn file <code>C:/xampp/htdocs/quanly_thuctap/database.sql</code> và nhấn <b>Import</b>.</li>
        </ol>
    </div>");
}

// Hàm kiểm tra đăng nhập
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

// Hàm kiểm tra vai trò người dùng (phân quyền)
function require_role($allowed_roles) {
    check_login();
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        echo "<script>alert('Bạn không có quyền truy cập vào trang này!'); window.location.href='" . BASE_URL . "';</script>";
        exit;
    }
}

// Hàm gửi thông báo hệ thống (Notification)
function add_notification($pdo, $user_id, $title, $content) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, content, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
        $stmt->execute([$user_id, $title, $content]);
    } catch (Exception $e) {
        // Bỏ qua nếu lỗi bảng thông báo
    }
}

// Lấy số lượng thông báo chưa đọc
function get_unread_notification_count($pdo, $user_id) {
    if (!$user_id) return 0;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

// Lấy danh sách thông báo mới nhất
function get_recent_notifications($pdo, $user_id, $limit = 5) {
    if (!$user_id) return [];
    try {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT " . (int)$limit);
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Hàm thông báo Flash message
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function display_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . htmlspecialchars($flash['type']) . ' alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-info me-2"></i>' . htmlspecialchars($flash['message']) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
    }
}
?>
