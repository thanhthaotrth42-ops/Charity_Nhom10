<?php
session_start();
require_once "config.php";

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

$daDangNhap = isset($_SESSION["user_id"]);
$tenNguoiDung = $_SESSION["full_name"] ?? "Tài khoản";

$campaign_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

$stmt = $conn->prepare("
    SELECT c.*, u.full_name AS org_name,
           COALESCE((SELECT SUM(d.amount) FROM donations d WHERE d.campaign_id = c.id AND d.status = 'confirmed'), 0) AS raised_amount
    FROM campaigns c 
    JOIN users u ON c.organization_id = u.id 
    WHERE c.id = ? AND c.status IN ('approved', 'active', 'open', 'closed')
");
$stmt->execute([$campaign_id]);
$campaign = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$campaign) {
    die("Chiến dịch không tồn tại hoặc chưa được phê duyệt công khai.");
}

$stmtSch = $conn->prepare("
    SELECT s.*, 
           (SELECT COUNT(*) FROM disbursements db WHERE db.scholarship_id = s.id) AS disbursed_count
    FROM scholarships s WHERE s.campaign_id = ?
");
$stmtSch->execute([$campaign_id]);
$scholarships = $stmtSch->fetchAll(PDO::FETCH_ASSOC);

$stmtDonors = $conn->prepare("
    SELECT d.amount, d.donated_at, d.payment_method, u.full_name AS donor_name, bt.transaction_code
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    LEFT JOIN bank_transactions bt ON d.bank_transaction_id = bt.id
    WHERE d.campaign_id = ? AND d.status = 'confirmed' 
    ORDER BY d.donated_at DESC
");
$stmtDonors->execute([$campaign_id]);
$donors = $stmtDonors->fetchAll(PDO::FETCH_ASSOC);

$percent = ($campaign["target_amount"] > 0)
    ? min(100, round(($campaign["raised_amount"] / $campaign["target_amount"]) * 100, 1))
    : 0;

$dangMo = in_array($campaign["status"], ["approved", "active", "open"]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= hienThi($campaign["title"]) ?> - Quỹ Học Bổng Đồng Hành</title>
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
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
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
        .campaign-hero {
            background: linear-gradient(135deg, #164d7a 0%, #0e8288 100%);
            color: #ffffff;
            padding: 40px 0;
        }
        .card-lotus {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .progress-custom {
            height: 11px;
            border-radius: 10px;
            background-color: #e2e8f0;
            overflow: hidden;
        }
        .progress-bar-lotus {
            background: linear-gradient(90deg, #18a3c2 0%, #0e8288 100%);
        }
        .scholarship-box {
            border: 1px solid #bae6fd;
            background: #f0f9ff;
            border-radius: 14px;
            padding: 18px;
            height: 100%;
            transition: all 0.2s ease;
        }
        .scholarship-box:hover {
            border-color: var(--lotus-primary);
            box-shadow: 0 6px 15px rgba(24, 163, 194, 0.12);
        }
        .footer-custom {
            background: #103c61;
            color: #cbd5e1;
            padding: 45px 0 25px;
            font-size: 14px;
            margin-top: auto;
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

<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container">
        <a class="brand-logo" href="index.php">
            <div class="brand-icon"><i class="bi bi-flower1"></i></div>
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
                <li class="nav-item"><a class="nav-link nav-link-custom" href="index.php">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom active" href="campaigns.php">Chiến dịch học bổng</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="<?= $daDangNhap ? 'scholarship_apply.php' : 'login.php' ?>">Đăng ký học bổng</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="transparency.php">Minh bạch tài chính</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($daDangNhap): ?>
                    <a href="dashboard.php" class="btn-lotus"><i class="bi bi-person-circle"></i> <?= hienThi($tenNguoiDung) ?></a>
                    <a href="logout.php" class="btn-logout"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a>
                <?php else: ?>
                    <a href="login.php" class="btn-lotus"><i class="bi bi-box-arrow-in-right"></i> Đăng nhập</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<section class="campaign-hero">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-2">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="index.php" class="text-white-50 text-decoration-none">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="campaigns.php" class="text-white-50 text-decoration-none">Chiến dịch</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page">Chi tiết chiến dịch</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <?php if ($dangMo): ?>
                <span class="badge bg-warning text-dark">Đang gây quỹ</span>
            <?php else: ?>
                <span class="badge bg-light text-dark">Đã kết thúc</span>
            <?php endif; ?>
            <span class="small text-white-50">
                <i class="bi bi-building me-1"></i>Tổ chức phát động: <strong class="text-white"><?= hienThi($campaign["org_name"]) ?></strong>
            </span>
        </div>
        <h1 class="h2 fw-bold mb-2"><?= hienThi($campaign["title"]) ?></h1>
        <div class="small text-white-50">
            <i class="bi bi-calendar-event me-1"></i> Thời gian: <?= date("d/m/Y", strtotime($campaign["start_date"])) ?> – <?= date("d/m/Y", strtotime($campaign["end_date"])) ?>
        </div>
    </div>
</section>

<main class="container py-4">
    <div class="row g-4">
        <!-- Cột trái: Nội dung & Gói học bổng -->
        <div class="col-lg-8">
            <div class="card-lotus p-4 mb-4">
                <h5 class="fw-bold mb-3" style="color: var(--lotus-navy);">
                    <i class="bi bi-book-half text-info me-2"></i>Câu Chuyện & Hoàn Cảnh Chiến Dịch
                </h5>
                <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0; white-space: pre-line; line-height: 1.75;">
                    <?= hienThi($campaign["description"]) ?>
                </div>
            </div>

            <div class="card-lotus p-4">
                <h5 class="fw-bold mb-3" style="color: var(--lotus-navy);">
                    <i class="bi bi-mortarboard-fill text-info me-2"></i>Các Gói Học Bổng Thuộc Chiến Dịch
                </h5>
                <?php if (empty($scholarships)): ?>
                    <p class="text-muted small mb-0">Chiến dịch chưa cấu hình gói học bổng chi tiết.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($scholarships as $s): ?>
                        <div class="col-md-6">
                            <div class="scholarship-box">
                                <h6 class="fw-bold mb-2" style="color: var(--lotus-navy);">
                                    <?= hienThi($s["scholarship_name"]) ?>
                                </h6>
                                <p class="mb-1 small">
                                    <strong>Trị giá:</strong> <span class="text-success fw-bold"><?= tien($s["scholarship_amount"]) ?></span> / suất
                                </p>
                                <p class="mb-2 small">
                                    <strong>Số lượng:</strong> <?= (int)$s["quantity"] ?> suất
                                    <span class="badge bg-info text-dark ms-1">Đã trao: <?= (int)$s["disbursed_count"] ?></span>
                                </p>
                                <?php if (!empty($s["description"])): ?>
                                    <small class="text-muted d-block"><?= hienThi($s["description"]) ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Cột phải: Tiến độ gây quỹ & Danh sách mạnh thường quân -->
        <div class="col-lg-4">
            <div class="card-lotus p-4 mb-4">
                <div class="small text-muted fw-semibold mb-1">Tổng số tiền đã quyên góp</div>
                <h3 class="text-success fw-bold mb-1"><?= tien($campaign["raised_amount"]) ?></h3>
                <div class="d-flex justify-content-between small text-muted mb-2">
                    <span>Mục tiêu: <strong><?= tien($campaign["target_amount"]) ?></strong></span>
                    <span class="text-primary fw-bold"><?= $percent ?>%</span>
                </div>
                <div class="progress progress-custom mb-3">
                    <div class="progress-bar progress-bar-lotus" style="width: <?= $percent ?>%;"></div>
                </div>
                <?php if ($dangMo): ?>
                    <a href="donate.php?campaign_id=<?= (int)$campaign["id"] ?>" class="btn btn-warning btn-lg w-100 fw-bold text-dark shadow-sm rounded-3">
                        <i class="bi bi-qr-code-scan text-danger me-1"></i> Quyên Góp Qua Mã QR
                    </a>
                <?php else: ?>
                    <button class="btn btn-secondary w-100 rounded-3" disabled>Chiến dịch đã kết thúc</button>
                <?php endif; ?>
            </div>

            <div class="card-lotus p-4">
                <h6 class="fw-bold border-bottom pb-2 mb-3" style="color: var(--lotus-navy);">
                    <i class="bi bi-people-fill text-info me-2"></i>Mạnh Thường Quân Đã Ủng Hộ (<?= count($donors) ?>)
                </h6>
                <div style="max-height: 420px; overflow-y: auto;">
                    <?php if (empty($donors)): ?>
                        <p class="text-muted small mb-0">Chưa có lượt quyên góp xác nhận nào.</p>
                    <?php else: ?>
                        <?php foreach ($donors as $dn): ?>
                        <div class="border-bottom py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small text-dark"><?= hienThi($dn["donor_name"]) ?></strong>
                                <span class="text-success fw-bold small">+<?= tien($dn["amount"]) ?></span>
                            </div>
                            <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 12px;">
                                <span><?= date("d/m/Y H:i", strtotime($dn["donated_at"])) ?></span>
                                <code><?= hienThi($dn["transaction_code"] ?? $dn["payment_method"]) ?></code>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<footer class="footer-custom">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 text-white fw-bold fs-5 mb-3">
                    <i class="bi bi-flower1 text-info fs-4"></i>
                    <span>QUỸ HỌC BỔNG ĐỒNG HÀNH</span>
                </div>
                <p class="small text-white-50 mb-3">Hệ thống quản lý hoạt động từ thiện, quyên góp và trao học bổng minh bạch dành cho sinh viên có hoàn cảnh khó khăn trên toàn quốc.</p>
                <div class="small text-white-50"><i class="bi bi-geo-alt-fill text-info me-2"></i> Đồ án 18 – Hệ thống quản lý từ thiện và đóng góp cộng đồng</div>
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
                <p class="small text-white-50 mb-2"><i class="bi bi-bank text-info me-2"></i> Ngân hàng TMCP Ngoại Thương (Vietcombank)</p>
                <p class="small text-white-50 mb-2"><i class="bi bi-credit-card text-info me-2"></i> Số tài khoản: <strong class="text-white">0123 456 789 999</strong></p>
                <p class="small text-white-50 mb-0"><i class="bi bi-envelope text-info me-2"></i> hotro@quyhocbongdonghanh.vn</p>
            </div>
        </div>
        <div class="pt-3 text-center small text-white-50">&copy; <?= date("Y") ?> Quỹ Học Bổng Đồng Hành Cùng Sinh Viên Nghèo. Bảo lưu mọi quyền.</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>