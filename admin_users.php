<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config.php";

// ktra admin
$stmt = $conn->prepare(
    "SELECT role FROM users WHERE id = ? LIMIT 1"
);
$stmt->execute([$_SESSION["user_id"]]);

$nguoidung = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$nguoidung || $nguoidung["role"] !== "admin") {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang này.");
}

//lay ds tk
$stmt = $conn->query(
    "SELECT id, full_name, email, role, created_at
     FROM users
     ORDER BY id DESC"
);

$danhsach = $stmt->fetchAll(PDO::FETCH_ASSOC);

$tenvaitro = [
    "student" => "Sinh viên",
    "donor" => "Mạnh thường quân",
    "organization" => "Tổ chức từ thiện",
    "admin" => "Quản trị viên",
    "auditor" => "Kiểm soát viên tài chính"
];

$mauvaitro = [
    "student" => "bg-info bg-opacity-10 text-info border-info",
    "donor" => "bg-success bg-opacity-10 text-success border-success",
    "organization" => "bg-primary bg-opacity-10 text-primary border-primary",
    "admin" => "bg-danger bg-opacity-10 text-danger border-danger",
    "auditor" => "bg-warning bg-opacity-10 text-warning border-warning"
];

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
    <title>Quản Lý Tài Khoản - Quỹ Học Bổng Đồng Hành</title>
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
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
        }
        
        .top-banner {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            padding: 32px 0 65px;
            box-shadow: 0 4px 20px rgba(14, 130, 136, 0.2);
        }

        .content-card {
            margin-top: -42px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #d5f5ff;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.1);
            padding: 32px;
        }
        
        .stat-pill {
            background: var(--lotus-soft);
            border: 1px solid #b8eef7;
            color: var(--lotus-dark);
            padding: 10px 18px;
            border-radius: 12px;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .table-custom {
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #cbd5e1;
        }
        .table-custom table {
            border-collapse: collapse;
            margin-bottom: 0;
        }
        .table-custom thead th {
            background: #164d7a;
            color: #ffffff;
            font-weight: 600;
            border: none;
            border-right: 1px solid rgba(255, 255, 255, 0.25);
            padding: 13px 15px;
            font-size: 13px;
            text-transform: uppercase;
            vertical-align: middle;
        }
        .table-custom tbody td {
            padding: 13px 15px;
            vertical-align: middle;
            border-bottom: 1px solid #d5f5ff;
            border-right: 1px solid #d5f5ff;
            font-size: 14px;
        }
        .table-custom thead th:last-child,
        .table-custom tbody td:last-child {
            border-right: none;
        }
        .table-custom tbody tr:hover {
            background-color: #f2fbfd;
        }
        .role-tag {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid;
            display: inline-block;
        }
        /*nut quay ve*/ 
        .button-back {
            position: relative;
            width: 195px;
            height: 42px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            border: 1px solid #18a3c2;
            background: linear-gradient(135deg, #18a3c2 0%, #1185a5 100%);
            border-radius: 6px;
            text-decoration: none;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
        }
        .button-back, .button-back__icon, .button-back__text {
            transition: all 0.3s ease;
        }
        .button-back .button-back__text {
            transform: translateX(18px);
            color: #fff;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }
        .button-back .button-back__icon {
            position: absolute;
            transform: translateX(154px);
            height: 100%;
            width: 39px;
            background-color: transparent;
            border-left: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .button-back .svg {
            width: 20px;
            stroke: #fff;
        }
        .button-back:hover {
            background: linear-gradient(90deg,  #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .button-back:hover .button-back__text {
            color: transparent;
        }
        .button-back:hover .button-back__icon {
            width: 193px;
            transform: translateX(0);
        }
        .button-back:active {
            transform: translateY(2px);
            box-shadow: 0 2px 6px rgba(24, 163, 194, 0.3);
        }

        @media (max-width: 600px) {
            .content-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<!--banner-->
<header class="top-banner">
    <div class="container" style="max-width: 1100px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-people-fill me-2 text-warning"></i> QUẢN LÝ TÀI KHOẢN
                </div>
                <p class="mb-0 text-white-50 small">Quỹ Học Bổng Đồng Hành – Danh sách người dùng và phân quyền hệ thống</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-grid-1x2 me-1"></i> Bảng điều khiển
                </a>
            </div>
        </div>
    </div>
</header>

<!-- ndc -->
<main class="container mb-5" style="max-width: 1100px;">
    <div class="content-card">
        
        <!-- tieu de, thong ke-->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Danh sách tài khoản trong hệ thống</h4>
                <p class="text-muted small mb-0">Theo dõi thông tin đăng ký và vai trò của từng thành viên</p>
            </div>

            <div class="stat-pill">
                <i class="bi bi-person-check-fill fs-5"></i>
                <span>Tổng số tài khoản: <strong><?= count($danhsach) ?></strong></span>
            </div>
        </div>

        <!-- ds tk -->
        <div class="table-responsive table-custom">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Họ và tên</th>
                        <th>Email</th>
                        <th>Vai trò</th>
                        <th>Ngày đăng ký</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($danhsach)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                Chưa có tài khoản nào trong hệ thống.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhsach as $tk): ?>
                            <?php 
                                $roleKey = $tk["role"];
                                $badgeClass = $mauvaitro[$roleKey] ?? "bg-secondary bg-opacity-10 text-secondary border-secondary";
                            ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$tk["id"] ?></td>
                                <td class="fw-semibold text-dark"><?= hienThi($tk["full_name"]) ?></td>
                                <td class="text-muted">
                                    <i class="bi bi-envelope me-1 text-info"></i><?= hienThi($tk["email"]) ?>
                                </td>
                                <td>
                                    <span class="role-tag <?= $badgeClass ?>">
                                        <?= hienThi($tenvaitro[$roleKey] ?? $roleKey) ?>
                                    </span>
                                </td>
                                <td class="text-muted small">
                                    <i class="bi bi-calendar3 me-1"></i><?= hienThi($tk["created_at"]) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- nut quay ve -->
        <div class="mt-4 pt-3 border-top">
            <a class="button-back" href="dashboard.php">
                <span class="button-back__text">Quay về trang quản lý</span>
                <span class="button-back__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" viewBox="0 0 24 24" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" stroke="currentColor" height="24" fill="none" class="svg">
                        <line y2="12" y1="12" x2="5" x1="19"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </span>
            </a>
        </div>

    </div>
</main>

</body>
</html>