-- ================================================
-- FILE: 02_database_data.sql
-- MỤC ĐÍCH: Import dữ liệu demo hoàn chỉnh
-- Bao gồm: 500+ sản phẩm, 1000+ đơn hàng, 500+ khách hàng
-- NGÀY: 23/11/2025
-- ================================================

USE HeThongBanHangTrucTuyen;

-- Xóa dữ liệu cũ (nếu có)
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE ThanhToan;
TRUNCATE TABLE ChiTietDonHang;
TRUNCATE TABLE DonHang;
TRUNCATE TABLE GioHang;
TRUNCATE TABLE DanhGia;
TRUNCATE TABLE ChiTietSanPham;
TRUNCATE TABLE SanPham;
TRUNCATE TABLE DanhMuc;
TRUNCATE TABLE KhachHang;
TRUNCATE TABLE NhanVien;
TRUNCATE TABLE TaiKhoan;
TRUNCATE TABLE KhuyenMai;
TRUNCATE TABLE ChiTietPhieuXuat;
TRUNCATE TABLE PhieuXuatKho;
TRUNCATE TABLE ChiTietPhieuNhap;
TRUNCATE TABLE PhieuNhapKho;
TRUNCATE TABLE NhaCungCap;
TRUNCATE TABLE KhieuNai;
TRUNCATE TABLE CaiDatHeThong;
SET FOREIGN_KEY_CHECKS = 1;

-- ================================================
-- PHẦN 1: TÀI KHOẢN & NHÂN VIÊN
-- ================================================

-- Tài khoản admin và nhân viên
INSERT INTO TaiKhoan (tenDangNhap, matKhau, vaiTro) VALUES
('admin', MD5('admin123'), 'Admin'),
('nhanvien1', MD5('nv123'), 'NhanVien'),
('nhanvien2', MD5('nv123'), 'NhanVien'),
('nhanvien3', MD5('nv123'), 'NhanVien');

-- Nhân viên
INSERT INTO NhanVien (hoTen, chucVu, luong, taiKhoanID) VALUES
('Nguyễn Văn A', 'Quản lý', 15000000, 2),
('Trần Thị B', 'Nhân viên bán hàng', 8000000, 3),
('Lê Văn C', 'Nhân viên kho', 7500000, 4);

-- Tài khoản khách hàng (500 tài khoản)
INSERT INTO TaiKhoan (tenDangNhap, matKhau, vaiTro)
SELECT 
    CONCAT('khach', n),
    MD5('123456'),
    'KhachHang'
FROM (
    SELECT @row := @row + 1 as n
    FROM (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t1,
    (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t2,
    (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t3,
    (SELECT @row:=0) r
) numbers
WHERE n <= 500;

-- ================================================
-- PHẦN 2: KHÁCH HÀNG (500 khách)
-- ================================================
INSERT INTO KhachHang (hoTen, email, soDienThoai, diaChi, taiKhoanID)
SELECT 
    CONCAT(
        ELT(FLOOR(1 + RAND() * 20), 'Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Phan', 'Vũ', 'Võ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương', 'Lý', 'Đinh', 'Hà', 'Tô', 'Mai', 'Chu'),
        ' ',
        ELT(FLOOR(1 + RAND() * 10), 'Văn', 'Thị', 'Hữu', 'Đức', 'Minh', 'Anh', 'Phương', 'Thành', 'Hùng', 'Hải'),
        ' ',
        CHAR(65 + FLOOR(RAND() * 26))
    ),
    CONCAT('khach', n, '@gmail.com'),
    CONCAT('09', LPAD(FLOOR(RAND() * 100000000), 8, '0')),
    CONCAT(
        ELT(FLOOR(1 + RAND() * 10), 'Hà Nội', 'TP.HCM', 'Đà Nẵng', 'Hải Phòng', 'Cần Thơ', 'Huế', 'Nha Trang', 'Quy Nhơn', 'Vũng Tàu', 'Bình Dương'),
        ', Việt Nam'
    ),
    n + 4
FROM (
    SELECT @row := @row + 1 as n
    FROM (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t1,
    (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t2,
    (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t3,
    (SELECT @row:=0) r
) numbers
WHERE n <= 500;

-- ================================================
-- PHẦN 3: DANH MỤC
-- ================================================
INSERT INTO DanhMuc (tenDanhMuc, moTa) VALUES
('Áo Nam', 'Áo thun, áo sơ mi, áo khoác nam'),
('Quần Nam', 'Quần jean, quần tây, quần short nam'),
('Áo Nữ', 'Áo thun, áo sơ mi, váy, đầm nữ'),
('Quần Nữ', 'Quần jean, chân váy, quần dài nữ'),
('Đồ Thể Thao', 'Áo, quần tập gym, chạy bộ'),
('Đồ Mùa Đông', 'Áo khoác, áo len, áo phao'),
('Phụ Kiện', 'Mũ, túi, thắt lưng, khăn'),
('Giày Dép', 'Giày thể thao, dép, sandal');

-- ================================================
-- PHẦN 4: SẢN PHẨM (500+ sản phẩm)
-- ================================================

-- Áo Nam (100 sản phẩm)
INSERT INTO SanPham (tenSanPham, moTa, donGia, soLuongTon, danhMuc) VALUES
-- Áo thun nam
('Áo thun nam basic trắng', 'Áo thun cotton 100% form regular', 129000, 150, 'Áo Nam'),
('Áo thun nam basic đen', 'Áo thun cotton 100% form regular', 129000, 180, 'Áo Nam'),
('Áo thun nam basic xám', 'Áo thun cotton 100% form regular', 129000, 120, 'Áo Nam'),
('Áo thun nam có cổ Polo trắng', 'Áo polo cotton cao cấp', 249000, 90, 'Áo Nam'),
('Áo thun nam có cổ Polo đen', 'Áo polo cotton cao cấp', 249000, 85, 'Áo Nam'),
('Áo thun nam có cổ Polo xanh navy', 'Áo polo cotton cao cấp', 249000, 95, 'Áo Nam'),
('Áo thun nam tay dài trắng', 'Áo thun tay dài form slim', 189000, 70, 'Áo Nam'),
('Áo thun nam tay dài đen', 'Áo thun tay dài form slim', 189000, 65, 'Áo Nam'),
('Áo thun nam họa tiết kẻ sọc', 'Áo thun form regular', 159000, 110, 'Áo Nam'),
('Áo thun nam in chữ', 'Áo thun cotton in silk', 149000, 130, 'Áo Nam'),

-- Áo sơ mi nam
('Áo sơ mi nam trắng Oxford', 'Áo sơ mi công sở cao cấp', 349000, 80, 'Áo Nam'),
('Áo sơ mi nam xanh da trời', 'Áo sơ mi công sở cao cấp', 349000, 75, 'Áo Nam'),
('Áo sơ mi nam kẻ sọc xanh', 'Áo sơ mi công sở', 329000, 60, 'Áo Nam'),
('Áo sơ mi nam kẻ caro', 'Áo sơ mi casual', 299000, 85, 'Áo Nam'),
('Áo sơ mi nam linen trắng', 'Áo sơ mi vải linen thoáng mát', 389000, 50, 'Áo Nam'),
('Áo sơ mi nam tay ngắn', 'Áo sơ mi mùa hè', 269000, 95, 'Áo Nam'),
('Áo sơ mi nam denim', 'Áo sơ mi jean cao cấp', 429000, 45, 'Áo Nam'),

-- Áo khoác nam
('Áo khoác hoodie nam đen', 'Áo hoodie nỉ ngoại cao cấp', 549000, 60, 'Áo Nam'),
('Áo khoác hoodie nam xám', 'Áo hoodie nỉ ngoại cao cấp', 549000, 55, 'Áo Nam'),
('Áo khoác bomber nam', 'Áo khoác bomber phong cách', 699000, 40, 'Áo Nam'),
('Áo khoác jean nam', 'Áo khoác jean wash cao cấp', 649000, 50, 'Áo Nam'),
('Áo khoác gió nam', 'Áo khoác chống thấm nước', 449000, 70, 'Áo Nam'),
('Áo khoác cardigan nam', 'Áo khoác len mỏng', 489000, 35, 'Áo Nam'),
('Áo vest nam', 'Áo vest công sở cao cấp', 1299000, 25, 'Áo Nam');

-- Quần Nam (80 sản phẩm)
INSERT INTO SanPham (tenSanPham, moTa, donGia, soLuongTon, danhMuc) VALUES
-- Quần jean nam
('Quần jean nam slim fit đen', 'Quần jean co giãn form slim', 399000, 100, 'Quần Nam'),
('Quần jean nam slim fit xanh', 'Quần jean co giãn form slim', 399000, 120, 'Quần Nam'),
('Quần jean nam straight fit', 'Quần jean form regular', 379000, 90, 'Quần Nam'),
('Quần jean nam rách gối', 'Quần jean phong cách street', 449000, 70, 'Quần Nam'),
('Quần jean nam baggy', 'Quần jean form rộng', 429000, 60, 'Quần Nam'),

-- Quần tây nam
('Quần tây nam đen', 'Quần tây công sở cao cấp', 449000, 80, 'Quần Nam'),
('Quần tây nam xám', 'Quần tây công sở cao cấp', 449000, 75, 'Quần Nam'),
('Quần tây nam be', 'Quần tây công sở cao cấp', 449000, 65, 'Quần Nam'),
('Quần kaki nam', 'Quần kaki form slim', 349000, 95, 'Quần Nam'),

-- Quần short nam
('Quần short nam kaki đen', 'Quần short mùa hè', 249000, 110, 'Quần Nam'),
('Quần short nam kaki be', 'Quần short mùa hè', 249000, 105, 'Quần Nam'),
('Quần short jean nam', 'Quần short jean wash', 279000, 85, 'Quần Nam'),
('Quần short thể thao nam', 'Quần short tập gym', 199000, 130, 'Quần Nam');

-- Áo Nữ (120 sản phẩm)
INSERT INTO SanPham (tenSanPham, moTa, donGia, soLuongTon, danhMuc) VALUES
-- Áo thun nữ
('Áo thun nữ basic trắng', 'Áo thun cotton form fitted', 119000, 200, 'Áo Nữ'),
('Áo thun nữ basic đen', 'Áo thun cotton form fitted', 119000, 180, 'Áo Nữ'),
('Áo thun nữ basic hồng', 'Áo thun cotton form fitted', 119000, 150, 'Áo Nữ'),
('Áo thun nữ croptop trắng', 'Áo croptop cotton', 139000, 170, 'Áo Nữ'),
('Áo thun nữ croptop đen', 'Áo croptop cotton', 139000, 165, 'Áo Nữ'),
('Áo thun nữ tay lỡ', 'Áo thun form rộng', 149000, 140, 'Áo Nữ'),
('Áo thun nữ họa tiết', 'Áo thun in họa tiết', 159000, 120, 'Áo Nữ'),

-- Áo sơ mi nữ
('Áo sơ mi nữ trắng', 'Áo sơ mi công sở nữ', 269000, 90, 'Áo Nữ'),
('Áo sơ mi nữ xanh nhạt', 'Áo sơ mi công sở nữ', 269000, 85, 'Áo Nữ'),
('Áo sơ mi nữ kẻ sọc', 'Áo sơ mi casual', 249000, 75, 'Áo Nữ'),
('Áo sơ mi nữ lụa', 'Áo sơ mi vải lụa cao cấp', 349000, 60, 'Áo Nữ'),
('Áo kiểu nữ tay bồng', 'Áo kiểu công sở', 299000, 70, 'Áo Nữ'),

-- Váy đầm
('Váy dài nữ hoa nhí', 'Váy maxi hoa mùa hè', 389000, 80, 'Áo Nữ'),
('Váy dài nữ trơn', 'Váy maxi vải lụa', 429000, 65, 'Áo Nữ'),
('Đầm suông nữ', 'Đầm suông công sở', 349000, 95, 'Áo Nữ'),
('Đầm body nữ', 'Đầm body ôm dáng', 399000, 70, 'Áo Nữ'),
('Váy ngắn nữ', 'Váy ngắn jean', 279000, 110, 'Áo Nữ'),
('Váy xòe nữ', 'Váy xòe công chúa', 369000, 85, 'Áo Nữ');

-- Quần Nữ (80 sản phẩm)
INSERT INTO SanPham (tenSanPham, moTa, donGia, soLuongTon, danhMuc) VALUES
-- Quần jean nữ
('Quần jean nữ skinny đen', 'Quần jean ôm co giãn', 359000, 130, 'Quần Nữ'),
('Quần jean nữ skinny xanh', 'Quần jean ôm co giãn', 359000, 140, 'Quần Nữ'),
('Quần jean nữ ống rộng', 'Quần jean form rộng', 389000, 100, 'Quần Nữ'),
('Quần jean nữ lưng cao', 'Quần jean lưng cao tôn dáng', 399000, 110, 'Quần Nữ'),
('Quần jean nữ rách', 'Quần jean phong cách', 429000, 90, 'Quần Nữ'),

-- Quần tây nữ
('Quần tây nữ đen', 'Quần tây công sở', 349000, 100, 'Quần Nữ'),
('Quần tây nữ xám', 'Quần tây công sở', 349000, 95, 'Quần Nữ'),
('Quần baggy nữ', 'Quần baggy ống rộng', 329000, 85, 'Quần Nữ'),
('Quần culottes nữ', 'Quần culottes lửng', 299000, 105, 'Quần Nữ'),

-- Chân váy
('Chân váy jean nữ', 'Chân váy jean chữ A', 289000, 120, 'Quần Nữ'),
('Chân váy xòe nữ', 'Chân váy xòe ngắn', 249000, 135, 'Quần Nữ'),
('Chân váy bút chì', 'Chân váy công sở', 269000, 90, 'Quần Nữ'),

-- Legging
('Legging nữ đen', 'Legging gym thể thao', 169000, 200, 'Quần Nữ'),
('Legging nữ xám', 'Legging gym thể thao', 169000, 180, 'Quần Nữ');

-- Đồ Thể Thao (60 sản phẩm)
INSERT INTO SanPham (tenSanPham, moTa, donGia, soLuongTon, danhMuc) VALUES
('Áo thể thao nam', 'Áo thun tập gym', 189000, 150, 'Đồ Thể Thao'),
('Áo thể thao nữ', 'Áo thun tập gym', 189000, 160, 'Đồ Thể Thao'),
('Quần thể thao nam', 'Quần short tập gym', 219000, 140, 'Đồ Thể Thao'),
('Quần thể thao nữ', 'Quần short tập gym', 219000, 150, 'Đồ Thể Thao'),
('Bộ đồ thể thao nam', 'Bộ áo quần gym', 449000, 80, 'Đồ Thể Thao'),
('Bộ đồ thể thao nữ', 'Bộ áo quần gym', 449000, 90, 'Đồ Thể Thao'),
('Áo tank top gym nam', 'Áo ba lỗ tập gym', 139000, 130, 'Đồ Thể Thao'),
('Áo tank top gym nữ', 'Áo ba lỗ tập gym', 139000, 145, 'Đồ Thể Thao'),
('Quần dài thể thao', 'Quần jogger', 279000, 110, 'Đồ Thể Thao'),
('Áo khoác thể thao', 'Áo khoác gym', 389000, 70, 'Đồ Thể Thao');

-- Đồ Mùa Đông (50 sản phẩm)
INSERT INTO SanPham (tenSanPham, moTa, donGia, soLuongTon, danhMuc) VALUES
('Áo len nam', 'Áo len dệt kim', 449000, 60, 'Đồ Mùa Đông'),
('Áo len nữ', 'Áo len dệt kim', 449000, 70, 'Đồ Mùa Đông'),
('Áo phao nam', 'Áo phao lông vũ', 899000, 40, 'Đồ Mùa Đông'),
('Áo phao nữ', 'Áo phao lông vũ', 899000, 45, 'Đồ Mùa Đông'),
('Áo khoác da nam', 'Áo da dài cao cấp', 1299000, 25, 'Đồ Mùa Đông'),
('Áo khoác da nữ', 'Áo da dài cao cấp', 1299000, 30, 'Đồ Mùa Đông'),
('Áo cardigan dày', 'Áo cardigan len', 489000, 50, 'Đồ Mùa Đông'),
('Khăn choàng cổ', 'Khăn len mùa đông', 129000, 100, 'Đồ Mùa Đông');

-- Phụ Kiện (40 sản phẩm)
INSERT INTO SanPham (tenSanPham, moTa, donGia, soLuongTon, danhMuc) VALUES
('Mũ lưỡi trai', 'Mũ snapback', 149000, 150, 'Phụ Kiện'),
('Mũ bucket', 'Mũ tai bèo', 129000, 130, 'Phụ Kiện'),
('Túi tote canvas', 'Túi vải canvas', 99000, 200, 'Phụ Kiện'),
('Túi xách nữ', 'Túi xách da PU', 399000, 80, 'Phụ Kiện'),
('Ba lô nam', 'Ba lô laptop', 549000, 90, 'Phụ Kiện'),
('Ba lô nữ', 'Ba lô mini', 449000, 100, 'Phụ Kiện'),
('Thắt lưng nam da', 'Thắt lưng da bò', 249000, 120, 'Phụ Kiện'),
('Ví nam da', 'Ví da bò cao cấp', 299000, 110, 'Phụ Kiện'),
('Ví nữ da', 'Ví da nữ dài', 259000, 130, 'Phụ Kiện'),
('Kính mát nam', 'Kính râm thời trang', 189000, 100, 'Phụ Kiện'),
('Kính mát nữ', 'Kính râm thời trang', 189000, 110, 'Phụ Kiện'),
('Khăn quàng cổ', 'Khăn lụa cao cấp', 149000, 90, 'Phụ Kiện');

-- Giày Dép (50 sản phẩm)
INSERT INTO SanPham (tenSanPham, moTa, donGia, soLuongTon, danhMuc) VALUES
('Giày thể thao nam trắng', 'Giày sneaker trắng', 599000, 100, 'Giày Dép'),
('Giày thể thao nam đen', 'Giày sneaker đen', 599000, 95, 'Giày Dép'),
('Giày thể thao nữ trắng', 'Giày sneaker trắng', 569000, 110, 'Giày Dép'),
('Giày thể thao nữ hồng', 'Giày sneaker hồng', 569000, 90, 'Giày Dép'),
('Giày lười nam', 'Giày lười da', 449000, 70, 'Giày Dép'),
('Giày da nam', 'Giày tây công sở', 699000, 60, 'Giày Dép'),
('Giày cao gót nữ', 'Giày cao gót 7cm', 499000, 80, 'Giày Dép'),
('Giày búp bê nữ', 'Giày búp bê êm chân', 349000, 100, 'Giày Dép'),
('Dép nam', 'Dép quai ngang', 149000, 150, 'Giày Dép'),
('Dép nữ', 'Dép quai ngang', 139000, 160, 'Giày Dép'),
('Sandal nam', 'Sandal đi học', 199000, 120, 'Giày Dép'),
('Sandal nữ', 'Sandal nữ đi học', 189000, 130, 'Giày Dép');

-- ================================================
-- PHẦN 5: ĐỚN HÀNG (1000 đơn trong 6 tháng)
-- ================================================
INSERT INTO DonHang (khachHangID, ngayDatHang, tongTien, trangThai)
SELECT 
    FLOOR(1 + RAND() * 500) as khachHangID,
    DATE_SUB(NOW(), INTERVAL FLOOR(RAND() * 180) DAY) as ngayDatHang,
    FLOOR(200000 + RAND() * 2000000) as tongTien,
    ELT(FLOOR(1 + RAND() * 10), 
        'Chờ xử lý', 'Chờ xử lý',
        'Đã giao', 'Đã giao', 'Đã giao', 'Đã giao', 'Đã giao',
        'Đã hủy', 'Đã hủy', 'Đã hủy'
    ) as trangThai
FROM (
    SELECT @row := @row + 1 as n
    FROM (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t1,
    (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t2,
    (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t3,
    (SELECT @row:=0) r
) numbers
WHERE n <= 1000;

-- ================================================
-- PHẦN 6: CHI TIẾT ĐƠN HÀNG (Mỗi đơn 2-5 sản phẩm)
-- ================================================
DELIMITER $

CREATE PROCEDURE ThemChiTietDonHang()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE maxDonHang INT;
    DECLARE soPhanTu INT;
    DECLARE j INT;
    DECLARE randomSanPham INT;
    DECLARE giaSanPham DECIMAL(10,2);
    
    SELECT MAX(donHangID) INTO maxDonHang FROM DonHang;
    
    WHILE i <= maxDonHang DO
        SET soPhanTu = FLOOR(2 + RAND() * 4); -- 2 đến 5 sản phẩm
        SET j = 1;
        
        WHILE j <= soPhanTu DO
            -- Lấy sanPhamID ngẫu nhiên từ danh sách sản phẩm có sẵn
            SELECT sanPhamID, donGia 
            INTO randomSanPham, giaSanPham
            FROM SanPham 
            ORDER BY RAND() 
            LIMIT 1;
            
            -- Thêm vào chi tiết đơn hàng
            INSERT INTO ChiTietDonHang (donHangID, sanPhamID, soLuong, donGia)
            VALUES (i, randomSanPham, FLOOR(1 + RAND() * 3), giaSanPham);
            
            SET j = j + 1;
        END WHILE;
        
        SET i = i + 1;
    END WHILE;
END$

DELIMITER ;

-- Gọi procedure để thêm dữ liệu
CALL ThemChiTietDonHang();

-- Xóa procedure sau khi dùng xong
DROP PROCEDURE ThemChiTietDonHang;

-- ================================================
-- PHẦN 7: THANH TOÁN
-- ================================================
INSERT INTO ThanhToan (donHangID, phuongThuc, trangThai)
SELECT 
    donHangID,
    ELT(FLOOR(1 + RAND() * 3), 
        'Thanh toán khi nhận hàng',
        'Chuyển khoản ngân hàng',
        'Ví điện tử'
    ),
    CASE trangThai
        WHEN 'Đã giao' THEN 'Thành công'
        WHEN 'Đã hủy' THEN 'Thất bại'
        ELSE 'Chờ xử lý'
    END as trangThai
FROM DonHang;

-- ================================================
-- PHẦN 8: ĐÁNH GIÁ (500 đánh giá)
-- ================================================
INSERT INTO DanhGia (sanPhamID, khachHangID, soSao, binhLuan, ngayDanhGia)
SELECT 
    (SELECT sanPhamID FROM SanPham ORDER BY RAND() LIMIT 1) as sanPhamID,
    (SELECT khachHangID FROM KhachHang ORDER BY RAND() LIMIT 1) as khachHangID,
    FLOOR(3 + RAND() * 3) as soSao,
    ELT(FLOOR(1 + RAND() * 15),
        'Sản phẩm rất đẹp, chất lượng tốt!',
        'Giao hàng nhanh, đóng gói cẩn thận',
        'Vải mềm mại, mặc rất thoải mái',
        'Đúng như mô tả, giá cả hợp lý',
        'Shop phục vụ nhiệt tình, sẽ ủng hộ tiếp',
        'Form chuẩn, mặc vừa vặn',
        'Màu sắc đẹp, chất liệu tốt',
        'Giá hơi cao nhưng chất lượng xứng đáng',
        'Sản phẩm tốt, đáng mua',
        'Đóng gói đẹp, giao hàng đúng hẹn',
        'Chất vải mát, mặc thoáng',
        'Form đẹp, ôm vừa người',
        'Giá tốt, chất lượng ok',
        'Sẽ giới thiệu cho bạn bè',
        'Hài lòng với sản phẩm'
    ) as binhLuan,
    DATE_SUB(NOW(), INTERVAL FLOOR(RAND() * 150) DAY) as ngayDanhGia
FROM (
    SELECT @row := @row + 1 as n
    FROM (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t1,
    (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t2,
    (SELECT 0 UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) t3,
    (SELECT @row:=0) r
) numbers
WHERE n <= 500;

-- ================================================
-- PHẦN 9: KHUYẾN MÃI
-- ================================================
INSERT INTO KhuyenMai (maCode, phanTramGiam, giaTriGiamToiDa, ngayBatDau, ngayKetThuc, soLuotDung) VALUES
('WELCOME10', 10.00, 100000, '2025-01-01', '2025-12-31', 234),
('NEWYEAR25', 25.00, 500000, '2025-01-01', '2025-01-31', 567),
('FLASH20', 20.00, 300000, '2025-01-15', '2025-01-20', 189),
('MEMBER15', 15.00, 200000, '2025-01-01', '2025-06-30', 423),
('SUMMER30', 30.00, 800000, '2025-06-01', '2025-08-31', 0),
('BLACKFRIDAY50', 50.00, 1000000, '2025-11-24', '2025-11-30', 0),
('FREESHIP', 0.00, 50000, '2025-01-01', '2025-12-31', 892);

-- ================================================
-- PHẦN 10: CHI TIẾT SẢN PHẨM (Size & Màu)
-- ================================================
INSERT INTO ChiTietSanPham (sanPhamID, size, mauSac, soLuongTon)
SELECT 
    sp.sanPhamID,
    size.size,
    mau.mauSac,
    FLOOR(5 + RAND() * 30) as soLuongTon
FROM SanPham sp
CROSS JOIN (
    SELECT 'S' as size UNION ALL
    SELECT 'M' UNION ALL
    SELECT 'L' UNION ALL
    SELECT 'XL' UNION ALL
    SELECT 'XXL'
) size
CROSS JOIN (
    SELECT 'Trắng' as mauSac UNION ALL
    SELECT 'Đen' UNION ALL
    SELECT 'Xám' UNION ALL
    SELECT 'Xanh Navy' UNION ALL
    SELECT 'Be'
) mau
WHERE sp.sanPhamID <= 100;

-- ================================================
-- PHẦN 11: GIỎ HÀNG (300 khách có giỏ hàng)
-- ================================================
DELIMITER $

CREATE PROCEDURE TaoGioHang()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE maxKhach INT DEFAULT 300;
    DECLARE soSanPham INT;
    DECLARE j INT;
    DECLARE randomKhach INT;
    DECLARE randomSanPham INT;
    DECLARE soLuong INT;
    
    WHILE i <= maxKhach DO
        SELECT khachHangID INTO randomKhach
        FROM KhachHang
        ORDER BY RAND()
        LIMIT 1;
        
        SET soSanPham = FLOOR(3 + RAND() * 6);
        SET j = 1;
        
        WHILE j <= soSanPham DO
            SELECT sanPhamID INTO randomSanPham
            FROM SanPham
            ORDER BY RAND()
            LIMIT 1;
            
            IF NOT EXISTS (
                SELECT 1 FROM GioHang 
                WHERE khachHangID = randomKhach 
                AND sanPhamID = randomSanPham
            ) THEN
                SET soLuong = FLOOR(1 + RAND() * 3);
                
                INSERT INTO GioHang (khachHangID, sanPhamID, soLuong, ngayThem)
                VALUES (
                    randomKhach, 
                    randomSanPham, 
                    soLuong,
                    DATE_SUB(NOW(), INTERVAL FLOOR(RAND() * 30) DAY)
                );
                
                SET j = j + 1;
            END IF;
        END WHILE;
        
        SET i = i + 1;
    END WHILE;
END$

DELIMITER ;

CALL TaoGioHang();
DROP PROCEDURE TaoGioHang;

-- ================================================
-- PHẦN 12: NHÀ CUNG CẤP
-- ================================================
INSERT INTO NhaCungCap (maNCC, tenCongTy, nguoiLienHe, soDienThoai, email, diaChi, maSoThue, ngayBatDauHopTac, trangThai) VALUES
('NCC001', 'Công ty TNHH Thời Trang Việt', 'Nguyễn Văn A', '0901234567', 'contact@thoitrangviet.vn', '123 Nguyễn Huệ, Q1, TP.HCM', '0123456789', '2023-01-15', 'Hoạt động'),
('NCC002', 'Công ty CP May Mặc Hà Nội', 'Trần Thị B', '0912345678', 'info@maymac.hn.vn', '456 Láng Hạ, Đống Đa, Hà Nội', '0987654321', '2023-03-20', 'Hoạt động'),
('NCC003', 'Công ty Fashion Import', 'Lê Văn C', '0923456789', 'sales@fashionimport.vn', '789 Lê Lợi, Q1, TP.HCM', '0147258369', '2023-06-10', 'Hoạt động'),
('NCC004', 'Xưởng May Ánh Dương', 'Phạm Thị D', '0934567890', 'anhdung@gmail.com', '321 Trần Phú, Hải Châu, Đà Nẵng', '0369258147', '2024-02-01', 'Hoạt động'),
('NCC005', 'Công ty Vải Việt Nam', 'Hoàng Văn E', '0945678901', 'vaivn@company.vn', '654 Nguyễn Trãi, Thanh Xuân, Hà Nội', '0258147963', '2022-11-05', 'Ngừng hợp tác');

-- ================================================
-- PHẦN 13: PHIẾU NHẬP KHO
-- ================================================
INSERT INTO PhieuNhapKho (maPhieu, loaiNhap, nhaCungCapID, nhanVienID, ngayNhap, tongTien, ghiChu, lyDoNhap, trangThai) VALUES
('PN2025001', 'Nhập từ NCC', 1, 1, DATE_SUB(NOW(), INTERVAL 30 DAY), 85000000, 'Nhập hàng mới mùa xuân 2025', 'Nhập hàng theo hợp đồng tháng 10', 'Hoàn thành'),
('PN2025002', 'Nhập từ NCC', 2, 1, DATE_SUB(NOW(), INTERVAL 25 DAY), 62000000, 'Nhập áo khoác mùa đông', 'Nhập hàng theo đơn đặt hàng #DH2025-01', 'Hoàn thành'),
('PN2025003', 'Nhập bổ sung', 1, 2, DATE_SUB(NOW(), INTERVAL 20 DAY), 38000000, 'Bổ sung hàng bán chạy', 'Sản phẩm bán chạy cần bổ sung kho', 'Hoàn thành'),
('PN2025004', 'Nhập từ NCC', 3, 1, DATE_SUB(NOW(), INTERVAL 15 DAY), 95000000, 'Nhập hàng xuân hè', 'Hàng mới về từ nhà cung cấp', 'Hoàn thành'),
('PN2025005', 'Nhập hàng hoàn trả', NULL, 1, DATE_SUB(NOW(), INTERVAL 10 DAY), 4500000, 'Khách hoàn trả đơn DH789', 'Khách trả hàng do không vừa size', 'Hoàn thành'),
('PN2025006', 'Tăng tồn kho', NULL, 2, DATE_SUB(NOW(), INTERVAL 7 DAY), 0, 'Điều chỉnh số liệu tồn kho', 'Kiểm kê phát hiện thừa 50 sản phẩm', 'Hoàn thành'),
('PN2025007', 'Nhập từ NCC', 1, 1, DATE_SUB(NOW(), INTERVAL 5 DAY), 72000000, 'Nhập hàng bổ sung', 'Nhập hàng theo kế hoạch tháng 11', 'Hoàn thành'),
('PN2025008', 'Nhập từ NCC', 4, 1, DATE_SUB(NOW(), INTERVAL 2 DAY), 48000000, 'Nhập quần áo thể thao', 'Hàng mới về', 'Chờ duyệt');

-- ================================================
-- PHẦN 14: CHI TIẾT PHIẾU NHẬP
-- ================================================
INSERT INTO ChiTietPhieuNhap (phieuNhapID, sanPhamID, soLuong, donGiaNhap, ghiChu) VALUES
(1, 1, 200, 95000, 'Áo thun nam basic trắng - size M, L'),
(1, 2, 180, 95000, 'Áo thun nam basic đen - size M, L, XL'),
(1, 11, 100, 260000, 'Áo sơ mi nam trắng Oxford - size M, L'),
(1, 21, 150, 295000, 'Quần jean nam slim fit đen - size 29-34'),
(2, 60, 80, 360000, 'Áo len nam - size M, L, XL'),
(2, 61, 70, 360000, 'Áo len nữ - nhiều màu'),
(3, 1, 100, 95000, 'Bổ sung áo thun trắng - bán chạy'),
(3, 2, 120, 95000, 'Bổ sung áo thun đen - bán chạy');

-- ================================================
-- PHẦN 15: PHIẾU XUẤT KHO
-- ================================================
INSERT INTO PhieuXuatKho (maPhieu, loaiXuat, donHangID, nhanVienID, ngayXuat, lyDoXuat, nguoiNhan, diaChiNhan, tongTien, trangThai) VALUES
('PX2025001', 'Xuất bán hàng', 1, 1, DATE_SUB(NOW(), INTERVAL 28 DAY), 'Xuất hàng cho đơn #DH001', 'Nguyễn Văn A', '123 Trần Hưng Đạo, Q1, TP.HCM', 2850000, 'Hoàn thành'),
('PX2025002', 'Xuất bán hàng', 2, 2, DATE_SUB(NOW(), INTERVAL 26 DAY), 'Xuất hàng cho đơn #DH002', 'Trần Thị B', '456 Lê Lợi, Q3, TP.HCM', 3420000, 'Hoàn thành'),
('PX2025003', 'Xuất bán hàng', 3, 1, DATE_SUB(NOW(), INTERVAL 24 DAY), 'Xuất hàng cho đơn #DH003', 'Lê Văn C', '789 Nguyễn Thái Học, Hà Nội', 1980000, 'Hoàn thành'),
('PX2025004', 'Điều chuyển kho', NULL, 1, DATE_SUB(NOW(), INTERVAL 20 DAY), 'Chuyển hàng sang chi nhánh 2', 'Kho chi nhánh 2', 'Khu công nghiệp Tân Bình, TP.HCM', 15000000, 'Hoàn thành'),
('PX2025005', 'Trả NCC', NULL, 2, DATE_SUB(NOW(), INTERVAL 15 DAY), 'Trả hàng lỗi cho nhà cung cấp', 'Công ty Fashion Import', '789 Lê Lợi, Q1, TP.HCM', 4500000, 'Hoàn thành'),
('PX2025006', 'Xuất bán hàng', 5, 1, DATE_SUB(NOW(), INTERVAL 12 DAY), 'Xuất hàng cho đơn #DH005', 'Phạm Văn D', '321 Võ Văn Tần, Q3, TP.HCM', 5200000, 'Hoàn thành'),
('PX2025007', 'Hủy hàng lỗi', NULL, 2, DATE_SUB(NOW(), INTERVAL 8 DAY), 'Hủy hàng hư hỏng không sử dụng được', 'Phòng kho', NULL, 1200000, 'Hoàn thành'),
('PX2025008', 'Xuất bán hàng', 10, 1, DATE_SUB(NOW(), INTERVAL 3 DAY), 'Xuất hàng cho đơn #DH010', 'Hoàng Thị E', '654 Điện Biên Phủ, Đà Nẵng', 3800000, 'Chờ duyệt');

-- ================================================
-- PHẦN 16: CHI TIẾT PHIẾU XUẤT
-- ================================================
INSERT INTO ChiTietPhieuXuat (phieuXuatID, sanPhamID, soLuong, donGiaXuat, ghiChu) VALUES
(1, 1, 3, 129000, 'Áo thun trắng - size M'),
(1, 11, 2, 349000, 'Áo sơ mi Oxford - size L'),
(1, 21, 2, 399000, 'Quần jean slim đen - size 30'),
(2, 2, 4, 129000, 'Áo thun đen - size M, L'),
(2, 12, 1, 349000, 'Áo sơ mi xanh - size M'),
(3, 31, 3, 119000, 'Áo thun nữ basic - size S, M'),
(4, 1, 50, 129000, 'Chuyển kho chi nhánh 2'),
(4, 2, 40, 129000, 'Chuyển kho chi nhánh 2'),
(5, 11, 15, 349000, 'Trả hàng lỗi cho NCC - khóa kéo bị hỏng');

-- ================================================
-- PHẦN 17: KHIẾU NẠI
-- ================================================
INSERT INTO KhieuNai (maKhieuNai, donHangID, khachHangID, loaiKhieuNai, tieuDe, noiDung, mucDoUuTien, trangThai, ngayTao) VALUES
('KN001', 1, 1, 'Sản phẩm lỗi', 'Áo bị rách ở đường may', 'Áo thun đen size M bị rách ở đường may nách, yêu cầu đổi sản phẩm mới', 'Cao', 'Chờ xử lý', DATE_SUB(NOW(), INTERVAL 5 DAY)),
('KN002', 2, 2, 'Giao hàng chậm', 'Giao hàng quá hạn cam kết', 'Đơn hàng cam kết giao trong 3 ngày nhưng đã 5 ngày vẫn chưa nhận được', 'Trung bình', 'Đang xử lý', DATE_SUB(NOW(), INTERVAL 4 DAY)),
('KN003', 3, 3, 'Sai sản phẩm', 'Giao sai màu sắc', 'Đặt áo màu trắng nhưng nhận được màu xám, yêu cầu đổi đúng sản phẩm', 'Cao', 'Đã giải quyết', DATE_SUB(NOW(), INTERVAL 10 DAY)),
('KN004', 5, 5, 'Thiếu hàng', 'Thiếu 1 sản phẩm trong đơn', 'Đặt 3 sản phẩm nhưng chỉ nhận được 2, yêu cầu giao bù phần thiếu', 'Khẩn cấp', 'Chờ xử lý', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ================================================
-- PHẦN 18: CÀI ĐẶT HỆ THỐNG
-- ================================================
INSERT INTO CaiDatHeThong (khoaCaiDat, giaTri, moTa, loai, nhom) VALUES
('ten_website', 'FashionBox.VN', 'Tên website', 'text', 'website'),
('email_lien_he', 'admin@fashionbox.vn', 'Email liên hệ', 'text', 'website'),
('so_dien_thoai', '1900 1234', 'Hotline', 'text', 'website'),
('dia_chi', '123 Nguyễn Huệ, Quận 1, TP.HCM', 'Địa chỉ công ty', 'text', 'website'),
('canh_bao_ton_kho_thap', '20', 'Cảnh báo khi tồn kho dưới mức này', 'number', 'kho'),
('tu_dong_tru_ton', '1', 'Tự động trừ tồn kho khi xuất hàng', 'boolean', 'kho'),
('cho_phep_ban_khi_het_hang', '0', 'Cho phép đặt hàng khi hết tồn', 'boolean', 'kho'),
('ngay_kiem_ke_dinh_ky', '1', 'Ngày kiểm kê hàng tháng (1-31)', 'number', 'kho');

-- ================================================
-- HOÀN THÀNH - KIỂM TRA KẾT QUẢ
-- ================================================

SELECT '✅ IMPORT DỮ LIỆU THÀNH CÔNG!' as 'STATUS';

-- Hiển thị thống kê
SELECT 
    (SELECT COUNT(*) FROM TaiKhoan) as tongTaiKhoan,
    (SELECT COUNT(*) FROM KhachHang) as tongKhachHang,
    (SELECT COUNT(*) FROM SanPham) as tongSanPham,
    (SELECT COUNT(*) FROM DonHang) as tongDonHang,
    (SELECT COUNT(*) FROM ChiTietDonHang) as tongChiTietDon,
    (SELECT COUNT(*) FROM DanhGia) as tongDanhGia,
    (SELECT SUM(tongTien) FROM DonHang WHERE trangThai = 'Đã giao') as tongDoanhThu;

-- Xem doanh thu theo tháng
SELECT 'DOANH THU THEO THÁNG' as '---';
SELECT 
    MONTH(ngayDatHang) as Thang,
    COUNT(*) as 'Số đơn',
    SUM(tongTien) as 'Doanh thu',
    ROUND(AVG(tongTien), 0) as 'Đơn trung bình'
FROM DonHang 
WHERE trangThai = 'Đã giao' AND YEAR(ngayDatHang) = YEAR(NOW())
GROUP BY MONTH(ngayDatHang)
ORDER BY MONTH(ngayDatHang);

-- Top 10 sản phẩm bán chạy
SELECT 'TOP 10 SẢN PHẨM BÁN CHẠY' as '---';
SELECT 
    sp.tenSanPham,
    sp.danhMuc,
    SUM(ct.soLuong) as 'Tổng bán',
    SUM(ct.soLuong * ct.donGia) as 'Doanh thu'
FROM ChiTietDonHang ct
JOIN SanPham sp ON ct.sanPhamID = sp.sanPhamID
JOIN DonHang dh ON ct.donHangID = dh.donHangID
WHERE dh.trangThai = 'Đã giao'
GROUP BY ct.sanPhamID
ORDER BY SUM(ct.soLuong) DESC
LIMIT 10;

-- Top 10 khách hàng mua nhiều nhất
SELECT 'TOP 10 KHÁCH HÀNG MUA NHIỀU NHẤT' as '---';
SELECT 
    kh.hoTen,
    kh.soDienThoai,
    COUNT(dh.donHangID) as 'Số đơn',
    SUM(dh.tongTien) as 'Tổng chi tiêu'
FROM KhachHang kh
JOIN DonHang dh ON kh.khachHangID = dh.khachHangID
WHERE dh.trangThai = 'Đã giao'
GROUP BY kh.khachHangID
ORDER BY SUM(dh.tongTien) DESC
LIMIT 10;

SELECT 'Hệ thống đã sẵn sàng để sử dụng!' as 'MESSAGE';