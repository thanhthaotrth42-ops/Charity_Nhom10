<?php
session_start();
require_once "config.php";

$thongbao = "";
$loi = "";
$hoten = "";
$email = "";
$vaitro = "student";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $hoten = trim($_POST["hoten"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $matkhau = $_POST["matkhau"] ?? "";
    $xacnhan = $_POST["xacnhan"] ?? "";
    $vaitro = $_POST["vaitro"] ?? "";

    if (
        $hoten === "" || $email === "" ||
        $matkhau === "" || $xacnhan === ""
    ) {
        $loi = "Vui lòng nhập đầy đủ thông tin.";
    } elseif (mb_strlen($hoten) > 100) {
        $loi = "Họ tên không được vượt quá 100 ký tự.";
    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        $loi = "Email không hợp lệ.";
    } elseif (strlen($matkhau) < 8) {
        $loi = "Mật khẩu phải có ít nhất 8 ký tự.";
    } elseif ($matkhau !== $xacnhan) {
        $loi = "Mật khẩu xác nhận không khớp.";
    } elseif (
        !in_array(
            $vaitro,
            ["student", "donor", "organization"],
            true
        )
    ) {
        $loi = "Vai trò đăng ký không hợp lệ.";
    } else {
        try {
            $kiemtra = $conn->prepare(
                "SELECT id FROM users WHERE email = ?"
            );
            $kiemtra->execute([$email]);

            if ($kiemtra->fetch()) {
                $loi = "Email này đã được đăng ký.";
            } else {
                $matkhau_mahoa = password_hash(
                    $matkhau,
                    PASSWORD_DEFAULT
                );

                $sql = "INSERT INTO users
                        (full_name, email, password, role)
                        VALUES (?, ?, ?, ?)";

                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    $hoten,
                    $email,
                    $matkhau_mahoa,
                    $vaitro
                ]);

                $thongbao = "Đăng ký tài khoản thành công!";
                $hoten = "";
                $email = "";
                $vaitro = "student";
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $loi = "Không thể đăng ký. Vui lòng thử lại.";
        }
    }
}

function hienThi($giatri) {
    return htmlspecialchars(
        (string)$giatri,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Ký Tài Khoản - Quỹ Học Bổng Sinh Viên</title>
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
        .register-wrapper {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.12);
            background: #ffffff;
            border: 1px solid #d5f5ff;
        }
        .register-banner {
            background: linear-gradient(145deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            padding: 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .text-lotus {
            color: var(--lotus-primary);
        }
        .form-control:focus,
        .form-select:focus {
            border-color: #8ff4e7;
            box-shadow: 0 0 0 0.25rem rgba(24, 143, 194, 0.35);
        }
        /* Ẩn nút con mắt mặc định của trình duyệt Edge */
        input[type="password"]::-ms-reveal,
        input[type="password"]::-ms-clear {
            display: none;
        }

        /* Nút Đăng ký theo mẫu hiệu ứng giãn chữ & nhấn lún - Tông xanh ngọc */
        .btn-jade-float {
            width: 100%;
            padding: 15px 40px;
            border-radius: 50px;
            cursor: pointer;
            border: 1.5px solid #d5f5ff;
            background-color: #ffffff;
            color: var(--lotus-dark);
            font-weight: 700;
            box-shadow: rgba(24, 163, 194, 0.12) 0 4px 14px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            font-size: 15px;
            transition: all 0.5s ease;
        }
        .btn-jade-float:hover {
            letter-spacing: 3px;
            background-color: var(--lotus-primary);
            border-color: var(--lotus-primary);
            color: #ffffff;
            box-shadow: rgba(24, 163, 194, 0.55) 0px 7px 29px 0px;
        }
        .btn-jade-float:active {
            letter-spacing: 3px;
            background-color: var(--lotus-dark);
            color: #ffffff;
            box-shadow: rgba(24, 163, 194, 0) 0px 0px 0px 0px;
            transform: translateY(10px);
            transition: 100ms;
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
            <div class="register-wrapper row g-0">
                
                <!-- CỘT TRÁI: GIỚI THIỆU -->
                <div class="col-md-5 register-banner d-none d-md-flex">
                    <div>
                        <a href="index.php" class="text-white text-decoration-none d-inline-flex align-items-center fw-bold fs-5 mb-4">
                            <i class="bi bi-flower1 fs-3 me-2 text-warning"></i> QUỸ HỌC BỔNG SV
                        </a>
                        <h3 class="fw-bold mb-3">Khởi Tạo Tài Khoản – Kết Nối Yêu Thương</h3>
                        <p class="small text-white-50 lh-base">
                            Tham gia cộng đồng Quỹ Học Bổng Sinh Viên để nộp hồ sơ nhận hỗ trợ học tập hoặc đồng hành tài trợ cho thế hệ trẻ.
                        </p>
                    </div>

                    <div class="bg-white bg-opacity-10 rounded-3 p-3 small">
                        <div class="fw-semibold text-warning mb-1"><i class="bi bi-people-fill"></i> Dành cho các đối tượng:</div>
                        <div class="text-white-50">• <strong>Sinh viên:</strong> Nộp hồ sơ & theo dõi duyệt</div>
                        <div class="text-white-50">• <strong>Mạnh thường quân:</strong> Tài trợ & tra cứu sao kê</div>
                        <div class="text-white-50">• <strong>Tổ chức:</strong> Quản lý chiến dịch học bổng</div>
                    </div>
                </div>

                <!-- CỘT PHẢI: FORM ĐĂNG KÝ -->
                <div class="col-md-7 p-4 p-sm-5">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h3 class="fw-bold mb-1">Đăng Ký Tài Khoản</h3>
                            <p class="text-muted small mb-0">Điền thông tin bên dưới để tạo tài khoản mới</p>
                        </div>
                        <a href="index.php" class="btn btn-light btn-sm rounded-pill border">
                            <i class="bi bi-house-door"></i> Trang chủ
                        </a>
                    </div>

                    <?php if ($thongbao !== ""): ?>
                        <div class="alert alert-success d-flex align-items-center justify-content-between py-2 small" role="alert">
                            <div><i class="bi bi-check-circle-fill me-2"></i><?= hienThi($thongbao) ?></div>
                            <a href="login.php" class="fw-bold text-success text-decoration-underline ms-2">Đăng nhập ngay</a>
                        </div>
                    <?php endif; ?>

                    <?php if ($loi !== ""): ?>
                        <div class="alert alert-danger d-flex align-items-center py-2 small" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <div><?= hienThi($loi) ?></div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Họ và tên</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person text-muted"></i></span>
                                <input type="text" name="hoten" class="form-control" maxlength="100"
                                       placeholder="Nguyễn Văn A" value="<?= hienThi($hoten) ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Địa chỉ Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                                <input type="email" name="email" class="form-control" maxlength="150"
                                       placeholder="nhapemail@example.com" value="<?= hienThi($email) ?>" required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Mật khẩu (tối thiểu 8 ký tự)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                                    <input type="password" name="matkhau" id="pwd1" class="form-control"
                                           minlength="8" placeholder="••••••••" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('pwd1', 'eye1')">
                                        <i class="bi bi-eye" id="eye1"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Xác nhận mật khẩu</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-shield-lock text-muted"></i></span>
                                    <input type="password" name="xacnhan" id="pwd2" class="form-control"
                                           minlength="8" placeholder="••••••••" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePwd('pwd2', 'eye2')">
                                        <i class="bi bi-eye" id="eye2"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Đăng ký với vai trò</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person-badge text-muted"></i></span>
                                <select name="vaitro" class="form-select" required>
                                    <option value="student" <?= $vaitro === "student" ? "selected" : "" ?>>Sinh viên</option>
                                    <option value="donor" <?= $vaitro === "donor" ? "selected" : "" ?>>Mạnh thường quân</option>
                                    <option value="organization" <?= $vaitro === "organization" ? "selected" : "" ?>>Tổ chức từ thiện</option>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn-jade-float">
                            Đăng ký
                        </button>
                    </form>

                    <div class="text-center mt-4 small">
                        Đã có tài khoản? <a href="login.php" class="text-lotus fw-bold text-decoration-none auth-link">Đăng nhập ngay</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
    function togglePwd(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    }
</script>
</body>
</html>