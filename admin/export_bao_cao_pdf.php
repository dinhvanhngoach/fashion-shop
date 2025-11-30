<?php
session_start();
require_once 'config.php';

// ===== LẤY THAM SỐ =====
$tab            = $_GET['tab']        ?? 'sales';
$start_date     = $_GET['start_date'] ?? date('Y-m-01');
$end_date       = $_GET['end_date']   ?? date('Y-m-d');
$product_filter = $_GET['product']    ?? '';
$category_filter= $_GET['category']   ?? '';

// ===== XÂY DỰNG WHERE =====
$product_where = "";
$category_where = "";

if (!empty($product_filter)) {
    $product_where = " AND sp.sanPhamID = " . intval($product_filter);
}
if (!empty($category_filter)) {
    $category_where = " AND sp.danhMuc = '" . escape($category_filter) . "'";
}

// ===== QUERY CHUNG GIỐNG TRONG bao-cao.php =====

// Bán hàng – doanh thu theo tháng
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

// Top sản phẩm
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
    LIMIT 10
");

// Thống kê đơn – hủy
$order_stats = fetchOne("
    SELECT 
        COUNT(*) as tongDon,
        SUM(CASE WHEN trangThai = 'Đã hủy' THEN 1 ELSE 0 END) as donHuy,
        ROUND(
            CASE WHEN COUNT(*) = 0 
                 THEN 0 
                 ELSE SUM(CASE WHEN trangThai = 'Đã hủy' THEN 1 ELSE 0 END) / COUNT(*) * 100 
            END, 1
        ) as tyLeHuy
    FROM DonHang
    WHERE ngayDatHang BETWEEN '$start_date' AND '$end_date'
");

// Kho – tồn kho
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
    LIMIT 50
");

// Kho – hàng tồn lâu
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
    LIMIT 20
");

// Khách hàng – top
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
    LIMIT 10
");

// AOV
$aov_stats = fetchOne("
    SELECT 
        COUNT(*) as tongDon,
        SUM(tongTien) as tongDoanhThu,
        ROUND(AVG(tongTien), 0) as giaTriTrungBinh
    FROM DonHang
    WHERE trangThai = 'Đã giao'
      AND ngayDatHang BETWEEN '$start_date' AND '$end_date'
");

// Doanh thu theo sản phẩm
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
    LIMIT 20
");

// ===== DEFAULT AN TOÀN =====
if (!$order_stats) $order_stats = ['tongDon'=>0,'donHuy'=>0,'tyLeHuy'=>0];
if (!$aov_stats)   $aov_stats   = ['tongDon'=>0,'tongDoanhThu'=>0,'giaTriTrungBinh'=>0];

$tab_titles = [
    'sales'     => 'BÁN HÀNG (SALES)',
    'inventory' => 'KHO (INVENTORY)',
    'customer'  => 'KHÁCH HÀNG (CUSTOMERS)',
    'revenue'   => 'DOANH THU (REVENUE)'
];
$title = $tab_titles[$tab] ?? 'BÁO CÁO THỐNG KÊ';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>In báo cáo</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 13px; padding: 20px; }
        h1 { margin: 0 0 5px; font-size: 22px; text-transform: uppercase; }
        h2 { margin: 20px 0 10px; font-size: 18px; }
        .sub { color:#555; margin-bottom:15px; }
        .summary { display:flex; gap:15px; margin:10px 0 20px; }
        .box { padding:10px 15px; border:1px solid #ccc; border-radius:4px; }
        .box-title { font-size:12px; color:#777; text-transform:uppercase; }
        .box-value { font-size:18px; font-weight:bold; margin-top:3px; }
        table { width:100%; border-collapse:collapse; margin-top:10px; }
        th,td { border:1px solid #ccc; padding:6px 8px; text-align:left; }
        th { background:#f0f0f0; }
        .right { text-align:right; }
        .center { text-align:center; }
        @media print {
            .no-print { display:none; }
            body { padding:0; }
        }
    </style>
</head>
<body>

<div class="no-print" style="margin-bottom:10px;">
    <button onclick="window.print()">In / Lưu PDF</button>
</div>

<h1>BÁO CÁO THỐNG KÊ</h1>
<h2><?php echo $title; ?></h2>
<p class="sub">
    Khoảng thời gian: <strong><?php echo htmlspecialchars($start_date); ?></strong>
    → <strong><?php echo htmlspecialchars($end_date); ?></strong><br>
    <?php if ($product_filter): ?>
        Sản phẩm: <strong><?php echo intval($product_filter); ?></strong><br>
    <?php endif; ?>
    <?php if ($category_filter): ?>
        Danh mục: <strong><?php echo htmlspecialchars($category_filter); ?></strong><br>
    <?php endif; ?>
</p>

<?php if ($tab === 'sales'): ?>

    <div class="summary">
        <div class="box">
            <div class="box-title">Tổng đơn hàng</div>
            <div class="box-value"><?php echo number_format($order_stats['tongDon']); ?></div>
        </div>
        <div class="box">
            <div class="box-title">Đơn hủy</div>
            <div class="box-value"><?php echo number_format($order_stats['donHuy']); ?></div>
        </div>
        <div class="box">
            <div class="box-title">Tỷ lệ hủy</div>
            <div class="box-value"><?php echo $order_stats['tyLeHuy']; ?>%</div>
        </div>
    </div>

    <h2>Doanh thu theo tháng</h2>
    <table>
        <thead>
        <tr>
            <th>Tháng</th>
            <th class="right">Số đơn</th>
            <th class="right">Doanh thu</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($sales_by_month)): ?>
            <tr><td colspan="3" class="center">Không có dữ liệu</td></tr>
        <?php else: ?>
            <?php foreach ($sales_by_month as $row): ?>
                <tr>
                    <td><?php echo $row['thang']; ?></td>
                    <td class="right"><?php echo number_format($row['soDon']); ?></td>
                    <td class="right"><?php echo number_format($row['doanhThu']); ?>đ</td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <h2>Top 10 sản phẩm bán chạy</h2>
    <table>
        <thead>
        <tr>
            <th>#</th>
            <th>Tên sản phẩm</th>
            <th class="right">Số lượng bán</th>
            <th class="right">Doanh thu</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($top_products)): ?>
            <tr><td colspan="4" class="center">Không có dữ liệu</td></tr>
        <?php else: ?>
            <?php foreach ($top_products as $i => $p): ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td><?php echo $p['tenSanPham']; ?></td>
                    <td class="right"><?php echo number_format($p['soLuongBan']); ?></td>
                    <td class="right"><?php echo number_format($p['doanhThu']); ?>đ</td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'inventory'): ?>

    <h2>Tình trạng tồn kho</h2>
    <table>
        <thead>
        <tr>
            <th>Tên sản phẩm</th>
            <th>Danh mục</th>
            <th class="right">Số lượng tồn</th>
            <th>Trạng thái</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($inventory)): ?>
            <tr><td colspan="4" class="center">Không có dữ liệu</td></tr>
        <?php else: ?>
            <?php foreach ($inventory as $item): ?>
                <tr>
                    <td><?php echo $item['tenSanPham']; ?></td>
                    <td><?php echo $item['danhMuc']; ?></td>
                    <td class="right"><?php echo number_format($item['soLuongTon']); ?></td>
                    <td><?php echo $item['trangThai']; ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <h2>Sản phẩm tồn lâu (&gt;= 30 ngày không bán)</h2>
    <table>
        <thead>
        <tr>
            <th>Tên sản phẩm</th>
            <th class="right">Số lượng tồn</th>
            <th>Lần bán cuối</th>
            <th class="right">Số ngày không bán</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($slow_moving)): ?>
            <tr><td colspan="4" class="center">Không có sản phẩm tồn lâu</td></tr>
        <?php else: ?>
            <?php foreach ($slow_moving as $item): ?>
                <tr>
                    <td><?php echo $item['tenSanPham']; ?></td>
                    <td class="right"><?php echo number_format($item['soLuongTon']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($item['lanBanCuoi'])); ?></td>
                    <td class="right"><?php echo $item['soNgayKhongBan']; ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'customer'): ?>

    <div class="summary">
        <div class="box">
            <div class="box-title">Tổng đơn hàng</div>
            <div class="box-value"><?php echo number_format($aov_stats['tongDon']); ?></div>
        </div>
        <div class="box">
            <div class="box-title">Tổng doanh thu</div>
            <div class="box-value">
                <?php echo number_format($aov_stats['tongDoanhThu'] / 1000000, 1); ?>M
            </div>
        </div>
        <div class="box">
            <div class="box-title">Giá trị đơn TB (AOV)</div>
            <div class="box-value">
                <?php echo number_format($aov_stats['giaTriTrungBinh']); ?>đ
            </div>
        </div>
    </div>

    <h2>Top 10 khách hàng</h2>
    <table>
        <thead>
        <tr>
            <th>#</th>
            <th>Họ tên</th>
            <th>Email</th>
            <th class="right">Số đơn</th>
            <th class="right">Tổng chi tiêu</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($top_customers)): ?>
            <tr><td colspan="5" class="center">Không có dữ liệu</td></tr>
        <?php else: ?>
            <?php foreach ($top_customers as $i => $c): ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td><?php echo $c['hoTen']; ?></td>
                    <td><?php echo $c['email']; ?></td>
                    <td class="right"><?php echo number_format($c['soDonHang']); ?></td>
                    <td class="right"><?php echo number_format($c['tongChiTieu']); ?>đ</td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

<?php elseif ($tab === 'revenue'): ?>

    <h2>Doanh thu theo sản phẩm</h2>
    <table>
        <thead>
        <tr>
            <th>Tên sản phẩm</th>
            <th>Danh mục</th>
            <th class="right">Số lượng bán</th>
            <th class="right">Doanh thu</th>
        </tr>
        </thead>
        <tbody>
        <?php if (empty($revenue_by_product)): ?>
            <tr><td colspan="4" class="center">Không có dữ liệu</td></tr>
        <?php else: ?>
            <?php foreach ($revenue_by_product as $item): ?>
                <tr>
                    <td><?php echo $item['tenSanPham']; ?></td>
                    <td><?php echo $item['danhMuc']; ?></td>
                    <td class="right"><?php echo number_format($item['soLuongBan']); ?></td>
                    <td class="right"><?php echo number_format($item['doanhThu']); ?>đ</td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

<?php endif; ?>

</body>
</html>
