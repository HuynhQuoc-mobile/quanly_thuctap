<?php
// config/auto_seed.php - Tự động tạo dữ liệu mẫu 9 doanh nghiệp đối tác hàng đầu
if (!isset($pdo)) return;

$password_hash = '$2y$10$B6jvECa1P0TT0ogaZvyn1uQs/G55c1R6hrh2T5qslB0qzCle5kuSO'; // Mật khẩu mặc định: 123456

$semester_id = $pdo->query("SELECT id FROM semesters LIMIT 1")->fetchColumn() ?: 1;

$companies_seed = [
    [
        'email' => 'tuyendung@tmasolutions.vn',
        'name' => 'TMA Solutions Bình Định (TMA Innovation Park)',
        'tax_code' => '0302324156',
        'address' => 'Công viên Sáng tạo TMA, Thung lũng Quy Hòa, TP. Quy Nhơn, Bình Định',
        'website' => 'https://tmasolutions.vn',
        'description' => 'Một trong những tập đoàn công nghệ phần mềm hàng đầu Việt Nam. Công viên Sáng tạo TMA tại Quy Nhơn là trung tâm nghiên cứu AI, IoT và Khoa học dữ liệu trọng điểm miền Trung.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Trí tuệ Nhân tạo & Khoa học Dữ liệu (AI / Data Science)',
                'description' => 'Tham gia nghiên cứu và phát triển các mô hình Computer Vision và NLP phục vụ phân tích dữ liệu thực tế. Xây dựng pipeline xử lý dữ liệu và huấn luyện mô hình học máy.',
                'requirements' => 'Sinh viên năm 3, năm 4 chuyên ngành CNTT/Khoa học dữ liệu. Thành thạo Python, hiểu các thư viện PyTorch/TensorFlow, OpenCV, Pandas.',
                'slots' => 5,
                'deadline' => '2026-12-25'
            ],
            [
                'title' => 'Thực tập sinh Lập trình Nhúng & IoT (Embedded / C / C++)',
                'description' => 'Phát triển phần mềm firmware cho các thiết bị IoT thông minh, giao tiếp UART, I2C, SPI. Tích hợp cảm biến và truyền dữ liệu lên nền tảng đám mây.',
                'requirements' => 'Sinh viên chuyên ngành CNTT, Kỹ thuật Máy tính hoặc Điện tử. Nắm chắc ngôn ngữ C/C++, tư duy lập trình phần cứng và giao thức mạng không dây.',
                'slots' => 3,
                'deadline' => '2026-12-20'
            ]
        ]
    ],
    [
        'email' => 'tuyendung@vnpt.vn',
        'name' => 'Viễn thông Bình Định - Tập đoàn VNPT',
        'tax_code' => '0100684378',
        'address' => 'Số 01 Nguyễn Tất Thành, TP. Quy Nhơn, Tỉnh Bình Định',
        'website' => 'https://vnpt.com.vn',
        'description' => 'Tập đoàn Bưu chính Viễn thông Việt Nam chi nhánh Bình Định, đơn vị chủ lực triển khai các giải pháp Chính phủ số, Y tế số, Giáo dục thông minh cho địa phương.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Triển khai Phần mềm & Giải pháp Số',
                'description' => 'Hỗ trợ cấu hình, triển khai và kiểm thử các giải pháp phần mềm quản lý công vụ, y tế, giáo dục cho các đơn vị hành chính và doanh nghiệp tại Bình Định.',
                'requirements' => 'Nắm vững kiến thức hệ thống cơ sở dữ liệu SQL Server/MySQL, kỹ năng giao tiếp tốt, cẩn thận và có tinh thần trách nhiệm cao.',
                'slots' => 4,
                'deadline' => '2026-12-30'
            ]
        ]
    ],
    [
        'email' => 'careers@kms-technology.com',
        'name' => 'KMS Technology Vietnam',
        'tax_code' => '0309101234',
        'address' => '28 Trường Sơn, Phường 2, Quận Tân Bình, TP. Hồ Chí Minh',
        'website' => 'https://kms-technology.com',
        'description' => 'Công ty dịch vụ phần mềm quốc tế hàng đầu với hơn 15 năm kinh nghiệm, chuyên cung cấp dịch vụ kỹ thuật phần mềm chất lượng cao cho khách hàng Hoa Kỳ.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Lập trình Frontend (ReactJS / TypeScript)',
                'description' => 'Xây dựng giao diện ứng dụng web Single Page Application hiện đại với ReactJS, Next.js và TailwindCSS. Tối ưu trải nghiệm người dùng và hiệu năng tải trang.',
                'requirements' => 'Nắm chắc kiến thức HTML5, CSS3, JavaScript ES6+. Có sản phẩm mẫu hoặc hiểu biết về React Hook, Redux/Zustand, RESTful API.',
                'slots' => 4,
                'deadline' => '2026-12-18'
            ]
        ]
    ],
    [
        'email' => 'recruitment@vng.com.vn',
        'name' => 'Công ty Cổ phần VNG (VNG Corporation)',
        'tax_code' => '0303579486',
        'address' => 'VNG Campus, Đường số 13, KCX Tân Thuận, Quận 7, TP. Hồ Chí Minh',
        'website' => 'https://vng.com.vn',
        'description' => 'Kỳ lân công nghệ đầu tiên của Việt Nam với các sản phẩm quốc dân như Zalo, Zing MP3, ZaloPay và hàng loạt tựa game phát hành toàn cầu.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Kỹ sư Backend (Golang / Node.js / Distributed Systems)',
                'description' => 'Tham gia thiết kế và bảo trì hệ thống chịu tải cao (High Concurrency) phục vụ hàng triệu người dùng hàng ngày. Xử lý kiến trúc Microservices và cơ sở dữ liệu phân tán.',
                'requirements' => 'Tư duy thuật toán và cấu trúc dữ liệu xuất sắc. Có kinh nghiệm với Golang hoặc Node.js, hiểu biết về Redis, Kafka, Docker.',
                'slots' => 6,
                'deadline' => '2026-12-28'
            ]
        ]
    ],
    [
        'email' => 'hr@misa.com.vn',
        'name' => 'Công ty Cổ phần MISA (MISA JSC)',
        'tax_code' => '0101243150',
        'address' => 'Tòa nhà MISA, Công viên phần mềm Quang Trung, Quận 12, TP. Hồ Chí Minh',
        'website' => 'https://misa.vn',
        'description' => 'Doanh nghiệp CNTT hàng đầu Việt Nam cung cấp nền tảng kế toán tài chính, hóa đơn điện tử và phần mềm quản trị doanh nghiệp SME cho hàng trăm nghìn khách hàng.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Lập trình .NET Core / C# Backend',
                'description' => 'Phát triển các module nghiệp vụ tài chính - hóa đơn trên nền tảng .NET Core và SQL Server. Viết Unit Test và tối ưu câu truy vấn cơ sở dữ liệu lớn.',
                'requirements' => 'Nắm vững kiến thức C#, .NET Core, LINQ, Entity Framework. Tư duy hướng đối tượng OOP và thiết kế cơ sở dữ liệu quan hệ tốt.',
                'slots' => 5,
                'deadline' => '2026-12-22'
            ]
        ]
    ],
    [
        'email' => 'talent@nashtechglobal.com',
        'name' => 'NashTech Vietnam (Harvey Nash Group)',
        'tax_code' => '0302196658',
        'address' => 'Tòa nhà E-Town, 364 Cộng Hòa, Quận Tân Bình, TP. Hồ Chí Minh',
        'website' => 'https://nashtechglobal.com',
        'description' => 'Tập đoàn công nghệ toàn cầu có trụ sở chính tại Vương Quốc Anh, chuyên gia trong lĩnh vực chuyển đổi số, phát triển phần mềm và dịch vụ đám mây cho thị trường Châu Âu.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Kỹ sư Điện toán Đám mây & DevOps (AWS / Docker)',
                'description' => 'Tìm hiểu và thiết lập đường ống CI/CD tự động (GitLab CI, GitHub Actions), triển khai ứng dụng dạng container trên nền tảng đám mây AWS / Azure.',
                'requirements' => 'Có kiến thức về hệ điều hành Linux, mạng máy tính, Git và cơ bản về Docker. Khả năng đọc hiểu tài liệu tiếng Anh tốt.',
                'slots' => 3,
                'deadline' => '2026-12-31'
            ]
        ]
    ],
    [
        'email' => 'tuyendung@cmctelecom.vn',
        'name' => 'Tập đoàn Công nghệ CMC (CMC Telecom)',
        'tax_code' => '0102900741',
        'address' => 'Tòa nhà CMC, Phố Duy Tân, Dịch Vọng Hậu, Quận Cầu Giấy, Hà Nội',
        'website' => 'https://cmctelecom.vn',
        'description' => 'Tập đoàn công nghệ thông tin - viễn thông hàng đầu Việt Nam, sở hữu hệ thống Trung tâm Dữ liệu chuẩn quốc tế Tier III và nền tảng hạ tầng số vững mạnh.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Quản trị Hệ thống & Hạ tầng Mạng (System Admin)',
                'description' => 'Tham gia quản trị, giám sát và vận hành máy chủ Linux/Windows, giải pháp ảo hóa VMware, Proxmox và hệ thống lưu trữ SAN/NAS.',
                'requirements' => 'Đam mê hạ tầng phần cứng, mạng và hệ thống. Ưu tiên sinh viên chuyên ngành Mạng máy tính & Truyền thông hoặc ATTT.',
                'slots' => 3,
                'deadline' => '2026-12-15'
            ]
        ]
    ],
    [
        'email' => 'techcareers@techcombank.com.vn',
        'name' => 'Techcombank Digital (Ngân hàng TMCP Kỹ Thương Việt Nam)',
        'tax_code' => '0100230800',
        'address' => '6 Quang Trung, Phường Trần Hưng Đạo, Quận Hoàn Kiếm, Hà Nội',
        'website' => 'https://techcombank.com',
        'description' => 'Trung tâm Công nghệ Ngân hàng Số tiên phong kiến tạo trải nghiệm tài chính vượt trội, ứng dụng Big Data, Microservices và bảo mật tiêu chuẩn quốc tế.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Lập trình Di động Flutter / Native Mobile',
                'description' => 'Tham gia xây dựng các tính năng mới trên ứng dụng Mobile Banking hàng đầu, tích hợp API thanh toán, xác thực sinh trắc học và tối ưu giao diện.',
                'requirements' => 'Nắm vững kiến thức lập trình di động với Flutter (Dart) hoặc Kotlin/Swift. Hiểu biết về State Management (Bloc, Provider) và REST API.',
                'slots' => 4,
                'deadline' => '2026-12-25'
            ]
        ]
    ],
    [
        'email' => 'tuyendung@fpt.vn',
        'name' => 'Công ty Cổ phần Viễn thông FPT (FPT Telecom Quy Nhơn)',
        'tax_code' => '0101778163',
        'address' => '94 Phạm Hùng, Phường Lê Hồng Phong, TP. Quy Nhơn, Tỉnh Bình Định',
        'website' => 'https://fpt.vn',
        'description' => 'Chi nhánh FPT Telecom tại Bình Định, cung cấp hạ tầng Internet cáp quang tốc độ cao, hệ sinh thái Smart Home, truyền hình tương tác FPT Play và bảo mật mạng.',
        'jobs' => [
            [
                'title' => 'Thực tập sinh Phân tích Dữ liệu Kinh doanh (Data Analyst - SQL / PowerBI)',
                'description' => 'Thu thập, xử lý và làm sạch dữ liệu người dùng dịch vụ viễn thông. Xây dựng các báo cáo Dashboard trực quan trên Power BI phục vụ phân tích thị trường.',
                'requirements' => 'Thành thạo ngôn ngữ truy vấn SQL, có kỹ năng trực quan hóa dữ liệu với Power BI hoặc Tableau. Tư duy phân tích logic và nhạy bén với số liệu.',
                'slots' => 4,
                'deadline' => '2026-12-20'
            ]
        ]
    ]
];

try {
    foreach ($companies_seed as $c) {
        // 1. Kiểm tra tài khoản user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$c['email']]);
        $user_id = $stmt->fetchColumn();

        if (!$user_id) {
            $stmt = $pdo->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, 'company', 'active')");
            $stmt->execute([$c['email'], $password_hash]);
            $user_id = $pdo->lastInsertId();
        }

        // 2. Kiểm tra công ty
        $stmt = $pdo->prepare("SELECT id FROM companies WHERE name = ? OR user_id = ?");
        $stmt->execute([$c['name'], $user_id]);
        $company_id = $stmt->fetchColumn();

        if (!$company_id) {
            $stmt = $pdo->prepare("INSERT INTO companies (user_id, name, tax_code, address, website, description, status) VALUES (?, ?, ?, ?, ?, ?, 'approved')");
            $stmt->execute([$user_id, $c['name'], $c['tax_code'], $c['address'], $c['website'], $c['description']]);
            $company_id = $pdo->lastInsertId();
        }

        // 3. Kiểm tra tin tuyển dụng
        foreach ($c['jobs'] as $j) {
            $stmt = $pdo->prepare("SELECT id FROM jobs WHERE company_id = ? AND title = ?");
            $stmt->execute([$company_id, $j['title']]);
            if (!$stmt->fetchColumn()) {
                $stmt = $pdo->prepare("INSERT INTO jobs (company_id, semester_id, title, description, requirements, slots, deadline, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'approved')");
                $stmt->execute([
                    $company_id,
                    $semester_id,
                    $j['title'],
                    $j['description'],
                    $j['requirements'],
                    $j['slots'],
                    $j['deadline']
                ]);
            }
        }
    }
} catch (Exception $e) {
    // Ghi log hoặc bỏ qua nếu có lỗi
}

