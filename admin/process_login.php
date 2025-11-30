<?php
session_start();
require_once 'config.php';

// Lấy dữ liệu từ form
$username = $_POST['email'] ?? ''; // Vẫn dùng name="email" từ form nhưng đây là username
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

// Validate input
if (empty($username) || empty($password)) {
    header('Location: login.php?error=empty');
    exit();
}

// Escape input để tránh SQL injection
$username = escape($username);

// Query kiểm tra tài khoản từ bảng TaiKhoan
$query = "SELECT * FROM TaiKhoan WHERE tenDangNhap = '$username' LIMIT 1";
$result = query($query);

if ($result && mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    
    // Kiểm tra mật khẩu
    // Thử verify hash trước
    $passwordMatch = password_verify($password, $user['matKhau']);
    
    // Nếu không phải hash, so sánh trực tiếp (plain text)
    if (!$passwordMatch && $password === $user['matKhau']) {
        $passwordMatch = true;
    }
    
    if ($passwordMatch) {
        // Đăng nhập thành công
        loginSuccess($user, $remember);
    } else {
        // Sai mật khẩu
        header('Location: login.php?error=wrong_password');
        exit();
    }
} else {
    // Không tìm thấy tài khoản
    header('Location: login.php?error=user_not_found');
    exit();
}

function loginSuccess($user, $remember) {
    // Lưu thông tin vào session
    $_SESSION['logged_in'] = true;
    $_SESSION['taiKhoanID'] = $user['taiKhoanID'];
    $_SESSION['tenDangNhap'] = $user['tenDangNhap'];
    $_SESSION['vaiTro'] = $user['vaiTro'];
    
    // Nếu chọn "Ghi nhớ đăng nhập"
    if ($remember) {
        // Tạo cookie tồn tại 30 ngày
        setcookie('remember_user', $user['tenDangNhap'], time() + (30 * 24 * 60 * 60), '/');
        setcookie('remember_token', md5($user['taiKhoanID'] . $user['tenDangNhap']), time() + (30 * 24 * 60 * 60), '/');
    }
    
    // Chuyển hướng dựa vào vai trò
    if ($user['vaiTro'] === 'Admin' || $user['vaiTro'] === 'NhanVien') {
        header('Location: index.php');
    } else {
        // Khách hàng không được truy cập admin
        header('Location: login.php?error=no_permission');
    }
    exit();
}
?>
