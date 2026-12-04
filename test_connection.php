
<?php
require_once "config.php";

try {
    $sql = "SELECT DATABASE() AS ten_csdl";
    $stmt = $conn->query($sql);
    $ketqua = $stmt->fetch();

    echo "<h2 style='color:green'>";
    echo "Kết nối MySQL thành công!";
    echo "</h2>";

    echo "<p>Cơ sở dữ liệu: "
        . htmlspecialchars($ketqua["ten_csdl"])
        . "</p>";

} catch (PDOException $e) {
    error_log($e->getMessage());
    echo "Không thể kiểm tra cơ sở dữ liệu.";
}
?>
