<?php
$cai_dat = fetchAll("SELECT * FROM CaiDatHeThong ORDER BY khoaCaiDat");

// Chuyển mảng thành key-value để dễ sử dụng
$settings = [];
foreach($cai_dat as $item) {
    $settings[$item['khoaCaiDat']] = $item['giaTri'];
}

// Xử lý lưu cài đặt
if(isset($_POST['save_settings'])) {
    $tab = $_POST['tab'] ?? 'general';
    
    // Lưu từng setting
    foreach($_POST as $key => $value) {
        if ($key != 'save_settings' && $key != 'tab') {
            // Checkbox sẽ không có trong $_POST nếu không checked
            $val = is_array($value) ? implode(',', $value) : $value;
            
            // Update hoặc insert
            $exists = fetchOne("SELECT * FROM CaiDatHeThong WHERE khoaCaiDat = '" . escape($key) . "'");
            if ($exists) {
                query("UPDATE CaiDatHeThong SET giaTri = '" . escape($val) . "' WHERE khoaCaiDat = '" . escape($key) . "'");
            } else {
                query("INSERT INTO CaiDatHeThong (khoaCaiDat, giaTri) VALUES ('" . escape($key) . "', '" . escape($val) . "')");
            }
        }
    }
    
    echo '<script>alert("✅ Cài đặt đã được lưu thành công!");</script>';
    
    // Reload settings
    $cai_dat = fetchAll("SELECT * FROM CaiDatHeThong ORDER BY khoaCaiDat");
    $settings = [];
    foreach($cai_dat as $item) {
        $settings[$item['khoaCaiDat']] = $item['giaTri'];
    }
}
?>

<style>
.settings-container {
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

.settings-section {
    margin-bottom: 35px;
}

.settings-section h4 {
    margin: 0 0 20px 0;
    color: #2c3e50;
    font-size: 18px;
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 12px;
    border-bottom: 2px solid #e0e0e0;
}

.settings-section h4 i {
    color: #667eea;
}

.toggle-switch {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
}

.toggle-switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 24px;
}

.toggle-slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

input:checked + .toggle-slider {
    background-color: #667eea;
}

input:checked + .toggle-slider:before {
    transform: translateX(26px);
}

.setting-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    margin-bottom: 12px;
}

.setting-item-info h5 {
    margin: 0 0 5px 0;
    font-size: 15px;
    color: #2c3e50;
}

.setting-item-info p {
    margin: 0;
    font-size: 13px;
    color: #666;
}

.color-picker-group {
    display: flex;
    gap: 15px;
    align-items: center;
}

.color-preview {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    border: 2px solid #ddd;
}

.upload-area {
    border: 2px dashed #ddd;
    border-radius: 8px;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
}

.upload-area:hover {
    border-color: #667eea;
    background: #f8f9ff;
}

.upload-area i {
    font-size: 48px;
    color: #667eea;
    margin-bottom: 10px;
}

.save-button {
    position: sticky;
    bottom: 20px;
    margin-top: 30px;
}
</style>

<div class="settings-container">
    <!-- Tab Navigation -->
    <div class="tab-navigation">
        <button class="tab-button active" onclick="switchTab('general')">
            <i class="fas fa-info-circle"></i> Thông tin chung
        </button>
        <button class="tab-button" onclick="switchTab('payment')">
            <i class="fas fa-credit-card"></i> Thanh toán
        </button>
        <button class="tab-button" onclick="switchTab('email')">
            <i class="fas fa-envelope"></i> Email & SMS
        </button>
        <button class="tab-button" onclick="switchTab('appearance')">
            <i class="fas fa-palette"></i> Giao diện
        </button>
        <button class="tab-button" onclick="switchTab('security')">
            <i class="fas fa-shield-alt"></i> Bảo mật
        </button>
    </div>

    <!-- Tab 1: Thông tin chung -->
    <div class="tab-content active" id="tab-general">
        <form method="POST" action="">
            <input type="hidden" name="tab" value="general">
            
            <div class="settings-section">
                <h4><i class="fas fa-globe"></i> Thông tin website</h4>
                <div class="form-group">
                    <label>Tên website</label>
                    <input type="text" class="form-control" name="ten_website" 
                           value="<?php echo $settings['ten_website'] ?? 'FashionBox.VN'; ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email liên hệ</label>
                        <input type="email" class="form-control" name="email_lien_he"
                               value="<?php echo $settings['email_lien_he'] ?? 'admin@fashionbox.vn'; ?>">
                    </div>
                    <div class="form-group">
                        <label>Số điện thoại</label>
                        <input type="tel" class="form-control" name="so_dien_thoai"
                               value="<?php echo $settings['so_dien_thoai'] ?? '1900 1234'; ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Địa chỉ</label>
                    <textarea class="form-control" name="dia_chi" rows="2"><?php echo $settings['dia_chi'] ?? '123 Nguyễn Huệ, Quận 1, TP.HCM'; ?></textarea>
                </div>
            </div>

            <div class="settings-section">
                <h4><i class="fas fa-clock"></i> Giờ làm việc</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Giờ mở cửa</label>
                        <input type="time" class="form-control" name="gio_mo_cua" 
                               value="<?php echo $settings['gio_mo_cua'] ?? '08:00'; ?>">
                    </div>
                    <div class="form-group">
                        <label>Giờ đóng cửa</label>
                        <input type="time" class="form-control" name="gio_dong_cua"
                               value="<?php echo $settings['gio_dong_cua'] ?? '22:00'; ?>">
                    </div>
                </div>
            </div>

            <div class="save-button">
                <button type="submit" name="save_settings" class="btn btn-success btn-lg">
                    <i class="fas fa-save"></i> Lưu cài đặt
                </button>
            </div>
        </form>
    </div>

    <!-- Tab 2: Thanh toán -->
    <div class="tab-content" id="tab-payment">
        <form method="POST" action="">
            <input type="hidden" name="tab" value="payment">
            
            <div class="settings-section">
                <h4><i class="fas fa-money-bill-wave"></i> Phương thức thanh toán</h4>
                
                <div class="setting-item">
                    <div class="setting-item-info">
                        <h5>Thanh toán khi nhận hàng (COD)</h5>
                        <p>Cho phép khách hàng thanh toán khi nhận hàng</p>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="thanh_toan_cod" value="1" 
                               <?php echo ($settings['thanh_toan_cod'] ?? 1) ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>

                <div class="setting-item">
                    <div class="setting-item-info">
                        <h5>Chuyển khoản ngân hàng</h5>
                        <p>Thanh toán qua chuyển khoản ngân hàng</p>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="thanh_toan_banking" value="1"
                               <?php echo ($settings['thanh_toan_banking'] ?? 0) ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>

                <div class="setting-item">
                    <div class="setting-item-info">
                        <h5>Ví điện tử (MoMo, ZaloPay)</h5>
                        <p>Thanh toán qua ví điện tử</p>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="thanh_toan_momo" value="1"
                               <?php echo ($settings['thanh_toan_momo'] ?? 0) ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>

                <div class="setting-item">
                    <div class="setting-item-info">
                        <h5>Thanh toán online (VNPay, Momo)</h5>
                        <p>Thanh toán qua cổng thanh toán trực tuyến</p>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="thanh_toan_vnpay" value="1"
                               <?php echo ($settings['thanh_toan_vnpay'] ?? 0) ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="settings-section">
                <h4><i class="fas fa-university"></i> Thông tin ngân hàng</h4>
                <div class="form-group">
                    <label>Tên ngân hàng</label>
                    <input type="text" class="form-control" name="ten_ngan_hang" 
                           value="<?php echo $settings['ten_ngan_hang'] ?? ''; ?>" placeholder="Vietcombank">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Số tài khoản</label>
                        <input type="text" class="form-control" name="so_tai_khoan"
                               value="<?php echo $settings['so_tai_khoan'] ?? ''; ?>" placeholder="0123456789">
                    </div>
                    <div class="form-group">
                        <label>Chủ tài khoản</label>
                        <input type="text" class="form-control" name="chu_tai_khoan"
                               value="<?php echo $settings['chu_tai_khoan'] ?? ''; ?>" placeholder="NGUYEN VAN A">
                    </div>
                </div>
            </div>

            <div class="save-button">
                <button type="submit" name="save_settings" class="btn btn-success btn-lg">
                    <i class="fas fa-save"></i> Lưu cài đặt
                </button>
            </div>
        </form>
    </div>

    <!-- Tab 3: Email & SMS -->
    <div class="tab-content" id="tab-email">
        <form method="POST" action="">
            <input type="hidden" name="tab" value="email">
            
            <div class="settings-section">
                <h4><i class="fas fa-envelope-open-text"></i> Cấu hình Email SMTP</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>SMTP Host</label>
                        <input type="text" class="form-control" name="smtp_host" 
                               value="<?php echo $settings['smtp_host'] ?? 'smtp.gmail.com'; ?>">
                    </div>
                    <div class="form-group">
                        <label>SMTP Port</label>
                        <input type="number" class="form-control" name="smtp_port"
                               value="<?php echo $settings['smtp_port'] ?? '587'; ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>SMTP Username</label>
                        <input type="email" class="form-control" name="smtp_username"
                               value="<?php echo $settings['smtp_username'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>SMTP Password</label>
                        <input type="password" class="form-control" name="smtp_password"
                               value="<?php echo $settings['smtp_password'] ?? ''; ?>">
                    </div>
                </div>
            </div>

            <div class="settings-section">
                <h4><i class="fas fa-sms"></i> Cấu hình SMS</h4>
                <div class="form-group">
                    <label>SMS API Key</label>
                    <input type="text" class="form-control" name="sms_api_key" 
                           value="<?php echo $settings['sms_api_key'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label>SMS Brand Name</label>
                    <input type="text" class="form-control" name="sms_brand_name"
                           value="<?php echo $settings['sms_brand_name'] ?? 'FashionBox'; ?>">
                </div>
            </div>

            <div class="save-button">
                <button type="submit" name="save_settings" class="btn btn-success btn-lg">
                    <i class="fas fa-save"></i> Lưu cài đặt
                </button>
            </div>
        </form>
    </div>

    <!-- Tab 4: Giao diện -->
    <div class="tab-content" id="tab-appearance">
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="tab" value="appearance">
            
            <div class="settings-section">
                <h4><i class="fas fa-image"></i> Logo & Favicon</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label>Logo website</label>
                        <div class="upload-area" onclick="document.getElementById('logo-upload').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Click để upload logo</p>
                            <small>PNG, JPG (Tối đa 2MB)</small>
                        </div>
                        <input type="file" id="logo-upload" name="logo" accept="image/*" style="display: none;">
                    </div>
                    <div class="form-group">
                        <label>Favicon</label>
                        <div class="upload-area" onclick="document.getElementById('favicon-upload').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Click để upload favicon</p>
                            <small>ICO, PNG (32x32px)</small>
                        </div>
                        <input type="file" id="favicon-upload" name="favicon" accept="image/*" style="display: none;">
                    </div>
                </div>
            </div>

            <div class="settings-section">
                <h4><i class="fas fa-palette"></i> Màu sắc</h4>
                <div class="form-group">
                    <label>Màu chủ đạo</label>
                    <div class="color-picker-group">
                        <input type="color" class="form-control" name="color_primary" 
                               value="<?php echo $settings['color_primary'] ?? '#667eea'; ?>" 
                               style="width: 80px; height: 50px;">
                        <div class="color-preview" style="background: <?php echo $settings['color_primary'] ?? '#667eea'; ?>;"></div>
                        <span><?php echo $settings['color_primary'] ?? '#667eea'; ?></span>
                    </div>
                </div>
                <div class="form-group">
                    <label>Màu phụ</label>
                    <div class="color-picker-group">
                        <input type="color" class="form-control" name="color_secondary" 
                               value="<?php echo $settings['color_secondary'] ?? '#764ba2'; ?>" 
                               style="width: 80px; height: 50px;">
                        <div class="color-preview" style="background: <?php echo $settings['color_secondary'] ?? '#764ba2'; ?>;"></div>
                        <span><?php echo $settings['color_secondary'] ?? '#764ba2'; ?></span>
                    </div>
                </div>
            </div>

            <div class="save-button">
                <button type="submit" name="save_settings" class="btn btn-success btn-lg">
                    <i class="fas fa-save"></i> Lưu cài đặt
                </button>
            </div>
        </form>
    </div>

    <!-- Tab 5: Bảo mật -->
    <div class="tab-content" id="tab-security">
        <form method="POST" action="">
            <input type="hidden" name="tab" value="security">
            
            <div class="settings-section">
                <h4><i class="fas fa-key"></i> Đổi mật khẩu</h4>
                <div class="form-group">
                    <label>Mật khẩu hiện tại</label>
                    <input type="password" class="form-control" name="current_password">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Mật khẩu mới</label>
                        <input type="password" class="form-control" name="new_password">
                    </div>
                    <div class="form-group">
                        <label>Xác nhận mật khẩu mới</label>
                        <input type="password" class="form-control" name="confirm_password">
                    </div>
                </div>
            </div>

            <div class="settings-section">
                <h4><i class="fas fa-shield-alt"></i> Bảo mật nâng cao</h4>
                
                <div class="setting-item">
                    <div class="setting-item-info">
                        <h5>Xác thực 2 yếu tố (2FA)</h5>
                        <p>Tăng cường bảo mật với xác thực 2 lớp</p>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="enable_2fa" value="1"
                               <?php echo ($settings['enable_2fa'] ?? 0) ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>

                <div class="setting-item">
                    <div class="setting-item-info">
                        <h5>Ghi nhật ký hoạt động</h5>
                        <p>Lưu lại lịch sử đăng nhập và thao tác</p>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="enable_activity_log" value="1"
                               <?php echo ($settings['enable_activity_log'] ?? 1) ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="save-button">
                <button type="submit" name="save_settings" class="btn btn-success btn-lg">
                    <i class="fas fa-save"></i> Lưu cài đặt
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function switchTab(tabName) {
    // Ẩn tất cả tab content
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Bỏ active tất cả tab buttons
    document.querySelectorAll('.tab-button').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Hiện tab được chọn
    document.getElementById('tab-' + tabName).classList.add('active');
    event.target.closest('.tab-button').classList.add('active');
}
</script>