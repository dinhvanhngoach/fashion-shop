<?php
session_start();
require_once 'config.php';

// CHẶN NẾU CHƯA ĐĂNG NHẬP ADMIN
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['taiKhoanID'])) {
    header("Location: login.php?error=no_permission");
    exit();
}

// Lấy filter giống trang sản phẩm
$search        = isset($_GET['search']) ? escape($_GET['search']) : '';
$filterDanhMuc = isset($_GET['dm'])     ? escape($_GET['dm'])     : '';

// Điều kiện where
$whereClause = " WHERE 1=1 ";
if ($search) {
    $whereClause .= " AND (tenSanPham LIKE '%$search%' OR danhMuc LIKE '%$search%')";
}
if ($filterDanhMuc) {
    $whereClause .= " AND danhMuc = '$filterDanhMuc'";
}

// Lấy dữ liệu sản phẩm, sắp xếp theo danh mục rồi tới ID
$query = "
    SELECT 
        sanPhamID,
        tenSanPham,
        danhMuc,
        donGia,
        soLuongTon,
        moTa,
        CASE WHEN soLuongTon > 0 THEN 'Còn hàng' ELSE 'Hết hàng' END AS trang_thai
    FROM SanPham
    $whereClause
    ORDER BY danhMuc ASC, sanPhamID DESC
";

$data = fetchAll($query);

// Tên file
$filename = "danh_sach_san_pham_" . date('Ymd_His') . ".xls";

// HEADER cho Excel (kiểu .xls cũ – Excel vẫn mở bình thường)
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Bắt đầu xuất HTML table – Excel sẽ đọc như file Excel
echo '<html>';
echo '<head><meta charset="UTF-8"></head>';
echo '<body>';

if (empty($data)) {
    echo '<h3>Không tìm thấy sản phẩm với bộ lọc hiện tại.</h3>';
} else {
    $currentCategory = null;

    foreach ($data as $row) {
        // Khi đổi danh mục → in tiêu đề mới + tạo bảng mới
        if ($currentCategory !== $row['danhMuc']) {
            // Nếu không phải danh mục đầu tiên thì đóng bảng cũ lại
            if ($currentCategory !== null) {
                echo '</tbody></table><br><br>';
            }

            $currentCategory = $row['danhMuc'];

            // Tiêu đề danh mục
            echo '<h3>Danh mục: ' . htmlspecialchars($currentCategory) . '</h3>';

            // Mở bảng mới
            echo '<table border="1" cellspacing="0" cellpadding="5">';
            echo '<thead style="font-weight:bold; background-color:#dfe6f1;">';
            echo '<tr>';
            echo '<th>Mã sản phẩm</th>';
            echo '<th>Tên sản phẩm</th>';
            echo '<th>Danh mục</th>';
            echo '<th>Giá bán (VND)</th>';
            echo '<th>Số lượng tồn</th>';
            echo '<th>Trạng thái</th>';
            echo '<th>Mô tả</th>';
            echo '</tr>';
            echo '</thead>';
            echo '<tbody>';
        }

        $maSP = 'SP' . str_pad($row['sanPhamID'], 3, '0', STR_PAD_LEFT);

        echo '<tr>';
        echo '<td>' . htmlspecialchars($maSP) . '</td>';
        echo '<td>' . htmlspecialchars($row['tenSanPham']) . '</td>';
        echo '<td>' . htmlspecialchars($row['danhMuc']) . '</td>';
        echo '<td>' . (int)$row['donGia'] . '</td>';
        echo '<td>' . (int)$row['soLuongTon'] . '</td>';
        echo '<td>' . htmlspecialchars($row['trang_thai']) . '</td>';
        echo '<td>' . htmlspecialchars($row['moTa']) . '</td>';
        echo '</tr>';
    }

    // Đóng bảng cuối cùng
    echo '</tbody></table>';
}

echo '</body></html>';
exit;
