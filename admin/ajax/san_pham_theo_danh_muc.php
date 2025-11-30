<?php
// File: admin/ajax/san_pham_theo_danh_muc.php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

// Kiểm tra danh mục
if (!isset($_GET['dm']) || empty($_GET['dm'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Danh mục không hợp lệ'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$danhMuc = escape($_GET['dm']);

try {
    // Lấy thống kê danh mục
    $stats = fetchOne("
        SELECT 
            COUNT(*) as tongSP,
            SUM(soLuongTon) as tongTonKho,
            SUM(soLuongTon * donGia) as giaTriKho
        FROM SanPham
        WHERE danhMuc = '$danhMuc'
    ");
    
    // Lấy danh sách sản phẩm
    $sanPham = fetchAll("
        SELECT 
            sanPhamID as id,
            CONCAT('SP', LPAD(sanPhamID, 3, '0')) as maSP,
            tenSanPham as tenSP,
            soLuongTon as tonKho,
            donGia,
            CASE 
                WHEN soLuongTon = 0 THEN 'Hết hàng'
                WHEN soLuongTon < 20 THEN 'Sắp hết'
                ELSE 'Còn hàng'
            END as trangThai
        FROM SanPham
        WHERE danhMuc = '$danhMuc'
        ORDER BY soLuongTon ASC
        LIMIT 50
    ");
    
    // Trả về dữ liệu
    echo json_encode([
        'success' => true,
        'danhMuc' => $danhMuc,
        'tongSP' => $stats['tongSP'],
        'tongTonKho' => $stats['tongTonKho'],
        'giaTriKho' => $stats['giaTriKho'],
        'sanPham' => $sanPham
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>