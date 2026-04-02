<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PartGo | سوق قطع الغيار</title>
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
        
        body {
            background-color: var(--light-color);
            color: var(--dark-color);
            line-height: 1.6;
            overflow-x: hidden;
        }

        body[dir="ltr"] {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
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
        }
        
        .nav-links li {
            margin-right: 20px;
            position: relative;
        }

        body[dir="ltr"] .nav-links li {
            margin-right: 0;
            margin-left: 20px;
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

        body[dir="ltr"] .nav-links a::after {
            right: auto;
            left: 0;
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

        .language-options {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: var(--shadow);
            min-width: 120px;
            z-index: 1000;
            margin-top: 5px;
        }

        body[dir="ltr"] .language-options {
            right: auto;
            left: 0;
        }

        .language-switcher.active .language-options {
            display: block;
        }

        .language-option {
            padding: 10px 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            border-bottom: 1px solid #f1f3f4;
        }

        .language-option:last-child {
            border-bottom: none;
        }

        .language-option:hover {
            background: #f8f9fa;
            color: var(--primary-color);
        }

        .language-option.active {
            background: var(--gradient);
            color: white;
        }

        .language-option.active i {
            color: white;
        }
        
        .mobile-menu {
            display: none;
            font-size: 24px;
            cursor: pointer;
            color: var(--secondary-color);
        }
        
        /* قسم البطل */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 150px 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            background: linear-gradient(45deg, rgba(231, 76, 60, 0.3), rgba(52, 152, 219, 0.3));
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            animation: fadeInUp 1s ease;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .hero h1 {
            font-size: 52px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.5);
            font-weight: 800;
        }
        
        .hero p {
            font-size: 20px;
            margin-bottom: 30px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }
        
        .btn {
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 0%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: all 0.5s ease;
            z-index: -1;
        }

        body[dir="ltr"] .btn::before {
            right: auto;
            left: 0;
        }
        
        .btn:hover::before {
            width: 100%;
        }
        
        .btn-primary {
            background: var(--gradient);
            color: white;
            border: none;
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(231, 76, 60, 0.6);
        }
        
        .btn-secondary {
            background-color: transparent;
            color: white;
            border: 2px solid white;
        }
        
        .btn-secondary:hover {
            background-color: white;
            color: var(--secondary-color);
            transform: translateY(-5px);
        }
        
        /* قسم الإحصائيات */
        .stats {
            background-color: #fff;
            padding: 80px 0;
            text-align: center;
        }
        
        .stats-container {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 30px;
        }
        
        .stat-item {
            flex: 1;
            min-width: 200px;
            padding: 20px;
            transition: all 0.3s ease;
            border-radius: 10px;
            position: relative;
            overflow: hidden;
        }
        
        .stat-item::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.05), rgba(52, 152, 219, 0.05));
            z-index: -1;
            transform: scale(0);
            transition: transform 0.3s ease;
        }
        
        .stat-item:hover::before {
            transform: scale(1);
        }
        
        .stat-item:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow);
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 10px;
            display: block;
        }
        
        .stat-text {
            font-size: 18px;
            color: var(--secondary-color);
        }
        
        /* قسم الميزات */
        .features {
            padding: 80px 0;
            background-color: var(--light-color);
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title h2 {
            font-size: 36px;
            color: var(--secondary-color);
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
            font-weight: 700;
        }
        
        .section-title h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            right: 50%;
            transform: translateX(50%);
            width: 80px;
            height: 3px;
            background: var(--gradient);
        }

        body[dir="ltr"] .section-title h2::after {
            right: 50%;
            transform: translateX(50%);
        }
        
        .section-title p {
            font-size: 18px;
            color: #7f8c8d;
            max-width: 700px;
            margin: 0 auto;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }
        
        .feature-card {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 5px;
            background: var(--gradient);
            transform: scaleX(0);
            transform-origin: left;
            transition: transform 0.3s ease;
        }

        body[dir="ltr"] .feature-card::before {
            right: auto;
            left: 0;
            transform-origin: right;
        }
        
        .feature-card:hover::before {
            transform: scaleX(1);
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
        }
        
        .feature-icon {
            font-size: 40px;
            margin-bottom: 20px;
            display: inline-block;
            transition: all 0.3s ease;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .feature-card:hover .feature-icon {
            transform: scale(1.2) rotate(10deg);
        }
        
        .feature-card h3 {
            font-size: 22px;
            margin-bottom: 15px;
            color: var(--secondary-color);
            font-weight: 700;
        }
        
        .feature-card p {
            color: #7f8c8d;
        }

        /* قسم كيفية العمل */
        .how-it-works {
            padding: 80px 0;
            background-color: white;
        }

        .steps-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .step-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: all 0.3s ease;
            border-top: 4px solid var(--primary-color);
            position: relative;
        }

        .step-number {
            position: absolute;
            top: -20px;
            right: 50%;
            transform: translateX(50%);
            width: 40px;
            height: 40px;
            background: var(--gradient);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

        .step-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .step-icon {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--primary-color);
        }

        .step-card h3 {
            color: var(--secondary-color);
            margin-bottom: 15px;
            font-size: 20px;
        }

        .step-card p {
            color: #7f8c8d;
            line-height: 1.6;
        }
        
        /* التذييل */
        footer {
            background-color: var(--secondary-color);
            color: white;
            padding: 50px 0 20px;
        }
        
        .footer-content {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .footer-section {
            flex: 1;
            min-width: 250px;
        }
        
        .footer-section h3 {
            font-size: 20px;
            margin-bottom: 20px;
            position: relative;
            padding-bottom: 10px;
            font-weight: 700;
        }
        
        .footer-section h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 0;
            width: 50px;
            height: 2px;
            background: var(--gradient);
        }

        body[dir="ltr"] .footer-section h3::after {
            right: auto;
            left: 0;
        }
        
        .footer-links {
            list-style: none;
        }
        
        .footer-links li {
            margin-bottom: 10px;
            transition: transform 0.3s ease;
        }
        
        .footer-links li:hover {
            transform: translateX(-5px);
        }

        body[dir="ltr"] .footer-links li:hover {
            transform: translateX(5px);
        }
        
        .footer-links a {
            color: #bdc3c7;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: var(--primary-color);
        }
        
        .social-icons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .social-icons a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            color: white;
            transition: all 0.3s ease;
        }
        
        .social-icons a:hover {
            background: var(--gradient);
            transform: translateY(-5px);
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 14px;
            color: #bdc3c7;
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

            body[dir="ltr"] .nav-links {
                right: auto;
                left: 0;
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
            
            .hero h1 {
                font-size: 36px;
            }
            
            .hero p {
                font-size: 18px;
            }
            
            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 250px;
                margin-bottom: 10px;
            }
            
            .stats-container {
                flex-direction: column;
            }

            .steps-container {
                grid-template-columns: 1fr;
            }

            .language-switcher {
                margin-top: 10px;
            }
            
            .logo-text {
                display: none;
            }
        }
        
        /* تأثيرات إضافية */
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        
        @keyframes floating {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        
        /* شريط التقدم */
        .progress-bar {
            position: fixed;
            top: 0;
            right: 0;
            width: 0%;
            height: 3px;
            background: var(--gradient);
            z-index: 1001;
            transition: width 0.2s ease;
        }

        body[dir="ltr"] .progress-bar {
            right: auto;
            left: 0;
        }
        
        /* زر العودة للأعلى */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            left: 30px;
            width: 50px;
            height: 50px;
            background: var(--gradient);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 999;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        body[dir="ltr"] .back-to-top {
            left: auto;
            right: 30px;
        }
        
        .back-to-top.active {
            opacity: 1;
            visibility: visible;
        }
        
        .back-to-top:hover {
            transform: translateY(-5px);
        }
        
        /* تأثيرات الجسيمات */
        .particles {
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }
        
        .particle {
            position: absolute;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            animation: float 15s infinite linear;
        }
        
        @keyframes float {
            0% {
                transform: translateY(100vh) rotate(0deg);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-100px) rotate(360deg);
                opacity: 0;
            }
        }
    </style>
</head>
<body>
    <!-- شريط التقدم -->
    <div class="progress-bar"></div>
    
    <!-- زر العودة للأعلى -->
    <div class="back-to-top">
        <i class="fas fa-arrow-up"></i>
    </div>
    
    <!-- شريط التنقل -->
    <header>
        <div class="container">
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
                    <li><a href="index.php" data-ar="الرئيسية" data-en="Home">الرئيسية</a></li>
                    <li><a href="contact.php" data-ar="تواصل معنا" data-en="Contact Us">تواصل معنا</a></li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li><a href="dashboard.php" data-ar="لوحة التحكم" data-en="Dashboard">لوحة التحكم</a></li>
                        <li><a href="logout.php" data-ar="تسجيل الخروج" data-en="Logout">تسجيل الخروج</a></li>
                    <?php else: ?>
                        <li><a href="login.php" data-ar="تسجيل الدخول" data-en="Login">تسجيل الدخول</a></li>
                        <li><a href="register.php" data-ar="إنشاء حساب" data-en="Register">إنشاء حساب</a></li>
                    <?php endif; ?>
                    <li>
                        <div class="language-switcher" id="languageSwitcher">
                            <i class="fas fa-globe"></i>
                            <span data-ar="العربية" data-en="English">العربية</span>
                            <i class="fas fa-chevron-down"></i>
                            <div class="language-options">
                                <div class="language-option active" data-lang="ar">
                                    <i class="fas fa-check"></i>
                                    <span>العربية</span>
                                </div>
                                <div class="language-option" data-lang="en">
                                    <i class="fas fa-check"></i>
                                    <span>English</span>
                                </div>
                            </div>
                        </div>
                    </li>
                </ul>
                <div class="mobile-menu">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <!-- قسم البطل -->
    <section class="hero">
        <div class="particles" id="particles"></div>
        <div class="container">
            <div class="hero-content">
                <h1 class="floating" data-ar="PartGo | سوق قطع الغيار" data-en="PartGo | AutoParts Market">PartGo | سوق قطع الغيار</h1>
                <p data-ar="المنصة الأولى للربط بين طلبات المشترين وعروض البائعين لقطع غيار السيارات" data-en="The premier platform connecting buyer requests with seller offers for auto parts">المنصة الأولى للربط بين طلبات المشترين وعروض البائعين لقطع غيار السيارات</p>
                <div class="cta-buttons">
                    <a href="login.php?type=buyer" class="btn btn-primary" data-ar="أنا مشتري" data-en="I'm a Buyer">أنا مشتري</a>
                    <a href="login.php?type=seller" class="btn btn-secondary" data-ar="أنا بائع" data-en="I'm a Seller">أنا بائع</a>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم الإحصائيات -->
    <section class="stats">
        <div class="container">
            <div class="stats-container">
                <div class="stat-item">
                    <span class="stat-number" data-count="75000">0</span>
                    <div class="stat-text" data-ar="طلب مكتمل" data-en="Completed Orders">طلب مكتمل</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="15000">0</span>
                    <div class="stat-text" data-ar="بائع موثوق" data-en="Trusted Sellers">بائع موثوق</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="50000">0</span>
                    <div class="stat-text" data-ar="مشتري نشط" data-en="Active Buyers">مشتري نشط</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="98">0</span>
                    <div class="stat-text" data-ar="رضا العملاء %" data-en="Customer Satisfaction">رضا العملاء %</div>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم كيفية العمل -->
    <section class="how-it-works">
        <div class="container">
            <div class="section-title">
                <h2 data-ar="كيف تعمل المنصة؟" data-en="How It Works?">كيف تعمل المنصة؟</h2>
                <p data-ar="طريقة بسيطة ومباشرة لربط طلبات المشترين بعروض البائعين" data-en="A simple and direct way to connect buyer requests with seller offers">طريقة بسيطة ومباشرة لربط طلبات المشترين بعروض البائعين</p>
            </div>
            <div class="steps-container">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <div class="step-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <h3 data-ar="المشتري يضع طلب" data-en="Buyer Creates Request">المشتري يضع طلب</h3>
                    <p data-ar="يقوم المشتري بإنشاء طلب يحدد فيه نوع القطعة المطلوبة، نوع السيارة، والمواصفات التفصيلية" data-en="The buyer creates a request specifying the required part type, car model, and detailed specifications">يقوم المشتري بإنشاء طلب يحدد فيه نوع القطعة المطلوبة، نوع السيارة، والمواصفات التفصيلية</p>
                </div>
                
                <div class="step-card">
                    <div class="step-number">2</div>
                    <div class="step-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h3 data-ar="إشعار للبائعين" data-en="Sellers Get Notified">إشعار للبائعين</h3>
                    <p data-ar="يصل إشعار لجميع البائعين المسجلين بوجود طلب جديد يتناسب مع تخصصهم" data-en="Registered sellers receive notifications about new requests matching their specialty">يصل إشعار لجميع البائعين المسجلين بوجود طلب جديد يتناسب مع تخصصهم</p>
                </div>
                
                <div class="step-card">
                    <div class="step-number">3</div>
                    <div class="step-icon">
                        <i class="fas fa-handshake"></i>
                    </div>
                    <h3 data-ar="البائع يقبل الطلب" data-en="Seller Accepts Request">البائع يقبل الطلب</h3>
                    <p data-ar="البائع الذي يمتلك القطعة المطلوبة يقوم بقبول الطلب وتأكيد التوفر" data-en="The seller who has the required part accepts the request and confirms availability">البائع الذي يمتلك القطعة المطلوبة يقوم بقبول الطلب وتأكيد التوفر</p>
                </div>
                
                <div class="step-card">
                    <div class="step-number">4</div>
                    <div class="step-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3 data-ar="التواصل المباشر" data-en="Direct Communication">التواصل المباشر</h3>
                    <p data-ar="يتم تفعيل خاصية التواصل المباشر بين المشتري والبائع لإتمام الصفقة" data-en="Direct communication is activated between buyer and seller to complete the deal">يتم تفعيل خاصية التواصل المباشر بين المشتري والبائع لإتمام الصفقة</p>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم الميزات -->
    <section class="features">
        <div class="container">
            <div class="section-title">
                <h2 data-ar="لماذا تختار منصتنا؟" data-en="Why Choose Our Platform?">لماذا تختار منصتنا؟</h2>
                <p data-ar="نوفر أفضل تجربة للمشتريين والبائعين في سوق قطع غيار السيارات" data-en="We provide the best experience for buyers and sellers in the auto parts market">نوفر أفضل تجربة للمشتريين والبائعين في سوق قطع غيار السيارات</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-bolt"></i></div>
                    <h3 data-ar="سرعة في التوصيل" data-en="Fast Delivery">سرعة في التوصيل</h3>
                    <p data-ar="ربط مباشر وسريع بين طلبات المشترين وعروض البائعين المناسبين" data-en="Direct and fast connection between buyer requests and suitable seller offers">ربط مباشر وسريع بين طلبات المشترين وعروض البائعين المناسبين</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-shield-alt"></i></div>
                    <h3 data-ar="بائعون موثوقون" data-en="Trusted Sellers">بائعون موثوقون</h3>
                    <p data-ar="جميع البائعين مسجلين ومراجعين لضمان جودة الخدمة والمنتجات" data-en="All sellers are registered and reviewed to ensure service and product quality">جميع البائعين مسجلين ومراجعين لضمان جودة الخدمة والمنتجات</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-comments"></i></div>
                    <h3 data-ar="تواصل مباشر" data-en="Direct Communication">تواصل مباشر</h3>
                    <p data-ar="نظام تواصل فوري بين المشتري والبائع بعد قبول الطلب" data-en="Instant communication system between buyer and seller after request acceptance">نظام تواصل فوري بين المشتري والبائع بعد قبول الطلب</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-search"></i></div>
                    <h3 data-ar="بحث ذكي" data-en="Smart Search">بحث ذكي</h3>
                    <p data-ar="ابحث بسهولة عن القطع المطلوبة باستخدام نوع السيارة أو القطعة" data-en="Easily search for required parts using car model or part type">ابحث بسهولة عن القطع المطلوبة باستخدام نوع السيارة أو القطعة</p>
                </div>
            </div>
        </div>
    </section>

    <!-- التذييل -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3 data-ar="PartGo | سوق قطع الغيار" data-en="PartGo | AutoParts Market">PartGo | سوق قطع الغيار</h3>
                    <p data-ar="المنصة الرائدة في ربط طلبات قطع غيار السيارات بين المشترين والبائعين الموثوقين." data-en="The leading platform connecting auto parts requests between buyers and trusted sellers.">المنصة الرائدة في ربط طلبات قطع غيار السيارات بين المشترين والبائعين الموثوقين.</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h3 data-ar="روابط سريعة" data-en="Quick Links">روابط سريعة</h3>
                    <ul class="footer-links">
                        <li><a href="index.php" data-ar="الرئيسية" data-en="Home">الرئيسية</a></li>
                        <li><a href="contact.php" data-ar="تواصل معنا" data-en="Contact Us">تواصل معنا</a></li>
                        <li><a href="login.php" data-ar="تسجيل الدخول" data-en="Login">تسجيل الدخول</a></li>
                        <li><a href="register.php" data-ar="إنشاء حساب" data-en="Register">إنشاء حساب</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3 data-ar="اتصل بنا" data-en="Contact Us">اتصل بنا</h3>
                    <ul class="footer-links">
                        <li><i class="fas fa-phone"></i> 0123456789</li>
                        <li><i class="fas fa-envelope"></i> info@partgo.com</li>
                        <li><i class="fas fa-map-marker-alt"></i> <span data-ar="مدينة، دولة" data-en="City, Country">مدينة، دولة</span></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p data-ar="جميع الحقوق محفوظة &copy; 2023 PartGo | سوق قطع الغيار" data-en="All rights reserved &copy; 2023 PartGo | AutoParts Market">جميع الحقوق محفوظة &copy; 2023 PartGo | سوق قطع الغيار</p>
            </div>
        </div>
    </footer>

    <script>
        // نظام تغيير اللغة
        class LanguageManager {
            constructor() {
                this.currentLang = localStorage.getItem('language') || 'ar';
                this.init();
            }

            init() {
                this.setLanguage(this.currentLang);
                this.bindEvents();
            }

            setLanguage(lang) {
                this.currentLang = lang;
                localStorage.setItem('language', lang);
                
                // تغيير اتجاه الصفحة
                document.body.dir = lang === 'ar' ? 'rtl' : 'ltr';
                document.documentElement.lang = lang;
                
                // تحديث النصوص
                this.updateTexts();
                
                // تحديث زر اللغة
                this.updateLanguageSwitcher();
            }

            updateTexts() {
                const elements = document.querySelectorAll('[data-ar], [data-en]');
                elements.forEach(element => {
                    const text = element.getAttribute(`data-${this.currentLang}`);
                    if (text) {
                        if (element.hasAttribute('placeholder')) {
                            element.placeholder = text;
                        } else {
                            element.textContent = text;
                        }
                    }
                });
            }

            updateLanguageSwitcher() {
                const switcher = document.getElementById('languageSwitcher');
                const currentLangText = switcher.querySelector('span');
                const options = switcher.querySelectorAll('.language-option');
                
                currentLangText.textContent = this.currentLang === 'ar' ? 'العربية' : 'English';
                
                options.forEach(option => {
                    option.classList.remove('active');
                    if (option.getAttribute('data-lang') === this.currentLang) {
                        option.classList.add('active');
                    }
                });
            }

            bindEvents() {
                const switcher = document.getElementById('languageSwitcher');
                const options = switcher.querySelectorAll('.language-option');
                
                switcher.addEventListener('click', (e) => {
                    e.stopPropagation();
                    switcher.classList.toggle('active');
                });

                options.forEach(option => {
                    option.addEventListener('click', (e) => {
                        e.stopPropagation();
                        const lang = option.getAttribute('data-lang');
                        this.setLanguage(lang);
                        switcher.classList.remove('active');
                    });
                });

                // إغلاق قائمة اللغة عند النقر خارجها
                document.addEventListener('click', () => {
                    switcher.classList.remove('active');
                });
            }
        }

        // تفعيل القائمة المتنقلة
        document.querySelector('.mobile-menu').addEventListener('click', function() {
            document.querySelector('.nav-links').classList.toggle('active');
        });
        
        // تأثير التمرير لشريط التنقل
        window.addEventListener('scroll', function() {
            const header = document.querySelector('header');
            const backToTop = document.querySelector('.back-to-top');
            
            if (window.scrollY > 100) {
                header.classList.add('scrolled');
                backToTop.classList.add('active');
            } else {
                header.classList.remove('scrolled');
                backToTop.classList.remove('active');
            }
            
            // شريط التقدم
            const winHeight = window.innerHeight;
            const docHeight = document.documentElement.scrollHeight;
            const scrollTop = window.pageYOffset;
            const scrollPercent = (scrollTop / (docHeight - winHeight)) * 100;
            document.querySelector('.progress-bar').style.width = scrollPercent + '%';
        });
        
        // زر العودة للأعلى
        document.querySelector('.back-to-top').addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
        
        // عدادات الإحصائيات المتحركة
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-number');
            const speed = 200;
            
            counters.forEach(counter => {
                const target = +counter.getAttribute('data-count');
                const count = +counter.innerText;
                const increment = target / speed;
                
                if (count < target) {
                    counter.innerText = Math.ceil(count + increment);
                    setTimeout(() => animateCounters(), 1);
                } else {
                    counter.innerText = target.toLocaleString();
                }
            });
        }
        
        // تفعيل العدادات عند التمرير إليها
        function checkScroll() {
            const statsSection = document.querySelector('.stats');
            const sectionPos = statsSection.getBoundingClientRect().top;
            const screenPos = window.innerHeight / 1.3;
            
            if (sectionPos < screenPos) {
                animateCounters();
                window.removeEventListener('scroll', checkScroll);
            }
        }
        
        window.addEventListener('scroll', checkScroll);
        
        // تأثيرات الظهور عند التمرير
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);
        
        // تطبيق تأثيرات الظهور على العناصر
        const fadeElements = document.querySelectorAll('.feature-card, .stat-item, .step-card');
        fadeElements.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            observer.observe(el);
        });
        
        // تأثيرات hover للبطاقات
        const cards = document.querySelectorAll('.feature-card, .stat-item, .step-card');
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });
        
        // إنشاء جسيمات متحركة
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 30;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.classList.add('particle');
                
                // حجم عشوائي
                const size = Math.random() * 10 + 5;
                particle.style.width = `${size}px`;
                particle.style.height = `${size}px`;
                
                // موقع عشوائي
                particle.style.left = `${Math.random() * 100}%`;
                
                // تأخير عشوائي للحركة
                particle.style.animationDelay = `${Math.random() * 15}s`;
                
                particlesContainer.appendChild(particle);
            }
        }
        
        // استدعاء دالة الجسيمات عند تحميل الصفحة
        window.addEventListener('load', createParticles);

        // تفعيل نظام اللغة
        const languageManager = new LanguageManager();
    </script>
</body>
</html>