<?php
session_start();
require_once "config.php";

function hienThi($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

if (!isset($_SESSION["user_id"]) || !in_array($_SESSION["role"] ?? "", ["admin", "auditor"])) {
    header("Location: login.php");
    exit;
}

$msg = "";
$err = "";

// 1. Thêm hoặc cập nhật phần thưởng vòng quay
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_prize"])) {
    $prizeId = (int)($_POST["prize_id"] ?? 0);
    $prizeName = trim($_POST["prize_name"] ?? "");
    $prizeType = $_POST["prize_type"] ?? "gift";
    $weight = max(1, (int)($_POST["weight"] ?? 10));
    $quantity = (int)($_POST["quantity"] ?? -1);
    $colorHex = trim($_POST["color_hex"] ?? "#18a3c2");
    $isActive = isset($_POST["is_active"]) ? 1 : 0;

    if ($prizeName === "") {
        $err = "Tên phần thưởng không được để trống.";
    } else {
        if ($prizeId > 0) {
            $stmt = $conn->prepare("
                UPDATE wheel_prizes 
                SET prize_name = ?, prize_type = ?, weight = ?, quantity = ?, color_hex = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([$prizeName, $prizeType, $weight, $quantity, $colorHex, $isActive, $prizeId]);
            $msg = "Đã cập nhật phần thưởng #$prizeId!";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO wheel_prizes (prize_name, prize_type, weight, quantity, color_hex, is_active) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$prizeName, $prizeType, $weight, $quantity, $colorHex, $isActive]);
            $msg = "Đã thêm phần thưởng mới vào vòng quay!";
        }
    }
}

// 2. Xóa phần thưởng
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_prize"])) {
    $delId = (int)($_POST["prize_id"] ?? 0);
    $conn->prepare("DELETE FROM wheel_prizes WHERE id = ?")->execute([$delId]);
    $msg = "Đã xóa phần thưởng khỏi vòng quay.";
}

// 3. Thêm thử thách mới
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_challenge"])) {
    $cTitle = trim($_POST["c_title"] ?? "");
    $cDesc = trim($_POST["c_desc"] ?? "");
    $cPoints = max(5, (int)($_POST["c_points"] ?? 20));

    if ($cTitle !== "" && $cDesc !== "") {
        $conn->prepare("INSERT INTO challenges (title, description, reward_points, created_by) VALUES (?, ?, ?, ?)")
             ->execute([$cTitle, $cDesc, $cPoints, $_SESSION["user_id"]]);
        $msg = "Đã tạo thử thách mới thành công!";
    }
}

// 4. Đánh dấu đã trao quà cho sinh viên
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["mark_claimed"])) {
    $spinId = (int)($_POST["spin_id"] ?? 0);
    $conn->prepare("UPDATE spin_history SET status = 'claimed' WHERE id = ?")->execute([$spinId]);
    $msg = "Đã xác nhận trao quà cho lượt quay #$spinId.";
}

$prizes = $conn->query("SELECT * FROM wheel_prizes ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$challenges = $conn->query("SELECT * FROM challenges ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$winners = $conn->query("
    SELECT sh.*, u.full_name, u.email 
    FROM spin_history sh 
    JOIN users u ON sh.student_id = u.id 
    ORDER BY sh.id DESC LIMIT 25
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cấu Hình Thử Thách & Vòng Quay Thưởng</title>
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
            font-weight: 600;
            font-size: 14px;
            padding: 9px 18px;
            border-radius: 50px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .content-card {
            margin-top: -42px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #d5f5ff;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.1);
            padding: 32px;
        }
        .sub-box {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-radius: 16px;
            overflow: hidden;
        }
        .sub-box-header {
            background: #164d7a;
            color: #ffffff;
            font-weight: 600;
            font-size: 15px;
            padding: 13px 20px;
        }
        .table-custom {
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #cbd5e1;
        }
        .table-custom thead th {
            background: #164d7a;
            color: #ffffff;
            font-size: 12.5px;
            text-transform: uppercase;
            padding: 12px 14px;
            border: none;
        }
        .table-custom tbody td {
            padding: 11px 14px;
            font-size: 13.5px;
            vertical-align: middle;
            border-bottom: 1px solid #d5f5ff;
        }
        .btn-lotus {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 9px 18px;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.25s ease;
        }
        .btn-lotus:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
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
        }
        .button-back, .button-back__icon, .button-back__text { transition: all 0.3s ease; }
        .button-back .button-back__text { transform: translateX(18px); color: #fff; font-weight: 600; font-size: 14px; }
        .button-back .button-back__icon { position: absolute; transform: translateX(154px); height: 100%; width: 39px; display: flex; align-items: center; justify-content: center; }
        .button-back .svg { width: 20px; stroke: #fff; }
        .button-back:hover { background: linear-gradient(90deg, #16597a 0%, #2e539d 100%); }
        .button-back:hover .button-back__text { color: transparent; }
        .button-back:hover .button-back__icon { width: 193px; transform: translateX(0); }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1180px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-sliders me-2 text-warning"></i> QUẢN LÝ PHẦN THƯỞNG & THỬ THÁCH
                </div>
                <p class="mb-0 text-white-50 small">Chỉnh sửa các ô phần thưởng trên Vòng quay may mắn, tỷ lệ trúng và nhiệm vụ tích điểm sinh viên</p>
            </div>
            <a href="dashboard.php" class="btn-dashboard-top">
                <i class="bi bi-grid-1x2"></i> Bảng điều khiển
            </a>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1180px;">
    <div class="content-card">
        <?php if ($msg): ?>
            <div class="alert alert-success small mb-4"><i class="bi bi-check-circle-fill me-2"></i><?= hienThi($msg) ?></div>
        <?php endif; ?>
        <?php if ($err): ?>
            <div class="alert alert-danger small mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= hienThi($err) ?></div>
        <?php endif; ?>

        <!-- PHẦN 1: THÊM Ô PHẦN THƯỞNG VÒNG QUAY -->
        <div class="sub-box mb-4">
            <div class="sub-box-header">
                <i class="bi bi-plus-circle-fill me-2 text-warning"></i>Thêm Phần Thưởng Mới Vào Vòng Quay
            </div>
            <div class="p-4">
                <form method="POST" class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tên phần thưởng <span class="text-danger">*</span></label>
                        <input type="text" name="prize_name" class="form-control" placeholder="VD: Học bổng khuyến khích 500k" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Loại quà</label>
                        <select name="prize_type" class="form-select">
                            <option value="gift">Quà hiện vật</option>
                            <option value="voucher">Suất học bổng</option>
                            <option value="points">Cộng điểm (+30)</option>
                            <option value="luck">Chúc may mắn</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Tỷ lệ (Trọng số)</label>
                        <input type="number" name="weight" class="form-control" value="15" min="1" max="100">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Số lượng (-1 = Vô hạn)</label>
                        <input type="number" name="quantity" class="form-control" value="10" min="-1">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label small fw-semibold">Màu ô</label>
                        <input type="color" name="color_hex" class="form-control form-control-color w-100" value="#18a3c2">
                    </div>
                    <div class="col-md-1">
                        <input type="hidden" name="is_active" value="1">
                        <button type="submit" name="save_prize" class="btn-lotus w-100">Thêm</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- PHẦN 2: CHỈNH SỬA TRỰC TIẾP CÁC Ô PHẦN THƯỞNG -->
        <h5 class="fw-bold mb-3" style="color: var(--lotus-navy);">
            <i class="bi bi-gift-fill text-info me-2"></i>Danh sách ô phần thưởng trên vòng quay (Chỉnh sửa trực tiếp)
        </h5>
        <div class="table-responsive table-custom mb-5">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tên phần thưởng</th>
                        <th>Loại</th>
                        <th style="width: 110px;">Trọng số</th>
                        <th style="width: 120px;">Số lượng</th>
                        <th style="width: 80px;">Màu</th>
                        <th>Hiển thị</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prizes as $p): ?>
                        <tr>
                            <form method="POST">
                                <input type="hidden" name="prize_id" value="<?= (int)$p["id"] ?>">
                                <td class="fw-bold text-muted">#<?= (int)$p["id"] ?></td>
                                <td>
                                    <input type="text" name="prize_name" class="form-control form-control-sm fw-semibold" value="<?= hienThi($p["prize_name"]) ?>" required>
                                </td>
                                <td>
                                    <select name="prize_type" class="form-select form-select-sm">
                                        <option value="gift" <?= $p["prize_type"] === "gift" ? "selected" : "" ?>>Quà hiện vật</option>
                                        <option value="voucher" <?= $p["prize_type"] === "voucher" ? "selected" : "" ?>>Học bổng</option>
                                        <option value="points" <?= $p["prize_type"] === "points" ? "selected" : "" ?>>Cộng điểm</option>
                                        <option value="luck" <?= $p["prize_type"] === "luck" ? "selected" : "" ?>>May mắn</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" name="weight" class="form-control form-control-sm" value="<?= (int)$p["weight"] ?>" min="1">
                                </td>
                                <td>
                                    <input type="number" name="quantity" class="form-control form-control-sm" value="<?= (int)$p["quantity"] ?>" min="-1">
                                </td>
                                <td>
                                    <input type="color" name="color_hex" class="form-control form-control-color form-control-sm" value="<?= hienThi($p["color_hex"]) ?>">
                                </td>
                                <td class="text-center">
                                    <input type="checkbox" name="is_active" class="form-check-input" <?= $p["is_active"] ? "checked" : "" ?>>
                                </td>
                                <td class="text-nowrap">
                                    <button type="submit" name="save_prize" class="btn btn-sm text-white fw-semibold" style="background: #0e8288;">
                                        <i class="bi bi-save"></i> Lưu
                                    </button>
                                    <button type="submit" name="delete_prize" class="btn btn-sm btn-outline-danger" onclick="return confirm('Xóa ô phần thưởng này?');">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- PHẦN 3: TẠO THỬ THÁCH & DANH SÁCH TRÚNG THƯỞNG -->
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="sub-box h-100">
                    <div class="sub-box-header">
                        <i class="bi bi-flag-fill me-2 text-warning"></i>Tạo Thử Thách Tích Điểm Mới
                    </div>
                    <div class="p-4">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Tên thử thách</label>
                                <input type="text" name="c_title" class="form-control" required placeholder="VD: Tham gia buổi tọa đàm hướng nghiệp">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Mô tả yêu cầu</label>
                                <textarea name="c_desc" class="form-control" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Điểm thưởng khi hoàn thành</label>
                                <input type="number" name="c_points" class="form-control" value="20" min="5" step="5">
                            </div>
                            <button type="submit" name="add_challenge" class="btn-lotus w-100">
                                <i class="bi bi-plus-circle"></i> Đăng thử thách
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <h6 class="fw-bold mb-2" style="color: var(--lotus-navy);">
                    <i class="bi bi-trophy-fill text-warning me-2"></i>Danh sách sinh viên quay trúng thưởng
                </h6>
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Sinh viên</th>
                                <th>Phần thưởng</th>
                                <th>Thời gian</th>
                                <th>Xác nhận trao quà</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($winners)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-4">Chưa có sinh viên nào quay thưởng.</td></tr>
                            <?php else: ?>
                                <?php foreach ($winners as $w): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= hienThi($w["full_name"]) ?></div>
                                            <div class="small text-muted"><?= hienThi($w["email"]) ?></div>
                                        </td>
                                        <td class="fw-bold text-primary"><?= hienThi($w["prize_name"]) ?></td>
                                        <td class="small text-muted"><?= date("d/m/Y H:i", strtotime($w["spun_at"])) ?></td>
                                        <td>
                                            <?php if ($w["status"] === "claimed"): ?>
                                                <span class="badge bg-success">Đã trao quà</span>
                                            <?php else: ?>
                                                <form method="POST">
                                                    <input type="hidden" name="spin_id" value="<?= (int)$w["id"] ?>">
                                                    <button type="submit" name="mark_claimed" class="btn btn-sm btn-outline-success fw-semibold">
                                                        Xác nhận trao
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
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