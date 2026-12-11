<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    if (in_array($_SESSION['role'], ['admin', 'organization', 'auditor'])) {
        header("Location: dashboard.php");
    } else {
        header("Location: index.php");
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Vui lòng nhập đầy đủ Email và Mật khẩu!";
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if (password_verify($password, $user['password']) || $password === $user['password']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                if (in_array($user['role'], ['admin', 'organization', 'auditor'])) {
                    header("Location: dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit();
            } else {
                $error = "Mật khẩu không chính xác. Vui lòng thử lại!";
            }
        } else {
            $error = "Tài khoản Email này chưa tồn tại trên hệ thống!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập - Quỹ Học Bổng Sinh Viên</title>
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
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }
        .login-wrapper {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.12);
            background: #ffffff;
            border: 1px solid #d5f5ff;
        }
        .login-banner {
            background: linear-gradient(145deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            padding: 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .text-lotus { color: var(--lotus-primary); }
        .btn-lotus-animated {
            cursor: pointer;
            position: relative;
            z-index: 1; 
            width: 100%;
            padding: 11px 24px;
            font-size: 16px;
            color: var(--lotus-primary); 
            border: 2px solid var(--lotus-primary); 
            border-radius: 34px;
            background-color: transparent;
            font-weight: 600;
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
            scale:12; 
}

        .btn-lotus-animated:hover {
            color: #ffffff; 
            scale: 1.03; 
            box-shadow: 0 0px 20px rgba(24, 143, 194, 0.35);
}

        .btn-lotus-animated:active {
            scale: 1;
}
        .form-control:focus {
            border-color: #8ff4e7;
            box-shadow: 0 0 0 0.25rem rgba(24, 143, 194, 0.35);
        }
        .demo-chip {
            cursor: pointer;
            font-size: 12px;
            transition: all 0.2s;
        }
        .demo-chip:hover {
            background-color: var(--lotus-primary) !important;
            color: #fff !important;
        }
        .auth-link {
            color: #18a3c2;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .auth-link:hover {
            color: #16597a;
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="login-wrapper row g-0">
                
                <!-- thong diep -->
                <div class="col-md-5 login-banner d-none d-md-flex">
                    <div>
                        <a href="index.php" class="text-white text-decoration-none d-inline-flex align-items-center fw-bold fs-5 mb-4">
                            <i class="bi bi-flower1 fs-3 me-2 text-warning"></i> QUỸ HỌC BỔNG SV
                        </a>
                        <h3 class="fw-bold mb-3">Chung Tay Tiếp Sức – Chắp Cánh Ước Mơ</h3>
                        <p class="small text-white-50 lh-base">
                            Đăng nhập để đồng hành cùng sinh viên nghèo vượt khó, nộp hồ sơ xét duyệt học bổng hoặc theo dõi sao kê đối soát minh bạch theo thời gian thực.
                        </p>
                    </div>

                    <div class="bg-white bg-opacity-10 rounded-3 p-3 small">
                        <div class="fw-semibold text-warning mb-1"><i class="bi bi-shield-check"></i> Hệ thống phân quyền 5 vai trò:</div>
                        <div class="text-white-50">• Mạnh thường quân & Sinh viên</div>
                        <div class="text-white-50">• Tổ chức gây quỹ, Admin & Kiểm toán</div>
                    </div>
                </div>

                <!-- form dang nhap -->
                <div class="col-md-7 p-4 p-sm-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h3 class="fw-bold mb-1">Đăng Nhập</h3>
                            <p class="text-muted small mb-0">Chào mừng bạn quay trở lại hệ thống</p>
                        </div>
                        <a href="index.php" class="btn btn-light btn-sm rounded-pill border">
                            <i class="bi bi-house-door"></i> Trang chủ
                        </a>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger d-flex align-items-center py-2 small" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <div><?= htmlspecialchars($error) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['registered'])): ?>
                        <div class="alert alert-success py-2 small">
                            <i class="bi bi-check-circle-fill me-1"></i> Đăng ký tài khoản thành công! Vui lòng đăng nhập.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Địa chỉ Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                <input type="email" name="email" id="emailInput" class="form-control" 
                                       placeholder="nhapemail@example.com" 
                                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <label class="form-label small fw-semibold">Mật khẩu</label>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                <input type="password" name="password" id="passwordInput" class="form-control" placeholder="••••••••" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                    <i class="bi bi-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn-lotus-animated">
                            Đăng nhập ngay <i class="bi bi-box-arrow-in-right ms-1"></i>
                            </button>
                        </div>
                    </form>

                    <!-- Email co san -->
                    <div class="mt-4 pt-3 border-top">
                        <div class="small text-muted mb-2"><i class="bi bi-lightning-charge text-warning"></i> Điền nhanh Email có sẵn trong CSDL:</div>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="badge bg-light text-dark border demo-chip" onclick="fillEmail('admin@quyhocbong.local')">Admin</span>
                            <span class="badge bg-light text-dark border demo-chip" onclick="fillEmail('tochuc@quyhocbong.local')">Tổ chức</span>
                            <span class="badge bg-light text-dark border demo-chip" onclick="fillEmail('auditor.demo@example.com')">Kiểm toán</span>
                            <span class="badge bg-light text-dark border demo-chip" onclick="fillEmail('mtq.minh@gmail.com')">Mạnh thường quân</span>
                            <span class="badge bg-light text-dark border demo-chip" onclick="fillEmail('thanhthao.trth42@gmail.com')">Sinh viên</span>
                        </div>
                    </div>

                    <div class="text-center mt-4 small">
                        Chưa có tài khoản? <a href="register.php" class="text-lotus fw-bold text-decoration-none auth-link">Đăng ký tài khoản mới</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    // an/hien mat khau
    document.getElementById('togglePassword').addEventListener('click', function () {
        const pwd = document.getElementById('passwordInput');
        const icon = document.getElementById('eyeIcon');
        if (pwd.type === 'password') {
            pwd.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            pwd.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    });

    const demoEmails = [
        'admin@quyhocbong.local',
        'tochuc@quyhocbong.local',
        'auditor.demo@example.com',
        'mtq.minh@gmail.com',
        'thanhthao.trth42@gmail.com'
    ];

    // tu dien mat khau
    function fillEmail(email) {
        document.getElementById('emailInput').value = email;
        document.getElementById('passwordInput').value = '123456';
    }

    // go tay - tu dong dien mat khau
    document.getElementById('emailInput').addEventListener('input', function () {
        const val = this.value.trim().toLowerCase();
        if (demoEmails.includes(val)) {
            document.getElementById('passwordInput').value = '123456';
        }
    });
</script>
</body>
</html>