<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$rawRole = (string)$stmt->fetchColumn();
$role = strtolower(trim($rawRole));

if (!in_array($role, ["auditor", "admin"], true)) {
    http_response_code(403);
    exit("Bạn không có quyền phê duyệt giải ngân. (Vai trò hiện tại của tài khoản này trong CSDL là: '" . htmlspecialchars($rawRole) . "')");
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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $appId = filter_var($_POST["application_id"] ?? null, FILTER_VALIDATE_INT);
    $sotien = trim($_POST["amount"] ?? "");

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ.";
    } elseif (!$appId || $appId <= 0) {
        $loi = "Mã hồ sơ học bổng không hợp lệ.";
    } elseif (!preg_match('/^[0-9]+$/', $sotien) || (float)$sotien <= 0) {
        $loi = "Số tiền giải ngân phải là số nguyên dương lớn hơn 0.";
    } else {
        try {
            $conn->beginTransaction();

            $stmtApp = $conn->prepare(
                "SELECT sa.id, u.full_name AS student_name, c.title AS campaign_title
                 FROM scholarship_applications sa
                 JOIN users u ON sa.student_id = u.id
                 JOIN campaigns c ON sa.campaign_id = c.id
                 WHERE sa.id = ? AND sa.status = 'approved'
                 FOR UPDATE"
            );
            $stmtApp->execute([$appId]);
            $appInfo = $stmtApp->fetch(PDO::FETCH_ASSOC);

            if (!$appInfo) {
                throw new Exception("Hồ sơ không tồn tại hoặc chưa được Admin phê duyệt.");
            }

            $stmtCheck = $conn->prepare("SELECT id FROM disbursements WHERE application_id = ? LIMIT 1");
            $stmtCheck->execute([$appId]);
            if ($stmtCheck->fetch()) {
                throw new Exception("Hồ sơ này đã được giải ngân trước đó.");
            }

            // 1. Lưu vào bảng disbursements
            $stmtDis = $conn->prepare(
                "INSERT INTO disbursements (application_id, amount, disbursed_at)
                 VALUES (?, ?, NOW())"
            );
            $stmtDis->execute([$appId, $sotien]);
            $disbursementId = (int)$conn->lastInsertId();

            // 2. Ghi sổ cái financial_ledger
            $desc = "Giải ngân học bổng HS #" . $appId . " - SV: " . $appInfo["student_name"] . " (" . $appInfo["campaign_title"] . ")";
            $stmtLed = $conn->prepare(
                "INSERT INTO financial_ledger (entry_type, amount, description, recorded_by)
                 VALUES ('expense', ?, ?, ?)"
            );
            $stmtLed->execute([$sotien, $desc, $userId]);

            // 3. Ghi nhật ký audit_logs
            $stmtLog = $conn->prepare(
                "INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data)
                 VALUES (?, 'approve_disbursement', 'disbursements', ?, ?, ?)"
            );
            $stmtLog->execute([
                $userId,
                $disbursementId,
                json_encode(["disbursed" => false], JSON_UNESCAPED_UNICODE),
                json_encode(["application_id" => $appId, "amount" => $sotien], JSON_UNESCAPED_UNICODE)
            ]);

            $conn->commit();
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            header("Location: scholarship_disburse.php?success=1");
            exit;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $loi = "Giải ngân thất bại: " . $e->getMessage();
        }
    }
}

if (isset($_GET["success"]) && $_GET["success"] === "1") {
    $thanhcong = "Đã phê duyệt giải ngân học bổng và ghi nhận vào sổ cái thành công!";
}

$sqlCho = "SELECT sa.id, sa.school_name, sa.major, sa.created_at,
                  u.full_name AS student_name, u.email AS student_email,
                  c.title AS campaign_title
           FROM scholarship_applications sa
           JOIN users u ON sa.student_id = u.id
           JOIN campaigns c ON sa.campaign_id = c.id
           LEFT JOIN disbursements d ON d.application_id = sa.id
           WHERE sa.status = 'approved' AND d.id IS NULL
           ORDER BY sa.id ASC";
$dsChoGiaiNgan = $conn->query($sqlCho)->fetchAll(PDO::FETCH_ASSOC);

$sqlDa = "SELECT d.id, d.application_id, d.amount, d.disbursed_at,
                 u.full_name AS student_name, sa.school_name,
                 c.title AS campaign_title
          FROM disbursements d
          JOIN scholarship_applications sa ON d.application_id = sa.id
          JOIN users u ON sa.student_id = u.id
          JOIN campaigns c ON sa.campaign_id = c.id
          ORDER BY d.id DESC";
$dsDaGiaiNgan = $conn->query($sqlDa)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phê Duyệt Giải Ngân Học Bổng - Quỹ Học Bổng Đồng Hành</title>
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
        .disburse-card {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-left: 5px solid var(--lotus-primary);
            border-radius: 14px;
            padding: 20px 24px;
        }
        .btn-jade {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 9px 20px;
            border: none;
            border-radius: 6px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
            white-space: nowrap;
        }
        .btn-jade:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            color: #ffffff;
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
                    <i class="bi bi-cash-coin me-2 text-warning"></i> PHÊ DUYỆT GIẢI NGÂN HỌC BỔNG
                </div>
                <p class="mb-0 text-white-50 small">Kiểm soát viên tài chính – Xác nhận chi tiền học bổng đến đúng tài khoản sinh viên</p>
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
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Hồ sơ đủ điều kiện giải ngân</h4>
                <p class="text-muted small mb-0">Danh sách sinh viên đã được Quản trị viên xét duyệt hồ sơ và đang chờ cấp học bổng</p>
            </div>
            <div class="stat-pill" style="background: #fffbeb; border-color: #fde68a; color: #b45309;">
                <i class="bi bi-hourglass-split"></i>
                <span>Chờ giải ngân: <strong><?= count($dsChoGiaiNgan) ?></strong></span>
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

        <?php if (empty($dsChoGiaiNgan)): ?>
            <div class="text-center py-4 mb-5 bg-light rounded-4 border border-dashed">
                <i class="bi bi-check2-circle text-info" style="font-size: 40px;"></i>
                <h6 class="fw-bold mt-2 text-dark">Không có hồ sơ nào đang chờ giải ngân</h6>
                <p class="text-muted small mb-0">Tất cả hồ sơ học bổng đã duyệt đều đã được chi trả.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3 mb-5">
                <?php foreach ($dsChoGiaiNgan as $hs): ?>
                    <div class="disburse-card">
                        <div class="row align-items-center g-3">
                            <div class="col-lg-7">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3 mb-2">
                                    Hồ sơ #<?= (int)$hs["id"] ?> • Đã duyệt nhận học bổng
                                </span>
                                <h5 class="fw-bold mb-1" style="color: var(--lotus-dark);">
                                    <?= hienThi($hs["student_name"]) ?>
                                </h5>
                                <div class="text-muted small">
                                    <i class="bi bi-building text-info me-1"></i><?= hienThi($hs["school_name"]) ?> (<?= hienThi($hs["major"]) ?>)
                                    <span class="mx-2">•</span>
                                    <i class="bi bi-award text-warning me-1"></i><?= hienThi($hs["campaign_title"]) ?>
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <form method="POST" class="d-flex flex-wrap flex-sm-nowrap gap-2 justify-content-lg-end"
                                      onsubmit="return confirm('Xác nhận giải ngân số tiền này cho sinh viên <?= hienThi($hs['student_name']) ?>?');">
                                    <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                                    <input type="hidden" name="application_id" value="<?= (int)$hs["id"] ?>">

                                    <div class="input-group">
                                        <input type="number" name="amount" class="form-control" min="1" step="1" placeholder="Số tiền (VNĐ)" required>
                                        <span class="input-group-text small text-muted">VNĐ</span>
                                    </div>

                                    <button type="submit" class="btn-jade">
                                        <i class="bi bi-send-check"></i> Giải ngân
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h5 class="fw-bold mb-3" style="color: var(--lotus-dark);">
            <i class="bi bi-clock-history me-2"></i>Lịch sử giải ngân đã thực hiện (<?= count($dsDaGiaiNgan) ?>)
        </h5>

        <div class="table-responsive table-custom">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Mã GN</th>
                        <th>Sinh viên thụ hưởng</th>
                        <th>Trường học</th>
                        <th>Chiến dịch</th>
                        <th>Số tiền cấp</th>
                        <th>Ngày giải ngân</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsDaGiaiNgan)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Chưa có giao dịch giải ngân nào được thực hiện.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsDaGiaiNgan as $gn): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$gn["id"] ?></td>
                                <td class="fw-semibold text-dark"><?= hienThi($gn["student_name"]) ?></td>
                                <td class="small text-muted"><?= hienThi($gn["school_name"]) ?></td>
                                <td class="small text-muted"><?= hienThi($gn["campaign_title"]) ?></td>
                                <td class="fw-bold text-success text-nowrap"><?= tien($gn["amount"]) ?></td>
                                <td class="small text-muted text-nowrap"><?= hienThi($gn["disbursed_at"]) ?></td>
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