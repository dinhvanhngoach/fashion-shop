<?php
// File: admin/ajax/khach_hang_chi_tiet.php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

// Kiểm tra ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'ID khách hàng không hợp lệ'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$khachHangID = (int)$_GET['id'];

try {
    // Lấy thông tin khách hàng
    $khachHang = fetchOne("
        SELECT 
            kh.khachHangID as id,
            kh.hoTen as ten,
            kh.soDienThoai as sdt,
            kh.email,
            kh.diaChi,
            DATE_FORMAT(tk.ngayTao, '%d/%m/%Y %H:%i') as ngayDangKy,
            COALESCE(SUM(CASE WHEN dh.trangThai = 'Đã giao' THEN dh.tongTien ELSE 0 END), 0) as tongMua,
            COUNT(CASE WHEN dh.trangThai = 'Đã giao' THEN 1 END) as soDonHang
        FROM KhachHang kh
        LEFT JOIN TaiKhoan tk ON kh.taiKhoanID = tk.taiKhoanID
        LEFT JOIN DonHang dh ON kh.khachHangID = dh.khachHangID
        WHERE kh.khachHangID = $khachHangID
        GROUP BY kh.khachHangID
    ");
    
    if (!$khachHang) {
        echo json_encode([
            'success' => false,
            'message' => 'Không tìm thấy khách hàng'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Lấy lịch sử đơn hàng (10 đơn gần nhất)
    $donHang = fetchAll("
        SELECT 
            CONCAT('DH', LPAD(donHangID, 3, '0')) as maDon,
            DATE_FORMAT(ngayDatHang, '%d/%m/%Y') as ngayDat,
            tongTien,
            trangThai
        FROM DonHang
        WHERE khachHangID = $khachHangID
        ORDER BY ngayDatHang DESC
        LIMIT 10
    ");
    
    // Trả về dữ liệu
    echo json_encode([
        'success' => true,
        'id' => $khachHang['id'],
        'ten' => $khachHang['ten'],
        'sdt' => $khachHang['sdt'],
        'email' => $khachHang['email'],
        'diaChi' => $khachHang['diaChi'],
        'ngayDangKy' => $khachHang['ngayDangKy'],
        'tongMua' => $khachHang['tongMua'],
        'soDonHang' => $khachHang['soDonHang'],
        'donHang' => $donHang
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>