<?php
// Lấy thống kê thực
$stats_query = "
    SELECT 
        (SELECT COALESCE(SUM(tongTien), 0) FROM DonHang 
         WHERE MONTH(ngayDatHang) = MONTH(NOW()) 
         AND YEAR(ngayDatHang) = YEAR(NOW())
         AND trangThai = 'Đã giao') as doanh_thu_thang,
        
        (SELECT COUNT(*) FROM DonHang WHERE trangThai = 'Chờ xử lý') as don_hang_moi,
        
        (SELECT COALESCE(SUM(soLuongTon), 0) FROM SanPham) as san_pham_ton_kho,
        
        (SELECT COUNT(*) FROM KhachHang kh
         INNER JOIN TaiKhoan tk ON kh.taiKhoanID = tk.taiKhoanID
         WHERE MONTH(tk.ngayTao) = MONTH(NOW()) 
         AND YEAR(tk.ngayTao) = YEAR(NOW())) as khach_hang_moi
";
$stats = fetchOne($stats_query);

// Lấy đơn hàng mới nhất
$don_hang_moi = fetchAll("
    SELECT 
        dh.donHangID,
        CONCAT('DH', LPAD(dh.donHangID, 3, '0')) as ma_don,
        kh.hoTen as khach_hang,
        dh.tongTien as tong_tien,
        dh.trangThai as trang_thai
    FROM DonHang dh
    LEFT JOIN KhachHang kh ON dh.khachHangID = kh.khachHangID
    ORDER BY dh.ngayDatHang DESC
    LIMIT 5
");

// Doanh thu tháng hiện tại
$doanh_thu_thang_hien_tai = fetchAll("
    SELECT 
        DATE(ngayDatHang) as ngay,
        COALESCE(SUM(tongTien), 0) as doanhThu
    FROM DonHang
    WHERE MONTH(ngayDatHang) = MONTH(NOW())
    AND YEAR(ngayDatHang) = YEAR(NOW())
    AND trangThai = 'Đã giao'
    GROUP BY DATE(ngayDatHang)
    ORDER BY ngay ASC
");

// Top 5 sản phẩm bán chạy
$top_san_pham = fetchAll("
    SELECT 
        sp.tenSanPham,
        SUM(ct.soLuong) as daBan
    FROM ChiTietDonHang ct
    JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
    JOIN DonHang dh ON ct.donHangID = dh.donHangID
    WHERE dh.trangThai = 'Đã giao'
    GROUP BY sp.sanPhamID
    ORDER BY daBan DESC
    LIMIT 5
");

// Tỷ lệ danh mục
$ty_le_danh_muc = fetchAll("
    SELECT 
        COALESCE(danhMuc, 'Chưa phân loại') as tenDanhMuc,
        COUNT(*) as soLuong
    FROM SanPham
    GROUP BY danhMuc
    ORDER BY soLuong DESC
");

// Format dữ liệu cho Chart.js
$chart_labels = [];
$chart_data = [];
foreach($doanh_thu_thang_hien_tai as $item) {
    $chart_labels[] = date('d/m/Y', strtotime($item['ngay']));
    $chart_data[] = $item['doanhThu'];
}

$top_sp_labels = [];
$top_sp_data = [];
foreach($top_san_pham as $sp) {
    $top_sp_labels[] = mb_substr($sp['tenSanPham'], 0, 20);
    $top_sp_data[] = $sp['daBan'];
}

// Format danh mục với %
$danh_muc_labels = [];
$danh_muc_data = [];
$total_dm = array_sum(array_column($ty_le_danh_muc, 'soLuong'));
foreach($ty_le_danh_muc as $dm) {
    $percentage = $total_dm > 0 ? round(($dm['soLuong'] / $total_dm) * 100, 1) : 0;
    $danh_muc_labels[] = $dm['tenDanhMuc'] . ': ' . $percentage . '%';
    $danh_muc_data[] = $dm['soLuong'];
}
?>

<style>
.dashboard-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    overflow: hidden;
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

.chart-card {
    background: white;
    border-radius: 12px;
    padding: 25px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    transition: all 0.3s;
}

.chart-card:hover {
    box-shadow: 0 4px 20px rgba(0,0,0,0.12);
    transform: translateY(-2px);
}

.chart-card h4 {
    margin: 0 0 20px 0;
    color: #2c3e50;
    font-size: 16px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}

.chart-card h4 i {
    color: #667eea;
    font-size: 18px;
}
</style>

<div class="dashboard-container">
    <!-- Tab Navigation -->
    <div class="tab-navigation">
        <button class="tab-button active" onclick="switchDashboardTab('overview')">
            <i class="fas fa-chart-line"></i> Tổng quan
        </button>
        <button class="tab-button" onclick="switchDashboardTab('charts')">
            <i class="fas fa-chart-bar"></i> Biểu đồ
        </button>
        <button class="tab-button" onclick="switchDashboardTab('orders')">
            <i class="fas fa-shopping-cart"></i> Đơn hàng
        </button>
    </div>

    <!-- Tab 1: Tổng quan -->
    <div class="tab-content active" id="tab-overview">
        <!-- Stat Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <p class="stat-title">Doanh thu tháng này</p>
                        <h2 class="stat-value"><?php echo number_format($stats['doanh_thu_thang']); ?>đ</h2>
                        <p class="stat-change"><i class="fas fa-arrow-up"></i> Tháng hiện tại</p>
                    </div>
                    <div class="stat-icon blue">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <p class="stat-title">Đơn hàng mới</p>
                        <h2 class="stat-value"><?php echo $stats['don_hang_moi']; ?></h2>
                        <p class="stat-change"><i class="fas fa-clock"></i> Chờ xử lý</p>
                    </div>
                    <div class="stat-icon green">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <p class="stat-title">Sản phẩm tồn kho</p>
                        <h2 class="stat-value"><?php echo number_format($stats['san_pham_ton_kho']); ?></h2>
                        <p class="stat-change"><i class="fas fa-box"></i> Trong kho</p>
                    </div>
                    <div class="stat-icon orange">
                        <i class="fas fa-warehouse"></i>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <p class="stat-title">Khách hàng mới</p>
                        <h2 class="stat-value"><?php echo $stats['khach_hang_moi']; ?></h2>
                        <p class="stat-change"><i class="fas fa-user-plus"></i> Tháng này</p>
                    </div>
                    <div class="stat-icon purple">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Line Chart -->
        <div style="margin-top: 20px;">
            <div class="chart-card">
                <h4><i class="fas fa-chart-line"></i> Doanh thu tháng <?php echo date('m/Y'); ?></h4>
                <canvas id="revenueChart" height="80"></canvas>
            </div>
        </div>
    </div>

    <!-- Tab 2: Biểu đồ -->
    <div class="tab-content" id="tab-charts">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
            <div class="chart-card">
                <h4><i class="fas fa-chart-bar"></i> Top 5 sản phẩm bán chạy</h4>
                <canvas id="topProductsChart" height="100"></canvas>
            </div>

            <div class="chart-card">
                <h4><i class="fas fa-chart-pie"></i> Tỷ lệ danh mục</h4>
                <canvas id="categoryChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <!-- Tab 3: Đơn hàng -->
    <div class="tab-content" id="tab-orders">
        <div class="card" style="box-shadow: none;">
            <div class="card-header">
                <h3 class="card-title">Đơn hàng mới nhất</h3>
                <a href="?page=don-hang" class="btn btn-primary">Xem tất cả</a>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($don_hang_moi)): ?>
                            <tr><td colspan="5" class="text-center">Chưa có đơn hàng nào</td></tr>
                        <?php else: ?>
                            <?php foreach($don_hang_moi as $dh): ?>
                            <tr>
                                <td><strong><?php echo $dh['ma_don']; ?></strong></td>
                                <td><?php echo $dh['khach_hang'] ?? 'Khách lẻ'; ?></td>
                                <td><strong><?php echo number_format($dh['tong_tien']); ?>đ</strong></td>
                                <td>
                                    <?php 
                                    $badge_class = 'badge-warning';
                                    if($dh['trang_thai'] == 'Đang giao') $badge_class = 'badge-info';
                                    if($dh['trang_thai'] == 'Đã giao') $badge_class = 'badge-success';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $dh['trang_thai']; ?></span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="alert('Chi tiết đơn <?php echo $dh['ma_don']; ?>')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function switchDashboardTab(tabName) {
    document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
    document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
    document.getElementById('tab-' + tabName).classList.add('active');
    event.target.closest('.tab-button').classList.add('active');
}

// Line Chart
new Chart(document.getElementById('revenueChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($chart_labels); ?>,
        datasets: [{
            label: 'Doanh thu (VNĐ)',
            data: <?php echo json_encode($chart_data); ?>,
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: '#667eea',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                callbacks: {
                    label: function(context) {
                        return 'Doanh thu: ' + context.parsed.y.toLocaleString() + 'đ';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return (value / 1000000).toFixed(1) + 'M';
                    }
                },
                grid: { color: 'rgba(0, 0, 0, 0.05)' }
            },
            x: { grid: { display: false } }
        }
    }
});

// Bar Chart
new Chart(document.getElementById('topProductsChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($top_sp_labels); ?>,
        datasets: [{
            label: 'Đã bán',
            data: <?php echo json_encode($top_sp_data); ?>,
            backgroundColor: [
                'rgba(102, 126, 234, 0.8)',
                'rgba(118, 75, 162, 0.8)',
                'rgba(237, 100, 166, 0.8)',
                'rgba(255, 154, 158, 0.8)',
                'rgba(250, 208, 196, 0.8)'
            ],
            borderColor: [
                '#667eea',
                '#764ba2',
                '#ed64a6',
                '#ff9a9e',
                '#fad0c4'
            ],
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        plugins: { 
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12
            }
        },
        scales: { 
            y: { 
                beginAtZero: true,
                grid: { color: 'rgba(0, 0, 0, 0.05)' }
            },
            x: { grid: { display: false } }
        }
    }
});

// Donut Chart - % đã được tính trong PHP
new Chart(document.getElementById('categoryChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($danh_muc_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($danh_muc_data); ?>,
            backgroundColor: [
                '#667eea',
                '#764ba2',
                '#f093fb',
                '#4facfe',
                '#43e97b',
                '#fa709a',
                '#fee140',
                '#30cfd0'
            ],
            borderWidth: 3,
            borderColor: '#fff',
            hoverOffset: 10
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: { 
                    padding: 15,
                    font: { size: 12 },
                    usePointStyle: true,
                    pointStyle: 'circle'
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                callbacks: {
                    label: function(context) {
                        return context.label;
                    }
                }
            }
        }
    }
});
</script>
