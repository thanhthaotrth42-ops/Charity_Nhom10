<?php
session_start();
require_once "config.php";

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

// Kiểm tra quyền Auditor hoặc Admin
if (!isset($_SESSION["user_id"]) || !in_array($_SESSION["role"] ?? "", ["auditor", "admin"], true)) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$tenNguoiDung = $_SESSION["full_name"] ?? "Tài khoản";
$mapRole = [
    "admin"        => "Quản trị viên",
    "auditor"      => "Kiểm soát viên",
    "organization" => "Tổ chức từ thiện",
    "student"      => "Sinh viên",
    "donor"        => "Mạnh thường quân"
];
$tenVaiTro = $mapRole[strtolower($_SESSION["role"] ?? "")] ?? "Thành viên";

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang.";
    } else {
        // 1. Nhập sao kê ngân hàng mới
        if (isset($_POST["add_statement"])) {
            $transaction_code = trim($_POST["transaction_code"] ?? "");
            $transaction_date = $_POST["transaction_date"] ?? "";
            $amount = (float)($_POST["amount"] ?? 0);
            $description = trim($_POST["description"] ?? "");
            $bank_account = trim($_POST["bank_account"] ?? "");
            $transaction_type = $_POST["transaction_type"] ?? "income";

            try {
                $stmt = $conn->prepare("
                    INSERT INTO bank_transactions (transaction_code, transaction_date, amount, description, bank_account, transaction_type) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$transaction_code, $transaction_date, $amount, $description, $bank_account, $transaction_type]);
                $message = "Đã thêm giao dịch sao kê '$transaction_code' thành công!";
            } catch (Throwable $e) {
                $error = "Lỗi thêm sao kê (Mã giao dịch có thể đã tồn tại): " . $e->getMessage();
            }
        }

        // 2. Xác nhận & Đối soát khoản THU (donations)
        if (isset($_POST["reconcile"])) {
            $bank_transaction_id = !empty($_POST["bank_transaction_id"]) ? (int)$_POST["bank_transaction_id"] : null;
            $donation_id = (int)($_POST["donation_id"] ?? 0);

            try {
                $conn->beginTransaction();

                $stmtDon = $conn->prepare("
                    SELECT * FROM donations 
                    WHERE id = ? AND (status = 'pending' OR (status = 'confirmed' AND bank_transaction_id IS NULL)) 
                    FOR UPDATE
                ");
                $stmtDon->execute([$donation_id]);
                $donation = $stmtDon->fetch(PDO::FETCH_ASSOC);

                if (!$donation) {
                    throw new Exception("Khoản quyên góp không tồn tại hoặc đã được gắn mã đối soát trước đó.");
                }

                $txCodeUsed = "";

                if ($bank_transaction_id !== null) {
                    $stmtBank = $conn->prepare("
                        SELECT bt.* FROM bank_transactions bt
                        LEFT JOIN donations d ON bt.id = d.bank_transaction_id
                        WHERE bt.id = ? AND bt.transaction_type = 'income' AND d.id IS NULL FOR UPDATE
                    ");
                    $stmtBank->execute([$bank_transaction_id]);
                    $bankTx = $stmtBank->fetch(PDO::FETCH_ASSOC);

                    if (!$bankTx) {
                        throw new Exception("Giao dịch sao kê không hợp lệ hoặc đã được dùng để đối soát.");
                    }

                    if ((float)$donation["amount"] !== (float)$bankTx["amount"]) {
                        throw new Exception("Số tiền không khớp: Sao kê (" . tien($bankTx["amount"]) . ") ≠ Quyên góp (" . tien($donation["amount"]) . ").");
                    }

                    $txCodeUsed = $bankTx["transaction_code"];
                } else {
                    $txCodeUsed = "CK-" . date("Ymd") . "-" . str_pad((string)$donation_id, 3, "0", STR_PAD_LEFT);
                    $autoDesc   = "QHB DONATION " . $donation_id;
                    $txDate     = !empty($donation["donated_at"]) ? $donation["donated_at"] : date("Y-m-d H:i:s");

                    $insBank = $conn->prepare("
                        INSERT INTO bank_transactions (transaction_code, transaction_date, amount, description, bank_account, transaction_type)
                        VALUES (?, ?, ?, ?, '0123 456 789 999', 'income')
                    ");
                    $insBank->execute([$txCodeUsed, $txDate, $donation["amount"], $autoDesc]);
                    $bank_transaction_id = (int)$conn->lastInsertId();
                }

                $wasPending = ($donation["status"] === "pending");

                $updDon = $conn->prepare("UPDATE donations SET status = 'confirmed', bank_transaction_id = ? WHERE id = ?");
                $updDon->execute([$bank_transaction_id, $donation_id]);

                if ($wasPending) {
                    $ledgerDesc = "Xác nhận đóng góp #" . $donation_id . " - Mã GD: " . $txCodeUsed;
                    $insLedger = $conn->prepare("
                        INSERT INTO financial_ledger (bank_transaction_id, donation_id, entry_type, amount, description, recorded_by) 
                        VALUES (?, ?, 'income', ?, ?, ?)
                    ");
                    $insLedger->execute([$bank_transaction_id, $donation_id, $donation["amount"], $ledgerDesc, $_SESSION["user_id"]]);
                } else {
                    $updLedger = $conn->prepare("UPDATE financial_ledger SET bank_transaction_id = ? WHERE donation_id = ? AND bank_transaction_id IS NULL");
                    $updLedger->execute([$bank_transaction_id, $donation_id]);
                }

                $insAudit = $conn->prepare("
                    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data) 
                    VALUES (?, 'reconcile_donation', 'donations', ?, ?, ?)
                ");
                $insAudit->execute([
                    $_SESSION["user_id"],
                    $donation_id,
                    json_encode(["status" => $donation["status"], "bank_transaction_id" => null], JSON_UNESCAPED_UNICODE),
                    json_encode(["status" => "confirmed", "bank_transaction_id" => $bank_transaction_id, "transaction_code" => $txCodeUsed], JSON_UNESCAPED_UNICODE)
                ]);

                $conn->commit();
                $message = "Đối soát thành công khoản thu #$donation_id với mã giao dịch [$txCodeUsed]!";
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = "Thao tác thất bại: " . $e->getMessage();
            }
        }

        // 3. Đối soát khoản CHI (expense) ngay từ bảng Sao kê chưa đối soát
        if (isset($_POST["reconcile_expense"])) {
            $bank_transaction_id = (int)($_POST["bank_transaction_id"] ?? 0);
            $ledger_id = !empty($_POST["ledger_id"]) ? (int)$_POST["ledger_id"] : null;

            try {
                $conn->beginTransaction();

                $stmtBank = $conn->prepare("
                    SELECT bt.* FROM bank_transactions bt
                    LEFT JOIN financial_ledger fl ON bt.id = fl.bank_transaction_id
                    WHERE bt.id = ? AND bt.transaction_type = 'expense' AND fl.id IS NULL FOR UPDATE
                ");
                $stmtBank->execute([$bank_transaction_id]);
                $bankTx = $stmtBank->fetch(PDO::FETCH_ASSOC);

                if (!$bankTx) {
                    throw new Exception("Giao dịch chi không tồn tại hoặc đã được đối soát.");
                }

                if ($ledger_id !== null) {
                    $stmtLed = $conn->prepare("
                        SELECT * FROM financial_ledger 
                        WHERE id = ? AND entry_type = 'expense' AND bank_transaction_id IS NULL FOR UPDATE
                    ");
                    $stmtLed->execute([$ledger_id]);
                    $ledgerRow = $stmtLed->fetch(PDO::FETCH_ASSOC);

                    if (!$ledgerRow) {
                        throw new Exception("Khoản chi trong sổ cái không hợp lệ hoặc đã gắn sao kê.");
                    }

                    if ((float)$ledgerRow["amount"] !== (float)$bankTx["amount"]) {
                        throw new Exception("Số tiền không khớp: Sao kê (" . tien($bankTx["amount"]) . ") ≠ Sổ cái (" . tien($ledgerRow["amount"]) . ").");
                    }

                    $updLed = $conn->prepare("UPDATE financial_ledger SET bank_transaction_id = ? WHERE id = ?");
                    $updLed->execute([$bank_transaction_id, $ledger_id]);
                } else {
                    // Nếu chưa có dòng chi sẵn trong sổ cái thì ghi nhận mới vào sổ cái
                    $insLed = $conn->prepare("
                        INSERT INTO financial_ledger (bank_transaction_id, entry_type, amount, description, recorded_by)
                        VALUES (?, 'expense', ?, ?, ?)
                    ");
                    $insLed->execute([$bank_transaction_id, $bankTx["amount"], $bankTx["description"], $_SESSION["user_id"]]);
                }

                $insAudit = $conn->prepare("
                    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data) 
                    VALUES (?, 'reconcile_expense', 'bank_transactions', ?, ?, ?)
                ");
                $insAudit->execute([
                    $_SESSION["user_id"],
                    $bank_transaction_id,
                    json_encode(["reconciled" => false], JSON_UNESCAPED_UNICODE),
                    json_encode(["reconciled" => true, "transaction_code" => $bankTx["transaction_code"]], JSON_UNESCAPED_UNICODE)
                ]);

                $conn->commit();
                $message = "Đã đối soát thành công giao dịch chi [" . $bankTx["transaction_code"] . "]!";
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = "Thao tác thất bại: " . $e->getMessage();
            }
        }

        // 4. Từ chối khoản đóng góp
        if (isset($_POST["reject"])) {
            $donation_id = (int)($_POST["donation_id"] ?? 0);
            try {
                $conn->beginTransaction();

                $stmtDon = $conn->prepare("SELECT * FROM donations WHERE id = ? AND status = 'pending' FOR UPDATE");
                $stmtDon->execute([$donation_id]);
                $donation = $stmtDon->fetch(PDO::FETCH_ASSOC);

                if (!$donation) {
                    throw new Exception("Khoản quyên góp không tồn tại hoặc đã được xử lý.");
                }

                $updDon = $conn->prepare("UPDATE donations SET status = 'rejected' WHERE id = ?");
                $updDon->execute([$donation_id]);

                $insAudit = $conn->prepare("
                    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data) 
                    VALUES (?, 'reject_donation', 'donations', ?, ?, ?)
                ");
                $insAudit->execute([
                    $_SESSION["user_id"],
                    $donation_id,
                    json_encode(["status" => "pending"], JSON_UNESCAPED_UNICODE),
                    json_encode(["status" => "rejected"], JSON_UNESCAPED_UNICODE)
                ]);

                $conn->commit();
                $message = "Đã từ chối khoản quyên góp #$donation_id.";
            } catch (Throwable $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = "Thao tác thất bại: " . $e->getMessage();
            }
        }
    }
}

$unmatchedBank = [];
$pendingDonations = [];
$unlinkedConfirmedDonations = [];
$unlinkedExpenseLedger = [];
$confirmedDonations = [];

try {
    // Lấy TẤT CẢ sao kê chưa đối soát (cả Thu chưa khớp donations lẫn Chi chưa khớp financial_ledger)
    $unmatchedBank = $conn->query("
        SELECT bt.* FROM bank_transactions bt
        LEFT JOIN donations d ON bt.id = d.bank_transaction_id
        LEFT JOIN financial_ledger fl ON bt.id = fl.bank_transaction_id
        WHERE (bt.transaction_type = 'income' AND d.id IS NULL)
           OR (bt.transaction_type = 'expense' AND fl.id IS NULL)
        ORDER BY bt.transaction_date DESC, bt.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $pendingDonations = $conn->query("
        SELECT d.*, u.full_name AS donor_name, u.email AS donor_email, c.title AS campaign_title 
        FROM donations d 
        JOIN users u ON d.donor_id = u.id 
        JOIN campaigns c ON d.campaign_id = c.id 
        WHERE d.status = 'pending' 
        ORDER BY d.donated_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $unlinkedConfirmedDonations = $conn->query("
        SELECT d.*, u.full_name AS donor_name, c.title AS campaign_title
        FROM donations d
        JOIN users u ON d.donor_id = u.id
        JOIN campaigns c ON d.campaign_id = c.id
        WHERE d.status = 'confirmed' AND d.bank_transaction_id IS NULL
        ORDER BY d.id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Các khoản chi trong sổ cái chưa gắn sao kê ngân hàng
    $unlinkedExpenseLedger = $conn->query("
        SELECT * FROM financial_ledger
        WHERE entry_type = 'expense' AND bank_transaction_id IS NULL
        ORDER BY id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $confirmedDonations = $conn->query("
        SELECT d.*, u.full_name AS donor_name, c.title AS campaign_title, bt.transaction_code
        FROM donations d
        JOIN users u ON d.donor_id = u.id
        JOIN campaigns c ON d.campaign_id = c.id
        LEFT JOIN bank_transactions bt ON d.bank_transaction_id = bt.id
        WHERE d.status = 'confirmed'
        ORDER BY d.donated_at DESC, d.id DESC
        LIMIT 15
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $error = "Lỗi tải dữ liệu đối soát: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đối Soát & Xác Nhận Đóng Góp - Quỹ Học Bổng Đồng Hành</title>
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
        .role-pill {
            background: #e4f9fc;
            border: 1px solid #b8eef7;
            color: #0e8288;
            padding: 7px 16px;
            border-radius: 50px;
            font-size: 13.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }
        .sub-box {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-radius: 16px;
            overflow: hidden;
        }
        .sub-box-header {
            background: #164d7a;
            color: #ffffff;
            font-weight: 600;
            font-size: 15px;
            padding: 13px 20px;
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
            padding: 12px 14px;
            font-size: 12.5px;
            text-transform: uppercase;
            vertical-align: middle;
        }
        .table-custom tbody td {
            padding: 12px 14px;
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
            justify-content: center;
            gap: 6px;
        }
        .btn-lotus:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            transform: translateY(-1px);
        }
        .tx-badge {
            background: #e0f2fe;
            color: #0369a1;
            border: 1px solid #bae6fd;
            padding: 3px 10px;
            border-radius: 50px;
            font-family: monospace;
            font-weight: 600;
            font-size: 12.5px;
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
    <div class="container" style="max-width: 1280px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-journal-check me-2 text-warning"></i> ĐỐI SOÁT & XÁC NHẬN ĐÓNG GÓP
                </div>
                <p class="mb-0 text-white-50 small">Nhập sao kê ngân hàng, đối soát khoản thu/chi và tự động cấp mã giao dịch ghi sổ cái</p>
            </div>
            <a href="dashboard.php" class="btn-dashboard-top">
                <i class="bi bi-grid-1x2"></i> Bảng điều khiển
            </a>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1280px;">
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Nghiệp vụ đối soát sao kê & sổ cái</h4>
                <p class="text-muted small mb-0">Cán bộ thực hiện: <strong class="text-dark"><?= hienThi($tenNguoiDung) ?></strong></p>
            </div>
            <div class="role-pill">
                <i class="bi bi-person-badge-fill"></i>
                <span>Vai trò: <?= hienThi($tenVaiTro) ?></span>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show rounded-3 small mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= hienThi($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 small mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= hienThi($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- 1. Form nhập sao kê ngân hàng -->
        <div class="sub-box mb-4">
            <div class="sub-box-header">
                <i class="bi bi-bank me-2 text-warning"></i>Nhập Sao Kê Ngân Hàng Thủ Công (Tùy chọn)
            </div>
            <div class="p-4">
                <form method="POST" class="row g-3">
                    <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Mã giao dịch <span class="text-danger">*</span></label>
                        <input type="text" name="transaction_code" class="form-control" required
                               value="CK-<?= date('Ymd-His') ?>" placeholder="VD: FT26321002">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Thời gian giao dịch <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="transaction_date" class="form-control"
                               value="<?= date('Y-m-d\TH:i') ?>" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Số tiền (VNĐ) <span class="text-danger">*</span></label>
                        <input type="number" name="amount" class="form-control" required min="1000" step="any"
                               onwheel="this.blur()" placeholder="500000">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Loại GD <span class="text-danger">*</span></label>
                        <select name="transaction_type" class="form-select">
                            <option value="income">Thu (income)</option>
                            <option value="expense">Chi (expense)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold small">Tài khoản NH</label>
                        <input type="text" name="bank_account" class="form-control" value="0123 456 789 999">
                    </div>
                    <div class="col-md-9">
                        <label class="form-label fw-semibold small">Nội dung chuyển khoản <span class="text-danger">*</span></label>
                        <input type="text" name="description" class="form-control" required placeholder="VD: QHB DONATION 3">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" name="add_statement" class="btn-lotus w-100">
                            <i class="bi bi-plus-circle"></i> Lưu Sao Kê
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 2. Hai bảng đối soát -->
        <div class="row g-4 mb-5">
            <!-- Bảng bên trái: Sao kê chưa đối soát (Cả Thu lẫn Chi) -->
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0" style="color: var(--lotus-navy);">
                        <i class="bi bi-receipt text-info me-2"></i>Sao kê chưa đối soát
                    </h6>
                    <span class="badge bg-info bg-opacity-10 text-dark border border-info rounded-pill px-3">
                        <?= count($unmatchedBank) ?> giao dịch
                    </span>
                </div>
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Mã GD</th>
                                <th>Số tiền</th>
                                <th>Nội dung CK</th>
                                <th>Nhấn đối soát</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($unmatchedBank)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Không có giao dịch sao kê nào chưa đối soát.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($unmatchedBank as $b): ?>
                                    <?php $isIncome = ($b["transaction_type"] === "income"); ?>
                                    <tr>
                                        <td>
                                            <span class="tx-badge"><?= hienThi($b["transaction_code"]) ?></span>
                                            <div class="mt-1">
                                                <?php if ($isIncome): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success" style="font-size: 10.5px;">Thu</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger" style="font-size: 10.5px;">Chi</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="fw-bold text-nowrap <?= $isIncome ? 'text-success' : 'text-danger' ?>">
                                            <?= $isIncome ? '+ ' : '- ' ?><?= tien($b["amount"]) ?>
                                        </td>
                                        <td><?= hienThi($b["description"]) ?></td>
                                        <td style="min-width: 225px;">
                                            <?php if ($isIncome): ?>
                                                <?php $tatCaKhoanThu = array_merge($pendingDonations, $unlinkedConfirmedDonations); ?>
                                                <form method="POST" class="d-flex gap-1 align-items-center">
                                                    <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                                                    <input type="hidden" name="bank_transaction_id" value="<?= (int)$b["id"] ?>">
                                                    <select name="donation_id" class="form-select form-select-sm" required>
                                                        <option value="">-- Chọn ĐG --</option>
                                                        <?php foreach ($tatCaKhoanThu as $item): ?>
                                                            <?php if ((float)$item["amount"] === (float)$b["amount"]): ?>
                                                                <option value="<?= (int)$item["id"] ?>" <?= (stripos((string)$b["description"], "DONATION " . $item["id"]) !== false) ? "selected" : "" ?>>
                                                                    #<?= (int)$item["id"] ?> - <?= hienThi($item["donor_name"]) ?>
                                                                </option>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" name="reconcile" class="btn btn-primary btn-sm fw-semibold text-nowrap">
                                                        <i class="bi bi-link-45deg"></i> Đối soát
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="d-flex gap-1 align-items-center">
                                                    <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                                                    <input type="hidden" name="bank_transaction_id" value="<?= (int)$b["id"] ?>">
                                                    <select name="ledger_id" class="form-select form-select-sm">
                                                        <option value="">-- Ghi sổ cái chi mới --</option>
                                                        <?php foreach ($unlinkedExpenseLedger as $le): ?>
                                                            <?php if ((float)$le["amount"] === (float)$b["amount"]): ?>
                                                                <option value="<?= (int)$le["id"] ?>" selected>
                                                                    Sổ cái #<?= (int)$le["id"] ?> (<?= tien($le["amount"]) ?>)
                                                                </option>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" name="reconcile_expense" class="btn btn-success btn-sm fw-semibold text-nowrap">
                                                        <i class="bi bi-check2-all"></i> Đối soát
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
            </div>

            <!-- Bảng bên phải: Quyên góp chờ xác nhận -->
            <div class="col-lg-6">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0" style="color: var(--lotus-navy);">
                        <i class="bi bi-hourglass-split text-warning me-2"></i>Quyên góp chờ xác nhận (Pending)
                    </h6>
                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-3">
                        <?= count($pendingDonations) ?> khoản
                    </span>
                </div>
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Mạnh thường quân</th>
                                <th>Số tiền</th>
                                <th>Xác nhận / Khớp sao kê</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($pendingDonations)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Tất cả khoản quyên góp đã được đối soát.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pendingDonations as $d): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#<?= (int)$d["id"] ?></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= hienThi($d["donor_name"]) ?></div>
                                        <div class="text-muted" style="font-size: 12px;">
                                            Chiến dịch: <?= hienThi($d["campaign_title"]) ?><br>
                                            Mã CK: <code>QHB DONATION <?= (int)$d["id"] ?></code>
                                        </div>
                                    </td>
                                    <td class="fw-bold text-success text-nowrap"><?= tien($d["amount"]) ?></td>
                                    <td style="min-width: 255px;">
                                        <form method="POST" class="d-flex flex-wrap gap-1 align-items-center">
                                            <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                                            <input type="hidden" name="donation_id" value="<?= (int)$d["id"] ?>">
                                            <select name="bank_transaction_id" class="form-select form-select-sm flex-grow-1" style="min-width: 130px;">
                                                <option value="">-- Tự tạo mã GD mới --</option>
                                                <?php foreach ($unmatchedBank as $b): ?>
                                                    <?php if ($b["transaction_type"] === "income" && (float)$b["amount"] === (float)$d["amount"]): ?>
                                                        <option value="<?= (int)$b["id"] ?>" <?= (stripos((string)$b["description"], "DONATION " . $d["id"]) !== false) ? "selected" : "" ?>>
                                                            <?= hienThi($b["transaction_code"]) ?>
                                                        </option>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" name="reconcile" class="btn btn-success btn-sm fw-semibold text-nowrap">
                                                <i class="bi bi-check2-all"></i> Xác nhận
                                            </button>
                                            <button type="submit" name="reject" class="btn btn-outline-danger btn-sm fw-semibold text-nowrap"
                                                    onclick="return confirm('Xác nhận từ chối khoản quyên góp #<?= (int)$d['id'] ?>?');">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 3. Lịch sử đóng góp đã xác thực gần đây -->
        <div class="mb-4">
            <h6 class="fw-bold mb-3" style="color: var(--lotus-primary);">
                <i class="bi bi-clock-history me-2"></i>Lịch sử đóng góp đã xác thực gần đây (<?= count($confirmedDonations) ?>)
            </h6>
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
                        <?php if (empty($confirmedDonations)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Chưa có khoản đóng góp nào được xác thực.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($confirmedDonations as $cd): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#<?= (int)$cd["id"] ?></td>
                                    <td class="fw-semibold text-dark"><?= hienThi($cd["donor_name"]) ?></td>
                                    <td><?= hienThi($cd["campaign_title"]) ?></td>
                                    <td class="fw-bold text-success text-nowrap"><?= tien($cd["amount"]) ?></td>
                                    <td>
                                        <?php if (!empty($cd["transaction_code"])): ?>
                                            <span class="tx-badge"><?= hienThi($cd["transaction_code"]) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted small">Xác nhận trực tiếp</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 py-1">
                                            <i class="bi bi-check-circle me-1"></i>Đã xác nhận
                                        </span>
                                    </td>
                                    <td class="text-muted text-nowrap"><?= hienThi($cd["donated_at"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pt-3 border-top">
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