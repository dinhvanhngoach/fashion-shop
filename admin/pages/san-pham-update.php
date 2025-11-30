<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = (int)($_POST['sanPhamID'] ?? 0);
    $ten       = escape($_POST['tenSanPham'] ?? '');
    $danhMuc   = escape($_POST['danhMuc'] ?? '');
    $gia       = (int)($_POST['donGia'] ?? 0);
    $soLuong   = (int)($_POST['soLuongTon'] ?? 0);
    $moTa      = escape($_POST['moTa'] ?? '');
    $trangThai = ($_POST['trangThai'] ?? '1') == '1' ? 1 : 0;

    if ($id <= 0) {
        die('Thiếu ID sản phẩm');
    }

    if ($trangThai === 0) {
        $soLuong = 0;
    }

    $sql = "
        UPDATE SanPham
        SET tenSanPham = '$ten',
            danhMuc    = '$danhMuc',
            donGia     = $gia,
            soLuongTon = $soLuong,
            moTa       = '$moTa'
        WHERE sanPhamID = $id
    ";

    query($sql);

    header('Location: ../index.php?page=san-pham&msg=update_ok');
    exit;
}

header('Location: ../index.php?page=san-pham');
exit;
