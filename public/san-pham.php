<?php
$pageTitle = "Tất cả sản phẩm";
require_once "_header.php";

// Lấy filter
$q  = isset($_GET['q']) ? trim($_GET['q']) : '';
$dm = isset($_GET['dm']) ? trim($_GET['dm']) : '';

$where = "WHERE 1=1";
if ($q !== '') {
    $q_esc = escape($q);
    $where .= " AND (sp.tenSanPham LIKE '%$q_esc%' OR sp.moTa LIKE '%$q_esc%')";
}
if ($dm !== '') {
    $dm_esc = escape($dm);
    $where .= " AND sp.danhMuc = '$dm_esc'";
}

// Lấy danh mục
$danh_muc = fetchAll("
  SELECT DISTINCT danhMuc FROM SanPham WHERE danhMuc IS NOT NULL ORDER BY danhMuc
");

// Phân trang đơn giản
$limit  = 12;
$page   = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$offset = ($page - 1) * $limit;

$countRow = fetchOne("SELECT COUNT(*) AS total FROM SanPham sp $where");
$total    = (int)($countRow['total'] ?? 0);
$totalPages = max(1, ceil($total / $limit));

$san_pham = fetchAll("
  SELECT * FROM SanPham sp
  $where
  ORDER BY sp.sanPhamID DESC
  LIMIT $limit OFFSET $offset
");
?>

<main class="container" style="margin-top:24px;">

  <h2 class="section-title">Tất Cả Sản Phẩm</h2>

  <!-- bộ lọc -->
  <form method="get" style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:16px;align-items:center;">
    <input type="text" name="q" placeholder="Tìm sản phẩm..."
           value="<?php echo htmlspecialchars($q); ?>"
           style="padding:8px 10px;border-radius:999px;border:1px solid #cbd5e1;min-width:220px;">
    <select name="dm" style="padding:8px 10px;border-radius:999px;border:1px solid #cbd5e1;">
      <option value="">-- Tất cả danh mục --</option>
      <?php foreach ($danh_muc as $row): ?>
        <option value="<?php echo htmlspecialchars($row['danhMuc']); ?>"
          <?php if ($dm === $row['danhMuc']) echo 'selected'; ?>>
          <?php echo htmlspecialchars($row['danhMuc']); ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button class="btn-primary" type="submit">Lọc</button>
    <?php if ($q || $dm): ?>
      <a href="san-pham.php" style="margin-left:4px;color:#ef4444;font-size:14px;">Xóa lọc</a>
    <?php endif; ?>
  </form>

  <?php if ($total == 0): ?>
    <p>Không tìm thấy sản phẩm nào.</p>
  <?php else: ?>
  <div class="grid">
    <?php foreach ($san_pham as $sp): ?>
      <article class="card">
        <a href="chi-tiet.php?id=<?php echo $sp['sanPhamID']; ?>">
          <img src="../assets/images/<?php echo htmlspecialchars($sp['hinhAnh'] ?? 'no-image.jpg'); ?>"
               alt="<?php echo htmlspecialchars($sp['tenSanPham']); ?>">
        </a>
        <div class="body">
          <div class="stars">★★★★★</div>
          <div class="name"><?php echo htmlspecialchars($sp['tenSanPham']); ?></div>
          <div class="price"><?php echo number_format($sp['donGia']); ?>₫</div>
          <form method="post" action="gio-hang.php?action=add">
            <input type="hidden" name="id" value="<?php echo $sp['sanPhamID']; ?>">
            <button class="add-btn" type="submit">🛒 Thêm Vào Giỏ Hàng</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <!-- phân trang -->
  <div style="margin-top:20px;display:flex;justify-content:center;gap:6px;">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <a href="?<?php
          $params = $_GET;
          $params['p'] = $i;
          echo http_build_query($params);
        ?>"
        style="padding:6px 10px;border-radius:999px;
               border:1px solid #e2e8f0;
               <?php echo $i == $page ? 'background:#0f172a;color:white;' : 'background:white;color:#0f172a;'; ?>">
        <?php echo $i; ?>
      </a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>

</main>

<?php require "_footer.php"; ?>
