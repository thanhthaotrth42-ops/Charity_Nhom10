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

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function hienThi($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

$loi = "";
$thanhcong = "";

//xu ly xac nhan da ktra chung tu
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $ledgerId = filter_var($_POST["ledger_id"] ?? null, FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ.";
    } elseif (!$ledgerId || $ledgerId <= 0) {
        $loi = "Mã chứng từ không hợp lệ.";
    } else {
        try {
            $stmtLog = $conn->prepare(
                "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data)
                 VALUES (?, 'verify_voucher', 'financial_ledger', ?, ?, ?)"
            );
            $stmtLog->execute([
                $userId,
                $ledgerId,
                json_encode(["verified" => false], JSON_UNESCAPED_UNICODE),
                json_encode(["verified" => true, "verified_by" => $userId], JSON_UNESCAPED_UNICODE)
            ]);

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            header("Location: auditor_expenses.php?success=1");
            exit;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $loi = "Không thể ghi nhận trạng thái kiểm tra chứng từ.";
        }
    }
}

if (isset($_GET["success"]) && $_GET["success"] === "1") {
    $thanhcong = "Đã xác nhận tính hợp lệ của chứng từ thu chi!";
}

//lay ds chung tu tu financial_ledger kem trang thai da duyet trong audit_logs
$sql = "SELECT 
            fl.id, fl.entry_type, fl.amount, fl.description, fl.created_at,
            (SELECT COUNT(*) FROM audit_logs al 
             WHERE al.table_name = 'financial_ledger' 
               AND al.record_id = fl.id 
               AND al.action = 'verify_voucher') AS is_verified
        FROM financial_ledger fl
        ORDER BY fl.id DESC";
$dsChungTu = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$tongThu = 0;
$tongChi = 0;
foreach ($dsChungTu as $ct) {
    if ($ct["entry_type"] === "income") $tongThu += (float)$ct["amount"];
    if ($ct["entry_type"] === "expense") $tongChi += (float)$ct["amount"];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kiểm Tra Chứng Từ Thu Chi - Quỹ Học Bổng Đồng Hành</title>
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
        .btn-verify {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            font-weight: 600;
            padding: 6px 14px;
            border: none;
            border-radius: 6px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-verify:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 4px 10px rgba(24, 163, 194, 0.3);
        }
        /* nut quay ve */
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
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .button-back:hover .button-back__text { color: transparent; }
        .button-back:hover .button-back__icon { width: 193px; transform: translateX(0); }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1100px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-file-earmark-ruled-fill me-2 text-warning"></i> KIỂM TRA CHỨNG TỪ THU CHI
                </div>
                <p class="mb-0 text-white-50 small">Kiểm soát viên tài chính – Rà soát tính hợp lệ của hóa đơn, chứng từ giải ngân</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-grid-1x2 me-1"></i> Bảng điều khiển
                </a>
            </div>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1100px;">
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-4 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Danh sách chứng từ trong sổ cái</h4>
                <p class="text-muted small mb-0">Kiểm tra nội dung hóa đơn, số tiền ghi nhận và xác nhận tính hợp lệ của từng khoản mục</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <div class="stat-pill" style="background:#dcfce7; border-color:#bbf7d0; color:#15803d;">
                    <i class="bi bi-arrow-down-circle"></i>
                    <span>Tổng thu: <strong><?= tien($tongThu) ?></strong></span>
                </div>
                <div class="stat-pill" style="background:#fee2e2; border-color:#fecaca; color:#b91c1c;">
                    <i class="bi bi-arrow-up-circle"></i>
                    <span>Tổng chi: <strong><?= tien($tongChi) ?></strong></span>
                </div>
            </div>
        </div>

        <?php if ($thanhcong !== ""): ?>
            <div class="alert alert-success d-flex align-items-center py-2.5 small mb-4">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div><?= hienThi($thanhcong) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger d-flex align-items-center py-2.5 small mb-4">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= hienThi($loi) ?></div>
            </div>
        <?php endif; ?>

        <div class="table-responsive table-custom">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th style="width: 75px;">Mã CT</th>
                        <th style="width: 110px;">Loại</th>
                        <th>Nội dung & Mã hóa đơn</th>
                        <th style="width: 165px;">Số tiền</th>
                        <th style="width: 160px;">Thời gian</th>
                        <th style="width: 165px;">Kiểm duyệt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsChungTu)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                Chưa có chứng từ thu chi nào được ghi nhận.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsChungTu as $ct): ?>
                            <?php $isIncome = $ct["entry_type"] === "income"; ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$ct["id"] ?></td>
                                <td>
                                    <?php if ($isIncome): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-2.5">Khoản thu</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-2.5">Khoản chi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-dark"><?= hienThi($ct["description"]) ?></td>
                                <td class="fw-bold <?= $isIncome ? 'text-success' : 'text-danger' ?> text-nowrap">
                                    <?= $isIncome ? '+' : '-' ?> <?= tien($ct["amount"]) ?>
                                </td>
                                <td class="text-muted small text-nowrap"><?= hienThi($ct["created_at"]) ?></td>
                                <td>
                                    <?php if ((int)$ct["is_verified"] > 0): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-3 py-1.5">
                                            <i class="bi bi-patch-check-fill me-1"></i> Đã kiểm tra
                                        </span>
                                    <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                                            <input type="hidden" name="ledger_id" value="<?= (int)$ct["id"] ?>">
                                            <button type="submit" class="btn-verify" onclick="return confirm('Xác nhận chứng từ #<?= (int)$ct['id'] ?> hợp lệ?')">
                                                <i class="bi bi-check2-square"></i> Xác nhận hợp lệ
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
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