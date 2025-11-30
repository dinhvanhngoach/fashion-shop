<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Kiểm tra OTP đã được xác thực chưa
if (!isset($_SESSION['otp_verified']) || !$_SESSION['otp_verified']) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng xác thực OTP trước!']);
    exit();
}

// Lấy mật khẩu mới
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$email = $_SESSION['otp_email'] ?? '';

// Validate
if (empty($newPassword) || empty($confirmPassword)) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng nhập đầy đủ mật khẩu!']);
    exit();
}

if ($newPassword !== $confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'Mật khẩu xác nhận không khớp!']);
    exit();
}

if (strlen($newPassword) < 8) {
    echo json_encode(['success' => false, 'message' => 'Mật khẩu phải có ít nhất 8 ký tự!']);
    exit();
}

// Hash mật khẩu
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

// Cập nhật mật khẩu trong database
// Tìm tài khoản theo email (nếu có trong bảng TaiKhoan)
$email_escaped = escape($email);
$query = "SELECT * FROM TaiKhoan WHERE tenDangNhap = '$email_escaped' LIMIT 1";
$result = query($query);

if ($result && mysqli_num_rows($result) > 0) {
    // Tài khoản tồn tại, cập nhật mật khẩu
    $updateQuery = "UPDATE TaiKhoan SET matKhau = '$hashedPassword' WHERE tenDangNhap = '$email_escaped'";
    
    if (query($updateQuery)) {
        // Xóa session OTP
        unset($_SESSION['otp_email']);
        unset($_SESSION['otp_code']);
        unset($_SESSION['otp_time']);
        unset($_SESSION['otp_verified']);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Đặt lại mật khẩu thành công!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Lỗi cập nhật mật khẩu!']);
    }
} else {
    // Tài khoản không tồn tại trong database
    echo json_encode([
        'success' => false, 
        'message' => 'Tài khoản không tồn tại trong hệ thống!'
    ]);
}
?>
