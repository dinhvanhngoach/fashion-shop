<?php
// ===== PHÂN TRANG =====
$limit = 20;
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $limit;

// Tìm kiếm
$search = isset($_GET['search']) ? escape($_GET['search']) : '';

// Điều kiện WHERE
$whereClause = '';
if ($search) {
    $whereClause = "WHERE kh.hoTen LIKE '%$search%' 
                    OR kh.soDienThoai LIKE '%$search%' 
                    OR kh.email LIKE '%$search%'";
}

// Đếm tổng
$totalQuery = "SELECT COUNT(*) as total FROM KhachHang kh $whereClause";
$totalResult = fetchOne($totalQuery);
$totalCustomers = $totalResult['total'];
$totalPages = ceil($totalCustomers / $limit);

// Lấy danh sách khách hàng
$khach_hang = fetchAll("
    SELECT 
        kh.khachHangID as id,
        kh.hoTen as ten,
        kh.soDienThoai as sdt,
        kh.email,
        kh.diaChi,
        COALESCE(SUM(CASE WHEN dh.trangThai = 'Đã giao' THEN dh.tongTien ELSE 0 END), 0) as tong_mua,
        COUNT(CASE WHEN dh.trangThai = 'Đã giao' THEN 1 END) as don_hang
    FROM KhachHang kh
    LEFT JOIN DonHang dh ON kh.khachHangID = dh.khachHangID
    LEFT JOIN TaiKhoan tk ON kh.taiKhoanID = tk.taiKhoanID
    $whereClause
    GROUP BY kh.khachHangID
    ORDER BY kh.khachHangID DESC
    LIMIT $limit OFFSET $offset
");

// Thống kê
$stats = fetchOne("
    SELECT 
        COUNT(*) as tong_khach,
        COUNT(CASE WHEN tk.ngayTao >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as khach_moi,
        COALESCE(SUM(CASE WHEN dh.trangThai = 'Đã giao' THEN dh.tongTien ELSE 0 END), 0) as tong_doanh_thu
    FROM KhachHang kh
    LEFT JOIN TaiKhoan tk ON kh.taiKhoanID = tk.taiKhoanID
    LEFT JOIN DonHang dh ON kh.khachHangID = dh.khachHangID
");
?>

<!-- Thống kê -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng khách hàng</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_khach']); ?></h2>
            </div>
            <div class="stat-icon blue"><i class="fas fa-users"></i></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Khách hàng mới (30 ngày)</p>
                <h2 class="stat-value"><?php echo number_format($stats['khach_moi']); ?></h2>
            </div>
            <div class="stat-icon green"><i class="fas fa-user-plus"></i></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng doanh thu</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_doanh_thu']/1000000, 1); ?>M</h2>
            </div>
            <div class="stat-icon purple"><i class="fas fa-dollar-sign"></i></div>
        </div>
    </div>
</div>

<!-- Danh sách khách hàng -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Danh sách khách hàng</h3>
        <div class="d-flex gap-2">
            <button class="btn btn-success" onclick="openModal('themKhachHang')">
                <i class="fas fa-plus"></i> Thêm khách hàng
            </button>
            <a class="btn btn-primary"
            href="export_khach_hang.php<?php echo $search ? '?search=' . urlencode($search) : ''; ?>">
                <i class="fas fa-file-export"></i> Xuất Excel
            </a>
        </div>
    </div>

    <!-- Tìm kiếm -->
    <div style="padding: 20px; background: #f5f6fa; border-bottom: 1px solid #ddd;">
        <div class="d-flex gap-2 align-center" style="flex-wrap: wrap;">
            <div style="flex: 1; min-width: 300px;">
                <form method="GET" action="" style="display: flex; gap: 10px;">
                    <input type="hidden" name="page" value="khach-hang">
                    <div style="position: relative; flex: 1;">
                        <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #999;"></i>
                        <input type="text" name="search" class="form-control" placeholder="Tìm theo tên, SĐT, email..." value="<?php echo htmlspecialchars($search); ?>" style="padding-left: 40px;">
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Tìm</button>
                </form>
                <?php if($search): ?>
                <p style="margin: 8px 0 0 0; color: #666; font-size: 13px;">
                    <i class="fas fa-info-circle"></i> Tìm thấy <strong><?php echo $totalCustomers; ?></strong> khách hàng
                </p>
                <?php endif; ?>
            </div>
            <?php if($search): ?>
            <a href="?page=khach-hang" class="btn btn-sm" style="background: #e74c3c; color: white;">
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
                    <th>ID</th>
                    <th>Tên khách hàng</th>
                    <th>SĐT</th>
                    <th>Email</th>
                    <th>Địa chỉ</th>
                    <th>Tổng mua</th>
                    <th>Số đơn</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($khach_hang)): ?>
                    <tr><td colspan="9" class="text-center" style="padding: 40px;">
                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <p style="color: #999;">Không tìm thấy khách hàng</p>
                    </td></tr>
                <?php else: ?>
                    <?php foreach($khach_hang as $kh): ?>
                    <tr>
                        <td><input type="checkbox" class="customer-checkbox"></td>
                        <td><strong><?php echo $kh['id']; ?></strong></td>
                        <td><?php echo $kh['ten']; ?></td>
                        <td><?php echo $kh['sdt'] ?? 'N/A'; ?></td>
                        <td><?php echo $kh['email'] ?? 'N/A'; ?></td>
                        <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                            <?php echo $kh['diaChi'] ?? 'N/A'; ?>
                        </td>
                        <td><strong style="color: #27ae60;"><?php echo number_format($kh['tong_mua']); ?>đ</strong></td>
                        <td><?php echo $kh['don_hang']; ?> đơn</td>
                        <td>
                            <button class="btn btn-sm btn-info" onclick="xemChiTietKhachHang(<?php echo $kh['id']; ?>)" title="Xem chi tiết">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-sm btn-primary" onclick="suaKhachHang(<?php echo $kh['id']; ?>, '<?php echo addslashes($kh['ten']); ?>', '<?php echo $kh['sdt']; ?>', '<?php echo addslashes($kh['email'] ?? ''); ?>', '<?php echo addslashes($kh['diaChi'] ?? ''); ?>')" title="Sửa">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="xacNhanXoaKhachHang(<?php echo $kh['id']; ?>, '<?php echo addslashes($kh['ten']); ?>')" title="Xóa">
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
                Hiển thị <strong><?php echo $offset + 1; ?></strong> đến <strong><?php echo min($offset + $limit, $totalCustomers); ?></strong> 
                trong tổng số <strong><?php echo number_format($totalCustomers); ?></strong> khách hàng
            </div>
            <div class="pagination-container">
                <?php
                $baseUrl = "?page=khach-hang";
                if($search) $baseUrl .= "&search=" . urlencode($search);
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

<!-- Modal Thêm -->
<div class="modal" id="themKhachHang">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user-plus"></i> Thêm khách hàng mới</h3>
            <span class="modal-close" onclick="closeModal('themKhachHang')">×</span>
        </div>
        <form id="formThemKH">
            <div class="form-group">
                <label>Tên khách hàng *</label>
                <input type="text" name="hoTen" class="form-control" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Số điện thoại *</label>
                    <input type="tel" name="soDienThoai" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Địa chỉ</label>
                <textarea name="diaChi" class="form-control" rows="2"></textarea>
            </div>
            <div class="d-flex gap-2 justify-between mt-3">
                <button type="button" class="btn" onclick="closeModal('themKhachHang')"><i class="fas fa-times"></i> Hủy</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Xem Chi Tiết -->
<div class="modal" id="xemChiTietKH">
    <div class="modal-content" style="max-width: 800px;">
        <div class="modal-header">
            <h3><i class="fas fa-user"></i> Chi tiết khách hàng</h3>
            <span class="modal-close" onclick="closeModal('xemChiTietKH')">×</span>
        </div>
        <div id="chiTietKHContent" style="padding: 20px;">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                <p>Đang tải...</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sửa -->
<div class="modal" id="suaKhachHang">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Sửa thông tin khách hàng</h3>
            <span class="modal-close" onclick="closeModal('suaKhachHang')">×</span>
        </div>
        <form id="formSuaKH">
            <input type="hidden" id="edit_khachHangID">
            <div class="form-group">
                <label>Tên khách hàng *</label>
                <input type="text" id="edit_hoTen" class="form-control" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Số điện thoại *</label>
                    <input type="tel" id="edit_soDienThoai" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="edit_email" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Địa chỉ</label>
                <textarea id="edit_diaChi" class="form-control" rows="2"></textarea>
            </div>
            <div class="d-flex gap-2 justify-between mt-3">
                <button type="button" class="btn" onclick="closeModal('suaKhachHang')"><i class="fas fa-times"></i> Hủy</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Cập nhật</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Xóa -->
<div class="modal" id="xacNhanXoaKH">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header" style="border-bottom: 2px solid #e74c3c;">
            <h3 style="color: #e74c3c;"><i class="fas fa-exclamation-triangle"></i> Xác nhận xóa</h3>
            <span class="modal-close" onclick="closeModal('xacNhanXoaKH')">×</span>
        </div>
        <div style="padding: 20px;">
            <div id="thongTinXoaKH" style="background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #f39c12; margin-bottom: 20px;"></div>
            <p style="color: #e74c3c; font-weight: bold;">
                <i class="fas fa-exclamation-circle"></i> Cảnh báo: Không thể hoàn tác!
            </p>
            <div class="d-flex gap-2 justify-between">
                <button type="button" class="btn" onclick="closeModal('xacNhanXoaKH')"><i class="fas fa-times"></i> Hủy</button>
                <button type="button" class="btn btn-danger" onclick="xoaKhachHang()" id="btnXacNhanXoaKH"><i class="fas fa-trash"></i> Xóa</button>
            </div>
        </div>
    </div>
</div>
