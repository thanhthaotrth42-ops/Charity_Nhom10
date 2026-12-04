<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}
//ktra kiem toan
$userId = (int)$_SESSION["user_id"];
$stmt = $conn->prepare(
    "SELECT role FROM users WHERE id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user["role"] !== "auditor") {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang này.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function hienThi($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

$loi = "";
$thanhcong = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        http_response_code(403);
        exit("Yêu cầu không hợp lệ.");
    }

    $donationId = filter_var(
        $_POST["donation_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $transactionId = filter_var(
        $_POST["transaction_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$donationId || !$transactionId ||
        $donationId < 1 || $transactionId < 1) {
        $loi = "Vui lòng chọn khoản đóng góp và giao dịch hợp lệ.";
    } else {
        try {
            $conn->beginTransaction();

            $stmt = $conn->prepare(
                "SELECT id, amount, status, bank_transaction_id
                 FROM donations
                 WHERE id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$donationId]);
            $donation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$donation || $donation["status"] !== "pending"
                || $donation["bank_transaction_id"] !== null) {
                throw new Exception(
                    "Khoản đóng góp không còn ở trạng thái chờ."
                );
            }

            $stmt = $conn->prepare(
                "SELECT id, amount, transaction_type,
                        transaction_code, description
                 FROM bank_transactions
                 WHERE id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$transactionId]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$transaction ||
                $transaction["transaction_type"] !== "income") {
                throw new Exception(
                    "Giao dịch ngân hàng không hợp lệ."
                );
            }

            if (bccomp(
                (string)$donation["amount"],
                (string)$transaction["amount"],
                2
            ) !== 0) {
                throw new Exception(
                    "Số tiền đóng góp không khớp giao dịch ngân hàng."
                );
            }

            $stmt = $conn->prepare(
                "SELECT id FROM donations
                 WHERE bank_transaction_id = ?
                 LIMIT 1"
            );
            $stmt->execute([$transactionId]);

            if ($stmt->fetch()) {
                throw new Exception(
                    "Giao dịch này đã được sử dụng để đối soát."
                );
            }

            $stmt = $conn->prepare(
                "UPDATE donations
                 SET status = 'confirmed',
                     bank_transaction_id = ?
                 WHERE id = ?
                   AND status = 'pending'"
            );
            $stmt->execute([$transactionId, $donationId]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    "Không thể cập nhật khoản đóng góp."
                );
            }

            $stmt = $conn->prepare(
                "INSERT INTO financial_ledger
                 (bank_transaction_id, donation_id,
                  entry_type, amount, description, recorded_by)
                 VALUES (?, ?, 'income', ?, ?, ?)"
            );

            $stmt->execute([
                $transactionId,
                $donationId,
                $donation["amount"],
                "Đối soát đóng góp - " .
                    $transaction["transaction_code"],
                $userId
            ]);

            $oldData = json_encode([
                "status" => "pending",
                "bank_transaction_id" => null
            ], JSON_UNESCAPED_UNICODE);

            $newData = json_encode([
                "status" => "confirmed",
                "bank_transaction_id" => $transactionId
            ], JSON_UNESCAPED_UNICODE);

            $stmt = $conn->prepare(
                "INSERT INTO audit_logs
                 (user_id, action, table_name,
                  record_id, old_data, new_data)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->execute([
                $userId,
                "confirm_donation",
                "donations",
                $donationId,
                $oldData,
                $newData
            ]);

            $conn->commit();

            header(
                "Location: auditor_reconcile.php?success=1"
            );
            exit;

        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $loi = "Đối soát thất bại: " . $e->getMessage();
        }
    }
}

if (isset($_GET["success"]) && $_GET["success"] === "1") {
    $thanhcong = "Đối soát và xác nhận đóng góp thành công!";
}

$stmt = $conn->query(
    "SELECT d.id, d.amount, d.donated_at,
            u.full_name AS donor_name,
            c.title AS campaign_title
     FROM donations d
     JOIN users u ON d.donor_id = u.id
     JOIN campaigns c ON d.campaign_id = c.id
     WHERE d.status = 'pending'
       AND d.bank_transaction_id IS NULL
     ORDER BY d.donated_at ASC, d.id ASC"
);
$donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->query(
    "SELECT b.id, b.transaction_code,
            b.amount, b.transaction_date,
            b.description
     FROM bank_transactions b
     LEFT JOIN donations d
       ON d.bank_transaction_id = b.id
     WHERE b.transaction_type = 'income'
       AND d.id IS NULL
     ORDER BY b.transaction_date DESC, b.id DESC"
);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đối Soát Đóng Góp - Quỹ Học Bổng Đồng Hành</title>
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
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 13.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .reconcile-box {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-radius: 16px;
            padding: 24px;
        }
        .form-label {
            font-weight: 600;
            color: #334155;
            font-size: 14.5px;
            margin-bottom: 8px;
        }
        .form-select {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 14.5px;
            transition: all 0.2s ease;
        }
        .form-select:focus {
            border-color: var(--lotus-primary);
            box-shadow: 0 0 0 0.22rem rgba(24, 163, 194, 0.2);
        }
        .btn-reconcile {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 15px;
            font-weight: 600;
            padding: 12px 26px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(24, 163, 194, 0.28);
            transition: all 0.25s ease;
        }
        .btn-reconcile:hover:not(:disabled) {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 7px 20px rgba(46, 83, 157, 0.35);
            transform: translateY(-1px);
        }
        .btn-reconcile:active:not(:disabled) {
            transform: translateY(2px);
        }
        .btn-reconcile:disabled {
            background: #94a3b8;
            box-shadow: none;
            cursor: not-allowed;
            opacity: 0.75;
        }
        .note-box {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-left: 4px solid var(--lotus-primary);
            border-radius: 12px;
            padding: 13px 16px;
            font-size: 14px;
            color: #334155;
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
            padding: 11px 14px;
            font-size: 13px;
            text-transform: uppercase;
        }
        .table-custom tbody td {
            padding: 11px 14px;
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
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .button-back:hover .button-back__text { color: transparent; }
        .button-back:hover .button-back__icon {
            width: 193px;
            transform: translateX(0);
        }
        .button-back:active {
            transform: translateY(2px);
            box-shadow: 0 2px 6px rgba(24, 163, 194, 0.3);
        }

        @media (max-width: 600px) {
            .content-card { padding: 20px; }
            .reconcile-box { padding: 18px; }
        }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1100px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-check2-all me-2 text-warning"></i> ĐỐI SOÁT GIAO DỊCH ĐÓNG GÓP
                </div>
                <p class="mb-0 text-white-50 small">Kiểm soát viên tài chính – Quỹ Học Bổng Đồng Hành</p>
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
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Xác nhận khoản đóng góp</h4>
                <p class="text-muted small mb-0">Đối chiếu khoản đóng góp chờ xác nhận với sao kê giao dịch ngân hàng tương ứng</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <div class="stat-pill" style="background: #fffbeb; border-color: #fde68a; color: #b45309;">
                    <i class="bi bi-hourglass-split"></i>
                    <span>Đóng góp chờ: <strong><?= count($donations) ?></strong></span>
                </div>
                <div class="stat-pill">
                    <i class="bi bi-bank"></i>
                    <span>Sao kê chưa khớp: <strong><?= count($transactions) ?></strong></span>
                </div>
            </div>
        </div>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= hienThi($loi) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($thanhcong !== ""): ?>
            <div class="alert alert-success d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div><?= hienThi($thanhcong) ?></div>
            </div>
        <?php endif; ?>

        <div class="note-box d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-info-circle-fill fs-5 text-info"></i>
            <div>Chỉ sử dụng dữ liệu giao dịch mô phỏng để kiểm thử chức năng đối soát trong đồ án. Hệ thống yêu cầu số tiền của hai bên phải khớp chính xác tuyệt đối.</div>
        </div>

        <!--chon doi soat-->
        <div class="reconcile-box mb-5">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">
                            <span class="badge bg-info text-white rounded-circle me-1">1</span>
                            Chọn khoản đóng góp đang chờ
                        </label>
                        <select name="donation_id" class="form-select" required>
                            <option value="">-- Chọn khoản đóng góp --</option>
                            <?php foreach ($donations as $d): ?>
                                <option value="<?= (int)$d["id"] ?>">
                                    #<?= (int)$d["id"] ?> -
                                    <?= hienThi($d["donor_name"]) ?> -
                                    <?= tien($d["amount"]) ?> -
                                    <?= hienThi($d["campaign_title"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">
                            <span class="badge bg-info text-white rounded-circle me-1">2</span>
                            Chọn giao dịch ngân hàng để đối chiếu
                        </label>
                        <select name="transaction_id" class="form-select" required>
                            <option value="">-- Chọn giao dịch --</option>
                            <?php foreach ($transactions as $t): ?>
                                <option value="<?= (int)$t["id"] ?>">
                                    <?= hienThi($t["transaction_code"]) ?> -
                                    <?= tien($t["amount"]) ?> -
                                    <?= hienThi($t["transaction_date"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn-reconcile"
                    <?= empty($donations) || empty($transactions) ? "disabled" : "" ?>>
                    <i class="bi bi-patch-check-fill"></i> Đối soát và xác nhận
                </button>
            </form>
        </div>

        <!--bang dl tham chieu nhanh-->
        <div class="row g-4">
            <div class="col-lg-6">
                <h6 class="fw-bold mb-3" style="color: var(--lotus-dark);">
                    <i class="bi bi-heart-pulse me-1 text-info"></i> Khoản đóng góp đang chờ (<?= count($donations) ?>)
                </h6>
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Mạnh thường quân</th>
                                <th>Số tiền</th>
                                <th>Chiến dịch</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($donations)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted small">Không có khoản đóng góp nào đang chờ.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($donations as $d): ?>
                                    <tr>
                                        <td class="fw-bold text-muted">#<?= (int)$d["id"] ?></td>
                                        <td class="fw-semibold text-dark"><?= hienThi($d["donor_name"]) ?></td>
                                        <td class="fw-bold text-success text-nowrap"><?= tien($d["amount"]) ?></td>
                                        <td class="small text-muted"><?= hienThi($d["campaign_title"]) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col-lg-6">
                <h6 class="fw-bold mb-3" style="color: var(--lotus-dark);">
                    <i class="bi bi-bank2 me-1 text-info"></i> Giao dịch ngân hàng chưa đối soát (<?= count($transactions) ?>)
                </h6>
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Mã GD</th>
                                <th>Số tiền</th>
                                <th>Ngày GD</th>
                                <th>Nội dung</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-3 text-muted small">Không có giao dịch nào chưa đối soát.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $t): ?>
                                    <tr>
                                        <td class="fw-bold text-primary text-nowrap"><?= hienThi($t["transaction_code"]) ?></td>
                                        <td class="fw-bold text-success text-nowrap"><?= tien($t["amount"]) ?></td>
                                        <td class="small text-muted text-nowrap"><?= hienThi($t["transaction_date"]) ?></td>
                                        <td class="small text-muted"><?= hienThi($t["description"]) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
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