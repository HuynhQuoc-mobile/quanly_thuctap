<?php
// notifications.php - Danh sách thông báo người dùng
require_once __DIR__ . '/config/database.php';
check_login();

$user_id = $_SESSION['user_id'];

// Đánh dấu tất cả là đã đọc
if (isset($_GET['mark_all_read'])) {
    $up = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $up->execute([$user_id]);
    set_flash('success', 'Đã đánh dấu tất cả thông báo là đã đọc!');
    header('Location: ' . BASE_URL . 'notifications.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$page_title = 'Thông báo hệ thống';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-bell text-primary me-2"></i>Thông Báo Của Bạn</h3>
        <p class="text-secondary small mb-0">Cập nhật tin tức ứng tuyển, lịch phỏng vấn và nhận xét nhật ký từ hệ thống</p>
    </div>
    <?php if (!empty($notifications)): ?>
        <a href="<?= BASE_URL ?>notifications.php?mark_all_read=1" class="btn btn-outline-primary btn-sm">
            <i class="fa-solid fa-check-double me-1"></i> Đánh dấu tất cả đã đọc
        </a>
    <?php endif; ?>
</div>

<?php if (empty($notifications)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-regular fa-bell-slash fa-3x text-secondary mb-3"></i>
        <h5>Bạn không có thông báo nào</h5>
        <p class="text-secondary small mb-0">Các hoạt động mới liên quan đến tài khoản của bạn sẽ xuất hiện tại đây.</p>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($notifications as $n): ?>
            <div class="col-12">
                <div class="card card-custom p-3 <?= $n['is_read'] ? '' : 'border-start border-primary border-4 bg-primary-subtle' ?>">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <h6 class="fw-bold mb-0 <?= $n['is_read'] ? 'text-body' : 'text-primary' ?>">
                            <?= htmlspecialchars($n['title']) ?>
                        </h6>
                        <span class="text-secondary small">
                            <i class="fa-regular fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($n['created_at'])) ?>
                        </span>
                    </div>
                    <p class="small text-secondary mb-0"><?= nl2br(htmlspecialchars($n['content'])) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


