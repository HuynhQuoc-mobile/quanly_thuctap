<?php
// register.php - Đăng ký tài khoản Sinh viên & Doanh nghiệp (FR-01)
require_once __DIR__ . '/config/database.php';

$error = '';
$success = '';
$role = $_POST['role'] ?? 'student';
$email = trim($_POST['email'] ?? '');
$student_code = trim($_POST['student_code'] ?? '');
$full_name = trim($_POST['full_name'] ?? '');
$class = trim($_POST['class'] ?? 'K47 CNTT');
$major = trim($_POST['major'] ?? 'Công nghệ Thông tin');
$phone = trim($_POST['phone'] ?? '');
$company_name = trim($_POST['company_name'] ?? '');
$tax_code = trim($_POST['tax_code'] ?? '');
$address = trim($_POST['address'] ?? '');
$website = trim($_POST['website'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $repassword = $_POST['repassword'] ?? '';

    if (!in_array($role, ['student', 'company'], true)) {
        $error = 'Vai trò đăng ký không hợp lệ!';
    } elseif (empty($email) || empty($password)) {
        $error = 'Vui lòng điền đầy đủ các thông tin bắt buộc!';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Địa chỉ email không đúng định dạng!';
    } elseif ($password !== $repassword) {
        $error = 'Mật khẩu xác nhận không khớp!';
    } elseif (strlen($password) < 6) {
        $error = 'Mật khẩu phải từ 6 ký tự trở lên!';
    } else {
        // Kiểm tra email trùng
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email này đã được sử dụng trên hệ thống!';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            if ($role === 'student') {
                if (empty($student_code) || empty($full_name)) {
                    $error = 'Vui lòng nhập Mã sinh viên và Họ và tên!';
                } else {
                    // Kiểm tra MSSV đã tồn tại chưa
                    $chk_code = $pdo->prepare("SELECT id FROM students WHERE student_code = ?");
                    $chk_code->execute([$student_code]);
                    if ($chk_code->fetch()) {
                        $error = "Mã số sinh viên (MSSV) '$student_code' đã tồn tại trên hệ thống! Mỗi sinh viên chỉ được tạo một tài khoản.";
                    } else {
                        $pdo->beginTransaction();
                        try {
                            $stmt = $pdo->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, 'student', 'active')");
                            $stmt->execute([$email, $hashed]);
                            $user_id = $pdo->lastInsertId();

                            $stmt = $pdo->prepare("INSERT INTO students (user_id, student_code, full_name, class, major, phone) VALUES (?, ?, ?, ?, ?, ?)");
                            $stmt->execute([$user_id, $student_code, $full_name, $class, $major, $phone]);

                            $pdo->commit();
                            set_flash('success', 'Đăng ký tài khoản Sinh viên thành công! Bạn có thể đăng nhập ngay.');
                            header('Location: ' . BASE_URL . 'login.php');
                            exit;
                        } catch (Exception $e) {
                            $pdo->rollBack();
                            if (strpos($e->getMessage(), 'Duplicate entry') !== false || $e->getCode() == 23000) {
                                $error = 'Thông tin đăng ký (Email hoặc Mã số sinh viên) đã tồn tại trên hệ thống!';
                            } else {
                                $error = 'Lỗi đăng ký: ' . $e->getMessage();
                            }
                        }
                    }
                }
            } elseif ($role === 'company') {
                if (empty($company_name)) {
                    $error = 'Vui lòng nhập Tên doanh nghiệp!';
                } else {
                    $pdo->beginTransaction();
                    try {
                        // Doanh nghiệp đăng ký cần Admin duyệt (status = pending)
                        $stmt = $pdo->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, 'company', 'pending')");
                        $stmt->execute([$email, $hashed]);
                        $user_id = $pdo->lastInsertId();

                        $stmt = $pdo->prepare("INSERT INTO companies (user_id, name, tax_code, address, website, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                        $stmt->execute([$user_id, $company_name, $tax_code, $address, $website]);

                        $pdo->commit();
                        set_flash('info', 'Đăng ký tài khoản Doanh nghiệp thành công! Hồ sơ đang chờ Quản trị viên duyệt.');
                        header('Location: ' . BASE_URL . 'login.php');
                        exit;
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        $error = 'Lỗi đăng ký: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

$page_title = 'Đăng ký tài khoản';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-lg-7 col-md-9">
        <div class="card card-custom p-4 shadow-sm">
            <h4 class="fw-bold text-center mb-1">ĐĂNG KÝ TÀI KHOẢN MỚI</h4>
            <p class="text-secondary text-center small mb-4">Chọn vai trò của bạn để đăng ký vào hệ thống</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <!-- Chọn vai trò -->
                <div class="mb-4">
                    <label class="form-label fw-bold">Bạn là:</label>
                    <div class="d-flex gap-3">
                        <div class="form-check form-check-inline border p-2 px-3 rounded flex-grow-1">
                            <input class="form-check-input" type="radio" name="role" id="roleStudent" value="student" <?= $role !== 'company' ? 'checked' : '' ?> onchange="toggleRoleForm()">
                            <label class="form-check-label fw-semibold" for="roleStudent">
                                🎓 Sinh viên
                            </label>
                        </div>
                        <div class="form-check form-check-inline border p-2 px-3 rounded flex-grow-1">
                            <input class="form-check-input" type="radio" name="role" id="roleCompany" value="company" <?= $role === 'company' ? 'checked' : '' ?> onchange="toggleRoleForm()">
                            <label class="form-check-label fw-semibold" for="roleCompany">
                                🏢 Doanh nghiệp đối tác
                            </label>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" placeholder="vidu@qnu.edu.vn" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Mật khẩu <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Từ 6 ký tự" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium">Nhập lại mật khẩu <span class="text-danger">*</span></label>
                        <input type="password" name="repassword" class="form-control" placeholder="Xác nhận lại mật khẩu" required>
                    </div>

                    <!-- Trường dành cho Sinh viên -->
                    <div id="studentFields" class="row g-3 col-12 m-0 p-0" style="display: <?= $role === 'company' ? 'none' : 'flex' ?>;">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Mã số sinh viên (MSSV) <span class="text-danger">*</span></label>
                            <input type="text" name="student_code" class="form-control" value="<?= htmlspecialchars($student_code) ?>" placeholder="Ví dụ: 4751050999">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($full_name) ?>" placeholder="Ví dụ: Nguyễn Văn A">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Lớp sinh hoạt</label>
                            <input type="text" name="class" class="form-control" value="<?= htmlspecialchars($class) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Ngành học</label>
                            <input type="text" name="major" class="form-control" value="<?= htmlspecialchars($major) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-medium">Số điện thoại</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($phone) ?>" placeholder="0901234567">
                        </div>
                    </div>

                    <!-- Trường dành cho Doanh nghiệp -->
                    <div id="companyFields" class="row g-3 col-12 m-0 p-0" style="display: <?= $role === 'company' ? 'flex' : 'none' ?>;">
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Tên công ty / Doanh nghiệp <span class="text-danger">*</span></label>
                            <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($company_name) ?>" placeholder="Ví dụ: FPT Software Quy Nhơn">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Mã số thuế</label>
                            <input type="text" name="tax_code" class="form-control" value="<?= htmlspecialchars($tax_code) ?>" placeholder="0101778162">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Địa chỉ trụ sở</label>
                            <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($address) ?>" placeholder="TP. Quy Nhơn, Bình Định">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium">Website</label>
                            <input type="url" name="website" class="form-control" value="<?= htmlspecialchars($website) ?>" placeholder="https://company.com">
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="fa-solid fa-user-plus me-1"></i> Hoàn Tất Đăng Ký
                    </button>
                </div>
            </form>

            <div class="text-center mt-3 pt-3 border-top small">
                Đã có tài khoản? <a href="<?= BASE_URL ?>login.php" class="fw-semibold text-decoration-none">Đăng nhập</a>
            </div>
        </div>
    </div>
</div>

<script>
function toggleRoleForm() {
    const isStudent = document.getElementById('roleStudent').checked;
    document.getElementById('studentFields').style.display = isStudent ? 'flex' : 'none';
    document.getElementById('companyFields').style.display = isStudent ? 'none' : 'flex';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


