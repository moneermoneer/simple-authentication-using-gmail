<?php
// Enable errors
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// MySQL connection
$pdo = new PDO("mysql:host=localhost;dbname=otp_auth_system", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// PHPMailer manual include
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';
use PHPMailer\PHPMailer\PHPMailer;

// Handle AJAX
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'send_otp') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            echo json_encode(['status'=>0,'message'=>'Email and password required']);
            exit;
        }

        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['status'=>0,'message'=>'Email already registered']);
            exit;
        }

        $otp = rand(100000,999999);
        $_SESSION['otp'] = $otp;
        $_SESSION['email'] = $email;
        $_SESSION['password'] = $password;
        $_SESSION['otp_expire'] = time() + 300; // 5 minutes

        // Send OTP via Gmail
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'youremail@gmail.com'; // Your Gmail
            $mail->Password = 'enter your gmail app code';       // Gmail App Password
            $mail->SMTPSecure = 'tls';
            $mail->Port = 587;

            $mail->setFrom('moneerlehaaz@gmail.com','OTP Auth');
            $mail->addAddress($email);
            $mail->Subject = 'Your OTP Code';
            $mail->Body = "Your OTP is: $otp. It will expire in 5 minutes.";
            $mail->send();

            echo json_encode(['status'=>1,'message'=>"OTP sent to your email"]);
        } catch (Exception $e) {
            echo json_encode(['status'=>0,'message'=>"Mailer failed: ".$e->getMessage()]);
        }
        exit;
    }

    if ($action === 'verify_otp') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $otp = $_POST['otp'] ?? '';

        if (!isset($_SESSION['otp']) || time() > $_SESSION['otp_expire']) {
            echo json_encode(['status'=>0,'message'=>'OTP expired. Please generate again.']);
            exit;
        }

        if ($otp != $_SESSION['otp'] || $email != $_SESSION['email'] || $password != $_SESSION['password']) {
            echo json_encode(['status'=>0,'message'=>'Invalid OTP or credentials']);
            exit;
        }

        // Save user
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email,password) VALUES (?,?)");
        $stmt->execute([$email,$hashed]);

        unset($_SESSION['otp'], $_SESSION['otp_expire'], $_SESSION['email'], $_SESSION['password']);

        echo json_encode(['status'=>1,'message'=>'Account created successfully']);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure OTP Authentication</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .auth-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .auth-header h1 {
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .auth-header p {
            opacity: 0.9;
            font-size: 16px;
        }

        .auth-body {
            padding: 40px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .form-input:focus {
            outline: none;
            border-color: #667eea;
            background: white;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-input::placeholder {
            color: #aaa;
        }

        .btn {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(76, 175, 80, 0.4);
        }

        #otpBox {
            background: #f0f7ff;
            border-radius: 15px;
            padding: 25px;
            margin-top: 25px;
            border: 2px dashed #667eea;
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .otp-title {
            color: #667eea;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .otp-title::before {
            content: "🔒";
            font-size: 20px;
        }

        .message {
            margin-top: 20px;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            font-weight: 500;
            display: none;
            animation: fadeIn 0.3s ease-out;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }

        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
            display: block;
        }

        .timer {
            text-align: center;
            margin-top: 15px;
            color: #666;
            font-size: 14px;
            font-weight: 500;
        }

        .timer span {
            color: #e74c3c;
            font-weight: 600;
        }

        .password-strength {
            height: 4px;
            background: #eee;
            border-radius: 2px;
            margin-top: 5px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-weak { background: #e74c3c; width: 33%; }
        .strength-medium { background: #f39c12; width: 66%; }
        .strength-strong { background: #27ae60; width: 100%; }

        .input-icon {
            position: relative;
        }

        .input-icon input {
            padding-left: 45px;
        }

        .input-icon::before {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 20px;
            z-index: 2;
        }

        .email-icon::before { content: "📧"; }
        .lock-icon::before { content: "🔐"; }
        .key-icon::before { content: "🔑"; }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 18px;
        }

        @media (max-width: 480px) {
            .auth-container {
                border-radius: 15px;
            }
            
            .auth-body {
                padding: 30px 20px;
            }
            
            .auth-header {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <h1>Secure Sign Up</h1>
            <p>OTP Verification Required</p>
        </div>
        
        <div class="auth-body">
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <div class="input-icon email-icon">
                    <input type="email" id="email" class="form-input" placeholder="Enter your email address">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Password</label>
                <div class="input-icon lock-icon">
                    <input type="password" id="password" class="form-input" placeholder="Create a strong password">
                    <button type="button" class="password-toggle" onclick="togglePassword()">👁️</button>
                </div>
                <div class="password-strength">
                    <div class="strength-bar" id="strengthBar"></div>
                </div>
            </div>
            
            <button id="createBtn" class="btn btn-primary">
                <span>Send OTP</span>
                <span>📤</span>
            </button>
            
            <div id="otpBox" style="display:none;">
                <div class="otp-title">Enter Verification Code</div>
                <div class="form-group">
                    <label class="form-label">6-digit OTP</label>
                    <div class="input-icon key-icon">
                        <input type="text" id="otp" class="form-input" placeholder="Enter OTP sent to your email" maxlength="6">
                    </div>
                </div>
                
                <div class="timer">
                    OTP expires in: <span id="countdown">05:00</span>
                </div>
                
                <button id="verifyBtn" class="btn btn-success" style="margin-top: 20px;">
                    <span>Verify & Create Account</span>
                    <span>✅</span>
                </button>
            </div>
            
            <div id="msg" class="message"></div>
        </div>
    </div>

    <script>
        let countdownInterval;
        let otpExpiryTime = 0;

        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleBtn = document.querySelector('.password-toggle');
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleBtn.textContent = '👁️‍🗨️';
            } else {
                passwordField.type = 'password';
                toggleBtn.textContent = '👁️';
            }
        }

        function updatePasswordStrength() {
            const password = document.getElementById('password').value;
            const strengthBar = document.getElementById('strengthBar');
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            strengthBar.className = 'strength-bar';
            if (password.length === 0) {
                strengthBar.style.width = '0%';
            } else if (strength <= 1) {
                strengthBar.classList.add('strength-weak');
            } else if (strength <= 3) {
                strengthBar.classList.add('strength-medium');
            } else {
                strengthBar.classList.add('strength-strong');
            }
        }

        function startCountdown(duration) {
            clearInterval(countdownInterval);
            let timer = duration, minutes, seconds;
            
            const updateTimer = () => {
                minutes = parseInt(timer / 60, 10);
                seconds = parseInt(timer % 60, 10);
                
                minutes = minutes < 10 ? "0" + minutes : minutes;
                seconds = seconds < 10 ? "0" + seconds : seconds;
                
                document.getElementById('countdown').textContent = minutes + ":" + seconds;
                
                if (--timer < 0) {
                    clearInterval(countdownInterval);
                    showMessage('OTP has expired. Please request a new one.', 'error');
                }
            };
            
            updateTimer();
            countdownInterval = setInterval(updateTimer, 1000);
        }

        function showMessage(text, type = 'info') {
            const msg = document.getElementById('msg');
            msg.textContent = text;
            msg.className = 'message ' + type;
            
            if (type === 'success') {
                setTimeout(() => {
                    msg.style.display = 'none';
                }, 5000);
            }
        }

        window.onload = function() {
            const email = document.getElementById("email");
            const password = document.getElementById("password");
            const otp = document.getElementById("otp");
            const msg = document.getElementById("msg");
            const otpBox = document.getElementById("otpBox");

            // Update password strength in real-time
            password.addEventListener('input', updatePasswordStrength);

            document.getElementById("createBtn").onclick = function() {
                if (!email.value || !password.value) {
                    showMessage('Please fill in both email and password', 'error');
                    return;
                }
                
                if (password.value.length < 6) {
                    showMessage('Password must be at least 6 characters long', 'error');
                    return;
                }

                showMessage('Sending OTP to your email...', 'info');
                
                const form = new FormData();
                form.append('action', 'send_otp');
                form.append('email', email.value);
                form.append('password', password.value);

                fetch('index.php', {
                    method: 'POST',
                    body: form
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status == 1) {
                        showMessage(data.message, 'success');
                        otpBox.style.display = "block";
                        otpExpiryTime = Date.now() + 300000; // 5 minutes
                        startCountdown(300); // 5 minutes in seconds
                        setTimeout(() => {
                            otp.focus();
                        }, 300);
                    } else {
                        showMessage(data.message, 'error');
                    }
                })
                .catch(err => {
                    console.log(err);
                    showMessage('Network error. Please try again.', 'error');
                });
            };

            document.getElementById("verifyBtn").onclick = function() {
                if (!otp.value || otp.value.length !== 6) {
                    showMessage('Please enter a valid 6-digit OTP', 'error');
                    return;
                }

                showMessage('Verifying OTP...', 'info');
                
                const form = new FormData();
                form.append('action', 'verify_otp');
                form.append('email', email.value);
                form.append('password', password.value);
                form.append('otp', otp.value);

                fetch('index.php', {
                    method: 'POST',
                    body: form
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status == 1) {
                        showMessage(data.message, 'success');
                        clearInterval(countdownInterval);
                        setTimeout(() => {
                            otpBox.style.display = "none";
                            email.value = password.value = otp.value = '';
                            document.getElementById('strengthBar').style.width = '0%';
                            showMessage('You can now log in with your credentials!', 'success');
                        }, 2000);
                    } else {
                        showMessage(data.message, 'error');
                    }
                })
                .catch(err => {
                    console.log(err);
                    showMessage('Verification failed. Please try again.', 'error');
                });
            };

            // Enter key support
            document.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    if (otpBox.style.display === 'none' || otpBox.style.display === '') {
                        document.getElementById('createBtn').click();
                    } else {
                        document.getElementById('verifyBtn').click();
                    }
                }
            });
        };
    </script>
</body>
</html>