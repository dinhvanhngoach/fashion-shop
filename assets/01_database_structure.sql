-- ================================================
-- FILE: 01_database_structure.sql
-- MỤC ĐÍCH: Tạo cấu trúc database hoàn chỉnh
-- PHIÊN BẢN: 1.0 Final
-- NGÀY: 23/11/2025
-- ================================================

-- Xóa và tạo mới database
DROP DATABASE IF EXISTS HeThongBanHangTrucTuyen;
CREATE DATABASE HeThongBanHangTrucTuyen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE HeThongBanHangTrucTuyen;

-- ================================================
-- PHẦN 1: TẠO CÁC BẢNG CƠ BẢN
-- ================================================

-- Bảng TaiKhoan
CREATE TABLE TaiKhoan (
    taiKhoanID INT AUTO_INCREMENT PRIMARY KEY,
    tenDangNhap VARCHAR(50) NOT NULL UNIQUE,
    matKhau VARCHAR(255) NOT NULL,
    vaiTro VARCHAR(20) NOT NULL,
    ngayTao DATETIME DEFAULT NOW(),
    CHECK (vaiTro IN ('KhachHang', 'NhanVien', 'Admin'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng KhachHang
CREATE TABLE KhachHang (
    khachHangID INT AUTO_INCREMENT PRIMARY KEY,
    hoTen VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    soDienThoai VARCHAR(20),
    diaChi VARCHAR(255),
    taiKhoanID INT,
    FOREIGN KEY (taiKhoanID) REFERENCES TaiKhoan(taiKhoanID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng NhanVien
CREATE TABLE NhanVien (
    nhanVienID INT AUTO_INCREMENT PRIMARY KEY,
    hoTen VARCHAR(100),
    chucVu VARCHAR(50),
    luong DECIMAL(12,2),
    taiKhoanID INT,
    FOREIGN KEY (taiKhoanID) REFERENCES TaiKhoan(taiKhoanID) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng DanhMuc
CREATE TABLE DanhMuc (
    danhMucID INT AUTO_INCREMENT PRIMARY KEY,
    tenDanhMuc VARCHAR(100) NOT NULL,
    moTa VARCHAR(255),
    danhMucCha INT,
    FOREIGN KEY (danhMucCha) REFERENCES DanhMuc(danhMucID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng SanPham
CREATE TABLE SanPham (
    sanPhamID INT AUTO_INCREMENT PRIMARY KEY,
    tenSanPham VARCHAR(100) NOT NULL,
    moTa VARCHAR(255),
    donGia DECIMAL(10,2) NOT NULL,
    soLuongTon INT DEFAULT 0,
    hinhAnh VARCHAR(255),
    danhMuc VARCHAR(100),
    INDEX idx_danhMuc (danhMuc),
    INDEX idx_gia (donGia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng DonHang
CREATE TABLE DonHang (
    donHangID INT AUTO_INCREMENT PRIMARY KEY,
    khachHangID INT,
    ngayDatHang DATETIME DEFAULT NOW(),
    tongTien DECIMAL(12,2),
    trangThai VARCHAR(50) DEFAULT 'Chờ xử lý',
    CHECK (trangThai IN ('Chờ xử lý', 'Đang giao', 'Đã giao', 'Đã hủy')),
    FOREIGN KEY (khachHangID) REFERENCES KhachHang(khachHangID),
    INDEX idx_trangThai (trangThai),
    INDEX idx_ngay (ngayDatHang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng ChiTietDonHang
CREATE TABLE ChiTietDonHang (
    chiTietID INT AUTO_INCREMENT PRIMARY KEY,
    donHangID INT,
    sanPhamID INT,
    soLuong INT NOT NULL,
    donGia DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (donHangID) REFERENCES DonHang(donHangID) ON DELETE CASCADE,
    FOREIGN KEY (sanPhamID) REFERENCES SanPham(sanPhamID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng ThanhToan
CREATE TABLE ThanhToan (
    thanhToanID INT AUTO_INCREMENT PRIMARY KEY,
    donHangID INT,
    phuongThuc VARCHAR(50),
    ngayThanhToan DATETIME DEFAULT NOW(),
    trangThai VARCHAR(50),
    CHECK (trangThai IN ('Thành công', 'Thất bại', 'Chờ xử lý')),
    FOREIGN KEY (donHangID) REFERENCES DonHang(donHangID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng ChiTietSanPham
CREATE TABLE ChiTietSanPham (
    chiTietSPID INT AUTO_INCREMENT PRIMARY KEY,
    sanPhamID INT,
    size VARCHAR(10),
    mauSac VARCHAR(50),
    soLuongTon INT DEFAULT 0,
    FOREIGN KEY (sanPhamID) REFERENCES SanPham(sanPhamID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng DanhGia
CREATE TABLE DanhGia (
    danhGiaID INT AUTO_INCREMENT PRIMARY KEY,
    sanPhamID INT,
    khachHangID INT,
    soSao INT,
    binhLuan VARCHAR(500),
    ngayDanhGia DATETIME DEFAULT NOW(),
    CHECK (soSao BETWEEN 1 AND 5),
    FOREIGN KEY (sanPhamID) REFERENCES SanPham(sanPhamID),
    FOREIGN KEY (khachHangID) REFERENCES KhachHang(khachHangID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng GioHang
CREATE TABLE GioHang (
    gioHangID INT AUTO_INCREMENT PRIMARY KEY,
    khachHangID INT,
    sanPhamID INT,
    chiTietSPID INT,
    soLuong INT NOT NULL,
    ngayThem DATETIME DEFAULT NOW(),
    FOREIGN KEY (khachHangID) REFERENCES KhachHang(khachHangID),
    FOREIGN KEY (sanPhamID) REFERENCES SanPham(sanPhamID),
    FOREIGN KEY (chiTietSPID) REFERENCES ChiTietSanPham(chiTietSPID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng KhuyenMai
CREATE TABLE KhuyenMai (
    khuyenMaiID INT AUTO_INCREMENT PRIMARY KEY,
    maCode VARCHAR(20) UNIQUE,
    phanTramGiam DECIMAL(5,2),
    giaTriGiamToiDa DECIMAL(10,2),
    ngayBatDau DATETIME,
    ngayKetThuc DATETIME,
    soLuotDung INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- PHẦN 2: BẢNG MỞ RỘNG - NHÀ CUNG CẤP & KHO
-- ================================================

-- Bảng NhaCungCap
CREATE TABLE NhaCungCap (
    nhaCungCapID INT AUTO_INCREMENT PRIMARY KEY,
    maNCC VARCHAR(20) UNIQUE NOT NULL,
    tenCongTy VARCHAR(200) NOT NULL,
    nguoiLienHe VARCHAR(100),
    soDienThoai VARCHAR(20),
    email VARCHAR(100),
    diaChi VARCHAR(255),
    maSoThue VARCHAR(50),
    ngayBatDauHopTac DATE,
    trangThai ENUM('Hoạt động', 'Tạm ngưng', 'Ngừng hợp tác') DEFAULT 'Hoạt động',
    ghiChu TEXT,
    ngayTao DATETIME DEFAULT NOW(),
    nguoiTao INT,
    INDEX idx_trangthai (trangThai),
    INDEX idx_ten (tenCongTy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng PhieuNhapKho
CREATE TABLE PhieuNhapKho (
    phieuNhapID INT AUTO_INCREMENT PRIMARY KEY,
    maPhieu VARCHAR(20) UNIQUE NOT NULL,
    loaiNhap ENUM('Nhập từ NCC', 'Nhập bổ sung', 'Nhập hàng hoàn trả', 'Tăng tồn kho', 'Khác') NOT NULL DEFAULT 'Nhập từ NCC',
    nhaCungCapID INT,
    donHangID INT COMMENT 'ID đơn hàng hoàn trả',
    nhanVienID INT,
    ngayNhap DATETIME DEFAULT NOW(),
    tongTien DECIMAL(12,2) DEFAULT 0,
    ghiChu TEXT,
    lyDoNhap VARCHAR(500),
    trangThai ENUM('Chờ duyệt', 'Đã duyệt', 'Hoàn thành', 'Đã hủy') DEFAULT 'Hoàn thành',
    nguoiDuyet INT,
    ngayDuyet DATETIME,
    ngayTao DATETIME DEFAULT NOW(),
    ngayCapNhat DATETIME DEFAULT NOW() ON UPDATE NOW(),
    FOREIGN KEY (nhaCungCapID) REFERENCES NhaCungCap(nhaCungCapID),
    FOREIGN KEY (donHangID) REFERENCES DonHang(donHangID),
    FOREIGN KEY (nhanVienID) REFERENCES NhanVien(nhanVienID),
    INDEX idx_loai (loaiNhap),
    INDEX idx_trangthai (trangThai),
    INDEX idx_ngay (ngayNhap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng ChiTietPhieuNhap
CREATE TABLE ChiTietPhieuNhap (
    chiTietNhapID INT AUTO_INCREMENT PRIMARY KEY,
    phieuNhapID INT,
    sanPhamID INT,
    soLuong INT NOT NULL,
    donGiaNhap DECIMAL(10,2) NOT NULL,
    thanhTien DECIMAL(12,2) AS (soLuong * donGiaNhap) STORED,
    ghiChu VARCHAR(255),
    FOREIGN KEY (phieuNhapID) REFERENCES PhieuNhapKho(phieuNhapID) ON DELETE CASCADE,
    FOREIGN KEY (sanPhamID) REFERENCES SanPham(sanPhamID),
    INDEX idx_phieu (phieuNhapID),
    INDEX idx_sanpham (sanPhamID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng PhieuXuatKho
CREATE TABLE PhieuXuatKho (
    phieuXuatID INT AUTO_INCREMENT PRIMARY KEY,
    maPhieu VARCHAR(20) UNIQUE NOT NULL,
    loaiXuat ENUM('Xuất bán hàng', 'Điều chuyển kho', 'Trả NCC', 'Hủy hàng lỗi', 'Khác') NOT NULL DEFAULT 'Xuất bán hàng',
    donHangID INT COMMENT 'ID đơn hàng',
    nhaCungCapID INT COMMENT 'ID NCC nếu trả hàng',
    nhanVienID INT,
    ngayXuat DATETIME DEFAULT NOW(),
    lyDoXuat VARCHAR(500),
    nguoiNhan VARCHAR(100),
    diaChiNhan VARCHAR(255),
    tongTien DECIMAL(12,2) DEFAULT 0,
    ghiChu TEXT,
    trangThai ENUM('Chờ duyệt', 'Đã duyệt', 'Đang xử lý', 'Hoàn thành', 'Đã hủy') DEFAULT 'Đang xử lý',
    nguoiDuyet INT,
    ngayDuyet DATETIME,
    ngayTao DATETIME DEFAULT NOW(),
    ngayCapNhat DATETIME DEFAULT NOW() ON UPDATE NOW(),
    FOREIGN KEY (donHangID) REFERENCES DonHang(donHangID),
    FOREIGN KEY (nhaCungCapID) REFERENCES NhaCungCap(nhaCungCapID),
    FOREIGN KEY (nhanVienID) REFERENCES NhanVien(nhanVienID),
    INDEX idx_loai (loaiXuat),
    INDEX idx_trangthai (trangThai),
    INDEX idx_ngay (ngayXuat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng ChiTietPhieuXuat
CREATE TABLE ChiTietPhieuXuat (
    chiTietXuatID INT AUTO_INCREMENT PRIMARY KEY,
    phieuXuatID INT,
    sanPhamID INT,
    soLuong INT NOT NULL,
    donGiaXuat DECIMAL(10,2) NOT NULL,
    thanhTien DECIMAL(12,2) AS (soLuong * donGiaXuat) STORED,
    ghiChu VARCHAR(255),
    FOREIGN KEY (phieuXuatID) REFERENCES PhieuXuatKho(phieuXuatID) ON DELETE CASCADE,
    FOREIGN KEY (sanPhamID) REFERENCES SanPham(sanPhamID),
    INDEX idx_phieu (phieuXuatID),
    INDEX idx_sanpham (sanPhamID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng KhieuNai
CREATE TABLE KhieuNai (
    khieuNaiID INT AUTO_INCREMENT PRIMARY KEY,
    maKhieuNai VARCHAR(20) UNIQUE,
    donHangID INT,
    khachHangID INT,
    loaiKhieuNai ENUM('Sản phẩm lỗi', 'Sai sản phẩm', 'Thiếu hàng', 'Giao hàng chậm', 'Dịch vụ kém', 'Khác') NOT NULL,
    tieuDe VARCHAR(200),
    noiDung TEXT NOT NULL,
    anhMinhChung VARCHAR(500),
    mucDoUuTien ENUM('Thấp', 'Trung bình', 'Cao', 'Khẩn cấp') DEFAULT 'Trung bình',
    trangThai ENUM('Chờ xử lý', 'Đang xử lý', 'Chờ phản hồi KH', 'Đã giải quyết', 'Đã từ chối', 'Đã đóng') DEFAULT 'Chờ xử lý',
    nguoiXuLy INT,
    phuongAnGiaiQuyet TEXT,
    ketQua TEXT,
    ngayTao DATETIME DEFAULT NOW(),
    ngayXuLy DATETIME,
    ngayHoanThanh DATETIME,
    FOREIGN KEY (donHangID) REFERENCES DonHang(donHangID),
    FOREIGN KEY (khachHangID) REFERENCES KhachHang(khachHangID),
    FOREIGN KEY (nguoiXuLy) REFERENCES NhanVien(nhanVienID),
    INDEX idx_loai (loaiKhieuNai),
    INDEX idx_trangthai (trangThai),
    INDEX idx_ngay (ngayTao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng CaiDatHeThong
CREATE TABLE CaiDatHeThong (
    caiDatID INT AUTO_INCREMENT PRIMARY KEY,
    khoaCaiDat VARCHAR(50) UNIQUE NOT NULL,
    giaTri TEXT,
    moTa VARCHAR(255),
    loai ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
    nhom VARCHAR(50),
    ngayCapNhat DATETIME DEFAULT NOW() ON UPDATE NOW()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================
-- PHẦN 3: TRIGGER TỰ ĐỘNG CẬP NHẬT TỒN KHO
-- ================================================

DELIMITER $$

-- Trigger: Tự động cộng tồn kho khi nhập hàng
DROP TRIGGER IF EXISTS trg_CapNhatTonKho_SauKhiNhap$$
CREATE TRIGGER trg_CapNhatTonKho_SauKhiNhap
AFTER INSERT ON ChiTietPhieuNhap
FOR EACH ROW
BEGIN
    UPDATE SanPham 
    SET soLuongTon = soLuongTon + NEW.soLuong
    WHERE sanPhamID = NEW.sanPhamID;
END$$

-- Trigger: Tự động trừ tồn kho khi xuất hàng
DROP TRIGGER IF EXISTS trg_CapNhatTonKho_SauKhiXuat$$
CREATE TRIGGER trg_CapNhatTonKho_SauKhiXuat
AFTER INSERT ON ChiTietPhieuXuat
FOR EACH ROW
BEGIN
    UPDATE SanPham 
    SET soLuongTon = soLuongTon - NEW.soLuong
    WHERE sanPhamID = NEW.sanPhamID;
END$$

-- ================================================
-- PHẦN 4: TRIGGER TỰ ĐỘNG TẠO PHIẾU XUẤT KHO
-- ================================================

DROP TRIGGER IF EXISTS trg_TaoPhieuXuatKhiXacNhanDon$$

CREATE TRIGGER trg_TaoPhieuXuatKhiXacNhanDon
AFTER UPDATE ON DonHang
FOR EACH ROW
BEGIN
    DECLARE v_phieuXuatID INT;
    DECLARE v_maPhieu VARCHAR(20);
    DECLARE v_tonTaiPhieu INT;
    DECLARE v_nguoiNhan VARCHAR(100);
    DECLARE v_diaChi VARCHAR(255);
    
    -- Khi đơn chuyển: "Chờ xử lý" → "Đang giao" → TẠO PHIẾU XUẤT
    IF OLD.trangThai = 'Chờ xử lý' AND NEW.trangThai = 'Đang giao' THEN
        
        SELECT COUNT(*) INTO v_tonTaiPhieu
        FROM PhieuXuatKho
        WHERE donHangID = NEW.donHangID AND loaiXuat = 'Xuất bán hàng';
        
        IF v_tonTaiPhieu = 0 THEN
            
            SELECT COALESCE(kh.hoTen, 'Khách lẻ'), COALESCE(kh.diaChi, 'N/A')
            INTO v_nguoiNhan, v_diaChi
            FROM KhachHang kh WHERE kh.khachHangID = NEW.khachHangID;
            
            SET v_maPhieu = CONCAT('PX', YEAR(NOW()), 
                                   LPAD((SELECT COUNT(*)+1 FROM PhieuXuatKho 
                                         WHERE YEAR(ngayXuat) = YEAR(NOW())), 4, '0'));
            
            INSERT INTO PhieuXuatKho (
                maPhieu, loaiXuat, donHangID, nhanVienID, ngayXuat,
                lyDoXuat, nguoiNhan, diaChiNhan, tongTien, trangThai
            ) VALUES (
                v_maPhieu, 'Xuất bán hàng', NEW.donHangID, 1, NOW(),
                CONCAT('Xuất hàng cho đơn DH', LPAD(NEW.donHangID, 3, '0')),
                v_nguoiNhan, v_diaChi, NEW.tongTien, 'Đang xử lý'
            );
            
            SET v_phieuXuatID = LAST_INSERT_ID();
            
            INSERT INTO ChiTietPhieuXuat (phieuXuatID, sanPhamID, soLuong, donGiaXuat, ghiChu)
            SELECT v_phieuXuatID, sanPhamID, soLuong, donGia,
                   CONCAT('Từ đơn DH', LPAD(NEW.donHangID, 3, '0'))
            FROM ChiTietDonHang WHERE donHangID = NEW.donHangID;
            
            UPDATE PhieuXuatKho 
            SET tongTien = (SELECT COALESCE(SUM(thanhTien), 0)
                           FROM ChiTietPhieuXuat WHERE phieuXuatID = v_phieuXuatID)
            WHERE phieuXuatID = v_phieuXuatID;
        END IF;
    END IF;
    
    -- Khi đơn chuyển: "Đang giao" → "Đã giao" → HOÀN THÀNH PHIẾU
    IF OLD.trangThai = 'Đang giao' AND NEW.trangThai = 'Đã giao' THEN
        UPDATE PhieuXuatKho
        SET trangThai = 'Hoàn thành', ngayCapNhat = NOW()
        WHERE donHangID = NEW.donHangID AND loaiXuat = 'Xuất bán hàng' 
        AND trangThai = 'Đang xử lý';
    END IF;
    
    -- Khi đơn bị hủy → HỦY PHIẾU XUẤT
    IF NEW.trangThai = 'Đã hủy' AND OLD.trangThai IN ('Chờ xử lý', 'Đang giao') THEN
        UPDATE PhieuXuatKho
        SET trangThai = 'Đã hủy', ngayCapNhat = NOW()
        WHERE donHangID = NEW.donHangID AND loaiXuat = 'Xuất bán hàng' 
        AND trangThai != 'Hoàn thành';
    END IF;
END$$

DELIMITER ;

-- ================================================
-- PHẦN 5: VIEWS BÁO CÁO
-- ================================================

-- View: Tồn kho theo sản phẩm
CREATE OR REPLACE VIEW v_TonKhoSanPham AS
SELECT 
    sp.sanPhamID,
    sp.tenSanPham,
    sp.danhMuc,
    sp.soLuongTon,
    sp.donGia,
    (sp.soLuongTon * sp.donGia) as giaTriTonKho,
    COALESCE(SUM(ctn.soLuong), 0) as tongNhap,
    COALESCE(SUM(ctx.soLuong), 0) as tongXuat,
    CASE 
        WHEN sp.soLuongTon = 0 THEN 'Hết hàng'
        WHEN sp.soLuongTon < 20 THEN 'Sắp hết'
        ELSE 'Còn hàng'
    END as trangThai
FROM SanPham sp
LEFT JOIN ChiTietPhieuNhap ctn ON sp.sanPhamID = ctn.sanPhamID
LEFT JOIN ChiTietPhieuXuat ctx ON sp.sanPhamID = ctx.sanPhamID
GROUP BY sp.sanPhamID;

-- View: Thống kê nhập xuất theo tháng
CREATE OR REPLACE VIEW v_ThongKeNhapXuatThang AS
SELECT 
    DATE_FORMAT(ngayNhap, '%Y-%m') as thang,
    COUNT(DISTINCT pn.phieuNhapID) as soPhieuNhap,
    SUM(pn.tongTien) as tongNhap,
    (SELECT COUNT(DISTINCT px.phieuXuatID) 
     FROM PhieuXuatKho px 
     WHERE DATE_FORMAT(px.ngayXuat, '%Y-%m') = DATE_FORMAT(pn.ngayNhap, '%Y-%m')) as soPhieuXuat,
    (SELECT SUM(px.tongTien) 
     FROM PhieuXuatKho px 
     WHERE DATE_FORMAT(px.ngayXuat, '%Y-%m') = DATE_FORMAT(pn.ngayNhap, '%Y-%m')) as tongXuat
FROM PhieuNhapKho pn
WHERE pn.trangThai = 'Hoàn thành'
GROUP BY thang
ORDER BY thang DESC;

-- ================================================
-- HOÀN THÀNH
-- ================================================

SELECT '✅ CẤU TRÚC DATABASE ĐÃ ĐƯỢC TẠO THÀNH CÔNG!' as 'STATUS';
SELECT 'Tiếp theo: Chạy file 02_database_data.sql để import dữ liệu demo' as 'MESSAGE';