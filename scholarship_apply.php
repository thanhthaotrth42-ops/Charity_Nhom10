<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$stmt = $conn->prepare("SELECT full_name, email, role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || strtolower(trim((string)$user["role"])) !== "student") {
    http_response_code(403);
    exit("Chỉ tài khoản Sinh viên (student) mới có quyền đăng ký học bổng.");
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
$selectedCampaignId = filter_input(INPUT_GET, "campaign_id", FILTER_VALIDATE_INT) ?: 0;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $campaignId = filter_var($_POST["campaign_id"] ?? null, FILTER_VALIDATE_INT);
    $schoolName = trim($_POST["school_name"] ?? "");
    $major = trim($_POST["major"] ?? "");
    $reason = trim($_POST["reason"] ?? "");
    $selectedCampaignId = (int)$campaignId;

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ. Vui lòng thử lại.";
    } elseif (!$campaignId || $campaignId <= 0) {
        $loi = "Vui lòng chọn chiến dịch học bổng muốn đăng ký.";
    } elseif ($schoolName === "" || mb_strlen($schoolName) > 200) {
        $loi = "Vui lòng nhập tên trường học hợp lệ (tối đa 200 ký tự).";
    } elseif ($major === "" || mb_strlen($major) > 150) {
        $loi = "Vui lòng nhập ngành học hợp lệ (tối đa 150 ký tự).";
    } elseif ($reason === "" || mb_strlen($reason) < 20) {
        $loi = "Vui lòng trình bày hoàn cảnh và lý do xin học bổng (tối thiểu 20 ký tự).";
    } else {
        try {
            // 1. Kiểm tra chiến dịch có tồn tại và đang mở (approved) không
            $stmtCamp = $conn->prepare("SELECT id, title FROM campaigns WHERE id = ? AND status = 'approved' LIMIT 1");
            $stmtCamp->execute([$campaignId]);
            $camp = $stmtCamp->fetch(PDO::FETCH_ASSOC);

            if (!$camp) {
                $loi = "Chiến dịch học bổng không tồn tại hoặc đã ngừng nhận hồ sơ.";
            } else {
                // 2. Kiểm tra sinh viên đã nộp đơn cho chiến dịch này chưa
                $stmtDup = $conn->prepare("SELECT id FROM scholarship_applications WHERE student_id = ? AND campaign_id = ? LIMIT 1");
                $stmtDup->execute([$userId, $campaignId]);

                if ($stmtDup->fetch()) {
                    $loi = "Bạn đã nộp hồ sơ đăng ký cho chiến dịch này rồi. Vui lòng theo dõi trạng thái xét duyệt bên dưới.";
                } else {
                    // 3. Lưu hồ sơ vào bảng scholarship_applications
                    $stmtIns = $conn->prepare("
                        INSERT INTO scholarship_applications (student_id, campaign_id, school_name, major, reason, status, created_at)
                        VALUES (?, ?, ?, ?, ?, 'pending', NOW())
                    ");
                    $stmtIns->execute([$userId, $campaignId, $schoolName, $major, $reason]);

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                    header("Location: scholarship_apply.php?success=1");
                    exit;
                }
            }
        } catch (Throwable $e) {
            $loi = "Không thể gửi hồ sơ lúc này. Vui lòng kiểm tra lại dữ liệu CSDL.";
        }
    }
}

if (isset($_GET["success"]) && $_GET["success"] === "1") {
    $thanhcong = "Nộp hồ sơ đăng ký học bổng thành công! Hồ sơ của bạn đang chờ Ban quản lý xét duyệt.";
}

// Danh sách chiến dịch đang mở (đã được duyệt)
$dsChienDich = $conn->query("
    SELECT c.id, c.title, c.target_amount,
           (SELECT COUNT(*) FROM scholarships s WHERE s.campaign_id = c.id) AS total_packages
    FROM campaigns c
    WHERE c.status = 'approved'
    ORDER BY c.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Danh sách hồ sơ sinh viên này đã nộp
$stmtHistory = $conn->prepare("
    SELECT sa.id, sa.school_name, sa.major, sa.status, sa.created_at,
           c.title AS campaign_title,
           d.amount AS disbursed_amount, d.disbursement_date
    FROM scholarship_applications sa
    JOIN campaigns c ON sa.campaign_id = c.id
    LEFT JOIN disbursements d ON d.application_id = sa.id
    WHERE sa.student_id = ?
    ORDER BY sa.id DESC
");
$stmtHistory->execute([$userId]);
$dsHoSoDaNop = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

$trangThaiMap = [
    "pending"  => ["Chờ xét duyệt", "bg-warning bg-opacity-10 text-warning border-warning"],
    "approved" => ["Đã duyệt hồ sơ", "bg-success bg-opacity-10 text-success border-success"],
    "rejected" => ["Không đạt", "bg-danger bg-opacity-10 text-danger border-danger"]
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Ký Nhận Học Bổng - Quỹ Học Bổng Đồng Hành</title>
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
        .student-info-bar {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-left: 4px solid var(--lotus-primary);
            border-radius: 12px;
            padding: 14px 18px;
        }
        .btn-jade {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14.5px;
            font-weight: 600;
            padding: 11px 24px;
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
        .status-tag {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 12.5px;
            font-weight: 600;
            border: 1px solid;
            display: inline-block;
            white-space: nowrap;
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
    <div class="container" style="max-width: 1050px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-mortarboard-fill me-2 text-warning"></i> ĐĂNG KÝ NHẬN HỌC BỔNG
                </div>
                <p class="mb-0 text-white-50 small">Quỹ Học Bổng Đồng Hành – Tiếp sức sinh viên vượt khó vươn lên trong học tập</p>
            </div>
            <div class="d-flex gap-2">
                <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill px-3 fw-semibold">
                    <i class="bi bi-house-door me-1"></i> Trang chủ
                </a>
                <a href="dashboard.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-grid-1x2 me-1"></i> Bảng điều khiển
                </a>
            </div>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1050px;">
    <div class="content-card">

        <div class="pb-3 mb-4 border-bottom">
            <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Biểu mẫu nộp hồ sơ học bổng</h4>
            <p class="text-muted small mb-0">Điền chính xác thông tin học tập và hoàn cảnh gia đình để hội đồng xét duyệt đánh giá</p>
        </div>

        <div class="student-info-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="small">
                <span class="text-muted">Sinh viên đăng ký:</span>
                <strong class="text-dark ms-1"><?= hienThi($user["full_name"]) ?></strong>
                <span class="text-muted mx-2">•</span>
                <span class="text-muted"><?= hienThi($user["email"]) ?></span>
            </div>
            <span class="badge bg-info bg-opacity-10 text-dark border border-info rounded-pill px-3">
                Tài khoản Sinh viên
            </span>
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

        <form method="POST" class="mb-5">
            <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">

            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label fw-semibold small text-dark">
                        Chiến dịch học bổng đang mở <span class="text-danger">*</span>
                    </label>
                    <select name="campaign_id" class="form-select" required>
                        <option value="">-- Chọn chiến dịch học bổng --</option>
                        <?php foreach ($dsChienDich as $cd): ?>
                            <option value="<?= (int)$cd["id"] ?>" <?= $selectedCampaignId === (int)$cd["id"] ? "selected" : "" ?>>
                                #<?= (int)$cd["id"] ?> - <?= hienThi($cd["title"]) ?> (Mục tiêu quỹ: <?= tien($cd["target_amount"]) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-dark">
                        Trường Đại học / Cao đẳng đang theo học <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="school_name" class="form-control"
                           placeholder="Ví dụ: Trường Đại học Công nghệ Thông tin - ĐHQG TP.HCM"
                           value="<?= hienThi($_POST["school_name"] ?? "") ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-dark">
                        Chuyên ngành & Khóa học <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="major" class="form-control"
                           placeholder="Ví dụ: Kỹ thuật phần mềm - Khóa 2024"
                           value="<?= hienThi($_POST["major"] ?? "") ?>" required>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold small text-dark">
                        Trình bày hoàn cảnh gia đình & Lý do đề nghị cấp học bổng <span class="text-danger">*</span>
                    </label>
                    <textarea name="reason" rows="5" class="form-control"
                              placeholder="Nêu rõ hoàn cảnh kinh tế gia đình, thành tích học tập/rèn luyện và dự định sử dụng học bổng..."
                              required><?= hienThi($_POST["reason"] ?? "") ?></textarea>
                </div>

                <div class="col-12 pt-2">
                    <button type="submit" class="btn-jade">
                        <i class="bi bi-send-fill"></i> Gửi hồ sơ đăng ký học bổng
                    </button>
                </div>
            </div>
        </form>

        <h5 class="fw-bold mb-3" style="color: var(--lotus-dark);">
            <i class="bi bi-journal-check me-2"></i>Hồ sơ học bổng bạn đã nộp (<?= count($dsHoSoDaNop) ?>)
        </h5>

        <div class="table-responsive table-custom">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th style="width: 75px;">Mã HS</th>
                        <th>Chiến dịch học bổng</th>
                        <th>Trường / Ngành học</th>
                        <th>Ngày nộp</th>
                        <th>Trạng thái duyệt</th>
                        <th>Giải ngân</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dsHoSoDaNop)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                Bạn chưa nộp hồ sơ đăng ký học bổng nào.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dsHoSoDaNop as $hs):
                            $st = $hs["status"];
                            [$stLabel, $stBadge] = $trangThaiMap[$st] ?? [$st, "bg-secondary bg-opacity-10 text-secondary border-secondary"];
                        ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$hs["id"] ?></td>
                                <td class="fw-semibold text-dark"><?= hienThi($hs["campaign_title"]) ?></td>
                                <td class="small text-muted">
                                    <div class="text-dark fw-medium"><?= hienThi($hs["school_name"]) ?></div>
                                    <div><?= hienThi($hs["major"]) ?></div>
                                </td>
                                <td class="small text-muted text-nowrap"><?= hienThi($hs["created_at"]) ?></td>
                                <td>
                                    <span class="status-tag <?= $stBadge ?>"><?= hienThi($stLabel) ?></span>
                                </td>
                                <td class="small">
                                    <?php if (!empty($hs["disbursed_amount"])): ?>
                                        <span class="fw-bold text-success d-block"><?= tien($hs["disbursed_amount"]) ?></span>
                                        <span class="text-muted">Ngày: <?= hienThi($hs["disbursement_date"]) ?></span>
                                    <?php elseif ($st === "approved"): ?>
                                        <span class="text-warning fw-semibold">Đang chờ chi trả</span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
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