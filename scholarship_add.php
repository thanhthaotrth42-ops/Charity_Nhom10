<?php
session_start();
require_once "config.php";

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

if (!isset($_SESSION["user_id"]) || !in_array($_SESSION["role"] ?? "", ["organization", "admin"])) {
    header("Location: login.php");
    exit;
}

$daDangNhap = true;
$tenNguoiDung = $_SESSION["full_name"] ?? "Tài khoản";
$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $campaign_id = (int)($_POST["campaign_id"] ?? 0);
    $scholarship_name = trim($_POST["scholarship_name"] ?? "");
    $scholarship_amount = (float)($_POST["scholarship_amount"] ?? 0);
    $quantity = (int)($_POST["quantity"] ?? 0);
    $description = trim($_POST["description"] ?? "");

    if ($campaign_id <= 0 || empty($scholarship_name) || $scholarship_amount <= 0 || $quantity <= 0) {
        $error = "Vui lòng nhập đầy đủ thông tin gói học bổng hợp lệ.";
    } else {
        try {
            $stmt = $conn->prepare("
                INSERT INTO scholarships (campaign_id, scholarship_name, scholarship_amount, quantity, description) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$campaign_id, $scholarship_name, $scholarship_amount, $quantity, $description]);
            $message = "Đã tạo gói học bổng '$scholarship_name' thành công!";
        } catch (Throwable $e) {
            $error = "Lỗi tạo gói học bổng: " . $e->getMessage();
        }
    }
}

$campaigns = [];
$scholarships = [];
try {
    if (($_SESSION["role"] ?? "") === "admin") {
        $campaigns = $conn->query("
            SELECT id, title FROM campaigns 
            WHERE status IN ('approved', 'active', 'open') 
            ORDER BY id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmtC = $conn->prepare("
            SELECT id, title FROM campaigns 
            WHERE organization_id = ? AND status IN ('approved', 'active', 'open') 
            ORDER BY id DESC
        ");
        $stmtC->execute([$_SESSION["user_id"]]);
        $campaigns = $stmtC->fetchAll(PDO::FETCH_ASSOC);
    }

    $scholarships = $conn->query("
        SELECT s.*, c.title AS campaign_title,
               (SELECT COUNT(*) FROM disbursements d WHERE d.scholarship_id = s.id) AS disbursed_count
        FROM scholarships s 
        JOIN campaigns c ON s.campaign_id = c.id 
        ORDER BY s.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $error = "Lỗi tải dữ liệu học bổng: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Gói Học Bổng - Quỹ Học Bổng Đồng Hành</title>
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
        .page-header-banner {
            background: linear-gradient(135deg, #164d7a 0%, #0e8288 100%);
            color: #ffffff;
            padding: 36px 0;
        }
        .card-lotus {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }
        .card-header-lotus {
            background: linear-gradient(135deg, #164d7a 0%, #18a3c2 100%);
            color: #ffffff;
            font-weight: 700;
            padding: 14px 20px;
            border: none;
        }
        .table-lotus thead th {
            background-color: #f1f5f9;
            color: var(--lotus-navy);
            font-weight: 700;
            font-size: 13.5px;
            border-bottom: 2px solid #cbd5e1;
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
                <li class="nav-item"><a class="nav-link nav-link-custom" href="dashboard.php">Bảng điều khiển</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom active" href="scholarships.php">Gói học bổng</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom" href="transparency.php">Minh bạch tài chính</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <a href="dashboard.php" class="btn-lotus"><i class="bi bi-person-circle"></i> <?= hienThi($tenNguoiDung) ?></a>
                <a href="logout.php" class="btn-logout"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a>
            </div>
        </div>
    </div>
</nav>

<section class="page-header-banner">
    <div class="container">
        <h2 class="fw-bold mb-1"><i class="bi bi-mortarboard-fill me-2"></i>Quản Lý Gói Học Bổng</h2>
        <p class="text-white-50 mb-0 small">Thiết lập định mức giá trị và số lượng suất học bổng cho từng chiến dịch gây quỹ</p>
    </div>
</section>

<main class="container py-4">
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i><?= hienThi($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= hienThi($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card-lotus">
                <div class="card-header-lotus">
                    <i class="bi bi-plus-circle-fill me-2"></i>Định Nghĩa Suất Học Bổng Mới
                </div>
                <div class="p-4">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Gắn với chiến dịch <span class="text-danger">*</span></label>
                            <select name="campaign_id" class="form-select" required>
                                <option value="">-- Chọn chiến dịch --</option>
                                <?php foreach ($campaigns as $c): ?>
                                    <option value="<?= (int)$c["id"] ?>"><?= hienThi($c["title"]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Tên gói học bổng <span class="text-danger">*</span></label>
                            <input type="text" name="scholarship_name" class="form-control" required placeholder="VD: Học bổng Khuyến học 2026">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label fw-semibold small">Giá trị 1 suất (VNĐ) <span class="text-danger">*</span></label>
                                <input type="number" name="scholarship_amount" class="form-control" required min="100000" step="100000" placeholder="2000000">
                            </div>
                            <div class="col-5">
                                <label class="form-label fw-semibold small">Số lượng suất <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" class="form-control" required min="1" placeholder="10">
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Mô tả & Tiêu chí xét duyệt</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="VD: Dành cho sinh viên vượt khó có điểm trung bình từ 7.5 trở lên..."></textarea>
                        </div>
                        <button type="submit" class="btn-lotus w-100 justify-content-center py-2">
                            <i class="bi bi-save"></i> Lưu Gói Học Bổng
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card-lotus h-100">
                <div class="p-3 bg-white border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0" style="color: var(--lotus-navy);">
                        <i class="bi bi-list-ul text-info me-2"></i>Danh Sách Gói Học Bổng Hiện Có
                    </h6>
                    <span class="badge bg-info text-dark rounded-pill"><?= count($scholarships) ?> gói</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-lotus align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th>Tên gói học bổng</th>
                                <th>Chiến dịch</th>
                                <th>Giá trị / suất</th>
                                <th>Đã cấp / Tổng</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($scholarships)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Chưa có gói học bổng nào được tạo.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($scholarships as $s): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= hienThi($s["scholarship_name"]) ?></div>
                                        <?php if (!empty($s["description"])): ?>
                                            <small class="text-muted"><?= hienThi($s["description"]) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="campaign_detail.php?id=<?= (int)$s["campaign_id"] ?>" class="text-decoration-none fw-semibold">
                                            <?= hienThi($s["campaign_title"]) ?>
                                        </a>
                                    </td>
                                    <td class="text-success fw-bold text-nowrap"><?= tien($s["scholarship_amount"]) ?></td>
                                    <td>
                                        <span class="badge bg-info text-dark">
                                            <?= (int)$s["disbursed_count"] ?> / <?= (int)$s["quantity"] ?> suất
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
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
                <a href="dashboard.php" class="footer-link">Bảng điều khiển</a>
                <a href="transparency.php" class="footer-link">Báo cáo minh bạch</a>
                <a href="logout.php" class="footer-link text-warning">Đăng xuất tài khoản</a>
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