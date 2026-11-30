<?php
// student/profile.php - Quản lý hồ sơ cá nhân sinh viên (FR-04)
require_once __DIR__ . '/../config/database.php';
require_role('student');

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $class = trim($_POST['class'] ?? '');
    $major = trim($_POST['major'] ?? '');

    if (empty($full_name)) {
        $error = 'Họ và tên không được để trống!';
    } else {
        $up = $pdo->prepare("UPDATE students SET full_name = ?, phone = ?, class = ?, major = ? WHERE user_id = ?");
        $up->execute([$full_name, $phone, $class, $major, $user_id]);
        $_SESSION['full_name'] = $full_name;
        set_flash('success', 'Cập nhật hồ sơ sinh viên thành công!');
        header('Location: ' . BASE_URL . 'student/profile.php');
        exit;
    }
}

$stmt = $pdo->prepare("SELECT u.email, s.* FROM users u JOIN students s ON u.id = s.user_id WHERE u.id = ?");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

$page_title = 'Hồ sơ sinh viên';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card card-custom p-4 shadow-sm">
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-id-card text-primary me-2"></i>Hồ Sơ Sinh Viên</h4>
            <p class="text-secondary small mb-4">Xem và cập nhật thông tin cá nhân của bạn</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Email tài khoản:</label>
                        <input type="text" class="form-control bg-body-tertiary" value="<?= htmlspecialchars($student['email']) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Mã số sinh viên (MSSV):</label>
                        <input type="text" class="form-control bg-body-tertiary" value="<?= htmlspecialchars($student['student_code']) ?>" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Họ và tên: <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($student['full_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Lớp:</label>
                        <input type="text" name="class" class="form-control" value="<?= htmlspecialchars($student['class']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Ngành học:</label>
                        <input type="text" name="major" class="form-control" value="<?= htmlspecialchars($student['major']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Số điện thoại liên hệ:</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($student['phone'] ?? '') ?>" placeholder="0901234567">
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thay Đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
