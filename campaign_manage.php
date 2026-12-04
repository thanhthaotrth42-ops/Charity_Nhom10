<?php
session_start();
require_once "config.php";

// Kiểm tra đăng nhập & quyền organization
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user["role"] !== "organization") {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang quản lý chiến dịch.");
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$org_id = (int)$_SESSION["user_id"];
$loi = "";
$thongbao = "";

// Xử lý hành động Đóng chiến dịch hoặc Cập nhật thông tin
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";
    $campaign_id = filter_var($_POST["campaign_id"] ?? null, FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ.";
    } elseif (!$campaign_id || $campaign_id <= 0) {
        $loi = "Mã chiến dịch không hợp lệ.";
    } else {
        try {
            if ($action === "close") {
                $stmt = $conn->prepare(
                    "UPDATE campaigns 
                     SET status = 'closed' 
                     WHERE id = ? AND organization_id = ? AND status = 'approved'"
                );
                $stmt->execute([$campaign_id, $org_id]);

                if ($stmt->rowCount() === 1) {
                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                    $thongbao = "Đã đóng chiến dịch thành công!";
                } else {
                    $loi = "Chỉ có thể đóng chiến dịch đang ở trạng thái Đã duyệt.";
                }
            } elseif ($action === "update") {
                $tieude = trim($_POST["title"] ?? "");
                $mota = trim($_POST["description"] ?? "");
                $muctieu = trim($_POST["target_amount"] ?? "");
                $ketthuc = trim($_POST["end_date"] ?? "");

                $ngayKT = DateTimeImmutable::createFromFormat("!Y-m-d", $ketthuc);

                if ($tieude === "" || $mota === "" || $muctieu === "" || $ketthuc === "") {
                    $loi = "Vui lòng nhập đầy đủ thông tin cập nhật.";
                } elseif (mb_strlen($tieude) > 200) {
                    $loi = "Tên chiến dịch không được vượt quá 200 ký tự.";
                } elseif (!preg_match('/^[0-9]+$/', $muctieu) || (float)$muctieu <= 0) {
                    $loi = "Mục tiêu quyên góp phải là số tiền lớn hơn 0.";
                } elseif (!$ngayKT || $ngayKT->format("Y-m-d") !== $ketthuc) {
                    $loi = "Ngày kết thúc không hợp lệ.";
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE campaigns 
                         SET title = ?, description = ?, target_amount = ?, end_date = ?
                         WHERE id = ? AND organization_id = ? AND status IN ('pending', 'approved')"
                    );
                    $stmt->execute([$tieude, $mota, $muctieu, $ketthuc, $campaign_id, $org_id]);

                    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                    $thongbao = "Cập nhật thông tin chiến dịch thành công!";
                }
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $loi = "Có lỗi xảy ra trong quá trình xử lý. Vui lòng thử lại.";
        }
    }
}

// Lấy danh sách chiến dịch của tổ chức hiện tại kèm số tiền đã quyên góp
$sql = "SELECT 
            c.id, c.title, c.description, c.target_amount, 
            c.start_date, c.end_date, c.status, c.created_at,
            COALESCE(SUM(CASE WHEN d.status = 'confirmed' THEN d.amount ELSE 0 END), 0) AS received_amount
        FROM campaigns c
        LEFT JOIN donations d ON d.campaign_id = c.id
        WHERE c.organization_id = ?
        GROUP BY c.id, c.title, c.description, c.target_amount, c.start_date, c.end_date, c.status, c.created_at
        ORDER BY c.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$org_id]);
$danhsach = $stmt->fetchAll(PDO::FETCH_ASSOC);

$trangThai = [
    "pending"  => ["nhan" => "Chờ duyệt", "badge" => "bg-warning bg-opacity-10 text-warning border-warning", "icon" => "bi-hourglass-split"],
    "approved" => ["nhan" => "Đang hoạt động", "badge" => "bg-success bg-opacity-10 text-success border-success", "icon" => "bi-check-circle-fill"],
    "rejected" => ["nhan" => "Bị từ chối", "badge" => "bg-danger bg-opacity-10 text-danger border-danger", "icon" => "bi-x-circle-fill"],
    "closed"   => ["nhan" => "Đã đóng", "badge" => "bg-secondary bg-opacity-10 text-secondary border-secondary", "icon" => "bi-lock-fill"]
];

function hienThi($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Chiến Dịch Từ Thiện - Quỹ Học Bổng Đồng Hành</title>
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
        .campaign-item {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-left: 5px solid var(--lotus-primary);
            border-radius: 14px;
            padding: 24px;
            transition: all 0.25s ease;
        }
        .campaign-item:hover {
            background: #ffffff;
            border-color: var(--lotus-primary);
            box-shadow: 0 10px 25px rgba(24, 163, 194, 0.12);
        }
        .btn-jade {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 9px 18px;
            border: none;
            border-radius: 6px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
        }
        .btn-jade:hover {
            color: #ffffff;
            background: linear-gradient(90deg,  #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .btn-close-camp {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            font-weight: 600;
            padding: 9px 18px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #f1f5f9;
            color: #475569;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-close-camp:hover {
            background: #475569;
            color: #ffffff;
            border-color: #475569;
        }
        .edit-panel {
            background: #ffffff;
            border: 1px dashed #8ad8e8;
            border-radius: 12px;
            padding: 20px;
            margin-top: 16px;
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
            background: linear-gradient(90deg,  #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(24, 163, 194, 0.4);
        }
        .button-back:hover .button-back__text { color: transparent; }
        .button-back:hover .button-back__icon {
            width: 193px;
            transform: translateX(0);
        }
    </style>
</head>
<body>

<header class="top-banner">
    <div class="container" style="max-width: 1050px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-kanban-fill me-2 text-warning"></i> QUẢN LÝ CHIẾN DỊCH TỪ THIỆN
                </div>
                <p class="mb-0 text-white-50 small">Theo dõi tiến độ gây quỹ, cập nhật thông tin và điều phối các chiến dịch của tổ chức</p>
            </div>
            <div>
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
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Danh sách chiến dịch của bạn (<?= count($danhsach) ?>)</h4>
                <p class="text-muted small mb-0">Cập nhật tiến độ quyên góp và điều chỉnh kế hoạch các chiến dịch đang triển khai</p>
            </div>
            <a href="campaign_add.php" class="btn-jade">
                <i class="bi bi-plus-circle"></i> Tạo chiến dịch mới
            </a>
        </div>

        <?php if ($thongbao !== ""): ?>
            <div class="alert alert-success d-flex align-items-center py-2.5 small mb-4">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div><?= hienThi($thongbao) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger d-flex align-items-center py-2.5 small mb-4">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= hienThi($loi) ?></div>
            </div>
        <?php endif; ?>

        <?php if (empty($danhsach)): ?>
            <div class="text-center py-5 my-2 bg-light rounded-4 border border-dashed">
                <i class="bi bi-folder-plus text-info" style="font-size: 46px;"></i>
                <h5 class="fw-bold mt-3 text-dark">Tổ chức chưa có chiến dịch nào</h5>
                <p class="text-muted small mb-3">Hãy khởi tạo chiến dịch học bổng đầu tiên để bắt đầu kêu gọi tài trợ.</p>
                <a href="campaign_add.php" class="btn-jade">
                    <i class="bi bi-plus-lg"></i> Khởi tạo ngay
                </a>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-4">
                <?php foreach ($danhsach as $cd): ?>
                    <?php
                        $st = $cd["status"];
                        $infoSt = $trangThai[$st] ?? ["nhan" => $st, "badge" => "bg-secondary bg-opacity-10 text-secondary border-secondary", "icon" => "bi-info-circle"];
                        $target = (float)$cd["target_amount"];
                        $received = (float)$cd["received_amount"];
                        $percent = $target > 0 ? min(100, round(($received / $target) * 100, 1)) : 0;
                    ?>
                    <div class="campaign-item">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-info bg-opacity-10 text-info border border-info rounded-pill px-3">
                                        Mã #<?= (int)$cd["id"] ?>
                                    </span>
                                    <span class="badge <?= $infoSt["badge"] ?> border rounded-pill px-3">
                                        <i class="bi <?= $infoSt["icon"] ?> me-1"></i><?= $infoSt["nhan"] ?>
                                    </span>
                                </div>
                                <h5 class="fw-bold mb-0 mt-1" style="color: var(--lotus-dark);">
                                    <?= hienThi($cd["title"]) ?>
                                </h5>
                            </div>
                            <div class="text-muted small">
                                <i class="bi bi-calendar-range me-1 text-info"></i>
                                <?= hienThi($cd["start_date"]) ?> &rarr; <?= hienThi($cd["end_date"]) ?>
                            </div>
                        </div>

                        <p class="text-secondary small mb-3"><?= nl2br(hienThi($cd["description"])) ?></p>

                        <!-- Thanh tiến độ quyên góp -->
                        <div class="bg-white border rounded-3 p-3 mb-3">
                            <div class="d-flex flex-wrap justify-content-between small mb-1">
                                <span>Đã quyên góp: <strong class="text-success"><?= tien($received) ?></strong></span>
                                <span>Mục tiêu: <strong class="text-dark"><?= tien($target) ?></strong> (<strong style="color: var(--lotus-primary);"><?= $percent ?>%</strong>)</span>
                            </div>
                            <div class="progress" style="height: 9px; background-color: #e2f3f7;">
                                <div class="progress-bar" role="progressbar" style="width: <?= $percent ?>%; background: linear-gradient(90deg, #18a3c2, #0e8288);"></div>
                            </div>
                        </div>

                        <!-- Nút hành động -->
                        <?php if (in_array($st, ["pending", "approved"], true)): ?>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn-jade" onclick="toggleEdit(<?= (int)$cd['id'] ?>)">
                                    <i class="bi bi-pencil-square"></i> Cập nhật thông tin
                                </button>

                                <?php if ($st === "approved"): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Bạn chắc chắn muốn đóng chiến dịch này? Sau khi đóng sẽ không nhận thêm quyên góp.');">
                                        <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                                        <input type="hidden" name="campaign_id" value="<?= (int)$cd["id"] ?>">
                                        <button type="submit" name="action" value="close" class="btn-close-camp">
                                            <i class="bi bi-lock"></i> Đóng chiến dịch
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>

                            <!-- Form chỉnh sửa nhanh (ẩn mặc định) -->
                            <div id="edit-box-<?= (int)$cd["id"] ?>" class="edit-panel d-none">
                                <h6 class="fw-bold mb-3" style="color: var(--lotus-dark);">
                                    <i class="bi bi-pencil me-1"></i> Chỉnh sửa chiến dịch #<?= (int)$cd["id"] ?>
                                </h6>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                                    <input type="hidden" name="campaign_id" value="<?= (int)$cd["id"] ?>">
                                    <input type="hidden" name="action" value="update">

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Tên chiến dịch</label>
                                        <input type="text" name="title" class="form-control" maxlength="200" value="<?= hienThi($cd["title"]) ?>" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Mô tả chi tiết</label>
                                        <textarea name="description" class="form-control" rows="3" required><?= hienThi($cd["description"]) ?></textarea>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-sm-6">
                                            <label class="form-label small fw-semibold">Mục tiêu quyên góp (VNĐ)</label>
                                            <input type="number" name="target_amount" class="form-control" min="1" step="1" value="<?= (int)$cd["target_amount"] ?>" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label small fw-semibold">Ngày kết thúc</label>
                                            <input type="date" name="end_date" class="form-control" value="<?= hienThi($cd["end_date"]) ?>" required>
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn-jade">
                                            <i class="bi bi-save"></i> Lưu thay đổi
                                        </button>
                                        <button type="button" class="btn-close-camp" onclick="toggleEdit(<?= (int)$cd['id'] ?>)">
                                            Hủy
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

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

<script>
    function toggleEdit(id) {
        const box = document.getElementById('edit-box-' + id);
        if (box) {
            box.classList.toggle('d-none');
        }
    }
</script>
</body>
</html>