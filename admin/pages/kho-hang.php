<?php
// ===== PHÂN TRANG =====
$limit = 20;
$page = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $limit;

// Tìm kiếm
$search = isset($_GET['search']) ? escape($_GET['search']) : '';

// Lọc theo danh mục
$filterDanhMuc = isset($_GET['dm']) ? escape($_GET['dm']) : '';

// Lọc theo trạng thái tồn kho
$filterTonKho = isset($_GET['tk']) ? escape($_GET['tk']) : '';

// Xây dựng điều kiện WHERE
$whereClause = 'WHERE 1=1';

if ($search) {
    $whereClause .= " AND (sp.tenSanPham LIKE '%$search%' OR CONCAT('SP', LPAD(sp.sanPhamID, 3, '0')) LIKE '%$search%')";
}

if ($filterDanhMuc) {
    $whereClause .= " AND sp.danhMuc = '$filterDanhMuc'";
}

if ($filterTonKho) {
    if ($filterTonKho == 'het') {
        $whereClause .= " AND sp.soLuongTon = 0";
    } elseif ($filterTonKho == 'sap_het') {
        $whereClause .= " AND sp.soLuongTon > 0 AND sp.soLuongTon < 20";
    } elseif ($filterTonKho == 'con_hang') {
        $whereClause .= " AND sp.soLuongTon >= 20";
    }
}

// Đếm tổng
$totalQuery = "SELECT COUNT(*) as total FROM SanPham sp $whereClause";
$totalResult = fetchOne($totalQuery);
$totalProducts = $totalResult['total'];
$totalPages = ceil($totalProducts / $limit);

// Lấy danh sách sản phẩm trong kho
$kho_hang = fetchAll("
    SELECT 
        sp.sanPhamID as id,
        CONCAT('SP', LPAD(sp.sanPhamID, 3, '0')) as maSP,
        sp.tenSanPham as ten,
        sp.danhMuc,
        sp.donGia as gia,
        sp.soLuongTon as ton_kho,
        (sp.soLuongTon * sp.donGia) as gia_tri,
        CASE 
            WHEN sp.soLuongTon = 0 THEN 'Hết hàng'
            WHEN sp.soLuongTon < 20 THEN 'Sắp hết'
            ELSE 'Còn hàng'
        END as trang_thai,
        -- Tính tổng nhập
        COALESCE((SELECT SUM(ctn.soLuong) 
                  FROM ChiTietPhieuNhap ctn 
                  JOIN PhieuNhapKho pn ON ctn.phieuNhapID = pn.phieuNhapID
                  WHERE ctn.sanPhamID = sp.sanPhamID 
                  AND pn.trangThai = 'Hoàn thành'), 0) as tong_nhap,
        -- Tính tổng xuất
        COALESCE((SELECT SUM(ctx.soLuong) 
                  FROM ChiTietPhieuXuat ctx 
                  JOIN PhieuXuatKho px ON ctx.phieuXuatID = px.phieuXuatID
                  WHERE ctx.sanPhamID = sp.sanPhamID 
                  AND px.trangThai = 'Hoàn thành'), 0) as tong_xuat
    FROM SanPham sp
    $whereClause
    ORDER BY sp.danhMuc, sp.soLuongTon ASC
    LIMIT $limit OFFSET $offset
");

// Thống kê tổng quan
$stats = fetchOne("
    SELECT 
        COUNT(*) as tong_sp,
        SUM(CASE WHEN soLuongTon = 0 THEN 1 ELSE 0 END) as het_hang,
        SUM(CASE WHEN soLuongTon > 0 AND soLuongTon < 20 THEN 1 ELSE 0 END) as sap_het,
        SUM(CASE WHEN soLuongTon >= 20 THEN 1 ELSE 0 END) as con_hang,
        SUM(soLuongTon) as tong_ton,
        SUM(soLuongTon * donGia) as gia_tri_kho
    FROM SanPham
");

// Lấy danh sách danh mục
$danhMucList = fetchAll("
    SELECT 
        danhMuc,
        COUNT(*) as so_sp,
        SUM(soLuongTon) as ton_kho,
        SUM(soLuongTon * donGia) as gia_tri
    FROM SanPham
    GROUP BY danhMuc
    ORDER BY danhMuc
");

// Thống kê theo danh mục
$statsByDanhMuc = fetchAll("
    SELECT 
        sp.danhMuc,
        COUNT(*) as so_sp,
        SUM(sp.soLuongTon) as ton_kho,
        SUM(sp.soLuongTon * sp.donGia) as gia_tri,
        SUM(CASE WHEN sp.soLuongTon = 0 THEN 1 ELSE 0 END) as het_hang,
        SUM(CASE WHEN sp.soLuongTon > 0 AND sp.soLuongTon < 20 THEN 1 ELSE 0 END) as sap_het
    FROM SanPham sp
    GROUP BY sp.danhMuc
    ORDER BY sp.danhMuc
");
?>

<!-- Thống kê tổng quan -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng sản phẩm</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_sp']); ?></h2>
                <p class="stat-change"><i class="fas fa-box"></i> Tất cả sản phẩm</p>
            </div>
            <div class="stat-icon blue"><i class="fas fa-warehouse"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Tổng tồn kho</p>
                <h2 class="stat-value"><?php echo number_format($stats['tong_ton']); ?></h2>
                <p class="stat-change"><i class="fas fa-cubes"></i> Sản phẩm trong kho</p>
            </div>
            <div class="stat-icon green"><i class="fas fa-boxes"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Giá trị kho</p>
                <h2 class="stat-value"><?php echo number_format($stats['gia_tri_kho']/1000000000, 2); ?>B</h2>
                <p class="stat-change"><i class="fas fa-dollar-sign"></i> Tổng giá trị hàng tồn</p>
            </div>
            <div class="stat-icon purple"><i class="fas fa-coins"></i></div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-card-header">
            <div>
                <p class="stat-title">Cảnh báo</p>
                <h2 class="stat-value" style="color: #e74c3c;"><?php echo number_format($stats['het_hang'] + $stats['sap_het']); ?></h2>
                <p class="stat-change"><i class="fas fa-exclamation-triangle"></i> Hết/Sắp hết hàng</p>
            </div>
            <div class="stat-icon orange"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>
</div>

<!-- Thống kê theo danh mục -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-chart-pie"></i> Thống kê theo danh mục</h3>
        <button class="btn btn-primary" onclick="toggleDanhMucStats()">
            <i class="fas fa-chevron-down" id="iconToggle"></i> Thu gọn/Mở rộng
        </button>
    </div>
    <div id="danhMucStats" style="display: block;">
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Danh mục</th>
                        <th>Số SP</th>
                        <th>Tồn kho</th>
                        <th>Giá trị</th>
                        <th>Hết hàng</th>
                        <th>Sắp hết</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($statsByDanhMuc as $dm): ?>
                    <tr>
                        <td><strong><?php echo $dm['danhMuc']; ?></strong></td>
                        <td><?php echo number_format($dm['so_sp']); ?> SP</td>
                        <td><strong><?php echo number_format($dm['ton_kho']); ?></strong> sản phẩm</td>
                        <td><strong style="color: #667eea;"><?php echo number_format($dm['gia_tri']); ?>đ</strong></td>
                        <td>
                            <?php if($dm['het_hang'] > 0): ?>
                                <span class="badge badge-danger"><?php echo $dm['het_hang']; ?> SP</span>
                            <?php else: ?>
                                <span style="color: #999;">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($dm['sap_het'] > 0): ?>
                                <span class="badge badge-warning"><?php echo $dm['sap_het']; ?> SP</span>
                            <?php else: ?>
                                <span style="color: #999;">0</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary" 
                                    onclick="xemChiTietDanhMuc('<?php echo addslashes($dm['danhMuc']); ?>')" 
                                    title="Xem chi tiết danh mục">
                                <i class="fas fa-eye"></i> Xem chi tiết
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Danh sách tồn kho -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list"></i> Danh sách tồn kho
            <?php if($filterDanhMuc): ?>
                <span class="badge badge-info"><?php echo $filterDanhMuc; ?></span>
            <?php endif; ?>
        </h3>
        <div class="d-flex gap-2">
    <button class="btn btn-success" onclick="window.location.href='?page=nhap-kho'">
        <i class="fas fa-download"></i> Nhập kho
    </button>

        <?php
        // build query export mang theo filter hiện tại
        $exportUrl = 'export_kho_hang.php?';
        $params = [];
        if ($search)        $params[] = 'search=' . urlencode($search);
        if ($filterDanhMuc) $params[] = 'dm=' . urlencode($filterDanhMuc);
        if ($filterTonKho)  $params[] = 'tk=' . urlencode($filterTonKho);
        $exportUrl .= implode('&', $params);
        ?>
        <a class="btn btn-primary" href="<?php echo $exportUrl; ?>">
            <i class="fas fa-file-excel"></i> Xuất Excel
        </a>
    </div>

    </div>

    <!-- Bộ lọc -->
    <div style="padding: 20px; background: #f5f6fa; border-bottom: 1px solid #ddd;">
        <div class="d-flex gap-2 align-center" style="flex-wrap: wrap;">
            <!-- Tìm kiếm -->
            <div style="flex: 1; min-width: 250px;">
                <form method="GET" action="" style="display: flex; gap: 10px;">
                    <input type="hidden" name="page" value="kho-hang">
                    <?php if($filterDanhMuc): ?>
                    <input type="hidden" name="dm" value="<?php echo $filterDanhMuc; ?>">
                    <?php endif; ?>
                    <?php if($filterTonKho): ?>
                    <input type="hidden" name="tk" value="<?php echo $filterTonKho; ?>">
                    <?php endif; ?>
                    <div style="position: relative; flex: 1;">
                        <i class="fas fa-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #999;"></i>
                        <input type="text" name="search" class="form-control" 
                               placeholder="Tìm theo tên hoặc mã sản phẩm..." 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               style="padding-left: 40px;">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Tìm
                    </button>
                </form>
            </div>

            <!-- Lọc danh mục -->
            <div style="min-width: 180px;">
                <select class="form-control" onchange="filterByDanhMuc(this.value)">
                    <option value="">-- Tất cả danh mục --</option>
                    <?php foreach($danhMucList as $dm): ?>
                    <option value="<?php echo $dm['danhMuc']; ?>" <?php echo $filterDanhMuc == $dm['danhMuc'] ? 'selected' : ''; ?>>
                        <?php echo $dm['danhMuc']; ?> (<?php echo $dm['so_sp']; ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Lọc trạng thái tồn -->
            <div style="min-width: 150px;">
                <select class="form-control" onchange="filterByTonKho(this.value)">
                    <option value="">-- Tất cả tồn kho --</option>
                    <option value="con_hang" <?php echo $filterTonKho == 'con_hang' ? 'selected' : ''; ?>>✅ Còn hàng (≥20)</option>
                    <option value="sap_het" <?php echo $filterTonKho == 'sap_het' ? 'selected' : ''; ?>>⚠️ Sắp hết (<20)</option>
                    <option value="het" <?php echo $filterTonKho == 'het' ? 'selected' : ''; ?>>❌ Hết hàng (0)</option>
                </select>
            </div>

            <!-- Reset filter -->
            <?php if($search || $filterDanhMuc || $filterTonKho): ?>
            <a href="?page=kho-hang" class="btn btn-sm" style="background: #e74c3c; color: white;">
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
                    <th>Mã SP</th>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Tồn kho</th>
                    <th>Đơn giá</th>
                    <th>Giá trị tồn</th>
                    <th>Tổng nhập</th>
                    <th>Tổng xuất</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($kho_hang)): ?>
                    <tr><td colspan="10" class="text-center" style="padding: 40px;">
                        <i class="fas fa-inbox" style="font-size: 48px; color: #ccc;"></i>
                        <p style="color: #999;">Không tìm thấy sản phẩm</p>
                    </td></tr>
                <?php else: ?>
                    <?php 
$currentDanhMuc = '';
foreach($kho_hang as $sp): 
    // Hiển thị header danh mục khi chuyển sang danh mục mới
    if($currentDanhMuc != $sp['danhMuc']):
        $currentDanhMuc = $sp['danhMuc'];
?>
<tr style="background: #f8f9fa; border-top: 3px solid #667eea; border-bottom: 2px solid #667eea;">
    <td colspan="10" style="padding: 15px; font-weight: bold; font-size: 16px; color: #2c3e50;">
        <i class="fas fa-folder-open" style="color: #667eea;"></i> 
        <span style="color: #667eea;"><?php echo $currentDanhMuc; ?></span>
        <span style="color: #999; font-size: 13px; font-weight: normal; margin-left: 10px;">
            (<?php 
                // Đếm số sản phẩm trong danh mục này
                $count = 0;
                foreach($kho_hang as $temp) {
                    if($temp['danhMuc'] == $currentDanhMuc) $count++;
                }
                echo $count . ' sản phẩm';
            ?>)
        </span>
    </td>
</tr>
<?php endif; ?>
                    
                    <tr>
                        <td><strong><?php echo $sp['maSP']; ?></strong></td>
                        <td><?php echo $sp['ten']; ?></td>
                        <td><span class="badge badge-info"><?php echo $sp['danhMuc']; ?></span></td>
                        <td>
                            <strong style="font-size: 16px; <?php echo $sp['ton_kho'] < 20 ? 'color: #e74c3c;' : 'color: #27ae60;'; ?>">
                                <?php echo number_format($sp['ton_kho']); ?>
                            </strong>
                        </td>
                        <td><?php echo number_format($sp['gia']); ?>đ</td>
                        <td><strong style="color: #667eea;"><?php echo number_format($sp['gia_tri']); ?>đ</strong></td>
                        <td><span style="color: #27ae60;">+<?php echo number_format($sp['tong_nhap']); ?></span></td>
                        <td><span style="color: #e74c3c;">-<?php echo number_format($sp['tong_xuat']); ?></span></td>
                        <td>
                            <?php 
                            $badge = 'badge-success';
                            $icon = '✅';
                            if($sp['trang_thai'] == 'Sắp hết') {
                                $badge = 'badge-warning';
                                $icon = '⚠️';
                            } elseif($sp['trang_thai'] == 'Hết hàng') {
                                $badge = 'badge-danger';
                                $icon = '❌';
                            }
                            ?>
                            <span class="badge <?php echo $badge; ?>"><?php echo $icon . ' ' . $sp['trang_thai']; ?></span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-info" 
                                    onclick="xemLichSuNhapXuat(<?php echo $sp['id']; ?>, '<?php echo addslashes($sp['ten']); ?>')" 
                                    title="Lịch sử nhập/xuất">
                                <i class="fas fa-history"></i>
                            </button>
                            <button class="btn btn-sm btn-success" 
                                    onclick="window.location.href='?page=nhap-kho&sp=<?php echo $sp['id']; ?>'" 
                                    title="Nhập thêm">
                                <i class="fas fa-plus"></i>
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
                $baseUrl = "?page=kho-hang";
                if($search) $baseUrl .= "&search=" . urlencode($search);
                if($filterDanhMuc) $baseUrl .= "&dm=" . urlencode($filterDanhMuc);
                if($filterTonKho) $baseUrl .= "&tk=" . urlencode($filterTonKho);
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

<!-- Modal Lịch Sử Nhập/Xuất -->
<div class="modal" id="lichSuNhapXuat">
    <div class="modal-content" style="max-width: 900px;">
        <div class="modal-header">
            <h3><i class="fas fa-history"></i> Lịch sử nhập/xuất kho</h3>
            <span class="modal-close" onclick="closeModal('lichSuNhapXuat')">×</span>
        </div>
        <div id="lichSuContent" style="padding: 20px;">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                <p>Đang tải...</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chi Tiết Danh Mục -->
<div class="modal" id="chiTietDanhMuc">
    <div class="modal-content" style="max-width: 1000px;">
        <div class="modal-header">
            <h3><i class="fas fa-folder-open"></i> Chi tiết danh mục: <span id="tenDanhMucModal"></span></h3>
            <span class="modal-close" onclick="closeModal('chiTietDanhMuc')">×</span>
        </div>
        <div id="chiTietDanhMucContent" style="padding: 20px;">
            <div style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #667eea;"></i>
                <p>Đang tải...</p>
            </div>
        </div>
    </div>
</div>
