<?php
// student/diaries.php - Nhật ký thực tập tuần phiên bản nâng cấp cao cấp (FR-19)
require_once __DIR__ . '/../config/database.php';
require_role('student');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT * FROM students WHERE user_id = ?");
$st->execute([$user_id]);
$student = $st->fetch();
$student_id = $student['id'];

// Lấy thông tin quá trình thực tập đang diễn ra
$internship_stmt = $pdo->prepare("
    SELECT i.*, ir.position, c.name as company_name, c.address as company_address, l.full_name as lecturer_name, l.email as lecturer_email
    FROM internships i
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN companies c ON ir.company_id = c.id
    JOIN lecturers l ON i.lecturer_id = l.id
    WHERE ir.student_id = ? AND i.status = 'Đang thực tập'
    LIMIT 1
");
$internship_stmt->execute([$student_id]);
$internship = $internship_stmt->fetch();

$error = '';
$success = '';

// Xử lý nộp nhật ký mới có cấu trúc chi tiết chuyên nghiệp
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_diary'])) {
    if (!$internship || $internship['status'] !== 'Đang thực tập') {
        $error = 'Bạn chưa có quá trình thực tập đang diễn ra để nộp nhật ký!';
    } else {
        $week_no = intval($_POST['week_no'] ?? 1);
        $title = trim($_POST['title'] ?? '');
        $hours_worked = intval($_POST['hours_worked'] ?? 40);
        $tasks_done = trim($_POST['tasks_done'] ?? '');
        $skills_learned = trim($_POST['skills_learned'] ?? '');
        $difficulties = trim($_POST['difficulties'] ?? '');
        $next_week_plan = trim($_POST['next_week_plan'] ?? '');

        if ($week_no < 1 || $week_no > 8) {
            $error = 'Số tuần thực tập phải từ Tuần 1 đến Tuần 8!';
        } elseif ($hours_worked < 1 || $hours_worked > 100) {
            $error = 'Số giờ làm việc phải nằm trong khoảng 1 đến 100 giờ!';
        } elseif (empty($title) || empty($tasks_done)) {
            $error = 'Vui lòng nhập tiêu đề tóm tắt và chi tiết công việc trong tuần!';
        } else {
            // Kiểm tra xem tuần này đã nộp chưa
            $chk = $pdo->prepare("SELECT id FROM diaries WHERE internship_id = ? AND week_no = ?");
            $chk->execute([$internship['id'], $week_no]);
            if ($chk->fetch()) {
                $error = "Bạn đã nộp nhật ký cho Tuần $week_no rồi! Không thể nộp trùng.";
            } else {
                $upload = handle_file_upload('proof_file', 'diaries', 'Diary_' . $student_id . '_w' . $week_no, ['pdf', 'doc', 'docx', 'zip', 'jpg', 'jpeg', 'png'], 15, false);
                if ($upload['error']) {
                    $error = $upload['error'];
                } else {
                    // Đóng gói nội dung có cấu trúc JSON đẹp mắt
                    $structured_content = json_encode([
                        'title' => $title,
                        'hours_worked' => $hours_worked,
                        'tasks_done' => $tasks_done,
                        'skills_learned' => $skills_learned,
                        'difficulties' => $difficulties,
                        'next_week_plan' => $next_week_plan
                    ], JSON_UNESCAPED_UNICODE);

                    $ins = $pdo->prepare("INSERT INTO diaries (internship_id, week_no, content, file_path, status) VALUES (?, ?, ?, ?, 'Chờ nhận xét')");
                    $ins->execute([$internship['id'], $week_no, $structured_content, $upload['path']]);

                    // Gửi thông báo đến giảng viên hướng dẫn
                    $gv_uid = $pdo->query("SELECT user_id FROM lecturers WHERE id = " . intval($internship['lecturer_id']))->fetchColumn();
                    if ($gv_uid) {
                        add_notification($pdo, $gv_uid, "Sinh viên nộp nhật ký Tuần $week_no", "Sinh viên {$student['full_name']} vừa nộp nhật ký Tuần $week_no cho vị trí {$internship['position']}.");
                    }

                    set_flash('success', "Nộp nhật ký Tuần $week_no thành công! Đang chờ Giảng viên hướng dẫn duyệt.");
                    header('Location: ' . BASE_URL . 'student/diaries.php');
                    exit;
                }
            }
        }
    }
}

// Lấy danh sách nhật ký đã nộp
$diaries = [];
$submitted_weeks = [];
if ($internship) {
    $d_stmt = $pdo->prepare("SELECT * FROM diaries WHERE internship_id = ? ORDER BY week_no ASC");
    $d_stmt->execute([$internship['id']]);
    $diaries = $d_stmt->fetchAll();
    foreach ($diaries as $d) {
        $submitted_weeks[$d['week_no']] = $d['status'];
    }
}

$total_weeks = 8;
$completed_count = count($diaries);
$progress_percent = round(($completed_count / $total_weeks) * 100);

$page_title = 'Nhật ký thực tập tuần';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* CSS Nâng cấp giao diện Tiến trình 8 Tuần */
.stepper-container {
    display: flex;
    justify-content: space-between;
    position: relative;
    margin-bottom: 25px;
}
.stepper-container::before {
    content: '';
    position: absolute;
    top: 20px;
    left: 20px;
    right: 20px;
    height: 3px;
    background: #e9ecef;
    z-index: 1;
}
[data-bs-theme="dark"] .stepper-container::before {
    background: #343a40;
}
.step-item {
    position: relative;
    z-index: 2;
    text-align: center;
    flex: 1;
}
.step-circle {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: var(--bs-body-bg);
    border: 3px solid #dee2e6;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 6px;
    font-weight: bold;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}
.step-item.completed .step-circle {
    background: #198754;
    border-color: #198754;
    color: white;
}
.step-item.pending .step-circle {
    background: #ffc107;
    border-color: #ffc107;
    color: #000;
}
.step-item.active .step-circle {
    border-color: #0d6efd;
    color: #0d6efd;
    box-shadow: 0 0 0 4px rgba(13,110,253,0.15);
}
.upload-dropzone {
    border: 2px dashed #0d6efd;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    background: rgba(13, 110, 253, 0.02);
    cursor: pointer;
    transition: all 0.2s;
}
.upload-dropzone:hover {
    background: rgba(13, 110, 253, 0.05);
}
</style>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-book-journal-whills text-primary me-2"></i>Nhật Ký Thực Tập Tuần</h3>
        <p class="text-secondary small mb-0">Hệ thống quản lý tiến độ và đánh giá năng lực thực tập tuần theo chuẩn Khoa CNTT</p>
    </div>
    <?php if ($internship): ?>
        <button type="button" class="btn btn-primary btn-sm px-3 py-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#addDiaryModal">
            <i class="fa-solid fa-plus-circle me-1"></i> Nộp nhật ký tuần mới
        </button>
    <?php endif; ?>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!$internship): ?>
    <div class="alert alert-warning p-4 rounded-3 shadow-sm">
        <div class="d-flex align-items-center">
            <i class="fa-solid fa-triangle-exclamation fa-2x me-3 text-warning"></i>
            <div>
                <h5 class="fw-bold mb-1">Chưa kích hoạt quá trình thực tập!</h5>
                <p class="mb-0 small text-secondary">Bạn cần nộp đơn và được Khoa phê duyệt nơi thực tập trước khi viết nhật ký hàng tuần.</p>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Thẻ Tổng quan đợt thực tập & Thanh Tiến Trình 8 Tuần Siêu Xịn -->
    <div class="card card-custom p-4 mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-3 border-bottom">
            <div>
                <span class="badge bg-success-subtle text-success border border-success-subtle mb-1">
                    <i class="fa-solid fa-circle-check me-1"></i> Đang thực tập chính thức
                </span>
                <h4 class="fw-bold mb-1 text-primary"><?= htmlspecialchars($internship['position']) ?></h4>
                <div class="small text-secondary">
                    <i class="fa-solid fa-building me-1 text-info"></i> <b><?= htmlspecialchars($internship['company_name']) ?></b>
                    <span class="mx-2">•</span>
                    <i class="fa-solid fa-chalkboard-user me-1 text-success"></i> GVHD: <b><?= htmlspecialchars($internship['lecturer_name']) ?></b> (<?= htmlspecialchars($internship['lecturer_email']) ?>)
                </div>
            </div>
            <div class="text-md-end">
                <div class="text-secondary small mb-1">Tiến độ kỳ thực tập:</div>
                <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="width: 140px; height: 10px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: <?= $progress_percent ?>%;"></div>
                    </div>
                    <span class="fw-bold small text-success"><?= $completed_count ?>/8 tuần</span>
                </div>
            </div>
        </div>

        <!-- Thanh Stepper 8 Tuần -->
        <h6 class="fw-bold small text-secondary mb-3"><i class="fa-solid fa-route me-1 text-primary"></i> Lộ trình 8 tuần thực tập:</h6>
        <div class="stepper-container">
            <?php for ($w = 1; $w <= 8; $w++): ?>
                <?php
                    $step_class = '';
                    $icon = $w;
                    if (isset($submitted_weeks[$w])) {
                        if ($submitted_weeks[$w] === 'Đã duyệt') {
                            $step_class = 'completed';
                            $icon = '<i class="fa-solid fa-check"></i>';
                        } else {
                            $step_class = 'pending';
                            $icon = '<i class="fa-solid fa-hourglass-half"></i>';
                        }
                    } elseif ($w === $completed_count + 1) {
                        $step_class = 'active';
                    }
                ?>
                <div class="step-item <?= $step_class ?>">
                    <div class="step-circle"><?= $icon ?></div>
                    <div class="small fw-semibold">Tuần <?= $w ?></div>
                </div>
            <?php endfor; ?>
        </div>
    </div>

    <!-- Danh sách chi tiết các tuần đã nộp -->
    <?php if (empty($diaries)): ?>
        <div class="card card-custom p-5 text-center">
            <div class="mb-3 text-secondary">
                <i class="fa-solid fa-file-pen fa-3x"></i>
            </div>
            <h5>Chưa có nhật ký tuần nào được nộp</h5>
            <p class="text-secondary small mb-3">Bắt đầu bằng việc ghi lại kết quả tuần làm việc đầu tiên của bạn tại doanh nghiệp nhé!</p>
            <div>
                <button type="button" class="btn btn-primary btn-sm px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#addDiaryModal">
                    <i class="fa-solid fa-plus-circle me-1"></i> Viết nhật ký Tuần 1 ngay
                </button>
            </div>
        </div>
    <?php else: ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-timeline me-2 text-primary"></i>Nhật Ký Đã Nộp (<?= count($diaries) ?>)</h5>
        </div>

        <div class="row g-4 mb-5">
            <?php foreach ($diaries as $d): ?>
                <?php
                    // Giải mã nội dung JSON nếu có, hoặc hiển thị text thông thường
                    $data = json_decode($d['content'], true);
                    $diary_title = $data['title'] ?? ('Nhật ký thực tập Tuần ' . $d['week_no']);
                    $hours = $data['hours_worked'] ?? 40;
                    $tasks = $data['tasks_done'] ?? $d['content'];
                    $skills = $data['skills_learned'] ?? '';
                    $issues = $data['difficulties'] ?? '';
                    $plan = $data['next_week_plan'] ?? '';
                ?>
                <div class="col-12">
                    <div class="card card-custom p-4 border-start border-primary border-4 shadow-sm">
                        <!-- Header thẻ tuần -->
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3 pb-3 border-bottom">
                            <div>
                                <span class="badge bg-primary px-3 py-2 rounded-pill me-2">
                                    <i class="fa-solid fa-calendar-week me-1"></i> TUẦN <?= $d['week_no'] ?>
                                </span>
                                <span class="fw-bold fs-5 text-body"><?= htmlspecialchars($diary_title) ?></span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-secondary-subtle text-secondary border">
                                    <i class="fa-regular fa-clock me-1"></i> <?= $hours ?> giờ làm việc
                                </span>
                                <?php
                                    $stt_badge = 'bg-primary';
                                    if ($d['status'] === 'Đã duyệt') $stt_badge = 'bg-success';
                                    elseif ($d['status'] === 'Yêu cầu bổ sung') $stt_badge = 'bg-warning text-dark';
                                ?>
                                <span class="badge <?= $stt_badge ?> px-3 py-2">
                                    <?= $d['status'] ?>
                                </span>
                            </div>
                        </div>

                        <!-- 4 Khối thông tin chi tiết -->
                        <div class="row g-3 mb-3">
                            <div class="col-lg-6">
                                <div class="p-3 bg-body-tertiary rounded-3 border h-100">
                                    <h6 class="fw-bold text-primary small mb-2">
                                        <i class="fa-solid fa-list-check me-1"></i> 1. Nhiệm vụ & Công việc đã hoàn thành:
                                    </h6>
                                    <div class="small text-body" style="white-space: pre-line; line-height: 1.6;">
                                        <?= htmlspecialchars($tasks) ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="p-3 bg-body-tertiary rounded-3 border h-100">
                                    <h6 class="fw-bold text-info small mb-2">
                                        <i class="fa-solid fa-lightbulb me-1"></i> 2. Kiến thức & Kỹ năng tiếp thu được:
                                    </h6>
                                    <div class="small text-body" style="white-space: pre-line; line-height: 1.6;">
                                        <?= htmlspecialchars($skills ?: 'Đã nắm vững quy trình làm việc và các công cụ thực tế tại doanh nghiệp.') ?>
                                    </div>
                                </div>
                            </div>

                            <?php if ($issues): ?>
                                <div class="col-lg-6">
                                    <div class="p-3 bg-body-tertiary rounded-3 border h-100">
                                        <h6 class="fw-bold text-danger small mb-2">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i> 3. Khó khăn gặp phải & Cách giải quyết:
                                        </h6>
                                        <div class="small text-body" style="white-space: pre-line; line-height: 1.6;">
                                            <?= htmlspecialchars($issues) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($plan): ?>
                                <div class="col-lg-6">
                                    <div class="p-3 bg-body-tertiary rounded-3 border h-100">
                                        <h6 class="fw-bold text-success small mb-2">
                                            <i class="fa-solid fa-forward-step me-1"></i> 4. Kế hoạch công việc tuần tiếp theo:
                                        </h6>
                                        <div class="small text-body" style="white-space: pre-line; line-height: 1.6;">
                                            <?= htmlspecialchars($plan) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Minh chứng đính kèm -->
                        <?php if ($d['file_path']): ?>
                            <div class="mb-3">
                                <a href="<?= BASE_URL . htmlspecialchars($d['file_path']) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                                    <i class="fa-solid fa-paperclip me-1"></i> Tải về tệp minh chứng đính kèm
                                </a>
                            </div>
                        <?php endif; ?>

                        <!-- Khung Nhận xét của Giảng Viên chuẩn mực -->
                        <?php if ($d['feedback']): ?>
                            <div class="p-3 bg-success-subtle border border-success rounded-3 mt-2">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                                        <i class="fa-solid fa-chalkboard-user text-white small"></i>
                                    </div>
                                    <div class="fw-bold text-success-emphasis small">
                                        Nhận xét từ GVHD (<?= htmlspecialchars($internship['lecturer_name']) ?>):
                                    </div>
                                </div>
                                <p class="mb-0 text-body small ps-4" style="line-height: 1.6;"><?= nl2br(htmlspecialchars($d['feedback'])) ?></p>
                            </div>
                        <?php else: ?>
                            <div class="p-2 bg-body-tertiary rounded small text-secondary mt-1">
                                <i class="fa-solid fa-hourglass-half me-1 text-warning"></i> Giảng viên hướng dẫn đang xem xét và sẽ gửi nhận xét sớm cho bạn.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Modal Nộp Nhật Ký Cực Kỳ Chuyên Nghiệp (Form Chia 4 Nhóm Thông Tin) -->
    <div class="modal fade" id="addDiaryModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg border-0">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="submit_diary" value="1">
                    
                    <div class="modal-header bg-primary text-white">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-pen-fancy fa-lg"></i>
                            <div>
                                <h5 class="modal-title fw-bold mb-0">Nộp Báo Cáo Nhật Ký Thực Tập Tuần</h5>
                                <div class="small opacity-75">Điền chi tiết các đầu việc và bài học kinh nghiệm trong tuần</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>

                    <div class="modal-body p-4">
                        <!-- Nút hỗ trợ điền mẫu nhanh để test / tham khảo -->
                        <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-primary-subtle rounded-3 border border-primary-subtle">
                            <span class="small text-primary fw-medium">
                                <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Muốn điền nhanh khung mẫu báo cáo?
                            </span>
                            <button type="button" class="btn btn-primary btn-sm py-1 px-3" onclick="fillDiaryTemplate()">
                                🪄 Áp dụng mẫu gợi ý
                            </button>
                        </div>

                        <!-- Nhóm 1: Tuần & Tiêu đề -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold small">Tuần thực tập: <span class="text-danger">*</span></label>
                                <select name="week_no" id="inputWeekNo" class="form-select" required>
                                    <?php for ($i = 1; $i <= 8; $i++): ?>
                                        <option value="<?= $i ?>" <?= isset($submitted_weeks[$i]) ? 'disabled' : '' ?>>
                                            Tuần <?= $i ?> <?= isset($submitted_weeks[$i]) ? '(Đã nộp)' : '' ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold small">Tiêu đề tóm tắt tuần: <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="inputTitle" class="form-control" placeholder="Ví dụ: Lập trình giao diện & Tích hợp API xác thực" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Số giờ làm việc:</label>
                                <input type="number" name="hours_worked" id="inputHours" class="form-control" value="40" min="1" max="60">
                            </div>
                        </div>

                        <!-- Nhóm 2: Nội dung công việc & Kỹ năng -->
                        <div class="mb-3">
                            <label class="form-label fw-bold small">1. Nội dung chi tiết các công việc đã thực hiện: <span class="text-danger">*</span></label>
                            <textarea name="tasks_done" id="inputTasks" class="form-control" rows="4" placeholder="- Thứ 2: Họp đầu tuần cùng mentor, nhận task thiết kế CSDL...&#10;- Thứ 3: Cài đặt môi trường XAMPP, cấu hình Git repository...&#10;- Thứ 4 & 5: Viết mã nguồn module Authentication và phân quyền...&#10;- Thứ 6: Kiểm thử và sửa lỗi phát sinh..." required></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">2. Kiến thức, kỹ thuật & Công nghệ mới tiếp thu được:</label>
                            <textarea name="skills_learned" id="inputSkills" class="form-control" rows="2" placeholder="Ví dụ: Hiểu rõ cơ chế bảo mật CSRF, cách viết câu lệnh chuẩn PDO, kỹ năng làm việc nhóm với Git Flow..."></textarea>
                        </div>

                        <!-- Nhóm 3: Khó khăn & Kế hoạch -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">3. Khó khăn gặp phải & Cách giải quyết:</label>
                                <textarea name="difficulties" id="inputDifficulties" class="form-control" rows="2" placeholder="Gặp lỗi kết nối CSDL, đã trao đổi cùng mentor và giải quyết được..."></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold small">4. Kế hoạch dự kiến cho tuần tới:</label>
                                <textarea name="next_week_plan" id="inputPlan" class="form-control" rows="2" placeholder="Hoàn thiện module nộp báo cáo và viết tài liệu kiểm thử..."></textarea>
                            </div>
                        </div>

                        <!-- Nhóm 4: Upload file minh chứng dạng Drag & Drop -->
                        <div class="mb-2">
                            <label class="form-label fw-bold small">Đính kèm tệp minh chứng (Ảnh, mã nguồn nén, báo cáo PDF - nếu có):</label>
                            <div class="upload-dropzone">
                                <i class="fa-solid fa-cloud-arrow-up fa-2x text-primary mb-2 d-block"></i>
                                <span class="small fw-medium text-body">Bấm để chọn tệp hoặc kéo thả file vào đây</span>
                                <div class="text-secondary" style="font-size: 0.75rem;">(Hỗ trợ PDF, DOCX, ZIP, PNG, JPG - Tối đa 15MB)</div>
                                <input type="file" name="proof_file" class="form-control mt-2" style="max-width: 350px; margin: 0 auto;">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-body-tertiary">
                        <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Hủy bỏ</button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                            <i class="fa-solid fa-paper-plane me-1"></i> Nộp Báo Cáo Tuần
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Script điền mẫu báo cáo chuẩn -->
    <script>
    function fillDiaryTemplate() {
        document.getElementById('inputTitle').value = 'Nghiên cứu kiến trúc MVC & Xây dựng tính năng đăng ký thực tập';
        document.getElementById('inputHours').value = 40;
        document.getElementById('inputTasks').value = '- Tham gia buổi họp Onboarding đầu tuần cùng đội ngũ phòng IT của công ty.\n- Nhận nhiệm vụ thiết kế cơ sở dữ liệu cho module Quản lý ứng viên và Đăng ký nơi thực tập.\n- Viết mã nguồn Controller và Model xử lý truy vấn PDO bảo mật.\n- Thực hiện kiểm thử thủ công và viết báo cáo kết quả hoàn thành task.';
        document.getElementById('inputSkills').value = 'Nắm vững quy trình làm việc theo Agile/Scrum của doanh nghiệp, thực hành kiểm thử chức năng và kỹ năng quản lý mã nguồn Git.';
        document.getElementById('inputDifficulties').value = 'Ban đầu gặp khó khăn khi phân quyền vai trò cho 4 đối tượng, sau khi được mentor hướng dẫn đã giải quyết triệt để.';
        document.getElementById('inputPlan').value = 'Tuần tới sẽ tiếp tục xây dựng chức năng nộp báo cáo tiến độ và hoàn tất tài liệu đồ án.';
    }
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
