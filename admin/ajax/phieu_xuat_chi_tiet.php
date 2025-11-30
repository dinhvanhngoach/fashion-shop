<?php
// File: admin/ajax/phieu_xuat_chi_tiet.php
// Lấy thông tin chi tiết phiếu xuất kho

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

// Kiểm tra ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID phiếu xuất không hợp lệ'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$phieuXuatID = (int)$_GET['id'];

try {
    // Lấy thông tin phiếu xuất
    $phieuXuat = fetchOne("
        SELECT 
            px.phieuXuatID as id,
            px.maPhieu,
            px.loaiXuat,
            COALESCE(CONCAT('DH', LPAD(dh.donHangID, 3, '0')), 'N/A') as maDonHang,
            COALESCE(kh.hoTen, px.nguoiNhan) as nguoiNhan,
            COALESCE(nv.hoTen, 'N/A') as nguoiXuat,
            DATE_FORMAT(px.ngayXuat, '%d/%m/%Y %H:%i') as ngayXuat,
            px.lyDoXuat,
            px.ghiChu,
            px.tongTien,
            px.trangThai
        FROM PhieuXuatKho px
        LEFT JOIN DonHang dh ON px.donHangID = dh.donHangID
        LEFT JOIN KhachHang kh ON dh.khachHangID = kh.khachHangID
        LEFT JOIN NhanVien nv ON px.nhanVienID = nv.nhanVienID
        WHERE px.phieuXuatID = $phieuXuatID
    ");
    
    if (!$phieuXuat) {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy phiếu xuất'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Lấy chi tiết sản phẩm
    $sanPham = fetchAll("
        SELECT 
            sp.tenSanPham,
            CONCAT('SP', LPAD(sp.sanPhamID, 3, '0')) as maSP,
            ct.soLuong,
            ct.donGiaXuat,
            ct.thanhTien,
            ct.ghiChu
        FROM ChiTietPhieuXuat ct
        JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
        WHERE ct.phieuXuatID = $phieuXuatID
    ");
    
    // Trả về dữ liệu
    echo json_encode([
        'success' => true,
        'id' => $phieuXuat['id'],
        'maPhieu' => $phieuXuat['maPhieu'],
        'loaiXuat' => $phieuXuat['loaiXuat'],
        'maDonHang' => $phieuXuat['maDonHang'],
        'nguoiNhan' => $phieuXuat['nguoiNhan'],
        'nguoiXuat' => $phieuXuat['nguoiXuat'],
        'ngayXuat' => $phieuXuat['ngayXuat'],
        'lyDoXuat' => $phieuXuat['lyDoXuat'],
        'ghiChu' => $phieuXuat['ghiChu'],
        'tongTien' => $phieuXuat['tongTien'],
        'trangThai' => $phieuXuat['trangThai'],
        'sanPham' => $sanPham
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
