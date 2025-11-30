<?php
$pageTitle = "Giỏ hàng";
require_once "_header.php";

// Khởi tạo giỏ nếu chưa có
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// XỬ LÝ ACTION
$action = $_GET['action'] ?? 'view';

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = (int)($_POST['id'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 1);
    if ($id > 0 && $qty > 0) {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id] += $qty;
        } else {
            $_SESSION['cart'][$id] = $qty;
        }
    }
    header("Location: gio-hang.php");
    exit;
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['qty'] as $id => $q) {
        $id = (int)$id;
        $q  = (int)$q;
        if ($q <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = $q;
        }
    }
    header("Location: gio-hang.php");
    exit;
}

if ($action === 'remove') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0 && isset($_SESSION['cart'][$id])) {
        unset($_SESSION['cart'][$id]);
    }
    header("Location: gio-hang.php");
    exit;
}

$successMsg = '';
$errorMsg   = '';

// XỬ LÝ ĐẶT HÀNG
if ($action === 'checkout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['cart'])) {
        $errorMsg = "Giỏ hàng đang trống, không thể đặt.";
    } else {
        $hoTen  = trim($_POST['hoTen'] ?? '');
        $sdt    = trim($_POST['soDienThoai'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $diaChi = trim($_POST['diaChi'] ?? '');

        if ($hoTen === '' || $sdt === '' || $diaChi === '') {
            $errorMsg = "Vui lòng nhập đầy đủ Họ tên, SĐT và Địa chỉ.";
        } else {
            // Tạo khách hàng (khách lẻ)
            $sqlKH = sprintf(
                "INSERT INTO KhachHang(hoTen, soDienThoai, email, diaChi) 
                 VALUES('%s','%s','%s','%s')",
                escape($hoTen), escape($sdt), escape($email), escape($diaChi)
            );
            query($sqlKH);
            $khachHangID = $conn->insert_id;

            // Tính tổng tiền
            $ids = array_keys($_SESSION['cart']);
            $idList = implode(',', array_map('intval', $ids));
            $sanPhamTrongGio = fetchAll("SELECT sanPhamID, donGia FROM SanPham WHERE sanPhamID IN ($idList)");
            $donGiaMap = [];
            foreach ($sanPhamTrongGio as $row) {
                $donGiaMap[$row['sanPhamID']] = (int)$row['donGia'];
            }
            $tongTien = 0;
            foreach ($_SESSION['cart'] as $spId => $q) {
                $donGia = $donGiaMap[$spId] ?? 0;
                $tongTien += $donGia * $q;
            }

            // Tạo đơn hàng
            $sqlDH = sprintf(
                "INSERT INTO DonHang(khachHangID, tongTien, ngayDatHang, trangThai)
                 VALUES(%d, %d, NOW(), 'Chờ xử lý')",
                 $khachHangID, $tongTien
            );
            query($sqlDH);
            $donHangID = $conn->insert_id;

            // Chi tiết đơn hàng
            foreach ($_SESSION['cart'] as $spId => $q) {
                $donGia = $donGiaMap[$spId] ?? 0;
                $sqlCT = sprintf(
                    "INSERT INTO ChiTietDonHang(donHangID, sanPhamID, soLuong, donGia)
                     VALUES(%d,%d,%d,%d)",
                     $donHangID, $spId, $q, $donGia
                );
                query($sqlCT);
            }

            // Clear cart
            $_SESSION['cart'] = [];
            $maDon = 'DH' . str_pad($donHangID, 3, '0', STR_PAD_LEFT);
            $successMsg = "Đặt hàng thành công! Mã đơn của bạn là <strong>$maDon</strong>.";
        }
    }
}

// LẤY DỮ LIỆU ĐỂ HIỂN THỊ GIỎ
$cartItems = [];
$tongTien  = 0;

if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $idList = implode(',', array_map('intval', $ids));
    $rows = fetchAll("SELECT sanPhamID, tenSanPham, donGia, hinhAnh FROM SanPham WHERE sanPhamID IN ($idList)");
    foreach ($rows as $r) {
        $id  = $r['sanPhamID'];
        $qty = $_SESSION['cart'][$id];
        $thanhTien = $qty * $r['donGia'];
        $tongTien += $thanhTien;
        $cartItems[] = [
            'id'        => $id,
            'ten'       => $r['tenSanPham'],
            'donGia'    => $r['donGia'],
            'qty'       => $qty,
            'thanhTien' => $thanhTien,
            'hinhAnh'   => $r['hinhAnh'] ?? 'no-image.jpg'
        ];
    }
}
?>

<main class="container" style="margin-top:24px;">
  <h2 class="section-title">Giỏ Hàng</h2>

  <?php if ($successMsg): ?>
    <div class="alert-success"><?php echo $successMsg; ?></div>
  <?php elseif ($errorMsg): ?>
    <div class="alert-error"><?php echo $errorMsg; ?></div>
  <?php endif; ?>

  <?php if (empty($cartItems)): ?>
    <p>Giỏ hàng của bạn đang trống. <a href="san-pham.php">Tiếp tục mua sắm</a>.</p>
  <?php else: ?>
    <form method="post" action="gio-hang.php?action=update">
      <table class="table-cart">
        <thead>
          <tr>
            <th>Sản phẩm</th>
            <th>Đơn giá</th>
            <th>Số lượng</th>
            <th>Thành tiền</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($cartItems as $item): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <img src="../assets/images/<?php echo htmlspecialchars($item['hinhAnh']); ?>"
                       alt="<?php echo htmlspecialchars($item['ten']); ?>"
                       style="width:60px;height:60px;object-fit:cover;border-radius:12px;">
                  <div>
                    <strong><?php echo htmlspecialchars($item['ten']); ?></strong>
                  </div>
                </div>
              </td>
              <td><?php echo number_format($item['donGia']); ?>₫</td>
              <td>
                <input type="number" name="qty[<?php echo $item['id']; ?>]"
                       value="<?php echo $item['qty']; ?>" min="0"
                       style="width:70px;padding:4px 6px;border-radius:8px;border:1px solid #cbd5e1;">
              </td>
              <td><?php echo number_format($item['thanhTien']); ?>₫</td>
              <td>
                <a href="gio-hang.php?action=remove&id=<?php echo $item['id']; ?>"
                   style="color:#ef4444;">Xóa</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div style="margin-top:12px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <div><strong>Tổng tiền:</strong>
          <span style="font-size:20px;color:#b45309;"><?php echo number_format($tongTien); ?>₫</span>
        </div>
        <div style="display:flex;gap:8px;">
          <button type="submit" class="btn-primary">Cập nhật giỏ hàng</button>
          <a href="san-pham.php" class="btn" style="text-decoration:none;">Tiếp tục mua</a>
        </div>
      </div>
    </form>

    <!-- FORM ĐẶT HÀNG -->
    <h3 style="margin-top:32px;margin-bottom:8px;">Thông tin đặt hàng</h3>
    <form class="form-checkout" method="post" action="gio-hang.php?action=checkout">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div>
          <label>Họ tên *</label>
          <input type="text" name="hoTen" required>
        </div>
        <div>
          <label>Số điện thoại *</label>
          <input type="text" name="soDienThoai" required>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div>
          <label>Email</label>
          <input type="email" name="email">
        </div>
        <div>
          <label>Địa chỉ nhận hàng *</label>
          <input type="text" name="diaChi" required>
        </div>
      </div>
      <button type="submit" class="btn-primary">Đặt hàng</button>
    </form>
  <?php endif; ?>

</main>

<?php require "_footer.php"; ?>
