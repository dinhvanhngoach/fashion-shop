<?php
// Lấy tham số lọc
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$product_filter = $_GET['product'] ?? '';
$category_filter = $_GET['category'] ?? '';
$active_tab = $_GET['tab'] ?? 'sales';

// Xây dựng WHERE conditions
$product_where = "";
$category_where = "";

if (!empty($product_filter)) {
    $product_where = " AND sp.sanPhamID = " . intval($product_filter);
}
if (!empty($category_filter)) {
    $category_where = " AND sp.danhMuc = '" . escape($category_filter) . "'";
}

// Query danh sách cho filter
$products = fetchAll("SELECT sanPhamID, tenSanPham FROM SanPham ORDER BY tenSanPham");
$categories = fetchAll("SELECT DISTINCT danhMuc FROM SanPham WHERE danhMuc IS NOT NULL ORDER BY danhMuc");

// ===== TAB 1: BÁO CÁO BÁN HÀNG =====
$sales_by_month = fetchAll("
    SELECT 
        DATE_FORMAT(ngayDatHang, '%m/%Y') as thang,
        COUNT(*) as soDon,
        SUM(tongTien) as doanhThu
    FROM DonHang
    WHERE trangThai = 'Đã giao'
    AND ngayDatHang BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE_FORMAT(ngayDatHang, '%Y-%m')
    ORDER BY ngayDatHang ASC
");

$top_products = fetchAll("
    SELECT 
        sp.tenSanPham,
        SUM(ct.soLuong) as soLuongBan,
        SUM(ct.soLuong * ct.donGia) as doanhThu
    FROM ChiTietDonHang ct
    JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
    JOIN DonHang dh ON ct.donHangID = dh.donHangID
    WHERE dh.trangThai = 'Đã giao'
    AND dh.ngayDatHang BETWEEN '$start_date' AND '$end_date'
    $product_where
    $category_where
    GROUP BY sp.sanPhamID
    ORDER BY soLuongBan DESC
    LIMIT 10
");

$order_stats = fetchOne("
    SELECT 
        COUNT(*) as tongDon,
        SUM(CASE WHEN trangThai = 'Đã hủy' THEN 1 ELSE 0 END) as donHuy,
        ROUND(SUM(CASE WHEN trangThai = 'Đã hủy' THEN 1 ELSE 0 END) / COUNT(*) * 100, 1) as tyLeHuy
    FROM DonHang
    WHERE ngayDatHang BETWEEN '$start_date' AND '$end_date'
");

// ===== TAB 2: BÁO CÁO KHO =====
$inventory_where = "1=1";
if (!empty($category_filter)) {
    $inventory_where .= " AND danhMuc = '" . escape($category_filter) . "'";
}
if (!empty($product_filter)) {
    $inventory_where .= " AND sanPhamID = " . intval($product_filter);
}

$inventory = fetchAll("
    SELECT 
        tenSanPham,
        danhMuc,
        soLuongTon,
        CASE 
            WHEN soLuongTon = 0 THEN 'Hết hàng'
            WHEN soLuongTon <= 5 THEN 'Sắp hết'
            WHEN soLuongTon <= 20 THEN 'Tồn ít'
            ELSE 'Đủ hàng'
        END as trangThai
    FROM SanPham
    WHERE $inventory_where
    ORDER BY soLuongTon ASC
    LIMIT 50
");

$slow_moving = fetchAll("
    SELECT 
        sp.tenSanPham,
        sp.soLuongTon,
        COALESCE(MAX(dh.ngayDatHang), '2020-01-01') as lanBanCuoi,
        DATEDIFF(NOW(), COALESCE(MAX(dh.ngayDatHang), '2020-01-01')) as soNgayKhongBan
    FROM SanPham sp
    LEFT JOIN ChiTietDonHang ct ON sp.sanPhamID = ct.sanPhamID
    LEFT JOIN DonHang dh ON ct.donHangID = dh.donHangID AND dh.trangThai = 'Đã giao'
    WHERE sp.soLuongTon > 0
    $product_where
    $category_where
    GROUP BY sp.sanPhamID
    HAVING soNgayKhongBan >= 30
    ORDER BY soNgayKhongBan DESC
    LIMIT 20
");

// ===== TAB 3: BÁO CÁO KHÁCH HÀNG =====
$top_customers = fetchAll("
    SELECT 
        kh.hoTen,
        kh.email,
        COUNT(dh.donHangID) as soDonHang,
        SUM(dh.tongTien) as tongChiTieu
    FROM KhachHang kh
    JOIN DonHang dh ON kh.khachHangID = dh.khachHangID
    WHERE dh.trangThai = 'Đã giao'
    AND dh.ngayDatHang BETWEEN '$start_date' AND '$end_date'
    GROUP BY kh.khachHangID
    ORDER BY tongChiTieu DESC
    LIMIT 10
");

$aov_stats = fetchOne("
    SELECT 
        COUNT(*) as tongDon,
        SUM(tongTien) as tongDoanhThu,
        ROUND(AVG(tongTien), 0) as giaTriTrungBinh
    FROM DonHang
    WHERE trangThai = 'Đã giao'
    AND ngayDatHang BETWEEN '$start_date' AND '$end_date'
");

// ===== TAB 4: BÁO CÁO DOANH THU =====
$revenue_by_product = fetchAll("
    SELECT 
        sp.tenSanPham,
        sp.danhMuc,
        SUM(ct.soLuong) as soLuongBan,
        SUM(ct.soLuong * ct.donGia) as doanhThu
    FROM ChiTietDonHang ct
    JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
    JOIN DonHang dh ON ct.donHangID = dh.donHangID
    WHERE dh.trangThai = 'Đã giao'
    AND dh.ngayDatHang BETWEEN '$start_date' AND '$end_date'
    $product_where
    $category_where
    GROUP BY sp.sanPhamID
    ORDER BY doanhThu DESC
    LIMIT 20
");

// ===== DEFAULT VALUES AN TOÀN =====
if (!$order_stats) {
    $order_stats = ['tongDon' => 0, 'donHuy' => 0, 'tyLeHuy' => 0];
}
if (!$aov_stats) {
    $aov_stats = ['tongDon' => 0, 'tongDoanhThu' => 0, 'giaTriTrungBinh' => 0];
}
if (!is_array($top_products)) $top_products = [];
if (!is_array($inventory)) $inventory = [];
if (!is_array($slow_moving)) $slow_moving = [];
if (!is_array($top_customers)) $top_customers = [];
if (!is_array($revenue_by_product)) $revenue_by_product = [];
if (!is_array($sales_by_month)) $sales_by_month = [];

// Format data cho charts
$months_labels = array_column($sales_by_month, 'thang');
$months_revenue = array_column($sales_by_month, 'doanhThu');
$months_orders = array_column($sales_by_month, 'soDon');
?>

<style>
.report-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    overflow: hidden;
}

.report-header {
    padding: 20px 30px;
    background: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #e0e0e0;
}

.report-header h2 {
    margin: 0;
    color: #2c3e50;
}

.export-buttons {
    display: flex;
    gap: 10px;
}

.btn-export {
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}

.btn-export:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}

.btn-excel { background: #217346; color: white; }
.btn-pdf { background: #d32f2f; color: white; }

.filter-section {
    padding: 20px 30px;
    background: #f8f9fa;
    border-bottom: 1px solid #e0e0e0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.filter-group label {
    font-size: 13px;
    font-weight: 500;
    color: #666;
    margin-bottom: 5px;
    display: block;
}

.filter-group input,
.filter-group select {
    width: 100%;
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
}

.btn-filter {
    padding: 8px 20px;
    background: #667eea;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    align-self: flex-end;
    transition: all 0.3s;
}

.btn-filter:hover {
    background: #5568d3;
}

.tab-navigation {
    display: flex;
    border-bottom: 2px solid #e0e0e0;
    background: #f8f9fa;
}

.tab-button {
    flex: 1;
    padding: 18px 20px;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    color: #666;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-bottom: 3px solid transparent;
}

.tab-button:hover {
    background: #fff;
    color: #667eea;
}

.tab-button.active {
    color: #667eea;
    background: white;
    border-bottom-color: #667eea;
}

.tab-content {
    display: none;
    padding: 30px;
}

.tab-content.active {
    display: block;
    animation: fadeIn 0.3s;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.stats-summary {
    padding: 0 0 20px 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.stat-box {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #667eea;
}

.stat-box h4 {
    margin: 0 0 5px 0;
    font-size: 13px;
    color: #666;
}

.stat-box .value {
    font-size: 24px;
    font-weight: 700;
    color: #2c3e50;
}

.chart-grid {
    padding: 20px 0;
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
}

.chart-card {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
}

.chart-card h3 {
    margin: 0 0 15px 0;
    font-size: 16px;
    color: #2c3e50;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    border-radius: 8px;
    overflow: hidden;
}

.data-table thead {
    background: #667eea;
    color: white;
}

.data-table th,
.data-table td {
    padding: 12px 15px;
    text-align: left;
}

.data-table tbody tr:hover {
    background: #f8f9fa;
}

.data-table tbody tr {
    border-bottom: 1px solid #e0e0e0;
}

.badge-status {
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 500;
}

.badge-success { background: #d4edda; color: #155724; }
.badge-warning { background: #fff3cd; color: #856404; }
.badge-danger { background: #f8d7da; color: #721c24; }
.badge-info { background: #d1ecf1; color: #0c5460; }

.filter-active {
    background: #fff3cd !important;
    border-color: #ffc107 !important;
}
</style>

<div class="report-container">
    <div class="report-header">
        <h2><i class="fas fa-chart-bar"></i> Báo Cáo Thống Kê</h2>
        <div class="export-buttons">
            <button class="btn-export btn-excel" onclick="exportReport('excel')">
                <i class="fas fa-file-excel"></i> Xuất Excel
            </button>
            <button class="btn-export btn-pdf" onclick="exportReport('pdf')">
                <i class="fas fa-file-pdf"></i> Xuất PDF
            </button>
        </div>
    </div>

    <div class="filter-section">
        <div class="filter-group">
            <label>Từ ngày</label>
            <input type="date" id="start-date" value="<?php echo $start_date; ?>">
        </div>
        <div class="filter-group">
            <label>Đến ngày</label>
            <input type="date" id="end-date" value="<?php echo $end_date; ?>">
        </div>
        <div class="filter-group">
            <label>Sản phẩm</label>
            <select id="product-filter" class="<?php echo !empty($product_filter) ? 'filter-active' : ''; ?>">
                <option value="">Tất cả</option>
                <?php foreach($products as $p): ?>
                <option value="<?php echo $p['sanPhamID']; ?>" <?php echo $product_filter == $p['sanPhamID'] ? 'selected' : ''; ?>>
                    <?php echo $p['tenSanPham']; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>Danh mục</label>
            <select id="category-filter" class="<?php echo !empty($category_filter) ? 'filter-active' : ''; ?>">
                <option value="">Tất cả</option>
                <?php foreach($categories as $c): ?>
                <option value="<?php echo $c['danhMuc']; ?>" <?php echo $category_filter == $c['danhMuc'] ? 'selected' : ''; ?>>
                    <?php echo $c['danhMuc']; ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label>&nbsp;</label>
            <button class="btn-filter" onclick="applyFilters()">
                <i class="fas fa-filter"></i> Lọc
            </button>
        </div>
    </div>

    <div class="tab-navigation">
        <button class="tab-button active" onclick="switchReportTab('sales')">
            <i class="fas fa-shopping-cart"></i> Bán Hàng
        </button>
        <button class="tab-button" onclick="switchReportTab('inventory')">
            <i class="fas fa-warehouse"></i> Kho
        </button>
        <button class="tab-button" onclick="switchReportTab('customer')">
            <i class="fas fa-users"></i> Khách Hàng
        </button>
        <button class="tab-button" onclick="switchReportTab('revenue')">
            <i class="fas fa-dollar-sign"></i> Doanh Thu
        </button>
    </div>

    <div class="tab-content active" id="tab-sales">
        <div class="stats-summary">
            <div class="stat-box">
                <h4>Tổng đơn hàng</h4>
                <div class="value"><?php echo number_format($order_stats['tongDon']); ?></div>
            </div>
            <div class="stat-box">
                <h4>Đơn hủy</h4>
                <div class="value"><?php echo number_format($order_stats['donHuy']); ?></div>
            </div>
            <div class="stat-box">
                <h4>Tỷ lệ hủy</h4>
                <div class="value"><?php echo $order_stats['tyLeHuy']; ?>%</div>
            </div>
        </div>

        <div class="chart-grid">
            <div class="chart-card">
                <h3>Doanh thu theo tháng</h3>
                <canvas id="salesChart" height="80"></canvas>
            </div>
            <div class="chart-card">
                <h3>Xu hướng đơn hàng</h3>
                <canvas id="ordersChart"></canvas>
            </div>
        </div>

        <h3 style="margin: 20px 0 15px 0;">Top 10 Sản Phẩm Bán Chạy</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tên sản phẩm</th>
                    <th>Số lượng bán</th>
                    <th>Doanh thu</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($top_products)): ?>
                <tr><td colspan="4" style="text-align:center;padding:20px;">Không có dữ liệu</td></tr>
                <?php else: ?>
                    <?php foreach($top_products as $i => $p): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo $p['tenSanPham']; ?></td>
                        <td><?php echo number_format($p['soLuongBan']); ?></td>
                        <td><?php echo number_format($p['doanhThu']); ?>đ</td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="tab-content" id="tab-inventory">
        <h3 style="margin-bottom: 15px;">Tình Trạng Tồn Kho</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Số lượng tồn</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($inventory)): ?>
                <tr><td colspan="4" style="text-align:center;padding:20px;">Không có dữ liệu</td></tr>
                <?php else: ?>
                    <?php foreach($inventory as $item): ?>
                    <tr>
                        <td><?php echo $item['tenSanPham']; ?></td>
                        <td><?php echo $item['danhMuc']; ?></td>
                        <td><?php echo number_format($item['soLuongTon']); ?></td>
                        <td>
                            <?php
                            $badge = 'badge-success';
                            if($item['trangThai'] == 'Hết hàng') $badge = 'badge-danger';
                            elseif($item['trangThai'] == 'Sắp hết') $badge = 'badge-warning';
                            elseif($item['trangThai'] == 'Tồn ít') $badge = 'badge-info';
                            ?>
                            <span class="badge-status <?php echo $badge; ?>"><?php echo $item['trangThai']; ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h3 style="margin: 30px 0 15px;">Sản Phẩm Tồn Lâu (>30 ngày)</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tên sản phẩm</th>
                    <th>Số lượng tồn</th>
                    <th>Lần bán cuối</th>
                    <th>Số ngày không bán</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($slow_moving)): ?>
                <tr><td colspan="4" style="text-align:center;padding:20px;">Không có sản phẩm tồn lâu</td></tr>
                <?php else: ?>
                    <?php foreach($slow_moving as $item): ?>
                    <tr>
                        <td><?php echo $item['tenSanPham']; ?></td>
                        <td><?php echo number_format($item['soLuongTon']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($item['lanBanCuoi'])); ?></td>
                        <td><span class="badge-status badge-warning"><?php echo $item['soNgayKhongBan']; ?> ngày</span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="tab-content" id="tab-customer">
        <div class="stats-summary">
            <div class="stat-box">
                <h4>Tổng đơn hàng</h4>
                <div class="value"><?php echo number_format($aov_stats['tongDon']); ?></div>
            </div>
            <div class="stat-box">
                <h4>Tổng doanh thu</h4>
                <div class="value"><?php echo number_format($aov_stats['tongDoanhThu']/1000000, 1); ?>M</div>
            </div>
            <div class="stat-box">
                <h4>Giá trị đơn TB (AOV)</h4>
                <div class="value"><?php echo number_format($aov_stats['giaTriTrungBinh']); ?>đ</div>
            </div>
        </div>

        <h3 style="margin: 20px 0 15px 0;">Top 10 Khách Hàng</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Số đơn</th>
                    <th>Tổng chi tiêu</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($top_customers)): ?>
                <tr><td colspan="5" style="text-align:center;padding:20px;">Không có dữ liệu</td></tr>
                <?php else: ?>
                    <?php foreach($top_customers as $i => $c): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo $c['hoTen']; ?></td>
                        <td><?php echo $c['email']; ?></td>
                        <td><?php echo number_format($c['soDonHang']); ?></td>
                        <td><?php echo number_format($c['tongChiTieu']); ?>đ</td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="tab-content" id="tab-revenue">
        <h3 style="margin-bottom: 15px;">Doanh Thu Theo Sản Phẩm</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Số lượng bán</th>
                    <th>Doanh thu</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($revenue_by_product)): ?>
                <tr><td colspan="4" style="text-align:center;padding:20px;">Không có dữ liệu</td></tr>
                <?php else: ?>
                    <?php foreach($revenue_by_product as $item): ?>
                    <tr>
                        <td><?php echo $item['tenSanPham']; ?></td>
                        <td><?php echo $item['danhMuc']; ?></td>
                        <td><?php echo number_format($item['soLuongBan']); ?></td>
                        <td><strong><?php echo number_format($item['doanhThu']); ?>đ</strong></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let currentTab = '<?php echo $active_tab; ?>';

// Đổi tab báo cáo
function switchReportTab(tabName) {
    currentTab = tabName;

    document.querySelectorAll('.tab-content').forEach(tab => 
        tab.classList.remove('active')
    );
    document.querySelectorAll('.tab-button').forEach(btn => 
        btn.classList.remove('active')
    );

    document.getElementById('tab-' + tabName).classList.add('active');

    // dùng event toàn cục từ onclick trong HTML
    if (typeof event !== 'undefined') {
        event.target.closest('.tab-button').classList.add('active');
    }
}

// Lọc dữ liệu (giữ nguyên filter & tab)
function applyFilters() {
    const params = new URLSearchParams({
        page: 'bao-cao',
        tab: currentTab,
        start_date: document.getElementById('start-date').value,
        end_date: document.getElementById('end-date').value,
        product: document.getElementById('product-filter').value,
        category: document.getElementById('category-filter').value
    });
    window.location.href = '?' + params.toString();
}

// Export Excel / PDF
function exportReport(type) {
    const params = new URLSearchParams({
        tab: currentTab,
        start_date: document.getElementById('start-date').value,
        end_date: document.getElementById('end-date').value,
        product: document.getElementById('product-filter').value,
        category: document.getElementById('category-filter').value
    });

    const url = (type === 'excel')
        ? 'export_bao_cao_excel.php?'
        : 'export_bao_cao_pdf.php?';

    window.open(url + params.toString(), '_blank');
}

// Giữ tab đang chọn khi load lại trang
document.addEventListener('DOMContentLoaded', function() {
    if (currentTab && currentTab !== 'sales') {
        switchReportTab(currentTab);
    }
});

// ===== Chart Doanh thu theo tháng =====
new Chart(document.getElementById('salesChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($months_labels); ?>,
        datasets: [{
            label: 'Doanh thu',
            data: <?php echo json_encode($months_revenue); ?>,
            backgroundColor: 'rgba(102, 126, 234, 0.8)',
            borderColor: '#667eea',
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return (value / 1000000).toFixed(1) + 'M';
                    }
                }
            }
        }
    }
});

// ===== Chart Số đơn theo tháng =====
new Chart(document.getElementById('ordersChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($months_labels); ?>,
        datasets: [{
            label: 'Số đơn',
            data: <?php echo json_encode($months_orders); ?>,
            borderColor: '#43e97b',
            backgroundColor: 'rgba(67, 233, 123, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>
