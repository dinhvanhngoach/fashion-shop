<?php
require_once 'config.php'; // chứa kết nối DB + hàm fetchAll, fetchOne, escape

// ===== LẤY THAM SỐ LỌC =====
$search        = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterDanhMuc = isset($_GET['dm'])     ? trim($_GET['dm'])     : '';
$filterTonKho  = isset($_GET['tk'])     ? trim($_GET['tk'])     : '';

// ===== XÂY WHERE GIỐNG TRANG KHO-HANG =====
$whereClause = 'WHERE 1=1';

if ($search !== '') {
    $s = escape($search);
    $whereClause .= " AND (sp.tenSanPham LIKE '%$s%' 
                        OR CONCAT('SP', LPAD(sp.sanPhamID, 3, '0')) LIKE '%$s%')";
}

if ($filterDanhMuc !== '') {
    $dm = escape($filterDanhMuc);
    $whereClause .= " AND sp.danhMuc = '$dm'";
}

if ($filterTonKho !== '') {
    if ($filterTonKho == 'het') {
        $whereClause .= " AND sp.soLuongTon = 0";
    } elseif ($filterTonKho == 'sap_het') {
        $whereClause .= " AND sp.soLuongTon > 0 AND sp.soLuongTon < 20";
    } elseif ($filterTonKho == 'con_hang') {
        $whereClause .= " AND sp.soLuongTon >= 20";
    }
}

// ===== LẤY DỮ LIỆU TỒN KHO (KHÔNG PHÂN TRANG) =====
$sql = "
    SELECT 
        sp.sanPhamID AS id,
        CONCAT('SP', LPAD(sp.sanPhamID, 3, '0')) AS maSP,
        sp.tenSanPham AS ten,
        sp.danhMuc,
        sp.donGia AS gia,
        sp.soLuongTon AS ton_kho,
        (sp.soLuongTon * sp.donGia) AS gia_tri,
        CASE 
            WHEN sp.soLuongTon = 0 THEN 'Hết hàng'
            WHEN sp.soLuongTon < 20 THEN 'Sắp hết'
            ELSE 'Còn hàng'
        END AS trang_thai,
        COALESCE(
            (SELECT SUM(ctn.soLuong)
             FROM ChiTietPhieuNhap ctn
             JOIN PhieuNhapKho pn ON ctn.phieuNhapID = pn.phieuNhapID
             WHERE ctn.sanPhamID = sp.sanPhamID
               AND pn.trangThai = 'Hoàn thành'), 0
        ) AS tong_nhap,
        COALESCE(
            (SELECT SUM(ctx.soLuong)
             FROM ChiTietPhieuXuat ctx
             JOIN PhieuXuatKho px ON ctx.phieuXuatID = px.phieuXuatID
             WHERE ctx.sanPhamID = sp.sanPhamID
               AND px.trangThai = 'Hoàn thành'), 0
        ) AS tong_xuat
    FROM SanPham sp
    $whereClause
    ORDER BY sp.danhMuc, sp.soLuongTon ASC, sp.tenSanPham ASC
";

$rows = fetchAll($sql);

// ===== HEADER TRẢ VỀ FILE EXCEL (.xls) =====
$filename = 'kho_hang_' . date('Ymd_His') . '.xls';

header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// BOM để Excel đọc đúng UTF-8
echo "\xEF\xBB\xBF";
?>
<table border="1">
    <thead>
        <tr>
            <th>Mã SP</th>
            <th>Tên sản phẩm</th>
            <th>Danh mục</th>
            <th>Tồn kho</th>
            <th>Đơn giá</th>
            <th>Giá trị tồn</th>
            <th>Tổng nhập</th>
            <th>Tổng xuất</th>
            <th>Trạng thái</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="9">Không có dữ liệu</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo $r['maSP']; ?></td>
                    <td><?php echo htmlspecialchars($r['ten']); ?></td>
                    <td><?php echo htmlspecialchars($r['danhMuc']); ?></td>
                    <td><?php echo (int)$r['ton_kho']; ?></td>
                    <td><?php echo number_format($r['gia']); ?></td>
                    <td><?php echo number_format($r['gia_tri']); ?></td>
                    <td><?php echo number_format($r['tong_nhap']); ?></td>
                    <td><?php echo number_format($r['tong_xuat']); ?></td>
                    <td><?php echo $r['trang_thai']; ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
