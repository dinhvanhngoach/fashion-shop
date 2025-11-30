let currentStep = 1;

// Event listeners
document.getElementById('btn-send-otp').addEventListener('click', goToStep2);
document.getElementById('btn-verify-otp').addEventListener('click', goToStep3);
document.getElementById('btn-reset-password').addEventListener('click', resetPassword);
document.getElementById('btn-resend').addEventListener('click', resendOTP);
document.getElementById('btn-back-step1').addEventListener('click', function (e) {
    e.preventDefault();
    goToStep1();
});
document.getElementById('toggle-new').addEventListener('click', function () {
    togglePassword('new-password', 'toggle-new');
});
document.getElementById('toggle-confirm').addEventListener('click', function () {
    togglePassword('confirm-password', 'toggle-confirm');
});

function goToStep1() {
    updateStep(1);
}

async function goToStep2() {
    const email = document.getElementById('email-input').value;
    if (!email) {
        alert('Vui lòng nhập email!');
        return;
    }

    const formData = new FormData();
    formData.append('email', email);

    try {
        const response = await fetch('send_otp.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            document.getElementById('email-display').textContent = email;

            if (result.debug_otp) {
                alert('Mã OTP của bạn: ' + result.debug_otp + '\n\n' + result.message);
            } else {
                alert(result.message);
            }

            updateStep(2);
            startCountdown();
            document.getElementById('otp-1').focus();
        } else {
            alert('Lỗi: ' + result.message);
        }
    } catch (error) {
        alert('Lỗi kết nối server!');
        console.error(error);
    }
}

async function goToStep3() {
    let otp = '';
    for (let i = 1; i <= 6; i++) {
        otp += document.getElementById('otp-' + i).value;
    }
    if (otp.length !== 6) {
        alert('Vui lòng nhập đầy đủ mã xác thực!');
        return;
    }

    const formData = new FormData();
    formData.append('otp', otp);

    try {
        const response = await fetch('verify_otp.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            alert(result.message);
            updateStep(3);
        } else {
            alert('Lỗi: ' + result.message);
        }
    } catch (error) {
        alert('Lỗi kết nối server!');
        console.error(error);
    }
}

function updateStep(step) {
    currentStep = step;

    document.querySelectorAll('.step-content').forEach(el => el.classList.remove('active'));
    document.getElementById('step-' + step).classList.add('active');

    for (let i = 1; i <= 3; i++) {
        const circle = document.getElementById('circle-' + i);
        const label = document.getElementById('label-' + i);

        circle.classList.remove('active', 'completed');
        label.classList.remove('active', 'completed');

        if (i < step) {
            circle.classList.add('completed');
            circle.innerHTML = '<i class="fas fa-check"></i>';
            label.classList.add('completed');
        } else if (i === step) {
            circle.classList.add('active');
            circle.textContent = i;
            label.classList.add('active');
        } else {
            circle.textContent = i;
        }
    }
}

const otpInputs = document.querySelectorAll('.otp-input');
otpInputs.forEach((input, index) => {
    input.addEventListener('input', function () {
        if (this.value.length === 1 && index < otpInputs.length - 1) {
            otpInputs[index + 1].focus();
        }
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && this.value === '' && index > 0) {
            otpInputs[index - 1].focus();
        }
    });
});

function startCountdown() {
    let seconds = 300;
    const countdownEl = document.getElementById('countdown');

    const interval = setInterval(() => {
        seconds--;
        const minutes = Math.floor(seconds / 60);
        const secs = seconds % 60;
        countdownEl.textContent = minutes + ':' + (secs < 10 ? '0' : '') + secs;

        if (seconds <= 0) {
            clearInterval(interval);
            countdownEl.textContent = '0:00';
        }
    }, 1000);
}

async function resendOTP() {
    const email = document.getElementById('email-input').value;

    const formData = new FormData();
    formData.append('email', email);

    try {
        const response = await fetch('send_otp.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            if (result.debug_otp) {
                alert('Mã OTP mới: ' + result.debug_otp + '\n\n' + result.message);
            } else {
                alert(result.message);
            }
            startCountdown();
        } else {
            alert('Lỗi: ' + result.message);
        }
    } catch (error) {
        alert('Lỗi kết nối server!');
        console.error(error);
    }
}

function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    }
}

async function resetPassword() {
    const newPass = document.getElementById('new-password').value;
    const confirmPass = document.getElementById('confirm-password').value;

    if (!newPass || !confirmPass) {
        alert('Vui lòng nhập đầy đủ mật khẩu!');
        return;
    }

    if (newPass !== confirmPass) {
        alert('Mật khẩu xác nhận không khớp!');
        return;
    }

    if (newPass.length < 8) {
        alert('Mật khẩu phải có ít nhất 8 ký tự!');
        return;
    }

    const formData = new FormData();
    formData.append('new_password', newPass);
    formData.append('confirm_password', confirmPass);

    try {
        const response = await fetch('process_reset_password.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {
            alert(result.message + '\n\nĐang chuyển về trang đăng nhập...');
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 1500);
        } else {
            alert('Lỗi: ' + result.message);
        }
    } catch (error) {
        alert('Lỗi kết nối server!');
        console.error(error);
    }
}
