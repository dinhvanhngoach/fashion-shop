<?php
// File: admin/ajax/phieu_nhap_chi_tiet.php
// Lấy thông tin chi tiết phiếu nhập kho

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

// Kiểm tra ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID phiếu nhập không hợp lệ'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$phieuNhapID = (int)$_GET['id'];

try {
    // Lấy thông tin phiếu nhập
    $phieuNhap = fetchOne("
        SELECT 
            pn.phieuNhapID as id,
            pn.maPhieu,
            pn.loaiNhap,
            COALESCE(ncc.tenCongTy, 'N/A') as nhaCungCap,
            COALESCE(nv.hoTen, 'N/A') as nguoiNhap,
            DATE_FORMAT(pn.ngayNhap, '%d/%m/%Y %H:%i') as ngayNhap,
            pn.lyDoNhap,
            pn.ghiChu,
            pn.tongTien,
            pn.trangThai
        FROM PhieuNhapKho pn
        LEFT JOIN NhaCungCap ncc ON pn.nhaCungCapID = ncc.nhaCungCapID
        LEFT JOIN NhanVien nv ON pn.nhanVienID = nv.nhanVienID
        WHERE pn.phieuNhapID = $phieuNhapID
    ");
    
    if (!$phieuNhap) {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy phiếu nhập'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Lấy chi tiết sản phẩm
    $sanPham = fetchAll("
        SELECT 
            sp.tenSanPham,
            ct.soLuong,
            ct.donGiaNhap,
            ct.thanhTien,
            ct.ghiChu
        FROM ChiTietPhieuNhap ct
        JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
        WHERE ct.phieuNhapID = $phieuNhapID
    ");
    
    // Trả về dữ liệu
    echo json_encode([
        'success' => true,
        'id' => $phieuNhap['id'],
        'maPhieu' => $phieuNhap['maPhieu'],
        'loaiNhap' => $phieuNhap['loaiNhap'],
        'nhaCungCap' => $phieuNhap['nhaCungCap'],
        'nguoiNhap' => $phieuNhap['nguoiNhap'],
        'ngayNhap' => $phieuNhap['ngayNhap'],
        'lyDoNhap' => $phieuNhap['lyDoNhap'],
        'ghiChu' => $phieuNhap['ghiChu'],
        'tongTien' => $phieuNhap['tongTien'],
        'trangThai' => $phieuNhap['trangThai'],
        'sanPham' => $sanPham
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>