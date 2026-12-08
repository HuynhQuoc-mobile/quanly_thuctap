<?php
// company/applicants.php - Quản lý hồ sơ ứng viên & Lên lịch phỏng vấn (FR-11, FR-12, FR-13)
require_once __DIR__ . '/../config/database.php';
require_role('company');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id FROM companies WHERE user_id = ?");
$st->execute([$user_id]);
$company_id = $st->fetchColumn();

// Xử lý cập nhật trạng thái ứng viên (FR-12)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $app_id = intval($_POST['app_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';
    $allowed_statuses = ['Đã nộp', 'Đang xem xét', 'Hẹn phỏng vấn', 'Trúng tuyển', 'Từ chối'];

    if (!in_array($new_status, $allowed_statuses, true)) {
        set_flash('danger', 'Trạng thái hồ sơ không hợp lệ!');
        header('Location: ' . BASE_URL . 'company/applicants.php');
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE applications a
        JOIN jobs j ON a.job_id = j.id
        SET a.status = ?
        WHERE a.id = ? AND j.company_id = ?
    ");
    $stmt->execute([$new_status, $app_id, $company_id]);

    // Gửi thông báo cho sinh viên
    $stu = $pdo->prepare("SELECT s.user_id, j.title, c.name as company_name FROM applications a JOIN students s ON a.student_id = s.id JOIN jobs j ON a.job_id = j.id JOIN companies c ON j.company_id = c.id WHERE a.id = ? AND j.company_id = ?");
    $stu->execute([$app_id, $company_id]);
    $stu_info = $stu->fetch();
    if ($stu_info) {
        add_notification($pdo, $stu_info['user_id'], "Cập nhật hồ sơ ứng tuyển: $new_status", "Hồ sơ của bạn cho vị trí '{$stu_info['title']}' tại {$stu_info['company_name']} đã chuyển sang trạng thái: $new_status.");
    }

    set_flash('success', "Đã cập nhật trạng thái hồ sơ thành: $new_status");
    header('Location: ' . BASE_URL . 'company/applicants.php');
    exit;
}

// Xử lý tạo lịch phỏng vấn (FR-13)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_interview'])) {
    $app_id = intval($_POST['app_id'] ?? 0);
    $interview_time = trim($_POST['interview_time'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $mode = $_POST['mode'] ?? 'Trực tiếp';
    $note = trim($_POST['note'] ?? '');

    if (!in_array($mode, ['Trực tiếp', 'Trực tuyến Google Meet / Zoom'], true)) {
        $mode = 'Trực tiếp';
    }

    // Kiểm tra quyền sở hữu ứng viên
    $own_chk = $pdo->prepare("SELECT s.user_id, j.title, c.name as company_name FROM applications a JOIN students s ON a.student_id = s.id JOIN jobs j ON a.job_id = j.id JOIN companies c ON j.company_id = c.id WHERE a.id = ? AND j.company_id = ?");
    $own_chk->execute([$app_id, $company_id]);
    $stu_info = $own_chk->fetch();

    if (!$stu_info || empty($interview_time) || empty($location)) {
        set_flash('danger', 'Thông tin lịch phỏng vấn không hợp lệ hoặc thiếu dữ liệu!');
        header('Location: ' . BASE_URL . 'company/applicants.php');
        exit;
    }

    // Cập nhật hoặc thêm mới lịch phỏng vấn
    $stmt = $pdo->prepare("
        INSERT INTO interviews (application_id, interview_time, location, mode, note)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE interview_time = VALUES(interview_time), location = VALUES(location), mode = VALUES(mode), note = VALUES(note)
    ");
    $stmt->execute([$app_id, $interview_time, $location, $mode, $note]);

    // Đồng thời chuyển trạng thái hồ sơ sang "Hẹn phỏng vấn"
    $up = $pdo->prepare("UPDATE applications SET status = 'Hẹn phỏng vấn' WHERE id = ?");
    $up->execute([$app_id]);

    // Gửi thông báo trực tiếp cho sinh viên
    add_notification($pdo, $stu_info['user_id'], "Lịch hẹn phỏng vấn mới!", "Công ty {$stu_info['company_name']} đã gửi lịch phỏng vấn vị trí '{$stu_info['title']}' vào lúc " . date('d/m/Y H:i', strtotime($interview_time)) . " tại: $location.");

    set_flash('success', 'Đã tạo lịch phỏng vấn và gửi thông báo tới sinh viên!');
    header('Location: ' . BASE_URL . 'company/applicants.php');
    exit;
}

// Bộ lọc
$job_filter = intval($_GET['job_id'] ?? 0);
$status_filter = trim($_GET['status'] ?? '');

$sql = "
    SELECT a.*, s.full_name as student_name, s.student_code, s.class, s.major, s.phone,
           j.title as job_title, j.id as job_id,
           iv.interview_time, iv.location as interview_location, iv.mode as interview_mode
    FROM applications a
    JOIN students s ON a.student_id = s.id
    JOIN jobs j ON a.job_id = j.id
    LEFT JOIN interviews iv ON a.id = iv.application_id
    WHERE j.company_id = ?
";
$params = [$company_id];

if ($job_filter > 0) {
    $sql .= " AND j.id = ?";
    $params[] = $job_filter;
}
if (!empty($status_filter)) {
    $sql .= " AND a.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY a.applied_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$applicants = $stmt->fetchAll();

// Lấy danh sách việc làm của công ty để lọc
$my_jobs = $pdo->prepare("SELECT id, title FROM jobs WHERE company_id = ?");
$my_jobs->execute([$company_id]);
$jobs_list = $my_jobs->fetchAll();

$page_title = 'Duyệt hồ sơ ứng viên';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-users-viewfinder text-primary me-2"></i>Quản Lý Hồ Sơ Ứng Viên</h3>
        <p class="text-secondary small mb-0">Sàng lọc CV, cập nhật trạng thái xét duyệt và sắp xếp lịch phỏng vấn sinh viên</p>
    </div>
</div>

<!-- Bộ lọc ứng viên -->
<div class="card card-custom p-3 mb-4">
    <form action="" method="GET" class="row g-3">
        <div class="col-md-5">
            <label class="form-label small fw-medium">Lọc theo vị trí tuyển</label>
            <select name="job_id" class="form-select form-select-sm">
                <option value="0">-- Tất cả vị trí --</option>
                <?php foreach ($jobs_list as $jb): ?>
                    <option value="<?= $jb['id'] ?>" <?= $job_filter === $jb['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($jb['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-medium">Lọc theo trạng thái</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="Đã nộp" <?= $status_filter === 'Đã nộp' ? 'selected' : '' ?>>Đã nộp</option>
                <option value="Đang xem xét" <?= $status_filter === 'Đang xem xét' ? 'selected' : '' ?>>Đang xem xét</option>
                <option value="Hẹn phỏng vấn" <?= $status_filter === 'Hẹn phỏng vấn' ? 'selected' : '' ?>>Hẹn phỏng vấn</option>
                <option value="Trúng tuyển" <?= $status_filter === 'Trúng tuyển' ? 'selected' : '' ?>>Trúng tuyển</option>
                <option value="Từ chối" <?= $status_filter === 'Từ chối' ? 'selected' : '' ?>>Từ chối</option>
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i> Lọc danh sách
            </button>
        </div>
    </form>
</div>

<!-- Bảng danh sách ứng viên -->
<?php if (empty($applicants)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-solid fa-users fa-3x text-secondary mb-3"></i>
        <h5>Không có hồ sơ nào phù hợp tiêu chí</h5>
        <p class="text-secondary small mb-0">Hồ sơ sinh viên nộp vào sẽ hiển thị tại đây.</p>
    </div>
<?php else: ?>
    <div class="card card-custom p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Sinh viên</th>
                        <th>MSSV / Lớp</th>
                        <th>Vị trí ứng tuyển</th>
                        <th>CV & Lời nhắn</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applicants as $app): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold"><?= htmlspecialchars($app['student_name']) ?></div>
                                <div class="text-secondary small"><i class="fa-solid fa-phone me-1"></i><?= htmlspecialchars($app['phone'] ?: 'Chưa cập nhật') ?></div>
                            </td>
                            <td>
                                <div><b><?= htmlspecialchars($app['student_code']) ?></b></div>
                                <div class="text-secondary small"><?= htmlspecialchars($app['class']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold small"><?= htmlspecialchars($app['job_title']) ?></div>
                                <div class="text-secondary small">Nộp ngày: <?= date('d/m/Y', strtotime($app['applied_at'])) ?></div>
                            </td>
                            <td>
                                <?php if ($app['cv_path']): ?>
                                    <a href="<?= BASE_URL . htmlspecialchars($app['cv_path']) ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2 small mb-1">
                                        <i class="fa-solid fa-file-pdf me-1"></i> Xem CV
                                    </a>
                                <?php endif; ?>
                                <?php if ($app['cover_letter']): ?>
                                    <div class="text-secondary small text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($app['cover_letter']) ?>">
                                        <?= htmlspecialchars($app['cover_letter']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                    $badge = 'bg-secondary';
                                    if ($app['status'] === 'Trúng tuyển') $badge = 'bg-success';
                                    elseif ($app['status'] === 'Hẹn phỏng vấn') $badge = 'bg-info text-dark';
                                    elseif ($app['status'] === 'Từ chối') $badge = 'bg-danger';
                                    elseif ($app['status'] === 'Đang xem xét') $badge = 'bg-warning text-dark';
                                    elseif ($app['status'] === 'Đã nộp') $badge = 'bg-primary';
                                ?>
                                <span class="badge <?= $badge ?>"><?= $app['status'] ?></span>
                                <?php if ($app['interview_time']): ?>
                                    <div class="text-info small mt-1">
                                        <i class="fa-regular fa-calendar-check me-1"></i><?= date('d/m H:i', strtotime($app['interview_time'])) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-1">
                                    <!-- Nút xếp lịch phỏng vấn -->
                                    <button class="btn btn-outline-info btn-sm" onclick="openInterviewModal(<?= $app['id'] ?>, <?= htmlspecialchars(json_encode($app['student_name']), ENT_QUOTES, 'UTF-8') ?>)" title="Hẹn phỏng vấn">
                                        <i class="fa-solid fa-calendar-plus"></i>
                                    </button>

                                    <!-- Nút đổi trạng thái nhanh -->
                                    <div class="dropdown">
                                        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            Duyệt
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <form method="POST">
                                                    <input type="hidden" name="update_status" value="1">
                                                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                                    <input type="hidden" name="status" value="Đang xem xét">
                                                    <button type="submit" class="dropdown-item">⏳ Đang xem xét</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST">
                                                    <input type="hidden" name="update_status" value="1">
                                                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                                    <input type="hidden" name="status" value="Trúng tuyển">
                                                    <button type="submit" class="dropdown-item text-success fw-bold">✅ Chấp nhận (Trúng tuyển)</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form method="POST">
                                                    <input type="hidden" name="update_status" value="1">
                                                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                                    <input type="hidden" name="status" value="Từ chối">
                                                    <button type="submit" class="dropdown-item text-danger">❌ Từ chối hồ sơ</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Lên lịch phỏng vấn (FR-13) -->
<div class="modal fade" id="interviewModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="schedule_interview" value="1">
                <input type="hidden" name="app_id" id="modalAppId" value="">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-calendar-days me-2 text-primary"></i>Hẹn Lịch Phỏng Vấn
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Ứng viên:</label>
                        <input type="text" id="modalStudentName" class="form-control" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Thời gian phỏng vấn: <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="interview_time" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Hình thức:</label>
                        <select name="mode" class="form-select">
                            <option value="Trực tiếp">Trực tiếp tại văn phòng</option>
                            <option value="Trực tuyến Google Meet / Zoom">Trực tuyến (Google Meet / Zoom / MS Teams)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Địa điểm / Đường dẫn phòng họp trực tuyến: <span class="text-danger">*</span></label>
                        <input type="text" name="location" class="form-control" placeholder="Phòng PV 2, Tầng 3 hoặc link meet.google.com/..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium">Ghi chú cho ứng viên:</label>
                        <textarea name="note" class="form-control" rows="2" placeholder="Mang theo laptop, tài liệu đồ án..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="fa-solid fa-paper-plane me-1"></i> Xác Nhận Lịch Phỏng Vấn
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openInterviewModal(appId, studentName) {
    document.getElementById('modalAppId').value = appId;
    document.getElementById('modalStudentName').value = studentName;
    new bootstrap.Modal(document.getElementById('interviewModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

