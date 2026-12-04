<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config.php";

// Kiểm tra vai trò hiện tại từ cơ sở dữ liệu
$stmt = $conn->prepare(
    "SELECT full_name, role FROM users WHERE id = ? LIMIT 1"
);
$stmt->execute([$_SESSION["user_id"]]);
$nguoidung = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$nguoidung) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

$hoten = $nguoidung["full_name"];
$vaitro = $nguoidung["role"];

$_SESSION["full_name"] = $hoten;
$_SESSION["role"] = $vaitro;

$tenvaitro = [
    "student" => "Sinh viên",
    "donor" => "Mạnh thường quân",
    "organization" => "Tổ chức từ thiện",
    "admin" => "Quản trị viên",
    "auditor" => "Kiểm soát viên tài chính"
];

// Danh sách chức năng theo từng vai trò[cite: 4]
$chucnang = [
    "student" => [
        [
            "ten" => "Nộp hồ sơ xin học bổng",
            "mota" => "Điền thông tin cá nhân, hoàn cảnh và tải minh chứng học tập",
            "icon" => "bi-file-earmark-plus",
            "link" => "scholarship_apply.php"
        ],
        [
            "ten" => "Theo dõi kết quả xét duyệt",
            "mota" => "Xem trạng thái hồ sơ đã nộp và thông báo nhận học bổng",
            "icon" => "bi-clipboard-check",
            "link" => "scholarship_status.php"
        ],
        [
            "ten" => "Thử thách & Vòng quay may mắn",
            "mota" => "Hoàn thành thử thách tích điểm và quay nhận quà tặng học bổng",
            "icon" => "bi-stars",
            "link" => "student_wheel.php"
        ],
    ],

    "donor" => [
        [
            "ten" => "Xem chiến dịch quyên góp",
            "mota" => "Khám phá các chương trình học bổng đang kêu gọi tài trợ",
            "icon" => "bi-heart-pulse",
            "link" => "campaigns.php"
        ],
        [
            "ten" => "Lịch sử đóng góp",
            "mota" => "Tra cứu các giao dịch đã ủng hộ và chứng nhận đóng góp",
            "icon" => "bi-clock-history",
            "link" => "my_donations.php"
        ]
    ],

    "organization" => [
        [
            "ten" => "Tạo chiến dịch từ thiện",
            "mota" => "Khởi tạo đợt vận động gây quỹ học bổng mới",
            "icon" => "bi-plus-circle",
            "link" => "campaign_add.php"
        ],        
        [
            "ten" => "Cập nhật báo cáo thu chi",
            "mota" => "Công khai hóa đơn, chứng từ sử dụng nguồn quỹ",
            "icon" => "bi-receipt",
            "link" => "expense_report.php"
        ]
    ],

    "admin" => [
        [
            "ten" => "Quản lý tài khoản",
            "mota" => "Phân quyền, khóa/mở khóa người dùng trong hệ thống",
            "icon" => "bi-people",
            "link" => "admin_users.php"
        ],
        [
            "ten" => "Xét duyệt chiến dịch",
            "mota" => "Kiểm tra và phê duyệt các chiến dịch gây quỹ mới",
            "icon" => "bi-patch-check",
            "link" => "campaign_approve.php"
        ],
        [
            "ten" => "Xét duyệt hồ sơ học bổng",
            "mota" => "Đánh giá hồ sơ sinh viên và phê duyệt danh sách nhận quỹ",
            "icon" => "bi-mortarboard",
            "link" => "scholarship_approve.php"
        ],
        [
            "ten" => "Thống kê quỹ",
            "mota" => "Báo cáo tổng hợp nguồn thu, giải ngân và số dư quỹ",
            "icon" => "bi-bar-chart-line",
            "link" => "admin_statistics.php"
        ],
        [
            "ten" => "Đối soát sao kê ngân hàng",
            "mota" => "Nhập sao kê ngân hàng và khớp tự động các khoản đóng góp vào sổ cái",
            "icon" => "bi-bank",
            "link" => "bank_reconcile.php"
        ],
        [
            "ten" => "Quản lý vòng quay & thử thách",
            "mota" => "Chỉnh sửa phần thưởng vòng quay may mắn, tỷ lệ trúng và thử thách sinh viên",
            "icon" => "bi-gift",
            "link" => "reward_manage.php"
        ],
    ],

    "auditor" => [
        [
            "ten" => "Đối soát sao kê ngân hàng",
            "mota" => "Nhập sao kê ngân hàng và khớp tự động các khoản đóng góp vào sổ cái",
            "icon" => "bi-bank",
            "link" => "bank_reconcile.php"
        ],
        [
            "ten" => "Xác nhận khoản đóng góp",
            "mota" => "Duyệt xác thực các giao dịch chuyển khoản từ mạnh thường quân",
            "icon" => "bi-check2-circle",
            "link" => "auditor_donations.php"
        ],
        [
            "ten" => "Kiểm tra chứng từ thu chi",
            "mota" => "Rà soát tính hợp lệ của hóa đơn giải ngân từ tổ chức",
            "icon" => "bi-file-earmark-ruled",
            "link" => "auditor_expenses.php"
        ],
        [
            "ten" => "Phê duyệt giải ngân học bổng",
            "mota" => "Xác nhận chi tiền học bổng đến đúng tài khoản sinh viên",
            "icon" => "bi-cash-coin",
            "link" => "disbursement_add.php"
        ],
        [
            "ten" => "Kiểm tra sao kê tài chính",
            "mota" => "Đối chiếu báo cáo tài chính công khai định kỳ",
            "icon" => "bi-journal-check",
            "link" => "auditor_statements.php"
        ],
        [
            "ten" => "Theo dõi nhật ký giao dịch",
            "mota" => "Giám sát lịch sử biến động số dư toàn hệ thống",
            "icon" => "bi-shield-lock",
            "link" => "auditor_logs.php"
        ],
        [
            "ten" => "Quản lý vòng quay & thử thách",
            "mota" => "Chỉnh sửa phần thưởng vòng quay may mắn, tỷ lệ trúng và thử thách sinh viên",
            "icon" => "bi-gift",
            "link" => "reward_manage.php"
        ]
    ]
];

if (!isset($tenvaitro[$vaitro])) {
    http_response_code(403);
    exit("Tài khoản không có vai trò hợp lệ.");
}

function hienThi($giatri) {
    return htmlspecialchars(
        (string)$giatri,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bảng Điều Khiển - Quỹ Học Bổng Đồng Hành</title>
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
        .dashboard-card {
            margin-top: -42px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #d5f5ff;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.1);
            padding: 32px;
        }
        .role-badge {
            background-color: var(--lotus-soft);
            color: var(--lotus-dark);
            border: 1px solid #b8eef7;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 13px;
        }
        .feature-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            padding: 18px 22px;
            border-radius: 14px;
            transition: all 0.25s ease;
        }
        .feature-item:hover {
            background: #ffffff;
            border-color: var(--lotus-primary);
            box-shadow: 0 8px 20px rgba(24, 163, 194, 0.12);
            transform: translateY(-2px);
        }
        .feature-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: var(--lotus-soft);
            color: var(--lotus-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }

        /* =========================================================
           NÚT "TRUY CẬP" ĐỒNG MÀU & GRADIENT XANH NGỌC LIỀN MẠCH
           ========================================================= */
        .button {
            position: relative;
            width: 150px;
            height: 40px;
            cursor: pointer;
            display: flex;
            align-items: center;
            border: 1px solid #18a3c2;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            border-radius: 6px;
            text-decoration: none;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
        }
        .button, .button__icon, .button__text {
            transition: all 0.3s ease;
        }
        .button .button__text {
            transform: translateX(26px);
            color: #fff;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }
        .button .button__icon {
            position: absolute;
            transform: translateX(109px);
            height: 100%;
            width: 39px;
            background-color: transparent;
            border-left: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .button .svg {
            width: 22px;
            stroke: #fff;
        }
        .button:hover {
            background: linear-gradient(90deg,  #16597a 0%, #2e539d 100%);
            border-color: #18a3c2;
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .button:hover .button__text {
            color: transparent;
        }
        .button:hover .button__icon {
            width: 148px;
            transform: translateX(0);
        }
        .button:active {
            transform: translateY(2px);
            box-shadow: 0 2px 6px rgba(24, 163, 194, 0.3);
        }

        /* =========================================================
           NÚT ĐĂNG XUẤT TRÒN MỞ RỘNG KHI HOVER
           ========================================================= */
        .Btn {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            width: 42px;
            height: 42px;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition-duration: .3s;
            box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.2);
            background-color: rgb(255, 65, 65);
            text-decoration: none;
            flex-shrink: 0;
        }
        .Btn .sign {
            width: 100%;
            transition-duration: .3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .Btn .sign svg {
            width: 17px;
        }
        .Btn .sign svg path {
            fill: white;
        }
        .Btn .text {
            position: absolute;
            right: 0%;
            width: 0%;
            opacity: 0;
            color: white;
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
            transition-duration: .3s;
        }
        .Btn:hover {
            width: 135px;
            border-radius: 40px;
            transition-duration: .3s;
        }
        .Btn:hover .sign {
            width: 30%;
            transition-duration: .3s;
            padding-left: 16px;
        }
        .Btn:hover .text {
            opacity: 1;
            width: 70%;
            transition-duration: .3s;
            padding-right: 12px;
            text-align: center;
        }
        .Btn:active {
            transform: translate(2px, 2px);
        }

        @media (max-width: 600px) {
            .dashboard-card {
                padding: 20px;
            }
            .feature-item {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>

<!-- BANNER TRÊN CÙNG -->
<header class="top-banner">
    <div class="container" style="max-width: 900px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-flower1 me-2 text-warning"></i> QUỸ HỌC BỔNG ĐỒNG HÀNH
                </div>
                <p class="mb-0 text-white-50 small">Hệ thống quản lý học bổng, chiến dịch quyên góp và đối soát minh bạch</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="index.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-house-door me-1"></i> Trang chủ
                </a>

                <a href="logout.php" class="Btn" title="Đăng xuất">
                    <div class="sign">
                        <svg viewBox="0 0 512 512">
                            <path d="M377.9 105.9L500.7 228.7c7.2 7.2 11.3 17.1 11.3 27.3s-4.1 20.1-11.3 27.3L377.9 406.1c-6.4 6.4-15 9.9-24 9.9c-18.7 0-33.9-15.2-33.9-33.9l0-62.1-128 0c-17.7 0-32-14.3-32-32l0-64c0-17.7 14.3-32 32-32l128 0 0-62.1c0-18.7 15.2-33.9 33.9-33.9c9 0 17.6 3.6 24 9.9zM160 96L96 96c-17.7 0-32 14.3-32 32l0 256c0 17.7 14.3 32 32 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-64 0c-53 0-96-43-96-96L0 128C0 75 43 32 96 32l64 0c17.7 0 32 14.3 32 32s-14.3 32-32 32z"></path>
                        </svg>
                    </div>
                    <div class="text">Đăng xuất</div>
                </a>
            </div>
        </div>
    </div>
</header>

<!-- NỘI DUNG CHÍNH -->
<main class="container mb-5" style="max-width: 900px;">
    <div class="dashboard-card">
        
        <!-- Thông tin chào mừng & Vai trò -->
        <div class="d-flex flex-wrap justify-content-between align-items-center pb-4 mb-4 border-bottom gap-2">
            <div>
                <h3 class="fw-bold mb-1">Xin chào, <?= hienThi($hoten) ?>!</h3>
                <p class="text-muted small mb-0">Chào mừng bạn quay trở lại không gian làm việc của hệ thống.</p>
            </div>
            <div>
                <span class="role-badge">
                    <i class="bi bi-person-badge me-1"></i> Vai trò: <?= hienThi($tenvaitro[$vaitro]) ?>
                </span>
            </div>
        </div>

        <h5 class="fw-bold mb-3" style="color: var(--lotus-dark);">
            <i class="bi bi-grid-1x2-fill me-2"></i>Chức năng dành cho bạn
        </h5>

        <!-- Danh sách chức năng -->
        <div class="d-flex flex-column gap-3">
            <?php foreach ($chucnang[$vaitro] as $muc): ?>
                <div class="feature-item">
                    <div class="d-flex align-items-center gap-3">
                        <div class="feature-icon">
                            <i class="bi <?= hienThi($muc["icon"]) ?>"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-6 text-dark"><?= hienThi($muc["ten"]) ?></div>
                            <div class="text-muted small"><?= hienThi($muc["mota"]) ?></div>
                        </div>
                    </div>

                    <div>
                        <?php if ($muc["link"] !== null): ?>
                            <a class="button" href="<?= hienThi($muc["link"]) ?>">
                                <span class="button__text">Truy cập</span>
                                <span class="button__icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" viewBox="0 0 24 24" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" stroke="currentColor" height="24" fill="none" class="svg">
                                        <line y2="12" y1="12" x2="19" x1="5"></line>
                                        <polyline points="12 5 19 12 12 19"></polyline>
                                    </svg>
                                </span>
                            </a>
                        <?php else: ?>
                            <span class="badge bg-light text-secondary border px-3 py-2 fw-normal">
                                <i class="bi bi-hourglass-split me-1"></i> Chưa liên kết
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</main>

</body>
</html>