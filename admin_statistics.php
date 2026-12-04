<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config.php";

//Kiem tra admin va kiem toan
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION["user_id"]]);
$nguoidung = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$nguoidung || !in_array($nguoidung["role"], ["admin", "auditor"], true)) {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang này.");
}

function thongKe($conn, $sql) {
    $stmt = $conn->query($sql);
    return $stmt->fetchColumn();
}

function hienThi($giatri) {
    return htmlspecialchars((string)$giatri, ENT_QUOTES, "UTF-8");
}

function tien($sotien) {
    return number_format((float)$sotien, 0, ",", ".") . " VNĐ";
}

//Tong so tk
$tongTaiKhoan = (int)thongKe($conn, "SELECT COUNT(*) FROM users");

// Tong so chien dich
$tongChienDich = (int)thongKe($conn, "SELECT COUNT(*) FROM campaigns");
$chienDichDaDuyet = (int)thongKe($conn, "SELECT COUNT(*) FROM campaigns WHERE status = 'approved'");

// Tong so ho so
$tongHoSo = (int)thongKe($conn, "SELECT COUNT(*) FROM scholarship_applications");
$hoSoDaDuyet = (int)thongKe($conn, "SELECT COUNT(*) FROM scholarship_applications WHERE status = 'approved'");

//Tong tien dong gop
$tongDongGop = (float)thongKe(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) FROM donations WHERE status = 'confirmed'"
);

//Tong tien giai ngan va so sv nhan
$tongGiaiNgan = (float)thongKe(
    $conn,
    "SELECT COALESCE(SUM(amount), 0) FROM disbursements"
);
$soSinhVienNhan = (int)thongKe(
    $conn,
    "SELECT COUNT(DISTINCT sa.student_id)
     FROM disbursements d
     JOIN scholarship_applications sa ON d.application_id = sa.id"
);

//Cac khoan thu khac (khong thuoc donations)
$thuKhac = (float)thongKe(
    $conn,
    "SELECT COALESCE(SUM(amount), 0)
     FROM financial_ledger
     WHERE entry_type = 'income' AND donation_id IS NULL"
);

//Tong chi lay duy nhat tu so cai financial_ledger (da bao gom giai ngan va chi khac, tranh cong trung)
$tongChiSoCai = (float)thongKe(
    $conn,
    "SELECT COALESCE(SUM(amount), 0)
     FROM financial_ledger
     WHERE entry_type = 'expense'"
);

//Tong thu, chi, so du
$tongThu = $tongDongGop + $thuKhac;
$tongChi = $tongChiSoCai > 0 ? $tongChiSoCai : $tongGiaiNgan;
$soDu = $tongThu - $tongChi;

//Danh sach chien dich va tien dong gop
$chienDich = $conn->query(
    "SELECT
        c.id,
        c.title,
        c.target_amount,
        c.status,
        COALESCE(SUM(CASE WHEN d.status = 'confirmed' THEN d.amount ELSE 0 END), 0) AS received_amount
     FROM campaigns c
     LEFT JOIN donations d ON d.campaign_id = c.id
     GROUP BY c.id, c.title, c.target_amount, c.status
     ORDER BY c.id DESC"
)->fetchAll(PDO::FETCH_ASSOC);

//Ls dong gop
$donations = $conn->query(
    "SELECT d.id, u.full_name, c.title,
            d.amount, d.status, d.donated_at
     FROM donations d
     JOIN users u ON d.donor_id = u.id
     JOIN campaigns c ON d.campaign_id = c.id
     ORDER BY d.id DESC
     LIMIT 20"
)->fetchAll(PDO::FETCH_ASSOC);

//Ls giai ngan
$disbursements = $conn->query(
    "SELECT dis.id, u.full_name,
            s.scholarship_name,
            dis.amount, dis.disbursement_date
     FROM disbursements dis
     JOIN scholarship_applications sa ON dis.application_id = sa.id
     JOIN users u ON sa.student_id = u.id
     LEFT JOIN scholarships s ON dis.scholarship_id = s.id
     ORDER BY dis.id DESC
     LIMIT 20"
)->fetchAll(PDO::FETCH_ASSOC);

$trangThai = [
    "pending" => "Chờ duyệt",
    "approved" => "Đã duyệt",
    "rejected" => "Từ chối",
    "closed" => "Đã đóng"
];

$mauTrangThai = [
    "pending" => "bg-warning bg-opacity-10 text-warning border-warning",
    "approved" => "bg-success bg-opacity-10 text-success border-success",
    "rejected" => "bg-danger bg-opacity-10 text-danger border-danger",
    "closed" => "bg-secondary bg-opacity-10 text-secondary border-secondary"
];

$trangThaiQuyenGop = [
    "pending" => ["Chờ xác nhận", "bg-warning bg-opacity-10 text-warning border-warning"],
    "confirmed" => ["Đã xác nhận", "bg-success bg-opacity-10 text-success border-success"],
    "rejected" => ["Từ chối", "bg-danger bg-opacity-10 text-danger border-danger"]
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thống Kê Tài Chính & Quỹ - Quỹ Học Bổng Đồng Hành</title>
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
        .stat-box {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-radius: 14px;
            padding: 20px;
            height: 100%;
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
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
            overflow-wrap: anywhere;
        }
        .highlight-balance .stat-value {
            color: #ffffff;
        }

        /* bang dl */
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
        .note-box {
            background: #f0f9ff;
            border: 1px solid #bae6fd;
            border-left: 4px solid var(--lotus-primary);
            border-radius: 12px;
            padding: 16px 20px;
            font-size: 14px;
            line-height: 1.65;
            color: #334155;
        }

        /* nut quay ve */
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
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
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
        }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1180px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-bar-chart-line-fill me-2 text-warning"></i> THỐNG KÊ TÀI CHÍNH & QUỸ HỌC BỔNG
                </div>
                <p class="mb-0 text-white-50 small">Quỹ Học Bổng Đồng Hành – Báo cáo tổng hợp nguồn thu, giải ngân, tiến độ chiến dịch và giao dịch gần nhất</p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-light btn-sm rounded-pill px-3 fw-semibold text-dark">
                    <i class="bi bi-grid-1x2 me-1"></i> Bảng điều khiển
                </a>
            </div>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1180px;">
    <div class="content-card">

        <div class="pb-3 mb-4 border-bottom">
            <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Tổng quan hoạt động & Tài chính</h4>
            <p class="text-muted small mb-0">Số liệu cập nhật trực tiếp từ hệ thống quản lý quỹ và sổ cái giao dịch</p>
        </div>

        <!--quy mo va ho so-->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-4 col-lg">
                <div class="stat-box">
                    <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="stat-label">Tổng tài khoản</div>
                        <div class="stat-value"><?= $tongTaiKhoan ?></div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg">
                <div class="stat-box">
                    <div class="stat-icon"><i class="bi bi-megaphone-fill"></i></div>
                    <div>
                        <div class="stat-label">Chiến dịch (Đã duyệt / Tổng)</div>
                        <div class="stat-value" style="color:#15803d;"><?= $chienDichDaDuyet ?> / <?= $tongChienDich ?></div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg">
                <div class="stat-box">
                    <div class="stat-icon" style="background:#e0f2fe; color:#0284c7;"><i class="bi bi-folder2-open"></i></div>
                    <div>
                        <div class="stat-label">Tổng hồ sơ học bổng</div>
                        <div class="stat-value" style="color:#0369a1;"><?= $tongHoSo ?></div>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-6 col-lg">
                <div class="stat-box">
                    <div class="stat-icon" style="background:#dcfce7; color:#16a34a;"><i class="bi bi-file-earmark-check-fill"></i></div>
                    <div>
                        <div class="stat-label">Hồ sơ đã duyệt</div>
                        <div class="stat-value" style="color:#15803d;"><?= $hoSoDaDuyet ?></div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg">
                <div class="stat-box">
                    <div class="stat-icon" style="background:#fef3c7; color:#d97706;"><i class="bi bi-mortarboard-fill"></i></div>
                    <div>
                        <div class="stat-label">Sinh viên đã giải ngân</div>
                        <div class="stat-value" style="color:#b45309;"><?= $soSinhVienNhan ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!--chi so tien-->
        <div class="row g-3 mb-5">
            <div class="col-sm-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon" style="background:#dcfce7; color:#16a34a;"><i class="bi bi-heart-fill"></i></div>
                    <div>
                        <div class="stat-label">Đóng góp đã xác nhận</div>
                        <div class="stat-value" style="color:#15803d; font-size:19px;"><?= tien($tongDongGop) ?></div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon" style="background:#e0f2fe; color:#0284c7;"><i class="bi bi-arrow-down-left-circle-fill"></i></div>
                    <div>
                        <div class="stat-label">Tổng thu ghi nhận</div>
                        <div class="stat-value" style="color:#0369a1; font-size:19px;"><?= tien($tongThu) ?></div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-box">
                    <div class="stat-icon" style="background:#fee2e2; color:#dc2626;"><i class="bi bi-arrow-up-right-circle-fill"></i></div>
                    <div>
                        <div class="stat-label">Tổng chi (Giải ngân: <?= tien($tongGiaiNgan) ?>)</div>
                        <div class="stat-value" style="color:#b91c1c; font-size:19px;"><?= tien($tongChi) ?></div>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="stat-box highlight-balance">
                    <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
                    <div>
                        <div class="stat-label">Số dư quỹ theo dữ liệu</div>
                        <div class="stat-value" style="font-size:20px;"><?= tien($soDu) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- bang thong ke-->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color: var(--lotus-dark);">
                <i class="bi bi-table me-2"></i>Thống kê chi tiết theo chiến dịch
            </h5>
        </div>

        <div class="table-responsive table-custom mb-5">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th style="width: 70px;">ID</th>
                        <th>Tên chiến dịch</th>
                        <th>Mục tiêu</th>
                        <th>Đã đóng góp</th>
                        <th style="min-width: 150px;">Tiến độ</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($chienDich)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-1"></i>
                                Chưa có chiến dịch nào trong hệ thống.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($chienDich as $cd): ?>
                            <?php
                                $target = (float)$cd["target_amount"];
                                $received = (float)$cd["received_amount"];
                                $percent = $target > 0 ? min(100, round(($received / $target) * 100, 1)) : 0;
                                $stKey = $cd["status"];
                                $badgeClass = $mauTrangThai[$stKey] ?? "bg-secondary bg-opacity-10 text-secondary border-secondary";
                            ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$cd["id"] ?></td>
                                <td class="fw-semibold text-dark"><?= hienThi($cd["title"]) ?></td>
                                <td class="text-muted text-nowrap"><?= tien($target) ?></td>
                                <td class="fw-bold text-success text-nowrap"><?= tien($received) ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 7px; background-color: #e2f3f7;">
                                            <div class="progress-bar" role="progressbar"
                                                 style="width: <?= $percent ?>%; background: linear-gradient(90deg, #18a3c2, #0e8288);"></div>
                                        </div>
                                        <span class="small fw-semibold text-muted" style="min-width: 42px;"><?= $percent ?>%</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-tag <?= $badgeClass ?>">
                                        <?= hienThi($trangThai[$stKey] ?? $stKey) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ls dong gop -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color: var(--lotus-dark);">
                <i class="bi bi-heart-pulse me-2"></i>Lịch sử đóng góp (20 giao dịch gần nhất)
            </h5>
        </div>

        <div class="table-responsive table-custom mb-5">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th style="width: 75px;">Mã</th>
                        <th>Người đóng góp</th>
                        <th>Chiến dịch</th>
                        <th>Số tiền</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($donations)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">Chưa có giao dịch đóng góp nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($donations as $d):
                            $st = $d["status"];
                            [$stLabel, $stBadge] = $trangThaiQuyenGop[$st] ?? [$st, "bg-secondary bg-opacity-10 text-secondary border-secondary"];
                        ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$d["id"] ?></td>
                                <td class="fw-semibold text-dark"><?= hienThi($d["full_name"]) ?></td>
                                <td class="small text-muted"><?= hienThi($d["title"]) ?></td>
                                <td class="fw-bold text-success text-nowrap"><?= tien($d["amount"]) ?></td>
                                <td>
                                    <span class="status-tag <?= $stBadge ?>"><?= hienThi($stLabel) ?></span>
                                </td>
                                <td class="small text-muted text-nowrap"><?= hienThi($d["donated_at"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ls giai ngan -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0" style="color: var(--lotus-dark);">
                <i class="bi bi-cash-stack me-2"></i>Lịch sử giải ngân (20 khoản gần nhất)
            </h5>
        </div>

        <div class="table-responsive table-custom mb-4">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th style="width: 75px;">Mã</th>
                        <th>Sinh viên thụ hưởng</th>
                        <th>Suất học bổng</th>
                        <th>Số tiền</th>
                        <th>Ngày giải ngân</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($disbursements)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Chưa có khoản giải ngân nào.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($disbursements as $dis): ?>
                            <tr>
                                <td class="fw-bold text-muted">#<?= (int)$dis["id"] ?></td>
                                <td class="fw-semibold text-dark"><?= hienThi($dis["full_name"]) ?></td>
                                <td class="small text-muted"><?= hienThi($dis["scholarship_name"] ?? "Học bổng") ?></td>
                                <td class="fw-bold text-primary text-nowrap"><?= tien($dis["amount"]) ?></td>
                                <td class="small text-muted text-nowrap"><?= hienThi($dis["disbursement_date"]) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ghi chu -->
        <div class="note-box">
            <div class="fw-bold mb-1" style="color: var(--lotus-dark);">
                <i class="bi bi-info-circle-fill me-1"></i> Ghi chú đối soát số liệu:
            </div>
            Các số liệu được truy vấn trực tiếp từ cơ sở dữ liệu. Khoản đóng góp chỉ được tính khi đã xác nhận. Dữ liệu giải ngân được lấy từ bảng <code>disbursements</code> và được ghi nhận đồng bộ vào sổ cái <code>financial_ledger</code>. Số dư là số liệu tổng hợp trong hệ thống, không thay thế việc đối chiếu với số dư ngân hàng thực tế. Các giao dịch mô phỏng chỉ phục vụ kiểm thử đồ án.
        </div>

        <!-- nut quay ve -->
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