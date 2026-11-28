<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$is_logged = isset($_SESSION['user_id']);
$user_role = $_SESSION['role'] ?? null;
$user_name = $_SESSION['full_name'] ?? 'Người dùng';
$user_id = $_SESSION['user_id'] ?? null;

$unread_notifs = 0;
$recent_notifs = [];
if ($is_logged && isset($pdo)) {
    $unread_notifs = get_unread_notification_count($pdo, $user_id);
    $recent_notifs = get_recent_notifications($pdo, $user_id, 5);
}

// Xác định trang hiện tại để làm sáng (active) menu tương ứng
$current_script = basename($_SERVER['SCRIPT_NAME']);
$current_dir = basename(dirname($_SERVER['SCRIPT_NAME']));

function is_nav_active($page, $dir = null) {
    global $current_script, $current_dir;
    if ($dir !== null) {
        return ($current_dir === $dir && $current_script === $page);
    }
    return ($current_script === $page && !in_array($current_dir, ['student', 'company', 'lecturer', 'admin']));
}
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' - ' : '' ?>Hệ Thống Quản Lý Thực Tập & Kết Nối Doanh Nghiệp | ĐH Quy Nhơn</title>
    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6.5 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Chart.js 4.4 -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom Style -->
    <style>
        :root {
            --font-family-base: 'Inter', system-ui, -apple-system, sans-serif;
            --primary-color: #0d6efd;
            --primary-hover: #0b5ed7;
        }
        body {
            font-family: var(--font-family-base);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: var(--bs-body-bg);
            color: var(--bs-body-color);
            line-height: 1.6;
        }

        /* Mở rộng chiều rộng trang web trên màn hình máy tính lớn để thoáng đãng, rộng rãi, không bị gò bó */
        @media (min-width: 1200px) {
            .container, .container-lg, .container-md, .container-sm, .container-xl, .container-xxl {
                max-width: 95%;
                padding-left: 1.5rem;
                padding-right: 1.5rem;
            }
        }
        @media (min-width: 1400px) {
            .container, .container-lg, .container-md, .container-sm, .container-xl, .container-xxl {
                max-width: 1540px;
                padding-left: 2rem;
                padding-right: 2rem;
            }
        }
        @media (min-width: 1600px) {
            .container, .container-lg, .container-md, .container-sm, .container-xl, .container-xxl {
                max-width: 1720px;
                padding-left: 2.5rem;
                padding-right: 2.5rem;
            }
        }
        @media (min-width: 1920px) {
            .container, .container-lg, .container-md, .container-sm, .container-xl, .container-xxl {
                max-width: 1820px;
            }
        }

        .navbar-brand-badge {
            font-size: 0.75rem;
            background: #e7f1ff;
            color: #0d6efd;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 600;
        }
        [data-bs-theme="dark"] .navbar-brand-badge {
            background: #1e3a5f;
            color: #8bb9fe;
        }
        .role-badge {
            font-size: 0.75rem;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
        }
        .role-admin { background-color: #f8d7da; color: #842029; }
        .role-lecturer { background-color: #d1e7dd; color: #0f5132; }
        .role-company { background-color: #cff4fc; color: #055160; }
        .role-student { background-color: #fff3cd; color: #664d03; }
        .card-custom {
            border: 1px solid rgba(0,0,0,0.07);
            border-radius: 14px;
            transition: all 0.25s ease-in-out;
            box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        }
        [data-bs-theme="dark"] .card-custom {
            border-color: rgba(255,255,255,0.1);
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        .card-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.07);
        }
        .navbar-nav .nav-link {
            transition: all 0.2s ease;
            border-radius: 6px;
            padding: 6px 12px !important;
            color: var(--bs-body-color);
        }
        .navbar-nav .nav-link:hover {
            color: var(--bs-primary);
        }
        .navbar-nav .nav-link.active {
            color: var(--bs-primary) !important;
            font-weight: 700 !important;
            background-color: rgba(13, 110, 253, 0.08);
        }
        [data-bs-theme="dark"] .navbar-nav .nav-link.active {
            background-color: rgba(13, 110, 253, 0.2);
            color: #8bb9fe !important;
        }
        .theme-toggle-btn {
            border: none;
            background: transparent;
            font-size: 1.1rem;
            color: inherit;
            cursor: pointer;
            padding: 6px 12px;
            border-radius: 8px;
        }
        .notif-bell-btn {
            position: relative;
            border: none;
            background: transparent;
            font-size: 1.2rem;
            color: inherit;
            padding: 6px 10px;
            border-radius: 8px;
        }
        .notif-badge {
            position: absolute;
            top: 4px;
            right: 4px;
            font-size: 0.65rem;
            padding: 2px 5px;
            border-radius: 10px;
            background-color: #dc3545;
            color: white;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Navbar Header -->
    <nav class="navbar navbar-expand-lg border-bottom sticky-top bg-body shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-primary" href="<?= BASE_URL ?>">
                <i class="fa-solid fa-graduation-cap fa-lg"></i>
                <span>QL Thực Tập</span>
                <span class="navbar-brand-badge d-none d-sm-inline">QNU - CNTT</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link fw-medium <?= is_nav_active('index.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>"><i class="fa-solid fa-house me-1"></i> Trang chủ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-medium <?= (is_nav_active('jobs.php') || is_nav_active('job_detail.php')) ? 'active' : '' ?>" href="<?= BASE_URL ?>jobs.php"><i class="fa-solid fa-briefcase me-1"></i> Tin tuyển dụng</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-medium <?= (is_nav_active('companies.php') || is_nav_active('company_detail.php')) ? 'active' : '' ?>" href="<?= BASE_URL ?>companies.php"><i class="fa-solid fa-building-circle-check me-1"></i> Doanh nghiệp đối tác</a>
                    </li>

                    <?php if ($is_logged): ?>
                        <?php if ($user_role === 'student'): ?>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('dashboard.php', 'student') ? 'active' : '' ?>" href="<?= BASE_URL ?>student/dashboard.php">
                                    <i class="fa-solid fa-table-columns me-1"></i> Bảng điều khiển
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('my_applications.php', 'student') ? 'active' : '' ?>" href="<?= BASE_URL ?>student/my_applications.php">
                                    <i class="fa-solid fa-file-signature me-1"></i> Ứng tuyển
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('diaries.php', 'student') ? 'active' : '' ?>" href="<?= BASE_URL ?>student/diaries.php">
                                    <i class="fa-solid fa-book-journal-whills me-1"></i> Nhật ký tuần
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('reports.php', 'student') ? 'active' : '' ?>" href="<?= BASE_URL ?>student/reports.php">
                                    <i class="fa-solid fa-file-lines me-1"></i> Báo cáo cuối kỳ
                                </a>
                            </li>
                        <?php elseif ($user_role === 'company'): ?>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('dashboard.php', 'company') ? 'active' : '' ?>" href="<?= BASE_URL ?>company/dashboard.php">
                                    <i class="fa-solid fa-building me-1"></i> Bảng điều khiển
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= (is_nav_active('jobs.php', 'company') || is_nav_active('post_job.php', 'company')) ? 'active' : '' ?>" href="<?= BASE_URL ?>company/jobs.php">
                                    <i class="fa-solid fa-list-check me-1"></i> Quản lý tin
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('applicants.php', 'company') ? 'active' : '' ?>" href="<?= BASE_URL ?>company/applicants.php">
                                    <i class="fa-solid fa-users-viewfinder me-1"></i> Duyệt ứng viên
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('evaluate.php', 'company') ? 'active' : '' ?>" href="<?= BASE_URL ?>company/evaluate.php">
                                    <i class="fa-solid fa-star-half-stroke me-1"></i> Đánh giá SV
                                </a>
                            </li>
                        <?php elseif ($user_role === 'lecturer'): ?>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('dashboard.php', 'lecturer') ? 'active' : '' ?>" href="<?= BASE_URL ?>lecturer/dashboard.php">
                                    <i class="fa-solid fa-chalkboard-user me-1"></i> Bảng điều khiển
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= (is_nav_active('students.php', 'lecturer') || is_nav_active('grading.php', 'lecturer')) ? 'active' : '' ?>" href="<?= BASE_URL ?>lecturer/students.php">
                                    <i class="fa-solid fa-user-graduate me-1"></i> Sinh viên phụ trách
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('diaries.php', 'lecturer') ? 'active' : '' ?>" href="<?= BASE_URL ?>lecturer/diaries.php">
                                    <i class="fa-solid fa-comments me-1"></i> Nhật ký tuần
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('reports.php', 'lecturer') ? 'active' : '' ?>" href="<?= BASE_URL ?>lecturer/reports.php">
                                    <i class="fa-solid fa-file-contract me-1"></i> Duyệt báo cáo
                                </a>
                            </li>
                        <?php elseif ($user_role === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('dashboard.php', 'admin') ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/dashboard.php">
                                    <i class="fa-solid fa-shield-halved me-1"></i> Quản Trị
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('manage_users.php', 'admin') ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/manage_users.php">
                                    <i class="fa-solid fa-users-gear me-1"></i> Tài khoản
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('manage_jobs.php', 'admin') ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/manage_jobs.php">
                                    <i class="fa-solid fa-check-double me-1"></i> Duyệt tin
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('manage_semesters.php', 'admin') ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/manage_semesters.php">
                                    <i class="fa-solid fa-calendar-check me-1"></i> Đợt & GVHD
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link fw-medium <?= is_nav_active('statistics.php', 'admin') ? 'active' : '' ?>" href="<?= BASE_URL ?>admin/statistics.php">
                                    <i class="fa-solid fa-chart-pie me-1"></i> Thống kê & Biểu đồ
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>

                <div class="d-flex align-items-center gap-2">
                    <!-- Nút chuông thông báo (Notifications) -->
                    <?php if ($is_logged): ?>
                        <div class="dropdown">
                            <button class="notif-bell-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Thông báo">
                                <i class="fa-regular fa-bell"></i>
                                <?php if ($unread_notifs > 0): ?>
                                    <span class="notif-badge"><?= $unread_notifs ?></span>
                                <?php endif; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg p-2" style="width: 320px; max-height: 400px; overflow-y: auto;">
                                <li class="d-flex justify-content-between align-items-center px-2 py-1 border-bottom">
                                    <span class="fw-bold small">Thông báo của bạn</span>
                                    <a href="<?= BASE_URL ?>notifications.php" class="small text-decoration-none">Xem tất cả</a>
                                </li>
                                <?php if (empty($recent_notifs)): ?>
                                    <li class="text-center text-secondary small py-3">Không có thông báo mới</li>
                                <?php else: ?>
                                    <?php foreach ($recent_notifs as $nt): ?>
                                        <li class="border-bottom py-2 px-2 <?= $nt['is_read'] ? 'opacity-75' : 'bg-primary-subtle rounded' ?>">
                                            <div class="fw-semibold small"><?= htmlspecialchars($nt['title']) ?></div>
                                            <div class="small text-secondary"><?= htmlspecialchars($nt['content']) ?></div>
                                            <div class="text-secondary" style="font-size: 0.7rem;"><?= date('d/m/Y H:i', strtotime($nt['created_at'])) ?></div>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Nút chuyển Dark/Light Mode -->
                    <button class="theme-toggle-btn" id="themeToggleBtn" title="Chuyển chế độ sáng/tối">
                        <i class="fa-solid fa-moon"></i>
                    </button>

                    <?php if ($is_logged): ?>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown">
                                <i class="fa-solid fa-circle-user fa-lg"></i>
                                <span class="fw-medium"><?= htmlspecialchars($user_name) ?></span>
                                <span class="role-badge role-<?= $user_role ?>">
                                    <?php
                                        switch($user_role) {
                                            case 'admin': echo 'Quản trị viên'; break;
                                            case 'lecturer': echo 'Giảng viên'; break;
                                            case 'company': echo 'Doanh nghiệp'; break;
                                            case 'student': echo 'Sinh viên'; break;
                                            default: echo $user_role;
                                        }
                                    ?>
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <?php if ($user_role === 'student'): ?>
                                    <li><a class="dropdown-item" href="<?= BASE_URL ?>student/profile.php"><i class="fa-solid fa-id-card me-2"></i> Hồ sơ sinh viên</a></li>
                                <?php elseif ($user_role === 'company'): ?>
                                    <li><a class="dropdown-item" href="<?= BASE_URL ?>company/profile.php"><i class="fa-solid fa-city me-2"></i> Hồ sơ doanh nghiệp</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Đăng xuất</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>login.php" class="btn btn-outline-primary btn-sm px-3 fw-medium">
                            <i class="fa-solid fa-right-to-bracket me-1"></i> Đăng nhập
                        </a>
                        <a href="<?= BASE_URL ?>register.php" class="btn btn-primary btn-sm px-3 fw-medium">
                            <i class="fa-solid fa-user-plus me-1"></i> Đăng ký
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <main class="flex-grow-1 py-4">
        <div class="container">
            <?php display_flash(); ?>
