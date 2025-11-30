<?php
/**
 * File: admin/ajax/danh_muc_api.php
 * Mục đích: API tổng hợp cho module Danh mục
 * Hỗ trợ: Create, Read, Update, Delete + Get products
 */

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../config.php';

// Lấy action từ request
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        
        // ========================================
        // GET: Lấy dữ liệu cho modal TẠO MỚI
        // ========================================
        case 'get_for_create':
            // Lấy tất cả sản phẩm
            $allProducts = fetchAll("
                SELECT 
                    sanPhamID as id,
                    CONCAT('SP', LPAD(sanPhamID, 3, '0')) as ma,
                    tenSanPham as ten,
                    danhMuc,
                    donGia as gia,
                    soLuongTon as soLuong,
                    hinhAnh as anh
                FROM SanPham
                ORDER BY danhMuc, tenSanPham
            ");
            
            echo json_encode([
                'success' => true,
                'allProducts' => $allProducts
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        // ========================================
        // GET: Lấy dữ liệu cho modal SỬA
        // ========================================
        case 'get_for_edit':
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            
            if ($id <= 0) {
                throw new Exception('ID danh mục không hợp lệ');
            }
            
            // Lấy thông tin danh mục
            $danhMuc = fetchOne("
                SELECT 
                    danhMucID as id,
                    tenDanhMuc as ten,
                    moTa
                FROM DanhMuc
                WHERE danhMucID = $id
            ");
            
            if (!$danhMuc) {
                throw new Exception('Không tìm thấy danh mục');
            }
            
            // Lấy tất cả sản phẩm
            $allProducts = fetchAll("
                SELECT 
                    sp.sanPhamID as id,
                    CONCAT('SP', LPAD(sp.sanPhamID, 3, '0')) as ma,
                    sp.tenSanPham as ten,
                    sp.danhMuc,
                    sp.donGia as gia,
                    sp.soLuongTon as soLuong,
                    sp.hinhAnh as anh
                FROM SanPham sp
                ORDER BY 
                    CASE WHEN sp.danhMuc = '" . escape($danhMuc['ten']) . "' THEN 0 ELSE 1 END,
                    sp.tenSanPham
            ");
            
            // Lấy danh sách ID sản phẩm ĐANG THUỘC danh mục này
            $currentProducts = fetchAll("
                SELECT sanPhamID as id
                FROM SanPham
                WHERE danhMuc = '" . escape($danhMuc['ten']) . "'
            ");
            
            $currentProductIds = array_column($currentProducts, 'id');
            
            echo json_encode([
                'success' => true,
                'danhMuc' => $danhMuc,
                'allProducts' => $allProducts,
                'currentProductIds' => $currentProductIds
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        // ========================================
        // GET: Lấy chi tiết danh mục
        // ========================================
        case 'get_detail':
            $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
            
            if ($id <= 0) {
                throw new Exception('ID danh mục không hợp lệ');
            }
            
            // Lấy thông tin danh mục
            $danhMuc = fetchOne("
                SELECT 
                    danhMucID as id,
                    tenDanhMuc as ten,
                    moTa
                FROM DanhMuc
                WHERE danhMucID = $id
            ");
            
            if (!$danhMuc) {
                throw new Exception('Không tìm thấy danh mục');
            }
            
            // Lấy sản phẩm thuộc danh mục
            $sanPham = fetchAll("
                SELECT 
                    sanPhamID as id,
                    CONCAT('SP', LPAD(sanPhamID, 3, '0')) as ma,
                    tenSanPham as ten,
                    donGia,
                    soLuongTon as soLuong
                FROM SanPham
                WHERE danhMuc = '" . escape($danhMuc['ten']) . "'
                ORDER BY tenSanPham
            ");
            
            // Thống kê
            $thongKe = fetchOne("
                SELECT 
                    COUNT(*) as tongSanPham,
                    COALESCE(SUM(soLuongTon), 0) as tongTonKho,
                    COALESCE(SUM(soLuongTon * donGia), 0) as giaTriKho
                FROM SanPham
                WHERE danhMuc = '" . escape($danhMuc['ten']) . "'
            ");
            
            echo json_encode([
                'success' => true,
                'danhMuc' => $danhMuc,
                'sanPham' => $sanPham,
                'thongKe' => $thongKe
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        // ========================================
        // POST: TẠO DANH MỤC MỚI
        // ========================================
        case 'create':
            $tenDanhMuc = isset($_POST['tenDanhMuc']) ? trim($_POST['tenDanhMuc']) : '';
            $moTa = isset($_POST['moTa']) ? trim($_POST['moTa']) : '';
            $sanPhamIDs = isset($_POST['sanPhamIDs']) ? json_decode($_POST['sanPhamIDs'], true) : [];
            
            // Validate
            if (empty($tenDanhMuc)) {
                throw new Exception('Tên danh mục không được để trống');
            }
            
            // Kiểm tra trùng tên
            $existing = fetchOne("SELECT danhMucID FROM DanhMuc WHERE tenDanhMuc = '" . escape($tenDanhMuc) . "'");
            if ($existing) {
                throw new Exception('Tên danh mục đã tồn tại');
            }
            
            // Insert danh mục
            $sql = "INSERT INTO DanhMuc (tenDanhMuc, moTa) VALUES ('" . escape($tenDanhMuc) . "', '" . escape($moTa) . "')";
            query($sql);
            
            // Cập nhật sản phẩm vào danh mục
            if (!empty($sanPhamIDs) && is_array($sanPhamIDs)) {
                foreach ($sanPhamIDs as $spID) {
                    $spID = (int)$spID;
                    query("UPDATE SanPham SET danhMuc = '" . escape($tenDanhMuc) . "' WHERE sanPhamID = $spID");
                }
            }
            
            echo json_encode([
                'success' => true,
                'message' => '✅ Đã tạo danh mục mới thành công!'
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        // ========================================
        // POST: CẬP NHẬT DANH MỤC
        // ========================================
        case 'update':
            $danhMucID = isset($_POST['danhMucID']) ? (int)$_POST['danhMucID'] : 0;
            $tenDanhMuc = isset($_POST['tenDanhMuc']) ? trim($_POST['tenDanhMuc']) : '';
            $moTa = isset($_POST['moTa']) ? trim($_POST['moTa']) : '';
            $sanPhamIDs = isset($_POST['sanPhamIDs']) ? json_decode($_POST['sanPhamIDs'], true) : [];
            
            // Validate
            if ($danhMucID <= 0) {
                throw new Exception('ID danh mục không hợp lệ');
            }
            
            if (empty($tenDanhMuc)) {
                throw new Exception('Tên danh mục không được để trống');
            }
            
            // Lấy tên cũ
            $old = fetchOne("SELECT tenDanhMuc FROM DanhMuc WHERE danhMucID = $danhMucID");
            if (!$old) {
                throw new Exception('Không tìm thấy danh mục');
            }
            $tenCu = $old['tenDanhMuc'];
            
            // Kiểm tra trùng tên (nếu đổi tên)
            if ($tenDanhMuc != $tenCu) {
                $existing = fetchOne("SELECT danhMucID FROM DanhMuc WHERE tenDanhMuc = '" . escape($tenDanhMuc) . "' AND danhMucID != $danhMucID");
                if ($existing) {
                    throw new Exception('Tên danh mục đã tồn tại');
                }
            }
            
            // Update danh mục
            query("UPDATE DanhMuc SET tenDanhMuc = '" . escape($tenDanhMuc) . "', moTa = '" . escape($moTa) . "' WHERE danhMucID = $danhMucID");
            
            // Nếu đổi tên danh mục -> cập nhật tất cả sản phẩm cũ
            if ($tenDanhMuc != $tenCu) {
                query("UPDATE SanPham SET danhMuc = '" . escape($tenDanhMuc) . "' WHERE danhMuc = '" . escape($tenCu) . "'");
            }
            
            // Reset tất cả sản phẩm về NULL trước
            query("UPDATE SanPham SET danhMuc = NULL WHERE danhMuc = '" . escape($tenDanhMuc) . "'");
            
            // Gán lại sản phẩm được chọn
            if (!empty($sanPhamIDs) && is_array($sanPhamIDs)) {
                foreach ($sanPhamIDs as $spID) {
                    $spID = (int)$spID;
                    query("UPDATE SanPham SET danhMuc = '" . escape($tenDanhMuc) . "' WHERE sanPhamID = $spID");
                }
            }
            
            echo json_encode([
                'success' => true,
                'message' => '✅ Đã cập nhật danh mục thành công!'
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        // ========================================
        // POST: XÓA DANH MỤC
        // ========================================
        case 'delete':
            $danhMucID = isset($_POST['danhMucID']) ? (int)$_POST['danhMucID'] : 0;
            
            if ($danhMucID <= 0) {
                throw new Exception('ID danh mục không hợp lệ');
            }
            
            // Lấy tên danh mục
            $dm = fetchOne("SELECT tenDanhMuc FROM DanhMuc WHERE danhMucID = $danhMucID");
            if (!$dm) {
                throw new Exception('Không tìm thấy danh mục');
            }
            
            // Kiểm tra có sản phẩm không
            $count = fetchOne("SELECT COUNT(*) as total FROM SanPham WHERE danhMuc = '" . escape($dm['tenDanhMuc']) . "'");
            if ($count['total'] > 0) {
                throw new Exception('Không thể xóa danh mục vì còn ' . $count['total'] . ' sản phẩm. Vui lòng di chuyển sản phẩm trước.');
            }
            
            // Xóa danh mục
            query("DELETE FROM DanhMuc WHERE danhMucID = $danhMucID");
            
            echo json_encode([
                'success' => true,
                'message' => '✅ Đã xóa danh mục thành công!'
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        default:
            throw new Exception('Action không hợp lệ');
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>