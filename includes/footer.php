        </div><!-- end .container -->
    </main>

    <!-- Footer -->
    <footer class="border-top bg-body mt-auto py-4">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5 col-md-6">
                    <h5 class="fw-bold text-primary mb-2">
                        <i class="fa-solid fa-graduation-cap me-2"></i>TRƯỜNG ĐẠI HỌC QUY NHƠN
                    </h5>
                    <p class="text-secondary small mb-1">
                        <b>Cổng Thông Tin Thực Tập & Kết Nối Doanh Nghiệp</b>
                    </p>
                    <p class="text-secondary small mb-1">
                        <b>Đơn vị chủ quản:</b> Khoa Công nghệ Thông tin
                    </p>
                    <p class="text-secondary small mb-0">
                        <b>Địa chỉ:</b> 170 An Dương Vương, TP. Quy Nhơn, Tỉnh Bình Định
                    </p>
                </div>
                <div class="col-lg-4 col-md-6">
                    <h6 class="fw-bold mb-2">Liên kết nhanh</h6>
                    <ul class="list-unstyled text-secondary small mb-0">
                        <li class="mb-1"><a href="<?= BASE_URL ?>jobs.php" class="text-decoration-none text-secondary"><i class="fa-solid fa-angle-right me-1 text-primary"></i> Tin tuyển dụng thực tập</a></li>
                        <li class="mb-1"><a href="<?= BASE_URL ?>companies.php" class="text-decoration-none text-secondary"><i class="fa-solid fa-angle-right me-1 text-primary"></i> Doanh nghiệp đối tác</a></li>
                        <li class="mb-1"><a href="https://qnu.edu.vn" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-secondary"><i class="fa-solid fa-angle-right me-1 text-primary"></i> Cổng thông tin ĐH Quy Nhơn (QNU)</a></li>
                        <li class="mb-1"><a href="http://it.qnu.edu.vn" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-secondary"><i class="fa-solid fa-angle-right me-1 text-primary"></i> Website Khoa Công nghệ Thông tin</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-12">
                    <h6 class="fw-bold mb-2">Hỗ trợ kỹ thuật</h6>
                    <p class="text-secondary small mb-1"><i class="fa-solid fa-phone me-2 text-primary"></i>(0256) 3846 156</p>
                    <p class="text-secondary small mb-1"><i class="fa-solid fa-envelope me-2 text-primary"></i>cntt@qnu.edu.vn</p>
                    <p class="text-secondary small mb-1"><i class="fa-solid fa-globe me-2 text-primary"></i>it.qnu.edu.vn</p>
                    <div class="badge bg-primary-subtle text-primary border border-primary-subtle mt-2">
                        Hệ thống Đào tạo & Thực tập số hóa
                    </div>
                </div>
            </div>
            <hr class="my-3 opacity-25">
            <div class="text-center text-secondary small">
                &copy; <?= date('Y') ?> Cổng Thông Tin Thực Tập & Kết Nối Doanh Nghiệp - Trường Đại học Quy Nhơn. Bản quyền thuộc về Khoa Công nghệ Thông tin.
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Script chuyển chế độ Sáng / Tối (Dark / Light Theme) -->
    <script>
        const themeToggleBtn = document.getElementById('themeToggleBtn');
        const htmlElement = document.documentElement;

        // Đọc cấu hình từ localStorage
        const savedTheme = localStorage.getItem('theme') || 'light';
        htmlElement.setAttribute('data-bs-theme', savedTheme);
        updateThemeIcon(savedTheme);

        if (themeToggleBtn) {
            themeToggleBtn.addEventListener('click', () => {
                const currentTheme = htmlElement.getAttribute('data-bs-theme');
                const newTheme = currentTheme === 'light' ? 'dark' : 'light';
                htmlElement.setAttribute('data-bs-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                updateThemeIcon(newTheme);
            });
        }

        function updateThemeIcon(theme) {
            if (!themeToggleBtn) return;
            if (theme === 'dark') {
                themeToggleBtn.innerHTML = '<i class="fa-solid fa-sun text-warning"></i>';
                themeToggleBtn.setAttribute('title', 'Chuyển sang chế độ Sáng');
            } else {
                themeToggleBtn.innerHTML = '<i class="fa-solid fa-moon text-secondary"></i>';
                themeToggleBtn.setAttribute('title', 'Chuyển sang chế độ Tối');
            }
        }
    </script>
</body>
</html>
