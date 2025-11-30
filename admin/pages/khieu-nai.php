<?php
// Lấy tham số lọc
$filterLoai = isset($_GET['loai']) ? escape($_GET['loai']) : '';
$filterTrangThai = isset($_GET['tt']) ? escape($_GET['tt']) : '';
$search = isset($_GET['search']) ? escape($_GET['search']) : '';

// Xây dựng WHERE clause
$whereClause = 'WHERE 1=1';
if ($filterLoai) {
    $whereClause .= " AND kn.loaiKhieuNai = '$filterLoai'";
}
if ($filterTrangThai) {
    $whereClause .= " AND kn.trangThai = '$filterTrangThai'";
}
if ($search) {
    $whereClause .= " AND (CONCAT('DH', LPAD(dh.donHangID, 3, '0')) LIKE '%$search%' OR kh.hoTen LIKE '%$search%')";
}

// Lấy danh sách khiếu nại
$khieu_nai = fetchAll("
    SELECT 
        kn.khieuNaiID as id,
        CONCAT('DH', LPAD(dh.donHangID, 3, '0')) as ma_don,
        kh.hoTen as khach_hang,
        kn.loaiKhieuNai as loai,
        kn.noiDung as noi_dung,
        kn.ngayTao as ngay_tao,
        kn.trangThai as trang_thai
    FROM KhieuNai kn
    LEFT JOIN DonHang dh ON kn.donHangID = dh.donHangID
    LEFT JOIN KhachHang kh ON kn.khachHangID = kh.khachHangID
    $whereClause
    ORDER BY kn.ngayTao DESC
    LIMIT 50
");

// Thống kê
$stats = fetchOne("
    SELECT 
        COUNT(*) as tong,
        SUM(CASE WHEN trangThai = 'Chờ xử lý' THEN 1 ELSE 0 END) as cho_xu_ly,
        SUM(CASE WHEN trangThai = 'Đang xử lý' THEN 1 ELSE 0 END) as dang_xu_ly,
        SUM(CASE WHEN trangThai = 'Đã giải quyết' THEN 1 ELSE 0 END) as da_giai_quyet,
        SUM(CASE WHEN trangThai = 'Đã từ chối' THEN 1 ELSE 0 END) as da_tu_choi
    FROM KhieuNai
");

// Danh sách loại khiếu nại
$loaiKhieuNai = ['Thiếu hàng', 'Giao hàng chậm', 'Sản phẩm lỗi', 'Đổi trả', 'Hoàn tiền', 'Dịch vụ kém'];
?>

<!-- Thống kê -->
<div class="stats-grid" style="grid-template-columns: repeat(5, 1fr);">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng khiếu nại</p>
                <h2 class="stat-value"><?php echo $stats['tong']; ?></h2>
            </div>
            <div class="stat-icon blue"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Chờ xử lý</p>
                <h2 class="stat-value" style="color: #f39c12;"><?php echo $stats['cho_xu_ly']; ?></h2>
            </div>
            <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Đang xử lý</p>
                <h2 class="stat-value" style="color: #667eea;"><?php echo $stats['dang_xu_ly']; ?></h2>
            </div>
            <div class="stat-icon purple"><i class="fas fa-sync"></i></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Đã giải quyết</p>
                <h2 class="stat-value" style="color: #27ae60;"><?php echo $stats['da_giai_quyet']; ?></h2>
            </div>
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Đã từ chối</p>
                <h2 class="stat-value" style="color: #e74c3c;"><?php echo $stats['da_tu_choi']; ?></h2>
            </div>
            <div class="stat-icon" style="background: #e74c3c;"><i class="fas fa-times-circle"></i></div>
        </div>
    </div>
</div>

<!-- Danh sách khiếu nại -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-list"></i> Danh sách khiếu nại & đổi trả</h3>
    </div>
    
    <!-- Bộ lọc -->
    <div style="padding: 20px; background: #f5f6fa; border-bottom: 1px solid #ddd;">
        <div class="d-flex gap-2 align-center" style="flex-wrap: wrap;">
            <!-- Tìm kiếm -->
            <div style="flex: 1; min-width: 250px;">
                <form method="GET" action="" style="display: flex; gap: 10px;">
                    <input type="hidden" name="page" value="khieu-nai">
                    <?php if($filterLoai): ?>
                    <input type="hidden" name="loai" value="<?php echo $filterLoai; ?>">
                    <?php endif; ?>
                    <?php if($filterTrangThai): ?>
                    <input type="hidden" name="tt" value="<?php echo $filterTrangThai; ?>">
                    <?php endif; ?>
                    <div style="position: relative; flex: 1;">
                        <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #999;"></i>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Tìm theo mã đơn hoặc khách hàng..." 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               style="padding-left: 40px;">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Tìm
                    </button>
                </form>
            </div>

            <!-- Lọc loại -->
            <div style="min-width: 180px;">
                <select class="form-control" onchange="window.location.href='?page=khieu-nai&loai=' + this.value + '<?php echo $filterTrangThai ? '&tt='.$filterTrangThai : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>'">
                    <option value="">-- Tất cả loại --</option>
                    <?php foreach($loaiKhieuNai as $loai): ?>
                    <option value="<?php echo $loai; ?>" <?php echo $filterLoai == $loai ? 'selected' : ''; ?>>
                        <?php echo $loai; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Lọc trạng thái -->
            <div style="min-width: 150px;">
                <select class="form-control" onchange="window.location.href='?page=khieu-nai&tt=' + this.value + '<?php echo $filterLoai ? '&loai='.$filterLoai : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>'">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="Chờ xử lý" <?php echo $filterTrangThai == 'Chờ xử lý' ? 'selected' : ''; ?>>⏳ Chờ xử lý</option>
                    <option value="Đang xử lý" <?php echo $filterTrangThai == 'Đang xử lý' ? 'selected' : ''; ?>>🔄 Đang xử lý</option>
                    <option value="Đã giải quyết" <?php echo $filterTrangThai == 'Đã giải quyết' ? 'selected' : ''; ?>>✅ Đã giải quyết</option>
                    <option value="Đã từ chối" <?php echo $filterTrangThai == 'Đã từ chối' ? 'selected' : ''; ?>>❌ Đã từ chối</option>
                </select>
            </div>

            <!-- Reset filter -->
            <?php if($search || $filterLoai || $filterTrangThai): ?>
            <a href="?page=khieu-nai" class="btn btn-sm" style="background: #e74c3c; color: white;">
                <i class="fas fa-times"></i> Xóa lọc
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th width="5%">ID</th>
                    <th width="10%">Mã đơn</th>
                    <th width="15%">Khách hàng</th>
                    <th width="15%">Loại khiếu nại</th>
                    <th width="30%">Nội dung</th>
                    <th width="10%">Ngày tạo</th>
                    <th width="10%">Trạng thái</th>
                    <th width="10%">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($khieu_nai)): ?>
                    <tr><td colspan="8" class="text-center" style="padding: 40px;">
                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <p style="color: #999;">Không tìm thấy khiếu nại</p>
                    </td></tr>
                <?php else: ?>
                    <?php foreach($khieu_nai as $kn): ?>
                    <tr>
                        <td><strong>#<?php echo $kn['id']; ?></strong></td>
                        <td><strong style="color: #667eea;"><?php echo $kn['ma_don'] ?? 'N/A'; ?></strong></td>
                        <td><?php echo $kn['khach_hang'] ?? 'Khách lẻ'; ?></td>
                        <td>
                            <?php 
                            $icon = '📦';
                            if($kn['loai'] == 'Giao hàng chậm') $icon = '🚚';
                            elseif($kn['loai'] == 'Sản phẩm lỗi') $icon = '🔧';
                            elseif($kn['loai'] == 'Đổi trả') $icon = '🔄';
                            elseif($kn['loai'] == 'Hoàn tiền') $icon = '💰';
                            elseif($kn['loai'] == 'Dịch vụ kém') $icon = '📞';
                            ?>
                            <span><?php echo $icon . ' ' . $kn['loai']; ?></span>
                        </td>
                        <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                            <?php echo substr($kn['noi_dung'], 0, 80) . (strlen($kn['noi_dung']) > 80 ? '...' : ''); ?>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($kn['ngay_tao'])); ?></td>
                        <td>
                            <?php 
                            $badge = 'badge-warning';
                            $icon = '⏳';
                            if($kn['trang_thai'] == 'Đang xử lý') {
                                $badge = 'badge-info';
                                $icon = '🔄';
                            } elseif($kn['trang_thai'] == 'Đã giải quyết') {
                                $badge = 'badge-success';
                                $icon = '✅';
                            } elseif($kn['trang_thai'] == 'Đã từ chối') {
                                $badge = 'badge-danger';
                                $icon = '❌';
                            }
                            ?>
                            <span class="badge <?php echo $badge; ?>"><?php echo $icon . ' ' . $kn['trang_thai']; ?></span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" 
                                    onclick="ComplaintManager.viewDetail(<?php echo $kn['id']; ?>)" 
                                    title="Xem chi tiết">
                                <i class="fas fa-eye"></i>
                            </button>
                            <?php if($kn['trang_thai'] != 'Đã giải quyết' && $kn['trang_thai'] != 'Đã từ chối'): ?>
                            <button class="btn btn-sm btn-success" 
                                    onclick="ComplaintManager.openProcess(<?php echo $kn['id']; ?>)" 
                                    title="Xử lý">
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

<!-- Modal Chi Tiết Khiếu Nại -->
<div class="modal" id="chiTietKhieuNai">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-info-circle"></i> Chi tiết khiếu nại</h3>
                <span class="modal-close" onclick="closeModal('chiTietKhieuNai')">×</span>
            </div>
            <div id="chiTietKhieuNaiContent" style="padding: 20px; max-height: 75vh; overflow-y: auto;">
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                    <p>Đang tải...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Xử Lý Khiếu Nại -->
<div class="modal" id="xuLyKhieuNai">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-tasks"></i> Xử lý khiếu nại</h3>
                <span class="modal-close" onclick="closeModal('xuLyKhieuNai')">×</span>
            </div>
            <div class="modal-body">
                <form onsubmit="ComplaintManager.updateStatus(event, this)">
                    <input type="hidden" name="id" id="process_id">
                    <div class="form-group">
                        <label>Trạng thái *</label>
                        <select name="trangThai" id="process_trangThai" class="form-control" required>
                            <option value="Đang xử lý">🔄 Đang xử lý</option>
                            <option value="Đã giải quyết">✅ Đã giải quyết</option>
                            <option value="Đã từ chối">❌ Đã từ chối</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Phản hồi *</label>
                        <textarea name="phanHoi" id="process_phanHoi" class="form-control" rows="5" 
                                  placeholder="Nhập phản hồi cho khách hàng..." required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeModal('xuLyKhieuNai')">Hủy</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Cập nhật
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>