<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Dùng chung DB với admin
require_once __DIR__ . '/../admin/config.php';

// Đếm số sp trong giỏ
function cart_count() {
    if (empty($_SESSION['cart'])) return 0;
    return array_sum($_SESSION['cart']);
}

// Thông tin khách hàng (nếu đã đăng nhập)
$customer_id   = $_SESSION['customer_id']   ?? null;
$customer_name = $_SESSION['customer_name'] ?? null;

$pageTitle = $pageTitle ?? 'Fashion Box – Shop';
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <!-- GIỮ NGUYÊN CSS CŨ -->
  <link rel="stylesheet" href="../assets/css/shop.css">
</head>
<body>
  <!-- TOP BAR -->
  <header class="topbar">
    <div class="container">
      <div class="row">
        <!-- Logo -->
        <a href="index.php" class="brand">Fashion Box</a>

        <!-- Menu -->
        <nav class="menu">
          <a href="index.php">Trang Chủ</a>
          <a href="san-pham.php">Sản Phẩm</a>
        </nav>

        <!-- Search + Account + Cart -->
        <div class="search">
          <form action="san-pham.php" method="get" style="display:flex;align-items:center;gap:8px;">
            <input type="text" name="q" placeholder="Tìm kiếm sản phẩm..." />
            <button class="icon-btn" type="submit" title="Tìm">🔍</button>
          </form>

          <!-- Tài khoản -->
          <?php if ($customer_id): ?>
              <!-- ĐÃ ĐĂNG NHẬP -->
              <a href="tai-khoan.php" class="icon-btn" title="Tài khoản">
                  👤
              </a>
              <a href="logout.php" class="icon-btn" title="Đăng xuất">
                  ↩
              </a>
          <?php else: ?>
              <!-- CHƯA ĐĂNG NHẬP -->
              <a href="../admin/login.php" class="icon-btn" title="Đăng nhập">
                  👤
              </a>
          <?php endif; ?>

          <!-- Giỏ hàng -->
          <div class="icon-btn cart-badge" title="Giỏ hàng" onclick="window.location.href='gio-hang.php'">
            🛒
            <?php if (cart_count() > 0): ?>
              <span class="badge"><?php echo cart_count(); ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </header>
