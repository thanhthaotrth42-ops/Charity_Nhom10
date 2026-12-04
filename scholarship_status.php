<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];

$stmt = $conn->prepare("SELECT full_name, role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || strtolower(trim((string)$user["role"])) !== "student") {
    http_response_code(403);
    exit("Chỉ sinh viên mới được xem hồ sơ của mình.");
}

// Truy vấn danh sách hồ sơ kèm thông tin giải ngân (nếu đã chi trả)
$stmt = $conn->prepare(
    "SELECT sa.id, c.title AS campaign_title,
            sa.school_name, sa.major, sa.reason,
            sa.status, sa.created_at,
            d.amount AS disbursed_amount, d.disbursement_date
     FROM scholarship_applications sa
     JOIN campaigns c ON sa.campaign_id = c.id
     LEFT JOIN disbursements d ON d.application_id = sa.id
     WHERE sa.student_id = ?
     ORDER BY sa.created_at DESC, sa.id DESC"
);
$stmt->execute([$user_id]);
$hoso = $stmt->fetchAll(PDO::FETCH_ASSOC);

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

$trangthai = [
    "pending"  => [
        "label" => "Đang chờ xét duyệt",
        "badge" => "bg-warning bg-opacity-10 text-warning border-warning",
        "icon"  => "bi-hourglass-split",
        "border"=> "#f59e0b"
    ],
    "approved" => [
        "label" => "Đã phê duyệt",
        "badge" => "bg-success bg-opacity-10 text-success border-success",
        "icon"  => "bi-patch-check-fill",
        "border"=> "#16a34a"
    ],
    "rejected" => [
        "label" => "Đã từ chối",
        "badge" => "bg-danger bg-opacity-10 text-danger border-danger",
        "icon"  => "bi-x-circle-fill",
        "border"=> "#dc2626"
    ]
];

// Đếm nhanh số lượng theo trạng thái
$tongHoSo = count($hoso);
$soDaDuyet = count(array_filter($hoso, fn($item) => $item["status"] === "approved"));
$soChoDuyet = count(array_filter($hoso, fn($item) => $item["status"] === "pending"));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Theo Dõi Hồ Sơ Học Bổng - Quỹ Học Bổng Đồng Hành</title>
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
            padding: 7px 15px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .application-card {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-left: 5px solid var(--lotus-primary);
            border-radius: 14px;
            padding: 22px 24px;
            transition: all 0.25s ease;
        }
        .application-card:hover {
            background: #ffffff;
            box-shadow: 0 10px 25px rgba(24, 163, 194, 0.12);
            transform: translateY(-2px);
        }
        .status-tag {
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            border: 1px solid;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }
        .disburse-banner {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13.5px;
        }
        .btn-jade {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 14px;
            font-weight: 600;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
        }
        .btn-jade:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            color: #ffffff;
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
        @media (max-width: 600px) {
            .content-card { padding: 20px; }
        }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1050px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-file-earmark-person-fill me-2 text-warning"></i> THEO DÕI HỒ SƠ HỌC BỔNG
                </div>
                <p class="mb-0 text-white-50 small">Quỹ Học Bổng Đồng Hành – Tra cứu tiến độ xét duyệt và thông tin giải ngân của bạn</p>
            </div>
            <div class="d-flex gap-2">
                <a href="scholarship_apply.php" class="btn btn-warning btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-plus-circle-fill me-1"></i> Nộp hồ sơ mới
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

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-4 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Danh sách hồ sơ của tôi</h4>
                <p class="text-muted small mb-0">
                    Sinh viên: <strong class="text-dark"><?= hienThi($user["full_name"]) ?></strong>
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <span class="stat-pill">
                    <i class="bi bi-folder2"></i> Tổng hồ sơ: <strong><?= $tongHoSo ?></strong>
                </span>
                <span class="stat-pill" style="background:#fffbeb; border-color:#fde68a; color:#b45309;">
                    <i class="bi bi-hourglass-split"></i> Chờ duyệt: <strong><?= $soChoDuyet ?></strong>
                </span>
                <span class="stat-pill" style="background:#dcfce7; border-color:#bbf7d0; color:#15803d;">
                    <i class="bi bi-check-circle-fill"></i> Đã duyệt: <strong><?= $soDaDuyet ?></strong>
                </span>
            </div>
        </div>

        <?php if (empty($hoso)): ?>
            <div class="text-center py-5 bg-light rounded-4 border border-dashed">
                <i class="bi bi-inbox text-info" style="font-size: 46px;"></i>
                <h5 class="fw-bold mt-3 text-dark">Bạn chưa nộp hồ sơ xin học bổng nào</h5>
                <p class="text-muted small mb-4">Hãy chọn một chiến dịch học bổng phù hợp để gửi hồ sơ đăng ký ngay hôm nay.</p>
                <a href="scholarship_apply.php" class="btn-jade">
                    <i class="bi bi-pencil-square"></i> Nộp hồ sơ học bổng ngay
                </a>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($hoso as $hs):
                    $stKey = $hs["status"];
                    $stInfo = $trangthai[$stKey] ?? [
                        "label"  => $stKey,
                        "badge"  => "bg-secondary bg-opacity-10 text-secondary border-secondary",
                        "icon"   => "bi-info-circle",
                        "border" => "#18a3c2"
                    ];
                ?>
                    <div class="application-card" style="border-left-color: <?= $stInfo["border"] ?>;">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-info bg-opacity-10 text-dark border border-info rounded-pill px-3">
                                        Hồ sơ #<?= (int)$hs["id"] ?>
                                    </span>
                                    <span class="text-muted small">
                                        <i class="bi bi-calendar3 me-1"></i>Ngày nộp: <?= hienThi($hs["created_at"]) ?>
                                    </span>
                                </div>
                                <h5 class="fw-bold mb-0" style="color: var(--lotus-dark);">
                                    <?= hienThi($hs["campaign_title"]) ?>
                                </h5>
                            </div>

                            <span class="status-tag <?= $stInfo["badge"] ?>">
                                <i class="bi <?= $stInfo["icon"] ?>"></i>
                                <?= hienThi($stInfo["label"]) ?>
                            </span>
                        </div>

                        <div class="row g-2 small text-muted mb-2">
                            <div class="col-md-6">
                                <i class="bi bi-building text-info me-1"></i>
                                <strong>Trường học:</strong> <span class="text-dark"><?= hienThi($hs["school_name"]) ?></span>
                            </div>
                            <div class="col-md-6">
                                <i class="bi bi-book text-info me-1"></i>
                                <strong>Ngành học:</strong> <span class="text-dark"><?= hienThi($hs["major"]) ?></span>
                            </div>
                        </div>

                        <?php if (!empty($hs["disbursed_amount"])): ?>
                            <div class="disburse-banner mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <i class="bi bi-cash-coin me-1"></i>
                                    <strong>Đã giải ngân học bổng:</strong>
                                    <span class="fw-bold text-success ms-1"><?= tien($hs["disbursed_amount"]) ?></span>
                                </div>
                                <div class="small">
                                    Ngày chi trả: <strong><?= hienThi($hs["disbursement_date"]) ?></strong>
                                </div>
                            </div>
                        <?php elseif ($stKey === "approved"): ?>
                            <div class="alert alert-info py-2 px-3 small mt-3 mb-0">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                Hồ sơ của bạn đã được phê duyệt và đang chờ Kiểm soát viên tài chính tiến hành giải ngân.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 pt-4 border-top">
            <a class="button-back" href="dashboard.php">
                <span class="button-back__text">Quay về trang quản lý</span>
                <span class="button-back__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" viewBox="0 0 24 24" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" stroke="currentColor" height="24" fill="none" class="svg">
                        <line y2="12" y1="12" x2="5" x1="19"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </span>
            </a>

            <a href="scholarship_apply.php" class="btn-jade">
                <i class="bi bi-plus-circle"></i> Nộp thêm hồ sơ học bổng
            </a>
        </div>

    </div>
</main>

</body>
</html>