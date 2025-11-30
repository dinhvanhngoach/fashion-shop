<?php
require_once 'config.php';

// Lấy từ khóa tìm kiếm (nếu có)
$search = $_GET['search'] ?? '';
$search = trim($search);

// Xây WHERE giống trang danh sách
$whereClause = '';
if ($search !== '') {
    $s = escape($search);
    $whereClause = "
        WHERE kh.hoTen LIKE '%$s%' 
           OR kh.soDienThoai LIKE '%$s%' 
           OR kh.email LIKE '%$s%'
    ";
}

// Lấy dữ liệu khách hàng
$sql = "
    SELECT 
        kh.khachHangID AS id,
        kh.hoTen       AS ten,
        kh.soDienThoai AS sdt,
        kh.email,
        kh.diaChi,
        COALESCE(SUM(CASE WHEN dh.trangThai = 'Đã giao' THEN dh.tongTien ELSE 0 END), 0) AS tong_mua,
        COUNT(CASE WHEN dh.trangThai = 'Đã giao' THEN 1 END)                                  AS don_hang
    FROM KhachHang kh
    LEFT JOIN DonHang dh ON kh.khachHangID = dh.khachHangID
    $whereClause
    GROUP BY kh.khachHangID
    ORDER BY kh.khachHangID DESC
";

$rows = fetchAll($sql);

// ===== HEADER TRẢ VỀ FILE EXCEL (.xls) =====
$filename = 'khach_hang_' . date('Ymd_His') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// BOM để Excel đọc đúng tiếng Việt UTF-8
echo "\xEF\xBB\xBF";
?>
<table border="1">
    <thead>
        <tr>
            <th>ID</th>
            <th>Tên khách hàng</th>
            <th>Số điện thoại</th>
            <th>Email</th>
            <th>Địa chỉ</th>
            <th>Tổng mua (đ)</th>
            <th>Số đơn đã giao</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="7">Không có dữ liệu</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['ten']); ?></td>
                    <td><?php echo htmlspecialchars($row['sdt'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($row['email'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($row['diaChi'] ?? ''); ?></td>
                    <td><?php echo number_format($row['tong_mua']); ?></td>
                    <td><?php echo (int)$row['don_hang']; ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
