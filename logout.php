<?php
session_start();

// Lưu lại tên trước khi xóa session để chào tạm biệt
$user_name = $_SESSION['full_name'] ?? 'bạn';

// Xóa toàn bộ biến session
$_SESSION = array();

// Xóa cookie phiên làm việc nếu có
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hủy phiên đăng nhập
session_destroy();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="refresh" content="10;url=index.php">
    <title>Đã Đăng Xuất - Quỹ Học Bổng Sinh Viên</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --lotus-primary: #18a3c2;
            --lotus-dark: #0e8288;
            --lotus-soft: #e4f9fc;
        }
        body {
            background: linear-gradient(135deg, #e7fef9 0%, #f8fafc 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }
        .logout-card {
            max-width: 440px;
            width: 100%;
            background: #ffffff;
            border-radius: 20px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.12);
            border: 1px solid #d5f5ff;
        }
        .icon-circle {
            width: 76px;
            height: 76px;
            background-color: var(--lotus-soft);
            color: var(--lotus-primary);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            margin-bottom: 20px;
        }
        .btn-lotus-animated {
            cursor: pointer;
            position: relative;
            z-index: 1;
            display: inline-block;
            width: 100%;
            padding: 10px 24px;
            font-size: 16px;
            color: var(--lotus-primary);
            border: 2px solid var(--lotus-primary);
            border-radius: 34px;
            background-color: transparent;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.23, 1, 0.320, 1);
            overflow: hidden;
        }
        .btn-lotus-animated::before {
            content: '';
            position: absolute;
            inset: 0;
            margin: auto;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            scale: 0;
            z-index: -1;
            background-color: var(--lotus-primary);
            transition: all 0.6s cubic-bezier(0.23, 1, 0.320, 1);
        }
        .btn-lotus-animated:hover::before {
            scale: 12;
        }
        .btn-lotus-animated:hover {
            color: #ffffff;
            scale: 1.03;
            box-shadow: 0 0px 20px rgba(24, 143, 194, 0.35);
        }
        .btn-lotus-animated:active {
            scale: 1;
        }
        .text-countdown {
            color: var(--lotus-dark);
            font-weight: 700;
        }
    </style>
</head>
<body>

<div class="container px-3 d-flex justify-content-center">
    <div class="logout-card">
        <div class="icon-circle">
            <i class="bi bi-box-arrow-right"></i>
        </div>
        <h4 class="fw-bold mb-2">Đăng Xuất Thành Công</h4>
        <p class="text-muted small mb-4">
            Cảm ơn <strong><?= htmlspecialchars($user_name) ?></strong> đã đồng hành cùng Quỹ Học Bổng Sinh Viên. Phiên làm việc của bạn đã được đóng an toàn.
        </p>

        <div class="d-grid gap-2">
            <a href="login.php" class="btn-lotus-animated">
                <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập lại
            </a>
            <a href="index.php" class="btn btn-light border rounded-pill py-2 mt-1">
                <i class="bi bi-house-door me-1"></i> Quay về Trang chủ
            </a>
        </div>

        <div class="text-muted mt-4" style="font-size: 13px;">
            Tự động chuyển về trang chủ sau <span id="countdown" class="text-countdown">10</span> giây...
        </div>
    </div>
</div>

<script>
    let seconds = 10;
    const el = document.getElementById('countdown');
    const timer = setInterval(() => {
        seconds--;
        if (seconds <= 0) {
            clearInterval(timer);
            window.location.href = 'index.php';
        } else {
            el.textContent = seconds;
        }
    }, 1000);
</script>
</body>
</html>