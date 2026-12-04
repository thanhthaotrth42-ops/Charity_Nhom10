
<?php
session_start();
require_once "config.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$userId]);
$role = $stmt->fetchColumn();

if (!in_array($role, ["admin", "auditor"], true)) {
    http_response_code(403);
    exit("Bạn không có quyền xem báo cáo tài chính.");
}

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($value) {
    return number_format((float)$value, 0, ",", ".") . " VNĐ";
}

// Tổng đóng góp đã xác nhận
$tongDongGop = (float)$conn->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM donations
    WHERE status = 'confirmed'
")->fetchColumn();

// Tổng giải ngân đã ghi nhận
$tongGiaiNgan = (float)$conn->query("
    SELECT COALESCE(SUM(amount), 0)
    FROM disbursements
")->fetchColumn();

$soDu = $tongDongGop - $tongGiaiNgan;

// Số lượng hồ sơ
$tongHoSo = (int)$conn->query("
    SELECT COUNT(*) FROM scholarship_applications
")->fetchColumn();

$hoSoDaDuyet = (int)$conn->query("
    SELECT COUNT(*)
    FROM scholarship_applications
    WHERE status = 'approved'
")->fetchColumn();

// Danh sách đóng góp
$donations = $conn->query("
    SELECT d.id, u.full_name, c.title,
           d.amount, d.status, d.donated_at
    FROM donations d
    JOIN users u ON d.donor_id = u.id
    JOIN campaigns c ON d.campaign_id = c.id
    ORDER BY d.id DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

// Danh sách giải ngân
$disbursements = $conn->query("
    SELECT dis.id, u.full_name,
           s.scholarship_name,
           dis.amount, dis.disbursement_date
    FROM disbursements dis
    JOIN scholarship_applications sa
        ON dis.application_id = sa.id
    JOIN users u ON sa.student_id = u.id
    JOIN scholarships s ON dis.scholarship_id = s.id
    ORDER BY dis.id DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thống kê tài chính - Quỹ Học Bổng</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f0f5fb;
            color: #243447;
        }

        header {
            background: #1769aa;
            color: white;
            text-align: center;
            padding: 30px 15px;
        }

        main {
            max-width: 1150px;
            margin: 30px auto;
            padding: 0 15px;
        }

        h2 { color: #1769aa; }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .card, .section {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .card p {
            color: #526579;
            margin: 0 0 12px;
        }

        .card strong {
            font-size: 25px;
            color: #1769aa;
        }

        .section { margin-top: 22px; }

        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e3eaf2;
        }

        th { background: #edf5fc; }

        .confirmed { color: #18813b; font-weight: bold; }
        .pending { color: #ad7100; font-weight: bold; }
        .rejected { color: #b52c2c; font-weight: bold; }

        a {
            color: #1769aa;
            font-weight: bold;
            display: inline-block;
            margin: 20px 0;
        }

        @media (max-width: 750px) {
            .stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<header>
    <h1>BÁO CÁO THỐNG KÊ TÀI CHÍNH</h1>
    <p>Quỹ Học Bổng Đồng Hành</p>
</header>

<main>
    <h2>Tổng quan quỹ</h2>

    <div class="stats">
        <div class="card">
            <p>Tổng đóng góp đã xác nhận</p>
            <strong><?= tien($tongDongGop) ?></strong>
        </div>

        <div class="card">
            <p>Tổng giải ngân đã ghi nhận</p>
            <strong><?= tien($tongGiaiNgan) ?></strong>
        </div>

        <div class="card">
            <p>Số dư tính toán</p>
            <strong><?= tien($soDu) ?></strong>
        </div>
    </div>

    <div class="section">
        <h2>Thống kê hồ sơ học bổng</h2>
        <p>Tổng số hồ sơ: <strong><?= $tongHoSo ?></strong></p>
        <p>Hồ sơ đã duyệt: <strong><?= $hoSoDaDuyet ?></strong></p>
    </div>

    <div class="section">
        <h2>Lịch sử đóng góp (20 giao dịch gần nhất)</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Người đóng góp</th>
                        <th>Chiến dịch</th>
                        <th>Số tiền</th>
                        <th>Trạng thái</th>
                        <th>Thời gian</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($donations as $d): ?>
                    <tr>
                        <td><?= (int)$d["id"] ?></td>
                        <td><?= hienThi($d["full_name"]) ?></td>
                        <td><?= hienThi($d["title"]) ?></td>
                        <td><?= tien($d["amount"]) ?></td>
                        <td class="<?= hienThi($d["status"]) ?>">
                            <?= hienThi($d["status"]) ?>
                        </td>
                        <td><?= hienThi($d["donated_at"]) ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$donations): ?>
                    <tr><td colspan="6">Chưa có đóng góp.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section">
        <h2>Lịch sử giải ngân (20 khoản gần nhất)</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Sinh viên</th>
                        <th>Học bổng</th>
                        <th>Số tiền</th>
                        <th>Ngày giải ngân</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($disbursements as $d): ?>
                    <tr>
                        <td><?= (int)$d["id"] ?></td>
                        <td><?= hienThi($d["full_name"]) ?></td>
                        <td><?= hienThi($d["scholarship_name"]) ?></td>
                        <td><?= tien($d["amount"]) ?></td>
                        <td><?= hienThi($d["disbursement_date"]) ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$disbursements): ?>
                    <tr><td colspan="5">Chưa có giải ngân.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p>
        <em>
            Số liệu phục vụ đồ án mô phỏng.
            Số dư chưa bao gồm các khoản thu chi khác.
        </em>
    </p>

    <a href="dashboard.php">Quay về trang quản lý</a>
</main>
</body>
</html>
