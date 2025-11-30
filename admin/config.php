<?php
// ================================================
// FILE: config.php - KẾT NỐI DATABASE
// ================================================

// Thông tin kết nối database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hethongbanhangtructuyen');
define('DB_CHARSET', 'utf8mb4');

// Tạo kết nối
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Kiểm tra kết nối
    if ($conn->connect_error) {
        die("Kết nối thất bại: " . $conn->connect_error);
    }
    
    // Set charset
    $conn->set_charset(DB_CHARSET);
    
} catch (Exception $e) {
    die("Lỗi kết nối: " . $e->getMessage());
}

// Hàm helper để thực thi query an toàn
function query($sql) {
    global $conn;
    $result = $conn->query($sql);
    if (!$result) {
        die("Lỗi SQL: " . $conn->error);
    }
    return $result;
}

// Hàm lấy tất cả rows
function fetchAll($sql) {
    $result = query($sql);
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Hàm lấy 1 row
function fetchOne($sql) {
    $result = query($sql);
    return $result->fetch_assoc();
}

// Hàm escape string để tránh SQL injection
function escape($str) {
    global $conn;
    return $conn->real_escape_string($str);
}