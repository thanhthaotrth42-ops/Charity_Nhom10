<?php
session_start();
require_once "config.php";

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

// Kiểm tra đăng nhập
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Kiểm tra quyền Admin trực tiếp trong cơ sở dữ liệu
$stmt = $conn->prepare("SELECT role, full_name FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION["user_id"]]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user["role"] !== "admin") {
    http_response_code(403);
    exit("Bạn không có quyền xét duyệt chiến dịch.");
}

// Tạo mã bảo vệ biểu mẫu CSRF
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$tenNguoiDung = $user["full_name"] ?? ($_SESSION["full_name"] ?? "Quản trị viên");
$loi = "";
$thongbao = "";

// Xử lý duyệt hoặc từ chối kèm ghi nhật ký audit_logs
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $id = filter_var($_POST["campaign_id"] ?? null, FILTER_VALIDATE_INT);
    $hanhdong = $_POST["action"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $loi = "Phiên biểu mẫu không hợp lệ.";
    } elseif (!$id || $id <= 0) {
        $loi = "Mã chiến dịch không hợp lệ.";
    } elseif (!in_array($hanhdong, ["approved", "rejected"], true)) {
        $loi = "Hành động không hợp lệ.";
    } else {
        $conn->beginTransaction();
        try {
            $sql = "UPDATE campaigns SET status = ? WHERE id = ? AND status = 'pending'";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$hanhdong, $id]);

            if ($stmt->rowCount() === 1) {
                $auditAction = ($hanhdong === "approved") ? "approve_campaign" : "reject_campaign";
                $insAudit = $conn->prepare("
                    INSERT INTO audit_logs (user_id, action, table_name, record_id, old_data, new_data) 
                    VALUES (?, ?, 'campaigns', ?, ?, ?)
                ");
                $insAudit->execute([
                    $_SESSION["user_id"],
                    $auditAction,
                    $id,
                    json_encode(["status" => "pending"], JSON_UNESCAPED_UNICODE),
                    json_encode(["status" => $hanhdong], JSON_UNESCAPED_UNICODE)
                ]);

                $conn->commit();
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
                $thongbao = ($hanhdong === "approved")
                    ? "Đã duyệt chiến dịch #$id hiển thị công khai và ghi nhật ký hệ thống!"
                    : "Đã từ chối chiến dịch #$id và ghi nhật ký hệ thống.";
            } else {
                $conn->rollBack();
                $loi = "Chiến dịch không tồn tại hoặc đã được xử lý trước đó.";
            }
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($e->getMessage());
            $loi = "Không thể cập nhật chiến dịch. Vui lòng thử lại.";
        }
    }
}

// Lấy danh sách chiến dịch chờ duyệt
$danhsach = [];
try {
    $sql = "SELECT c.id, c.title, c.description, c.target_amount, c.start_date, c.end_date, u.full_name
            FROM campaigns c
            JOIN users u ON c.organization_id = u.id
            WHERE c.status = 'pending'
            ORDER BY c.created_at DESC, c.id DESC";
    $danhsach = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $loi = "Lỗi tải danh sách chiến dịch chờ duyệt: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xét Duyệt Chiến Dịch - Quỹ Học Bổng Đồng Hành</title>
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
        /* Banner trên cùng giống trang Quản lý chiến dịch từ thiện */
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
        .stat-pill {
            background: var(--lotus-soft);
            border: 1px solid #b8eef7;
            color: var(--lotus-dark);
            padding: 7px 15px;
            border-radius: 50px;
            font-size: 13.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }
        .campaign-card {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-left: 5px solid var(--lotus-primary);
            border-radius: 14px;
            padding: 24px;
            transition: all 0.25s ease;
        }
        .campaign-card:hover {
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
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            transform: translateY(-1px);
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
    <div class="container" style="max-width: 1000px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-inline-flex align-items-center fw-bold fs-4 mb-1">
                    <i class="bi bi-patch-check-fill me-2 text-warning"></i> XÉT DUYỆT CHIẾN DỊCH TỪ THIỆN
                </div>
                <p class="mb-0 text-white-50 small">Kiểm duyệt, phê duyệt các đợt vận động gây quỹ và tự động lưu vết nhật ký hệ thống</p>
            </div>
            <a href="dashboard.php" class="btn-dashboard-top">
                <i class="bi bi-grid-1x2"></i> Bảng điều khiển
            </a>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1000px;">
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-4 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Danh sách chiến dịch học bổng chờ duyệt</h4>
                <p class="text-muted small mb-0">Quản trị viên: <strong class="text-dark"><?= hienThi($tenNguoiDung) ?></strong> — Xem xét thông tin trước khi phê duyệt công khai</p>
            </div>
            <div class="stat-pill">
                <i class="bi bi-hourglass-split"></i>
                <span>Đang chờ duyệt: <strong><?= count($danhsach) ?></strong></span>
            </div>
        </div>

        <?php if ($thongbao !== ""): ?>
            <div class="alert alert-success d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div><?= hienThi($thongbao) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($loi !== ""): ?>
            <div class="alert alert-danger d-flex align-items-center py-2.5 small mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= hienThi($loi) ?></div>
            </div>
        <?php endif; ?>

        <?php if (empty($danhsach)): ?>
            <div class="text-center py-5 my-2 bg-light rounded-4 border border-dashed">
                <i class="bi bi-clipboard2-check text-info" style="font-size: 46px;"></i>
                <h5 class="fw-bold mt-3 text-dark">Không có chiến dịch nào đang chờ duyệt</h5>
                <p class="text-muted small mb-0">Tất cả chiến dịch gửi lên hệ thống đều đã được xử lý.</p>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-column gap-4">
            <?php foreach ($danhsach as $cd): ?>
                <div class="campaign-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-3 py-1 mb-2">
                                <i class="bi bi-clock me-1"></i> Chờ xét duyệt • Mã #<?= (int)$cd["id"] ?>
                            </span>
                            <h5 class="fw-bold mb-0" style="color: var(--lotus-navy);">
                                <?= hienThi($cd["title"]) ?>
                            </h5>
                        </div>
                    </div>

                    <p class="text-secondary small lh-base mb-3">
                        <?= nl2br(hienThi($cd["description"])) ?>
                    </p>

                    <div class="row g-2 mb-4">
                        <div class="col-md-4">
                            <div class="meta-box h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-building text-info me-1"></i> Tổ chức đề xuất</div>
                                <div class="fw-semibold text-dark"><?= hienThi($cd["full_name"]) ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="meta-box h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-cash-stack text-success me-1"></i> Mục tiêu gây quỹ</div>
                                <div class="fw-bold text-success"><?= tien($cd["target_amount"]) ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="meta-box h-100">
                                <div class="text-muted small mb-1"><i class="bi bi-calendar-range text-primary me-1"></i> Thời gian thực hiện</div>
                                <div class="fw-semibold text-dark">
                                    <?= date("d/m/Y", strtotime($cd["start_date"])) ?> <span class="text-muted fw-normal">đến</span> <?= date("d/m/Y", strtotime($cd["end_date"])) ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="campaign_approve.php" class="d-flex flex-wrap gap-2">
                        <input type="hidden" name="csrf_token" value="<?= hienThi($_SESSION["csrf_token"]) ?>">
                        <input type="hidden" name="campaign_id" value="<?= (int)$cd["id"] ?>">

                        <button class="btn-approve" type="submit" name="action" value="approved">
                            <i class="bi bi-check-lg"></i> Duyệt chiến dịch
                        </button>

                        <button class="btn-reject" type="submit" name="action" value="rejected"
                                onclick="return confirm('Bạn chắc chắn muốn từ chối chiến dịch này?')">
                            <i class="bi bi-x-lg"></i> Từ chối
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>