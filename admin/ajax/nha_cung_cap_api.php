<?php
// File: admin/ajax/nha_cung_cap_api.php
// API xử lý CRUD cho nhà cung cấp

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

try {
    switch($action) {
        // Thêm nhà cung cấp mới
        case 'create':
            $tenCongTy = escape($_POST['tenCongTy']);
            $nguoiLienHe = escape($_POST['nguoiLienHe']);
            $soDienThoai = escape($_POST['soDienThoai']);
            $email = escape($_POST['email']);
            $diaChi = escape($_POST['diaChi']);
            
            // Validate
            if (empty($tenCongTy) || empty($soDienThoai)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Tên công ty và số điện thoại là bắt buộc'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Kiểm tra trùng số điện thoại
            $exists = fetchOne("SELECT nhaCungCapID FROM NhaCungCap WHERE soDienThoai = '$soDienThoai'");
            if ($exists) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Số điện thoại đã tồn tại trong hệ thống'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Thêm mới
            $sql = "
                INSERT INTO NhaCungCap (tenCongTy, nguoiLienHe, soDienThoai, email, diaChi, trangThai)
                VALUES ('$tenCongTy', '$nguoiLienHe', '$soDienThoai', '$email', '$diaChi', 'Hoạt động')
            ";
            
            if (query($sql)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Thêm nhà cung cấp thành công'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Lỗi khi thêm nhà cung cấp'
                ], JSON_UNESCAPED_UNICODE);
            }
            break;
            
        // Lấy thông tin nhà cung cấp để sửa
        case 'get':
            if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID không hợp lệ'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            $id = (int)$_GET['id'];
            $ncc = fetchOne("
                SELECT 
                    nhaCungCapID as id,
                    tenCongTy,
                    nguoiLienHe,
                    soDienThoai,
                    email,
                    diaChi,
                    trangThai
                FROM NhaCungCap
                WHERE nhaCungCapID = $id
            ");
            
            if (!$ncc) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy nhà cung cấp'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            echo json_encode([
                'success' => true,
                'data' => $ncc
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        // Cập nhật nhà cung cấp
        case 'update':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID không hợp lệ'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            $id = (int)$_POST['id'];
            $tenCongTy = escape($_POST['tenCongTy']);
            $nguoiLienHe = escape($_POST['nguoiLienHe']);
            $soDienThoai = escape($_POST['soDienThoai']);
            $email = escape($_POST['email']);
            $diaChi = escape($_POST['diaChi']);
            $trangThai = escape($_POST['trangThai']);
            
            // Validate
            if (empty($tenCongTy) || empty($soDienThoai)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Tên công ty và số điện thoại là bắt buộc'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Kiểm tra nhà cung cấp tồn tại
            $exists = fetchOne("SELECT nhaCungCapID FROM NhaCungCap WHERE nhaCungCapID = $id");
            if (!$exists) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy nhà cung cấp'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Cập nhật
            $sql = "
                UPDATE NhaCungCap SET
                    tenCongTy = '$tenCongTy',
                    nguoiLienHe = '$nguoiLienHe',
                    soDienThoai = '$soDienThoai',
                    email = '$email',
                    diaChi = '$diaChi',
                    trangThai = '$trangThai'
                WHERE nhaCungCapID = $id
            ";
            
            if (query($sql)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Cập nhật nhà cung cấp thành công'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Lỗi khi cập nhật nhà cung cấp'
                ], JSON_UNESCAPED_UNICODE);
            }
            break;
            
        // Xóa nhà cung cấp
        case 'delete':
            if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'ID không hợp lệ'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            $id = (int)$_POST['id'];
            
            // Kiểm tra nhà cung cấp có phiếu nhập không
            $hasPhieuNhap = fetchOne("
                SELECT COUNT(*) as count 
                FROM PhieuNhapKho 
                WHERE nhaCungCapID = $id
            ");
            
            if ($hasPhieuNhap['count'] > 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Không thể xóa nhà cung cấp đã có phiếu nhập kho. Vui lòng chuyển sang trạng thái "Ngừng hợp tác".'
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Xóa nhà cung cấp
            $sql = "DELETE FROM NhaCungCap WHERE nhaCungCapID = $id";
            
            if (query($sql)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Xóa nhà cung cấp thành công'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Lỗi khi xóa nhà cung cấp'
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
