<?php
session_start();
require_once "config.php";

//ktra kiem soat vien
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user["role"] !== "auditor") {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang xác nhận khoản đóng góp.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

$loi = "";
$thanhcong = "";

//duyet: xac nhan hoac tu choi dong gop
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";
    $donationId = filter_var($_POST["donation_id"] ?? null, FILTER_VALIDATE_INT);
    $rawTxId = trim($_POST["transaction_id"] ?? "");
    $transactionId = ($rawTxId !== "") ? filter_var($rawTxId, FILTER_VALIDATE_INT) : null;

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.";
    } elseif (!$donationId || $donationId < 1) {
        $loi = "Mã khoản đóng góp không hợp lệ.";
    } elseif ($rawTxId !== "" && (!$transactionId || $transactionId < 1)) {
        $loi = "Mã giao dịch ngân hàng được chọn không hợp lệ.";
    } elseif (!in_array($action, ["confirm", "reject"], true)) {
        $loi = "Hành động không hợp lệ.";
    } else {
        try {
            $conn->beginTransaction();

            //khoa bang ghi khoan dong gop dang cho
            $stmt = $conn->prepare(
                "SELECT d.id, d.amount, d.status, d.bank_transaction_id,
                        u.full_name AS donor_name,
                        c.title AS campaign_title
                 FROM donations d
                 JOIN users u ON d.donor_id = u.id
                 JOIN campaigns c ON d.campaign_id = c.id
                 WHERE d.id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$donationId]);
            $donation = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$donation || $donation["status"] !== "pending") {
                throw new Exception("Khoản đóng góp này không còn ở trạng thái chờ xác nhận.");
            }

            if ($action === "confirm") {
                $txCodeText = "";

                //neu chon gdich NH kem theo de doi chieu
                if ($transactionId !== null) {
                    $stmtTx = $conn->prepare(
                        "SELECT id, amount, transaction_type, transaction_code
                         FROM bank_transactions
                         WHERE id = ?
                         FOR UPDATE"
                    );
                    $stmtTx->execute([$transactionId]);
                    $tx = $stmtTx->fetch(PDO::FETCH_ASSOC);

                    if (!$tx || $tx["transaction_type"] !== "income") {
                        throw new Exception("Giao dịch ngân hàng không hợp lệ.");
                    }

                    if (bccomp((string)$donation["amount"], (string)$tx["amount"], 2) !== 0) {
                        throw new Exception("Số tiền đóng góp không khớp với giao dịch ngân hàng đã chọn.");
                    }

                    $stmtUsed = $conn->prepare(
                        "SELECT id FROM donations WHERE bank_transaction_id = ? LIMIT 1"
                    );
                    $stmtUsed->execute([$transactionId]);
                    if ($stmtUsed->fetch()) {
                        throw new Exception("Giao dịch ngân hàng này đã được gắn với một khoản đóng góp khác.");
                    }

                    $txCodeText = " (" . $tx["transaction_code"] . ")";
                }

                //cap nhat trang thai
                $stmtUpd = $conn->prepare(
                    "UPDATE donations
                     SET status = 'confirmed',
                         bank_transaction_id = ?
                     WHERE id = ? AND status = 'pending'"
                );
                $stmtUpd->execute([$transactionId, $donationId]);

                if ($stmtUpd->rowCount() !== 1) {
                    throw new Exception("Không thể cập nhật trạng thái khoản đóng góp.");
                }

                //ghi nhan khoan thu vao so cai
                $moTaSoCai = "Xác nhận đóng góp #" . $donationId . $txCodeText . " - " . $donation["donor_name"];
                $stmtLed = $conn->prepare(
                    "INSERT INTO financial_ledger
                     (bank_transaction_id, donation_id, entry_type, amount, description, recorded_by)
                     VALUES (?, ?, 'income', ?, ?, ?)"
                );
                $stmtLed->execute([
                    $transactionId,
                    $donationId,
                    $donation["amount"],
                    $moTaSoCai,
                    $userId
                ]);

                //luu nhat ky kiem toan
                $oldData = json_encode([
                    "status" => "pending",
                    "bank_transaction_id" => $donation["bank_transaction_id"]
                ], JSON_UNESCAPED_UNICODE);

                $newData = json_encode([
                    "status" => "confirmed",
                    "bank_transaction_id" => $transactionId
                ], JSON_UNESCAPED_UNICODE);

                $stmtLog = $conn->prepare(
                    "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data)
                     VALUES (?, 'confirm_donation', 'donations', ?, ?, ?)"
                );
                $stmtLog->execute([$userId, $donationId, $oldData, $newData]);

                $conn->commit();
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                header("Location: auditor_donations.php?msg=confirmed");
                exit;

            } elseif ($action === "reject") {
                //tu choi khoan dong gop k hop le
                $stmtRej = $conn->prepare(
                    "UPDATE donations
                     SET status = 'rejected'
                     WHERE id = ? AND status = 'pending'"
                );
                $stmtRej->execute([$donationId]);

                if ($stmtRej->rowCount() !== 1) {
                    throw new Exception("Không thể từ chối khoản đóng góp này.");
                }

                $stmtLog = $conn->prepare(
                    "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data)
                     VALUES (?, 'reject_donation', 'donations', ?, ?, ?)"
                );
                $stmtLog->execute([
                    $userId,
                    $donationId,
                    json_encode(["status" => "pending"], JSON_UNESCAPED_UNICODE),
                    json_encode(["status" => "rejected"], JSON_UNESCAPED_UNICODE)
                ]);

                $conn->commit();
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                header("Location: auditor_donations.php?msg=rejected");
                exit;
            }
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $loi = "Thao tác thất bại: " . $e->getMessage();
        }
    }
}

if (isset($_GET["msg"])) {
    if ($_GET["msg"] === "confirmed") {
        $thanhcong = "Đã xác thực khoản đóng góp và ghi nhận vào sổ cái tài chính!";
    } elseif ($_GET["msg"] === "rejected") {
        $thanhcong = "Đã từ chối khoản đóng góp không hợp lệ.";
    }
}

//lay ds khoan dong gop dang cho xac nhan
$sqlPending = "SELECT d.id, d.amount, d.donated_at,
                      u.full_name AS donor_name, u.email AS donor_email,
                      c.title AS campaign_title
               FROM donations d
               JOIN users u ON d.donor_id = u.id
               JOIN campaigns c ON d.campaign_id = c.id
               WHERE d.status = 'pending'
               ORDER BY d.donated_at ASC, d.id ASC";
$dsChoXacNhan = $conn->query($sqlPending)->fetchAll(PDO::FETCH_ASSOC);

//lay cac giao dich ngan hang tien vao chua gan voi khoan dong gop nao (de goi y doi chieu)
$sqlTx = "SELECT b.id, b.transaction_code, b.amount, b.transaction_date, b.description
          FROM bank_transactions b
          LEFT JOIN donations d ON d.bank_transaction_id = b.id
          WHERE b.transaction_type = 'income' AND d.id IS NULL
          ORDER BY b.transaction_date DESC, b.id DESC";
$dsGiaoDichChuaKhop = $conn->query($sqlTx)->fetchAll(PDO::FETCH_ASSOC);

//lay ls cac khoan dong gop da su ly gan day
$sqlHistory = "SELECT d.id, d.amount, d.status, d.donated_at,
                      u.full_name AS donor_name,
                      c.title AS campaign_title,
                      b.transaction_code
               FROM donations d
               JOIN users u ON d.donor_id = u.id
               JOIN campaigns c ON d.campaign_id = c.id
               LEFT JOIN bank_transactions b ON d.bank_transaction_id = b.id
               WHERE d.status IN ('confirmed', 'rejected')
               ORDER BY d.id DESC
               LIMIT 25";
$dsLichSu = $conn->query($sqlHistory)->fetchAll(PDO::FETCH_ASSOC);

$tongTienCho = array_sum(array_column($dsChoXacNhan, "amount"));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xác Nhận Khoản Đóng Góp - Quỹ Học Bổng Đồng Hành</title>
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
        .donation-card {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-left: 5px solid var(--lotus-primary);
            border-radius: 14px;
            padding: 20px 24px;
            transition: all 0.25s ease;
        }
        .donation-card:hover {
            background: #ffffff;
            border-color: var(--lotus-primary);
            box-shadow: 0 10px 25px rgba(24, 163, 194, 0.12);
        }
        .btn-confirm {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 8px 18px;
            border: none;
            border-radius: 6px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
            white-space: nowrap;
        }
        .btn-confirm:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .btn-reject {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 8px 16px;
            border: 1px solid #fca5a5;
            border-radius: 6px;
            background: #fef2f2;
            color: #dc2626;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .btn-reject:hover {
            background: #dc2626;
            color: #ffffff;
            border-color: #dc2626;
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
            .donation-card { padding: 16px; }
        }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1100px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-check2-circle me-2 text-warning"></i> XÁC NHẬN KHOẢN ĐÓNG GÓP
                </div>
                <p class="mb-0 text-white-50 small">Kiểm soát viên tài chính – Duyệt xác thực các giao dịch chuyển khoản từ mạnh thường quân</p>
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
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Danh sách đóng góp chờ xác thực</h4>
                <p class="text-muted small mb-0">Kiểm tra thông tin người gửi, đối chiếu mã giao dịch ngân hàng (nếu có) và phê duyệt ghi sổ</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <div class="stat-pill" style="background: #fffbeb; border-color: #fde68a; color: #b45309;">
                    <i class="bi bi-hourglass-split"></i>
                    <span>Đang chờ: <strong><?= count($dsChoXacNhan) ?></strong></span>
                </div>
                <div class="stat-pill">
                    <i class="bi bi-cash-stack"></i>
                    <span>Tổng giá trị chờ: <strong><?= tien($tongTienCho) ?></strong></span>
                </div>
            </div>
        </div>

        <?php if ($thanhcong !== ""): ?>
            <div class="alert alert-success d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div><?= hienThi($thanhcong) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= hienThi($loi) ?></div>
            </div>
        <?php endif; ?>

        <!--ds khoan dong gop dang cho duyet-->
        <?php if (empty($dsChoXacNhan)): ?>
            <div class="text-center py-5 mb-5 bg-light rounded-4 border border-dashed">
                <i class="bi bi-patch-check text-info" style="font-size: 44px;"></i>
                <h5 class="fw-bold mt-2 text-dark">Tất cả khoản đóng góp đã được xử lý</h5>
                <p class="text-muted small mb-0">Hiện không còn giao dịch chuyển khoản nào từ mạnh thường quân đang chờ xác thực.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3 mb-5">
                <?php foreach ($dsChoXacNhan as $dg): ?>
                    <?php
                        //tim cac gd NH co cung tien goi y
                        $goiYKhop = array_filter($dsGiaoDichChuaKhop, function ($tx) use ($dg) {
                            return bccomp((string)$tx["amount"], (string)$dg["amount"], 2) === 0;
                        });
                    ?>
                    <div class="donation-card">
                        <div class="row align-items-center g-3">
                            <div class="col-lg-6">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-3">
                                        Đóng góp #<?= (int)$dg["id"] ?>
                                    </span>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-3">
                                        <i class="bi bi-clock me-1"></i>Chờ xác thực
                                    </span>
                                    <span class="text-muted small">
                                        <?= hienThi($dg["donated_at"]) ?>
                                    </span>
                                </div>

                                <h5 class="fw-bold mb-1" style="color: var(--lotus-dark);">
                                    <?= hienThi($dg["donor_name"]) ?>
                                    <span class="text-success ms-2 fw-bold"><?= tien($dg["amount"]) ?></span>
                                </h5>

                                <div class="text-muted small">
                                    <i class="bi bi-envelope text-info me-1"></i><?= hienThi($dg["donor_email"]) ?>
                                    <span class="mx-2">•</span>
                                    <i class="bi bi-heart-fill text-danger me-1"></i>Chiến dịch: <strong><?= hienThi($dg["campaign_title"]) ?></strong>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <form method="POST" class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-lg-end gap-2">
                                    <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                                    <input type="hidden" name="donation_id" value="<?= (int)$dg["id"] ?>">

                                    <select name="transaction_id" class="form-select form-select-sm" style="max-width: 260px;" title="Chọn giao dịch ngân hàng khớp số tiền (tùy chọn)">
                                        <option value="">-- Xác nhận trực tiếp (không gắn mã NH) --</option>
                                        <?php if (!empty($goiYKhop)): ?>
                                            <optgroup label="Giao dịch ngân hàng khớp số tiền">
                                                <?php $first = true; foreach ($goiYKhop as $tx): ?>
                                                    <option value="<?= (int)$tx["id"] ?>" <?= $first ? "selected" : "" ?>>
                                                        [Khớp] <?= hienThi($tx["transaction_code"]) ?> - <?= tien($tx["amount"]) ?>
                                                    </option>
                                                <?php $first = false; endforeach; ?>
                                            </optgroup>
                                        <?php endif; ?>
                                    </select>

                                    <div class="d-flex gap-2">
                                        <button type="submit" name="action" value="confirm" class="btn-confirm"
                                                onclick="return confirm('Xác nhận khoản đóng góp #<?= (int)$dg['id'] ?> với số tiền <?= tien($dg['amount']) ?>?');">
                                            <i class="bi bi-check-lg"></i> Xác nhận
                                        </button>

                                        <button type="submit" name="action" value="reject" class="btn-reject"
                                                onclick="return confirm('Bạn chắc chắn muốn từ chối khoản đóng góp #<?= (int)$dg['id'] ?>?');">
                                            <i class="bi bi-x-lg"></i> Từ chối
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!--bang ls khoan dong gop da duyet/ tu choi-->
        <h5 class="fw-bold mb-3" style="color: var(--lotus-dark);">
            <i class="bi bi-clock-history me-2"></i>Lịch sử đóng góp đã xác thực gần đây (<?= count($dsLichSu) ?>)
        </h5>

        <div class="table-responsive table-custom">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Mã ĐG</th>
                        <th>Mạnh thường quân</th>
                        <th>Chiến dịch</th>
                        <th>Số tiền</th>
                        <th>Mã GD Ngân hàng</th>
                        <th>Trạng thái</th>
                        <th>Ngày gửi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsLichSu)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">Chưa có lịch sử xác thực đóng góp nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsLichSu as $ls): ?>
                            <?php $isConfirmed = $ls["status"] === "confirmed"; ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$ls["id"] ?></td>
                                <td class="fw-semibold text-dark"><?= hienThi($ls["donor_name"]) ?></td>
                                <td class="small text-muted"><?= hienThi($ls["campaign_title"]) ?></td>
                                <td class="fw-bold <?= $isConfirmed ? 'text-success' : 'text-muted' ?> text-nowrap">
                                    <?= tien($ls["amount"]) ?>
                                </td>
                                <td class="small">
                                    <?php if (!empty($ls["transaction_code"])): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-2.5">
                                            <?= hienThi($ls["transaction_code"]) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">Xác nhận trực tiếp</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isConfirmed): ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-2.5">
                                            <i class="bi bi-check-circle-fill me-1"></i>Đã xác nhận
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-2.5">
                                            <i class="bi bi-x-circle-fill me-1"></i>Đã từ chối
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted text-nowrap"><?= hienThi($ls["donated_at"]) ?></td>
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