<?php
// Lấy danh sách phiếu nhập kho
$phieu_nhap = fetchAll("
    SELECT 
        pn.phieuNhapID as id,
        pn.maPhieu as ma,
        pn.loaiNhap as loai,
        pn.ngayNhap as ngay_nhap,
        COALESCE(ncc.tenCongTy, 'N/A') as nha_cung_cap,
        COALESCE(nv.hoTen, 'N/A') as nguoi_nhap,
        pn.tongTien as tong_tien,
        pn.lyDoNhap as ly_do,
        pn.trangThai as trang_thai
    FROM PhieuNhapKho pn
    LEFT JOIN NhaCungCap ncc ON pn.nhaCungCapID = ncc.nhaCungCapID
    LEFT JOIN NhanVien nv ON pn.nhanVienID = nv.nhanVienID
    ORDER BY pn.ngayNhap DESC
    LIMIT 50
");

// Thống kê
$stats = fetchOne("
    SELECT 
        COUNT(*) as tong_phieu,
        COALESCE(SUM(CASE WHEN trangThai = 'Hoàn thành' THEN tongTien ELSE 0 END), 0) as tong_gia_tri,
        COUNT(CASE WHEN trangThai = 'Chờ duyệt' THEN 1 END) as cho_duyet
    FROM PhieuNhapKho
");
?>

<!-- Thống kê -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng phiếu nhập</p>
                <h2 class="stat-value"><?php echo $stats['tong_phieu']; ?></h2>
            </div>
            <div class="stat-icon blue"><i class="fas fa-file-import"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng giá trị nhập</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_gia_tri']/1000000, 1); ?>M</h2>
            </div>
            <div class="stat-icon green"><i class="fas fa-dollar-sign"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Chờ duyệt</p>
                <h2 class="stat-value"><?php echo $stats['cho_duyet']; ?></h2>
            </div>
            <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
        </div>
    </div>
</div>

<!-- Danh sách phiếu nhập kho -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Danh sách phiếu nhập kho</h3>
        <button class="btn btn-success" onclick="openModal('themPhieuNhap')">
            <i class="fas fa-plus"></i> Tạo phiếu nhập
        </button>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <th>Loại nhập</th>
                    <th>Ngày nhập</th>
                    <th>Nhà cung cấp</th>
                    <th>Người nhập</th>
                    <th>Lý do</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($phieu_nhap)): ?>
                    <tr><td colspan="9" class="text-center">Chưa có phiếu nhập nào</td></tr>
                <?php else: ?>
                    <?php foreach($phieu_nhap as $pn): ?>
                    <tr>
                        <td><strong><?php echo $pn['ma']; ?></strong></td>
                        <td>
                            <span class="badge badge-info">
                                <?php echo $pn['loai']; ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($pn['ngay_nhap'])); ?></td>
                        <td><?php echo $pn['nha_cung_cap']; ?></td>
                        <td><?php echo $pn['nguoi_nhap']; ?></td>
                        <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                            <?php echo $pn['ly_do'] ?? '-'; ?>
                        </td>
                        <td><strong><?php echo number_format($pn['tong_tien']); ?>đ</strong></td>
                        <td>
                            <?php 
                            $badge = 'badge-success';
                            if($pn['trang_thai'] == 'Chờ duyệt') $badge = 'badge-warning';
                            if($pn['trang_thai'] == 'Đã hủy') $badge = 'badge-danger';
                            ?>
                            <span class="badge <?php echo $badge; ?>"><?php echo $pn['trang_thai']; ?></span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" 
                                    onclick="xemChiTietPhieuNhap(<?php echo $pn['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-primary">
                                <i class="fas fa-print"></i>
                            </button>
                            <?php if($pn['trang_thai'] == 'Chờ duyệt'): ?>
                            <button class="btn btn-sm btn-success" 
                                    onclick="duyetPhieuNhap(<?php echo $pn['id']; ?>)">
                                <i class="fas fa-check"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal thêm phiếu nhập -->
<div class="modal" id="themPhieuNhap">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3>Tạo phiếu nhập kho</h3>
            <span class="modal-close" onclick="closeModal('themPhieuNhap')">×</span>
        </div>
        <form>
            <div class="form-row">
                <div class="form-group">
                    <label>Mã phiếu *</label>
                    <input type="text" class="form-control" value="PN<?php echo date('YmdHis'); ?>" readonly>
                </div>
                <div class="form-group">
                    <label>Ngày nhập *</label>
                    <input type="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label>Loại nhập *</label>
                <select class="form-control" id="loaiNhap" onchange="toggleNCC()" required>
                    <option value="Nhập từ NCC">📦 Nhập từ nhà cung cấp</option>
                    <option value="Nhập bổ sung">🔄 Nhập bổ sung hàng bán chạy</option>
                    <option value="Nhập hàng hoàn trả">↩️ Nhập hàng khách hoàn trả</option>
                    <option value="Tăng tồn kho">📈 Tăng tồn kho (kiểm kê)</option>
                    <option value="Khác">📝 Khác</option>
                </select>
            </div>
            
            <div class="form-group" id="nccGroup">
                <label>Nhà cung cấp *</label>
                <select class="form-control" id="nhaCungCap">
                    <option value="">-- Chọn nhà cung cấp --</option>
                    <?php
                    $ncc_list = fetchAll("SELECT nhaCungCapID, tenCongTy FROM NhaCungCap WHERE trangThai = 'Hoạt động'");
                    foreach($ncc_list as $ncc):
                    ?>
                        <option value="<?php echo $ncc['nhaCungCapID']; ?>">
                            <?php echo $ncc['tenCongTy']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Lý do nhập *</label>
                <input type="text" class="form-control" 
                       placeholder="VD: Nhập hàng theo đơn đặt hàng #DH001" required>
            </div>
            
            <div class="form-group">
                <label>Ghi chú</label>
                <textarea class="form-control" rows="2" 
                          placeholder="Thông tin bổ sung..."></textarea>
            </div>
            
            <div class="d-flex gap-2 justify-between mt-3">
                <button type="button" class="btn" onclick="closeModal('themPhieuNhap')">Hủy</button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Lưu phiếu nhập
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal xem chi tiết phiếu nhập -->
<div class="modal" id="xemChiTietPhieuNhap">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3>Chi tiết phiếu nhập</h3>
            <span class="modal-close" onclick="closeModal('xemChiTietPhieuNhap')">×</span>
        </div>
        <div id="chiTietPhieuNhapContent" style="padding: 20px;">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                <p>Đang tải...</p>
            </div>
        </div>
    </div>
</div>
