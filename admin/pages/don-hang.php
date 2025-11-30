<?php
// ===== PHÂN TRANG =====
$limit = 20;
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $limit;

// Tìm kiếm - Tìm theo nhiều tiêu chí
$search = isset($_GET['search']) ? escape($_GET['search']) : '';

// Lọc theo trạng thái
$filterTrangThai = isset($_GET['tt']) ? escape($_GET['tt']) : '';

// Kết hợp điều kiện
$whereClause = 'WHERE 1=1';

// Tìm kiếm theo: Mã đơn, Tên khách, SĐT, Ngày đặt
if ($search) {
    $whereClause .= " AND (
        CONCAT('DH', LPAD(dh.donHangID, 3, '0')) LIKE '%$search%' 
        OR kh.hoTen LIKE '%$search%' 
        OR kh.soDienThoai LIKE '%$search%'
        OR DATE_FORMAT(dh.ngayDatHang, '%d/%m/%Y') LIKE '%$search%'
        OR DATE_FORMAT(dh.ngayDatHang, '%Y-%m-%d') LIKE '%$search%'
    )";
}

if ($filterTrangThai) {
    $whereClause .= " AND dh.trangThai = '$filterTrangThai'";
}

// Đếm tổng
$totalQuery = "
    SELECT COUNT(*) as total 
    FROM DonHang dh
    LEFT JOIN KhachHang kh ON dh.khachHangID = kh.khachHangID
    $whereClause
";
$totalResult = fetchOne($totalQuery);
$totalOrders = $totalResult['total'];
$totalPages = ceil($totalOrders / $limit);

// Lấy danh sách đơn hàng
$don_hang = fetchAll("
    SELECT 
        dh.donHangID as id,
        CONCAT('DH', LPAD(dh.donHangID, 3, '0')) as ma,
        kh.hoTen as khach_hang,
        kh.soDienThoai as sdt,
        dh.tongTien as tong_tien,
        DATE_FORMAT(dh.ngayDatHang, '%Y-%m-%d %H:%i') as ngay_dat,
        dh.trangThai as trang_thai
    FROM DonHang dh
    LEFT JOIN KhachHang kh ON dh.khachHangID = kh.khachHangID
    $whereClause
    ORDER BY dh.ngayDatHang DESC
    LIMIT $limit OFFSET $offset
");

// Thống kê đơn hàng - TOÀN BỘ
$stats = fetchOne("
    SELECT 
        SUM(CASE WHEN trangThai = 'Chờ xử lý' THEN 1 ELSE 0 END) as cho_xu_ly,
        SUM(CASE WHEN trangThai = 'Đã giao' THEN 1 ELSE 0 END) as da_giao,
        SUM(CASE WHEN trangThai = 'Đã hủy' THEN 1 ELSE 0 END) as da_huy,
        COUNT(*) as tong_don
    FROM DonHang
");
?>

<!-- Thống kê -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Chờ xử lý</p>
                <h2 class="stat-value"><?php echo $stats['cho_xu_ly']; ?></h2>
                <p class="stat-change"><i class="fas fa-clock"></i> Cần xử lý</p>
            </div>
            <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Đã giao</p>
                <h2 class="stat-value"><?php echo $stats['da_giao']; ?></h2>
                <p class="stat-change"><i class="fas fa-check"></i> Hoàn thành</p>
            </div>
            <div class="stat-icon green"><i class="fas fa-check-double"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Đã hủy</p>
                <h2 class="stat-value"><?php echo $stats['da_huy']; ?></h2>
                <p class="stat-change"><i class="fas fa-times"></i> Thất bại</p>
            </div>
            <div class="stat-icon purple"><i class="fas fa-ban"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng đơn hàng</p>
                <h2 class="stat-value"><?php echo $stats['tong_don']; ?></h2>
                <p class="stat-change"><i class="fas fa-shopping-cart"></i> Tất cả đơn</p>
            </div>
            <div class="stat-icon blue"><i class="fas fa-shopping-cart"></i></div>
        </div>
    </div>
</div>

<!-- Danh sách đơn hàng -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Danh sách đơn hàng</h3>
        <div class="d-flex gap-2">
            <?php
            $exportUrl = "export_don_hang.php";
            if ($search)         $exportUrl .= "?search=" . urlencode($search);
            if ($filterTrangThai) $exportUrl .= ($search ? "&" : "?") . "tt=" . urlencode($filterTrangThai);
            ?>

            <a href="<?php echo $exportUrl; ?>" class="btn btn-primary" target="_blank">
                <i class="fas fa-file-export"></i> Xuất Excel
            </a>
        </div>
    </div>

    <!-- Bộ lọc & Tìm kiếm -->
    <div style="padding: 20px; background: #f5f6fa; border-bottom: 1px solid #ddd;">
        <div class="d-flex gap-2 align-center" style="flex-wrap: wrap;">
            <!-- Tìm kiếm -->
            <div style="flex: 1; min-width: 300px;">
                <form method="GET" action="" style="display: flex; gap: 10px;">
                    <input type="hidden" name="page" value="don-hang">
                    <?php if($filterTrangThai): ?>
                    <input type="hidden" name="tt" value="<?php echo $filterTrangThai; ?>">
                    <?php endif; ?>
                    <div style="position: relative; flex: 1;">
                        <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #999;"></i>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Tìm theo mã đơn, tên khách hàng, SĐT, ngày đặt..." 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               style="padding-left: 40px;">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Tìm
                    </button>
                </form>
                <?php if($search): ?>
                <p style="margin: 8px 0 0 0; color: #666; font-size: 13px;">
                    <i class="fas fa-info-circle"></i> 
                    Tìm thấy <strong><?php echo $totalOrders; ?></strong> đơn hàng với từ khóa: 
                    <strong style="color: #667eea;">"<?php echo htmlspecialchars($search); ?>"</strong>
                </p>
                <?php endif; ?>
            </div>

            <!-- Lọc trạng thái -->
            <div style="min-width: 200px;">
                <select class="form-control" onchange="window.location.href='?page=don-hang&tt=' + this.value + '<?php echo $search ? '&search=' . urlencode($search) : ''; ?>'">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="Chờ xử lý" <?php echo $filterTrangThai == 'Chờ xử lý' ? 'selected' : ''; ?>>⏳ Chờ xử lý</option>
                    <option value="Đang giao" <?php echo $filterTrangThai == 'Đang giao' ? 'selected' : ''; ?>>🚚 Đang giao</option>
                    <option value="Đã giao" <?php echo $filterTrangThai == 'Đã giao' ? 'selected' : ''; ?>>✅ Đã giao</option>
                    <option value="Đã hủy" <?php echo $filterTrangThai == 'Đã hủy' ? 'selected' : ''; ?>>❌ Đã hủy</option>
                </select>
            </div>

            <!-- Reset filter -->
            <?php if($search || $filterTrangThai): ?>
            <a href="?page=don-hang" class="btn btn-sm" style="background: #e74c3c; color: white;">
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
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>SĐT</th>
                    <th>Tổng tiền</th>
                    <th>Ngày đặt</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($don_hang)): ?>
                    <tr><td colspan="8" class="text-center" style="padding: 40px;">
                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <p style="color: #999;">Không tìm thấy đơn hàng</p>
                    </td></tr>
                <?php else: ?>
                    <?php foreach($don_hang as $dh): ?>
                    <tr>
                        <td><input type="checkbox" class="order-checkbox"></td>
                        <td><strong><?php echo $dh['ma']; ?></strong></td>
                        <td><?php echo $dh['khach_hang'] ?? 'Khách lẻ'; ?></td>
                        <td><?php echo $dh['sdt'] ?? 'N/A'; ?></td>
                        <td><strong><?php echo number_format($dh['tong_tien']); ?>đ</strong></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($dh['ngay_dat'])); ?></td>
                        <td>
                            <?php 
                            $badge_class = 'badge-warning';
                            if($dh['trang_thai'] == 'Đang giao') $badge_class = 'badge-info';
                            if($dh['trang_thai'] == 'Đã giao') $badge_class = 'badge-success';
                            if($dh['trang_thai'] == 'Đã hủy') $badge_class = 'badge-danger';
                            ?>
                            <span class="badge <?php echo $badge_class; ?>"><?php echo $dh['trang_thai']; ?></span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" 
                                    onclick="xemChiTietDonHang(<?php echo $dh['id']; ?>)" 
                                    title="Xem chi tiết">
                                <i class="fas fa-eye"></i>
                            </button>
                            
                            <?php if($dh['trang_thai'] == 'Chờ xử lý'): ?>
                                <button class="btn btn-sm btn-success" 
                                        onclick="capNhatTrangThaiDon(<?php echo $dh['id']; ?>, 'Đang giao')" 
                                        title="Xác nhận đơn">
                                    <i class="fas fa-check"></i>
                                </button>
                            <?php elseif($dh['trang_thai'] == 'Đang giao'): ?>
                                <button class="btn btn-sm btn-success" 
                                        onclick="capNhatTrangThaiDon(<?php echo $dh['id']; ?>, 'Đã giao')" 
                                        title="Hoàn thành">
                                    <i class="fas fa-check-double"></i>
                                </button>
                            <?php endif; ?>
                            
                            <?php if($dh['trang_thai'] != 'Đã hủy' && $dh['trang_thai'] != 'Đã giao'): ?>
                                <button class="btn btn-sm btn-danger" 
                                        onclick="xacNhanHuyDon(<?php echo $dh['id']; ?>, '<?php echo $dh['ma']; ?>', '<?php echo addslashes($dh['khach_hang'] ?? 'Khách lẻ'); ?>')" 
                                        title="Hủy đơn">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php endif; ?>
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
                đến <strong><?php echo min($offset + $limit, $totalOrders); ?></strong> 
                trong tổng số <strong><?php echo number_format($totalOrders); ?></strong> đơn hàng
            </div>
            <div class="pagination-container">
                <?php
                $baseUrl = "?page=don-hang";
                if($search) $baseUrl .= "&search=" . urlencode($search);
                if($filterTrangThai) $baseUrl .= "&tt=" . urlencode($filterTrangThai);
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

<!-- Modal Xem Chi Tiết Đơn Hàng -->
<div class="modal" id="xemChiTietDonHang">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3>Chi tiết đơn hàng</h3>
            <span class="modal-close" onclick="closeModal('xemChiTietDonHang')">×</span>
        </div>
        <div id="chiTietDonHangContent" style="padding: 20px;">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                <p>Đang tải...</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Xác Nhận Hủy Đơn -->
<div class="modal" id="xacNhanHuyDon">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" style="border-bottom: 2px solid #e74c3c;">
            <h3 style="color: #e74c3c;"><i class="fas fa-exclamation-triangle"></i> Xác nhận hủy đơn</h3>
            <span class="modal-close" onclick="closeModal('xacNhanHuyDon')">×</span>
        </div>
        <div style="padding: 20px;">
            <div id="thongTinHuyDon" style="background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #f39c12; margin-bottom: 20px;"></div>
            
            <div class="form-group">
                <label>Lý do hủy đơn *</label>
                <textarea id="lyDoHuyDon" class="form-control" rows="3" placeholder="Nhập lý do hủy đơn..." required></textarea>
            </div>
            
            <p style="color: #e74c3c; font-weight: bold; margin-bottom: 20px;">
                <i class="fas fa-exclamation-circle"></i> Cảnh báo: Không thể hoàn tác sau khi hủy!
            </p>
            <div class="d-flex gap-2 justify-between">
                <button type="button" class="btn" onclick="closeModal('xacNhanHuyDon')">
                    <i class="fas fa-times"></i> Đóng
                </button>
                <button type="button" class="btn btn-danger" onclick="huyDonHang()" id="btnXacNhanHuyDon">
                    <i class="fas fa-ban"></i> Xác nhận hủy
                </button>
            </div>
        </div>
    </div>
</div>
