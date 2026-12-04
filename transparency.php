<?php
session_start();
require_once "config.php";

$daDangNhap = isset($_SESSION["user_id"]);

function hienThi($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

// 1. Tổng tiền đóng góp đã xác nhận
$tongDongGop = (float)$conn->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM donations
    WHERE status = 'confirmed'
")->fetchColumn();

// 2. Tổng thu khác từ sổ cái
$thuKhac = (float)$conn->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM financial_ledger
    WHERE entry_type = 'income' AND donation_id IS NULL
")->fetchColumn();

// 3. Tổng tiền đã giải ngân học bổng
$tongGiaiNgan = (float)$conn->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM disbursements
")->fetchColumn();

// 4. Tổng chi từ sổ cái
$chiSoCai = (float)$conn->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM financial_ledger
    WHERE entry_type = 'expense'
")->fetchColumn();

$tongThu = $tongDongGop + $thuKhac;
$tongChi = max($tongGiaiNgan, $chiSoCai);
$soDuHienTai = $tongThu - $tongChi;

// 5. Số lượt đóng góp & số sinh viên đã nhận học bổng
$soLuotQuyenGop = (int)$conn->query("
    SELECT COUNT(*) FROM donations WHERE status = 'confirmed'
")->fetchColumn();

$soSinhVienNhan = (int)$conn->query("
    SELECT COUNT(DISTINCT sa.student_id)
    FROM disbursements d
    JOIN scholarship_applications sa ON d.application_id = sa.id
")->fetchColumn();

// 6. Sao kê đóng góp công khai (30 giao dịch đã xác nhận gần nhất)
$dsQuyenGop = $conn->query("
    SELECT d.id, u.full_name AS donor_name, c.title AS campaign_title,
           d.amount, d.donated_at
    FROM donations d
    JOIN users u ON d.donor_id = u.id
    JOIN campaigns c ON d.campaign_id = c.id
    WHERE d.status = 'confirmed'
    ORDER BY d.id DESC
    LIMIT 30
")->fetchAll(PDO::FETCH_ASSOC);

// 7. Sao kê giải ngân học bổng công khai (30 khoản gần nhất)
$dsGiaiNgan = $conn->query("
    SELECT dis.id, u.full_name AS student_name, sa.school_name,
           c.title AS campaign_title, s.scholarship_name,
           dis.amount, dis.disbursement_date
    FROM disbursements dis
    JOIN scholarship_applications sa ON dis.application_id = sa.id
    JOIN users u ON sa.student_id = u.id
    JOIN campaigns c ON sa.campaign_id = c.id
    LEFT JOIN scholarships s ON dis.scholarship_id = s.id
    ORDER BY dis.id DESC
    LIMIT 30
")->fetchAll(PDO::FETCH_ASSOC);

// 8. Báo cáo thu - chi theo từng chiến dịch
$dsChienDich = $conn->query("
    SELECT c.id, c.title, c.target_amount, c.status,
           COALESCE((SELECT SUM(d.amount) FROM donations d WHERE d.campaign_id = c.id AND d.status = 'confirmed'), 0) AS total_in,
           COALESCE((SELECT SUM(dis.amount)
                     FROM disbursements dis
                     JOIN scholarship_applications sa ON dis.application_id = sa.id
                     WHERE sa.campaign_id = c.id), 0) AS total_out
    FROM campaigns c
    WHERE c.status IN ('approved', 'closed')
    ORDER BY c.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minh Bạch Tài Chính - Quỹ Học Bổng Đồng Hành</title>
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
        /* Thanh điều hướng thẳng 1 hàng ngang */
        .navbar-custom {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid #d5f5ff;
            padding: 12px 0;
        }
        .navbar-brand {
            white-space: nowrap;
            font-size: 1.15rem;
        }
        .nav-link-custom {
            color: #334155;
            font-weight: 600;
            font-size: 14.5px;
            padding: 8px 14px !important;
            border-radius: 10px;
            white-space: nowrap !important;
            transition: all 0.2s ease;
        }
        .nav-link-custom:hover,
        .nav-link-custom.active {
            background-color: #e0f2fe;
            color: #0f172a;
        }
        .auth-link {
            color: #334155;
            font-weight: 600;
            font-size: 14.5px;
            padding: 8px 14px;
            border-radius: 10px;
            text-decoration: none;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .auth-link:hover {
            background-color: #e0f2fe;
            color: #0f172a;
        }
        .top-banner {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            padding: 38px 0 70px;
            box-shadow: 0 4px 20px rgba(14, 130, 136, 0.2);
        }
        .content-card {
            margin-top: -45px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #d5f5ff;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.1);
            padding: 32px;
        }
        .stat-box {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-radius: 14px;
            padding: 20px;
            height: 100%;
            transition: all 0.25s ease;
        }
        .stat-box:hover {
            background: #ffffff;
            border-color: var(--lotus-primary);
            box-shadow: 0 8px 22px rgba(24, 163, 194, 0.12);
            transform: translateY(-2px);
        }
        .stat-box.highlight-balance {
            background: linear-gradient(135deg, #18a3c2 0%, #1e879c 100%);
            color: #ffffff;
            border: none;
            box-shadow: 0 10px 25px rgba(14, 130, 136, 0.25);
        }
        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: var(--lotus-soft);
            color: var(--lotus-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            margin-bottom: 12px;
        }
        .highlight-balance .stat-icon {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        .stat-label {
            font-size: 13.5px;
            color: #64748b;
            font-weight: 500;
            margin-bottom: 6px;
        }
        .highlight-balance .stat-label {
            color: rgba(255, 255, 255, 0.85);
        }
        .stat-value {
            font-size: 21px;
            font-weight: 700;
            color: var(--lotus-dark);
        }
        .highlight-balance .stat-value {
            color: #ffffff;
        }
        .nav-pills-custom .nav-link {
            color: #475569;
            font-weight: 600;
            border-radius: 8px;
            padding: 9px 18px;
            border: 1px solid #cbd5e1;
            margin-right: 8px;
            background: #f8fafc;
            transition: all 0.2s ease;
        }
        .nav-pills-custom .nav-link:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            color: #ffffff;
            border-color: #16597a;
        }
        .nav-pills-custom .nav-link.active {
            background: #164d7a;
            color: #ffffff;
            border-color: #164d7a;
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
        .btn-jade {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 9px 20px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
        }
        .btn-jade:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            color: #ffffff;
        }

        /* =========================================================
           NÚT QUAY VỀ TRANG CHỦ (ĐỒNG BỘ NÚT QUAY VỀ TRANG QUẢN LÝ)
           ========================================================= */
        .button-back {
            position: relative;
            width: 185px;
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
            transform: translateX(144px);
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
            width: 183px;
            transform: translateX(0);
        }
        .button-back:active {
            transform: translateY(2px);
            box-shadow: 0 2px 6px rgba(24, 163, 194, 0.3);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container-fluid px-3 px-lg-5" style="max-width: 1320px;">
        <a class="navbar-brand fw-bold d-flex align-items-center text-nowrap" href="index.php" style="color: var(--lotus-dark);">
            <i class="bi bi-flower1 fs-4 me-2 text-info"></i> Quỹ Học Bổng Đồng Hành
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto align-items-lg-center gap-1">
                <li class="nav-item"><a class="nav-link nav-link-custom text-nowrap" href="index.php">Trang chủ</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom text-nowrap" href="index.php#ve-chung-toi">Về chúng tôi</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom text-nowrap" href="campaigns.php">Chiến dịch học bổng</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom text-nowrap" href="<?= $daDangNhap ? 'scholarship_apply.php' : 'login.php' ?>">Đăng ký học bổng</a></li>
                <li class="nav-item"><a class="nav-link nav-link-custom active text-nowrap" href="transparency.php">Minh bạch tài chính</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0 flex-shrink-0">
                <?php if ($daDangNhap): ?>
                    <a href="dashboard.php" class="btn-jade text-nowrap">
                        <i class="bi bi-grid-1x2"></i> Bảng điều khiển
                    </a>
                <?php else: ?>
                    <a href="login.php" class="auth-link text-nowrap">Đăng nhập</a>
                    <a href="donate.php" class="btn-jade text-nowrap">
                        <i class="bi bi-heart-fill"></i> Quyên góp ngay
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<header class="top-banner">
    <div class="container" style="max-width: 1180px;">
        <div class="d-inline-flex align-items-center fw-bold fs-3 mb-2">
            <i class="bi bi-shield-check me-2 text-warning"></i> BÁO CÁO MINH BẠCH TÀI CHÍNH
        </div>
        <p class="mb-0 text-white-50">
            Công khai 100% các khoản đóng góp từ mạnh thường quân và chi tiết giải ngân học bổng đến tận tay sinh viên
        </p>
    </div>
</header>

<main class="container mb-5" style="max-width: 1180px;">
    <div class="content-card">

        <!-- 4 Thẻ chỉ số tài chính công khai -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon" style="background:#dcfce7; color:#16a34a;"><i class="bi bi-arrow-down-left-circle-fill"></i></div>
                    <div class="stat-label">Tổng quỹ đã tiếp nhận</div>
                    <div class="stat-value" style="color:#15803d;"><?= tien($tongThu) ?></div>
                    <div class="small text-muted mt-1"><?= $soLuotQuyenGop ?> lượt đóng góp đã xác nhận</div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon" style="background:#fee2e2; color:#dc2626;"><i class="bi bi-arrow-up-right-circle-fill"></i></div>
                    <div class="stat-label">Tổng đã giải ngân & chi</div>
                    <div class="stat-value" style="color:#b91c1c;"><?= tien($tongChi) ?></div>
                    <div class="small text-muted mt-1">Trao tận tay <?= $soSinhVienNhan ?> sinh viên</div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-box highlight-balance">
                    <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
                    <div class="stat-label">Số dư quỹ hiện tại</div>
                    <div class="stat-value"><?= tien($soDuHienTai) ?></div>
                    <div class="small text-white-50 mt-1">Sẵn sàng cấp học bổng đợt tiếp theo</div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon"><i class="bi bi-percent"></i></div>
                    <div class="stat-label">Tỷ lệ giải ngân thực tế</div>
                    <?php $tyLe = $tongThu > 0 ? round(($tongGiaiNgan / $tongThu) * 100, 1) : 0; ?>
                    <div class="stat-value"><?= $tyLe ?>%</div>
                    <div class="small text-muted mt-1">Trên tổng nguồn thu quyên góp</div>
                </div>
            </div>
        </div>

        <!-- Thanh Tab chuyển đổi 3 bảng sao kê -->
        <ul class="nav nav-pills nav-pills-custom mb-4 pt-2" id="transparencyTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-in-btn" data-bs-toggle="pill" data-bs-target="#tab-in" type="button" role="tab">
                    <i class="bi bi-heart-fill me-1"></i> Sao kê đóng góp (<?= count($dsQuyenGop) ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-out-btn" data-bs-toggle="pill" data-bs-target="#tab-out" type="button" role="tab">
                    <i class="bi bi-mortarboard-fill me-1"></i> Sao kê giải ngân học bổng (<?= count($dsGiaiNgan) ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-camp-btn" data-bs-toggle="pill" data-bs-target="#tab-camp" type="button" role="tab">
                    <i class="bi bi-bar-chart-steps me-1"></i> Tổng hợp theo chiến dịch (<?= count($dsChienDich) ?>)
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: SAO KÊ ĐÓNG GÓP -->
            <div class="tab-pane fade show active" id="tab-in" role="tabpanel">
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 85px;">Mã GD</th>
                                <th>Mạnh thường quân</th>
                                <th>Chiến dịch ủng hộ</th>
                                <th>Số tiền đóng góp</th>
                                <th>Thời gian ghi nhận</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dsQuyenGop)): ?>
                                <tr><td colspan="5" class="text-center py-4 text-muted">Chưa có giao dịch đóng góp nào được xác nhận.</td></tr>
                            <?php else: ?>
                                <?php foreach ($dsQuyenGop as $qg): ?>
                                    <tr>
                                        <td class="fw-bold text-muted">#<?= (int)$qg["id"] ?></td>
                                        <td class="fw-semibold text-dark"><?= hienThi($qg["donor_name"]) ?></td>
                                        <td class="small text-muted"><?= hienThi($qg["campaign_title"]) ?></td>
                                        <td class="fw-bold text-success text-nowrap">+ <?= tien($qg["amount"]) ?></td>
                                        <td class="small text-muted text-nowrap"><?= hienThi($qg["donated_at"]) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: SAO KÊ GIẢI NGÂN -->
            <div class="tab-pane fade" id="tab-out" role="tabpanel">
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 85px;">Mã GN</th>
                                <th>Sinh viên nhận học bổng</th>
                                <th>Trường học</th>
                                <th>Chiến dịch / Suất học bổng</th>
                                <th>Số tiền cấp</th>
                                <th>Ngày giải ngân</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dsGiaiNgan)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Chưa có giao dịch giải ngân học bổng nào.</td></tr>
                            <?php else: ?>
                                <?php foreach ($dsGiaiNgan as $gn): ?>
                                    <tr>
                                        <td class="fw-bold text-muted">#<?= (int)$gn["id"] ?></td>
                                        <td class="fw-semibold text-dark"><?= hienThi($gn["student_name"]) ?></td>
                                        <td class="small text-muted"><?= hienThi($gn["school_name"]) ?></td>
                                        <td class="small">
                                            <div class="fw-semibold text-dark"><?= hienThi($gn["campaign_title"]) ?></div>
                                            <?php if (!empty($gn["scholarship_name"])): ?>
                                                <span class="badge bg-info bg-opacity-10 text-dark border border-info mt-1">
                                                    <?= hienThi($gn["scholarship_name"]) ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold text-primary text-nowrap">- <?= tien($gn["amount"]) ?></td>
                                        <td class="small text-muted text-nowrap"><?= hienThi($gn["disbursement_date"]) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: TỔNG HỢP THEO CHIẾN DỊCH -->
            <div class="tab-pane fade" id="tab-camp" role="tabpanel">
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th style="width: 75px;">ID</th>
                                <th>Tên chiến dịch</th>
                                <th>Mục tiêu</th>
                                <th>Tổng thu</th>
                                <th>Đã giải ngân</th>
                                <th>Tồn quỹ chiến dịch</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dsChienDich)): ?>
                                <tr><td colspan="6" class="text-center py-4 text-muted">Chưa có chiến dịch nào công khai.</td></tr>
                            <?php else: ?>
                                <?php foreach ($dsChienDich as $cd):
                                    $tonQuy = (float)$cd["total_in"] - (float)$cd["total_out"];
                                ?>
                                    <tr>
                                        <td class="fw-bold text-muted">#<?= (int)$cd["id"] ?></td>
                                        <td class="fw-semibold text-dark"><?= hienThi($cd["title"]) ?></td>
                                        <td class="text-muted text-nowrap"><?= tien($cd["target_amount"]) ?></td>
                                        <td class="fw-bold text-success text-nowrap"><?= tien($cd["total_in"]) ?></td>
                                        <td class="fw-bold text-primary text-nowrap"><?= tien($cd["total_out"]) ?></td>
                                        <td class="fw-bold text-dark text-nowrap"><?= tien($tonQuy) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-3">
            <a class="button-back" href="index.php">
                <span class="button-back__text">Quay về trang chủ</span>
                <span class="button-back__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" viewBox="0 0 24 24" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" stroke="currentColor" height="24" fill="none" class="svg">
                        <line y2="12" y1="12" x2="5" x1="19"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </span>
            </a>

            <a href="donate.php" class="btn-jade">
                <i class="bi bi-heart-fill"></i> Chung tay đóng góp cho quỹ
            </a>
        </div>

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>