<?php
session_start();
require_once "config.php";

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

// Kiểm tra trạng thái đăng nhập
$daDangNhap = isset($_SESSION["user_id"]);
$tenNguoiDung = $_SESSION["full_name"] ?? "Tài khoản";

// Lấy số liệu thống kê minh bạch hiển thị trên trang chủ
$tongQuyenGop = 0;
$tongLuotUngHo = 0;
$tongChienDich = 0;
$tongHocBongDaTrao = 0;
$danhSachChienDich = [];

try {
    // 1. Tổng tiền đóng góp đã xác nhận
    $stmt = $conn->query("SELECT COALESCE(SUM(amount), 0), COUNT(id) FROM donations WHERE status = 'confirmed'");
    [$tongQuyenGop, $tongLuotUngHo] = $stmt->fetch(PDO::FETCH_NUM);

    // 2. Tổng số chiến dịch hợp lệ (loại bỏ các chiến dịch bị từ chối hoặc đang chờ duyệt)
    $stmt = $conn->query("SELECT COUNT(id) FROM campaigns WHERE LOWER(status) IN ('active', 'open', 'approved', 'completed', 'closed')");
    $tongChienDich = (int)$stmt->fetchColumn();

    // 3. Tổng số lượt giải ngân học bổng thành công
    $stmt = $conn->query("SELECT COUNT(id) FROM disbursements");
    $tongHocBongDaTrao = (int)$stmt->fetchColumn();

    // 4. Lấy tối đa 6 chiến dịch mới nhất ĐÃ ĐƯỢC DUYỆT hoặc ĐÃ HOÀN THÀNH
    // Ẩn hoàn toàn các chiến dịch bị từ chối (rejected) hoặc chờ duyệt (pending)
    $stmt = $conn->query("
        SELECT c.id, c.title, c.description, c.target_amount, c.status, c.start_date, c.end_date,
               COALESCE(SUM(CASE WHEN d.status = 'confirmed' THEN d.amount ELSE 0 END), 0) AS raised_amount,
               COUNT(CASE WHEN d.status = 'confirmed' THEN d.id END) AS donor_count
        FROM campaigns c
        LEFT JOIN donations d ON d.campaign_id = c.id
        WHERE LOWER(c.status) IN ('active', 'open', 'approved', 'completed', 'closed')
        GROUP BY c.id
        ORDER BY c.id DESC
        LIMIT 6
    ");
    $danhSachChienDich = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // Giữ giá trị mặc định nếu bảng chưa có dữ liệu
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quỹ Học Bổng Đồng Hành Cùng Sinh Viên Nghèo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --lotus-primary: #18a3c2;
            --lotus-dark: #0e8288;
            --lotus-navy: #164d7a;
            --lotus-soft: #e4f9fc;
        }
        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
        }

        /* THANH ĐIỀU HƯỚNG (NAVBAR) */
        .navbar-custom {
            background: #ffffff;
            box-shadow: 0 2px 15px rgba(14, 130, 136, 0.08);
            padding: 12px 0;
        }
        .brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--lotus-navy);
            font-weight: 800;
            font-size: 16.5px;
            line-height: 1.2;
            white-space: nowrap;
        }
        .brand-icon {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 10px rgba(24, 163, 194, 0.3);
        }
        .nav-link-custom {
            color: #334155;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 11px !important;
            border-radius: 8px;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .nav-link-custom:hover, .nav-link-custom.active {
            color: var(--lotus-primary);
            background: #e1f3ff;
        }

        /* NÚT HÀNH ĐỘNG ĐỒNG BỘ HỆ THỐNG */
        .btn-lotus {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 9px 20px;
            font-size: 14.5px;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-lotus:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            transform: translateY(-1px);
        }

        .btn-disabled-lotus {
            background: #94a3b8;
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 9px 20px;
            font-size: 14.5px;
            cursor: not-allowed;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-logout {
            background: #fee2e2;
            color: #b91c1c !important;
            border: 1px solid #fecaca;
            font-weight: 600;
            border-radius: 8px;
            padding: 8px 18px;
            font-size: 14px;
            white-space: nowrap;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-logout:hover {
            background: #dc2626;
            color: #ffffff !important;
            border-color: #dc2626;
        }

        /* HERO BANNER */
        .hero-section {
            background: linear-gradient(135deg, rgba(22, 77, 122, 0.92) 0%, rgba(14, 130, 136, 0.88) 100%),
                        url('https://images.unsplash.com/photo-1523240795612-9a054b0db644?auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
            color: #ffffff;
            padding: 85px 0 110px;
            position: relative;
        }
        .hero-badge {
            background: rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 13.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
        }

        /* DẢI THỐNG KÊ TÁC ĐỘNG */
        .impact-wrapper {
            margin-top: -55px;
            position: relative;
            z-index: 10;
        }
        .impact-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid #d5f5ff;
            box-shadow: 0 12px 35px rgba(22, 77, 122, 0.09);
            padding: 28px 20px;
        }
        .impact-item {
            text-align: center;
            padding: 10px;
            border-right: 1px solid #e2e8f0;
        }
        .impact-item:last-child {
            border-right: none;
        }
        @media (max-width: 768px) {
            .impact-item {
                border-right: none;
                border-bottom: 1px solid #e2e8f0;
            }
            .impact-item:last-child { border-bottom: none; }
        }
        .impact-number {
            font-size: 26px;
            font-weight: 800;
            color: var(--lotus-navy);
            margin-bottom: 4px;
        }
        .impact-label {
            font-size: 13.5px;
            color: #64748b;
            font-weight: 600;
        }

        /* THẺ CHIẾN DỊCH HỌC BỔNG */
        .section-title {
            color: var(--lotus-navy);
            font-weight: 800;
            position: relative;
            display: inline-block;
            padding-bottom: 10px;
        }
        .section-title::after {
            content: "";
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            border-radius: 2px;
            background: linear-gradient(90deg, #18a3c2, #0e8288);
        }
        .campaign-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: all 0.25s ease;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
        }
        .campaign-card:hover {
            transform: translateY(-5px);
            border-color: #bae6fd;
            box-shadow: 0 15px 30px rgba(24, 163, 194, 0.14);
        }
        .campaign-header-banner {
            background: linear-gradient(135deg, #164d7a 0%, #18a3c2 100%);
            color: #ffffff;
            padding: 20px;
            position: relative;
        }
        .progress-custom {
            height: 9px;
            border-radius: 10px;
            background-color: #e2e8f0;
            overflow: hidden;
        }
        .progress-bar-lotus {
            background: linear-gradient(90deg, #18a3c2 0%, #0e8288 100%);
        }

        /* CAM KẾT MINH BẠCH */
        .pillar-box {
            background: #ffffff;
            border: 1px solid #d5f5ff;
            border-radius: 16px;
            padding: 28px 24px;
            height: 100%;
            transition: all 0.2s ease;
        }
        .pillar-box:hover {
            background: #f0f9ff;
        }
        .pillar-icon {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            background: var(--lotus-soft);
            color: var(--lotus-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin-bottom: 16px;
        }

        /* FOOTER */
        .footer-custom {
            background: #103c61;
            color: #cbd5e1;
            padding: 55px 0 25px;
            font-size: 14px;
        }
        .footer-title {
            color: #ffffff;
            font-weight: 700;
            font-size: 16px;
            margin-bottom: 16px;
        }
        .footer-link {
            color: #cbd5e1;
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
            transition: color 0.2s;
        }
        .footer-link:hover {
            color: #38bdf8;
        }
    </style>
</head>
<body>

<!-- THANH ĐIỀU HƯỚNG -->
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container">
        <a class="brand-logo" href="index.php">
            <div class="brand-icon">
                <i class="bi bi-flower1"></i>
            </div>
            <div>
                <div>QUỸ HỌC BỔNG ĐỒNG HÀNH</div>
                <div style="font-size: 11.5px; font-weight: 500; color: #64748b;">Tiếp sức sinh viên vượt khó</div>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link nav-link-custom active" href="index.php">Trang chủ</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="#gioi-thieu">Về chúng tôi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="campaigns.php">Chiến dịch học bổng</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="<?= $daDangNhap ? 'scholarship_apply.php' : 'login.php' ?>">Đăng ký học bổng</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="transparency.php">Minh bạch tài chính</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($daDangNhap): ?>
                    <a href="dashboard.php" class="btn-lotus">
                        <i class="bi bi-person-circle"></i> <?= hienThi($tenNguoiDung) ?>
                    </a>
                    <a href="logout.php" class="btn-logout">
                        <i class="bi bi-box-arrow-right"></i> Đăng xuất
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn-lotus">
                        <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- HERO BANNER -->
<section class="hero-section text-center">
    <div class="container" style="max-width: 850px;">
        <div class="hero-badge">
            <i class="bi bi-shield-check text-warning"></i>
            <span>Minh bạch 100% từng khoản đóng góp và giải ngân học bổng</span>
        </div>
        <h1 class="display-5 fw-bold mb-3" style="line-height: 1.25;">
            Chung Tay Tiếp Sức – Chắp Cánh Ước Mơ Giảng Đường
        </h1>
        <p class="lead text-white-50 mb-4 fs-5">
            Mỗi suất học bổng trao đi là một cơ hội giúp sinh viên có hoàn cảnh khó khăn vững bước trên con đường tri thức và thay đổi tương lai.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="<?= $daDangNhap ? 'dashboard.php' : 'login.php' ?>" class="btn btn-warning btn-lg fw-bold px-4 py-3 rounded-3 text-dark shadow">
                <i class="bi bi-heart-fill text-danger me-1"></i> Quyên góp ngay
            </a>
            <a href="#chien-dich" class="btn btn-outline-light btn-lg fw-semibold px-4 py-3 rounded-3">
                <i class="bi bi-search me-1"></i> Xem các chiến dịch
            </a>
        </div>
    </div>
</section>

<!-- DẢI THỐNG KÊ TÁC ĐỘNG -->
<section class="impact-wrapper">
    <div class="container">
        <div class="impact-card">
            <div class="row g-0">
                <div class="col-md-3 col-6 impact-item">
                    <div class="impact-number text-success"><?= tien($tongQuyenGop) ?></div>
                    <div class="impact-label"><i class="bi bi-cash-coin me-1 text-info"></i> Tổng quỹ đã tiếp nhận</div>
                </div>
                <div class="col-md-3 col-6 impact-item">
                    <div class="impact-number"><?= number_format($tongLuotUngHo) ?>+</div>
                    <div class="impact-label"><i class="bi bi-people-fill me-1 text-info"></i> Lượt mạnh thường quân</div>
                </div>
                <div class="col-md-3 col-6 impact-item">
                    <div class="impact-number"><?= number_format($tongChienDich) ?></div>
                    <div class="impact-label"><i class="bi bi-megaphone-fill me-1 text-info"></i> Chiến dịch học bổng</div>
                </div>
                <div class="col-md-3 col-6 impact-item">
                    <div class="impact-number text-primary"><?= number_format($tongHocBongDaTrao) ?></div>
                    <div class="impact-label"><i class="bi bi-mortarboard-fill me-1 text-info"></i> Suất học bổng đã trao</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- DANH SÁCH CHIẾN DỊCH HỌC BỔNG -->
<section id="chien-dich" class="py-5 mt-3">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title mb-2">Các Chiến Dịch Học Bổng Đang Triển Khai</h2>
            <p class="text-muted">Theo dõi tiến độ gây quỹ theo thời gian thực và đồng hành cùng sinh viên nghèo hiếu học</p>
        </div>

        <div class="row g-4">
            <?php if (empty($danhSachChienDich)): ?>
                <div class="col-12 text-center py-4">
                    <p class="text-muted mb-0">Hiện chưa có chiến dịch học bổng nào được công bố.</p>
                </div>
            <?php else: ?>
                <?php foreach ($danhSachChienDich as $cd):
                    $mucTieu = (float)$cd["target_amount"];
                    $daDat = (float)$cd["raised_amount"];
                    $phanTram = $mucTieu > 0 ? min(100, round(($daDat / $mucTieu) * 100)) : 0;
                    $trangThai = strtolower(trim((string)$cd["status"]));

                    // Chỉ tính là Đã hoàn thành khi tiền đạt >= mục tiêu HOẶC status được Admin đóng thủ công (completed/closed)
                    $daHoanThanh = ($mucTieu > 0 && $daDat >= $mucTieu) || in_array($trangThai, ["completed", "closed"], true);
                ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="campaign-card">
                            <div class="campaign-header-banner">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <?php if ($daHoanThanh): ?>
                                        <span class="badge bg-light text-dark">Đã hoàn thành</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Đang gây quỹ</span>
                                    <?php endif; ?>
                                    <span class="small text-white-50"><i class="bi bi-people me-1"></i><?= (int)$cd["donor_count"] ?> lượt ủng hộ</span>
                                </div>
                                <h5 class="fw-bold mb-0"><?= hienThi($cd["title"]) ?></h5>
                            </div>
                            <div class="p-4 d-flex flex-column flex-grow-1">
                                <p class="text-muted small mb-4">
                                    <?= hienThi(mb_strimwidth((string)$cd["description"], 0, 140, "...")) ?>
                                </p>
                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                                        <span class="text-success">Đã đạt: <?= tien($daDat) ?></span>
                                        <span class="text-primary"><?= $phanTram ?>%</span>
                                    </div>
                                    <div class="progress progress-custom mb-2">
                                        <div class="progress-bar progress-bar-lotus" style="width: <?= $phanTram ?>%"></div>
                                    </div>
                                    <div class="d-flex justify-content-between small text-muted mb-3">
                                        <span>Mục tiêu: <strong><?= tien($mucTieu) ?></strong></span>
                                        <?php if (!empty($cd["end_date"])): ?>
                                            <span>Hạn: <?= date("d/m/Y", strtotime($cd["end_date"])) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($daHoanThanh): ?>
                                        <button type="button" class="btn-disabled-lotus w-100 justify-content-center" disabled>
                                            <i class="bi bi-check-circle-fill"></i> Đã đạt mục tiêu
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= $daDangNhap ? 'dashboard.php' : 'login.php' ?>" class="btn-lotus w-100 justify-content-center">
                                            <i class="bi bi-heart-fill"></i> Đóng góp ngay
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- SỨ MỆNH & NGUYÊN TẮC MINH BẠCH -->
<section id="gioi-thieu" class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="text-center mb-5" id="minh-bach">
            <h2 class="section-title mb-2">Sứ Mệnh & Nguyên Tắc Hoạt Động</h2>
            <p class="text-muted">Xây dựng niềm tin cộng đồng bằng quy trình kiểm soát tài chính chặt chẽ</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="pillar-box">
                    <div class="pillar-icon">
                        <i class="bi bi-journal-check"></i>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--lotus-navy);">Đối Soát Sao Kê Tự Động</h5>
                    <p class="text-muted small mb-0">
                        Mọi khoản đóng góp từ mạnh thường quân đều được kiểm soát viên đối chiếu trực tiếp với giao dịch ngân hàng trước khi ghi nhận vào sổ cái tài chính.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="pillar-box">
                    <div class="pillar-icon">
                        <i class="bi bi-mortarboard"></i>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--lotus-navy);">Xét Duyệt Đúng Đối Tượng</h5>
                    <p class="text-muted small mb-0">
                        Hồ sơ xin học bổng của sinh viên được thẩm định minh bạch dựa trên hoàn cảnh thực tế và kết quả học tập, đảm bảo trao đúng người cần giúp đỡ.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="pillar-box">
                    <div class="pillar-icon">
                        <i class="bi bi-file-earmark-bar-graph"></i>
                    </div>
                    <h5 class="fw-bold mb-2" style="color: var(--lotus-navy);">Công Khai Thu – Chi Rõ Ràng</h5>
                    <p class="text-muted small mb-0">
                        Toàn bộ lịch sử giải ngân học bổng, chi phí vận hành và nhật ký kiểm toán hệ thống được lưu vết đầy đủ, không thể chỉnh sửa trái phép.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CHÂN TRANG (FOOTER) -->
<footer class="footer-custom">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 text-white fw-bold fs-5 mb-3">
                    <i class="bi bi-flower1 text-info fs-4"></i>
                    <span>QUỸ HỌC BỔNG ĐỒNG HÀNH</span>
                </div>
                <p class="small text-white-50 mb-3">
                    Hệ thống quản lý hoạt động từ thiện, quyên góp và trao học bổng minh bạch dành cho sinh viên có hoàn cảnh khó khăn trên toàn quốc.
                </p>
                <div class="small text-white-50">
                    <i class="bi bi-geo-alt-fill text-info me-2"></i> Đồ án 18 – Hệ thống quản lý từ thiện và đóng góp cộng đồng
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="footer-title">Liên kết nhanh</div>
                <a href="index.php" class="footer-link">Trang chủ</a>
                <a href="campaigns.php" class="footer-link">Chiến dịch học bổng</a>
                <a href="transparency.php" class="footer-link">Báo cáo minh bạch</a>
                <?php if ($daDangNhap): ?>
                    <a href="dashboard.php" class="footer-link">Bảng điều khiển cá nhân</a>
                    <a href="logout.php" class="footer-link text-warning">Đăng xuất tài khoản</a>
                <?php else: ?>
                    <a href="login.php" class="footer-link">Đăng nhập hệ thống</a>
                    <a href="register.php" class="footer-link">Đăng ký tài khoản</a>
                <?php endif; ?>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="footer-title">Thông tin tiếp nhận đóng góp</div>
                <p class="small text-white-50 mb-2">
                    <i class="bi bi-bank text-info me-2"></i> Ngân hàng TMCP Ngoại Thương (Vietcombank)
                </p>
                <p class="small text-white-50 mb-2">
                    <i class="bi bi-credit-card text-info me-2"></i> Số tài khoản: <strong class="text-white">0123 456 789 999</strong>
                </p>
                <p class="small text-white-50 mb-0">
                    <i class="bi bi-envelope text-info me-2"></i> hotro@quyhocbongdonghanh.vn
                </p>
            </div>
        </div>

        <div class="pt-3 text-center small text-white-50">
            &copy; <?= date("Y") ?> Quỹ Học Bổng Đồng Hành Cùng Sinh Viên Nghèo. Bảo lưu mọi quyền.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>