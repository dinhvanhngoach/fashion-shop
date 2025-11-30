<?php
session_start();
require_once 'config.php';

// CHẶN NẾU CHƯA ĐĂNG NHẬP
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['vaiTro'])) {
    header('Location: login.php?error=no_permission');
    exit();
}
if ($_SESSION['vaiTro'] !== 'Admin' && $_SESSION['vaiTro'] !== 'NhanVien') {
    header('Location: login.php?error=no_permission');
    exit();
}

// ====== NHẬN THAM SỐ ======
$start_date      = $_GET['start_date'] ?? date('Y-m-01');
$end_date        = $_GET['end_date']   ?? date('Y-m-d');
$product_filter  = $_GET['product']    ?? '';
$category_filter = $_GET['category']   ?? '';
$tab             = $_GET['tab']        ?? 'sales';

// XỬ LÝ FILTER SẢN PHẨM / DANH MỤC (giống bao-cao.php)
$product_where  = "";
$category_where = "";

if (!empty($product_filter)) {
    $product_where = " AND sp.sanPhamID = " . intval($product_filter);
}
if (!empty($category_filter)) {
    $category_where = " AND sp.danhMuc = '" . escape($category_filter) . "'";
}

// ====== CHUẨN BỊ DỮ LIỆU TÙY THEO TAB ======
if ($tab === 'inventory') {
    // KHO
    $inventory_where = "1=1";
    if (!empty($category_filter)) {
        $inventory_where .= " AND danhMuc = '" . escape($category_filter) . "'";
    }
    if (!empty($product_filter)) {
        $inventory_where .= " AND sanPhamID = " . intval($product_filter);
    }

    $inventory = fetchAll("
        SELECT 
            tenSanPham,
            danhMuc,
            soLuongTon,
            CASE 
                WHEN soLuongTon = 0 THEN 'Hết hàng'
                WHEN soLuongTon <= 5 THEN 'Sắp hết'
                WHEN soLuongTon <= 20 THEN 'Tồn ít'
                ELSE 'Đủ hàng'
            END as trangThai
        FROM SanPham
        WHERE $inventory_where
        ORDER BY soLuongTon ASC
    ");

    $slow_moving = fetchAll("
        SELECT 
            sp.tenSanPham,
            sp.soLuongTon,
            COALESCE(MAX(dh.ngayDatHang), '2020-01-01') as lanBanCuoi,
            DATEDIFF(NOW(), COALESCE(MAX(dh.ngayDatHang), '2020-01-01')) as soNgayKhongBan
        FROM SanPham sp
        LEFT JOIN ChiTietDonHang ct ON sp.sanPhamID = ct.sanPhamID
        LEFT JOIN DonHang dh ON ct.donHangID = dh.donHangID AND dh.trangThai = 'Đã giao'
        WHERE sp.soLuongTon > 0
        $product_where
        $category_where
        GROUP BY sp.sanPhamID
        HAVING soNgayKhongBan >= 30
        ORDER BY soNgayKhongBan DESC
    ");

} elseif ($tab === 'customer') {
    // KHÁCH HÀNG
    $top_customers = fetchAll("
        SELECT 
            kh.hoTen,
            kh.email,
            COUNT(dh.donHangID) as soDonHang,
            SUM(dh.tongTien) as tongChiTieu
        FROM KhachHang kh
        JOIN DonHang dh ON kh.khachHangID = dh.khachHangID
        WHERE dh.trangThai = 'Đã giao'
        AND dh.ngayDatHang BETWEEN '$start_date' AND '$end_date'
        GROUP BY kh.khachHangID
        ORDER BY tongChiTieu DESC
    ");

    $aov_stats = fetchOne("
        SELECT 
            COUNT(*) as tongDon,
            SUM(tongTien) as tongDoanhThu,
            ROUND(AVG(tongTien), 0) as giaTriTrungBinh
        FROM DonHang
        WHERE trangThai = 'Đã giao'
        AND ngayDatHang BETWEEN '$start_date' AND '$end_date'
    ");
    if (!$aov_stats) $aov_stats = ['tongDon'=>0,'tongDoanhThu'=>0,'giaTriTrungBinh'=>0];

} elseif ($tab === 'revenue') {
    // DOANH THU THEO SẢN PHẨM
    $revenue_by_product = fetchAll("
        SELECT 
            sp.tenSanPham,
            sp.danhMuc,
            SUM(ct.soLuong) as soLuongBan,
            SUM(ct.soLuong * ct.donGia) as doanhThu
        FROM ChiTietDonHang ct
        JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
        JOIN DonHang dh ON ct.donHangID = dh.donHangID
        WHERE dh.trangThai = 'Đã giao'
        AND dh.ngayDatHang BETWEEN '$start_date' AND '$end_date'
        $product_where
        $category_where
        GROUP BY sp.sanPhamID
        ORDER BY doanhThu DESC
    ");

} else {
    // SALES (TAB MẶC ĐỊNH)
    $sales_by_month = fetchAll("
        SELECT 
            DATE_FORMAT(ngayDatHang, '%m/%Y') as thang,
            COUNT(*) as soDon,
            SUM(tongTien) as doanhThu
        FROM DonHang
        WHERE trangThai = 'Đã giao'
        AND ngayDatHang BETWEEN '$start_date' AND '$end_date'
        GROUP BY DATE_FORMAT(ngayDatHang, '%Y-%m')
        ORDER BY ngayDatHang ASC
    ");

    $top_products = fetchAll("
        SELECT 
            sp.tenSanPham,
            SUM(ct.soLuong) as soLuongBan,
            SUM(ct.soLuong * ct.donGia) as doanhThu
        FROM ChiTietDonHang ct
        JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
        JOIN DonHang dh ON ct.donHangID = dh.donHangID
        WHERE dh.trangThai = 'Đã giao'
        AND dh.ngayDatHang BETWEEN '$start_date' AND '$end_date'
        $product_where
        $category_where
        GROUP BY sp.sanPhamID
        ORDER BY soLuongBan DESC
    ");

    $order_stats = fetchOne("
        SELECT 
            COUNT(*) as tongDon,
            SUM(CASE WHEN trangThai = 'Đã hủy' THEN 1 ELSE 0 END) as donHuy,
            ROUND(SUM(CASE WHEN trangThai = 'Đã hủy' THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) as tyLeHuy
        FROM DonHang
        WHERE ngayDatHang BETWEEN '$start_date' AND '$end_date'
    ");
    if (!$order_stats) $order_stats = ['tongDon'=>0,'donHuy'=>0,'tyLeHuy'=>0];
}

// ====== HEADER XUẤT EXCEL (.XLS GIẢ) ======
$filename = "bao_cao_{$tab}_" . date('Ymd_His') . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// ====== IN HTML TABLE ======
echo '<html><head><meta charset="UTF-8"></head><body>';

echo '<h2>BÁO CÁO THỐNG KÊ - ' . strtoupper($tab) . '</h2>';
echo '<p><strong>Khoảng thời gian:</strong> ' . htmlspecialchars($start_date) . ' đến ' . htmlspecialchars($end_date) . '</p>';

if (!empty($product_filter) || !empty($category_filter)) {
    echo '<p><strong>Bộ lọc:</strong> ';
    if (!empty($product_filter))  echo ' Sản phẩm ID = ' . intval($product_filter) . ';';
    if (!empty($category_filter)) echo ' Danh mục = ' . htmlspecialchars($category_filter) . ';';
    echo '</p>';
}

echo '<br />';

if ($tab === 'inventory') {
    // TỒN KHO
    echo '<h3>Tình trạng tồn kho</h3>';
    echo '<table border="1" cellpadding="6" cellspacing="0">';
    echo '<tr style="font-weight:bold;background:#dfe6f1">
            <th>Tên sản phẩm</th>
            <th>Danh mục</th>
            <th>Số lượng tồn</th>
            <th>Trạng thái</th>
          </tr>';
    if (!empty($inventory)) {
        foreach ($inventory as $row) {
            echo '<tr>
                    <td>'.htmlspecialchars($row['tenSanPham']).'</td>
                    <td>'.htmlspecialchars($row['danhMuc']).'</td>
                    <td>'.(int)$row['soLuongTon'].'</td>
                    <td>'.htmlspecialchars($row['trangThai']).'</td>
                  </tr>';
        }
    } else {
        echo '<tr><td colspan="4">Không có dữ liệu tồn kho</td></tr>';
    }
    echo '</table><br /><br />';

    // SẢN PHẨM TỒN LÂU
    echo '<h3>Sản phẩm tồn lâu (&gt;= 30 ngày không bán)</h3>';
    echo '<table border="1" cellpadding="6" cellspacing="0">';
    echo '<tr style="font-weight:bold;background:#dfe6f1">
            <th>Tên sản phẩm</th>
            <th>Số lượng tồn</th>
            <th>Lần bán cuối</th>
            <th>Số ngày không bán</th>
          </tr>';
    if (!empty($slow_moving)) {
        foreach ($slow_moving as $row) {
            echo '<tr>
                    <td>'.htmlspecialchars($row['tenSanPham']).'</td>
                    <td>'.(int)$row['soLuongTon'].'</td>
                    <td>'.htmlspecialchars($row['lanBanCuoi']).'</td>
                    <td>'.(int)$row['soNgayKhongBan'].'</td>
                  </tr>';
        }
    } else {
        echo '<tr><td colspan="4">Không có sản phẩm tồn lâu</td></tr>';
    }
    echo '</table>';

} elseif ($tab === 'customer') {
    // KHÁCH HÀNG
    echo '<h3>Tổng quan đơn hàng</h3>';
    echo '<table border="1" cellpadding="6" cellspacing="0">
            <tr style="font-weight:bold;background:#dfe6f1">
                <th>Tổng đơn</th>
                <th>Tổng doanh thu</th>
                <th>Giá trị đơn trung bình (AOV)</th>
            </tr>
            <tr>
                <td>'.(int)$aov_stats['tongDon'].'</td>
                <td>'.number_format($aov_stats['tongDoanhThu']).'đ</td>
                <td>'.number_format($aov_stats['giaTriTrungBinh']).'đ</td>
            </tr>
          </table><br /><br />';

    echo '<h3>Top khách hàng</h3>';
    echo '<table border="1" cellpadding="6" cellspacing="0">
            <tr style="font-weight:bold;background:#dfe6f1">
                <th>#</th>
                <th>Họ tên</th>
                <th>Email</th>
                <th>Số đơn</th>
                <th>Tổng chi tiêu</th>
            </tr>';
    if (!empty($top_customers)) {
        $i = 1;
        foreach ($top_customers as $row) {
            echo '<tr>
                    <td>'.$i++.'</td>
                    <td>'.htmlspecialchars($row['hoTen']).'</td>
                    <td>'.htmlspecialchars($row['email']).'</td>
                    <td>'.(int)$row['soDonHang'].'</td>
                    <td>'.number_format($row['tongChiTieu']).'đ</td>
                  </tr>';
        }
    } else {
        echo '<tr><td colspan="5">Không có dữ liệu khách hàng</td></tr>';
    }
    echo '</table>';

} elseif ($tab === 'revenue') {
    // DOANH THU THEO SẢN PHẨM
    echo '<h3>Doanh thu theo sản phẩm</h3>';
    echo '<table border="1" cellpadding="6" cellspacing="0">
            <tr style="font-weight:bold;background:#dfe6f1">
                <th>Tên sản phẩm</th>
                <th>Danh mục</th>
                <th>Số lượng bán</th>
                <th>Doanh thu</th>
            </tr>';
    if (!empty($revenue_by_product)) {
        foreach ($revenue_by_product as $row) {
            echo '<tr>
                    <td>'.htmlspecialchars($row['tenSanPham']).'</td>
                    <td>'.htmlspecialchars($row['danhMuc']).'</td>
                    <td>'.(int)$row['soLuongBan'].'</td>
                    <td>'.number_format($row['doanhThu']).'đ</td>
                  </tr>';
        }
    } else {
        echo '<tr><td colspan="4">Không có dữ liệu doanh thu</td></tr>';
    }
    echo '</table>';

} else {
    // SALES
    echo '<h3>Thống kê đơn hàng</h3>';
    echo '<table border="1" cellpadding="6" cellspacing="0">
            <tr style="font-weight:bold;background:#dfe6f1">
                <th>Tổng đơn</th>
                <th>Đơn hủy</th>
                <th>Tỷ lệ hủy</th>
            </tr>
            <tr>
                <td>'.(int)$order_stats['tongDon'].'</td>
                <td>'.(int)$order_stats['donHuy'].'</td>
                <td>'.$order_stats['tyLeHuy'].'%</td>
            </tr>
          </table><br /><br />';

    echo '<h3>Doanh thu theo tháng</h3>';
    echo '<table border="1" cellpadding="6" cellspacing="0">
            <tr style="font-weight:bold;background:#dfe6f1">
                <th>Tháng</th>
                <th>Số đơn</th>
                <th>Doanh thu</th>
            </tr>';
    if (!empty($sales_by_month)) {
        foreach ($sales_by_month as $row) {
            echo '<tr>
                    <td>'.htmlspecialchars($row['thang']).'</td>
                    <td>'.(int)$row['soDon'].'</td>
                    <td>'.number_format($row['doanhThu']).'đ</td>
                  </tr>';
        }
    } else {
        echo '<tr><td colspan="3">Không có dữ liệu doanh thu</td></tr>';
    }
    echo '</table><br /><br />';

    echo '<h3>Top sản phẩm bán chạy</h3>';
    echo '<table border="1" cellpadding="6" cellspacing="0">
            <tr style="font-weight:bold;background:#dfe6f1">
                <th>#</th>
                <th>Tên sản phẩm</th>
                <th>Số lượng bán</th>
                <th>Doanh thu</th>
            </tr>';
    if (!empty($top_products)) {
        $i = 1;
        foreach ($top_products as $row) {
            echo '<tr>
                    <td>'.$i++.'</td>
                    <td>'.htmlspecialchars($row['tenSanPham']).'</td>
                    <td>'.(int)$row['soLuongBan'].'</td>
                    <td>'.number_format($row['doanhThu']).'đ</td>
                  </tr>';
        }
    } else {
        echo '<tr><td colspan="4">Không có dữ liệu sản phẩm</td></tr>';
    }
    echo '</table>';
}

echo '</body></html>';
exit;
