<?php
session_start();
require_once "config.php";

function hienThi($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function tien($so) {
    return number_format((float)$so, 0, ",", ".") . " VNĐ";
}

// Kiểm tra trạng thái đăng nhập
$daDangNhap = isset($_SESSION["user_id"]);
$tenNguoiDung = $_SESSION["full_name"] ?? "Tài khoản";

// Lấy các chiến dịch đã được Admin duyệt (bao gồm cả đang gây quỹ và đã hoàn thành)
$sql = "SELECT c.id, c.title, c.description, c.status,
               c.target_amount, c.start_date,
               c.end_date, u.full_name AS organization_name,
               COALESCE(SUM(d.amount), 0) AS total_donated,
               COUNT(d.id) AS donor_count
        FROM campaigns c
        JOIN users u ON c.organization_id = u.id
        LEFT JOIN donations d
            ON d.campaign_id = c.id
            AND d.status = 'confirmed'
        WHERE LOWER(c.status) IN ('active', 'open', 'approved', 'completed', 'closed')
        GROUP BY c.id, c.title, c.description, c.status,
                 c.target_amount, c.start_date,
                 c.end_date, u.full_name
        ORDER BY c.created_at DESC, c.id DESC";

$stmt = $conn->query($sql);
$danhsach = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Đếm số chiến dịch thực sự còn đang mở gây quỹ
$soChienDichDangMo = 0;
foreach ($danhsach as $item) {
    $mt = (float)$item["target_amount"];
    $dd = (float)$item["total_donated"];
    $tt = strtolower(trim((string)$item["status"]));
    $hoanThanh = ($mt > 0 && $dd >= $mt) || in_array($tt, ["completed", "closed"], true);
    if (!$hoanThanh) {
        $soChienDichDangMo++;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chiến Dịch Học Bổng - Quỹ Học Bổng Đồng Hành</title>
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
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, #e7fef9 0%, #f8fafc 100%);
            min-height: 100vh;
            color: #1e293b;
            display: flex;
            flex-direction: column;
        }

        /* THANH ĐIỀU HƯỚNG (NAVBAR ĐỒNG BỘ TRANG CHỦ) */
        .navbar-custom {
            background: #ffffff;
            box-shadow: 0 2px 15px rgba(14, 130, 136, 0.08);
            padding: 12px 0;
        }
        .brand-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--lotus-navy);
            font-weight: 800;
            font-size: 16.5px;
            line-height: 1.2;
            white-space: nowrap;
        }
        .brand-icon {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            box-shadow: 0 4px 10px rgba(24, 163, 194, 0.3);
        }
        .nav-link-custom {
            color: #334155;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 11px !important;
            border-radius: 8px;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .nav-link-custom:hover, .nav-link-custom.active {
            color: var(--lotus-primary);
            background: #e1f3ff;
        }

        /* NÚT HÀNH ĐỘNG ĐỒNG BỘ HỆ THỐNG */
        .btn-lotus {
            background: linear-gradient(135deg, #18a3c2 0%, #0e8288 100%);
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 10px 20px;
            font-size: 14.5px;
            white-space: nowrap;
            box-shadow: 0 4px 12px rgba(24, 163, 194, 0.25);
            transition: all 0.25s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
        }
        .btn-lotus:hover {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            transform: translateY(-1px);
        }

        .btn-disabled-lotus {
            background: #94a3b8;
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            border-radius: 8px;
            padding: 10px 20px;
            font-size: 14.5px;
            cursor: not-allowed;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
        }

        .btn-logout {
            background: #fee2e2;
            color: #b91c1c !important;
            border: 1px solid #fecaca;
            font-weight: 600;
            border-radius: 8px;
            padding: 8px 18px;
            font-size: 14px;
            white-space: nowrap;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-logout:hover {
            background: #dc2626;
            color: #ffffff !important;
            border-color: #dc2626;
        }

        /* BANNER TIÊU ĐỀ TRANG */
        .page-banner {
            background: linear-gradient(135deg, #164d7a 0%, #0e8288 100%);
            color: #ffffff;
            padding: 48px 0 72px;
            box-shadow: 0 4px 20px rgba(14, 130, 136, 0.18);
        }

        /* THANH TÌM KIẾM & THỐNG KÊ NHANH */
        .filter-bar {
            margin-top: -34px;
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #d5f5ff;
            box-shadow: 0 10px 30px rgba(22, 77, 122, 0.08);
            padding: 18px 24px;
            margin-bottom: 32px;
        }
        .search-input {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 14px 10px 38px;
            font-size: 14.5px;
        }
        .search-input:focus {
            border-color: var(--lotus-primary);
            box-shadow: 0 0 0 0.2rem rgba(24, 163, 194, 0.2);
        }

        /* THẺ CHIẾN DỊCH */
        .campaign-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #d5f5ff;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: all 0.25s ease;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.05);
        }
        .campaign-card:hover {
            transform: translateY(-5px);
            border-color: #7dd3fc;
            box-shadow: 0 15px 32px rgba(24, 163, 194, 0.15);
        }
        .campaign-top {
            background: linear-gradient(135deg, #164d7a 0%, #18a3c2 100%);
            color: #ffffff;
            padding: 20px 22px;
        }
        .org-badge {
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.28);
            color: #ffffff;
            font-size: 12.5px;
            padding: 4px 12px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 10px;
        }
        .campaign-title {
            font-size: 18.5px;
            font-weight: 700;
            margin: 0;
            line-height: 1.35;
        }
        .campaign-body {
            padding: 22px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .campaign-desc {
            color: #475569;
            font-size: 14px;
            line-height: 1.6;
            margin-bottom: 18px;
        }
        .progress-wrap {
            background: #f8fdfe;
            border: 1px solid #e0f2fe;
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 16px;
        }
        .progress-custom {
            height: 10px;
            border-radius: 20px;
            background: #e2e8f0;
            overflow: hidden;
            margin: 8px 0;
        }
        .progress-bar-lotus {
            height: 100%;
            background: linear-gradient(90deg, #18a3c2 0%, #0e8288 100%);
            border-radius: 20px;
            transition: width 0.4s ease;
        }
        .date-box {
            font-size: 13px;
            color: #64748b;
            background: #f8fafc;
            border-radius: 8px;
            padding: 8px 12px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* TRẠNG THÁI RỖNG */
        .empty-state {
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            border-radius: 18px;
            padding: 60px 20px;
            text-align: center;
        }

        /* FOOTER */
        .footer-custom {
            background: #103c61;
            color: #cbd5e1;
            padding: 32px 0;
            margin-top: auto;
            font-size: 14px;
        }
    </style>
</head>
<body>

<!-- THANH ĐIỀU HƯỚNG -->
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container">
        <a class="brand-logo" href="index.php">
            <div class="brand-icon">
                <i class="bi bi-flower1"></i>
            </div>
            <div>
                <div>QUỸ HỌC BỔNG ĐỒNG HÀNH</div>
                <div style="font-size: 11.5px; font-weight: 500; color: #64748b;">Tiếp sức sinh viên vượt khó</div>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="index.php">Trang chủ</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom active" href="campaigns.php">Chiến dịch học bổng</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="<?= $daDangNhap ? 'scholarship_apply.php' : 'login.php' ?>">Đăng ký học bổng</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-custom" href="transparency.php">Minh bạch tài chính</a>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($daDangNhap): ?>
                    <a href="dashboard.php" class="btn-lotus">
                        <i class="bi bi-person-circle"></i> <?= hienThi($tenNguoiDung) ?>
                    </a>
                    <a href="logout.php" class="btn-logout">
                        <i class="bi bi-box-arrow-right"></i> Đăng xuất
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn-lotus">
                        <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- BANNER TIÊU ĐỀ -->
<header class="page-banner text-center">
    <div class="container" style="max-width: 800px;">
        <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3" style="background: rgba(255,255,255,0.15); font-size: 13.5px;">
            <i class="bi bi-megaphone-fill text-warning"></i>
            <span>Danh sách chiến dịch đã được thẩm định & phê duyệt</span>
        </div>
        <h1 class="fw-bold mb-2">CÁC CHIẾN DỊCH HỌC BỔNG</h1>
        <p class="text-white-50 mb-0 fs-6">Chung tay tiếp sức – Chắp cánh ước mơ giảng đường cho sinh viên nghèo hiếu học</p>
    </div>
</header>

<!-- NỘI DUNG CHÍNH -->
<main class="container mb-5">

    <!-- THANH TÌM KIẾM NHANH -->
    <div class="filter-bar">
        <div class="row g-3 align-items-center justify-content-between">
            <div class="col-md-6">
                <div class="position-relative">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text" id="searchInput" class="form-control search-input" placeholder="Tìm theo tên chiến dịch hoặc tổ chức thực hiện...">
                </div>
            </div>
            <div class="col-md-6 text-md-end">
                <span class="badge rounded-pill px-3 py-2" style="background: var(--lotus-soft); color: var(--lotus-dark); border: 1px solid #b8eef7; font-size: 13.5px;">
                    <i class="bi bi-collection-fill me-1"></i>
                    Đang gây quỹ: <strong id="campaignCount"><?= $soChienDichDangMo ?></strong> chiến dịch (Tổng: <?= count($danhsach) ?>)
                </span>
            </div>
        </div>
    </div>

    <!-- DANH SÁCH CHIẾN DỊCH -->
    <?php if (empty($danhsach)): ?>
        <div class="empty-state">
            <i class="bi bi-folder2-open text-info" style="font-size: 52px;"></i>
            <h4 class="fw-bold mt-3 text-dark">Chưa có chiến dịch công khai</h4>
            <p class="text-muted mb-4">Hiện tại chưa có chiến dịch học bổng nào được mở quyên góp. Vui lòng quay lại sau.</p>
            <a href="index.php" class="btn-lotus">
                <i class="bi bi-house-door-fill"></i> Quay về trang chủ
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4" id="campaignGrid">
            <?php foreach ($danhsach as $cd): ?>
                <?php
                    $muctieu = (float)$cd["target_amount"];
                    $dadonggop = (float)$cd["total_donated"];
                    $luotUngHo = (int)$cd["donor_count"];
                    $trangThai = strtolower(trim((string)$cd["status"]));

                    $phantram = $muctieu > 0 ? ($dadonggop / $muctieu) * 100 : 0;
                    $phantramHienthi = min(100, max(0, $phantram));

                    // Giống index.php: Đã hoàn thành khi đạt >= mục tiêu HOẶC status là completed/closed
                    $daHoanThanh = ($muctieu > 0 && $dadonggop >= $muctieu) || in_array($trangThai, ["completed", "closed"], true);
                ?>
                <div class="col-lg-4 col-md-6 campaign-item"
                     data-open="<?= $daHoanThanh ? '0' : '1' ?>"
                     data-search="<?= hienThi(mb_strtolower($cd["title"] . " " . $cd["organization_name"], "UTF-8")) ?>">
                    <div class="campaign-card">
                        <!-- Đầu thẻ -->
                        <div class="campaign-top">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="org-badge">
                                    <i class="bi bi-building"></i>
                                    <span><?= hienThi($cd["organization_name"]) ?></span>
                                </div>
                                <?php if ($daHoanThanh): ?>
                                    <span class="badge bg-light text-dark">Đã hoàn thành</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Đang gây quỹ</span>
                                <?php endif; ?>
                            </div>
                            <h2 class="campaign-title"><?= hienThi($cd["title"]) ?></h2>
                        </div>

                        <!-- Thân thẻ -->
                        <div class="campaign-body">
                            <div class="campaign-desc">
                                <?= nl2br(hienThi(mb_strimwidth((string)$cd["description"], 0, 165, "..."))) ?>
                            </div>

                            <div class="mt-auto">
                                <!-- Khung tiến độ quyên góp -->
                                <div class="progress-wrap">
                                    <div class="d-flex justify-content-between align-items-center small">
                                        <span class="text-muted">Đã quyên góp:</span>
                                        <span class="fw-bold text-success fs-6"><?= tien($dadonggop) ?></span>
                                    </div>

                                    <div class="progress-custom">
                                        <div class="progress-bar-lotus" style="width: <?= $phantramHienthi ?>%"></div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center small">
                                        <span class="text-muted">Mục tiêu: <strong class="text-dark"><?= tien($muctieu) ?></strong></span>
                                        <span class="fw-bold text-primary"><?= number_format($phantramHienthi, 1, ",", ".") ?>%</span>
                                    </div>
                                </div>

                                <!-- Thời gian & lượt ủng hộ -->
                                <div class="date-box">
                                    <span>
                                        <i class="bi bi-calendar3 text-info me-1"></i>
                                        <?= hienThi($cd["start_date"]) ?> – <?= hienThi($cd["end_date"]) ?>
                                    </span>
                                    <span class="fw-semibold text-dark">
                                        <i class="bi bi-people-fill text-info me-1"></i><?= $luotUngHo ?> lượt
                                    </span>
                                </div>

                                <!-- Nút đóng góp -->
                                <?php if ($daHoanThanh): ?>
                                    <button type="button" class="btn-disabled-lotus w-100" disabled>
                                        <i class="bi bi-check-circle-fill"></i> Đã đạt mục tiêu
                                    </button>
                                <?php else: ?>
                                    <a class="btn-lotus w-100" href="donate.php?id=<?= (int)$cd["id"] ?>">
                                        <i class="bi bi-heart-fill"></i> Tham gia đóng góp
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Thông báo khi lọc không ra kết quả -->
        <div id="noFilterResult" class="empty-state d-none mt-3">
            <i class="bi bi-search text-muted" style="font-size: 40px;"></i>
            <h5 class="fw-bold mt-2">Không tìm thấy chiến dịch phù hợp</h5>
            <p class="text-muted small mb-0">Thử tìm kiếm với từ khóa khác.</p>
        </div>
    <?php endif; ?>

</main>

<!-- FOOTER -->
<footer class="footer-custom text-center">
    <div class="container">
        <div class="fw-bold text-white mb-1">
            <i class="bi bi-flower1 text-info me-1"></i> QUỸ HỌC BỔNG ĐỒNG HÀNH CÙNG SINH VIÊN NGHÈO
        </div>
        <div class="small text-white-50">
            Đồ án 18 – Hệ thống quản lý từ thiện và đóng góp cộng đồng minh bạch
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Lọc nhanh chiến dịch ngay trên trình duyệt
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const keyword = this.value.trim().toLowerCase();
            const items = document.querySelectorAll('.campaign-item');
            let visibleCount = 0;
            let openCount = 0;

            items.forEach(item => {
                const text = item.getAttribute('data-search') || '';
                if (text.includes(keyword)) {
                    item.classList.remove('d-none');
                    visibleCount++;
                    if (item.getAttribute('data-open') === '1') {
                        openCount++;
                    }
                } else {
                    item.classList.add('d-none');
                }
            });

            document.getElementById('campaignCount').textContent = openCount;
            const noResult = document.getElementById('noFilterResult');
            if (noResult) {
                noResult.classList.toggle('d-none', visibleCount > 0);
            }
        });
    }
</script>
</body>
</html>