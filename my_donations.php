<?php
session_start();
require_once "config.php";

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$tenNguoiDung = $_SESSION["full_name"] ?? "Tài khoản";
$donor_id = $_SESSION["user_id"];
$myDonations = [];
$totalConfirmed = 0;

try {
    $stmt = $conn->prepare("
        SELECT d.*, c.title AS campaign_title, bt.transaction_code
        FROM donations d 
        JOIN campaigns c ON d.campaign_id = c.id 
        LEFT JOIN bank_transactions bt ON d.bank_transaction_id = bt.id
        WHERE d.donor_id = ? 
        ORDER BY d.donated_at DESC
    ");
    $stmt->execute([$donor_id]);
    $myDonations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($myDonations as $row) {
        if ($row["status"] === "confirmed") {
            $totalConfirmed += (float)$row["amount"];
        }
    }
} catch (Throwable $e) {
    // Giữ mảng rỗng nếu chưa có dữ liệu
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch Sử Quyên Góp - Quỹ Học Bổng Đồng Hành</title>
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
            background: linear-gradient(135deg, #e7fef9 0%, #f8fafc 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #1e293b;
        }
        .top-banner {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            padding: 36px 0 68px;
            box-shadow: 0 4px 20px rgba(14, 130, 136, 0.2);
        }
        .btn-dashboard-top {
            background: #ffffff;
            color: #1e293b;
            border: none;
            font-weight: 600;
            font-size: 14px;
            padding: 9px 18px;
            border-radius: 50px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: all 0.25s ease;
            white-space: nowrap;
        }
        .btn-dashboard-top:hover {
            background: #f0f9ff;
            color: #0e8288;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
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
        .btn-lotus {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 9px 18px;
            font-size: 14px;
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
        /* NÚT QUAY VỀ TRANG QUẢN LÝ */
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
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .button-back .svg {
            width: 20px;
            stroke: #fff;
        }
        .button-back:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            border-color: #16597a;
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
        }
        .button-back:hover .button-back__text {
            color: transparent;
        }
        .button-back:hover .button-back__icon {
            width: 193px;
            transform: translateX(0);
        }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1100px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-heart-pulse-fill me-2 text-warning"></i> LỊCH SỬ QUYÊN GÓP CỦA TÔI
                </div>
                <p class="mb-0 text-white-50 small">Theo dõi trạng thái đối soát sao kê ngân hàng cho từng khoản đóng góp của bạn</p>
            </div>
            <a href="dashboard.php" class="btn-dashboard-top">
                <i class="bi bi-grid-1x2"></i> Bảng điều khiển
            </a>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1100px;">
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-4 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Danh sách giao dịch đóng góp (<?= count($myDonations) ?>)</h4>
                <p class="text-muted small mb-0">Tài khoản: <strong class="text-dark"><?= hienThi($tenNguoiDung) ?></strong></p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="stat-pill">
                    <i class="bi bi-check-circle-fill text-success"></i>
                    <span>Đã xác nhận: <strong class="text-success"><?= tien($totalConfirmed) ?></strong></span>
                </div>
                <a href="donate.php" class="btn-lotus">
                    <i class="bi bi-plus-circle"></i> Quyên góp mới
                </a>
            </div>
        </div>

        <?php if (empty($myDonations)): ?>
            <div class="text-center py-5 my-2 bg-light rounded-4 border">
                <i class="bi bi-envelope-heart text-info display-4 mb-3 d-block"></i>
                <h5 class="fw-bold text-dark">Bạn chưa thực hiện giao dịch quyên góp nào</h5>
                <p class="text-muted small mb-3">Hãy chung tay tiếp sức cho sinh viên nghèo hiếu học ngay hôm nay.</p>
                <a href="donate.php" class="btn-lotus"><i class="bi bi-heart-fill"></i> Quyên góp ngay</a>
            </div>
        <?php else: ?>
            <div class="table-responsive table-custom">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th style="width: 75px;">ID</th>
                            <th>Chiến dịch</th>
                            <th>Số tiền</th>
                            <th>Phương thức</th>
                            <th>Mã đối soát NH</th>
                            <th>Thời gian</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myDonations as $d): ?>
                        <tr>
                            <td class="fw-bold text-muted">#<?= (int)$d["id"] ?></td>
                            <td>
                                <a href="campaign_detail.php?id=<?= (int)$d["campaign_id"] ?>" class="text-decoration-none fw-bold" style="color: var(--lotus-navy);">
                                    <?= hienThi($d["campaign_title"]) ?>
                                </a>
                            </td>
                            <td class="fw-bold text-success text-nowrap"><?= tien($d["amount"]) ?></td>
                            <td class="small"><?= hienThi($d["payment_method"]) ?></td>
                            <td class="small">
                                <?php if (!empty($d["transaction_code"])): ?>
                                    <code class="fw-bold text-primary"><?= hienThi($d["transaction_code"]) ?></code>
                                <?php else: ?>
                                    <span class="text-muted">Nội dung CK: <code>QHB DONATION <?= (int)$d["id"] ?></code></span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted text-nowrap"><?= date("d/m/Y H:i", strtotime($d["donated_at"])) ?></td>
                            <td class="text-nowrap">
                                <?php if ($d["status"] === "confirmed"): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-1">
                                        <i class="bi bi-check-circle me-1"></i>Đã xác nhận
                                    </span>
                                <?php elseif ($d["status"] === "pending"): ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-3 py-1">
                                        <i class="bi bi-hourglass-split me-1"></i>Chờ đối soát
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-3 py-1">
                                        <i class="bi bi-x-circle me-1"></i>Từ chối
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>