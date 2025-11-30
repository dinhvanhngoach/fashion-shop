<?php
// File: admin/ajax/lich_su_nhap_xuat.php
session_start();
header('Content-Type: application/json; charset=utf-8');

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
    $sanPham = fetchOne("
        SELECT sanPhamID, tenSanPham, soLuongTon
        FROM SanPham 
        WHERE sanPhamID = $sanPhamID
    ");
    
    if (!$sanPham) {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy sản phẩm'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Lấy lịch sử nhập (20 phiếu gần nhất)
    $lichSuNhap = fetchAll("
        SELECT 
            pn.maPhieu,
            DATE_FORMAT(pn.ngayNhap, '%d/%m/%Y %H:%i') as ngayNhap,
            ctn.soLuong,
            ctn.donGiaNhap as donGia,
            pn.loaiNhap
        FROM ChiTietPhieuNhap ctn
        JOIN PhieuNhapKho pn ON ctn.phieuNhapID = pn.phieuNhapID
        WHERE ctn.sanPhamID = $sanPhamID
        AND pn.trangThai = 'Hoàn thành'
        ORDER BY pn.ngayNhap DESC
        LIMIT 20
    ");
    
    // Lấy lịch sử xuất (20 phiếu gần nhất)
    $lichSuXuat = fetchAll("
        SELECT 
            px.maPhieu,
            DATE_FORMAT(px.ngayXuat, '%d/%m/%Y %H:%i') as ngayXuat,
            ctx.soLuong,
            ctx.donGiaXuat as donGia,
            px.loaiXuat
        FROM ChiTietPhieuXuat ctx
        JOIN PhieuXuatKho px ON ctx.phieuXuatID = px.phieuXuatID
        WHERE ctx.sanPhamID = $sanPhamID
        AND px.trangThai = 'Hoàn thành'
        ORDER BY px.ngayXuat DESC
        LIMIT 20
    ");
    
    // Trả về dữ liệu
    echo json_encode([
        'success' => true,
        'tenSanPham' => $sanPham['tenSanPham'],
        'tonKhoHienTai' => $sanPham['soLuongTon'],
        'nhap' => $lichSuNhap,
        'xuat' => $lichSuXuat
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>