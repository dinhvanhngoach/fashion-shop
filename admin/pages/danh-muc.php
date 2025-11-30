<?php
// Thống kê nhanh
$stats = fetchOne("
    SELECT 
        COUNT(*) as tong_dm,
        (SELECT COUNT(*) FROM SanPham) as tong_sp,
        (SELECT COUNT(DISTINCT danhMuc) FROM SanPham) as dm_co_sp
    FROM DanhMuc
");

// Lấy danh sách danh mục
$danh_muc = fetchAll("
    SELECT 
        dm.danhMucID as id,
        dm.tenDanhMuc as ten,
        dm.moTa,
        (SELECT COUNT(*) FROM SanPham sp WHERE sp.danhMuc = dm.tenDanhMuc) as so_san_pham
    FROM DanhMuc dm
    ORDER BY dm.danhMucID DESC
");
?>

<!-- Thống kê -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng danh mục</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_dm']); ?></h2>
            </div>
            <div class="stat-icon blue"><i class="fas fa-folder"></i></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Danh mục hoạt động</p>
                <h2 class="stat-value"><?php echo number_format($stats['dm_co_sp']); ?></h2>
                <p class="stat-change" style="color: #27ae60;"><i class="fas fa-check"></i> Có sản phẩm</p>
            </div>
            <div class="stat-icon green"><i class="fas fa-folder-open"></i></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng sản phẩm</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_sp']); ?></h2>
            </div>
            <div class="stat-icon purple"><i class="fas fa-box"></i></div>
        </div>
    </div>
</div>

<!-- Danh sách danh mục -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> Danh sách danh mục</h3>
        <button class="btn btn-success" onclick="CategoryManager.openCreate()">
            <i class="fas fa-plus"></i> Thêm danh mục
        </button>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th width="5%">ID</th>
                    <th width="25%">Tên danh mục</th>
                    <th width="40%">Mô tả</th>
                    <th width="15%" class="text-center">Sản phẩm</th>
                    <th width="15%" class="text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($danh_muc)): ?>
                    <tr><td colspan="5" class="text-center" style="padding: 40px; color: #999;">
                        <i class="fas fa-folder-open" style="font-size: 48px; margin-bottom: 10px;"></i><br>
                        Chưa có danh mục nào
                    </td></tr>
                <?php else: ?>
                    <?php foreach($danh_muc as $dm): ?>
                    <tr>
                        <td><strong>#<?php echo $dm['id']; ?></strong></td>
                        <td>
                            <div style="font-weight: 500; color: #2c3e50;"><?php echo $dm['ten']; ?></div>
                        </td>
                        <td style="color: #666;"><?php echo $dm['moTa'] ? $dm['moTa'] : '<em style="color: #ccc">Chưa có mô tả</em>'; ?></td>
                        <td class="text-center">
                            <?php if($dm['so_san_pham'] > 0): ?>
                                <span class="badge badge-success"><?php echo $dm['so_san_pham']; ?> SP</span>
                            <?php else: ?>
                                <span class="badge badge-warning">Trống</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <div class="action-buttons">
                                <button type="button" class="btn-icon btn-icon-info" 
                                        onclick="CategoryManager.view(<?php echo $dm['id']; ?>)" title="Xem chi tiết">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn-icon btn-icon-primary" 
                                        onclick="CategoryManager.openEdit(<?php echo $dm['id']; ?>)" title="Sửa">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn-icon btn-icon-danger" 
                                        onclick="CategoryManager.confirmDelete(<?php echo $dm['id']; ?>, '<?php echo htmlspecialchars($dm['ten'], ENT_QUOTES, 'UTF-8'); ?>')" title="Xóa">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Thêm -->
<div class="modal" id="themDanhMuc">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h3><i class="fas fa-plus-circle"></i> Thêm danh mục mới</h3>
                <span class="modal-close text-white" onclick="closeModal('themDanhMuc')">×</span>
            </div>
            <div class="modal-body">
                <form onsubmit="CategoryManager.create(event, this)">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Tên danh mục <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-icon"><i class="fas fa-tag"></i></span>
                                    <input type="text" name="tenDanhMuc" class="form-control pl-icon" required placeholder="Nhập tên danh mục...">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Mô tả</label>
                                <div class="input-group">
                                    <span class="input-icon top"><i class="fas fa-align-left"></i></span>
                                    <textarea name="moTa" class="form-control pl-icon" rows="6" placeholder="Mô tả ngắn về danh mục..."></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="form-label">Chọn sản phẩm cho danh mục</label>
                                <input type="text" id="searchProduct" class="form-control mb-2" placeholder="Tìm kiếm sản phẩm theo tên hoặc mã..." onkeyup="CategoryManager.filterProducts(this.value)">
                                <div class="product-table-container">
                                    <table class="table table-hover table-bordered mb-0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th width="40" class="text-center"><input type="checkbox" id="checkAllProducts" onclick="CategoryManager.toggleAll(this)"></th>
                                                <th width="60">Ảnh</th>
                                                <th>Tên sản phẩm</th>
                                                <th width="120">Giá</th>
                                                <th width="80">Kho</th>
                                            </tr>
                                        </thead>
                                        <tbody id="productList">
                                            <!-- JS renders rows here -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('themDanhMuc')">Hủy</button>
                        <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Lưu lại</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sửa -->
<div class="modal" id="suaDanhMuc">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h3><i class="fas fa-edit"></i> Cập nhật danh mục</h3>
                <span class="modal-close text-white" onclick="closeModal('suaDanhMuc')">×</span>
            </div>
            <div class="modal-body">
                <form onsubmit="CategoryManager.update(event, this)">
                    <input type="hidden" name="danhMucID" id="edit_danhMucID">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Tên danh mục <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-icon"><i class="fas fa-tag"></i></span>
                                    <input type="text" name="tenDanhMuc" id="edit_tenDanhMuc" class="form-control pl-icon" required placeholder="Nhập tên danh mục...">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Mô tả</label>
                                <div class="input-group">
                                    <span class="input-icon top"><i class="fas fa-align-left"></i></span>
                                    <textarea name="moTa" id="edit_moTa" class="form-control pl-icon" rows="6" placeholder="Mô tả ngắn về danh mục..."></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="form-group">
                                <label class="form-label">Cập nhật sản phẩm trong danh mục</label>
                                <input type="text" class="form-control mb-2" placeholder="Tìm kiếm sản phẩm..." onkeyup="CategoryManager.filterProductsUpdate(this.value)">
                                <div class="product-table-container">
                                    <table class="table table-hover table-bordered mb-0">
                                        <thead class="thead-light">
                                            <tr>
                                                <th width="40" class="text-center"><input type="checkbox" id="checkAllProductsUpdate" onclick="CategoryManager.toggleAllUpdate(this)"></th>
                                                <th width="60">Ảnh</th>
                                                <th>Tên sản phẩm</th>
                                                <th width="120">Giá</th>
                                                <th width="80">Kho</th>
                                            </tr>
                                        </thead>
                                        <tbody id="productListUpdate">
                                            <!-- JS renders rows here -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('suaDanhMuc')">Hủy</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Xóa -->
<div class="modal" id="xoaDanhMuc">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h3><i class="fas fa-exclamation-triangle"></i> Xác nhận xóa</h3>
                <span class="modal-close text-white" onclick="closeModal('xoaDanhMuc')">×</span>
            </div>
            <div class="modal-body text-center" style="padding: 30px 20px;">
                <div style="margin-bottom: 20px;">
                    <i class="fas fa-trash-alt" style="font-size: 64px; color: #34495e;"></i>
                </div>
                <input type="hidden" id="delete_id">
                <div id="delete_msg"></div>
                <p style="color: #e74c3c; font-weight: bold; margin: 0;">
                    <i class="fas fa-exclamation-circle"></i> Hành động này không thể hoàn tác!
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('xoaDanhMuc')">
                    <i class="fas fa-times"></i> Hủy
                </button>
                <button type="button" class="btn btn-danger" onclick="CategoryManager.delete()">
                    <i class="fas fa-trash"></i> Xóa
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Xem Chi Tiết -->
<div class="modal" id="xemChiTietDanhMuc">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-info text-white gradient-header">
                <h3><i class="fas fa-info-circle"></i> Chi tiết danh mục</h3>
                <span class="modal-close text-white" onclick="closeModal('xemChiTietDanhMuc')">×</span>
            </div>
            <div class="modal-body p-0">
                <div id="chiTietDanhMucContent" style="padding: 20px; max-height: 75vh; overflow-y: auto;">
                    <!-- Content loaded via JS -->
                </div>
            </div>
        </div>
    </div>
</div>