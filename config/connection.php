<?php 

$host = "localhost";
$user = "root";
$password = "";
$database = "workout_tracker";

try {
    $koneksi = mysqli_connect($host, $user, $password, $database);
} catch (mysqli_sql_exception $error) {
    error_log("Database connection failed: " . $error->getMessage());
    http_response_code(503);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode([
        "error" => "Database tidak tersedia. Pastikan layanan MySQL XAMPP berjalan."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$koneksi) {
    error_log("Database connection failed: " . mysqli_connect_error());
    http_response_code(503);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode([
        "error" => "Database tidak tersedia. Pastikan layanan MySQL XAMPP berjalan."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

mysqli_set_charset($koneksi, "utf8mb4");
?>