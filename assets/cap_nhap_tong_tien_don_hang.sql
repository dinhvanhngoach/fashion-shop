-- Cập nhật tổng tiền cho mỗi đơn hàng vì khi import bị lỗi nên cần update lại
UPDATE DonHang dh
SET tongTien = (
    SELECT COALESCE(SUM(ct.soLuong * ct.donGia), 0)
    FROM ChiTietDonHang ct
    WHERE ct.donHangID = dh.donHangID
);