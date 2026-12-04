<?php
// company/evaluate.php - Đánh giá thực tập sinh từ Doanh nghiệp (FR-14, Mục 4.10)
require_once __DIR__ . '/../config/database.php';
require_role('company');

$user_id = $_SESSION['user_id'];
$st = $pdo->prepare("SELECT id, name FROM companies WHERE user_id = ?");
$st->execute([$user_id]);
$company = $st->fetch();
$company_id = $company['id'];

$error = '';

// Xử lý lưu đánh giá sinh viên từ doanh nghiệp
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_evaluation'])) {
    $internship_id = intval($_POST['internship_id'] ?? 0);

    // 4 tiêu chí đánh giá (thang điểm 10)
    $score_attitude = floatval($_POST['score_attitude'] ?? 10);
    $score_technical = floatval($_POST['score_technical'] ?? 10);
    $score_softskills = floatval($_POST['score_softskills'] ?? 10);
    $score_completion = floatval($_POST['score_completion'] ?? 10);
    $comment = trim($_POST['comment'] ?? '');

    // Kiểm tra quyền sở hữu sinh viên thực tập tại công ty
    $own_chk = $pdo->prepare("
        SELECT s.user_id as student_user_id, ev.lecturer_score
        FROM internships i
        JOIN internship_registrations ir ON i.registration_id = ir.id
        JOIN students s ON ir.student_id = s.id
        LEFT JOIN evaluations ev ON i.id = ev.internship_id
        WHERE i.id = ? AND ir.company_id = ?
    ");
    $own_chk->execute([$internship_id, $company_id]);
    $own_info = $own_chk->fetch();

    if (!$own_info) {
        $error = 'Không tìm thấy sinh viên thực tập thuộc doanh nghiệp của bạn!';
    } elseif (
        $score_attitude < 0 || $score_attitude > 10 ||
        $score_technical < 0 || $score_technical > 10 ||
        $score_softskills < 0 || $score_softskills > 10 ||
        $score_completion < 0 || $score_completion > 10
    ) {
        $error = 'Điểm đánh giá ở mỗi tiêu chí phải nằm trong thang điểm 0.0 đến 10.0!';
    } else {
        // Điểm trung bình đánh giá của doanh nghiệp
        $company_avg_score = round(($score_attitude + $score_technical + $score_softskills + $score_completion) / 4, 2);

        // Nếu giảng viên đã chấm điểm trước đó, tự động tính lại điểm tổng kết (40% DN + 60% GV)
        $final_score = ($own_info['lecturer_score'] !== null)
            ? round(($company_avg_score * 0.4) + (floatval($own_info['lecturer_score']) * 0.6), 2)
            : null;

        // Lưu vào bảng evaluations
        $stmt = $pdo->prepare("
            INSERT INTO evaluations (internship_id, company_score, company_comment, final_score)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                company_score = VALUES(company_score),
                company_comment = VALUES(company_comment),
                final_score = COALESCE(VALUES(final_score), final_score)
        ");
        $stmt->execute([$internship_id, $company_avg_score, $comment, $final_score]);

        // Gửi thông báo cho sinh viên
        add_notification($pdo, $own_info['student_user_id'], "Doanh nghiệp đã đánh giá thực tập!", "Công ty {$company['name']} vừa hoàn tất đánh giá kết quả thực tập của bạn với điểm số $company_avg_score/10.");

        set_flash('success', "Đã lưu đánh giá thực tập sinh thành công! Điểm doanh nghiệp: $company_avg_score / 10");
        header('Location: ' . BASE_URL . 'company/evaluate.php');
        exit;
    }
}

// Lấy danh sách sinh viên đang thực tập tại công ty
$stmt = $pdo->prepare("
    SELECT i.*, s.full_name as student_name, s.student_code, s.class, s.phone, s.user_id as student_user_id,
           ir.position, l.full_name as lecturer_name,
           ev.company_score, ev.company_comment
    FROM internships i
    JOIN internship_registrations ir ON i.registration_id = ir.id
    JOIN students s ON ir.student_id = s.id
    LEFT JOIN lecturers l ON i.lecturer_id = l.id
    LEFT JOIN evaluations ev ON i.id = ev.internship_id
    WHERE ir.company_id = ?
    ORDER BY i.id DESC
");
$stmt->execute([$company_id]);
$interns = $stmt->fetchAll();

$page_title = 'Đánh giá thực tập sinh';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-star-half-stroke text-primary me-2"></i>Đánh Giá Thực Tập Sinh</h3>
        <p class="text-secondary small mb-0">Doanh nghiệp chấm điểm theo 4 tiêu chí chuyên môn và ghi nhận xét đánh giá sinh viên (FR-14)</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (empty($interns)): ?>
    <div class="card card-custom p-5 text-center">
        <i class="fa-solid fa-user-clock fa-3x text-secondary mb-3"></i>
        <h5>Hiện chưa có sinh viên nào đang thực tập chính thức tại công ty</h5>
        <p class="text-secondary small mb-0">Khi sinh viên trúng tuyển và được phân công, danh sách sẽ hiển thị ở đây để quý doanh nghiệp chấm điểm.</p>
    </div>
<?php else: ?>
    <div class="card card-custom p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Sinh viên</th>
                        <th>MSSV / Lớp</th>
                        <th>Vị trí thực tập</th>
                        <th>Giảng viên hướng dẫn</th>
                        <th>Điểm DN chấm</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-4">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($interns as $it): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold"><?= htmlspecialchars($it['student_name']) ?></div>
                                <div class="text-secondary small"><i class="fa-solid fa-phone me-1"></i><?= htmlspecialchars($it['phone'] ?: 'Chưa cập nhật') ?></div>
                            </td>
                            <td>
                                <div><b><?= htmlspecialchars($it['student_code']) ?></b></div>
                                <div class="text-secondary small"><?= htmlspecialchars($it['class']) ?></div>
                            </td>
                            <td><span class="badge bg-secondary-subtle text-secondary"><?= htmlspecialchars($it['position']) ?></span></td>
                            <td><?= htmlspecialchars($it['lecturer_name'] ?: 'Chưa phân công') ?></td>
                            <td>
                                <?php if ($it['company_score'] !== null): ?>
                                    <span class="badge bg-success-subtle text-success fs-6 fw-bold">
                                        <?= number_format($it['company_score'], 1) ?> / 10
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning">Chưa chấm điểm</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-success"><?= $it['status'] ?></span></td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-primary" onclick="openEvalModal(<?= $it['id'] ?>, <?= $it['student_user_id'] ?>, <?= htmlspecialchars(json_encode($it['student_name']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($it['student_code']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($it['position']), ENT_QUOTES, 'UTF-8') ?>, <?= $it['company_score'] ?: 0 ?>, <?= htmlspecialchars(json_encode($it['company_comment'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)">
                                    <i class="fa-solid fa-pen-fancy me-1"></i> <?= $it['company_score'] !== null ? 'Sửa đánh giá' : 'Chấm điểm' ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Đánh giá theo 4 tiêu chí chuẩn FR-14 -->
<div class="modal fade" id="evalModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="submit_evaluation" value="1">
                <input type="hidden" name="internship_id" id="modalInternshipId" value="">
                <input type="hidden" name="student_user_id" id="modalStudentUserId" value="">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-award me-2 text-primary"></i>Đánh Giá Kết Quả Thực Tập Sinh
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="p-3 bg-body-tertiary rounded-3 border mb-3 small">
                        <b>Sinh viên:</b> <span id="modalStudentInfo" class="fw-bold text-primary"></span> | 
                        <b>Vị trí:</b> <span id="modalPositionInfo" class="fw-semibold"></span>
                    </div>

                    <h6 class="fw-bold mb-3 text-secondary">Chấm điểm theo 4 tiêu chí (Thang điểm 0 - 10):</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">1. Kỷ luật, ý thức & Thái độ làm việc:</label>
                            <input type="number" step="0.1" min="0" max="10" name="score_attitude" class="form-control" value="9.0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">2. Kiến thức chuyên môn & Kỹ thuật:</label>
                            <input type="number" step="0.1" min="0" max="10" name="score_technical" class="form-control" value="8.5" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">3. Kỹ năng mềm, giao tiếp & Làm việc nhóm:</label>
                            <input type="number" step="0.1" min="0" max="10" name="score_softskills" class="form-control" value="9.0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium">4. Mức độ hoàn thành công việc được giao:</label>
                            <input type="number" step="0.1" min="0" max="10" name="score_completion" class="form-control" value="8.5" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-medium">Nhận xét chi tiết & Đề xuất tuyển dụng:</label>
                        <textarea name="comment" id="modalComment" class="form-control" rows="4" placeholder="Nhận xét tinh thần học hỏi, điểm mạnh, điểm cần cải thiện của sinh viên..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Phiếu Đánh Giá
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEvalModal(internId, studentUserId, name, code, pos, currentScore, currentComment) {
    document.getElementById('modalInternshipId').value = internId;
    document.getElementById('modalStudentUserId').value = studentUserId;
    document.getElementById('modalStudentInfo').innerText = name + ' (' + code + ')';
    document.getElementById('modalPositionInfo').innerText = pos;
    document.getElementById('modalComment').value = currentComment || 'Sinh viên có thái độ học hỏi tốt, hòa nhập nhanh với văn hóa doanh nghiệp, hoàn thành tốt các đầu việc được giao.';
    new bootstrap.Modal(document.getElementById('evalModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
