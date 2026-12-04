<?php
session_start();
require_once "config.php";

// Kiểm tra đăng nhập & quyền organization
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user["role"] !== "organization") {
    http_response_code(403);
    exit("Bạn không có quyền cập nhật báo cáo thu chi.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$org_id = (int)$_SESSION["user_id"];
$loi = "";
$thongbao = "";

// Lấy danh sách chiến dịch của tổ chức để chọn khi lập báo cáo chi
$stmtCamp = $conn->prepare(
    "SELECT id, title FROM campaigns WHERE organization_id = ? ORDER BY id DESC"
);
$stmtCamp->execute([$org_id]);
$dsChienDich = $stmtCamp->fetchAll(PDO::FETCH_ASSOC);

// Xử lý thêm khoản chi / chứng từ vào financial_ledger
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $campaign_id = filter_var($_POST["campaign_id"] ?? null, FILTER_VALIDATE_INT);
    $sotien = trim($_POST["amount"] ?? "");
    $noidung = trim($_POST["description"] ?? "");

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ.";
    } elseif (!$campaign_id || $campaign_id <= 0) {
        $loi = "Vui lòng chọn chiến dịch liên quan.";
    } elseif (!preg_match('/^[0-9]+$/', $sotien) || (float)$sotien <= 0) {
        $loi = "Số tiền chi phải là số nguyên dương lớn hơn 0.";
    } elseif ($noidung === "" || mb_strlen($noidung) > 500) {
        $loi = "Nội dung chi & thông tin chứng từ không được để trống (tối đa 500 ký tự).";
    } else {
        // Kiểm tra chiến dịch có thuộc tổ chức này không
        $check = $conn->prepare("SELECT title FROM campaigns WHERE id = ? AND organization_id = ? LIMIT 1");
        $check->execute([$campaign_id, $org_id]);
        $campInfo = $check->fetch(PDO::FETCH_ASSOC);

        if (!$campInfo) {
            $loi = "Chiến dịch không hợp lệ.";
        } else {
            try {
                $ghiChuDayDu = "[" . $campInfo["title"] . "] " . $noidung;

                $sql = "INSERT INTO financial_ledger (entry_type, amount, description, created_at)
                        VALUES ('expense', ?, ?, NOW())";
                $stmtIns = $conn->prepare($sql);
                $stmtIns->execute([$sotien, $ghiChuDayDu]);

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                header("Location: expense_report.php?success=1");
                exit;
            } catch (PDOException $e) {
                error_log($e->getMessage());
                $loi = "Không thể lưu báo cáo chi. Vui lòng kiểm tra cấu trúc bảng financial_ledger.";
            }
        }
    }
}

// Lấy danh sách các khoản chi đã công khai trong financial_ledger
$dsChi = [];
try {
    $stmtList = $conn->query(
        "SELECT id, amount, description, created_at 
         FROM financial_ledger 
         WHERE entry_type = 'expense' 
         ORDER BY id DESC"
    );
    $dsChi = $stmtList->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
}

$tongChiCongKhai = array_sum(array_column($dsChi, "amount"));

function hienThi($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cập Nhật Báo Cáo Thu Chi - Quỹ Học Bổng Đồng Hành</title>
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
        .form-box {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-radius: 16px;
            padding: 24px;
        }
        .form-label {
            font-weight: 600;
            color: #334155;
            font-size: 14px;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--lotus-primary);
            box-shadow: 0 0 0 0.22rem rgba(24, 163, 194, 0.2);
        }
        .btn-jade {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14.5px;
            font-weight: 600;
            padding: 11px 22px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
        }
        .btn-jade:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .stat-pill {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 14px;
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
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1050px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-receipt-cutoff me-2 text-warning"></i> CẬP NHẬT BÁO CÁO THU CHI
                </div>
                <p class="mb-0 text-white-50 small">Công khai hóa đơn, chứng từ giải ngân và minh bạch tài chính chiến dịch</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-grid-1x2 me-1"></i> Bảng điều khiển
                </a>
            </div>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1050px;">
    <div class="content-card">

        <?php if (isset($_GET["success"])): ?>
            <div class="alert alert-success d-flex align-items-center py-2.5 small mb-4">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div>Đã ghi nhận và công khai khoản chi vào sổ cái tài chính!</div>
            </div>
        <?php endif; ?>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger d-flex align-items-center py-2.5 small mb-4">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= hienThi($loi) ?></div>
            </div>
        <?php endif; ?>

        <!-- Form nhập khoản chi mới -->
        <div class="form-box mb-5">
            <h5 class="fw-bold mb-1" style="color: var(--lotus-dark);">
                <i class="bi bi-file-earmark-plus me-1"></i> Ghi nhận chứng từ chi mới
            </h5>
            <p class="text-muted small mb-3">Nhập thông tin khoản chi thực tế để cập nhật lên báo cáo công khai cho mạnh thường quân và kiểm soát viên</p>

            <?php if (empty($dsChienDich)): ?>
                <div class="alert alert-warning small mb-0">
                    Bạn cần có ít nhất một chiến dịch trước khi lập báo cáo thu chi. <a href="campaign_add.php" class="fw-bold">Tạo chiến dịch tại đây</a>.
                </div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label">Chiến dịch áp dụng <span class="text-danger">*</span></label>
                            <select name="campaign_id" class="form-select" required>
                                <option value="">-- Chọn chiến dịch của tổ chức --</option>
                                <?php foreach ($dsChienDich as $c): ?>
                                    <option value="<?= (int)$c["id"] ?>">#<?= (int)$c["id"] ?> - <?= hienThi($c["title"]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">Số tiền đã chi (VNĐ) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="amount" class="form-control" min="1" step="1" placeholder="Ví dụ: 5000000" required>
                                <span class="input-group-text fw-semibold text-muted">VNĐ</span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nội dung chi & Mã hóa đơn / Chứng từ <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="2" maxlength="500"
                                  placeholder="Ví dụ: Chi hỗ trợ học phí đợt 1 cho 10 sinh viên khó khăn (Hóa đơn số HD-2026-089)" required></textarea>
                    </div>

                    <button type="submit" class="btn-jade">
                        <i class="bi bi-cloud-upload"></i> Công khai khoản chi
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Bảng lịch sử các khoản chi đã công khai -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-bold mb-0" style="color: var(--lotus-dark);">
                <i class="bi bi-journal-text me-2"></i>Lịch sử chứng từ chi đã công khai
            </h5>
            <div class="stat-pill">
                <i class="bi bi-cash-stack"></i>
                <span>Tổng chi ghi nhận: <strong><?= tien($tongChiCongKhai) ?></strong></span>
            </div>
        </div>

        <div class="table-responsive table-custom">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th style="width: 75px;">Mã GD</th>
                        <th>Nội dung chi & Chứng từ</th>
                        <th style="width: 180px;">Số tiền chi</th>
                        <th style="width: 180px;">Thời gian ghi nhận</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsChi)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                Chưa có khoản chi nào được công khai.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsChi as $chi): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$chi["id"] ?></td>
                                <td class="text-dark"><?= hienThi($chi["description"]) ?></td>
                                <td class="fw-bold text-danger">- <?= tien($chi["amount"]) ?></td>
                                <td class="text-muted small">
                                    <i class="bi bi-clock me-1"></i><?= hienThi($chi["created_at"]) ?>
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