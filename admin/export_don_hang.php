<?php
session_start();
require_once "config.php";

// CHẶN NẾU CHƯA ĐĂNG NHẬP
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['vaiTro'])) {
    header("Location: login.php?error=no_permission");
    exit();
}

// CHỈ CHO ADMIN / NHÂN VIÊN
if ($_SESSION['vaiTro'] !== 'Admin' && $_SESSION['vaiTro'] !== 'NhanVien') {
    header("Location: login.php?error=no_permission");
    exit();
}

// ==== LẤY FILTER GIỐNG TRANG ĐƠN HÀNG ====
$search = isset($_GET['search']) ? escape($_GET['search']) : '';
$filterTrangThai = isset($_GET['tt']) ? escape($_GET['tt']) : '';

// ==== TẠO WHERE CLAUSE ====
$where = " WHERE 1=1 ";

if ($search) {
    $where .= " AND (
        CONCAT('DH', LPAD(dh.donHangID, 3, '0')) LIKE '%$search%' 
        OR kh.hoTen LIKE '%$search%'
        OR kh.soDienThoai LIKE '%$search%'
        OR DATE_FORMAT(dh.ngayDatHang, '%d/%m/%Y') LIKE '%$search%'
        OR DATE_FORMAT(dh.ngayDatHang, '%Y-%m-%d') LIKE '%$search%'
    )";
}

if ($filterTrangThai) {
    $where .= " AND dh.trangThai = '$filterTrangThai'";
}

// ==== LẤY TẤT CẢ ĐƠN HÀNG ====
$query = "
    SELECT 
        dh.donHangID,
        CONCAT('DH', LPAD(dh.donHangID, 3, '0')) AS ma,
        kh.hoTen AS khach_hang,
        kh.soDienThoai AS sdt,
        dh.tongTien AS tong_tien,
        DATE_FORMAT(dh.ngayDatHang, '%d/%m/%Y %H:%i') AS ngay_dat,
        dh.trangThai AS trang_thai
    FROM DonHang dh
    LEFT JOIN KhachHang kh ON dh.khachHangID = kh.khachHangID
    $where
    ORDER BY dh.ngayDatHang DESC
";

$data = fetchAll($query);

// ==== TÊN FILE ====
$filename = "don_hang_" . date("Ymd_His") . ".xls";

// ==== HEADER XUẤT EXCEL ====
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// ==== HTML TABLE CHO EXCEL ====
echo '<html><head><meta charset="UTF-8"></head><body>';
echo "<h2>Danh sách đơn hàng</h2>";

if ($search || $filterTrangThai) {
    echo "<p><strong>Bộ lọc áp dụng:</strong></p><ul>";
    if ($search) echo "<li>Tìm kiếm: <strong>$search</strong></li>";
    if ($filterTrangThai) echo "<li>Trạng thái: <strong>$filterTrangThai</strong></li>";
    echo "</ul><br>";
}

if (empty($data)) {
    echo "<h3>Không có đơn hàng phù hợp!</h3>";
    exit;
}

echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '
    <thead style="background:#dfe6f1; font-weight:bold;">
        <tr>
            <th>Mã đơn</th>
            <th>Khách hàng</th>
            <th>SĐT</th>
            <th>Tổng tiền</th>
            <th>Ngày đặt</th>
            <th>Trạng thái</th>
        </tr>
    </thead>
    <tbody>
';

foreach ($data as $row) {
    echo "<tr>
        <td>{$row['ma']}</td>
        <td>".($row['khach_hang'] ?: 'Khách lẻ')."</td>
        <td>".($row['sdt'] ?: 'N/A')."</td>
        <td>".number_format($row['tong_tien'])."đ</td>
        <td>{$row['ngay_dat']}</td>
        <td>{$row['trang_thai']}</td>
    </tr>";
}

echo "</tbody></table>";
echo "</body></html>";
exit;
?>
