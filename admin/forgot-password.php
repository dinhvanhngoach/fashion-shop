<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên Mật Khẩu - FashionBox Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .forgot-container {
            background: white;
            border-radius: 24px;
            padding: 40px;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            border: 3px solid #667eea;
        }
        .key-icon { text-align: center; margin-bottom: 20px; }
        .key-icon i {
            font-size: 64px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        h1 {
            text-align: center;
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
            letter-spacing: 2px;
        }
        .subtitle { text-align: center; color: #666; font-size: 14px; margin-bottom: 30px; }
        .steps-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            position: relative;
        }
        .steps-container::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 15%;
            right: 15%;
            height: 2px;
            background: #ddd;
            z-index: 0;
        }
        .step { display: flex; flex-direction: column; align-items: center; gap: 8px; z-index: 1; flex: 1; }
        .step-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e0e0e0;
            color: #999;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.3s;
        }
        .step-circle.active { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .step-circle.completed { background: #28a745; color: white; }
        .step-label { font-size: 13px; color: #999; font-weight: 500; }
        .step-label.active { color: #667eea; font-weight: 600; }
        .step-label.completed { color: #28a745; font-weight: 600; }
        .info-box {
            background: #e3f2fd;
            border: 2px solid #2196f3;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .info-box i { color: #2196f3; font-size: 18px; margin-top: 2px; }
        .info-box p { color: #0d47a1; font-size: 14px; margin: 0; line-height: 1.5; }
        .info-box.success { background: #d4edda; border-color: #28a745; }
        .info-box.success i { color: #28a745; }
        .info-box.success p { color: #155724; }
        .info-box.warning { background: #fff3cd; border-color: #ffc107; }
        .info-box.warning i { color: #ff9800; }
        .info-box.warning p { color: #856404; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 14px; font-weight: 600; color: #2c3e50; margin-bottom: 8px; }
        .form-group label .required { color: #dc3545; }
        .input-wrapper { position: relative; }
        .form-group input {
            width: 100%;
            padding: 14px 45px 14px 16px;
            border: 2px solid #ddd;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s;
            outline: none;
        }
        .form-group input:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
        .input-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #667eea;
            font-size: 18px;
            cursor: pointer;
        }
        .otp-container { display: flex; gap: 10px; justify-content: center; margin-bottom: 15px; }
        .otp-input {
            width: 50px;
            height: 60px;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            border: 2px solid #ddd;
            border-radius: 12px;
            outline: none;
            transition: all 0.3s;
        }
        .otp-input:focus { border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
        .resend-text { text-align: center; font-size: 14px; color: #666; margin-bottom: 20px; }
        .resend-link { color: #667eea; text-decoration: none; font-weight: 600; cursor: pointer; }
        .resend-link:hover { text-decoration: underline; }
        .btn-primary {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4); }
        .btn-primary:active { transform: translateY(0); }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #667eea; text-decoration: none; font-size: 14px; font-weight: 500; transition: all 0.3s; }
        .back-link a:hover { color: #764ba2; text-decoration: underline; }
        .step-content { display: none; }
        .step-content.active { display: block; animation: fadeIn 0.3s; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 480px) {
            .forgot-container { padding: 30px 20px; }
            h1 { font-size: 28px; }
            .key-icon i { font-size: 48px; }
            .otp-input { width: 45px; height: 55px; font-size: 20px; }
        }
    </style>
</head>
<body>
    <div class="forgot-container">
        <div class="key-icon">
            <i class="fas fa-key"></i>
        </div>

        <h1>QUÊN MẬT KHẨU</h1>
        <p class="subtitle">Đặt lại mật khẩu của bạn trong 3 bước đơn giản</p>

        <div class="steps-container">
            <div class="step">
                <div class="step-circle active" id="circle-1">1</div>
                <div class="step-label active" id="label-1">Nhập email</div>
            </div>
            <div class="step">
                <div class="step-circle" id="circle-2">2</div>
                <div class="step-label" id="label-2">Xác thực</div>
            </div>
            <div class="step">
                <div class="step-circle" id="circle-3">3</div>
                <div class="step-label" id="label-3">Đặt lại</div>
            </div>
        </div>

        <div class="step-content active" id="step-1">
            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <p><strong>Hướng dẫn:</strong> Nhập địa chỉ email bạn đã đăng ký. Chúng tôi sẽ gửi mã xác thực để đặt lại mật khẩu.</p>
            </div>

            <div class="form-group">
                <label>Email đã đăng ký <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="email" id="email-input" placeholder="admin@fashionbox.vn" required>
                    <i class="fas fa-envelope input-icon"></i>
                </div>
            </div>

            <button class="btn-primary" id="btn-send-otp">
                <i class="fas fa-paper-plane"></i>
                Gửi mã xác thực
            </button>

            <div class="back-link">
                <a href="login.php"><i class="fas fa-arrow-left"></i> Quay lại đăng nhập</a>
            </div>
        </div>

        <div class="step-content" id="step-2">
            <div class="info-box success">
                <i class="fas fa-check-circle"></i>
                <p><strong>Kiểm tra email:</strong> Chúng tôi đã gửi mã xác thực 6 số đến email <span id="email-display"></span></p>
            </div>

            <div class="form-group">
                <label>Nhập mã xác thực</label>
                <div class="otp-container">
                    <input type="text" class="otp-input" maxlength="1" id="otp-1">
                    <input type="text" class="otp-input" maxlength="1" id="otp-2">
                    <input type="text" class="otp-input" maxlength="1" id="otp-3">
                    <input type="text" class="otp-input" maxlength="1" id="otp-4">
                    <input type="text" class="otp-input" maxlength="1" id="otp-5">
                    <input type="text" class="otp-input" maxlength="1" id="otp-6">
                </div>
            </div>

            <div class="resend-text">
                Không nhận được mã? <a class="resend-link" id="btn-resend">Gửi lại (<span id="countdown">5:00</span>)</a>
            </div>

            <button class="btn-primary" id="btn-verify-otp">
                <i class="fas fa-check"></i>
                Xác nhận mã
            </button>

            <div class="back-link">
                <a href="#" id="btn-back-step1"><i class="fas fa-arrow-left"></i> Thay đổi email</a>
            </div>
        </div>

        <div class="step-content" id="step-3">
            <div class="info-box warning">
                <i class="fas fa-exclamation-triangle"></i>
                <p><strong>Tạo mật khẩu mới:</strong> Mật khẩu phải có ít nhất 8 ký tự, bao gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</p>
            </div>

            <div class="form-group">
                <label>Mật khẩu mới <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" id="new-password" placeholder="Nhập mật khẩu mới" required>
                    <i class="fas fa-eye-slash input-icon" id="toggle-new"></i>
                </div>
            </div>

            <div class="form-group">
                <label>Xác nhận mật khẩu <span class="required">*</span></label>
                <div class="input-wrapper">
                    <input type="password" id="confirm-password" placeholder="Nhập lại mật khẩu" required>
                    <i class="fas fa-eye-slash input-icon" id="toggle-confirm"></i>
                </div>
            </div>

            <button class="btn-primary" id="btn-reset-password">
                <i class="fas fa-lock"></i>
                Đặt lại mật khẩu
            </button>
        </div>
    </div>

    <script src="forgot-password.js"></script>
</body>
</html>
