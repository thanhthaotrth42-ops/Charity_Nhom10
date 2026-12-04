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

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

$thangLoc = trim($_GET["month"] ?? "");
$dieuKienBank = "";
$dieuKienLedger = "";
$params = [];

if (preg_match('/^\d{4}-\d{2}$/', $thangLoc)) {
    $dieuKienBank = " WHERE DATE_FORMAT(transaction_date, '%Y-%m') = ? ";
    $dieuKienLedger = " WHERE DATE_FORMAT(created_at, '%Y-%m') = ? ";
    $params = [$thangLoc];
}

//thong ke phia NH
$stmtBankSum = $conn->prepare(
    "SELECT 
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) AS bank_in,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) AS bank_out
     FROM bank_transactions" . $dieuKienBank
);
$stmtBankSum->execute($params);
$bankSum = $stmtBankSum->fetch(PDO::FETCH_ASSOC);

//thong ke phia so cai he thong
$stmtLedSum = $conn->prepare(
    "SELECT 
        COALESCE(SUM(CASE WHEN entry_type = 'income' THEN amount ELSE 0 END), 0) AS led_in,
        COALESCE(SUM(CASE WHEN entry_type = 'expense' THEN amount ELSE 0 END), 0) AS led_out
     FROM financial_ledger" . $dieuKienLedger
);
$stmtLedSum->execute($params);
$ledSum = $stmtLedSum->fetch(PDO::FETCH_ASSOC);

$bankIn  = (float)$bankSum["bank_in"];
$bankOut = (float)$bankSum["bank_out"];
$bankNet = $bankIn - $bankOut;

$ledIn   = (float)$ledSum["led_in"];
$ledOut  = (float)$ledSum["led_out"];
$ledNet  = $ledIn - $ledOut;

$chenhLech = $bankNet - $ledNet;

//danh sach sao ke NH
$stmtList = $conn->prepare(
    "SELECT b.id, b.transaction_code, b.transaction_type, b.amount, b.transaction_date, b.description,
            d.id AS matched_donation_id,
            fl.id AS matched_ledger_id
     FROM bank_transactions b
     LEFT JOIN donations d ON d.bank_transaction_id = b.id
     LEFT JOIN financial_ledger fl ON fl.bank_transaction_id = b.id AND fl.entry_type = 'expense'"
     . ($dieuKienBank !== "" ? " WHERE DATE_FORMAT(b.transaction_date, '%Y-%m') = ? " : "") .
    " ORDER BY b.transaction_date DESC, b.id DESC"
);
$stmtList->execute($params);
$dsSaoKe = $stmtList->fetchAll(PDO::FETCH_ASSOC);

// Đếm tổng số khoản chi đã khớp để đánh số thứ tự GN #1, #2, #3... độc lập với ĐG
$tongChiDaKhop = count(array_filter($dsSaoKe, function ($item) {
    return $item["matched_ledger_id"] !== null;
}));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kiểm Tra Sao Kê Tài Chính - Quỹ Học Bổng Đồng Hành</title>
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
        .compare-card {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-radius: 14px;
            padding: 20px;
            height: 100%;
        }
        .btn-jade {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 8px 18px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .btn-jade:hover {
            color: #ffffff;
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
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
    <div class="container" style="max-width: 1100px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-journal-check me-2 text-warning"></i> KIỂM TRA SAO KÊ TÀI CHÍNH
                </div>
                <p class="mb-0 text-white-50 small">Kiểm soát viên tài chính – Đối chiếu báo cáo sao kê ngân hàng và sổ cái định kỳ</p>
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
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Báo cáo đối chiếu sao kê</h4>
                <p class="text-muted small mb-0">
                    Kỳ báo cáo: <strong><?= $thangLoc !== "" ? "Tháng " . hienThi($thangLoc) : "Toàn bộ thời gian" ?></strong>
                </p>
            </div>
            <form method="GET" class="d-flex align-items-center gap-2">
                <input type="month" name="month" class="form-control form-control-sm" value="<?= hienThi($thangLoc) ?>">
                <button type="submit" class="btn-jade btn-sm">
                    <i class="bi bi-funnel"></i> Lọc kỳ
                </button>
                <?php if ($thangLoc !== ""): ?>
                    <a href="auditor_statements.php" class="btn btn-outline-secondary btn-sm">Tất cả</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="row g-3 mb-5">
            <div class="col-md-4">
                <div class="compare-card">
                    <div class="fw-bold mb-2" style="color: var(--lotus-dark);">
                        <i class="bi bi-bank2 me-1"></i> Sao kê Ngân hàng
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Tổng tiền vào:</span>
                        <span class="fw-semibold text-success">+ <?= tien($bankIn) ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Tổng tiền ra:</span>
                        <span class="fw-semibold text-danger">- <?= tien($bankOut) ?></span>
                    </div>
                    <div class="border-top pt-2 d-flex justify-content-between fw-bold">
                        <span>Số dư sao kê:</span>
                        <span style="color: var(--lotus-dark);"><?= tien($bankNet) ?></span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="compare-card">
                    <div class="fw-bold mb-2" style="color: var(--lotus-dark);">
                        <i class="bi bi-journal-bookmark-fill me-1"></i> Sổ cái Hệ thống
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">Thu đã đối soát:</span>
                        <span class="fw-semibold text-success">+ <?= tien($ledIn) ?></span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Chi đã ghi nhận:</span>
                        <span class="fw-semibold text-danger">- <?= tien($ledOut) ?></span>
                    </div>
                    <div class="border-top pt-2 d-flex justify-content-between fw-bold">
                        <span>Số dư sổ cái:</span>
                        <span style="color: var(--lotus-dark);"><?= tien($ledNet) ?></span>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="compare-card" style="background: <?= abs($chenhLech) < 0.01 ? '#f0fdf4' : '#fef2f2' ?>; border-color: <?= abs($chenhLech) < 0.01 ? '#bbf7d0' : '#fecaca' ?>;">
                    <div class="fw-bold mb-2 <?= abs($chenhLech) < 0.01 ? 'text-success' : 'text-danger' ?>">
                        <i class="bi <?= abs($chenhLech) < 0.01 ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill' ?> me-1"></i>
                        Kết quả đối chiếu
                    </div>
                    <div class="small text-muted mb-2">
                        Chênh lệch giữa sao kê ngân hàng và sổ cái hệ thống:
                    </div>
                    <div class="fs-5 fw-bold <?= abs($chenhLech) < 0.01 ? 'text-success' : 'text-danger' ?>">
                        <?= tien($chenhLech) ?>
                    </div>
                    <div class="small mt-1 <?= abs($chenhLech) < 0.01 ? 'text-success' : 'text-danger' ?>">
                        <?= abs($chenhLech) < 0.01 ? 'Số liệu khớp hoàn toàn.' : 'Còn giao dịch chưa đối soát hoặc chênh lệch.' ?>
                    </div>
                </div>
            </div>
        </div>

        <h5 class="fw-bold mb-3" style="color: var(--lotus-dark);">
            <i class="bi bi-list-columns-reverse me-2"></i>Chi tiết giao dịch sao kê ngân hàng (<?= count($dsSaoKe) ?>)
        </h5>

        <div class="table-responsive table-custom">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Mã GD NH</th>
                        <th>Loại GD</th>
                        <th>Số tiền</th>
                        <th>Ngày giao dịch</th>
                        <th>Nội dung sao kê</th>
                        <th>Trạng thái khớp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsSaoKe)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu sao kê trong kỳ đã chọn.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsSaoKe as $sk): ?>
                            <?php $isIn = $sk["transaction_type"] === "income"; ?>
                            <tr>
                                <td class="fw-bold text-primary text-nowrap"><?= hienThi($sk["transaction_code"]) ?></td>
                                <td>
                                    <span class="badge <?= $isIn ? 'bg-success bg-opacity-10 text-success border-success' : 'bg-danger bg-opacity-10 text-danger border-danger' ?> border rounded-pill px-2.5">
                                        <?= $isIn ? 'Ghi có (Thu)' : 'Ghi nợ (Chi)' ?>
                                    </span>
                                </td>
                                <td class="fw-bold <?= $isIn ? 'text-success' : 'text-danger' ?> text-nowrap">
                                    <?= $isIn ? '+' : '-' ?> <?= tien($sk["amount"]) ?>
                                </td>
                                <td class="small text-muted text-nowrap"><?= hienThi($sk["transaction_date"]) ?></td>
                                <td class="small text-dark"><?= hienThi($sk["description"]) ?></td>
                                <td>
                                    <?php if ($sk["matched_donation_id"] !== null): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-2.5">
                                            <i class="bi bi-link-45deg"></i> Khớp ĐG #<?= (int)$sk["matched_donation_id"] ?>
                                        </span>
                                    <?php elseif ($sk["matched_ledger_id"] !== null): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-2.5">
                                            <i class="bi bi-link-45deg"></i> Khớp GN #<?= $tongChiDaKhop-- ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-2.5">
                                            Chưa đối soát
                                        </span>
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