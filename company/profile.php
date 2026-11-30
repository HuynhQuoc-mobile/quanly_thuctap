<?php
// company/profile.php - Quản lý hồ sơ doanh nghiệp (FR-04)
require_once __DIR__ . '/../config/database.php';
require_role('company');

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $tax_code = trim($_POST['tax_code'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name)) {
        $error = 'Tên doanh nghiệp không được để trống!';
    } else {
        $up = $pdo->prepare("UPDATE companies SET name = ?, tax_code = ?, address = ?, website = ?, description = ? WHERE user_id = ?");
        $up->execute([$name, $tax_code, $address, $website, $description, $user_id]);
        $_SESSION['full_name'] = $name;
        set_flash('success', 'Cập nhật thông tin doanh nghiệp thành công!');
        header('Location: ' . BASE_URL . 'company/profile.php');
        exit;
    }
}

$stmt = $pdo->prepare("SELECT u.email, c.* FROM users u JOIN companies c ON u.id = c.user_id WHERE u.id = ?");
$stmt->execute([$user_id]);
$company = $stmt->fetch();

$page_title = 'Hồ sơ doanh nghiệp';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card card-custom p-4 shadow-sm">
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-building text-info me-2"></i>Hồ Sơ Doanh Nghiệp</h4>
            <p class="text-secondary small mb-4">Thông tin doanh nghiệp đối tác thực tập</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Email đăng nhập:</label>
                        <input type="text" class="form-control bg-body-tertiary" value="<?= htmlspecialchars($company['email']) ?>" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Mã số thuế:</label>
                        <input type="text" name="tax_code" class="form-control" value="<?= htmlspecialchars($company['tax_code'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Tên công ty / Doanh nghiệp: <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($company['name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Địa chỉ trụ sở:</label>
                        <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($company['address'] ?? '') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Website:</label>
                        <input type="url" name="website" class="form-control" value="<?= htmlspecialchars($company['website'] ?? '') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-medium">Mô tả / Giới thiệu về doanh nghiệp:</label>
                        <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($company['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="mt-4 text-end">
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Thông Tin
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
