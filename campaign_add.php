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

$stmt = $conn->prepare("SELECT role, full_name FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !in_array($user["role"], ["organization", "admin"], true)) {
    http_response_code(403);
    exit("Bạn không có quyền tạo chiến dịch.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$tenNguoiDung = $user["full_name"] ?? ($_SESSION["full_name"] ?? "Tài khoản");
$isAdmin = ($user["role"] === "admin");
$tenVaiTro = $isAdmin ? "Quản trị viên" : "Tổ chức từ thiện";

$loi = "";
$tieude = "";
$mota = "";
$muctieu = "";
$giatrisuat = "2000000";
$soluongsuat = "10";
$batdau = "";
$ketthuc = "";
$bankName = "VCB";
$bankAccount = "";
$accountHolder = "QUY HOC BONG DONG HANH";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tieude = trim($_POST["tieude"] ?? "");
    $mota = trim($_POST["mota"] ?? "");
    $muctieu = trim($_POST["muctieu"] ?? "");
    $giatrisuat = trim($_POST["giatrisuat"] ?? "");
    $soluongsuat = trim($_POST["soluongsuat"] ?? "");
    $batdau = trim($_POST["batdau"] ?? "");
    $ketthuc = trim($_POST["ketthuc"] ?? "");
    $bankName = trim($_POST["bank_name"] ?? "VCB");
    $bankAccount = trim($_POST["bank_account"] ?? "");
    $accountHolder = trim($_POST["account_holder"] ?? "QUY HOC BONG DONG HANH");
    $token = $_POST["csrf_token"] ?? "";

    $ngayBD = DateTimeImmutable::createFromFormat("!Y-m-d", $batdau);
    $ngayKT = DateTimeImmutable::createFromFormat("!Y-m-d", $ketthuc);
    $allowedBanks = ["VCB", "MB", "TPB", "BIDV", "TCB"];

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang và thử lại.";
    } elseif ($tieude === "" || $mota === "" || $muctieu === "" || $giatrisuat === "" || $soluongsuat === "" || $batdau === "" || $ketthuc === "" || $bankAccount === "") {
        $loi = "Vui lòng nhập đầy đủ thông tin bắt buộc.";
    } elseif (mb_strlen($tieude) > 200) {
        $loi = "Tiêu đề chiến dịch không được vượt quá 200 ký tự.";
    } elseif (!in_array($bankName, $allowedBanks, true)) {
        $loi = "Ngân hàng tiếp nhận không hợp lệ.";
    } elseif (!preg_match('/^[0-9]{6,25}$/', $bankAccount)) {
        $loi = "Số tài khoản ngân hàng phải gồm từ 6 đến 25 chữ số.";
    } elseif (!preg_match('/^[0-9]+$/', $muctieu) || (float)$muctieu <= 0 || (float)$muctieu > 9999999999999) {
        $loi = "Mục tiêu quyên góp phải là số tiền hợp lệ lớn hơn 0.";
    } elseif (!preg_match('/^[0-9]+$/', $giatrisuat) || (float)$giatrisuat <= 0) {
        $loi = "Giá trị mỗi suất học bổng phải là số tiền hợp lệ lớn hơn 0.";
    } elseif (!preg_match('/^[0-9]+$/', $soluongsuat) || (int)$soluongsuat <= 0) {
        $loi = "Số lượng suất học bổng phải lớn hơn 0.";
    } elseif (!$ngayBD || !$ngayKT || $ngayBD->format("Y-m-d") !== $batdau || $ngayKT->format("Y-m-d") !== $ketthuc) {
        $loi = "Ngày bắt đầu hoặc ngày kết thúc không hợp lệ.";
    } elseif ($ngayKT < $ngayBD) {
        $loi = "Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.";
    } else {
        try {
            $conn->beginTransaction();

            if ($accountHolder === "") {
                $accountHolder = "QUY HOC BONG DONG HANH";
            }

            $status = $isAdmin ? "approved" : "pending";
            $sql = "INSERT INTO campaigns (organization_id, title, description, target_amount, bank_name, bank_account, account_holder, start_date, end_date, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $_SESSION["user_id"],
                $tieude,
                $mota,
                $muctieu,
                $bankName,
                $bankAccount,
                $accountHolder,
                $batdau,
                $ketthuc,
                $status
            ]);
            $campaignId = (int)$conn->lastInsertId();

            $cols = $conn->query("SHOW COLUMNS FROM scholarships")->fetchAll(PDO::FETCH_COLUMN);
            $schData = ["campaign_id" => $campaignId];

            if (in_array("scholarship_name", $cols, true)) {
                $schData["scholarship_name"] = "Học bổng " . $tieude;
            } elseif (in_array("title", $cols, true)) {
                $schData["title"] = "Học bổng " . $tieude;
            } elseif (in_array("name", $cols, true)) {
                $schData["name"] = "Học bổng " . $tieude;
            }

            if (in_array("description", $cols, true)) {
                $schData["description"] = "Suất học bổng thuộc chiến dịch: " . $tieude;
            }

            if (in_array("amount", $cols, true)) {
                $schData["amount"] = (float)$giatrisuat;
            } elseif (in_array("scholarship_amount", $cols, true)) {
                $schData["scholarship_amount"] = (float)$giatrisuat;
            }

            if (in_array("total_slots", $cols, true)) {
                $schData["total_slots"] = (int)$soluongsuat;
            } elseif (in_array("quantity", $cols, true)) {
                $schData["quantity"] = (int)$soluongsuat;
            } elseif (in_array("slots", $cols, true)) {
                $schData["slots"] = (int)$soluongsuat;
            }

            if (in_array("remaining_slots", $cols, true)) {
                $schData["remaining_slots"] = (int)$soluongsuat;
            } elseif (in_array("available_slots", $cols, true)) {
                $schData["available_slots"] = (int)$soluongsuat;
            }

            if (in_array("deadline", $cols, true)) {
                $schData["deadline"] = $ketthuc;
            } elseif (in_array("end_date", $cols, true)) {
                $schData["end_date"] = $ketthuc;
            }

            if (in_array("status", $cols, true)) {
                $schData["status"] = "open";
            }

            $fieldNames = array_keys($schData);
            $placeholders = implode(", ", array_fill(0, count($fieldNames), "?"));
            $sqlSch = "INSERT INTO scholarships (" . implode(", ", $fieldNames) . ") VALUES (" . $placeholders . ")";
            $stmtSch = $conn->prepare($sqlSch);
            $stmtSch->execute(array_values($schData));

            $conn->commit();

            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            header("Location: campaign_add.php?success=" . ($isAdmin ? "approved" : "pending"));
            exit;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($e->getMessage());
            $loi = "Không thể lưu chiến dịch vào hệ thống: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo Chiến Dịch Học Bổng - Quỹ Học Bổng Đồng Hành</title>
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
            padding: 34px;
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
        .info-notice {
            background: var(--lotus-soft);
            border: 1px solid #b8eef7;
            border-left: 4px solid var(--lotus-primary);
            color: var(--lotus-dark);
            border-radius: 12px;
            padding: 13px 16px;
            font-size: 14px;
        }
        .form-label {
            font-weight: 600;
            color: #334155;
            font-size: 14.5px;
            margin-bottom: 6px;
        }
        .form-control, .form-select {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 11px 14px;
            font-size: 15px;
            transition: all 0.2s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--lotus-primary);
            box-shadow: 0 0 0 0.22rem rgba(24, 163, 194, 0.2);
        }
        .input-group-text {
            background-color: #f8fdfe;
            border-color: #cbd5e1;
            color: var(--lotus-primary);
        }
        .btn-submit-campaign {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            font-size: 15px;
            font-weight: 600;
            padding: 13px 24px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.28);
            transition: all 0.25s ease;
        }
        .btn-submit-campaign:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 8px 22px rgba(46, 83, 157, 0.35);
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
    <div class="container" style="max-width: 960px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-kanban-fill me-2 text-warning"></i> TẠO CHIẾN DỊCH TỪ THIỆN
                </div>
                <p class="mb-0 text-white-50 small">Khởi tạo đợt vận động gây quỹ, cập nhật thông tin và điều phối chiến dịch học bổng</p>
            </div>
            <a href="dashboard.php" class="btn-dashboard-top">
                <i class="bi bi-grid-1x2"></i> Bảng điều khiển
            </a>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 960px;">
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Thông tin chiến dịch mới</h4>
                <p class="text-muted small mb-0">Người tạo: <strong class="text-dark"><?= hienThi($tenNguoiDung) ?></strong></p>
            </div>
            <div class="role-pill">
                <i class="bi bi-person-badge-fill"></i>
                <span>Vai trò: <?= hienThi($tenVaiTro) ?></span>
            </div>
        </div>

        <div class="info-notice d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-info-circle-fill fs-5"></i>
            <div>
                <?php if ($isAdmin): ?>
                    Với quyền <strong>Quản trị viên</strong>, chiến dịch của bạn sẽ được xuất bản công khai ngay sau khi tạo.
                <?php else: ?>
                    Chiến dịch mới sau khi gửi sẽ được chuyển sang trạng thái <strong>Chờ xét duyệt</strong> để Quản trị viên kiểm tra trước khi công khai.
                <?php endif; ?>
            </div>
        </div>

        <?php if (isset($_GET["success"])): ?>
            <div class="alert alert-success d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div>
                    <?= ($_GET["success"] === "approved")
                        ? "Đã tạo chiến dịch và khởi tạo gói học bổng công khai thành công!"
                        : "Tạo chiến dịch và gói học bổng thành công! Đang chờ Admin xét duyệt." ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= hienThi($loi) ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="campaign_add.php">
            <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">

            <div class="mb-3">
                <label class="form-label">Tên chiến dịch <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-megaphone"></i></span>
                    <input type="text" name="tieude" class="form-control" maxlength="200"
                           placeholder="Ví dụ: Học bổng Tiếp Sức Đến Trường 2026"
                           value="<?= hienThi($tieude) ?>" required>
                </div>
                <div class="form-text small">Tối đa 200 ký tự.</div>
            </div>

            <div class="mb-3">
                <label class="form-label">Mô tả & Câu chuyện hoàn cảnh <span class="text-danger">*</span></label>
                <textarea name="mota" class="form-control" rows="5"
                          placeholder="Trình bày mục đích, đối tượng sinh viên thụ hưởng và kế hoạch phân bổ quỹ..."
                          required><?= hienThi($mota) ?></textarea>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Mục tiêu quyên góp (VNĐ) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-cash-coin"></i></span>
                        <input type="number" name="muctieu" class="form-control" min="100000" step="any"
                               onwheel="this.blur()"
                               placeholder="Ví dụ: 50000000"
                               value="<?= hienThi($muctieu) ?>" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Giá trị mỗi suất (VNĐ) <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-award"></i></span>
                        <input type="number" name="giatrisuat" class="form-control" min="10000" step="any"
                               onwheel="this.blur()"
                               placeholder="Ví dụ: 2000000"
                               value="<?= hienThi($giatrisuat) ?>" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Số lượng suất dự kiến <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-people"></i></span>
                        <input type="number" name="soluongsuat" class="form-control" min="1" step="1"
                               onwheel="this.blur()"
                               placeholder="Ví dụ: 10"
                               value="<?= hienThi($soluongsuat) ?>" required>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label">Ngân hàng tiếp nhận <span class="text-danger">*</span></label>
                    <select name="bank_name" class="form-select">
                        <option value="VCB" <?= $bankName === "VCB" ? "selected" : "" ?>>Vietcombank (VCB)</option>
                        <option value="MB" <?= $bankName === "MB" ? "selected" : "" ?>>MB Bank (MB)</option>
                        <option value="TPB" <?= $bankName === "TPB" ? "selected" : "" ?>>TPBank (TPB)</option>
                        <option value="BIDV" <?= $bankName === "BIDV" ? "selected" : "" ?>>BIDV</option>
                        <option value="TCB" <?= $bankName === "TCB" ? "selected" : "" ?>>Techcombank (TCB)</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Số tài khoản chiến dịch <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-credit-card"></i></span>
                        <input type="text" name="bank_account" class="form-control"
                               placeholder="VD: 1049999687"
                               value="<?= hienThi($bankAccount) ?>" required>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Tên chủ tài khoản</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person-vcard"></i></span>
                        <input type="text" name="account_holder" class="form-control"
                               value="<?= hienThi($accountHolder) ?>">
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <label class="form-label">Ngày bắt đầu <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-calendar-event"></i></span>
                        <input type="date" name="batdau" class="form-control"
                               value="<?= hienThi($batdau) ?>" required>
                    </div>
                </div>

                <div class="col-sm-6">
                    <label class="form-label">Ngày kết thúc <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-calendar-check"></i></span>
                        <input type="date" name="ketthuc" class="form-control"
                               value="<?= hienThi($ketthuc) ?>" required>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit-campaign">
                <i class="bi bi-send-fill"></i> <?= $isAdmin ? "Tạo và xuất bản chiến dịch" : "Gửi chiến dịch chờ duyệt" ?>
            </button>
        </form>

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