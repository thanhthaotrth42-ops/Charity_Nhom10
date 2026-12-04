<?php
session_start();
require_once "config.php";

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$daDangNhap = true;
$user_id = $_SESSION["user_id"];
$msgProfile = "";
$msgPass = "";
$errPass = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {
    $full_name = trim($_POST["full_name"] ?? "");
    if (!empty($full_name)) {
        $stmt = $conn->prepare("UPDATE users SET full_name = ? WHERE id = ?");
        $stmt->execute([$full_name, $user_id]);
        $_SESSION["full_name"] = $full_name;
        $msgProfile = "Cập nhật họ tên thành công!";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["change_password"])) {
    $current_password = $_POST["current_password"] ?? "";
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

    $isOldPassValid = $userRow && (password_verify($current_password, $userRow["password"]) || ($current_password === $userRow["password"]));

    if (!$isOldPassValid) {
        $errPass = "Mật khẩu hiện tại không chính xác!";
    } elseif (strlen($new_password) < 6) {
        $errPass = "Mật khẩu mới phải có từ 6 ký tự trở lên!";
    } elseif ($new_password !== $confirm_password) {
        $errPass = "Mật khẩu nhập lại không khớp!";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->execute([$hashed, $user_id]);
        $msgPass = "Đổi mật khẩu thành công!";
    }
}

$stmtUser = $conn->prepare("SELECT full_name, email, role, created_at FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);
$tenNguoiDung = $user["full_name"] ?? ($_SESSION["full_name"] ?? "Tài khoản");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ Sơ Cá Nhân - Quỹ Học Bổng Đồng Hành</title>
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
                <li class="nav-item"><a class="nav-link nav-link-custom active" href="profile.php">Hồ sơ cá nhân</a></li>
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
        <h2 class="fw-bold mb-1"><i class="bi bi-person-vcard-fill me-2"></i>Hồ Sơ Cá Nhân</h2>
        <p class="text-white-50 mb-0 small">Quản lý thông tin tài khoản và bảo mật mật khẩu đăng nhập</p>
    </div>
</section>

<main class="container py-4">
    <div class="row g-4">
        <div class="col-md-6">
            <div class="card-lotus h-100">
                <div class="card-header-lotus">
                    <i class="bi bi-person-lines-fill me-2"></i>Thông Tin Tài Khoản
                </div>
                <div class="p-4">
                    <?php if ($msgProfile): ?>
                        <div class="alert alert-success rounded-3"><i class="bi bi-check-circle-fill me-2"></i><?= hienThi($msgProfile) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Email đăng nhập</label>
                            <input type="email" class="form-control bg-light" value="<?= hienThi($user["email"] ?? "") ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Vai trò hệ thống</label>
                            <input type="text" class="form-control bg-light text-uppercase fw-bold text-primary" value="<?= hienThi($user["role"] ?? "") ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Họ và tên <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control" value="<?= hienThi($user["full_name"] ?? "") ?>" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Ngày tham gia</label>
                            <input type="text" class="form-control bg-light" value="<?= !empty($user["created_at"]) ? date("d/m/Y H:i", strtotime($user["created_at"])) : "" ?>" disabled>
                        </div>
                        <button type="submit" name="update_profile" class="btn-lotus">
                            <i class="bi bi-save"></i> Cập Nhật Hồ Sơ
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card-lotus h-100">
                <div class="card-header-lotus">
                    <i class="bi bi-shield-lock-fill me-2"></i>Đổi Mật Khẩu
                </div>
                <div class="p-4">
                    <?php if ($msgPass): ?>
                        <div class="alert alert-success rounded-3"><i class="bi bi-check-circle-fill me-2"></i><?= hienThi($msgPass) ?></div>
                    <?php endif; ?>
                    <?php if ($errPass): ?>
                        <div class="alert alert-danger rounded-3"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= hienThi($errPass) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Mật khẩu mới <span class="text-danger">*</span></label>
                            <input type="password" name="new_password" class="form-control" required minlength="6" placeholder="Tối thiểu 6 ký tự">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                            <input type="password" name="confirm_password" class="form-control" required minlength="6">
                        </div>
                        <button type="submit" name="change_password" class="btn btn-warning fw-bold text-dark px-4 rounded-3">
                            <i class="bi bi-key-fill me-1"></i> Đổi Mật Khẩu
                        </button>
                    </form>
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