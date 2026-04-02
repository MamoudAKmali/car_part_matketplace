<?php
// الاتصال بقاعدة البيانات
$servername = "localhost";
$usernameDB = "root"; 
$passwordDB = ""; 
$dbname = "car_parts_market"; 

$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);

// فحص الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

$success_message = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $fullname = trim($_POST["fullname"]);
    $contact = trim($_POST["contact"]);
    $password = password_hash($_POST["password"], PASSWORD_DEFAULT);
    $account_type = isset($_POST["account_type"]) ? $_POST["account_type"] : "buyer"; 

    // ✅ التحقق من أن اسم المستخدم غير مكرر
    $checkUser = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $checkUser->bind_param("s", $username);
    $checkUser->execute();
    $checkUser->store_result();

    if ($checkUser->num_rows > 0) {
        $error_message = "❌ اسم المستخدم '$username' مستخدم مسبقًا. اختر اسمًا آخر.";
    }
    $checkUser->close();

    // ✅ التحقق من أن البريد الإلكتروني غير مكرر
    if (empty($error_message)) {
        $checkEmail = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        $checkEmail->store_result();

        if ($checkEmail->num_rows > 0) {
            $error_message = "❌ البريد الإلكتروني '$email' مستخدم مسبقًا. جرّب بريدًا آخر.";
        }
        $checkEmail->close();
    }

    // ✅ إذا كل شيء تمام → إضافة المستخدم
    if (empty($error_message)) {
        $stmt = $conn->prepare("INSERT INTO users (username, email, fullname, contact, password, account_type) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $username, $email, $fullname, $contact, $password, $account_type);

        if ($stmt->execute()) {
            $success_message = "✅ تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول.";
        } else {
            $error_message = "❌ خطأ: " . $stmt->error;
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب جديد - PartGo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tajawal', sans-serif;
        }

        :root {
            --primary-color: #e74c3c;
            --secondary-color: #2c3e50;
            --accent-color: #3498db;
            --light-color: #f8f9fa;
            --dark-color: #333;
            --shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            --gradient: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        /* شريط التنقل */
        header {
            background-color: #fff;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        header.scrolled {
            padding: 5px 0;
            background-color: rgba(255, 255, 255, 0.95);
        }
        
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            transition: all 0.3s ease;
            max-width: 1200px;
            margin: 0 auto;
            width: 90%;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo-icon {
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gradient);
            border-radius: 12px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
            transition: all 0.3s ease;
            flex-shrink: 0;
        }
        
        .logo-icon::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.2), transparent);
            transform: translateX(-100%);
            transition: transform 0.6s ease;
        }
        
        .logo:hover .logo-icon::before {
            transform: translateX(100%);
        }
        
        .logo:hover .logo-icon {
            transform: rotate(5deg) scale(1.05);
        }
        
        .logo-text {
            display: flex;
            flex-direction: column;
        }
        
        .logo-main {
            font-size: 24px;
            font-weight: 800;
            color: var(--secondary-color);
            line-height: 1;
        }
        
        .logo-sub {
            font-size: 12px;
            color: var(--primary-color);
            font-weight: 600;
            letter-spacing: 1px;
            margin-top: 2px;
        }
        
        .nav-links {
            display: flex;
            list-style: none;
            align-items: center;
            gap: 20px;
        }
        
        .nav-links a {
            text-decoration: none;
            color: var(--secondary-color);
            font-weight: 500;
            transition: color 0.3s;
            position: relative;
            padding: 5px 0;
        }
        
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 0;
            height: 2px;
            background: var(--gradient);
            transition: width 0.3s ease;
        }
        
        .nav-links a:hover::after {
            width: 100%;
        }
        
        .nav-links a:hover {
            color: var(--primary-color);
        }

        /* زر تغيير اللغة */
        .language-switcher {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 25px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 500;
        }

        .language-switcher:hover {
            border-color: var(--primary-color);
            box-shadow: 0 2px 8px rgba(231, 76, 60, 0.2);
        }

        .language-switcher i {
            color: var(--primary-color);
        }

        .mobile-menu {
            display: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--secondary-color);
        }

        /* تنسيقات صفحة التسجيل */
        body {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 100vh;
            color: var(--secondary-color);
        }

        .registration-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: calc(100vh - 80px);
            padding: 40px 20px;
        }

        .container {
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 40px;
            max-width: 500px;
            width: 100%;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .container::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 5px;
            background: var(--gradient);
        }

        .logo-section {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-small {
            background: var(--gradient);
            color: white;
            width: 80px;
            height: 80px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
            position: relative;
            overflow: hidden;
        }

        .logo-small::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.2), transparent);
            transform: translateX(-100%);
            transition: transform 0.6s ease;
        }

        .logo-small:hover::before {
            transform: translateX(100%);
        }

        .brand-name {
            font-size: 28px;
            color: var(--secondary-color);
            font-weight: 800;
        }

        .brand-name span {
            color: var(--primary-color);
        }

        .tagline {
            color: #7f8c8d;
            margin-top: 5px;
            font-size: 14px;
        }

        .language-selector {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: white;
            cursor: pointer;
            margin-bottom: 20px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .language-selector:hover {
            border-color: var(--primary-color);
        }

        h1 {
            text-align: center;
            color: var(--secondary-color);
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: 700;
            position: relative;
            padding-bottom: 15px;
        }

        h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 50%;
            transform: translateX(50%);
            width: 80px;
            height: 3px;
            background: var(--gradient);
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-size: 14px;
            font-weight: 500;
        }

        input[type="text"],
        input[type="tel"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            direction: rtl;
            background: #f8f9fa;
        }

        input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
            background: white;
        }

        .radio-group {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 10px;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .radio-option:hover {
            border-color: var(--primary-color);
        }

        .radio-option.selected {
            border-color: var(--primary-color);
            background: rgba(231, 76, 60, 0.05);
        }

        input[type="radio"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .submit-btn {
            width: 100%;
            padding: 16px;
            background: var(--gradient);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 10px;
            position: relative;
            overflow: hidden;
        }

        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 0%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: all 0.5s ease;
        }

        .submit-btn:hover::before {
            width: 100%;
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(231, 76, 60, 0.4);
        }

        .login-link {
            text-align: center;
            margin-top: 25px;
            color: #64748b;
            font-size: 15px;
        }

        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .footer-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
        }

        .footer-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
        }

        .footer-link a:hover {
            text-decoration: underline;
        }

        .message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
        }

        .success {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
            border: 1px solid rgba(46, 204, 113, 0.3);
        }

        .error {
            background: rgba(231, 76, 60, 0.1);
            color: #c0392b;
            border: 1px solid rgba(231, 76, 60, 0.3);
        }

        .password-strength {
            margin-top: 5px;
            height: 5px;
            border-radius: 5px;
            background: #e2e8f0;
            overflow: hidden;
        }

        .strength-meter {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
        }

        .weak { width: 30%; background: #e74c3c; }
        .medium { width: 60%; background: #f39c12; }
        .strong { width: 100%; background: #27ae60; }

        .password-hint {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }

        /* التجاوبية */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                right: 0;
                width: 100%;
                background-color: white;
                flex-direction: column;
                padding: 20px;
                box-shadow: var(--shadow);
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .nav-links li {
                margin: 10px 0;
            }
            
            .mobile-menu {
                display: block;
            }

            .container {
                padding: 30px 20px;
            }
            
            .radio-group {
                flex-direction: column;
                gap: 10px;
            }

            .registration-container {
                padding: 20px 10px;
            }
            
            .logo-text {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- الهيدر -->
    <header>
        <nav>
            <a href="index.php" class="logo">
                <div class="logo-container">
                    <div class="logo-icon">
                        <img src="Auto_part_go.jpg" alt="" style="width: inherit;" >

                    </div>
                    <div class="logo-text">
                        <div class="logo-main">PartGo</div>
                        <div class="logo-sub">AUTO PARTS</div>
                    </div>
                </div>
            </a>
            
            <ul class="nav-links">
                <li><a href="index.php">الرئيسية</a></li>
                <li><a href="products.php">قطع الغيار</a></li>
                <li><a href="about.php">عن المنصة</a></li>
                <li><a href="contact.php">اتصل بنا</a></li>
                <li><a href="login.php">تسجيل الدخول</a></li>
            </ul>

            <div class="language-switcher">
                <i class="fas fa-globe"></i>
                <span>العربية</span>
            </div>

            <div class="mobile-menu">
                <i class="fas fa-bars"></i>
            </div>
        </nav>
    </header>

    <!-- قسم التسجيل -->
    <div class="registration-container">
        <div class="container">
            <div class="logo-section">
                <div class="logo-small">
                     <img src="Auto_part_go.jpg" alt="" style="width: inherit;" >

                </div>
                <div class="brand-name">PartGo | <span>سوق قطع الغيار</span></div>
                <div class="tagline">منصة قطع غيار السيارات الرائدة</div>
            </div>

            <div class="language-selector">
                <span>🌐</span>
                <span>العربية</span>
            </div>

            <h1>إنشاء حساب جديد</h1>

            <?php if (!empty($success_message)): ?>
                <div class="message success"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="message error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <form method="POST" id="registrationForm">
                <div class="form-group">
                    <label for="fullname">الاسم الكامل</label>
                    <input type="text" id="fullname" name="fullname" required>
                </div>

                <div class="form-group">
                    <label for="username">اسم المستخدم</label>
                    <input type="text" id="username" name="username" required>
                </div>

                <div class="form-group">
                    <label for="contact">رقم الجوال</label>
                    <input type="tel" id="contact" name="contact" required>
                </div>

                <div class="form-group">
                    <label for="email">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label>نوع الحساب</label>
                    <div class="radio-group">
                        <div class="radio-option" id="buyerOption">
                            <input type="radio" id="buyer" name="account_type" value="buyer" checked>
                            <label for="buyer">مشتري</label>
                        </div>
                        <div class="radio-option" id="sellerOption">
                            <input type="radio" id="seller" name="account_type" value="seller">
                            <label for="seller">بائع</label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">كلمة المرور</label>
                    <input type="password" id="password" name="password" required>
                    <div class="password-strength">
                        <div class="strength-meter" id="passwordStrength"></div>
                    </div>
                    <div class="password-hint">كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل</div>
                </div>

                <button type="submit" class="submit-btn">إنشاء حساب</button>

                <div class="login-link">
                    لديك حساب؟ <a href="login.php">تسجيل الدخول</a>
                </div>

                <div class="footer-link">
                    <a href="index.php">العودة إلى الرئيسية</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // تفعيل القائمة المتنقلة
        const mobileMenu = document.querySelector('.mobile-menu');
        const navLinks = document.querySelector('.nav-links');

        mobileMenu.addEventListener('click', () => {
            navLinks.classList.toggle('active');
        });

        // تفعيل تأثيرات اختيار نوع الحساب
        const buyerOption = document.getElementById('buyerOption');
        const sellerOption = document.getElementById('sellerOption');
        const buyerRadio = document.getElementById('buyer');
        const sellerRadio = document.getElementById('seller');

        function updateSelection() {
            if (buyerRadio.checked) {
                buyerOption.classList.add('selected');
                sellerOption.classList.remove('selected');
            } else {
                sellerOption.classList.add('selected');
                buyerOption.classList.remove('selected');
            }
        }

        buyerOption.addEventListener('click', () => {
            buyerRadio.checked = true;
            updateSelection();
        });

        sellerOption.addEventListener('click', () => {
            sellerRadio.checked = true;
            updateSelection();
        });

        // تحديث التحديد الأولي
        updateSelection();

        // مؤشر قوة كلمة المرور
        const passwordInput = document.getElementById('password');
        const strengthMeter = document.getElementById('passwordStrength');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;

            // تحقق من طول كلمة المرور
            if (password.length >= 8) strength += 1;
            
            // تحقق من وجود أحرف كبيرة وصغيرة
            if (password.match(/([a-z].*[A-Z])|([A-Z].*[a-z])/)) strength += 1;
            
            // تحقق من وجود أرقام
            if (password.match(/([0-9])/)) strength += 1;
            
            // تحقق من وجود رموز خاصة
            if (password.match(/([!,%,&,@,#,$,^,*,?,_,~])/)) strength += 1;

            // تحديث مؤشر القوة
            strengthMeter.className = 'strength-meter';
            if (password.length > 0) {
                if (strength <= 1) {
                    strengthMeter.classList.add('weak');
                } else if (strength <= 3) {
                    strengthMeter.classList.add('medium');
                } else {
                    strengthMeter.classList.add('strong');
                }
            }
        });

        // رسالة تأكيد عند إرسال النموذج
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            
            if (password.length < 8) {
                e.preventDefault();
                alert('كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل');
                return false;
            }
            
            // إذا لم تكن هناك أخطاء، يتم إرسال النموذج
            return true;
        });

        // إضافة تأثير التمرير للهيدر
        window.addEventListener('scroll', function() {
            const header = document.querySelector('header');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });
    </script>
</body>
</html>