<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT role FROM users WHERE id = ?"
);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user["role"] !== "admin") {
    http_response_code(403);
    exit("Chỉ quản trị viên mới được xét duyệt hồ sơ.");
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

$loi = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        http_response_code(403);
        exit("Yêu cầu không hợp lệ.");
    }

    $application_id = filter_var(
        $_POST["application_id"] ?? null,
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    if (
        !$application_id ||
        !in_array($action, ["approve", "reject"], true)
    ) {
        $loi = "Thông tin xét duyệt không hợp lệ.";
    } else {

        $status = $action === "approve"
            ? "approved"
            : "rejected";

        $stmt = $conn->prepare(
            "UPDATE scholarship_applications
             SET status = ?
             WHERE id = ? AND status = 'pending'"
        );

        $stmt->execute([
            $status,
            $application_id
        ]);

        if ($stmt->rowCount() === 1) {
            header(
                "Location: scholarship_approve.php?success=1"
            );
            exit;
        }

        $loi = "Hồ sơ không tồn tại hoặc đã được xét duyệt.";
    }
}

$sql = "SELECT
            sa.id,
            sa.school_name,
            sa.major,
            sa.family_situation,
            sa.reason,
            sa.status,
            sa.created_at,
            u.full_name AS student_name,
            u.email AS student_email,
            c.title AS campaign_title
        FROM scholarship_applications sa
        JOIN users u ON sa.student_id = u.id
        JOIN campaigns c ON sa.campaign_id = c.id
        ORDER BY
            CASE WHEN sa.status = 'pending' THEN 0 ELSE 1 END,
            sa.created_at DESC,
            sa.id DESC";

$hoso = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$tenTrangThai = [
    "pending" => "Đang chờ xét duyệt",
    "approved" => "Đã phê duyệt",
    "rejected" => "Đã từ chối"
];

$mauTrangThai = [
    "pending" => [
        "badge" => "bg-warning bg-opacity-10 text-warning border-warning",
        "icon" => "bi-clock-history",
        "border" => "#f59e0b"
    ],
    "approved" => [
        "badge" => "bg-success bg-opacity-10 text-success border-success",
        "icon" => "bi-check-circle-fill",
        "border" => "#10b981"
    ],
    "rejected" => [
        "badge" => "bg-danger bg-opacity-10 text-danger border-danger",
        "icon" => "bi-x-circle-fill",
        "border" => "#ef4444"
    ]
];

$soChoDuyet = count(array_filter($hoso, fn($item) => $item["status"] === "pending"));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xét Duyệt Hồ Sơ Học Bổng - Quỹ Học Bổng Đồng Hành</title>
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
        /* Thanh Header đồng bộ tông xanh ngọc */
        .top-banner {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            padding: 32px 0 65px;
            box-shadow: 0 4px 20px rgba(14, 130, 136, 0.2);
        }
        /* Khung nội dung chính nổi lên trên banner */
        .content-card {
            margin-top: -42px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #d5f5ff;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.1);
            padding: 32px;
        }
        /* Thẻ thống kê nhỏ */
        .stat-pill {
            background: var(--lotus-soft);
            border: 1px solid #b8eef7;
            color: var(--lotus-dark);
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        /* Thẻ từng hồ sơ sinh viên */
        .application-card {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-left: 5px solid var(--lotus-primary);
            border-radius: 14px;
            padding: 24px;
            transition: all 0.25s ease;
            overflow-wrap: anywhere;
        }
        .application-card:hover {
            background: #ffffff;
            border-color: var(--lotus-primary);
            box-shadow: 0 10px 25px rgba(24, 163, 194, 0.12);
            transform: translateY(-2px);
        }
        .meta-box {
            background: #ffffff;
            border: 1px solid #e2f3f7;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
        }
        .narrative-box {
            background: #ffffff;
            border: 1px solid #e2f3f7;
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 14px;
            line-height: 1.6;
        }

        /* =========================================================
           CÁC NÚT BẤM HÀNH ĐỘNG ĐỒNG BỘ HỆ THỐNG
           ========================================================= */
        .btn-approve {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 10px 22px;
            border: none;
            border-radius: 6px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.28);
            transition: all 0.25s ease;
        }
        .btn-approve:hover {
            background: linear-gradient(90deg, #18a3c2 0%, #00d4ff 100%);
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.42);
            transform: translateY(-1px);
        }
        .btn-approve:active {
            transform: translateY(2px);
        }

        .btn-reject {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 10px 20px;
            border: 1px solid #fecaca;
            border-radius: 6px;
            background: #fef2f2;
            color: #dc2626;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .btn-reject:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.28);
        }
        .btn-reject:active {
            transform: translateY(2px);
        }

        /* Nút Quay về trang quản lý (Trượt icon liền mạch không đường kẻ) */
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
            background: linear-gradient(90deg,  #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .button-back:hover .button-back__text {
            color: transparent;
        }
        .button-back:hover .button-back__icon {
            width: 193px;
            transform: translateX(0);
        }
        .button-back:active {
            transform: translateY(2px);
            box-shadow: 0 2px 6px rgba(24, 163, 194, 0.3);
        }

        @media (max-width: 600px) {
            .content-card {
                padding: 20px;
            }
            .application-card {
                padding: 18px;
            }
        }
    </style>
</head>
<body>

<!-- BANNER TRÊN CÙNG -->
<header class="top-banner">
    <div class="container" style="max-width: 1000px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-mortarboard-fill me-2 text-warning"></i> XÉT DUYỆT HỒ SƠ HỌC BỔNG
                </div>
                <p class="mb-0 text-white-50 small">Quản trị viên – Quỹ Học Bổng Đồng Hành</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-grid-1x2 me-1"></i> Bảng điều khiển
                </a>
            </div>
        </div>
    </div>
</header>

<!-- NỘI DUNG CHÍNH -->
<main class="container mb-5" style="max-width: 1000px;">
    <div class="content-card">

        <!-- Tiêu đề & Thống kê -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-4 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Danh sách hồ sơ sinh viên</h4>
                <p class="text-muted small mb-0">Xem xét thông tin học tập, hoàn cảnh gia đình và lý do đăng ký nhận hỗ trợ</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <div class="stat-pill">
                    <i class="bi bi-folder2-open"></i>
                    <span>Tổng hồ sơ: <strong><?= count($hoso) ?></strong></span>
                </div>
                <div class="stat-pill" style="background: #fffbeb; border-color: #fde68a; color: #b45309;">
                    <i class="bi bi-hourglass-split"></i>
                    <span>Chờ duyệt: <strong><?= $soChoDuyet ?></strong></span>
                </div>
            </div>
        </div>

        <!-- Thông báo thành công / lỗi -->
        <?php if (isset($_GET["success"])): ?>
            <div class="alert alert-success d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div>Xét duyệt hồ sơ thành công!</div>
            </div>
        <?php endif; ?>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= hienThi($loi) ?></div>
            </div>
        <?php endif; ?>

        <!-- Trạng thái trống -->
        <?php if (empty($hoso)): ?>
            <div class="text-center py-5 my-2 bg-light rounded-4 border border-dashed">
                <i class="bi bi-journal-x text-info" style="font-size: 46px;"></i>
                <h5 class="fw-bold mt-3 text-dark">Chưa có hồ sơ xin học bổng nào</h5>
                <p class="text-muted small mb-0">Danh sách hồ sơ sinh viên đăng ký sẽ hiển thị tại đây.</p>
            </div>
        <?php endif; ?>

        <!-- Danh sách thẻ hồ sơ -->
        <div class="d-flex flex-column gap-4">
            <?php foreach ($hoso as $hs): ?>
                <?php
                    $st = $hs["status"];
                    $styleSt = $mauTrangThai[$st] ?? [
                        "badge" => "bg-secondary bg-opacity-10 text-secondary border-secondary",
                        "icon" => "bi-info-circle",
                        "border" => "#18a3c2"
                    ];
                ?>
                <div class="application-card" style="border-left-color: <?= $styleSt["border"] ?>;">
                    
                    <!-- Header từng hồ sơ -->
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-3 py-1">
                                    Hồ sơ #<?= (int)$hs["id"] ?>
                                </span>
                                <span class="badge <?= $styleSt["badge"] ?> border rounded-pill px-3 py-1">
                                    <i class="bi <?= $styleSt["icon"] ?> me-1"></i>
                                    <?= hienThi($tenTrangThai[$st] ?? $st) ?>
                                </span>
                            </div>
                            <h5 class="fw-bold mb-0 mt-1" style="color: var(--lotus-dark);">
                                <?= hienThi($hs["student_name"]) ?>
                            </h5>
                            <div class="text-muted small mt-1">
                                <i class="bi bi-envelope me-1 text-info"></i><?= hienThi($hs["student_email"]) ?>
                                <span class="mx-2">•</span>
                                <i class="bi bi-calendar3 me-1"></i>Ngày nộp: <?= hienThi($hs["created_at"]) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Thông tin học tập & Chiến dịch (3 cột) -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <div class="meta-box h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-award text-warning me-1"></i> Chiến dịch đăng ký</div>
                                <div class="fw-semibold text-dark"><?= hienThi($hs["campaign_title"]) ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="meta-box h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-building text-info me-1"></i> Trường học</div>
                                <div class="fw-semibold text-dark"><?= hienThi($hs["school_name"]) ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="meta-box h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-book text-primary me-1"></i> Ngành học</div>
                                <div class="fw-semibold text-dark"><?= hienThi($hs["major"]) ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Hoàn cảnh gia đình & Lý do xin học bổng (2 cột) -->
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <div class="narrative-box h-100">
                                <div class="fw-semibold text-dark mb-1">
                                    <i class="bi bi-house-heart text-danger me-1"></i> Hoàn cảnh gia đình:
                                </div>
                                <div class="text-secondary"><?= nl2br(hienThi($hs["family_situation"])) ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="narrative-box h-100">
                                <div class="fw-semibold text-dark mb-1">
                                    <i class="bi bi-chat-left-quote text-info me-1"></i> Lý do xin học bổng:
                                </div>
                                <div class="text-secondary"><?= nl2br(hienThi($hs["reason"])) ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Form nút hành động (Chỉ hiện khi đang chờ duyệt) -->
                    <?php if ($hs["status"] === "pending"): ?>
                        <form method="POST" class="d-flex flex-wrap gap-2 pt-2">
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= hienThi($_SESSION["csrf_token"]) ?>"
                            >
                            <input
                                type="hidden"
                                name="application_id"
                                value="<?= (int)$hs["id"] ?>"
                            >

                            <button
                                class="btn-approve"
                                type="submit"
                                name="action"
                                value="approve"
                                onclick="return confirm('Bạn có chắc muốn phê duyệt hồ sơ này?')"
                            >
                                <i class="bi bi-check-lg"></i> Phê duyệt
                            </button>

                            <button
                                class="btn-reject"
                                type="submit"
                                name="action"
                                value="reject"
                                onclick="return confirm('Bạn có chắc muốn từ chối hồ sơ này?')"
                            >
                                <i class="bi bi-x-lg"></i> Từ chối
                            </button>
                        </form>
                    <?php endif; ?>

                </div>
            <?php endforeach; ?>
        </div>

        <!-- Nút quay về trang quản lý -->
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