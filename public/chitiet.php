<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header("Location: san-pham.php");
    exit;
}

$sp = fetchOne("SELECT * FROM SanPham WHERE sanPhamID = $id");
if (!$sp) {
    header("Location: san-pham.php");
    exit;
}

$pageTitle = $sp['tenSanPham'] . " – Chi tiết";
require_once "_header.php";
?>

<main class="container" style="margin-top:24px;">
  <div style="display:grid;grid-template-columns:1.1fr 1fr;gap:24px;flex-wrap:wrap;">
    <div>
      <img src="../assets/images/<?php echo htmlspecialchars($sp['hinhAnh'] ?? 'no-image.jpg'); ?>"
           alt="<?php echo htmlspecialchars($sp['tenSanPham']); ?>"
           style="width:100%;border-radius:18px;box-shadow:0 10px 24px #0001;">
    </div>
    <div>
      <h1 style="font-size:28px;margin-bottom:10px;"><?php echo htmlspecialchars($sp['tenSanPham']); ?></h1>
      <p class="price" style="font-size:24px;"><?php echo number_format($sp['donGia']); ?>₫</p>
      <p style="color:#64748b;margin:12px 0 18px;">
        <?php echo nl2br(htmlspecialchars($sp['moTa'] ?? 'Sản phẩm thời trang cao cấp từ Fashion Box.')); ?>
      </p>
      <form method="post" action="gio-hang.php?action=add" style="margin-top:10px;">
        <input type="hidden" name="id" value="<?php echo $sp['sanPhamID']; ?>">
        <label>Số lượng</label>
        <input type="number" name="qty" value="1" min="1"
               style="width:80px;padding:6px 8px;border-radius:8px;border:1px solid #cbd5e1;margin:0 8px 12px 8px;">
        <br>
        <button class="btn-primary" type="submit">🛒 Thêm vào giỏ hàng</button>
      </form>
      <p style="margin-top:16px;color:#64748b;font-size:14px;">
        Danh mục:
        <span class="badge-status"><?php echo htmlspecialchars($sp['danhMuc'] ?? 'Khác'); ?></span>
      </p>
    </div>
  </div>
</main>

<?php require "_footer.php"; ?>
