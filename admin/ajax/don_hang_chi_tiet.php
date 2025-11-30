<?php
// File: admin/ajax/don_hang_chi_tiet.php
// Mục đích: Lấy thông tin chi tiết đơn hàng

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

// Kiểm tra ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID đơn hàng không hợp lệ'
    ]);
    exit;
}

$donHangID = (int)$_GET['id'];

try {
    // Lấy thông tin đơn hàng
    $donHang = fetchOne("
        SELECT 
            dh.donHangID as id,
            CONCAT('DH', LPAD(dh.donHangID, 3, '0')) as maDon,
            kh.hoTen as khachHang,
            kh.soDienThoai as sdt,
            kh.diaChi,
            dh.tongTien,
            DATE_FORMAT(dh.ngayDatHang, '%d/%m/%Y %H:%i') as ngayDat,
            dh.trangThai
        FROM DonHang dh
        LEFT JOIN KhachHang kh ON dh.khachHangID = kh.khachHangID
        WHERE dh.donHangID = $donHangID
    ");
    
    if (!$donHang) {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy đơn hàng'
        ]);
        exit;
    }
    
    // Lấy chi tiết sản phẩm trong đơn
    $sanPham = fetchAll("
        SELECT 
            sp.tenSanPham as ten,
            ct.soLuong,
            ct.donGia,
            (ct.soLuong * ct.donGia) as thanhTien
        FROM ChiTietDonHang ct
        JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
        WHERE ct.donHangID = $donHangID
    ");
    
    // Trả về dữ liệu
    echo json_encode([
        'success' => true,
        'id' => $donHang['id'],
        'maDon' => $donHang['maDon'],
        'khachHang' => $donHang['khachHang'],
        'sdt' => $donHang['sdt'],
        'diaChi' => $donHang['diaChi'],
        'tongTien' => $donHang['tongTien'],
        'ngayDat' => $donHang['ngayDat'],
        'trangThai' => $donHang['trangThai'],
        'sanPham' => $sanPham
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ]);
}
?>