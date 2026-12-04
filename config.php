
<?php
// Thông tin kết nối cơ sở dữ liệu
$host = "localhost";
$dbname = "quy_hoc_bong_sv";
$username = "root";
$password = "";

try {
    // Kết nối MySQL bằng PDO
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // Hiển thị lỗi khi truy vấn gặp sự cố
    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Lấy dữ liệu dưới dạng mảng kết hợp
    $conn->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    // Không công khai thông tin lỗi database
    error_log($e->getMessage());
    die("Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình.");
}
?>
