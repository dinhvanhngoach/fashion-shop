<?php
// File: admin/ajax/khieu_nai_api.php
// API xử lý khiếu nại và đổi trả

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

try {
    switch($action) {
        // Lấy chi tiết khiếu nại
        case 'get':
            if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID không hợp lệ'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            $id = (int)$_GET['id'];
            
            // Lấy thông tin khiếu nại
            $khieuNai = fetchOne("
                SELECT 
                    kn.khieuNaiID as id,
                    kn.donHangID,
                    CONCAT('DH', LPAD(dh.donHangID, 3, '0')) as maDonHang,
                    kh.hoTen as tenKhachHang,
                    kh.soDienThoai as sdtKhachHang,
                    kh.email as emailKhachHang,
                    kn.loaiKhieuNai,
                    kn.noiDung,
                    kn.trangThai,
                    DATE_FORMAT(kn.ngayTao, '%d/%m/%Y %H:%i') as ngayTao,
                    dh.tongTien as giaTriDonHang,
                    dh.trangThai as trangThaiDonHang
                FROM KhieuNai kn
                LEFT JOIN DonHang dh ON kn.donHangID = dh.donHangID
                LEFT JOIN KhachHang kh ON kn.khachHangID = kh.khachHangID
                WHERE kn.khieuNaiID = $id
            ");
            
            if (!$khieuNai) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy khiếu nại'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Thêm các trường mặc định
            $khieuNai['phanHoi'] = null;
            $khieuNai['nguoiXuLy'] = 'Chưa xử lý';
            $khieuNai['ngayXuLy'] = null;
            $khieuNai['sanPham'] = []; // Tạm thời để trống
            
            echo json_encode([
                'success' => true,
                'data' => $khieuNai
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        // Cập nhật trạng thái
        case 'update':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID không hợp lệ'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            $id = (int)$_POST['id'];
            $trangThai = escape($_POST['trangThai']);
            
            if (empty($trangThai)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Trạng thái là bắt buộc'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            $sql = "UPDATE KhieuNai SET trangThai = '$trangThai' WHERE khieuNaiID = $id";
            
            if (query($sql)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Cập nhật khiếu nại thành công'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Lỗi khi cập nhật khiếu nại'
                ], JSON_UNESCAPED_UNICODE);
            }
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Action không hợp lệ'
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
