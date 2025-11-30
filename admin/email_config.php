<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cấu hình SMTP - BẠN CẦN ĐIỀN THÔNG TIN NÀY
define('SMTP_HOST', 'smtp.gmail.com');  // Gmail SMTP
define('SMTP_PORT', 587);                // Port TLS
define('SMTP_USERNAME', 'hoalanrung44@gmail.com');  // Email của bạn
define('SMTP_PASSWORD', 'zeux tqkf hspa qvbf');     // App Password của Gmail
define('SMTP_FROM_EMAIL', 'hoalanrung44@gmail.com');
define('SMTP_FROM_NAME', 'FashionBox Admin');

// Hàm gửi email (dùng mail() function của PHP)
function sendEmail($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>' . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

// Hàm gửi email với PHPMailer (tốt hơn, cần cài đặt PHPMailer)
function sendEmailWithPHPMailer($to, $subject, $htmlMessage) {
    // Kiểm tra xem PHPMailer đã được cài đặt chưa
    $phpmailerPath = __DIR__ . '/vendor/src/PHPMailer.php';
    
    if (!file_exists($phpmailerPath)) {
        // Nếu chưa có PHPMailer, dùng mail() thay thế
        return sendEmail($to, $subject, $htmlMessage);
    }
    
    // Load PHPMailer manually
    require_once __DIR__ . '/vendor/src/PHPMailer.php';
    require_once __DIR__ . '/vendor/src/SMTP.php';
    require_once __DIR__ . '/vendor/src/Exception.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Cấu hình SMTP
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        
        // Người gửi và người nhận
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);
        
        // Nội dung email
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlMessage;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}

// Hàm tạo mã OTP ngẫu nhiên 6 số
function generateOTP() {
    return str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Hàm lưu OTP vào session
function saveOTP($email, $otp) {
    $_SESSION['otp_email'] = $email;
    $_SESSION['otp_code'] = $otp;
    $_SESSION['otp_time'] = time();
    $_SESSION['otp_verified'] = false;
}

// Hàm xác thực OTP
function verifyOTP($otp) {
    if (!isset($_SESSION['otp_code']) || !isset($_SESSION['otp_time'])) {
        return false;
    }
    
    // Kiểm tra OTP hết hạn (5 phút)
    if (time() - $_SESSION['otp_time'] > 300) {
        return false;
    }
    
    // Kiểm tra mã OTP
    if ($_SESSION['otp_code'] === $otp) {
        $_SESSION['otp_verified'] = true;
        return true;
    }
    
    return false;
}

// Template email HTML
function getOTPEmailTemplate($otp) {
    return '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
            .content { padding: 30px; }
            .otp-box { background: #f8f9fa; border: 2px dashed #667eea; border-radius: 10px; padding: 20px; text-align: center; margin: 20px 0; }
            .otp-code { font-size: 36px; font-weight: bold; color: #667eea; letter-spacing: 8px; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>🔐 Mã Xác Thực OTP</h1>
                <p>FashionBox Admin - Đặt Lại Mật Khẩu</p>
            </div>
            <div class="content">
                <p>Xin chào,</p>
                <p>Bạn đã yêu cầu đặt lại mật khẩu cho tài khoản FashionBox Admin.</p>
                <p>Đây là mã xác thực OTP của bạn:</p>
                
                <div class="otp-box">
                    <div class="otp-code">' . $otp . '</div>
                </div>
                
                <p><strong>Lưu ý:</strong></p>
                <ul>
                    <li>Mã OTP có hiệu lực trong <strong>5 phút</strong></li>
                    <li>Không chia sẻ mã này với bất kỳ ai</li>
                    <li>Nếu bạn không yêu cầu đặt lại mật khẩu, vui lòng bỏ qua email này</li>
                </ul>
            </div>
            <div class="footer">
                <p>© 2024 FashionBox Admin. All rights reserved.</p>
                <p>Email này được gửi tự động, vui lòng không trả lời.</p>
            </div>
        </div>
    </body>
    </html>
    ';
}
?>
