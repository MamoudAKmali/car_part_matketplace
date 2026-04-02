<?php include 'config.php'; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>من نحن - PartGo</title>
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
            --success-gradient: linear-gradient(135deg, #27ae60, #219a52);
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

        .nav-links a.active {
            color: var(--primary-color);
        }

        .nav-links a.active::after {
            width: 100%;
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

        /* قسم البطل */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1486496572940-2bb2341fdbdf?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 120px 0;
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
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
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
            line-height: 1.8;
        }

        /* قسم المحتوى الرئيسي */
        .about-content {
            padding: 80px 0;
            background: var(--light-color);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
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
        
        .section-title p {
            font-size: 18px;
            color: #7f8c8d;
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* قسم الرؤية والرسالة */
        .vision-mission {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }

        .vision-card, .mission-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: all 0.3s ease;
            border-top: 4px solid var(--primary-color);
        }

        .vision-card:hover, .mission-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .vision-icon, .mission-icon {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--primary-color);
            background: rgba(231, 76, 60, 0.1);
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .vision-card h3, .mission-card h3 {
            color: var(--secondary-color);
            font-size: 24px;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .vision-card p, .mission-card p {
            color: #7f8c8d;
            line-height: 1.8;
            font-size: 16px;
        }

        /* قسم قيمنا */
        .values {
            background: white;
            padding: 60px 0;
            border-radius: 20px;
            margin-bottom: 60px;
        }

        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }

        .value-card {
            text-align: center;
            padding: 30px;
            transition: all 0.3s ease;
        }

        .value-card:hover {
            transform: translateY(-5px);
        }

        .value-icon {
            font-size: 40px;
            color: var(--primary-color);
            margin-bottom: 20px;
            background: rgba(231, 76, 60, 0.1);
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .value-card h4 {
            color: var(--secondary-color);
            font-size: 20px;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .value-card p {
            color: #7f8c8d;
            line-height: 1.6;
        }

        /* قسم الإحصائيات */
        .stats {
            background: var(--gradient);
            color: white;
            padding: 80px 0;
            text-align: center;
            border-radius: 20px;
            margin-bottom: 60px;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
        }
        
        .stat-item {
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .stat-item:hover {
            transform: translateY(-10px);
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: bold;
            margin-bottom: 10px;
            display: block;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .stat-text {
            font-size: 18px;
            opacity: 0.9;
        }

        /* قسم فريق العمل */
        .team {
            padding: 60px 0;
            background: var(--light-color);
            border-radius: 20px;
        }

        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .team-member {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            text-align: center;
        }

        .team-member:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .member-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 30px auto 20px;
            background: var(--gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
        }

        .member-info {
            padding: 20px;
        }

        .member-info h4 {
            color: var(--secondary-color);
            font-size: 20px;
            margin-bottom: 5px;
            font-weight: 700;
        }

        .member-info .position {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 15px;
        }

        .member-info p {
            color: #7f8c8d;
            line-height: 1.6;
            font-size: 14px;
        }

        /* التذييل */
        footer {
            background-color: var(--secondary-color);
            color: white;
            padding: 50px 0 20px;
            margin-top: 80px;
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

            .section-title h2 {
                font-size: 28px;
            }

            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }

            .footer-content {
                flex-direction: column;
            }
            
            .logo-text {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .stats-container {
                grid-template-columns: 1fr;
            }

            .vision-mission {
                grid-template-columns: 1fr;
            }

            .values-grid {
                grid-template-columns: 1fr;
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
                <li><a href="about.php" class="active">من نحن</a></li>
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

    <!-- قسم البطل -->
    <section class="hero">
        <div class="hero-content">
            <h1>من نحن</h1>
            <p>PartGo هو منصة رائدة تربط بين المشترين والبائعين لقطع غيار السيارات بثقة وسهولة وأمان</p>
        </div>
    </section>

    <!-- المحتوى الرئيسي -->
    <main class="about-content">
        <div class="container">
            <!-- قسم الرؤية والرسالة -->
            <div class="vision-mission">
                <div class="vision-card">
                    <div class="vision-icon">
                        <i class="fas fa-eye"></i>
                    </div>
                    <h3>رؤيتنا</h3>
                    <p>أن نكون المنصة الأولى في الوطن العربي التي توفر تجربة شاملة ومتميزة لبيع وشراء قطع غيار السيارات، مع الحفاظ على أعلى معايير الجودة والموثوقية.</p>
                </div>
                
                <div class="mission-card">
                    <div class="mission-icon">
                        <i class="fas fa-bullseye"></i>
                    </div>
                    <h3>رسالتنا</h3>
                    <p>تسهيل عملية شراء وبيع قطع غيار السيارات من خلال منصة موثوقة وآمنة، تتيح للعملاء الوصول إلى منتجات أصلية بأسعار تنافسية مع ضمان الجودة والكفاءة.</p>
                </div>
            </div>

            <!-- قسم قيمنا -->
            <div class="section-title">
                <h2>قيمنا</h2>
                <p>نحن نؤمن بمجموعة من القيم الأساسية التي توجه عملنا وتفاعلاتنا مع عملائنا</p>
            </div>

            <div class="values">
                <div class="values-grid">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>الثقة والأمان</h4>
                        <p>نضمن لكم تجربة آمنة وموثوقة في كل عملية شراء أو بيع</p>
                    </div>
                    
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <h4>الجودة</h4>
                        <p>نحرص على توفير قطع الغيار الأصلية والعالية الجودة فقط</p>
                    </div>
                    
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-handshake"></i>
                        </div>
                        <h4>الشفافية</h4>
                        <p>نؤمن بالشفافية الكاملة في جميع تعاملاتنا وتفاصيل المنتجات</p>
                    </div>
                    
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>دعم العملاء</h4>
                        <p>فريق دعم متاح على مدار الساعة لمساعدتكم في أي استفسار</p>
                    </div>
                </div>
            </div>

            <!-- قسم الإحصائيات -->
            <div class="section-title">
                <h2>أرقامنا تتحدث</h2>
                <p>إنجازاتنا وأرقامنا التي نفخر بها في رحلتنا لخدمتكم</p>
            </div>

            <div class="stats">
                <div class="stats-container">
                    <div class="stat-item">
                        <span class="stat-number">50,000+</span>
                        <div class="stat-text">عميل راضي</div>
                    </div>
                    
                    <div class="stat-item">
                        <span class="stat-number">100,000+</span>
                        <div class="stat-text">قطعة غيار</div>
                    </div>
                    
                    <div class="stat-item">
                        <span class="stat-number">500+</span>
                        <div class="stat-text">بائع موثوق</div>
                    </div>
                    
                    <div class="stat-item">
                        <span class="stat-number">95%</span>
                        <div class="stat-text">تقييم إيجابي</div>
                    </div>
                </div>
            </div>

            <!-- قسم فريق العمل -->
            <div class="section-title">
                <h2>فريق العمل</h2>
                <p>نخبة من المحترفين المتخصصين في مجال قطع غيار السيارات والتقنية</p>
            </div>

            <div class="team">
                <div class="team-grid">
                    <div class="team-member">
                        <div class="member-image">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="member-info">
                            <h4>أحمد محمد</h4>
                            <div class="position">المدير التنفيذي</div>
                            <p>خبرة أكثر من 15 عاماً في مجال قطع غيار السيارات والتجارة الإلكترونية</p>
                        </div>
                    </div>
                    
                    <div class="team-member">
                        <div class="member-image">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="member-info">
                            <h4>فاطمة عبدالله</h4>
                            <div class="position">مديرة الجودة</div>
                            <p>متخصصة في ضبط جودة قطع الغيار وفحص المنتجات قبل الشحن</p>
                        </div>
                    </div>
                    
                    <div class="team-member">
                        <div class="member-image">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="member-info">
                            <h4>خالد إبراهيم</h4>
                            <div class="position">مدير التقنية</div>
                            <p>مطور المنصة وخبير في حلول التجارة الإلكترونية والأمن السيبراني</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- التذييل -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>PartGo | سوق قطع الغيار</h3>
                    <p>منصة رائدة لبيع وشراء قطع غيار السيارات بكل ثقة وأمان. نوفر لكم أفضل المنتجات بأفضل الأسعار.</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3>روابط سريعة</h3>
                    <ul class="footer-links">
                        <li><a href="index.php">الرئيسية</a></li>
                        <li><a href="products.php">قطع الغيار</a></li>
                        <li><a href="about.php">من نحن</a></li>
                        <li><a href="contact.php">اتصل بنا</a></li>
                        <li><a href="privacy.php">سياسة الخصوصية</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3>معلومات الاتصال</h3>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i> الرياض، المملكة العربية السعودية</li>
                        <li><i class="fas fa-phone"></i> +966 500 000 000</li>
                        <li><i class="fas fa-envelope"></i> info@partgo.com</li>
                        <li><i class="fas fa-clock"></i> 24/7</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 PartGo | سوق قطع الغيار. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>

    <script>
        // تفعيل القائمة المتنقلة
        const mobileMenu = document.querySelector('.mobile-menu');
        const navLinks = document.querySelector('.nav-links');

        mobileMenu.addEventListener('click', () => {
            navLinks.classList.toggle('active');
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

        // إغلاق القائمة المتنقلة عند النقر على رابط
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('active');
            });
        });

        // تأثير العد المتزايد للإحصائيات
        function animateCounter(element, target, duration) {
            let start = 0;
            const increment = target / (duration / 16);
            const timer = setInterval(() => {
                start += increment;
                if (start >= target) {
                    element.textContent = target.toLocaleString() + (element.textContent.includes('%') ? '%' : '+');
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(start).toLocaleString() + (element.textContent.includes('%') ? '%' : '+');
                }
            }, 16);
        }

        // تشغيل العد عند التمرير إلى القسم
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const stats = document.querySelectorAll('.stat-number');
                    stats.forEach(stat => {
                        const target = parseInt(stat.textContent);
                        animateCounter(stat, target, 2000);
                    });
                    observer.disconnect();
                }
            });
        });

        observer.observe(document.querySelector('.stats'));
    </script>
</body>
</html>