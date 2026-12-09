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

$stmtUser = $conn->prepare("SELECT role, full_name FROM users WHERE id = ? LIMIT 1");
$stmtUser->execute([$_SESSION["user_id"]]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: logout.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$DEFAULT_BANK_ID      = "VCB";
$DEFAULT_ACCOUNT_NO   = "0123456789999";
$DEFAULT_ACCOUNT_NAME = "QUY HOC BONG DONG HANH";

$BANK_ID      = $DEFAULT_BANK_ID;
$ACCOUNT_NO   = $DEFAULT_ACCOUNT_NO;
$ACCOUNT_NAME = $DEFAULT_ACCOUNT_NAME;

$tenNguoiDung = $user["full_name"] ?? ($_SESSION["full_name"] ?? "Tài khoản");

$campaign_id = filter_var(
    $_GET["id"] ?? $_GET["campaign_id"] ?? $_POST["campaign_id"] ?? null,
    FILTER_VALIDATE_INT
);
$campaign_id = ($campaign_id && $campaign_id > 0) ? (int)$campaign_id : 0;

$loi = "";
$sotien = "";
$qr_url = "";
$donation_info = null;

$campaigns = [];
try {
    $campaigns = $conn->query("
        SELECT id, title, target_amount, bank_name, bank_account, account_holder,
               COALESCE((SELECT SUM(d.amount) FROM donations d WHERE d.campaign_id = campaigns.id AND d.status = 'confirmed'), 0) AS raised_amount
        FROM campaigns
        WHERE status IN ('approved', 'active', 'open')
        ORDER BY id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $loi = "Không thể tải danh sách chiến dịch: " . $e->getMessage();
}

$chiendichHienTai = null;
foreach ($campaigns as $c) {
    if ((int)$c["id"] === $campaign_id) {
        $chiendichHienTai = $c;
        break;
    }
}

if ($chiendichHienTai) {
    $BANK_ID      = !empty($chiendichHienTai["bank_name"]) ? $chiendichHienTai["bank_name"] : $DEFAULT_BANK_ID;
    $ACCOUNT_NO   = !empty($chiendichHienTai["bank_account"]) ? $chiendichHienTai["bank_account"] : $DEFAULT_ACCOUNT_NO;
    $ACCOUNT_NAME = !empty($chiendichHienTai["account_holder"]) ? $chiendichHienTai["account_holder"] : $DEFAULT_ACCOUNT_NAME;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $selected_campaign = filter_var($_POST["campaign_id"] ?? null, FILTER_VALIDATE_INT);
    $sotien = trim($_POST["sotien"] ?? $_POST["amount"] ?? "");

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ. Vui lòng thử lại.";
    } elseif (!$selected_campaign || $selected_campaign <= 0) {
        $loi = "Vui lòng chọn chiến dịch muốn đóng góp.";
    } elseif (!preg_match('/^[0-9]+$/', $sotien) || (float)$sotien < 10000 || (float)$sotien > 9999999999999) {
        $loi = "Số tiền đóng góp tối thiểu là 10.000 VNĐ.";
    } else {
        $stmtCheck = $conn->prepare("
            SELECT id, title, target_amount, bank_name, bank_account, account_holder
            FROM campaigns 
            WHERE id = ? AND status IN ('approved', 'active', 'open') LIMIT 1
        ");
        $stmtCheck->execute([$selected_campaign]);
        $validCampaign = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$validCampaign) {
            $loi = "Chiến dịch không tồn tại hoặc đã ngừng tiếp nhận đóng góp.";
        } else {
            try {
                $BANK_ID      = !empty($validCampaign["bank_name"]) ? $validCampaign["bank_name"] : $DEFAULT_BANK_ID;
                $ACCOUNT_NO   = !empty($validCampaign["bank_account"]) ? $validCampaign["bank_account"] : $DEFAULT_ACCOUNT_NO;
                $ACCOUNT_NAME = !empty($validCampaign["account_holder"]) ? $validCampaign["account_holder"] : $DEFAULT_ACCOUNT_NAME;

                $sql = "INSERT INTO donations (donor_id, campaign_id, amount, payment_method, status)
                        VALUES (?, ?, ?, 'Chuyen khoan QR', 'pending')";
                $stmtIns = $conn->prepare($sql);
                $stmtIns->execute([$_SESSION["user_id"], $selected_campaign, $sotien]);
                $donation_id = $conn->lastInsertId();

                $transfer_content = "QHB CD" . $validCampaign["id"] . " DONATION " . $donation_id;

                $qr_url = sprintf(
                    "https://img.vietqr.io/image/%s-%s-compact2.png?amount=%s&addInfo=%s&accountName=%s",
                    urlencode($BANK_ID),
                    urlencode($ACCOUNT_NO),
                    urlencode($sotien),
                    urlencode($transfer_content),
                    urlencode($ACCOUNT_NAME)
                );

                $donation_info = [
                    "id"      => $donation_id,
                    "amount"  => (float)$sotien,
                    "content" => $transfer_content
                ];

                $campaign_id = (int)$selected_campaign;
                $chiendichHienTai = $validCampaign;
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $loi = "Không thể ghi nhận đóng góp. Vui lòng thử lại.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đóng Góp Học Bổng Qua QR - Quỹ Học Bổng Đồng Hành</title>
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
        .sub-box {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-radius: 16px;
            overflow: hidden;
            height: 100%;
        }
        .sub-box-header {
            background: #164d7a;
            color: #ffffff;
            font-weight: 600;
            font-size: 15px;
            padding: 14px 20px;
        }
        .btn-lotus {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 11px 20px;
            font-size: 14.5px;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-lotus:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            transform: translateY(-1px);
        }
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
    <div class="container" style="max-width: 1000px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-qr-code-scan me-2 text-warning"></i> ĐÓNG GÓP HỌC BỔNG QUA MÃ QR
                </div>
                <p class="mb-0 text-white-50 small">Hệ thống khởi tạo mã VietQR động tự động gắn mã đối soát sao kê ngân hàng minh bạch</p>
            </div>
            <a href="dashboard.php" class="btn-dashboard-top">
                <i class="bi bi-grid-1x2"></i> Bảng điều khiển
            </a>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1000px;">
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Khởi tạo phiếu đóng góp trực tuyến</h4>
                <p class="text-muted small mb-0">Nhà hảo tâm: <strong class="text-dark"><?= hienThi($tenNguoiDung) ?></strong></p>
            </div>
            <a href="my_donations.php" class="btn btn-outline-info btn-sm rounded-pill px-3 fw-semibold text-dark">
                <i class="bi bi-clock-history me-1"></i> Lịch sử đóng góp của tôi
            </a>
        </div>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 small mb-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= hienThi($loi) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="sub-box">
                    <div class="sub-box-header">
                        <i class="bi bi-1-circle-fill me-2 text-warning"></i>Nhập Thông Tin Đóng Góp
                    </div>
                    <div class="p-4">
                        <?php if ($chiendichHienTai): ?>
                            <div class="p-3 rounded-3 mb-3 bg-white" style="border: 1px solid #b8eef7;">
                                <div class="small text-muted">Chiến dịch đang chọn:</div>
                                <div class="fw-bold" style="color: var(--lotus-navy);"><?= hienThi($chiendichHienTai["title"]) ?></div>
                                <div class="small text-success fw-semibold mt-1">
                                    Mục tiêu: <?= tien($chiendichHienTai["target_amount"]) ?>
                                </div>
                                <div class="small text-muted mt-1 pt-1 border-top">
                                    TK tiếp nhận: <strong><?= hienThi($BANK_ID) ?></strong> – <code><?= hienThi($ACCOUNT_NO) ?></code>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="donate.php<?= $campaign_id > 0 ? '?id=' . $campaign_id : '' ?>">
                            <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">

                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Chọn chiến dịch ủng hộ <span class="text-danger">*</span></label>
                                <select name="campaign_id" class="form-select" required>
                                    <option value="">-- Chọn chiến dịch --</option>
                                    <?php foreach ($campaigns as $c): ?>
                                        <option value="<?= (int)$c["id"] ?>" <?= ($campaign_id === (int)$c["id"]) ? "selected" : "" ?>>
                                            <?= hienThi($c["title"]) ?> (<?= hienThi($c["bank_name"] ?: "VCB") ?> - <?= hienThi($c["bank_account"] ?: $DEFAULT_ACCOUNT_NO) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold small">Số tiền muốn đóng góp (VNĐ) <span class="text-danger">*</span></label>
                                <input type="number" name="sotien" id="amountInput" class="form-control form-control-lg fw-bold text-primary"
                                       min="10000" step="1000" placeholder="VD: 100000"
                                       value="<?= hienThi($sotien) ?>" required>
                                <div class="mt-2 d-flex gap-2 flex-wrap">
                                    <button type="button" class="btn btn-outline-info btn-sm fw-semibold text-dark bg-white" onclick="document.getElementById('amountInput').value=50000">50.000đ</button>
                                    <button type="button" class="btn btn-outline-info btn-sm fw-semibold text-dark bg-white" onclick="document.getElementById('amountInput').value=100000">100.000đ</button>
                                    <button type="button" class="btn btn-outline-info btn-sm fw-semibold text-dark bg-white" onclick="document.getElementById('amountInput').value=200000">200.000đ</button>
                                    <button type="button" class="btn btn-outline-info btn-sm fw-semibold text-dark bg-white" onclick="document.getElementById('amountInput').value=500000">500.000đ</button>
                                </div>
                            </div>

                            <button type="submit" class="btn-lotus w-100">
                                <i class="bi bi-qr-code"></i> Tạo Mã QR Chuyển Khoản
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="sub-box d-flex flex-column">
                    <div class="sub-box-header">
                        <i class="bi bi-2-circle-fill me-2 text-warning"></i>Quét Mã QR Để Chuyển Khoản
                    </div>
                    <div class="p-4 text-center flex-grow-1 d-flex flex-column justify-content-center">
                        <?php if ($qr_url): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-1 mx-auto mb-2">
                                Đã tạo phiếu đóng góp #<?= (int)$donation_info["id"] ?> (Chờ đối soát)
                            </span>
                            <p class="text-muted small mb-2">Mở ứng dụng Ngân hàng bất kỳ và quét mã VietQR bên dưới</p>

                            <img src="<?= hienThi($qr_url) ?>" alt="Mã QR Chuyển Khoản" class="img-fluid mx-auto mb-3 border rounded-3 p-2 bg-white shadow-sm" style="max-width: 245px;">

                            <div class="alert alert-info text-start small mb-3 border-info bg-white">
                                <div class="mb-1"><strong>Ngân hàng:</strong> <?= hienThi($BANK_ID) ?> – STK: <code><?= hienThi($ACCOUNT_NO) ?></code></div>
                                <div class="mb-1"><strong>Chủ TK:</strong> <?= hienThi($ACCOUNT_NAME) ?></div>
                                <div class="mb-1"><strong>Số tiền:</strong> <span class="text-danger fw-bold"><?= tien($donation_info["amount"]) ?></span></div>
                                <div><strong>Nội dung CK (Bắt buộc):</strong> <code class="fs-6 text-primary fw-bold"><?= hienThi($donation_info["content"]) ?></code></div>
                            </div>

                            <a href="my_donations.php" class="btn-lotus w-100">
                                <i class="bi bi-check2-circle"></i> Tôi Đã Chuyển Khoản (Xem Lịch Sử)
                            </a>
                        <?php else: ?>
                            <div class="text-muted py-5">
                                <i class="bi bi-qr-code text-info display-3 d-block mb-3"></i>
                                <h6 class="fw-bold" style="color: var(--lotus-navy);">Mã QR sẽ hiển thị tại đây</h6>
                                <p class="small mb-0">Vui lòng chọn chiến dịch và nhập số tiền ở cột bên trái để hệ thống tạo mã QR tự động.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
            <a class="button-back" href="dashboard.php">
                <span class="button-back__text">Quay về trang quản lý</span>
                <span class="button-back__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" viewBox="0 0 24 24" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" stroke="currentColor" height="24" fill="none" class="svg">
                        <line y2="12" y1="12" x2="5" x1="19"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </span>
            </a>

            <a href="campaigns.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-megaphone me-1"></i> Xem danh sách chiến dịch
            </a>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>