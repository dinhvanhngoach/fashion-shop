<?php
$nha_cung_cap = fetchAll("
    SELECT 
        nhaCungCapID as id,
        tenCongTy as ten,
        nguoiLienHe as nguoi_lien_he,
        soDienThoai as sdt,
        email,
        diaChi as dia_chi,
        trangThai as trang_thai
    FROM NhaCungCap
    ORDER BY nhaCungCapID DESC
");

$stats = fetchOne("
    SELECT 
        COUNT(*) as tong,
        SUM(CASE WHEN trangThai = 'Hoạt động' THEN 1 ELSE 0 END) as hoat_dong
    FROM NhaCungCap
");
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng nhà cung cấp</p>
                <h2 class="stat-value"><?php echo $stats['tong']; ?></h2>
            </div>
            <div class="stat-icon blue"><i class="fas fa-truck"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Đang hoạt động</p>
                <h2 class="stat-value"><?php echo $stats['hoat_dong']; ?></h2>
            </div>
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Danh sách nhà cung cấp</h3>
        <button class="btn btn-success" onclick="openModal('themNCC')">
            <i class="fas fa-plus"></i> Thêm nhà cung cấp
        </button>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên công ty</th>
                    <th>Người liên hệ</th>
                    <th>SĐT</th>
                    <th>Email</th>
                    <th>Địa chỉ</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($nha_cung_cap)): ?>
                    <tr><td colspan="8" class="text-center">Chưa có nhà cung cấp nào</td></tr>
                <?php else: ?>
                    <?php foreach($nha_cung_cap as $ncc): ?>
                    <tr>
                        <td><?php echo $ncc['id']; ?></td>
                        <td><strong><?php echo $ncc['ten']; ?></strong></td>
                        <td><?php echo $ncc['nguoi_lien_he']; ?></td>
                        <td><?php echo $ncc['sdt']; ?></td>
                        <td><?php echo $ncc['email']; ?></td>
                        <td><?php echo $ncc['dia_chi']; ?></td>
                        <td>
                            <?php if($ncc['trang_thai'] == 'Hoạt động'): ?>
                                <span class="badge badge-success">Hoạt động</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Ngừng hợp tác</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary" 
                                    onclick="SupplierManager.openEdit(<?php echo $ncc['id']; ?>)" 
                                    title="Sửa">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" 
                                    onclick="SupplierManager.confirmDelete(<?php echo $ncc['id']; ?>, '<?php echo addslashes($ncc['ten']); ?>')" 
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
</div>

<!-- Modal thêm nhà cung cấp -->
<div class="modal" id="themNCC">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Thêm nhà cung cấp</h3>
            <span class="modal-close" onclick="closeModal('themNCC')">×</span>
        </div>
        <form onsubmit="SupplierManager.create(event, this)">
            <div class="form-group">
                <label>Tên công ty *</label>
                <input type="text" name="tenCongTy" class="form-control" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Người liên hệ</label>
                    <input type="text" name="nguoiLienHe" class="form-control">
                </div>
                <div class="form-group">
                    <label>Số điện thoại *</label>
                    <input type="tel" name="soDienThoai" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control">
            </div>
            <div class="form-group">
                <label>Địa chỉ</label>
                <textarea name="diaChi" class="form-control" rows="2"></textarea>
            </div>
            <div class="d-flex gap-2 justify-between mt-3">
                <button type="button" class="btn" onclick="closeModal('themNCC')">Hủy</button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Lưu
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Sửa nhà cung cấp -->
<div class="modal" id="suaNCC">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Sửa nhà cung cấp</h3>
            <span class="modal-close" onclick="closeModal('suaNCC')">×</span>
        </div>
        <form onsubmit="SupplierManager.update(event, this)">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>Tên công ty *</label>
                <input type="text" name="tenCongTy" id="edit_tenCongTy" class="form-control" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Người liên hệ</label>
                    <input type="text" name="nguoiLienHe" id="edit_nguoiLienHe" class="form-control">
                </div>
                <div class="form-group">
                    <label>Số điện thoại *</label>
                    <input type="tel" name="soDienThoai" id="edit_soDienThoai" class="form-control" required>
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="edit_email" class="form-control">
            </div>
            <div class="form-group">
                <label>Địa chỉ</label>
                <textarea name="diaChi" id="edit_diaChi" class="form-control" rows="2"></textarea>
            </div>
            <div class="form-group">
                <label>Trạng thái</label>
                <select name="trangThai" id="edit_trangThai" class="form-control">
                    <option value="Hoạt động">Hoạt động</option>
                    <option value="Ngừng hợp tác">Ngừng hợp tác</option>
                </select>
            </div>
            <div class="d-flex gap-2 justify-between mt-3">
                <button type="button" class="btn" onclick="closeModal('suaNCC')">Hủy</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Cập nhật
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Xóa nhà cung cấp -->
<div class="modal" id="xoaNCC">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h3><i class="fas fa-exclamation-triangle"></i> Xác nhận xóa</h3>
                <span class="modal-close text-white" onclick="closeModal('xoaNCC')">×</span>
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
                <button type="button" class="btn btn-secondary" onclick="closeModal('xoaNCC')">
                    <i class="fas fa-times"></i> Hủy
                </button>
                <button type="button" class="btn btn-danger" onclick="SupplierManager.delete()">
                    <i class="fas fa-trash"></i> Xóa
                </button>
            </div>
        </div>
    </div>
</div>