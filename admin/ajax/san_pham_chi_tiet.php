<?php
// File: admin/ajax/san_pham_chi_tiet.php
// Lấy thông tin chi tiết 1 sản phẩm

session_start();
header('Content-Type: application/json; charset=utf-8');

// Kết nối database
require_once '../config.php';

// Kiểm tra ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID sản phẩm không hợp lệ'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$sanPhamID = (int)$_GET['id'];

try {
    // Lấy thông tin sản phẩm
    $query = "
        SELECT 
            sp.sanPhamID as id,
            CONCAT('SP', LPAD(sp.sanPhamID, 3, '0')) as ma,
            sp.tenSanPham as ten,
            sp.moTa,
            sp.donGia as gia,
            sp.soLuongTon as tonKho,
            sp.hinhAnh,
            sp.danhMuc
        FROM SanPham sp
        WHERE sp.sanPhamID = $sanPhamID
    ";
    
    $sanPham = fetchOne($query);
    
    if (!$sanPham) {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy sản phẩm'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Trả về dữ liệu
    echo json_encode([
        'success' => true,
        'id' => $sanPham['id'],
        'ma' => $sanPham['ma'],
        'ten' => $sanPham['ten'],
        'moTa' => $sanPham['moTa'],
        'gia' => $sanPham['gia'],
        'tonKho' => $sanPham['tonKho'],
        'hinhAnh' => $sanPham['hinhAnh'],
        'danhMuc' => $sanPham['danhMuc']
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>