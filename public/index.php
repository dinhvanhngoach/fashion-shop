<?php
$pageTitle = "Fashion Box – Trang chủ";
require_once "_header.php";

// Lấy sản phẩm mới (8 cái gần nhất)
$san_pham_moi = fetchAll("
    SELECT * FROM SanPham
    ORDER BY sanPhamID DESC
    LIMIT 8
");

// Lấy sản phẩm bán chạy (dựa vào ChiTietDonHang)
$san_pham_ban_chay = fetchAll("
    SELECT sp.*, COALESCE(SUM(ct.soLuong),0) AS soBan
    FROM SanPham sp
    LEFT JOIN ChiTietDonHang ct ON sp.sanPhamID = ct.sanPhamID
    GROUP BY sp.sanPhamID
    ORDER BY soBan DESC
    LIMIT 8
");

// Gợi ý (random)
$goi_y = fetchAll("
    SELECT * FROM SanPham
    ORDER BY RAND()
    LIMIT 8
");
?>

<section class="hero">
  <div class="container hero-grid">
    <div>
      <p style="color:#334155;font-weight:700">
        SALE OFF <span style="color:var(--amber-600)">30%</span>
      </p>
      <h1>MERRY<br>CHRISTMAS</h1>
      <button class="btn" onclick="window.location.href='san-pham.php'">Mua Ngay</button>
    </div>
    <img class="banner" alt="banner"
         src="https://images.unsplash.com/photo-1516826957135-700dedea698c?q=80&w=1400&auto=format&fit=crop" />
  </div>
</section>

<main class="container">

  <!-- SẢN PHẨM MỚI -->
  <h2 id="sp" class="section-title">Sản Phẩm Mới</h2>
  <div class="grid">
    <?php foreach ($san_pham_moi as $sp): ?>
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

  <!-- BÁN CHẠY -->
  <h2 class="section-title">Sản Phẩm Bán Chạy</h2>
  <div class="grid">
    <?php foreach ($san_pham_ban_chay as $sp): ?>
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

  <!-- CÓ THỂ BẠN SẼ THÍCH -->
  <h2 class="section-title">Có Thể Bạn Sẽ Thích</h2>
  <div class="grid">
    <?php foreach ($goi_y as $sp): ?>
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

</main>

<?php require "_footer.php"; ?>
