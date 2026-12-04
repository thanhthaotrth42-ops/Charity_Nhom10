<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
//ktra kiem toan
$userId = (int)$_SESSION["user_id"];
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user["role"] !== "auditor") {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang này.");
}

function hienThi($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, "UTF-8");
}

$sql = "SELECT al.id, al.action, al.table_name, al.record_id,
               al.old_data, al.new_data, al.created_at,
               u.full_name AS actor_name, u.role AS actor_role
        FROM audit_logs al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.id DESC
        LIMIT 100";
$logs = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$tenHanhDong = [
    "confirm_donation"     => "Xác nhận đối soát đóng góp",
    "reject_donation"      => "Từ chối khoản đóng góp",
    "verify_voucher"       => "Kiểm tra hợp lệ chứng từ",
    "approve_disbursement" => "Phê duyệt giải ngân học bổng"
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Theo Dõi Nhật Ký Giao Dịch - Quỹ Học Bổng Đồng Hành</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --lotus-primary: #18a3c2;
            --lotus-dark: #1e879c;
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
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 13.5px;
            font-weight: 600;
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
            padding: 13px 14px;
            font-size: 13px;
            text-transform: uppercase;
            vertical-align: middle;
        }
        .table-custom tbody td {
            padding: 13px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #d5f5ff;
            border-right: 1px solid #d5f5ff;
            font-size: 13.5px;
        }
        .table-custom thead th:last-child,
        .table-custom tbody td:last-child {
            border-right: none;
        }
        .table-custom tbody tr:hover {
            background-color: #f2fbfd;
        }
        .json-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 4px 8px;
            font-family: Consolas, monospace;
            font-size: 12px;
            color: #334155;
            max-width: 240px;
            overflow-wrap: anywhere;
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
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            border-radius: 6px;
            text-decoration: none;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
        }
        .button-back, .button-back__icon, .button-back__text { transition: all 0.3s ease; }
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
        .button-back .svg { width: 20px; stroke: #fff; }
        .button-back:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            border-color: #16597a;
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
        }
        .button-back:hover .button-back__text { color: transparent; }
        .button-back:hover .button-back__icon { width: 193px; transform: translateX(0); }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1150px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-shield-lock-fill me-2 text-warning"></i> THEO DÕI NHẬT KÝ GIAO DỊCH
                </div>
                <p class="mb-0 text-white-50 small">Kiểm soát viên tài chính – Giám sát lịch sử thao tác và biến động dữ liệu toàn hệ thống</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-grid-1x2 me-1"></i> Bảng điều khiển
                </a>
            </div>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1150px;">
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-4 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Nhật ký kiểm toán hệ thống (Audit Logs)</h4>
                <p class="text-muted small mb-0">Ghi nhận chi tiết người thực hiện, bảng dữ liệu tác động và giá trị trước/sau khi cập nhật</p>
            </div>
            <div class="stat-pill">
                <i class="bi bi-activity"></i>
                <span>Bản ghi gần nhất: <strong><?= count($logs) ?></strong></span>
            </div>
        </div>

        <div class="table-responsive table-custom">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Người thực hiện</th>
                        <th>Hành động</th>
                        <th>Bảng / Bản ghi</th>
                        <th>Dữ liệu cũ</th>
                        <th>Dữ liệu mới</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-shield-check fs-3 d-block mb-1"></i>
                                Chưa có bản ghi nhật ký nào trong hệ thống.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <?php $act = $log["action"]; ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$log["id"] ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= hienThi($log["actor_name"] ?? "Hệ thống") ?></div>
                                    <div class="text-muted small"><?= hienThi($log["actor_role"] ?? "") ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-2.5">
                                        <?= hienThi($tenHanhDong[$act] ?? $act) ?>
                                    </span>
                                </td>
                                <td class="small">
                                    <code><?= hienThi($log["table_name"]) ?></code> #<?= (int)$log["record_id"] ?>
                                </td>
                                <td>
                                    <div class="json-box"><?= hienThi($log["old_data"] ?? "null") ?></div>
                                </td>
                                <td>
                                    <div class="json-box"><?= hienThi($log["new_data"] ?? "null") ?></div>
                                </td>
                                <td class="small text-muted text-nowrap"><?= hienThi($log["created_at"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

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