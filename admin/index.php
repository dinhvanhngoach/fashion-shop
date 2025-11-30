<?php
session_start();
// Kết nối database
require_once 'config.php';

if (!defined('ADMIN_APP')) {
    define('ADMIN_APP', true);
}

// Lấy trang hiện tại
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Lấy thống kê THỰC từ database
$stats_query = "
    SELECT 
        (SELECT COALESCE(SUM(tongTien), 0) FROM DonHang 
         WHERE MONTH(ngayDatHang) = MONTH(NOW()) 
         AND YEAR(ngayDatHang) = YEAR(NOW())
         AND trangThai = 'Đã giao') as doanh_thu_thang,
        
        (SELECT COUNT(*) FROM DonHang 
         WHERE trangThai = 'Chờ xử lý') as don_hang_moi,
        
        (SELECT COALESCE(SUM(soLuongTon), 0) FROM SanPham) as san_pham_ton_kho,
        
        (SELECT COUNT(*) FROM KhachHang 
         WHERE MONTH(taiKhoanID) = MONTH(NOW())) as khach_hang_moi
";

$demo_stats = fetchOne($stats_query);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý bán hàng - <?php echo ucfirst($page); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-store"></i> FashionBox.VN</h2>
            <p>Quản lý bán hàng</p>
        </div>
        
        <div class="sidebar-menu">
            <!-- Dashboard -->
            <div class="menu-section-title">TỔNG QUAN</div>
            <a href="?page=dashboard" class="menu-item <?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            
            <!-- Quản lý sản phẩm -->
            <div class="menu-section-title">SẢN PHẨM</div>
            <a href="?page=san-pham" class="menu-item <?php echo $page == 'san-pham' ? 'active' : ''; ?>">
                <i class="fas fa-box"></i>
                <span>Quản lý sản phẩm</span>
            </a>
            <a href="?page=danh-muc" class="menu-item <?php echo $page == 'danh-muc' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i>
                <span>Danh mục & Thương hiệu</span>
            </a>
            
            <!-- Quản lý đơn hàng -->
            <div class="menu-section-title">ĐỐN HÀNG</div>
            <a href="?page=don-hang" class="menu-item <?php echo $page == 'don-hang' ? 'active' : ''; ?>">
                <i class="fas fa-shopping-cart"></i>
                <span>Quản lý đơn hàng</span>
            </a>
            <a href="?page=bao-cao" class="menu-item <?php echo $page == 'bao-cao' ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i>
                <span>Báo cáo doanh thu</span>
            </a>
            
            <!-- Quản lý kho -->
            <div class="menu-section-title">KHO HÀNG</div>
            <a href="?page=kho-hang" class="menu-item <?php echo $page == 'kho-hang' ? 'active' : ''; ?>">
                <i class="fas fa-warehouse"></i>
                <span>Quản lý kho</span>
            </a>
            <a href="?page=nhap-kho" class="menu-item <?php echo $page == 'nhap-kho' ? 'active' : ''; ?>">
                <i class="fas fa-truck-loading"></i>
                <span>Nhập kho</span>
            </a>
            <a href="?page=xuat-kho" class="menu-item <?php echo $page == 'xuat-kho' ? 'active' : ''; ?>">
                <i class="fas fa-dolly"></i>
                <span>Xuất kho</span>
            </a>
            <a href="?page=nha-cung-cap" class="menu-item <?php echo $page == 'nha-cung-cap' ? 'active' : ''; ?>">
                <i class="fas fa-truck"></i>
                <span>Nhà cung cấp</span>
            </a>
            
            <!-- Quản lý khách hàng -->
            <div class="menu-section-title">KHÁCH HÀNG</div>
            <a href="?page=khach-hang" class="menu-item <?php echo $page == 'khach-hang' ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span>Quản lý khách hàng</span>
            </a>
            <a href="?page=khieu-nai" class="menu-item <?php echo $page == 'khieu-nai' ? 'active' : ''; ?>">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Khiếu nại & Đổi trả</span>
            </a>
            
            <!-- Cài đặt -->
            <div class="menu-section-title">HỆ THỐNG</div>
            <a href="?page=cai-dat" class="menu-item <?php echo $page == 'cai-dat' ? 'active' : ''; ?>">
                <i class="fas fa-cog"></i>
                <span>Cài đặt</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <h1><?php 
                    $titles = [
                        'dashboard' => 'Dashboard',
                        'san-pham' => 'Quản lý sản phẩm',
                        'danh-muc' => 'Danh mục & Thương hiệu',
                        'don-hang' => 'Quản lý đơn hàng',
                        'bao-cao' => 'Báo cáo doanh thu',
                        'kho-hang' => 'Quản lý kho hàng',
                        'nhap-kho' => 'Nhập kho',
                        'xuat-kho' => 'Xuất kho',
                        'nha-cung-cap' => 'Nhà cung cấp',
                        'khach-hang' => 'Quản lý khách hàng',
                        'khieu-nai' => 'Khiếu nại & Đổi trả',
                        'cai-dat' => 'Cài đặt hệ thống'
                    ];
                    echo $titles[$page] ?? 'Dashboard';
                ?></h1>
                <div class="breadcrumb">
                    <i class="fas fa-home"></i> Trang chủ / <?php echo $titles[$page] ?? 'Dashboard'; ?>
                </div>
            </div>
            <div class="header-right">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Tìm kiếm...">
                </div>
                
                <!-- Dropdown Thông báo -->
                <div class="notification-wrapper">
                    <div class="notification" onclick="toggleNotificationDropdown()">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </div>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-dropdown-header">
                            <h4><i class="fas fa-bell"></i> Thông báo</h4>
                            <a href="#" onclick="markAllAsRead(); return false;">Đánh dấu đã đọc</a>
                        </div>
                        <div class="notification-list">
                            <div class="notification-item unread">
                                <div class="notification-icon bg-blue">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <div class="notification-content">
                                    <strong>Đơn hàng mới #DH125</strong>
                                    <p>Khách hàng Nguyễn Văn A vừa đặt đơn hàng mới</p>
                                    <span class="notification-time">5 phút trước</span>
                                </div>
                            </div>
                            <div class="notification-item unread">
                                <div class="notification-icon bg-orange">
                                    <i class="fas fa-box"></i>
                                </div>
                                <div class="notification-content">
                                    <strong>Sản phẩm sắp hết hàng</strong>
                                    <p>Áo thun nam có cổ Polo trắng chỉ còn 5 sản phẩm</p>
                                    <span class="notification-time">1 giờ trước</span>
                                </div>
                            </div>
                            <div class="notification-item">
                                <div class="notification-icon bg-red">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div class="notification-content">
                                    <strong>Khiếu nại mới</strong>
                                    <p>Khách hàng Trần Thị B gửi khiếu nại về đơn #DH123</p>
                                    <span class="notification-time">3 giờ trước</span>
                                </div>
                            </div>
                        </div>
                        <div class="notification-dropdown-footer">
                            <a href="?page=thong-bao">Xem tất cả thông báo</a>
                        </div>
                    </div>
                </div>
                
                <!-- Dropdown Admin -->
                <div class="user-wrapper">
                    <div class="user-info" onclick="toggleUserDropdown()">
                        <div class="user-avatar">A</div>
                        <span>Admin</span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="user-dropdown" id="userDropdown">
                        <div class="user-dropdown-header">
                            <div class="user-avatar-large">A</div>
                            <div class="user-dropdown-info">
                                <strong>Administrator</strong>
                                <p>admin@fashionbox.vn</p>
                            </div>
                        </div>
                        <div class="user-dropdown-menu">
                            <a href="?page=ho-so"><i class="fas fa-user"></i> Hồ sơ của tôi</a>
                            <a href="?page=cai-dat"><i class="fas fa-cog"></i> Cài đặt hệ thống</a>
                            <a href="?page=doi-mat-khau"><i class="fas fa-key"></i> Đổi mật khẩu</a>
                            <a href="?page=hoat-dong"><i class="fas fa-history"></i> Lịch sử hoạt động</a>
                            <hr>
                            <a href="logout.php" class="text-danger"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content theo page -->
        <?php
        switch($page) {
            case 'dashboard':
                include 'pages/dashboard.php';
                break;
            case 'san-pham':
                include 'pages/san-pham.php';
                break;
            case 'danh-muc':
                include 'pages/danh-muc.php';
                break;
            case 'don-hang':
                include 'pages/don-hang.php';
                break;
            case 'bao-cao':
                include 'pages/bao-cao.php';
                break;
            case 'kho-hang':
                include 'pages/kho-hang.php';
                break;
            case 'nhap-kho':
                include 'pages/nhap-kho.php';
                break;
            case 'xuat-kho':
                include 'pages/xuat-kho.php';
                break;
            case 'nha-cung-cap':
                include 'pages/nha-cung-cap.php';
                break;
            case 'khach-hang':
                include 'pages/khach-hang.php';
                break;
            case 'khieu-nai':
                include 'pages/khieu-nai.php';
                break;
            case 'cai-dat':
                include 'pages/cai-dat.php';
                break;
            default:
                include 'pages/dashboard.php';
        }
        ?>
    </div>

    <script src="admin_script_js.js?v=<?php echo time(); ?>"></script>
</body>
</html>