<?php
session_start();
require_once 'email_config.php';

header('Content-Type: application/json');

// Lấy email từ POST
$email = $_POST['email'] ?? '';

// Validate email
if (empty($email)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập email!']);
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Email không hợp lệ!']);
    exit();
}

// Tạo mã OTP
$otp = generateOTP();

// Lưu OTP vào session
saveOTP($email, $otp);

// Gửi email
$subject = 'Mã xác thực OTP - FashionBox Admin';
$message = getOTPEmailTemplate($otp);

// Thử gửi email
$sent = sendEmailWithPHPMailer($email, $subject, $message);

if ($sent) {
    echo json_encode([
        'success' => true, 
        'message' => 'Mã OTP đã được gửi đến email của bạn!',
        'email' => $email
    ]);
} else {
    // Nếu gửi email thất bại, vẫn cho phép tiếp tục (để test)
    // Trong production, nên return error
    echo json_encode([
        'success' => true, 
        'message' => 'Mã OTP: ' . $otp . ' (Email chưa được gửi - Vui lòng cấu hình SMTP)',
        'email' => $email,
        'debug_otp' => $otp  // CHỈ ĐỂ TEST, XÓA TRONG PRODUCTION
    ]);
}
?>
