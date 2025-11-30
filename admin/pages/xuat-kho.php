<?php
// =====================================================
// XUẤT KHO - LOGIC ĐÚNG VỚI QUY TRÌNH THỰC TẾ
// =====================================================

// Lấy danh sách phiếu xuất kho (đã có phiếu xuất)
$phieu_xuat = fetchAll("
    SELECT 
        px.phieuXuatID as id,
        px.maPhieu as ma,
        px.loaiXuat as loai,
        px.ngayXuat as ngay_xuat,
        px.lyDoXuat as ly_do,
        px.nguoiNhan as nguoi_nhan,
        px.diaChiNhan as dia_chi,
        COALESCE(nv.hoTen, 'N/A') as nguoi_xuat,
        COALESCE(CONCAT('DH', LPAD(dh.donHangID, 3, '0')), '-') as ma_don_hang,
        dh.trangThai as trang_thai_don_hang,
        px.tongTien as tong_tien,
        px.trangThai as trang_thai
    FROM PhieuXuatKho px
    LEFT JOIN NhanVien nv ON px.nhanVienID = nv.nhanVienID
    LEFT JOIN DonHang dh ON px.donHangID = dh.donHangID
    ORDER BY px.ngayXuat DESC
    LIMIT 50
");

// Thống kê phiếu xuất
$stats = fetchOne("
    SELECT 
        COUNT(*) as tong_phieu,
        COALESCE(SUM(CASE WHEN trangThai = 'Hoàn thành' THEN tongTien ELSE 0 END), 0) as tong_gia_tri,
        COUNT(CASE WHEN trangThai = 'Đang xử lý' THEN 1 END) as dang_xu_ly
    FROM PhieuXuatKho
");

// =====================================================
// ĐƠN HÀNG CẦN TẠO PHIẾU XUẤT KHO
// Điều kiện: Đơn ở trạng thái "Chờ xử lý" và CHƯA có phiếu xuất
// =====================================================
$don_can_tao_phieu = fetchAll("
    SELECT 
        dh.donHangID as id,
        CONCAT('DH', LPAD(dh.donHangID, 3, '0')) as ma_don,
        kh.hoTen as khach_hang,
        kh.soDienThoai as sdt,
        kh.diaChi as dia_chi,
        dh.tongTien as tong_tien,
        dh.trangThai as trang_thai,
        DATE_FORMAT(dh.ngayDatHang, '%d/%m/%Y %H:%i') as ngay_dat
    FROM DonHang dh
    LEFT JOIN KhachHang kh ON dh.khachHangID = kh.khachHangID
    WHERE dh.trangThai = 'Chờ xử lý'
    AND NOT EXISTS (
        SELECT 1 FROM PhieuXuatKho px 
        WHERE px.donHangID = dh.donHangID
    )
    ORDER BY dh.ngayDatHang ASC
    LIMIT 20
");
?>

<!-- Thống kê -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng phiếu xuất</p>
                <h2 class="stat-value"><?php echo $stats['tong_phieu']; ?></h2>
            </div>
            <div class="stat-icon blue"><i class="fas fa-file-export"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng giá trị xuất</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_gia_tri']/1000000, 1); ?>M</h2>
            </div>
            <div class="stat-icon green"><i class="fas fa-dollar-sign"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Phiếu đang xử lý</p>
                <h2 class="stat-value"><?php echo $stats['dang_xu_ly']; ?></h2>
            </div>
            <div class="stat-icon orange"><i class="fas fa-spinner"></i></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Đơn cần tạo phiếu xuất</p>
                <h2 class="stat-value"><?php echo count($don_can_tao_phieu); ?></h2>
            </div>
            <div class="stat-icon purple"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>
</div>

<!-- =====================================================
     ĐƠN HÀNG CẦN TẠO PHIẾU XUẤT (Ưu tiên cao)
     ===================================================== -->
<?php if(!empty($don_can_tao_phieu)): ?>
<div class="card" style="border: 2px solid #f39c12;">
    <div class="card-header" style="background: #fff3cd;">
        <h3 class="card-title" style="color: #f39c12;">
            <i class="fas fa-exclamation-triangle"></i> 
            Đơn hàng cần tạo phiếu xuất kho (<?php echo count($don_can_tao_phieu); ?>)
        </h3>
        <div style="font-size: 13px; color: #856404; margin-top: 5px;">
            <i class="fas fa-info-circle"></i> 
            Đơn ở trạng thái <strong>"Chờ xử lý"</strong> → Cần xác nhận và tạo phiếu xuất kho
        </div>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Ngày đặt</th>
                    <th>Khách hàng</th>
                    <th>SĐT</th>
                    <th>Địa chỉ</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($don_can_tao_phieu as $don): ?>
                <tr style="background: #fffaf0;">
                    <td><strong style="color: #f39c12;"><?php echo $don['ma_don']; ?></strong></td>
                    <td><?php echo $don['ngay_dat']; ?></td>
                    <td><?php echo $don['khach_hang']; ?></td>
                    <td><?php echo $don['sdt']; ?></td>
                    <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                        <?php echo $don['dia_chi']; ?>
                    </td>
                    <td><strong><?php echo number_format($don['tong_tien']); ?>đ</strong></td>
                    <td>
                        <span class="badge badge-warning">⏳ <?php echo $don['trang_thai']; ?></span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-success" 
                                onclick="xacNhanVaTaoPhieuXuat(<?php echo $don['id']; ?>, '<?php echo addslashes($don['ma_don']); ?>', '<?php echo addslashes($don['khach_hang']); ?>', '<?php echo addslashes($don['dia_chi']); ?>')">
                            <i class="fas fa-check-circle"></i> Xác nhận & Tạo phiếu xuất
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card" style="border: 2px solid #27ae60;">
    <div class="card-header" style="background: #d4edda;">
        <h3 class="card-title" style="color: #27ae60;">
            <i class="fas fa-check-circle"></i> 
            Không có đơn hàng nào cần tạo phiếu xuất
        </h3>
        <div style="font-size: 13px; color: #155724; margin-top: 5px;">
            Tất cả đơn hàng "Chờ xử lý" đều đã được tạo phiếu xuất kho
        </div>
    </div>
</div>
<?php endif; ?>

<!-- =====================================================
     DANH SÁCH PHIẾU XUẤT KHO
     ===================================================== -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list"></i> Danh sách phiếu xuất kho
        </h3>
        <div style="display: flex; gap: 10px;">
            <button class="btn btn-success" onclick="openModal('themPhieuXuatKhac')">
                <i class="fas fa-plus"></i> Tạo phiếu xuất khác
            </button>
        </div>
    </div>

    <!-- Bộ lọc -->
    <div style="padding: 15px; background: #f5f6fa; border-bottom: 1px solid #ddd;">
        <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
            <select class="form-control" style="width: 200px;" onchange="filterPhieuXuat(this.value)">
                <option value="">-- Tất cả loại xuất --</option>
                <option value="Xuất bán hàng">🛒 Xuất bán hàng</option>
                <option value="Điều chuyển kho">🚚 Điều chuyển kho</option>
                <option value="Trả NCC">↩️ Trả NCC</option>
                <option value="Hủy hàng lỗi">🗑️ Hủy hàng lỗi</option>
                <option value="Khác">📝 Khác</option>
            </select>
            
            <select class="form-control" style="width: 200px;" onchange="filterTrangThai(this.value)">
                <option value="">-- Tất cả trạng thái --</option>
                <option value="Đang xử lý">⏳ Đang xử lý</option>
                <option value="Hoàn thành">✅ Hoàn thành</option>
                <option value="Đã hủy">❌ Đã hủy</option>
            </select>
        </div>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Mã phiếu</th>
                    <th>Loại xuất</th>
                    <th>Mã đơn</th>
                    <th>Trạng thái đơn</th>
                    <th>Ngày xuất</th>
                    <th>Người nhận</th>
                    <th>Người xuất</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái phiếu</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($phieu_xuat)): ?>
                    <tr><td colspan="10" class="text-center" style="padding: 40px;">
                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <p style="color: #999;">Chưa có phiếu xuất nào</p>
                    </td></tr>
                <?php else: ?>
                    <?php foreach($phieu_xuat as $px): ?>
                    <tr>
                        <td><strong><?php echo $px['ma']; ?></strong></td>
                        <td>
                            <?php
                            $icon = '📦';
                            $badgeClass = 'badge-primary';
                            if($px['loai'] == 'Xuất bán hàng') {
                                $icon = '🛒';
                                $badgeClass = 'badge-info';
                            } elseif($px['loai'] == 'Điều chuyển kho') {
                                $icon = '🚚';
                                $badgeClass = 'badge-warning';
                            } elseif($px['loai'] == 'Trả NCC') {
                                $icon = '↩️';
                                $badgeClass = 'badge-danger';
                            } elseif($px['loai'] == 'Hủy hàng lỗi') {
                                $icon = '🗑️';
                                $badgeClass = 'badge-danger';
                            }
                            ?>
                            <span class="badge <?php echo $badgeClass; ?>">
                                <?php echo $icon . ' ' . $px['loai']; ?>
                            </span>
                        </td>
                        <td>
                            <?php if($px['ma_don_hang'] != '-'): ?>
                                <a href="?page=don-hang&search=<?php echo str_replace('DH', '', $px['ma_don_hang']); ?>" 
                                   style="color: #667eea; font-weight: bold;">
                                    <?php echo $px['ma_don_hang']; ?>
                                </a>
                            <?php else: ?>
                                <span style="color: #999;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($px['trang_thai_don_hang']): ?>
                                <?php
                                $donBadge = 'badge-warning';
                                $donIcon = '⏳';
                                if($px['trang_thai_don_hang'] == 'Đang giao') {
                                    $donBadge = 'badge-info';
                                    $donIcon = '🚚';
                                } elseif($px['trang_thai_don_hang'] == 'Đã giao') {
                                    $donBadge = 'badge-success';
                                    $donIcon = '✅';
                                } elseif($px['trang_thai_don_hang'] == 'Đã hủy') {
                                    $donBadge = 'badge-danger';
                                    $donIcon = '❌';
                                }
                                ?>
                                <span class="badge <?php echo $donBadge; ?>">
                                    <?php echo $donIcon . ' ' . $px['trang_thai_don_hang']; ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #999;">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($px['ngay_xuat'])); ?></td>
                        <td><?php echo $px['nguoi_nhan']; ?></td>
                        <td><?php echo $px['nguoi_xuat']; ?></td>
                        <td><strong><?php echo number_format($px['tong_tien']); ?>đ</strong></td>
                        <td>
                            <?php 
                            $badge = 'badge-success';
                            $icon = '✅';
                            if($px['trang_thai'] == 'Đang xử lý') {
                                $badge = 'badge-warning';
                                $icon = '⏳';
                            } elseif($px['trang_thai'] == 'Đã hủy') {
                                $badge = 'badge-danger';
                                $icon = '❌';
                            }
                            ?>
                            <span class="badge <?php echo $badge; ?>">
                                <?php echo $icon . ' ' . $px['trang_thai']; ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" 
                                    onclick="xemChiTietPhieuXuat(<?php echo $px['id']; ?>)"
                                    title="Xem chi tiết">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-primary"
                                    title="In phiếu">
                                <i class="fas fa-print"></i>
                            </button>
                            <?php if($px['trang_thai'] == 'Đang xử lý' && $px['trang_thai_don_hang'] == 'Đang giao'): ?>
                            <button class="btn btn-sm btn-success" 
                                    onclick="hoanThanhPhieuXuat(<?php echo $px['id']; ?>)"
                                    title="Hoàn thành">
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

<!-- =====================================================
     MODAL: XÁC NHẬN & TẠO PHIẾU XUẤT TỪ ĐƠN HÀNG
     ===================================================== -->
<div class="modal" id="xacNhanTaoPhieuXuat">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3><i class="fas fa-check-circle"></i> Xác nhận đơn hàng & Tạo phiếu xuất kho</h3>
            <span class="modal-close" onclick="closeModal('xacNhanTaoPhieuXuat')">×</span>
        </div>
        <div id="thongTinDonHang" style="padding: 20px;"></div>
        <div style="padding: 0 20px 20px;">
            <div style="background: #e3f2fd; padding: 15px; border-radius: 8px; border-left: 4px solid #2196f3; margin-bottom: 15px;">
                <h4 style="margin: 0 0 10px 0; color: #1976d2;">
                    <i class="fas fa-info-circle"></i> Quy trình xử lý:
                </h4>
                <ol style="margin: 0; padding-left: 20px; color: #666;">
                    <li>Đơn hàng chuyển từ <strong>"Chờ xử lý"</strong> → <strong>"Đang giao"</strong></li>
                    <li>Hệ thống tự động <strong>tạo phiếu xuất kho</strong></li>
                    <li>Hàng trong kho sẽ <strong>tự động trừ tồn</strong></li>
                    <li>Phiếu xuất có trạng thái <strong>"Đang xử lý"</strong></li>
                </ol>
            </div>
            <div class="d-flex gap-2 justify-between">
                <button type="button" class="btn" onclick="closeModal('xacNhanTaoPhieuXuat')">
                    <i class="fas fa-times"></i> Hủy
                </button>
                <button type="button" class="btn btn-success" onclick="xuLyXacNhanVaTaoPhieu()">
                    <i class="fas fa-check-double"></i> Xác nhận & Tạo phiếu xuất
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal tạo phiếu xuất khác (không phải bán hàng) -->
<div class="modal" id="themPhieuXuatKhac">
    <div class="modal-content" style="max-width: 700px;">
        <div class="modal-header">
            <h3>Tạo phiếu xuất kho (khác)</h3>
            <span class="modal-close" onclick="closeModal('themPhieuXuatKhac')">×</span>
        </div>
        <form>
            <div style="padding: 20px;">
                <div class="form-row">
                    <div class="form-group">
                        <label>Mã phiếu *</label>
                        <input type="text" class="form-control" value="PX<?php echo date('YmdHis'); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Ngày xuất *</label>
                        <input type="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Loại xuất *</label>
                    <select class="form-control" required>
                        <option value="Điều chuyển kho">🚚 Điều chuyển kho</option>
                        <option value="Trả NCC">↩️ Trả lại nhà cung cấp</option>
                        <option value="Hủy hàng lỗi">🗑️ Hủy hàng lỗi</option>
                        <option value="Khác">📝 Khác</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Người nhận *</label>
                    <input type="text" class="form-control" placeholder="Tên người nhận" required>
                </div>
                
                <div class="form-group">
                    <label>Địa chỉ nhận</label>
                    <input type="text" class="form-control" placeholder="Địa chỉ giao hàng">
                </div>
                
                <div class="form-group">
                    <label>Lý do xuất *</label>
                    <input type="text" class="form-control" 
                           placeholder="VD: Điều chuyển sang chi nhánh 2" required>
                </div>
                
                <div class="form-group">
                    <label>Ghi chú</label>
                    <textarea class="form-control" rows="2"></textarea>
                </div>
                
                <div class="d-flex gap-2 justify-between mt-3">
                    <button type="button" class="btn" onclick="closeModal('themPhieuXuatKhac')">Hủy</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Lưu phiếu xuất
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Xem Chi Tiết Phiếu Xuất -->
<div class="modal" id="chiTietPhieuXuat">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-file-export"></i> Chi tiết phiếu xuất kho</h3>
                <span class="modal-close" onclick="closeModal('chiTietPhieuXuat')">×</span>
            </div>
            <div id="chiTietPhieuXuatContent" style="padding: 20px; max-height: 75vh; overflow-y: auto;">
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                    <p>Đang tải...</p>
                </div>
            </div>
        </div>
    </div>
</div>
