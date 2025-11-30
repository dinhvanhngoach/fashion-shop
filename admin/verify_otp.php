<?php
session_start();
require_once 'email_config.php';

header('Content-Type: application/json');

// Lấy OTP từ POST
$otp = $_POST['otp'] ?? '';

// Validate
if (empty($otp)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập mã OTP!']);
    exit();
}

// Xác thực OTP
if (verifyOTP($otp)) {
    echo json_encode([
        'success' => true, 
        'message' => 'Xác thực thành công!',
        'email' => $_SESSION['otp_email']
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Mã OTP không chính xác hoặc đã hết hạn!'
    ]);
}
?>
