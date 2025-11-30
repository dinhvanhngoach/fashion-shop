<?php
// ===== PHÂN TRANG =====
$limit = 20;
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $limit;

// Tìm kiếm
$search = isset($_GET['search']) ? escape($_GET['search']) : '';
$filterDanhMuc = isset($_GET['dm']) ? escape($_GET['dm']) : '';

// Kết hợp điều kiện
$whereClause = '';
if ($search && $filterDanhMuc) {
    $whereClause = "WHERE tenSanPham LIKE '%$search%' AND danhMuc = '$filterDanhMuc'";
} elseif ($search) {
    $whereClause = "WHERE tenSanPham LIKE '%$search%' OR danhMuc LIKE '%$search%'";
} elseif ($filterDanhMuc) {
    $whereClause = "WHERE danhMuc = '$filterDanhMuc'";
}

// Đếm tổng
$totalQuery = "SELECT COUNT(*) as total FROM SanPham $whereClause";
$totalResult = fetchOne($totalQuery);
$totalProducts = $totalResult['total'];
$totalPages = ceil($totalProducts / $limit);

// Lấy danh sách sản phẩm
$san_pham = fetchAll("
    SELECT 
        sp.sanPhamID as id,
        CONCAT('SP', LPAD(sp.sanPhamID, 3, '0')) as ma,
        sp.tenSanPham as ten,
        sp.danhMuc as danh_muc,
        sp.donGia as gia,
        sp.soLuongTon as ton_kho,
        sp.moTa,
        CASE WHEN sp.soLuongTon > 0 THEN 'Còn hàng' ELSE 'Hết hàng' END as trang_thai
    FROM SanPham sp
    $whereClause
    ORDER BY sp.sanPhamID DESC
    LIMIT $limit OFFSET $offset
");

// Thống kê
$stats = fetchOne("
    SELECT 
        COUNT(*) as tong_san_pham,
        SUM(CASE WHEN soLuongTon > 0 THEN 1 ELSE 0 END) as con_hang,
        SUM(CASE WHEN soLuongTon = 0 THEN 1 ELSE 0 END) as het_hang,
        SUM(soLuongTon * donGia) as gia_tri_kho
    FROM SanPham
");

$danhMucList = fetchAll("SELECT DISTINCT danhMuc FROM SanPham ORDER BY danhMuc");
?>

<!-- Thống kê -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng sản phẩm</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_san_pham']); ?></h2>
            </div>
            <div class="stat-icon blue"><i class="fas fa-box"></i></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Còn hàng</p>
                <h2 class="stat-value"><?php echo number_format($stats['con_hang']); ?></h2>
            </div>
            <div class="stat-icon green"><i class="fas fa-check"></i></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Hết hàng</p>
                <h2 class="stat-value"><?php echo number_format($stats['het_hang']); ?></h2>
            </div>
            <div class="stat-icon orange"><i class="fas fa-times"></i></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Giá trị kho</p>
                <h2 class="stat-value"><?php echo number_format($stats['gia_tri_kho']/1000000, 1); ?>M</h2>
            </div>
            <div class="stat-icon purple"><i class="fas fa-coins"></i></div>
        </div>
    </div>
</div>

<!-- Danh sách sản phẩm -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Danh sách sản phẩm</h3>
        <div class="d-flex gap-2">
            <button class="btn btn-success" onclick="openModal('themSanPham')">
                <i class="fas fa-plus"></i> Thêm sản phẩm
            </button>
            <?php
    // Tạo URL export kèm filter hiện tại
            $exportUrl = "export_san_pham.php?page=san-pham";
            if ($search) $exportUrl .= "&search=" . urlencode($search);
            if ($filterDanhMuc) $exportUrl .= "&dm=" . urlencode($filterDanhMuc);
        ?>
        <a href="<?php echo $exportUrl; ?>" class="btn btn-primary" target="_blank">
            <i class="fas fa-file-export"></i> Xuất Excel
        </a>

        </div>
    </div>

    <!-- Bộ lọc -->
    <div style="padding: 20px; background: #f5f6fa; border-bottom: 1px solid #ddd;">
        <div class="d-flex gap-2 align-center" style="flex-wrap: wrap;">
            <div style="flex: 1; min-width: 250px;">
                <form method="GET" action="" style="display: flex; gap: 10px;">
                    <input type="hidden" name="page" value="san-pham">
                    <?php if($filterDanhMuc): ?>
                    <input type="hidden" name="dm" value="<?php echo $filterDanhMuc; ?>">
                    <?php endif; ?>
                    <input type="text" name="search" class="form-control" 
                           placeholder="Tìm tên sản phẩm..." 
                           value="<?php echo htmlspecialchars($search); ?>" style="flex: 1;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Tìm
                    </button>
                </form>
            </div>
            <div style="min-width: 200px;">
                <select class="form-control" onchange="window.location.href='?page=san-pham&dm=' + this.value + '<?php echo $search ? '&search=' . urlencode($search) : ''; ?>'">
                    <option value="">-- Tất cả danh mục --</option>
                    <?php foreach($danhMucList as $dm): ?>
                    <option value="<?php echo $dm['danhMuc']; ?>" <?php echo $filterDanhMuc == $dm['danhMuc'] ? 'selected' : ''; ?>>
                        <?php echo $dm['danhMuc']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if($search || $filterDanhMuc): ?>
            <a href="?page=san-pham" class="btn btn-sm" style="background: #e74c3c; color: white;">
                <i class="fas fa-times"></i> Xóa lọc
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bảng -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>Mã SP</th>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Giá bán</th>
                    <th>Tồn kho</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($san_pham)): ?>
                    <tr><td colspan="8" class="text-center" style="padding: 40px;">
                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <p style="color: #999;">Không tìm thấy sản phẩm</p>
                    </td></tr>
                <?php else: ?>
                    <?php foreach($san_pham as $sp): ?>
                    <tr>
                        <td><input type="checkbox" class="product-checkbox"></td>
                        <td><strong><?php echo $sp['ma']; ?></strong></td>
                        <td><?php echo $sp['ten']; ?></td>
                        <td><span class="badge badge-info"><?php echo $sp['danh_muc']; ?></span></td>
                        <td><strong><?php echo number_format($sp['gia']); ?>đ</strong></td>
                        <td><?php echo number_format($sp['ton_kho']); ?></td>
                        <td>
                            <?php if($sp['trang_thai'] == 'Còn hàng'): ?>
                                <span class="badge badge-success">Còn hàng</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Hết hàng</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" 
                                    onclick="xemChiTiet(<?php echo $sp['id']; ?>)" 
                                    title="Xem chi tiết">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-primary" 
                                    onclick="suaSanPham(<?php echo $sp['id']; ?>, '<?php echo addslashes($sp['ten']); ?>', '<?php echo $sp['danh_muc']; ?>', <?php echo $sp['gia']; ?>, <?php echo $sp['ton_kho']; ?>, '<?php echo addslashes($sp['moTa'] ?? ''); ?>')" 
                                    title="Sửa">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" 
                                    onclick="xacNhanXoa(<?php echo $sp['id']; ?>, '<?php echo addslashes($sp['ten']); ?>', '<?php echo $sp['ma']; ?>')" 
                                    title="Xóa">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Phân trang -->
    <?php if($totalPages > 1): ?>
    <div style="padding: 20px; background: #f5f6fa; border-top: 1px solid #ddd;">
        <div class="d-flex justify-between align-center" style="flex-wrap: wrap; gap: 15px;">
            <div style="color: #666;">
                Hiển thị <strong><?php echo $offset + 1; ?></strong> 
                đến <strong><?php echo min($offset + $limit, $totalProducts); ?></strong> 
                trong tổng số <strong><?php echo number_format($totalProducts); ?></strong> sản phẩm
            </div>
            <div class="pagination-container">
                <?php
                $baseUrl = "?page=san-pham";
                if($search) $baseUrl .= "&search=" . urlencode($search);
                if($filterDanhMuc) $baseUrl .= "&dm=" . urlencode($filterDanhMuc);
                $range = 2;
                $start = max(1, $page - $range);
                $end = min($totalPages, $page + $range);
                ?>
                <?php if($page > 1): ?>
                    <a href="<?php echo $baseUrl; ?>&p=1" class="btn btn-sm"><i class="fas fa-angle-double-left"></i></a>
                    <a href="<?php echo $baseUrl; ?>&p=<?php echo $page - 1; ?>" class="btn btn-sm"><i class="fas fa-angle-left"></i></a>
                <?php endif; ?>
                <?php if($start > 1): ?>
                    <a href="<?php echo $baseUrl; ?>&p=1" class="btn btn-sm">1</a>
                    <?php if($start > 2): ?><span class="btn btn-sm" style="border: none;">...</span><?php endif; ?>
                <?php endif; ?>
                <?php for($i = $start; $i <= $end; $i++): ?>
                    <a href="<?php echo $baseUrl; ?>&p=<?php echo $i; ?>" class="btn btn-sm <?php echo $i == $page ? 'btn-primary' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                <?php if($end < $totalPages): ?>
                    <?php if($end < $totalPages - 1): ?><span class="btn btn-sm" style="border: none;">...</span><?php endif; ?>
                    <a href="<?php echo $baseUrl; ?>&p=<?php echo $totalPages; ?>" class="btn btn-sm"><?php echo $totalPages; ?></a>
                <?php endif; ?>
                <?php if($page < $totalPages): ?>
                    <a href="<?php echo $baseUrl; ?>&p=<?php echo $page + 1; ?>" class="btn btn-sm"><i class="fas fa-angle-right"></i></a>
                    <a href="<?php echo $baseUrl; ?>&p=<?php echo $totalPages; ?>" class="btn btn-sm"><i class="fas fa-angle-double-right"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Xem Chi Tiết -->
<div class="modal" id="xemChiTietSP">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Chi tiết sản phẩm</h3>
            <span class="modal-close" onclick="closeModal('xemChiTietSP')">×</span>
        </div>
        <div id="chiTietSPContent" style="padding: 20px;">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                <p>Đang tải...</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sửa -->
<div class="modal" id="suaSanPham">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Sửa thông tin sản phẩm</h3>
            <span class="modal-close" onclick="closeModal('suaSanPham')">×</span>
        </div>

        <!-- FORM CẬP NHẬT SẢN PHẨM -->
        <!-- LƯU Ý: KHÔNG có id="formSuaSP" -->
        <form method="POST" action="pages/san-pham-update.php">
            <input type="hidden" id="edit_sanPhamID" name="sanPhamID">

            <div class="form-row">
                <div class="form-group">
                    <label>Mã sản phẩm</label>
                    <input type="text" id="edit_maSP" class="form-control" readonly style="background: #f5f6fa;">
                </div>
                <div class="form-group">
                    <label>Tên sản phẩm *</label>
                    <input type="text" id="edit_tenSP" name="tenSanPham" class="form-control" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Danh mục *</label>
                    <select id="edit_danhMuc" name="danhMuc" class="form-control" required>
                        <?php foreach($danhMucList as $dm): ?>
                        <option><?php echo $dm['danhMuc']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Giá bán *</label>
                    <input type="number" id="edit_giaBan" name="donGia" class="form-control" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Số lượng tồn *</label>
                    <input type="number" id="edit_soLuong" name="soLuongTon" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Trạng thái</label>
                    <select id="edit_trangThai" name="trangThai" class="form-control">
                        <option value="1">Còn hàng</option>
                        <option value="0">Hết hàng</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Mô tả</label>
                <textarea id="edit_moTa" name="moTa" class="form-control" rows="3"></textarea>
            </div>

            <div class="d-flex gap-2 justify-between mt-3">
                <button type="button" class="btn" onclick="closeModal('suaSanPham')">Hủy</button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Cập nhật
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Xác Nhận Xóa -->
<div class="modal" id="xacNhanXoaSP">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" style="border-bottom: 2px solid #e74c3c;">
            <h3 style="color: #e74c3c;"><i class="fas fa-exclamation-triangle"></i> Xác nhận xóa</h3>
            <span class="modal-close" onclick="closeModal('xacNhanXoaSP')">×</span>
        </div>
        <div style="padding: 20px;">
            <div id="thongTinXoaSP" style="background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #f39c12; margin-bottom: 20px;"></div>
            <p style="color: #e74c3c; font-weight: bold; margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i> Cảnh báo: Hành động này không thể hoàn tác!
            </p>
            <div class="d-flex gap-2 justify-between">
                <button type="button" class="btn" onclick="closeModal('xacNhanXoaSP')"><i class="fas fa-times"></i> Hủy</button>
                <button type="button" class="btn btn-danger" onclick="xoaSanPham()" id="btnXacNhanXoa"><i class="fas fa-trash"></i> Xóa sản phẩm</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Thêm -->
<div class="modal" id="themSanPham">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Thêm sản phẩm mới</h3>
            <span class="modal-close" onclick="closeModal('themSanPham')">×</span>
        </div>
        <form>
            <div class="form-row">
                <div class="form-group">
                    <label>Mã sản phẩm *</label>
                    <input type="text" class="form-control" placeholder="SP001" required>
                </div>
                <div class="form-group">
                    <label>Tên sản phẩm *</label>
                    <input type="text" class="form-control" placeholder="Nhập tên sản phẩm" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Danh mục *</label>
                    <select class="form-control" required>
                        <option>-- Chọn danh mục --</option>
                        <?php foreach($danhMucList as $dm): ?>
                        <option><?php echo $dm['danhMuc']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Thương hiệu</label>
                    <input type="text" class="form-control" placeholder="VD: Nike, Adidas...">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Giá nhập *</label>
                    <input type="number" class="form-control" placeholder="0" required>
                </div>
                <div class="form-group">
                    <label>Giá bán *</label>
                    <input type="number" class="form-control" placeholder="0" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Số lượng *</label>
                    <input type="number" class="form-control" placeholder="0" required>
                </div>
                <div class="form-group">
                    <label>Đơn vị tính</label>
                    <input type="text" class="form-control" placeholder="Cái, Chiếc...">
                </div>
            </div>
            <div class="form-group">
                <label>Mô tả</label>
                <textarea class="form-control" rows="4" placeholder="Mô tả chi tiết..."></textarea>
            </div>
            <div class="form-group">
                <label>Hình ảnh</label>
                <input type="file" class="form-control" multiple>
            </div>
            <div class="d-flex gap-2 justify-between mt-3">
                <button type="button" class="btn" onclick="closeModal('themSanPham')">Hủy</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Lưu</button>
            </div>
        </form>
    </div>
</div>
