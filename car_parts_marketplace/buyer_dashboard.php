<?php
require_once 'session_manager.php';
$sessionManager = SessionManager::getInstance();
$sessionManager->startSecureSession();

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// إنشاء tab token فريد إذا لم يكن موجوداً
if (empty($_SESSION['tab_token'])) {
    $_SESSION['tab_token'] = bin2hex(random_bytes(16));
}

// إضافة tab token إلى جميع النماذج
$current_tab_token = $_SESSION['tab_token'];

include 'config.php';

// تعريف متغير نص درجة الإلحاح في النطاق العام
$urgency_text = [
    'high' => 'عاجل',
    'medium' => 'متوسط', 
    'low' => 'عادي'
];

// إنشاء CSRF token إذا لم يكن موجوداً
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$buyer_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'مستخدم';
$success_msg = '';
$error_msg = '';

// عند إرسال النموذج - طلب جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من tab token
    if (!isset($_POST['tab_token']) || $_POST['tab_token'] !== $_SESSION['tab_token']) {
        $error_msg = "❌ جلسة غير صالحة - يرجى إعادة تحميل الصفحة";
    }
    // التحقق من CSRF token
    else if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_msg = "❌ طلب غير صالح";
    } else {
        // التحقق من وجود الزر المطلوب
        if(isset($_POST['submit_request'])) {
            $car_type = trim($_POST['car_type']);
            $part_type = trim($_POST['part_type']);
            $specifications = trim($_POST['specifications']);
            $urgency_level = $_POST['urgency_level'] ?? 'low';

            // تحقق من الحقول
            if(empty($car_type) || empty($part_type) || empty($specifications)) {
                $error_msg = '❌ الرجاء تعبئة جميع الحقول المطلوبة.';
            } else {
                try {
                    // اختبار اتصال قاعدة البيانات أولاً
                    if ($conn->connect_error) {
                        throw new Exception("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
                    }

                    // الحصول على رقم الطلب التالي للمشتري
                    $user_request_number = null;
                    if (checkUserRequestNumberColumn($conn)) {
                        $user_request_number = getNextRequestNumber($conn, $buyer_id);
                    }

                    // معالجة رفع الصورة
                    $image_path = null;
                    if (isset($_FILES['part_image']) && $_FILES['part_image']['error'] === UPLOAD_ERR_OK) {
                        $image_path = handleImageUpload($_FILES['part_image']);
                    }

                    // استعلام الإدخال - إضافة عمود الصورة إذا كان موجوداً
                    if ($user_request_number && $image_path) {
                        $sql = "INSERT INTO requests (buyer_id, car_type, part_type, specifications, image_path, urgency_level, user_request_number) VALUES (?, ?, ?, ?, ?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("isssssi", $buyer_id, $car_type, $part_type, $specifications, $image_path, $urgency_level, $user_request_number);
                    } elseif ($user_request_number) {
                        $sql = "INSERT INTO requests (buyer_id, car_type, part_type, specifications, urgency_level, user_request_number) VALUES (?, ?, ?, ?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("issssi", $buyer_id, $car_type, $part_type, $specifications, $urgency_level, $user_request_number);
                    } elseif ($image_path) {
                        // إذا لم يكن العمود موجوداً، استخدم الاستعلام القديم
                        $sql = "INSERT INTO requests (buyer_id, car_type, part_type, specifications, image_path, urgency_level) VALUES (?, ?, ?, ?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("isssss", $buyer_id, $car_type, $part_type, $specifications, $image_path, $urgency_level);
                    } else {
                        $sql = "INSERT INTO requests (buyer_id, car_type, part_type, specifications, urgency_level) VALUES (?, ?, ?, ?, ?)";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("issss", $buyer_id, $car_type, $part_type, $specifications, $urgency_level);
                    }
                    
                    if (!$stmt) {
                        throw new Exception("فشل إعداد الاستعلام: " . $conn->error);
                    }

                    // تنفيذ الاستعلام
                    if ($stmt->execute()) {
                        $request_id = $conn->insert_id;
                        
                        // إذا كان العمود موجوداً، استخدم الرقم المخصص، وإلا استخدم request_id
                        $display_number = $user_request_number ? $user_request_number : $request_id;
                        $success_msg = '✅ تم إرسال طلبك بنجاح! رقم طلبك: ' . $display_number . ' - سيتم التواصل معك قريباً.';
                        
                        // إعادة تعيين الحقول بعد الإرسال الناجح
                        $_POST = array();
                    } else {
                        throw new Exception("فشل في إدخال البيانات: " . $stmt->error);
                    }

                    $stmt->close();

                } catch (Exception $e) {
                    $error_msg = '❌ حدث خطأ: ' . $e->getMessage();
                }
            }
        }
        
        // معالجة الموافقة على عرض البائع
        if(isset($_POST['approve_offer'])) {
            $detail_id = intval($_POST['detail_id']);
            $request_id = intval($_POST['request_id']);
            $seller_id = intval($_POST['seller_id']);
            
            try {
                // التحقق من أن الطلب مملوك للمشتري
                $check_sql = "SELECT request_id, user_request_number FROM requests WHERE request_id = ? AND buyer_id = ?";
                $check_stmt = $conn->prepare($check_sql);
                $check_stmt->bind_param("ii", $request_id, $buyer_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows === 0) {
                    throw new Exception("لا تملك صلاحية الموافقة على هذا الطلب");
                }
                
                $request_data = $check_result->fetch_assoc();
                $user_request_number = $request_data['user_request_number'] ?? $request_id;
                
                // تحديث حالة العرض إلى accepted في part_details
                $update_sql = "UPDATE part_details SET status = 'accepted', updated_at = NOW() 
                              WHERE detail_id = ? AND request_id = ? AND seller_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("iii", $detail_id, $request_id, $seller_id);
                
                if ($update_stmt->execute()) {
                    // رفض جميع العروض الأخرى لنفس الطلب
                    $reject_sql = "UPDATE part_details SET status = 'rejected' 
                                  WHERE request_id = ? AND detail_id != ? AND status = 'pending'";
                    $reject_stmt = $conn->prepare($reject_sql);
                    $reject_stmt->bind_param("ii", $request_id, $detail_id);
                    $reject_stmt->execute();
                    $reject_stmt->close();
                    
                    $success_msg = '✅ تم الموافقة على العرض بنجاح للطلب رقم ' . $user_request_number . '! يمكنك الآن التواصل مع البائع وتقييمه بعد الاستلام.';
                } else {
                    throw new Exception("فشل في الموافقة على العرض");
                }
                
                $update_stmt->close();
                $check_stmt->close();
                
            } catch (Exception $e) {
                $error_msg = '❌ ' . $e->getMessage();
            }
        }
        
        // معالجة الموافقة على أفضل عرض
        if(isset($_POST['approve_best_offer'])) {
            $request_id = intval($_POST['request_id']);
            
            try {
                // الحصول على أفضل عرض لهذا الطلب (أقل سعر)
                $best_offer_sql = "SELECT pd.detail_id, pd.seller_id 
                                  FROM part_details pd 
                                  WHERE pd.request_id = ? AND pd.status = 'pending' 
                                  ORDER BY pd.part_price ASC 
                                  LIMIT 1";
                $best_offer_stmt = $conn->prepare($best_offer_sql);
                $best_offer_stmt->bind_param("i", $request_id);
                $best_offer_stmt->execute();
                $best_offer_result = $best_offer_stmt->get_result();
                
                if ($best_offer_result->num_rows === 0) {
                    throw new Exception("لا توجد عروض متاحة لهذا الطلب");
                }
                
                $best_offer = $best_offer_result->fetch_assoc();
                $detail_id = $best_offer['detail_id'];
                $seller_id = $best_offer['seller_id'];
                
                // التحقق من أن الطلب مملوك للمشتري والحصول على رقم الطلب
                $check_sql = "SELECT request_id, user_request_number FROM requests WHERE request_id = ? AND buyer_id = ?";
                $check_stmt = $conn->prepare($check_sql);
                $check_stmt->bind_param("ii", $request_id, $buyer_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows === 0) {
                    throw new Exception("لا تملك صلاحية الموافقة على هذا الطلب");
                }
                
                $request_data = $check_result->fetch_assoc();
                $user_request_number = $request_data['user_request_number'] ?? $request_id;
                
                // تحديث حالة العرض إلى accepted في part_details
                $update_sql = "UPDATE part_details SET status = 'accepted', updated_at = NOW() 
                              WHERE detail_id = ? AND request_id = ? AND seller_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("iii", $detail_id, $request_id, $seller_id);
                
                if ($update_stmt->execute()) {
                    // رفض جميع العروض الأخرى لنفس الطلب
                    $reject_sql = "UPDATE part_details SET status = 'rejected' 
                                  WHERE request_id = ? AND detail_id != ? AND status = 'pending'";
                    $reject_stmt = $conn->prepare($reject_sql);
                    $reject_stmt->bind_param("ii", $request_id, $detail_id);
                    $reject_stmt->execute();
                    $reject_stmt->close();
                    
                    $success_msg = '✅ تم الموافقة على أفضل عرض تلقائياً للطلب رقم ' . $user_request_number . '! يمكنك الآن التواصل مع البائع وتقييمه بعد الاستلام.';
                } else {
                    throw new Exception("فشل في الموافقة على العرض");
                }
                
                $update_stmt->close();
                $check_stmt->close();
                $best_offer_stmt->close();
                
            } catch (Exception $e) {
                $error_msg = '❌ ' . $e->getMessage();
            }
        }
        
        // معالجة رفض عرض البائع
        if(isset($_POST['reject_offer'])) {
            $detail_id = intval($_POST['detail_id']);
            $request_id = intval($_POST['request_id']);
            $seller_id = intval($_POST['seller_id']);
            
            try {
                // التحقق من أن الطلب مملوك للمشتري والحصول على رقم الطلب
                $check_sql = "SELECT request_id, user_request_number FROM requests WHERE request_id = ? AND buyer_id = ?";
                $check_stmt = $conn->prepare($check_sql);
                $check_stmt->bind_param("ii", $request_id, $buyer_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows === 0) {
                    throw new Exception("لا تملك صلاحية رفض هذا العرض");
                }
                
                $request_data = $check_result->fetch_assoc();
                $user_request_number = $request_data['user_request_number'] ?? $request_id;
                
                $update_sql = "UPDATE part_details SET status = 'rejected' 
                              WHERE detail_id = ? AND request_id = ? AND seller_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("iii", $detail_id, $request_id, $seller_id);
                
                if ($update_stmt->execute()) {
                    $success_msg = '✅ تم رفض العرض بنجاح للطلب رقم ' . $user_request_number;
                } else {
                    throw new Exception("فشل في رفض العرض");
                }
                
                $update_stmt->close();
                $check_stmt->close();
                
            } catch (Exception $e) {
                $error_msg = '❌ ' . $e->getMessage();
            }
        }
        
        // معالجة إرسال التقييم
        if(isset($_POST['submit_rating'])) {
            $request_id = intval($_POST['request_id']);
            $seller_id = intval($_POST['seller_id']);
            $rating = intval($_POST['rating']);
            $comment = trim($_POST['comment']);
            
            try {
                // التحقق من صحة البيانات
                if ($rating < 1 || $rating > 5) {
                    throw new Exception("التقييم يجب أن يكون بين 1 و 5 نجوم");
                }
                
                // التحقق من أن الطلب يمكن تقييمه والحصول على رقم الطلب
                $check_sql = "SELECT r.request_id, r.user_request_number 
                             FROM requests r
                             JOIN part_details pd ON r.request_id = pd.request_id
                             WHERE r.request_id = ? AND r.buyer_id = ? AND pd.seller_id = ? AND pd.status = 'accepted'
                             AND r.request_id NOT IN (SELECT request_id FROM ratings WHERE buyer_id = ?)";
                
                $check_stmt = $conn->prepare($check_sql);
                $check_stmt->bind_param("iiii", $request_id, $buyer_id, $seller_id, $buyer_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows === 0) {
                    throw new Exception("لا يمكن تقييم هذا الطلب أو أنه تم تقييمه مسبقاً");
                }
                
                $request_data = $check_result->fetch_assoc();
                $user_request_number = $request_data['user_request_number'] ?? $request_id;
                
                // إضافة التقييم
                $insert_sql = "INSERT INTO ratings (seller_id, buyer_id, request_id, rating, comment, created_at) 
                              VALUES (?, ?, ?, ?, ?, NOW())";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("iiiis", $seller_id, $buyer_id, $request_id, $rating, $comment);
                
                if ($insert_stmt->execute()) {
                    $success_msg = '✅ تم إضافة التقييم بنجاح للطلب رقم ' . $user_request_number . '! شكراً لك';
                } else {
                    throw new Exception("فشل في إضافة التقييم");
                }
                
                $insert_stmt->close();
                $check_stmt->close();
                
            } catch (Exception $e) {
                $error_msg = '❌ ' . $e->getMessage();
            }
        }
    }
}

// دالة معالجة رفع الصور
function handleImageUpload($file) {
    $upload_dir = 'uploads/';
    
    // إنشاء مجلد التحميل إذا لم يكن موجوداً
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // التحقق من نوع الملف
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $file_type = mime_content_type($file['tmp_name']);
    
    if (!in_array($file_type, $allowed_types)) {
        throw new Exception("نوع الملف غير مسموح به. المسموح: JPG, JPEG, PNG, GIF");
    }
    
    // التحقق من حجم الملف (5MB كحد أقصى)
    $max_size = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $max_size) {
        throw new Exception("حجم الملف كبير جداً. الحد الأقصى 5MB");
    }
    
    // إنشاء اسم فريد للملف
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $file_name = uniqid() . '_' . time() . '.' . $file_extension;
    $file_path = $upload_dir . $file_name;
    
    // رفع الملف
    if (move_uploaded_file($file['tmp_name'], $file_path)) {
        return $file_path;
    } else {
        throw new Exception("فشل في رفع الملف");
    }
}

// دالة للتحقق من وجود العمود user_request_number
function checkUserRequestNumberColumn($conn) {
    $result = $conn->query("SHOW COLUMNS FROM requests LIKE 'user_request_number'");
    return $result->num_rows > 0;
}

// دالة للحصول على رقم الطلب التالي للمشتري
function getNextRequestNumber($conn, $buyer_id) {
    if (!checkUserRequestNumberColumn($conn)) {
        throw new Exception("عمود ترقيم الطلبات غير موجود في قاعدة البيانات");
    }
    
    $sql = "SELECT COALESCE(MAX(user_request_number), 0) + 1 as next_number 
            FROM requests WHERE buyer_id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("فشل في إعداد استعلام ترقيم الطلبات: " . $conn->error);
    }
    
    $stmt->bind_param("i", $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row['next_number'];
}

// دالة مساعدة للحصول على رقم العرض للطلب
function getRequestDisplayNumber($request) {
    if (isset($request['user_request_number']) && $request['user_request_number']) {
        return $request['user_request_number'];
    } else {
        return $request['request_id'];
    }
}

// جلب الطلبات السابقة للمستخدم مع التعامل مع العمود غير الموجود
$previous_requests_result = null;
try {
    $columns = checkUserRequestNumberColumn($conn) ? "r.*" : "r.request_id, r.buyer_id, r.car_type, r.part_type, r.specifications, r.image_path, r.urgency_level, r.request_date, r.status";
    
    $sql = "
        SELECT $columns, 
               u.username as accepted_seller_name,
               ra.status as approval_status,
               rt.rating_id as is_rated,
               (SELECT COUNT(*) FROM part_details pd2 WHERE pd2.request_id = r.request_id AND pd2.status = 'pending') as pending_offers_count,
               (SELECT MIN(pd3.part_price) FROM part_details pd3 WHERE pd3.request_id = r.request_id AND pd3.status = 'pending') as min_price,
               (SELECT MAX(pd4.part_price) FROM part_details pd4 WHERE pd4.request_id = r.request_id AND pd4.status = 'pending') as max_price
        FROM requests r 
        LEFT JOIN request_approvals ra ON r.request_id = ra.request_id AND ra.status = 'approved'
        LEFT JOIN users u ON ra.seller_id = u.user_id
        LEFT JOIN ratings rt ON r.request_id = rt.request_id AND rt.buyer_id = ?
        WHERE r.buyer_id = ? 
        ORDER BY r.request_date DESC 
        LIMIT 5
    ";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("ii", $buyer_id, $buyer_id);
        $stmt->execute();
        $previous_requests_result = $stmt->get_result();
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Error fetching previous requests: " . $e->getMessage());
    $previous_requests_result = null;
}

// جلب العروض المعلقة مع تفاصيل القطعة والسعر
try {
    $columns = checkUserRequestNumberColumn($conn) ? "pd.*, r.user_request_number" : "pd.*, r.request_id as user_request_number";
    
    $offers_sql = "SELECT $columns, 
                          u.username as seller_name, 
                          u.contact as seller_contact, 
                          u.email as seller_email,
                          u.city as seller_city,
                          r.car_type, 
                          r.part_type, 
                          r.specifications, 
                          r.image_path,
                          r.request_date, 
                          r.request_id,
                          r.urgency_level,
                          (SELECT COUNT(*) FROM part_details pd2 WHERE pd2.request_id = r.request_id AND pd2.status = 'pending') as total_offers,
                          (SELECT MIN(pd3.part_price) FROM part_details pd3 WHERE pd3.request_id = r.request_id AND pd3.status = 'pending') as min_price,
                          (SELECT MAX(pd4.part_price) FROM part_details pd4 WHERE pd4.request_id = r.request_id AND pd4.status = 'pending') as max_price,
                          (SELECT AVG(pd5.part_price) FROM part_details pd5 WHERE pd5.request_id = r.request_id AND pd5.status = 'pending') as avg_price
                   FROM part_details pd
                   JOIN users u ON pd.seller_id = u.user_id
                   JOIN requests r ON pd.request_id = r.request_id
                   WHERE r.buyer_id = ? AND pd.status = 'pending'
                   ORDER BY r.request_id DESC, pd.part_price ASC";
    
    $offers_stmt = $conn->prepare($offers_sql);
    $offers_stmt->bind_param("i", $buyer_id);
    $offers_stmt->execute();
    $offers_result = $offers_stmt->get_result();
    $pending_offers = $offers_result->fetch_all(MYSQLI_ASSOC);
    $offers_stmt->close();
    
} catch (Exception $e) {
    error_log("Error fetching pending offers: " . $e->getMessage());
    $pending_offers = [];
}

// تجميع العروض حسب الطلب وتحديد أفضل عرض لكل طلب
$offers_by_request = [];
$best_offers = [];

if (!empty($pending_offers)) {
    foreach ($pending_offers as $offer) {
        $request_id = $offer['request_id'];
        if (!isset($offers_by_request[$request_id])) {
            $offers_by_request[$request_id] = [];
        }
        $offers_by_request[$request_id][] = $offer;
    }
    
    // تحديد أفضل عرض لكل طلب (أقل سعر)
    foreach ($offers_by_request as $request_id => $offers) {
        if (!empty($offers)) {
            $min_price = min(array_column($offers, 'part_price'));
            foreach ($offers as $offer) {
                if ($offer['part_price'] == $min_price) {
                    $best_offers[$request_id] = $offer;
                    break;
                }
            }
        }
    }
}

// جلب الطلبات المكتملة التي يمكن تقييمها
try {
    $columns = checkUserRequestNumberColumn($conn) ? "r.request_id, r.car_type, r.part_type, r.request_date, r.user_request_number" : "r.request_id, r.car_type, r.part_type, r.request_date, r.request_id as user_request_number";
    
    $sql = "SELECT $columns,
                   u.user_id as seller_id, u.username as seller_name, u.contact as seller_contact,
                   pd.detail_id, pd.part_price, pd.part_condition, pd.part_description,
                   pd.warranty_period, pd.delivery_time
            FROM requests r
            JOIN part_details pd ON r.request_id = pd.request_id
            JOIN users u ON pd.seller_id = u.user_id
            WHERE r.buyer_id = ? AND pd.status = 'accepted'
            AND r.request_id NOT IN (
                SELECT request_id FROM ratings WHERE buyer_id = ?
            )
            ORDER BY r.request_date DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $buyer_id, $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rateable_requests = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
} catch (Exception $e) {
    error_log("Error fetching rateable requests: " . $e->getMessage());
    $rateable_requests = [];
}

// جلب العروض المقبولة (للإظهار المضغوط)
try {
    $columns = checkUserRequestNumberColumn($conn) ? "pd.*, r.user_request_number" : "pd.*, r.request_id as user_request_number";
    
    $accepted_offers_sql = "SELECT $columns, 
                                   u.username as seller_name, 
                                   u.contact as seller_contact,
                                   r.car_type, 
                                   r.part_type,
                                   r.request_id,
                                   rt.rating_id as is_rated
                            FROM part_details pd
                            JOIN users u ON pd.seller_id = u.user_id
                            JOIN requests r ON pd.request_id = r.request_id
                            LEFT JOIN ratings rt ON r.request_id = rt.request_id AND rt.buyer_id = ?
                            WHERE r.buyer_id = ? AND pd.status = 'accepted'
                            ORDER BY r.request_date DESC
                            LIMIT 10";
    
    $accepted_offers_stmt = $conn->prepare($accepted_offers_sql);
    $accepted_offers_stmt->bind_param("ii", $buyer_id, $buyer_id);
    $accepted_offers_stmt->execute();
    $accepted_offers_result = $accepted_offers_stmt->get_result();
    $accepted_offers = $accepted_offers_result->fetch_all(MYSQLI_ASSOC);
    $accepted_offers_stmt->close();
    
} catch (Exception $e) {
    error_log("Error fetching accepted offers: " . $e->getMessage());
    $accepted_offers = [];
}

// جلب التقييمات السابقة للمشتري
try {
    $columns = checkUserRequestNumberColumn($conn) ? "rt.*, u.username as seller_name, r.car_type, r.part_type, r.user_request_number" : "rt.*, u.username as seller_name, r.car_type, r.part_type, r.request_id as user_request_number";
    
    $ratings_sql = "SELECT $columns
                   FROM ratings rt
                   JOIN users u ON rt.seller_id = u.user_id
                   JOIN requests r ON rt.request_id = r.request_id
                   WHERE rt.buyer_id = ?
                   ORDER BY rt.created_at DESC
                   LIMIT 10";
    
    $ratings_stmt = $conn->prepare($ratings_sql);
    $ratings_stmt->bind_param("i", $buyer_id);
    $ratings_stmt->execute();
    $ratings_result = $ratings_stmt->get_result();
    $previous_ratings = $ratings_result->fetch_all(MYSQLI_ASSOC);
    $ratings_stmt->close();
    
} catch (Exception $e) {
    error_log("Error fetching previous ratings: " . $e->getMessage());
    $previous_ratings = [];
}

// جلب إحصائيات إضافية
$total_requests = 0;
$accepted_requests = 0;
$pending_offers_count = 0;
$total_ratings = 0;

try {
    // إجمالي الطلبات
    $stats_sql = "SELECT COUNT(*) as total FROM requests WHERE buyer_id = ?";
    $stmt = $conn->prepare($stats_sql);
    $stmt->bind_param("i", $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_requests = $result->fetch_assoc()['total'];
    $stmt->close();

    // الطلبات المقبولة
    $stats_sql = "SELECT COUNT(DISTINCT r.request_id) as accepted 
                  FROM requests r 
                  JOIN part_details pd ON r.request_id = pd.request_id 
                  WHERE r.buyer_id = ? AND pd.status = 'accepted'";
    $stmt = $conn->prepare($stats_sql);
    $stmt->bind_param("i", $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $accepted_requests = $result->fetch_assoc()['accepted'];
    $stmt->close();

    // العروض المعلقة
    $stats_sql = "SELECT COUNT(*) as pending 
                  FROM part_details pd 
                  JOIN requests r ON pd.request_id = r.request_id 
                  WHERE r.buyer_id = ? AND pd.status = 'pending'";
    $stmt = $conn->prepare($stats_sql);
    $stmt->bind_param("i", $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pending_offers_count = $result->fetch_assoc()['pending'];
    $stmt->close();

    // التقييمات
    $stats_sql = "SELECT COUNT(*) as total_ratings FROM ratings WHERE buyer_id = ?";
    $stmt = $conn->prepare($stats_sql);
    $stmt->bind_param("i", $buyer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_ratings = $result->fetch_assoc()['total_ratings'];
    $stmt->close();

} catch (Exception $e) {
    error_log("Error fetching statistics: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المشتري - سوق قطع الغيار</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        /* الأنماط تبقى كما هي */
        :root {
            --primary-color: #e74c3c;
            --secondary-color: #2c3e50;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --info-color: #3498db;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --border-radius: 12px;
            --box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--box-shadow);
        }

        .header {
            padding: 25px;
            margin-bottom: 25px;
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
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--info-color), var(--success-color));
        }

        .user-welcome h1 {
            color: var(--secondary-color);
            margin-bottom: 5px;
            font-size: 28px;
        }

        .user-welcome p {
            color: #6c757d;
            font-size: 16px;
        }

        .logout-btn {
            background: linear-gradient(135deg, var(--primary-color), #c0392b);
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            font-weight: 600;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            padding: 25px;
            text-align: center;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-color);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stat-icon {
            font-size: 48px;
            margin-bottom: 15px;
            background: linear-gradient(135deg, var(--primary-color), #c0392b);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: var(--secondary-color);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 14px;
            font-weight: 600;
        }

        .card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .card h2 {
            color: var(--secondary-color);
            font-size: 24px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f3f4;
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h2::after {
            content: '';
            position: absolute;
            bottom: -2px;
            right: 0;
            width: 80px;
            height: 2px;
            background: var(--primary-color);
        }

        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
            animation: slideIn 0.5s ease;
        }

        .success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* أنماط النماذج */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--secondary-color);
        }

        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            transition: var(--transition);
            font-size: 14px;
        }

        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--info-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }

        .submit-btn {
            background: linear-gradient(135deg, var(--success-color), #219a52);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(39, 174, 96, 0.3);
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        /* أنماط العروض */
        .offer-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 20px;
            border-left: 4px solid var(--info-color);
            transition: var(--transition);
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .offer-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .best-offer {
            border-left-color: var(--success-color) !important;
            background: linear-gradient(135deg, #f8fff8 0%, #e8f5e8 100%);
        }

        .best-offer-badge {
            background: var(--success-color);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 15px;
            display: inline-block;
        }

        .offer-price {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            font-weight: bold;
            font-size: 24px;
            margin: 15px 0;
            text-align: center;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.3);
        }

        .seller-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .seller-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color), #c0392b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .offer-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }

        .detail-item label {
            color: #6c757d;
            font-size: 12px;
            display: block;
            margin-bottom: 5px;
        }

        .detail-item div {
            color: var(--secondary-color);
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .btn-approve {
            background: linear-gradient(135deg, var(--success-color), #219a52);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
        }

        .btn-reject {
            background: linear-gradient(135deg, var(--primary-color), #c0392b);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
        }

        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.4);
        }

        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
        }

        .contact-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-contact {
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: white;
            text-decoration: none;
            padding: 10px 15px;
            border-radius: 6px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: var(--transition);
        }

        .btn-contact:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 211, 102, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 80px;
            margin-bottom: 20px;
            color: #dee2e6;
        }

        .empty-state h3 {
            margin-bottom: 15px;
            color: #6c757d;
        }

        .request-group {
            margin-bottom: 30px;
        }

        .request-group-header {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
            padding: 15px 20px;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }

        .urgency-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            margin-right: 10px;
        }

        .urgent-high { background: #e74c3c; color: white; }
        .urgent-medium { background: #f39c12; color: white; }
        .urgent-low { background: #27ae60; color: white; }

        /* أنماط النجوم */
        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 5px;
            margin: 10px 0;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            font-size: 24px;
            color: #ddd;
            cursor: pointer;
            transition: var(--transition);
        }

        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #f39c12;
        }

        /* أنماط جديدة للعروض المقبولة المضغوطة */
        .compact-offers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .compact-offer-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            border-left: 4px solid var(--success-color);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            transition: var(--transition);
            position: relative;
        }

        .compact-offer-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .compact-offer-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .compact-seller-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .compact-seller-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--success-color), #219a52);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }

        .compact-price {
            background: var(--success-color);
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 16px;
        }

        .compact-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .compact-detail-item {
            display: flex;
            flex-direction: column;
        }

        .compact-detail-label {
            color: #6c757d;
            font-size: 12px;
            margin-bottom: 2px;
        }

        .compact-detail-value {
            color: var(--secondary-color);
            font-weight: 600;
        }

        .compact-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-rate {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 5px;
            flex: 1;
            font-size: 14px;
        }

        .btn-rate:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(243, 156, 18, 0.3);
        }

        .btn-contact-compact {
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 6px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: var(--transition);
            font-size: 14px;
            flex: 1;
            justify-content: center;
        }

        .btn-contact-compact:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 211, 102, 0.3);
        }

        .rated-badge {
            background: #f39c12;
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            position: absolute;
            top: 15px;
            left: 15px;
        }

        .show-more-btn {
            background: linear-gradient(135deg, #6c757d, #495057);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 20px auto 0;
        }

        .show-more-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3);
        }

        .hidden-offers {
            display: none;
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .offer-details-grid {
                grid-template-columns: 1fr;
            }
            
            .compact-offers-grid {
                grid-template-columns: 1fr;
            }
            
            .compact-details {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .card {
                padding: 20px;
            }
            
            .compact-offer-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .compact-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- عرض الرسائل -->
        <?php if (!empty($success_msg)): ?>
            <div class="message success animate__animated animate__fadeInDown">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div class="message error animate__animated animate__fadeInDown">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <!-- إشعار بخصوص ترقيم الطلبات -->
        <?php if (!checkUserRequestNumberColumn($conn)): ?>
            <div class="message error animate__animated animate__fadeInDown">
                <i class="fas fa-exclamation-triangle"></i>
                تنبيه: نظام الترقيم المخصص غير نشط. يتم استخدام الأرقام العامة للطلبات حالياً.
                <br><small>يرجى الاتصال بالدعم الفني لتفعيل نظام الترقيم المخصص لكل مستخدم.</small>
            </div>
        <?php endif; ?>

        <!-- الهيدر -->
        <div class="header glass-card">
            <div class="user-welcome">
                <h1>مرحباً، <?php echo htmlspecialchars($username); ?> 👋</h1>
                <p>لوحة تحكم المشتري - إدارة الطلبات والعروض</p>
            </div>
            <div>
                <a href="index.php" class="logout-btn" style="background: linear-gradient(135deg, #6c757d, #495057); margin-left: 10px;">
                    <i class="fas fa-home"></i>
                    الرئيسية
                </a>
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    تسجيل الخروج
                </a>
            </div>
        </div>

        <!-- الإحصائيات -->
        <div class="stats-grid">
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-number"><?php echo $total_requests; ?></div>
                <div class="stat-label">إجمالي الطلبات</div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $accepted_requests; ?></div>
                <div class="stat-label">طلبات مقبولة</div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="stat-number"><?php echo $pending_offers_count; ?></div>
                <div class="stat-label">عروض جديدة</div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-number"><?php echo $total_ratings; ?></div>
                <div class="stat-label">التقييمات</div>
            </div>
        </div>

        <!-- قسم العروض المقبولة (مضغوط) -->
        <?php if (!empty($accepted_offers)): ?>
            <div class="card">
                <h2><i class="fas fa-check-circle"></i> العروض المقبولة</h2>
                <p style="color: #6c757d; margin-bottom: 20px;">العروض التي وافقت عليها ويمكنك تقييمها أو التواصل مع البائع</p>
                
                <div class="compact-offers-grid" id="acceptedOffersGrid">
                    <?php 
                    $displayed_offers = 0;
                    foreach($accepted_offers as $index => $offer): 
                        $displayed_offers++;
                        $is_hidden = $displayed_offers > 3;
                    ?>
                        <div class="compact-offer-card <?php echo $is_hidden ? 'hidden-offers' : ''; ?>" data-offer-index="<?php echo $index; ?>">
                            <?php if ($offer['is_rated']): ?>
                                <div class="rated-badge">
                                    <i class="fas fa-star"></i> تم التقييم
                                </div>
                            <?php endif; ?>
                            
                            <div class="compact-offer-header">
                                <div class="compact-seller-info">
                                    <div class="compact-seller-avatar">
                                        <?php echo strtoupper(substr($offer['seller_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0; color: var(--secondary-color); font-size: 16px;">
                                            <?php echo htmlspecialchars($offer['seller_name']); ?>
                                        </h4>
                                        <p style="margin: 2px 0 0 0; color: #6c757d; font-size: 12px;">
                                            طلب #<?php echo getRequestDisplayNumber($offer); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="compact-price">
                                    <?php echo number_format($offer['part_price'], 0); ?> ر.س
                                </div>
                            </div>

                            <div class="compact-details">
                                <div class="compact-detail-item">
                                    <span class="compact-detail-label">السيارة</span>
                                    <span class="compact-detail-value"><?php echo htmlspecialchars($offer['car_type']); ?></span>
                                </div>
                                <div class="compact-detail-item">
                                    <span class="compact-detail-label">القطعة</span>
                                    <span class="compact-detail-value"><?php echo htmlspecialchars($offer['part_type']); ?></span>
                                </div>
                                <div class="compact-detail-item">
                                    <span class="compact-detail-label">الحالة</span>
                                    <span class="compact-detail-value"><?php echo htmlspecialchars($offer['part_condition']); ?></span>
                                </div>
                                <div class="compact-detail-item">
                                    <span class="compact-detail-label">الضمان</span>
                                    <span class="compact-detail-value"><?php echo htmlspecialchars($offer['warranty_period'] ?? 'بدون'); ?></span>
                                </div>
                            </div>

                            <div class="compact-actions">
                                <?php if (!$offer['is_rated']): ?>
                                    <button type="button" class="btn-rate" onclick="openRatingModal(<?php echo $offer['request_id']; ?>, <?php echo $offer['seller_id']; ?>, '<?php echo htmlspecialchars($offer['seller_name']); ?>', <?php echo getRequestDisplayNumber($offer); ?>)">
                                        <i class="fas fa-star"></i>
                                        تقييم البائع
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn-rate" style="background: #6c757d;" disabled>
                                        <i class="fas fa-check"></i>
                                        تم التقييم
                                    </button>
                                <?php endif; ?>
                                
                                <?php if (!empty($offer['seller_contact'])): ?>
                                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $offer['seller_contact']); ?>" 
                                       class="btn-contact-compact" 
                                       target="_blank">
                                        <i class="fab fa-whatsapp"></i>
                                        واتساب
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (count($accepted_offers) > 3): ?>
                    <button type="button" class="show-more-btn" id="showMoreBtn" onclick="toggleMoreOffers()">
                        <i class="fas fa-chevron-down"></i>
                        إظهار المزيد من العروض
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- قسم أفضل العروض -->
        <?php if (!empty($best_offers)): ?>
            <div class="card">
                <h2><i class="fas fa-crown"></i> أفضل العروض المميزة</h2>
                
                <?php foreach($best_offers as $request_id => $best_offer): ?>
                    <?php 
                    $request_offers = $offers_by_request[$request_id] ?? [];
                    $total_request_offers = count($request_offers);
                    $avg_price = $best_offer['avg_price'] ?? 0;
                    $savings = $avg_price - $best_offer['part_price'];
                    ?>
                    
                    <div class="offer-card best-offer">
                        <div class="best-offer-badge">
                            <i class="fas fa-gem"></i> أفضل عرض - طلب #<?php echo getRequestDisplayNumber($best_offer); ?>
                        </div>
                        
                        <div class="seller-info">
                            <div class="seller-avatar">
                                <?php echo strtoupper(substr($best_offer['seller_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <h3 style="margin: 0; color: var(--secondary-color);"><?php echo htmlspecialchars($best_offer['seller_name']); ?></h3>
                                <p style="margin: 5px 0 0 0; color: #6c757d;">عرض على طلبك #<?php echo getRequestDisplayNumber($best_offer); ?></p>
                            </div>
                        </div>

                        <div class="offer-price">
                            <i class="fas fa-tag"></i>
                            <?php echo number_format($best_offer['part_price'], 2); ?> ريال
                            <?php if ($savings > 0): ?>
                                <div style="font-size: 14px; margin-top: 5px;">
                                    توفير <?php echo number_format($savings, 2); ?> ريال
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="offer-details-grid">
                            <div class="detail-item">
                                <label>نوع السيارة</label>
                                <div><?php echo htmlspecialchars($best_offer['car_type']); ?></div>
                            </div>
                            <div class="detail-item">
                                <label>نوع القطعة</label>
                                <div><?php echo htmlspecialchars($best_offer['part_type']); ?></div>
                            </div>
                            <div class="detail-item">
                                <label>حالة القطعة</label>
                                <div><?php echo htmlspecialchars($best_offer['part_condition']); ?></div>
                            </div>
                            <div class="detail-item">
                                <label>فترة الضمان</label>
                                <div><?php echo htmlspecialchars($best_offer['warranty_period'] ?? 'غير محدد'); ?></div>
                            </div>
                        </div>

                        <?php if (!empty($best_offer['part_description'])): ?>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0;">
                                <strong>وصف البائع:</strong>
                                <p style="margin: 8px 0 0 0; color: #666;"><?php echo htmlspecialchars($best_offer['part_description']); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="action-buttons">
                            <form method="POST" style="flex: 1;">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="tab_token" value="<?php echo $current_tab_token; ?>">
                                <input type="hidden" name="request_id" value="<?php echo $request_id; ?>">
                                <button type="submit" name="approve_best_offer" class="btn-approve"
                                        onclick="return confirm('هل أنت متأكد من الموافقة على أفضل عرض لطلب #<?php echo getRequestDisplayNumber($best_offer); ?>؟ هذا سيرفض جميع العروض الأخرى تلقائياً.')">
                                    <i class="fas fa-check-circle"></i>
                                    الموافقة على أفضل عرض
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- قسم العروض المعلقة -->
        <?php if (!empty($offers_by_request)): ?>
            <div class="card">
                <h2><i class="fas fa-bell"></i> العروض المعلقة</h2>
                
                <?php foreach($offers_by_request as $request_id => $offers): ?>
                    <?php $request_info = $offers[0]; ?>
                    
                    <div class="request-group">
                        <div class="request-group-header">
                            <h3 style="margin: 0; color: white;">
                                طلب #<?php echo getRequestDisplayNumber($request_info); ?> - 
                                <?php echo htmlspecialchars($request_info['car_type']); ?> - 
                                <?php echo htmlspecialchars($request_info['part_type']); ?>
                                <span class="urgency-badge <?php echo 'urgent-' . ($request_info['urgency_level'] ?? 'low'); ?>">
                                    <?php 
                                    $urgency_level = $request_info['urgency_level'] ?? 'low';
                                    echo $urgency_text[$urgency_level] ?? 'عادي';
                                    ?>
                                </span>
                            </h3>
                        </div>
                        
                        <div style="padding: 20px; background: white; border-radius: 0 0 var(--border-radius) var(--border-radius);">
                            <?php foreach($offers as $offer): ?>
                                <div class="offer-card <?php echo ($offer['part_price'] == min(array_column($offers, 'part_price'))) ? 'best-offer' : ''; ?>">
                                    <?php if ($offer['part_price'] == min(array_column($offers, 'part_price'))): ?>
                                        <div class="best-offer-badge">
                                            <i class="fas fa-crown"></i> أفضل سعر
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="seller-info">
                                        <div class="seller-avatar">
                                            <?php echo strtoupper(substr($offer['seller_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <h3 style="margin: 0; color: var(--secondary-color);"><?php echo htmlspecialchars($offer['seller_name']); ?></h3>
                                            <?php if (!empty($offer['seller_city'])): ?>
                                                <p style="margin: 5px 0 0 0; color: #6c757d;">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?php echo htmlspecialchars($offer['seller_city']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="offer-price">
                                        <?php echo number_format($offer['part_price'], 2); ?> ريال
                                    </div>

                                    <div class="offer-details-grid">
                                        <div class="detail-item">
                                            <label>حالة القطعة</label>
                                            <div><?php echo htmlspecialchars($offer['part_condition']); ?></div>
                                        </div>
                                        <div class="detail-item">
                                            <label>الضمان</label>
                                            <div><?php echo htmlspecialchars($offer['warranty_period'] ?? 'بدون ضمان'); ?></div>
                                        </div>
                                        <div class="detail-item">
                                            <label>وقت التوصيل</label>
                                            <div><?php echo $offer['delivery_time'] ?? 1; ?> يوم</div>
                                        </div>
                                        <div class="detail-item">
                                            <label>تاريخ العرض</label>
                                            <div><?php echo date('Y/m/d - h:i A', strtotime($offer['created_at'])); ?></div>
                                        </div>
                                    </div>

                                    <?php if (!empty($offer['part_description'])): ?>
                                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin: 15px 0;">
                                            <strong>وصف البائع:</strong>
                                            <p style="margin: 8px 0 0 0; color: #666;"><?php echo htmlspecialchars($offer['part_description']); ?></p>
                                        </div>
                                    <?php endif; ?>

                                    <div class="action-buttons">
                                        <form method="POST" style="flex: 1;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="tab_token" value="<?php echo $current_tab_token; ?>">
                                            <input type="hidden" name="detail_id" value="<?php echo $offer['detail_id']; ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $offer['request_id']; ?>">
                                            <input type="hidden" name="seller_id" value="<?php echo $offer['seller_id']; ?>">
                                            <button type="submit" name="approve_offer" class="btn-approve"
                                                    onclick="return confirm('هل أنت متأكد من الموافقة على عرض <?php echo htmlspecialchars($offer['seller_name']); ?> للطلب #<?php echo getRequestDisplayNumber($offer); ?>؟ هذا سيرفض جميع العروض الأخرى تلقائياً.')">
                                                <i class="fas fa-check"></i>
                                                قبول العرض
                                            </button>
                                        </form>
                                        <form method="POST" style="flex: 1;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                            <input type="hidden" name="tab_token" value="<?php echo $current_tab_token; ?>">
                                            <input type="hidden" name="detail_id" value="<?php echo $offer['detail_id']; ?>">
                                            <input type="hidden" name="request_id" value="<?php echo $offer['request_id']; ?>">
                                            <input type="hidden" name="seller_id" value="<?php echo $offer['seller_id']; ?>">
                                            <button type="submit" name="reject_offer" class="btn-reject"
                                                    onclick="return confirm('هل أنت متأكد من رفض عرض <?php echo htmlspecialchars($offer['seller_name']); ?> للطلب #<?php echo getRequestDisplayNumber($offer); ?>؟')">
                                                <i class="fas fa-times"></i>
                                                رفض العرض
                                            </button>
                                        </form>
                                    </div>

                                    <?php if (!empty($offer['seller_contact'])): ?>
                                        <div class="contact-buttons">
                                            <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $offer['seller_contact']); ?>" 
                                               class="btn-contact" 
                                               target="_blank">
                                                <i class="fab fa-whatsapp"></i>
                                                التواصل عبر واتساب
                                            </a>
                                            <a href="tel:<?php echo htmlspecialchars($offer['seller_contact']); ?>" 
                                               class="btn-contact" 
                                               style="background: linear-gradient(135deg, #3498db, #2980b9);">
                                                <i class="fas fa-phone"></i>
                                                اتصل بالبائع
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="card">
                <h2><i class="fas fa-bell"></i> عروض جديدة</h2>
                <div class="empty-state">
                    <i class="fas fa-bell-slash"></i>
                    <h3>لا توجد عروض جديدة</h3>
                    <p>سيظهر هنا العروض المرسلة من البائعين على طلباتك</p>
                </div>
            </div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <!-- نموذج إرسال طلب جديد -->
            <div class="card">
                <h2><i class="fas fa-plus-circle"></i> إرسال طلب جديد</h2>
                <form method="POST" id="requestForm" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="tab_token" value="<?php echo $current_tab_token; ?>">
                    
                    <div class="form-group">
                        <label class="form-label">نوع السيارة *</label>
                        <input type="text" name="car_type" class="form-input" placeholder="مثال: تويوتا كامري 2020" 
                               value="<?php echo isset($_POST['car_type']) ? htmlspecialchars($_POST['car_type']) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">نوع القطعة *</label>
                        <input type="text" name="part_type" class="form-input" placeholder="مثال: مكابح أمامية" 
                               value="<?php echo isset($_POST['part_type']) ? htmlspecialchars($_POST['part_type']) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">المواصفات المطلوبة *</label>
                        <textarea name="specifications" class="form-textarea" placeholder="اذكر المواصفات التفصيلية للقطعة المطلوبة..." required><?php echo isset($_POST['specifications']) ? htmlspecialchars($_POST['specifications']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">درجة الإلحاح</label>
                        <select name="urgency_level" class="form-select">
                            <option value="low" <?php echo (isset($_POST['urgency_level']) && $_POST['urgency_level'] == 'low') ? 'selected' : ''; ?>>عادي</option>
                            <option value="medium" <?php echo (isset($_POST['urgency_level']) && $_POST['urgency_level'] == 'medium') ? 'selected' : ''; ?>>متوسط</option>
                            <option value="high" <?php echo (isset($_POST['urgency_level']) && $_POST['urgency_level'] == 'high') ? 'selected' : ''; ?>>عاجل</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">صورة القطعة (اختياري)</label>
                        <input type="file" name="part_image" class="form-input" accept="image/*">
                    </div>

                    <button type="submit" name="submit_request" class="submit-btn">
                        <i class="fas fa-paper-plane"></i>
                        إرسال الطلب
                    </button>
                </form>
            </div>

            <!-- الطلبات السابقة -->
            <div class="card">
                <h2><i class="fas fa-history"></i> آخر الطلبات</h2>
                
                <?php if ($previous_requests_result && $previous_requests_result->num_rows > 0): ?>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php while($request = $previous_requests_result->fetch_assoc()): ?>
                            <div class="offer-card">
                                <div style="display: flex; justify-content: between; align-items: center; margin-bottom: 15px;">
                                    <h3 style="margin: 0; color: var(--secondary-color);">
                                        طلب #<?php echo getRequestDisplayNumber($request); ?>
                                    </h3>
                                    <span class="urgency-badge <?php echo 'urgent-' . ($request['urgency_level'] ?? 'low'); ?>">
                                        <?php 
                                        $urgency_level = $request['urgency_level'] ?? 'low';
                                        echo $urgency_text[$urgency_level] ?? 'عادي';
                                        ?>
                                    </span>
                                </div>
                                
                                <div class="offer-details-grid">
                                    <div class="detail-item">
                                        <label>نوع السيارة</label>
                                        <div><?php echo htmlspecialchars($request['car_type']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <label>نوع القطعة</label>
                                        <div><?php echo htmlspecialchars($request['part_type']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <label>تاريخ الطلب</label>
                                        <div><?php echo date('Y/m/d - h:i A', strtotime($request['request_date'])); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <label>الحالة</label>
                                        <div>
                                            <?php if ($request['is_rated']): ?>
                                                <span style="color: var(--success-color); font-weight: bold;">
                                                    <i class="fas fa-star"></i> تم التقييم
                                                </span>
                                            <?php elseif ($request['pending_offers_count'] > 0): ?>
                                                <span style="color: var(--warning-color); font-weight: bold;">
                                                    <i class="fas fa-bell"></i> <?php echo $request['pending_offers_count']; ?> عروض
                                                </span>
                                            <?php else: ?>
                                                <span style="color: var(--info-color); font-weight: bold;">
                                                    <i class="fas fa-clock"></i> قيد الانتظار
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if (!empty($request['specifications'])): ?>
                                    <div style="background: #f8f9fa; padding: 12px; border-radius: 6px; margin-top: 10px;">
                                        <strong>المواصفات:</strong>
                                        <p style="margin: 5px 0 0 0; color: #666;"><?php echo htmlspecialchars($request['specifications']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>لا توجد طلبات سابقة</h3>
                        <p>لم تقم بإرسال أي طلبات بعد. ابدأ بإرسال طلبك الأول!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- قسم التقييمات -->
        <div class="dashboard-grid">
            <!-- الطلبات الجاهزة للتقييم -->
            <div class="card">
                <h2><i class="fas fa-star"></i> طلبات جاهزة للتقييم</h2>
                
                <?php if (!empty($rateable_requests)): ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach($rateable_requests as $request): ?>
                            <div class="offer-card">
                                <h3 style="margin: 0 0 15px 0; color: var(--secondary-color);">
                                    طلب #<?php echo getRequestDisplayNumber($request); ?>
                                </h3>
                                
                                <div class="offer-details-grid">
                                    <div class="detail-item">
                                        <label>البائع</label>
                                        <div><?php echo htmlspecialchars($request['seller_name']); ?></div>
                                    </div>
                                    <div class="detail-item">
                                        <label>سعر القطعة</label>
                                        <div><?php echo number_format($request['part_price'], 2); ?> ريال</div>
                                    </div>
                                    <div class="detail-item">
                                        <label>حالة القطعة</label>
                                        <div><?php echo htmlspecialchars($request['part_condition']); ?></div>
                                    </div>
                                </div>

                                <form method="POST" style="margin-top: 15px;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="tab_token" value="<?php echo $current_tab_token; ?>">
                                    <input type="hidden" name="request_id" value="<?php echo $request['request_id']; ?>">
                                    <input type="hidden" name="seller_id" value="<?php echo $request['seller_id']; ?>">
                                    
                                    <div class="form-group">
                                        <label class="form-label">تقييم البائع</label>
                                        <div class="star-rating">
                                            <input type="radio" id="star5-<?php echo $request['request_id']; ?>" name="rating" value="5" required>
                                            <label for="star5-<?php echo $request['request_id']; ?>"><i class="fas fa-star"></i></label>
                                            
                                            <input type="radio" id="star4-<?php echo $request['request_id']; ?>" name="rating" value="4">
                                            <label for="star4-<?php echo $request['request_id']; ?>"><i class="fas fa-star"></i></label>
                                            
                                            <input type="radio" id="star3-<?php echo $request['request_id']; ?>" name="rating" value="3">
                                            <label for="star3-<?php echo $request['request_id']; ?>"><i class="fas fa-star"></i></label>
                                            
                                            <input type="radio" id="star2-<?php echo $request['request_id']; ?>" name="rating" value="2">
                                            <label for="star2-<?php echo $request['request_id']; ?>"><i class="fas fa-star"></i></label>
                                            
                                            <input type="radio" id="star1-<?php echo $request['request_id']; ?>" name="rating" value="1">
                                            <label for="star1-<?php echo $request['request_id']; ?>"><i class="fas fa-star"></i></label>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">تعليق (اختياري)</label>
                                        <textarea name="comment" class="form-textarea" placeholder="اكتب تعليقك عن تجربتك مع البائع..."><?php echo isset($_POST['comment']) ? htmlspecialchars($_POST['comment']) : ''; ?></textarea>
                                    </div>

                                    <button type="submit" name="submit_rating" class="submit-btn">
                                        <i class="fas fa-star"></i>
                                        إرسال التقييم
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-star"></i>
                        <h3>لا توجد طلبات جاهزة للتقييم</h3>
                        <p>سيظهر هنا الطلبات التي تم قبولها وتحتاج لتقييم البائع</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- التقييمات السابقة -->
            <div class="card">
                <h2><i class="fas fa-history"></i> تقييماتك السابقة</h2>
                
                <?php if (!empty($previous_ratings)): ?>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach($previous_ratings as $rating): ?>
                            <div class="offer-card">
                                <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 10px;">
                                    <div>
                                        <h3 style="margin: 0; color: var(--secondary-color);">
                                            تقييم لطلب #<?php echo getRequestDisplayNumber($rating); ?>
                                        </h3>
                                        <p style="margin: 5px 0 0 0; color: #6c757d;">
                                            البائع: <?php echo htmlspecialchars($rating['seller_name']); ?>
                                        </p>
                                    </div>
                                    <div style="text-align: left;">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= $rating['rating']): ?>
                                                <i class="fas fa-star" style="color: #f39c12;"></i>
                                            <?php else: ?>
                                                <i class="far fa-star" style="color: #ddd;"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                
                                <?php if (!empty($rating['comment'])): ?>
                                    <div style="background: #f8f9fa; padding: 12px; border-radius: 6px; margin-top: 10px;">
                                        <strong>تعليقك:</strong>
                                        <p style="margin: 5px 0 0 0; color: #666;"><?php echo htmlspecialchars($rating['comment']); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <div style="margin-top: 10px; color: #6c757d; font-size: 14px;">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo date('Y/m/d - h:i A', strtotime($rating['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-star"></i>
                        <h3>لا توجد تقييمات سابقة</h3>
                        <p>لم تقم بتقييم أي من الطلبات بعد</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- مودال التقييم -->
    <div id="ratingModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div class="card" style="max-width: 500px; width: 90%; margin: 20px; max-height: 90vh; overflow-y: auto;">
            <h2><i class="fas fa-star"></i> تقييم البائع</h2>
            <form method="POST" id="ratingForm">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="tab_token" value="<?php echo $current_tab_token; ?>">
                <input type="hidden" name="request_id" id="modalRequestId">
                <input type="hidden" name="seller_id" id="modalSellerId">
                
                <div class="form-group">
                    <label class="form-label">طلب رقم: <span id="modalRequestNumber" style="color: var(--primary-color); font-weight: bold;"></span></label>
                </div>
                
                <div class="form-group">
                    <label class="form-label">البائع: <span id="modalSellerName" style="color: var(--primary-color); font-weight: bold;"></span></label>
                </div>
                
                <div class="form-group">
                    <label class="form-label">التقييم *</label>
                    <div class="star-rating" id="modalStarRating">
                        <input type="radio" id="modal-star5" name="rating" value="5" required>
                        <label for="modal-star5"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="modal-star4" name="rating" value="4">
                        <label for="modal-star4"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="modal-star3" name="rating" value="3">
                        <label for="modal-star3"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="modal-star2" name="rating" value="2">
                        <label for="modal-star2"><i class="fas fa-star"></i></label>
                        
                        <input type="radio" id="modal-star1" name="rating" value="1">
                        <label for="modal-star1"><i class="fas fa-star"></i></label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">تعليق (اختياري)</label>
                    <textarea name="comment" class="form-textarea" placeholder="اكتب تعليقك عن تجربتك مع البائع..."></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" name="submit_rating" class="submit-btn" style="flex: 1;">
                        <i class="fas fa-star"></i>
                        إرسال التقييم
                    </button>
                    <button type="button" class="btn-reject" onclick="closeRatingModal()" style="flex: 1;">
                        <i class="fas fa-times"></i>
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // نظام النجوم التفاعلي
        document.querySelectorAll('.star-rating').forEach(rating => {
            const stars = rating.querySelectorAll('input[type="radio"]');
            const labels = rating.querySelectorAll('label');
            
            stars.forEach((star, index) => {
                star.addEventListener('change', function() {
                    labels.forEach(label => {
                        label.style.color = '#ddd';
                    });
                    
                    for (let i = stars.length - 1; i >= index; i--) {
                        labels[i].style.color = '#f39c12';
                    }
                });
                
                star.addEventListener('mouseover', function() {
                    for (let i = stars.length - 1; i >= index; i--) {
                        labels[i].style.color = '#f39c12';
                    }
                });
                
                star.addEventListener('mouseout', function() {
                    const checked = rating.querySelector('input:checked');
                    if (!checked) {
                        labels.forEach(label => {
                            label.style.color = '#ddd';
                        });
                    }
                });
            });
        });

        // إظهار/إخفاء المزيد من العروض
        function toggleMoreOffers() {
            const hiddenOffers = document.querySelectorAll('.hidden-offers');
            const showMoreBtn = document.getElementById('showMoreBtn');
            
            hiddenOffers.forEach(offer => {
                offer.style.display = offer.style.display === 'none' ? 'block' : 'none';
            });
            
            if (hiddenOffers[0].style.display === 'none') {
                showMoreBtn.innerHTML = '<i class="fas fa-chevron-down"></i> إظهار المزيد من العروض';
            } else {
                showMoreBtn.innerHTML = '<i class="fas fa-chevron-up"></i> إظهار عدد أقل';
            }
        }

        // فتح مودال التقييم
        function openRatingModal(requestId, sellerId, sellerName, requestNumber) {
            document.getElementById('modalRequestId').value = requestId;
            document.getElementById('modalSellerId').value = sellerId;
            document.getElementById('modalSellerName').textContent = sellerName;
            document.getElementById('modalRequestNumber').textContent = requestNumber;
            document.getElementById('ratingModal').style.display = 'flex';
            
            // إعادة تعيين النجوم
            const stars = document.querySelectorAll('#modalStarRating input');
            const labels = document.querySelectorAll('#modalStarRating label');
            stars.forEach(star => star.checked = false);
            labels.forEach(label => label.style.color = '#ddd');
        }

        // إغلاق مودال التقييم
        function closeRatingModal() {
            document.getElementById('ratingModal').style.display = 'none';
        }

        // إغلاق المودال عند النقر خارج المحتوى
        document.getElementById('ratingModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRatingModal();
            }
        });

        // الحفاظ على حالة النموذج بعد الإرسال
        document.addEventListener('DOMContentLoaded', function() {
            // إعادة تعيين حالة النماذج إذا كانت هناك رسالة نجاح
            const successMsg = document.querySelector('.message.success');
            if (successMsg) {
                // إذا كانت الرسالة تتعلق بإرسال طلب جديد، أعد تعيين النموذج
                if (successMsg.textContent.includes('تم إرسال طلبك بنجاح')) {
                    document.getElementById('requestForm').reset();
                }
            }
        });
    </script>
</body>
</html>
<?php
// إغلاق اتصال قاعدة البيانات
if (isset($conn)) {
    $conn->close();
}