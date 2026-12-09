<?php
// admin/statistics.php - Báo cáo thống kê & Biểu đồ trực quan (FR-32, Mục 4.11)
require_once __DIR__ . '/../config/database.php';
require_role('admin');

// 1. Thống kê tổng số
$total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_companies = $pdo->query("SELECT COUNT(*) FROM companies WHERE status = 'approved'")->fetchColumn();
$total_jobs = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'approved'")->fetchColumn();
$total_interns = $pdo->query("SELECT COUNT(*) FROM internships WHERE status = 'Đang thực tập'")->fetchColumn();
$total_completed = $pdo->query("SELECT COUNT(*) FROM evaluations WHERE final_score IS NOT NULL")->fetchColumn();

// 2. Dữ liệu cho Biểu đồ Tròn: Phân bổ trạng thái sinh viên (không đếm trùng SV đã có điểm)
$status_active_only = (int)$pdo->query("SELECT COUNT(*) FROM internships i LEFT JOIN evaluations ev ON i.id = ev.internship_id WHERE i.status = 'Đang thực tập' AND ev.final_score IS NULL")->fetchColumn();
$status_active = $status_active_only;
$status_done = (int)$total_completed;
$status_unassigned = max(0, (int)$total_students - $status_active - $status_done);

// 3. Dữ liệu cho Biểu đồ Cột: Top doanh nghiệp tiếp nhận thực tập sinh
$companies_chart = $pdo->query("
    SELECT c.name, COUNT(ir.id) as intern_count
    FROM companies c
    LEFT JOIN internship_registrations ir ON c.id = ir.company_id AND ir.status = 'Đã duyệt'
    GROUP BY c.id
    ORDER BY intern_count DESC
    LIMIT 5
")->fetchAll();

$chart_labels = [];
$chart_data = [];
foreach ($companies_chart as $cc) {
    $chart_labels[] = $cc['name'];
    $chart_data[] = (int)$cc['intern_count'];
}

// 4. Bảng tổng hợp điểm sinh viên toàn khóa
$grades_stmt = $pdo->query("
    SELECT s.full_name as student_name, s.student_code, s.class,
           c.name as company_name, l.full_name as lecturer_name,
           ev.company_score, ev.lecturer_score, ev.final_score
    FROM students s
    LEFT JOIN internship_registrations ir ON s.id = ir.student_id AND ir.status = 'Đã duyệt'
    LEFT JOIN companies c ON ir.company_id = c.id
    LEFT JOIN internships i ON ir.id = i.registration_id
    LEFT JOIN lecturers l ON i.lecturer_id = l.id
    LEFT JOIN evaluations ev ON i.id = ev.internship_id
    ORDER BY ev.final_score DESC, s.student_code ASC
");
$student_grades = $grades_stmt->fetchAll();

$page_title = 'Báo cáo thống kê & Biểu đồ trực quan';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
@media print {
    .navbar, footer, .btn-print, .theme-toggle-btn { display: none !important; }
    .card { border: none !important; box-shadow: none !important; }
    body { background: white !important; color: black !important; }
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-chart-pie text-primary me-2"></i>Báo Cáo Thống Kê & Phân Tích Thực Tập</h3>
        <p class="text-secondary small mb-0">Biểu đồ trực quan tiến độ và kết quả hợp tác doanh nghiệp (FR-32)</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-primary btn-sm btn-print">
        <i class="fa-solid fa-print me-1"></i> In / Xuất Báo Cáo
    </button>
</div>

<!-- 4 Thẻ thống kê tổng hợp -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-primary border-4">
            <h4 class="fw-bold mb-0 text-primary"><?= $total_students ?></h4>
            <div class="text-secondary small">Tổng số Sinh viên</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-info border-4">
            <h4 class="fw-bold mb-0 text-info"><?= $total_interns ?></h4>
            <div class="text-secondary small">Đang đi thực tập</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-success border-4">
            <h4 class="fw-bold mb-0 text-success"><?= $total_completed ?></h4>
            <div class="text-secondary small">Đã hoàn thành & có điểm</div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card card-custom p-3 text-center border-start border-warning border-4">
            <h4 class="fw-bold mb-0 text-warning"><?= $total_companies ?></h4>
            <div class="text-secondary small">Doanh nghiệp đối tác</div>
        </div>
    </div>
</div>

<!-- 2 Biểu đồ Chart.js trực quan -->
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card card-custom p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-chart-pie me-2 text-primary"></i>Phân Bổ Trạng Thái Sinh Viên</h5>
            <div style="position: relative; height: 260px;">
                <canvas id="statusDoughnutChart"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-custom p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-chart-simple me-2 text-success"></i>Top Doanh Nghiệp Tiếp Nhận Sinh Viên</h5>
            <div style="position: relative; height: 260px;">
                <canvas id="companyBarChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Bảng tổng hợp điểm toàn khóa có xếp loại -->
<div class="card card-custom p-4 mb-5">
    <h5 class="fw-bold mb-3"><i class="fa-solid fa-table-list me-2 text-primary"></i>Bảng Điểm Đánh Giá Thực Tập Toàn Khóa</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>MSSV</th>
                    <th>Họ và tên</th>
                    <th>Lớp</th>
                    <th>Doanh nghiệp</th>
                    <th>GV Hướng dẫn</th>
                    <th class="text-center">Điểm DN (40%)</th>
                    <th class="text-center">Điểm GV (60%)</th>
                    <th class="text-center">Tổng kết</th>
                    <th>Xếp loại</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($student_grades as $sg): ?>
                    <tr>
                        <td><b><?= htmlspecialchars($sg['student_code']) ?></b></td>
                        <td class="fw-semibold"><?= htmlspecialchars($sg['student_name']) ?></td>
                        <td><?= htmlspecialchars($sg['class']) ?></td>
                        <td><?= htmlspecialchars($sg['company_name'] ?: 'Chưa tiếp nhận') ?></td>
                        <td><?= htmlspecialchars($sg['lecturer_name'] ?: 'Chưa phân công') ?></td>
                        <td class="text-center">
                            <?= $sg['company_score'] !== null ? number_format($sg['company_score'], 1) : '-' ?>
                        </td>
                        <td class="text-center">
                            <?= $sg['lecturer_score'] !== null ? number_format($sg['lecturer_score'], 1) : '-' ?>
                        </td>
                        <td class="text-center fw-bold text-primary fs-6">
                            <?= $sg['final_score'] !== null ? number_format($sg['final_score'], 1) : 'Chưa có' ?>
                        </td>
                        <td>
                            <?php if ($sg['final_score'] !== null): ?>
                                <?php
                                    $score = $sg['final_score'];
                                    if ($score >= 8.5) echo '<span class="badge bg-success">Xuất sắc</span>';
                                    elseif ($score >= 7.0) echo '<span class="badge bg-primary">Khá - Giỏi</span>';
                                    elseif ($score >= 5.0) echo '<span class="badge bg-warning text-dark">Trung bình</span>';
                                    else echo '<span class="badge bg-danger">Không đạt</span>';
                                ?>
                            <?php else: ?>
                                <span class="badge bg-secondary">Đang học</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Script vẽ biểu đồ Chart.js -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    // 1. Biểu đồ tròn Doughnut
    const ctxDoughnut = document.getElementById('statusDoughnutChart').getContext('2d');
    new Chart(ctxDoughnut, {
        type: 'doughnut',
        data: {
            labels: ['Đang thực tập', 'Đã hoàn thành', 'Chưa có nơi thực tập'],
            datasets: [{
                data: [<?= $status_active ?>, <?= $status_done ?>, <?= $status_unassigned ?>],
                backgroundColor: ['#0d6efd', '#198754', '#ffc107'],
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // 2. Biểu đồ cột Bar Chart
    const ctxBar = document.getElementById('companyBarChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chart_labels) ?>,
            datasets: [{
                label: 'Số lượng sinh viên tiếp nhận',
                data: <?= json_encode($chart_data) ?>,
                backgroundColor: '#0d6efd',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
