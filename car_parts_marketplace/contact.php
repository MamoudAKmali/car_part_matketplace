<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تواصل معنا - PartGo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800&display=swap" rel="stylesheet">
         <!-- <link rel="stylesheet" href="style.css"> -->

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
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 100vh;
            color: var(--secondary-color);
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        /* الهيدر */
        .header {
            background: white;
            border-radius: 15px;
            padding: 20px 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100%;
            height: 5px;
            background: var(--gradient);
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

        .user-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .btn {
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
        }

        .btn-primary {
            background: var(--gradient);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(231, 76, 60, 0.4);
        }

        .btn-secondary {
            background: #f8f9fa;
            color: var(--secondary-color);
            border: 1px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }

        /* الكروت */
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .card h2 {
            color: var(--secondary-color);
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f3f4;
            position: relative;
        }

        .card h2::after {
            content: '';
            position: absolute;
            bottom: -2px;
            right: 0;
            width: 80px;
            height: 2px;
            background: var(--gradient);
        }

        /* النماذج */
        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #475569;
            font-size: 14px;
            font-weight: 500;
        }

        input[type="text"],
        input[type="email"],
        textarea,
        select {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            direction: rtl;
            background: #f8f9fa;
        }

        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.1);
            background: white;
        }

        textarea {
            resize: vertical;
            min-height: 120px;
        }

        /* معلومات التواصل */
        .contact-info {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .contact-item:hover {
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transform: translateX(-5px);
        }
        
        .contact-item i {
            color: var(--primary-color);
            font-size: 24px;
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(231, 76, 60, 0.1);
            border-radius: 50%;
        }
        
        .contact-item div {
            flex: 1;
        }
        
        .contact-item strong {
            display: block;
            color: var(--secondary-color);
            margin-bottom: 5px;
            font-size: 16px;
        }
        
        .contact-item p {
            color: #7f8c8d;
            margin: 0;
        }

        /* نظام الإشعارات */
        .notification-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            max-width: 400px;
        }

        .notification {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            border-right: 4px solid;
            display: flex;
            align-items: center;
            gap: 15px;
            transform: translateX(400px);
            opacity: 0;
            transition: all 0.5s ease;
        }

        .notification.show {
            transform: translateX(0);
            opacity: 1;
        }

        .notification.hide {
            transform: translateX(400px);
            opacity: 0;
        }

        .notification-success {
            border-right-color: #27ae60;
            background: linear-gradient(135deg, #d4edda 0%, #ffffff 100%);
        }

        .notification-error {
            border-right-color: #e74c3c;
            background: linear-gradient(135deg, #f8d7da 0%, #ffffff 100%);
        }

        .notification-icon {
            font-size: 24px;
            flex-shrink: 0;
        }

        .notification-success .notification-icon {
            color: #27ae60;
        }

        .notification-error .notification-icon {
            color: #e74c3c;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 700;
            margin-bottom: 5px;
            font-size: 16px;
        }

        .notification-message {
            color: #666;
            font-size: 14px;
        }

        .notification-close {
            background: none;
            border: none;
            font-size: 18px;
            cursor: pointer;
            color: #999;
            transition: color 0.3s;
            padding: 5px;
            border-radius: 50%;
        }

        .notification-close:hover {
            color: #666;
            background: rgba(0,0,0,0.1);
        }

        /* التنسيقات العامة */
        h1 {
            color: var(--secondary-color);
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 30px;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }

        h1::after {
            content: '';
            position: absolute;
            bottom: 0;
            right: 50%;
            transform: translateX(50%);
            width: 100px;
            height: 3px;
            background: var(--gradient);
        }

        /* التجاوبية */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .nav-links {
                flex-direction: column;
                gap: 10px;
            }

            .user-actions {
                flex-direction: column;
                width: 100%;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }

            .contact-item {
                flex-direction: column;
                text-align: center;
            }

            .notification-container {
                right: 10px;
                left: 10px;
                max-width: none;
            }
            
            .logo-text {
                display: none;
            }
        }

        .loading {
            opacity: 0.7;
            pointer-events: none;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <!-- حاوية الإشعارات -->
    <div class="notification-container" id="notificationContainer"></div>

    <!-- الهيدر -->
    <header class="header">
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
            <li><a href="contact.php" style="color: var(--primary-color);">تواصل معنا</a></li>
            <?php if(isset($_SESSION['user_id'])): ?>
                <li><a href="dashboard.php">لوحة التحكم</a></li>
                <li><a href="logout.php">تسجيل الخروج</a></li>
            <?php else: ?>
                <li><a href="login.php">تسجيل الدخول</a></li>
                <li><a href="register.php">إنشاء حساب</a></li>
            <?php endif; ?>
        </ul>
        
        <div class="user-actions">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i>
                الرئيسية
            </a>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="logout.php" class="btn btn-primary">
                    <i class="fas fa-sign-out-alt"></i>
                    تسجيل الخروج
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    تسجيل الدخول
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="container">
        <h1>تواصل معنا</h1>
        
        <div class="contact-grid">
            <div class="contact-info">
                <h2>معلومات التواصل</h2>
                
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <div>
                        <strong>رقم الهاتف</strong>
                        <p>+966 12 345 6789</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <strong>البريد الإلكتروني</strong>
                        <p>info@partgo.com</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-clock"></i>
                    <div>
                        <strong>ساعات العمل</strong>
                        <p>الأحد - الخميس: 8:00 ص - 5:00 م</p>
                        <p>الجمعة - السبت: إجازة</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <div>
                        <strong>العنوان</strong>
                        <p>المملكة العربية السعودية - الرياض</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2>أرسل رسالة</h2>
                <form method="POST" id="contactForm">
                    <div class="form-group">
                        <label for="name">الاسم الكامل *</label>
                        <input type="text" id="name" name="name" required 
                               placeholder="أدخل اسمك الكامل">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني *</label>
                        <input type="email" id="email" name="email" required 
                               placeholder="example@email.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">الموضوع *</label>
                        <input type="text" id="subject" name="subject" required 
                               placeholder="موضوع الرسالة">
                    </div>
                    
                    <div class="form-group">
                        <label for="message">الرسالة *</label>
                        <textarea id="message" name="message" rows="6" required 
                                  placeholder="اكتب رسالتك هنا..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;" id="submitBtn">
                        <i class="fas fa-paper-plane"></i>
                        إرسال الرسالة
                    </button>
                </form>
            </div>
        </div>

        <div class="card">
            <h2>الأسئلة الشائعة</h2>
            <div style="line-height: 1.8;">
                <h3 style="color: var(--primary-color); margin: 20px 0 10px 0;">كيف يمكنني متابعة طلبي؟</h3>
                <p style="color: #7f8c8d; margin-bottom: 20px;">يمكنك متابعة طلباتك من خلال لوحة التحكم بعد تسجيل الدخول إلى حسابك.</p>
                
                <h3 style="color: var(--primary-color); margin: 20px 0 10px 0;">ما هي مدة الاستجابة للرسائل؟</h3>
                <p style="color: #7f8c8d; margin-bottom: 20px;">نقوم بالرد على جميع الرسائل خلال 24 ساعة خلال أيام العمل.</p>
                
                <h3 style="color: var(--primary-color); margin: 20px 0 10px 0;">هل يمكنني إلغاء الطلب بعد إرساله؟</h3>
                <p style="color: #7f8c8d; margin-bottom: 20px;">نعم، يمكنك إلغاء الطلب إذا لم يتم قبوله من قبل أي بائع بعد.</p>
                
                <h3 style="color: var(--primary-color); margin: 20px 0 10px 0;">كيف يمكنني أن أصبح بائعاً في PartGo؟</h3>
                <p style="color: #7f8c8d; margin-bottom: 20px;">يمكنك إنشاء حساب بائع من خلال صفحة التسجيل واختيار "بائع" كنوع الحساب.</p>
            </div>
        </div>
    </div>

    <script>
        // نظام الإشعارات
        function showNotification(type, message, title = '') {
            const container = document.getElementById('notificationContainer');
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            
            const icon = type === 'success' ? 'check-circle' : 'exclamation-circle';
            const notificationTitle = title || (type === 'success' ? 'نجح' : 'خطأ');

            notification.innerHTML = `
                <div class="notification-icon">
                    <i class="fas fa-${icon}"></i>
                </div>
                <div class="notification-content">
                    <div class="notification-title">${notificationTitle}</div>
                    <div class="notification-message">${message}</div>
                </div>
                <button class="notification-close" onclick="this.parentNode.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;

            container.appendChild(notification);

            // إظهار الإشعار
            setTimeout(() => {
                notification.classList.add('show');
            }, 100);

            // إخفاء الإشعار بعد 5 ثوانٍ
            setTimeout(() => {
                notification.classList.remove('show');
                notification.classList.add('hide');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 500);
            }, 5000);
        }

        // معالجة النموذج
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('contactForm');
            const submitBtn = document.getElementById('submitBtn');
            
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const name = document.getElementById('name').value.trim();
                const email = document.getElementById('email').value.trim();
                const subject = document.getElementById('subject').value.trim();
                const message = document.getElementById('message').value.trim();
                
                // التحقق من الحقول
                if (!name || !email || !subject || !message) {
                    showNotification('error', 'يرجى ملء جميع الحقول المطلوبة!', 'حقول مطلوبة');
                    return;
                }
                
                // التحقق من صحة البريد الإلكتروني
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    showNotification('error', 'يرجى إدخال بريد إلكتروني صحيح!', 'بريد إلكتروني غير صحيح');
                    return;
                }
                
                // عرض حالة التحميل
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
                submitBtn.disabled = true;
                form.classList.add('loading');
                
                // محاكاة إرسال الرسالة (في التطبيق الحقيقي، هنا سيتم إرسال البيانات إلى الخادم)
                setTimeout(() => {
                    showNotification('success', 'تم إرسال رسالتك بنجاح! سنقوم بالرد عليك في أقرب وقت ممكن.', 'تم الإرسال');
                    form.reset();
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> إرسال الرسالة';
                    submitBtn.disabled = false;
                    form.classList.remove('loading');
                }, 2000);
            });

            // تأثيرات عند التمرير على عناصر التواصل
            const contactItems = document.querySelectorAll('.contact-item');
            contactItems.forEach(item => {
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(-5px)';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            });
        });

        // إخفاء الإشعارات عند النقر على زر الإغلاق
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('notification-close') || e.target.closest('.notification-close')) {
                const notification = e.target.closest('.notification');
                if (notification) {
                    notification.classList.remove('show');
                    notification.classList.add('hide');
                    setTimeout(() => {
                        if (notification.parentNode) {
                            notification.parentNode.removeChild(notification);
                        }
                    }, 500);
                }
            }
        });
    </script>
</body>
</html>