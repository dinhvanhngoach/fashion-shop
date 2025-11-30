<?php
session_start();

// Xoá toàn bộ session
session_unset();
session_destroy();

// Xoá cookie remember nếu có dùng (tạm để vậy, sau này làm Remember Me thì dùng)
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Chuyển về trang đăng nhập, kèm thông báo
header("Location: login.php?logout=success");
exit();
