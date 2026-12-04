<?php
session_start();
require_once "config.php";

function hienThi($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8");
}

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$studentId = (int)$_SESSION["user_id"];
$spinCost = 20; // Số điểm cần cho 1 lượt quay

$stmtUser = $conn->prepare("SELECT id, full_name, role, points FROM users WHERE id = ? LIMIT 1");
$stmtUser->execute([$studentId]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: logout.php");
    exit;
}

// Xử lý AJAX khi bấm nút QUAY THƯỞNG
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "spin") {
    header("Content-Type: application/json; charset=UTF-8");
    try {
        $conn->beginTransaction();

        $stU = $conn->prepare("SELECT points FROM users WHERE id = ? FOR UPDATE");
        $stU->execute([$studentId]);
        $currentPoints = (int)$stU->fetchColumn();

        if ($currentPoints < $spinCost) {
            throw new Exception("Bạn cần tối thiểu {$spinCost} điểm để quay thưởng (Hiện có: {$currentPoints} điểm).");
        }

        $prizes = $conn->query("
            SELECT * FROM wheel_prizes 
            WHERE is_active = 1 AND (quantity = -1 OR quantity > 0)
            ORDER BY id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (empty($prizes)) {
            throw new Exception("Hiện chưa có phần thưởng nào khả dụng trên vòng quay.");
        }

        // Chọn ngẫu nhiên có trọng số (Weighted Random)
        $totalWeight = 0;
        foreach ($prizes as $p) {
            $totalWeight += max(1, (int)$p["weight"]);
        }
        $rand = random_int(1, $totalWeight);
        $acc = 0;
        $selectedIndex = 0;
        $selectedPrize = $prizes[0];

        foreach ($prizes as $idx => $p) {
            $acc += max(1, (int)$p["weight"]);
            if ($rand <= $acc) {
                $selectedIndex = $idx;
                $selectedPrize = $p;
                break;
            }
        }

        // Trừ điểm quay
        $newPoints = $currentPoints - $spinCost;
        // Nếu trúng ô cộng điểm thì cộng thêm 30 điểm
        if ($selectedPrize["prize_type"] === "points") {
            $newPoints += 30;
        }

        $conn->prepare("UPDATE users SET points = ? WHERE id = ?")->execute([$newPoints, $studentId]);

        // Trừ số lượng quà nếu có giới hạn
        if ((int)$selectedPrize["quantity"] > 0) {
            $conn->prepare("UPDATE wheel_prizes SET quantity = quantity - 1 WHERE id = ?")->execute([$selectedPrize["id"]]);
        }

        // Lưu lịch sử quay
        $conn->prepare("
            INSERT INTO spin_history (student_id, prize_id, prize_name, points_spent) 
            VALUES (?, ?, ?, ?)
        ")->execute([$studentId, $selectedPrize["id"], $selectedPrize["prize_name"], $spinCost]);

        $conn->commit();

        echo json_encode([
            "ok" => true,
            "prize_index" => $selectedIndex,
            "total_slices" => count($prizes),
            "prize_name" => $selectedPrize["prize_name"],
            "prize_type" => $selectedPrize["prize_type"],
            "new_points" => $newPoints
        ]);
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        echo json_encode(["ok" => false, "message" => $e->getMessage()]);
    }
    exit;
}

// Xử lý hoàn thành thử thách để tích điểm
$msg = "";
$err = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["complete_challenge"])) {
    $challengeId = (int)($_POST["challenge_id"] ?? 0);
    $proofNote = trim($_POST["proof_note"] ?? "");

    try {
        $conn->beginTransaction();

        $stC = $conn->prepare("SELECT * FROM challenges WHERE id = ? AND is_active = 1 LIMIT 1");
        $stC->execute([$challengeId]);
        $challenge = $stC->fetch(PDO::FETCH_ASSOC);

        if (!$challenge) {
            throw new Exception("Thử thách không tồn tại hoặc đã kết thúc.");
        }

        $stCheck = $conn->prepare("SELECT id FROM student_challenges WHERE student_id = ? AND challenge_id = ?");
        $stCheck->execute([$studentId, $challengeId]);
        if ($stCheck->fetch()) {
            throw new Exception("Bạn đã hoàn thành thử thách này trước đó rồi.");
        }

        $conn->prepare("
            INSERT INTO student_challenges (student_id, challenge_id, proof_note, status) 
            VALUES (?, ?, ?, 'completed')
        ")->execute([$studentId, $challengeId, $proofNote]);

        $conn->prepare("UPDATE users SET points = points + ? WHERE id = ?")
             ->execute([(int)$challenge["reward_points"], $studentId]);

        $conn->commit();
        header("Location: student_wheel.php?done=" . (int)$challenge["reward_points"]);
        exit;
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $err = $e->getMessage();
    }
}

if (isset($_GET["done"])) {
    $msg = "Chúc mừng! Bạn đã hoàn thành thử thách và nhận được +" . (int)$_GET["done"] . " điểm tích lũy.";
}

// Tải lại điểm mới nhất
$stmtUser->execute([$studentId]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);

// Lấy danh sách ô thưởng đang bật
$prizesList = $conn->query("
    SELECT * FROM wheel_prizes 
    WHERE is_active = 1 AND (quantity = -1 OR quantity > 0)
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách thử thách & trạng thái đã làm của sinh viên
$challenges = $conn->query("SELECT * FROM challenges WHERE is_active = 1 ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$doneIds = $conn->prepare("SELECT challenge_id FROM student_challenges WHERE student_id = ?");
$doneIds->execute([$studentId]);
$completedMap = array_flip($doneIds->fetchAll(PDO::FETCH_COLUMN));

// Lịch sử quay thưởng của sinh viên
$historyStmt = $conn->prepare("SELECT * FROM spin_history WHERE student_id = ? ORDER BY id DESC LIMIT 15");
$historyStmt->execute([$studentId]);
$spinHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thử Thách Tích Điểm & Vòng Quay May Mắn</title>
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
            transition: all 0.25s ease;
        }
        .btn-dashboard-top:hover {
            background: #f0f9ff;
            color: #0e8288;
        }
        .content-card {
            margin-top: -42px;
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #d5f5ff;
            box-shadow: 0 15px 40px rgba(24, 95, 194, 0.1);
            padding: 32px;
        }
        .point-badge {
            background: linear-gradient(135deg, #164d7a 0%, #18a3c2 100%);
            color: #ffffff;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(22, 77, 122, 0.25);
        }
        /* Vòng quay Canvas */
        .wheel-wrapper {
            position: relative;
            width: 330px;
            height: 330px;
            margin: 0 auto;
        }
        .wheel-pointer {
            position: absolute;
            top: -14px;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 0;
            border-left: 16px solid transparent;
            border-right: 16px solid transparent;
            border-top: 28px solid #ef4444;
            z-index: 10;
            filter: drop-shadow(0 3px 4px rgba(0,0,0,0.3));
        }
        #wheelCanvas {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            border: 8px solid #164d7a;
            box-shadow: 0 10px 28px rgba(22, 77, 122, 0.25);
            transition: transform 4.5s cubic-bezier(0.17, 0.67, 0.12, 0.99);
        }
        .btn-spin {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #ffffff;
            border: none;
            font-weight: 700;
            font-size: 15px;
            padding: 12px 28px;
            border-radius: 50px;
            box-shadow: 0 6px 18px rgba(245, 158, 11, 0.35);
            transition: all 0.25s ease;
        }
        .btn-spin:hover:not(:disabled) {
            background: linear-gradient(90deg, #16597a 0%, #2e539d 100%);
            box-shadow: 0 6px 18px rgba(46, 83, 157, 0.35);
            color: #ffffff;
        }
        .btn-spin:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .challenge-card {
            background: #f8fdfe;
            border: 1px solid #d5f5ff;
            border-left: 4px solid var(--lotus-primary);
            border-radius: 12px;
            padding: 16px;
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
            padding: 12px 14px;
            font-size: 13.5px;
            border-bottom: 1px solid #d5f5ff;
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
                    <i class="bi bi-stars me-2 text-warning"></i> THỬ THÁCH TÍCH ĐIỂM & VÒNG QUAY MAY MẮN
                </div>
                <p class="mb-0 text-white-50 small">Hoàn thành các thử thách cộng đồng để tích điểm và tham gia quay nhận quà tặng học bổng</p>
            </div>
            <a href="dashboard.php" class="btn-dashboard-top">
                <i class="bi bi-grid-1x2"></i> Bảng điều khiển
            </a>
        </div>
    </div>
</header>

<main class="container mb-5" style="max-width: 1180px;">
    <div class="content-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-4 border-bottom">
            <div>
                <h4 class="fw-bold mb-1" style="color: var(--lotus-dark);">Xin chào, <?= hienThi($user["full_name"]) ?></h4>
                <p class="text-muted small mb-0">Mỗi lượt quay thưởng tiêu tốn <strong><?= $spinCost ?> điểm</strong> tích lũy</p>
            </div>
            <div class="point-badge">
                <i class="bi bi-coin text-warning fs-5"></i>
                <span>Điểm hiện có: <span id="userPointsText"><?= (int)$user["points"] ?></span> điểm</span>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="alert alert-success small mb-4"><i class="bi bi-check-circle-fill me-2"></i><?= hienThi($msg) ?></div>
        <?php endif; ?>
        <?php if ($err): ?>
            <div class="alert alert-danger small mb-4"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= hienThi($err) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- CỘT TRÁI: VÒNG QUAY MAY MẮN -->
            <div class="col-lg-5 text-center">
                <div class="p-4 rounded-4 border" style="background: #f8fdfe; border-color: #d5f5ff !important;">
                    <h5 class="fw-bold mb-3" style="color: var(--lotus-navy);">VÒNG QUAY MAY MẮN</h5>
                    
                    <div class="wheel-wrapper mb-4">
                        <div class="wheel-pointer"></div>
                        <canvas id="wheelCanvas" width="330" height="330"></canvas>
                    </div>

                    <button type="button" id="spinBtn" class="btn-spin mb-2" <?= ((int)$user["points"] < $spinCost || empty($prizesList)) ? "disabled" : "" ?>>
                        <i class="bi bi-arrow-repeat me-1"></i> QUAY NGAY (-<?= $spinCost ?> ĐIỂM)
                    </button>
                    <div id="spinResultBox" class="mt-2 fw-bold text-success small"></div>
                </div>
            </div>

            <!-- CỘT PHẢI: DANH SÁCH THỬ THÁCH -->
            <div class="col-lg-7">
                <h5 class="fw-bold mb-3" style="color: var(--lotus-navy);">
                    <i class="bi bi-flag-fill text-info me-2"></i>Danh sách thử thách tích điểm
                </h5>
                <div class="d-flex flex-column gap-3 mb-4">
                    <?php foreach ($challenges as $c): 
                        $isDone = isset($completedMap[$c["id"]]);
                    ?>
                        <div class="challenge-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h6 class="fw-bold mb-0 text-dark"><?= hienThi($c["title"]) ?></h6>
                                <span class="badge bg-warning text-dark rounded-pill px-3">+<?= (int)$c["reward_points"] ?> điểm</span>
                            </div>
                            <p class="small text-muted mb-3"><?= hienThi($c["description"]) ?></p>

                            <?php if ($isDone): ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-1">
                                    <i class="bi bi-check2-circle me-1"></i> Đã hoàn thành & nhận điểm
                                </span>
                            <?php else: ?>
                                <form method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="challenge_id" value="<?= (int)$c["id"] ?>">
                                    <input type="text" name="proof_note" class="form-control form-control-sm" placeholder="Nhập ghi chú/link minh chứng thực hiện..." required>
                                    <button type="submit" name="complete_challenge" class="btn btn-sm text-white fw-semibold text-nowrap px-3" style="background: #0e8288;">
                                        Nhận điểm
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Lịch sử trúng thưởng -->
                <h6 class="fw-bold mb-2" style="color: var(--lotus-navy);">
                    <i class="bi bi-gift-fill text-warning me-2"></i>Lịch sử quay thưởng của bạn
                </h6>
                <div class="table-responsive table-custom">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Phần thưởng trúng</th>
                                <th>Điểm đổi</th>
                                <th>Thời gian</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($spinHistory)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Bạn chưa có lượt quay nào.</td></tr>
                            <?php else: ?>
                                <?php foreach ($spinHistory as $h): ?>
                                    <tr>
                                        <td class="fw-bold text-dark"><?= hienThi($h["prize_name"]) ?></td>
                                        <td class="text-muted">-<?= (int)$h["points_spent"] ?> điểm</td>
                                        <td class="small text-muted"><?= date("d/m/Y H:i", strtotime($h["spun_at"])) ?></td>
                                        <td>
                                            <?php if ($h["status"] === "claimed"): ?>
                                                <span class="badge bg-success">Đã trao quà</span>
                                            <?php else: ?>
                                                <span class="badge bg-info text-dark">Đã ghi nhận</span>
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

<script>
const prizes = <?= json_encode($prizesList, JSON_UNESCAPED_UNICODE) ?>;
const canvas = document.getElementById("wheelCanvas");
const ctx = canvas.getContext("2d");
const spinBtn = document.getElementById("spinBtn");
const resultBox = document.getElementById("spinResultBox");
const pointsText = document.getElementById("userPointsText");

let currentRotation = 0;

function drawWheel() {
    if (!prizes.length) return;
    const numSlices = prizes.length;
    const arc = (2 * Math.PI) / numSlices;
    const center = canvas.width / 2;

    ctx.clearRect(0, 0, canvas.width, canvas.height);

    prizes.forEach((p, i) => {
        const angle = i * arc - Math.PI / 2;
        ctx.beginPath();
        ctx.fillStyle = p.color_hex || (i % 2 === 0 ? "#18a3c2" : "#0e8288");
        ctx.moveTo(center, center);
        ctx.arc(center, center, center - 4, angle, angle + arc);
        ctx.closePath();
        ctx.fill();
        ctx.strokeStyle = "#ffffff";
        ctx.lineWidth = 2;
        ctx.stroke();

        // Vẽ chữ trên từng ô
        ctx.save();
        ctx.translate(center, center);
        ctx.rotate(angle + arc / 2);
        ctx.textAlign = "right";
        ctx.fillStyle = "#ffffff";
        ctx.font = "bold 12px Segoe UI, sans-serif";
        const label = p.prize_name.length > 20 ? p.prize_name.substring(0, 18) + "..." : p.prize_name;
        ctx.fillText(label, center - 18, 4);
        ctx.restore();
    });
}

drawWheel();

if (spinBtn) {
    spinBtn.addEventListener("click", async () => {
        spinBtn.disabled = true;
        resultBox.textContent = "Đang quay thưởng...";

        const formData = new FormData();
        formData.append("action", "spin");

        try {
            const res = await fetch("student_wheel.php", { method: "POST", body: formData });
            const data = await res.json();

            if (!data.ok) {
                resultBox.className = "mt-2 fw-bold text-danger small";
                resultBox.textContent = data.message;
                spinBtn.disabled = false;
                return;
            }

            const sliceDeg = 360 / data.total_slices;
            const targetAngle = 360 - (data.prize_index * sliceDeg + sliceDeg / 2);
            const extraSpins = 360 * 6;
            const nextRotation = currentRotation + extraSpins + ((targetAngle - (currentRotation % 360) + 360) % 360);

            canvas.style.transform = `rotate(${nextRotation}deg)`;
            currentRotation = nextRotation;

            setTimeout(() => {
                pointsText.textContent = data.new_points;
                resultBox.className = "mt-3 alert alert-success py-2 small fw-bold";
                resultBox.innerHTML = `<i class="bi bi-gift-fill me-1"></i> Kết quả: ${data.prize_name}`;
                if (data.new_points >= <?= $spinCost ?>) {
                    spinBtn.disabled = false;
                }
            }, 4600);
        } catch (err) {
            resultBox.textContent = "Lỗi kết nối máy chủ.";
            spinBtn.disabled = false;
        }
    });
}
</script>
</body>
</html>