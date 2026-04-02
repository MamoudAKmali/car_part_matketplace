<?php
session_start();
include 'config.php';

// التحقق من اتصال قاعدة البيانات
if (!$conn) {
    die("❌ فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

// إنشاء CSRF token إذا لم يكن موجوداً
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// التحقق من تسجيل الدخول
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'seller') {
    header("Location: login.php");
    exit();
}

$seller_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$success_msg = '';
$error_msg = '';

// معالجة البحث والتصفية
$search_term = '';
$filter_status = '';
$where_conditions = [];
$params = [$seller_id, $seller_id, $seller_id];
$param_types = "iii";

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    if (isset($_GET['search']) && !empty($_GET['search'])) {
        $search_term = trim($_GET['search']);
        $where_conditions[] = "(r.car_type LIKE ? OR r.part_type LIKE ? OR r.specifications LIKE ? OR u.username LIKE ?)";
        $param_types .= "ssss";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
        $params[] = "%$search_term%";
    }
    
    if (isset($_GET['status']) && !empty($_GET['status'])) {
        $filter_status = $_GET['status'];
        switch ($filter_status) {
            case 'interested':
                $where_conditions[] = "ra.status = 'approved'";
                break;
            case 'sent':
                $where_conditions[] = "pd.status = 'pending'";
                break;
            case 'approved':
                $where_conditions[] = "pd.status = 'accepted'";
                break;
            case 'seller_accepted':
                $where_conditions[] = "pd.status = 'seller_accepted'";
                break;
            case 'rejected':
                $where_conditions[] = "pd.status = 'rejected'";
                break;
            case 'rated':
                $where_conditions[] = "rt.rating_id IS NOT NULL";
                break;
            case 'pending':
                $where_conditions[] = "ra.status IS NULL AND pd.status IS NULL";
                break;
        }
    }
}

// === منطق إبداء الاهتمام ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'show_interest') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_msg = "❌ طلب غير صالح";
    } else {
        $request_id = intval($_POST['request_id']);
        try {
            // التحقق من أن الطلب لم يتم رفضه مسبقاً
            $check_rejection_sql = "SELECT detail_id FROM part_details WHERE request_id = ? AND seller_id = ? AND status = 'rejected'";
            $check_rejection_stmt = $conn->prepare($check_rejection_sql);
            if (!$check_rejection_stmt) {
                throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
            }
            $check_rejection_stmt->bind_param("ii", $request_id, $seller_id);
            $check_rejection_stmt->execute();
            $rejection_result = $check_rejection_stmt->get_result();
            
            if ($rejection_result->num_rows > 0) {
                $error_msg = "❌ لا يمكن إبداء الاهتمام بطلب تم رفضه مسبقاً";
            } else {
                $check_sql = "SELECT approval_id FROM request_approvals WHERE request_id = ? AND seller_id = ?";
                $check_stmt = $conn->prepare($check_sql);
                if (!$check_stmt) {
                    throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
                }
                $check_stmt->bind_param("ii", $request_id, $seller_id);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows === 0) {
                    $insert_sql = "INSERT INTO request_approvals (request_id, seller_id, status) VALUES (?, ?, 'approved')";
                    $insert_stmt = $conn->prepare($insert_sql);
                    if (!$insert_stmt) {
                        throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
                    }
                    $insert_stmt->bind_param("ii", $request_id, $seller_id);
                    
                    if ($insert_stmt->execute()) {
                        $success_msg = "✅ تم إبداء الاهتمام بالطلب بنجاح!";
                    } else {
                        $error_msg = "❌ حدث خطأ في إبداء الاهتمام: " . $insert_stmt->error;
                    }
                    $insert_stmt->close();
                } else {
                    $error_msg = "❌ لقد أبديت اهتمامك بهذا الطلب مسبقاً";
                }
                $check_stmt->close();
            }
            $check_rejection_stmt->close();
        } catch (Exception $e) {
            $error_msg = "❌ خطأ في النظام: " . $e->getMessage();
        }
    }
}

// === منطق إرسال تفاصيل القطعة ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'send_part_details') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_msg = "❌ طلب غير صالح";
    } else {
        $request_id = intval($_POST['request_id']);
        $part_type = trim($_POST['part_type']);
        $part_condition = trim($_POST['part_condition']);
        $part_price = floatval($_POST['part_price']);
        $part_description = trim($_POST['part_description'] ?? '');
        $warranty_period = isset($_POST['warranty']) ? trim($_POST['warranty']) : 'بدون ضمان';
        $delivery_time = isset($_POST['delivery_time']) ? intval($_POST['delivery_time']) : 1;

        if (empty($part_type) || empty($part_condition) || $part_price <= 0) {
            $error_msg = "❌ جميع الحقول مطلوبة ويجب أن يكون السعر أكبر من الصفر";
        } else {
            try {
                // التحقق من أن الطلب لم يتم رفضه مسبقاً
                $check_rejection_sql = "SELECT detail_id FROM part_details WHERE request_id = ? AND seller_id = ? AND status = 'rejected'";
                $check_rejection_stmt = $conn->prepare($check_rejection_sql);
                if (!$check_rejection_stmt) {
                    throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
                }
                $check_rejection_stmt->bind_param("ii", $request_id, $seller_id);
                $check_rejection_stmt->execute();
                $rejection_result = $check_rejection_stmt->get_result();
                
                if ($rejection_result->num_rows > 0) {
                    $error_msg = "❌ لا يمكن إرسال تفاصيل لطلب تم رفضه مسبقاً";
                } else {
                    $get_buyer_sql = "SELECT buyer_id FROM requests WHERE request_id = ?";
                    $get_buyer_stmt = $conn->prepare($get_buyer_sql);
                    if (!$get_buyer_stmt) {
                        throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
                    }
                    $get_buyer_stmt->bind_param("i", $request_id);
                    $get_buyer_stmt->execute();
                    $buyer_result = $get_buyer_stmt->get_result();
                    
                    if ($buyer_result->num_rows === 0) {
                        $error_msg = "❌ الطلب غير موجود";
                    } else {
                        $buyer_data = $buyer_result->fetch_assoc();
                        $buyer_id = $buyer_data['buyer_id'];
                        
                        // التحقق من وجود تفاصيل سابقة باستخدام detail_id
                        $check_existing_sql = "SELECT detail_id FROM part_details WHERE request_id = ? AND seller_id = ?";
                        $check_existing_stmt = $conn->prepare($check_existing_sql);
                        if (!$check_existing_stmt) {
                            throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
                        }
                        $check_existing_stmt->bind_param("ii", $request_id, $seller_id);
                        $check_existing_stmt->execute();
                        $existing_result = $check_existing_stmt->get_result();
                        
                        if ($existing_result->num_rows > 0) {
                            // تحديث البيانات الموجودة مع الأعمدة الصحيحة
                            $update_sql = "UPDATE part_details SET 
                                part_type = ?, 
                                part_condition = ?, 
                                part_price = ?, 
                                part_description = ?, 
                                warranty_period = ?, 
                                delivery_time = ?, 
                                buyer_id = ?, 
                                status = 'pending', 
                                updated_at = NOW() 
                                WHERE request_id = ? AND seller_id = ?";
                            
                            $update_stmt = $conn->prepare($update_sql);
                            if (!$update_stmt) {
                                throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
                            }
                            $update_stmt->bind_param("ssdsisiii", 
                                $part_type, $part_condition, $part_price, $part_description, 
                                $warranty_period, $delivery_time, $buyer_id, 
                                $request_id, $seller_id
                            );
                            
                            if ($update_stmt->execute()) {
                                $success_msg = "✅ تم تحديث تفاصيل القطعة بنجاح!";
                            } else {
                                $error_msg = "❌ حدث خطأ في تحديث التفاصيل: " . $update_stmt->error;
                            }
                            $update_stmt->close();
                        } else {
                            // إرسال تفاصيل جديدة مع الأعمدة الصحيحة
                            $insert_sql = "INSERT INTO part_details (
                                request_id, seller_id, buyer_id, part_type, part_condition, 
                                part_price, part_description, warranty_period, delivery_time, status
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
                            
                            $insert_stmt = $conn->prepare($insert_sql);
                            if (!$insert_stmt) {
                                throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
                            }
                            $insert_stmt->bind_param("iiissdsii", 
                                $request_id, $seller_id, $buyer_id, $part_type, $part_condition, 
                                $part_price, $part_description, $warranty_period, $delivery_time
                            );
                            
                            if ($insert_stmt->execute()) {
                                $success_msg = "✅ تم إرسال تفاصيل القطعة بنجاح!";
                            } else {
                                $error_msg = "❌ حدث خطأ في إرسال التفاصيل: " . $insert_stmt->error;
                            }
                            $insert_stmt->close();
                        }
                        $check_existing_stmt->close();
                    }
                    $get_buyer_stmt->close();
                }
                $check_rejection_stmt->close();
            } catch (Exception $e) {
                $error_msg = "❌ خطأ في النظام: " . $e->getMessage();
            }
        }
    }
}

// === منطق التقييم ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'submit_rating') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error_msg = "❌ طلب غير صالح";
    } else {
        $request_id = intval($_POST['request_id']);
        $rating = intval($_POST['rating']);
        $comment = trim($_POST['comment'] ?? '');
        
        try {
            if ($rating < 1 || $rating > 5) {
                throw new Exception("التقييم يجب أن يكون بين 1 و 5 نجوم");
            }
            
            // التحقق من أن البائع يمكنه تقييم هذا الطلب
            $check_sql = "SELECT pd.detail_id 
                         FROM part_details pd 
                         WHERE pd.request_id = ? AND pd.seller_id = ? AND pd.status = 'seller_accepted'
                         AND NOT EXISTS (SELECT 1 FROM ratings WHERE seller_id = ? AND request_id = ?)";
            
            $check_stmt = $conn->prepare($check_sql);
            if (!$check_stmt) {
                throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
            }
            $check_stmt->bind_param("iiii", $request_id, $seller_id, $seller_id, $request_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                throw new Exception("لا يمكن تقييم هذا الطلب أو أنه تم تقييمه مسبقاً");
            }
            
            $buyer_sql = "SELECT buyer_id FROM requests WHERE request_id = ?";
            $buyer_stmt = $conn->prepare($buyer_sql);
            if (!$buyer_stmt) {
                throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
            }
            $buyer_stmt->bind_param("i", $request_id);
            $buyer_stmt->execute();
            $buyer_result = $buyer_stmt->get_result();
            
            if ($buyer_result->num_rows === 0) {
                throw new Exception("الطلب غير موجود");
            }
            
            $buyer_data = $buyer_result->fetch_assoc();
            $buyer_id = $buyer_data['buyer_id'];
            
            $insert_sql = "INSERT INTO ratings (seller_id, buyer_id, request_id, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
            $insert_stmt = $conn->prepare($insert_sql);
            if (!$insert_stmt) {
                throw new Exception("خطأ في إعداد الاستعلام: " . $conn->error);
            }
            $insert_stmt->bind_param("iiiis", $seller_id, $buyer_id, $request_id, $rating, $comment);
            
            if ($insert_stmt->execute()) {
                $success_msg = "✅ تم إضافة التقييم بنجاح! شكراً لك";
            } else {
                throw new Exception("فشل في إضافة التقييم: " . $insert_stmt->error);
            }
            
            $insert_stmt->close();
            $check_stmt->close();
            $buyer_stmt->close();
        } catch (Exception $e) {
            $error_msg = "❌ " . $e->getMessage();
        }
    }
}

// إذا كانت هناك أي رسائل، احفظها في الجلسة ووجه
if (!empty($success_msg) || !empty($error_msg)) {
    $_SESSION['success_msg'] = $success_msg;
    $_SESSION['error_msg'] = $error_msg;
    header("Location: seller_dashboard.php");
    exit();
}

// جلب الطلبات مع البحث والتصفية
try {
    // أولاً، تحقق من وجود الأعمدة في الجدول
    $check_columns_sql = "SHOW COLUMNS FROM part_details LIKE 'seller_accepted_at'";
    $columns_result = $conn->query($check_columns_sql);
    $has_seller_accepted_at = $columns_result->num_rows > 0;
    
    $check_rejection_sql = "SHOW COLUMNS FROM part_details LIKE 'rejection_reason'";
    $rejection_result = $conn->query($check_rejection_sql);
    $has_rejection_reason = $rejection_result->num_rows > 0;
    
    $sql = "SELECT 
                r.request_id, 
                r.car_type, 
                r.part_type, 
                r.specifications, 
                r.request_date, 
                r.image_path,
                r.urgency_level,
                u.username as buyer_name, 
                u.contact as buyer_contact,
                u.email as buyer_email,
                u.city as buyer_city,
                ra.status as approval_status,
                pd.status as part_details_status,";
    
    // أضف الأعمدة فقط إذا كانت موجودة
    if ($has_seller_accepted_at) {
        $sql .= "pd.seller_accepted_at,";
    }
    
    if ($has_rejection_reason) {
        $sql .= "pd.rejection_reason,";
    }
    
    $sql .= "pd.detail_id,
                pd.part_price as offered_price,
                pd.part_condition as current_condition,
                pd.part_description as current_description,
                pd.warranty_period,
                pd.delivery_time,
                pd.created_at as offer_created_at,
                pd.updated_at as offer_updated_at,
                rt.rating_id as is_rated,
                rt.rating as user_rating,
                rt.comment as rating_comment,
                rt.created_at as rating_date
            FROM requests r
            INNER JOIN users u ON r.buyer_id = u.user_id
            LEFT JOIN request_approvals ra ON r.request_id = ra.request_id AND ra.seller_id = ?
            LEFT JOIN part_details pd ON r.request_id = pd.request_id AND pd.seller_id = ?
            LEFT JOIN ratings rt ON r.request_id = rt.request_id AND rt.seller_id = ?";
    
    if (!empty($where_conditions)) {
        $sql .= " WHERE " . implode(" AND ", $where_conditions);
    }
    
    $sql .= " ORDER BY 
                CASE 
                    WHEN r.urgency_level = 'high' THEN 1 
                    WHEN r.urgency_level = 'medium' THEN 2 
                    ELSE 3 
                END,
                r.request_date DESC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("خطأ في إعداد استعلام الطلبات: " . $conn->error);
    }
    
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if (!$result) {
        throw new Exception("خطأ في تنفيذ استعلام الطلبات: " . $stmt->error);
    }
    
    $total_requests = $result->num_rows;
    
    // جلب الإحصائيات
    $stats_sql = "SELECT 
                    COUNT(DISTINCT r.request_id) as total_requests,
                    COUNT(DISTINCT CASE WHEN ra.status = 'approved' THEN r.request_id END) as accepted_count,
                    COUNT(DISTINCT CASE WHEN pd.status = 'pending' THEN r.request_id END) as sent_details_count,
                    COUNT(DISTINCT CASE WHEN pd.status = 'accepted' THEN r.request_id END) as approved_count,
                    COUNT(DISTINCT CASE WHEN pd.status = 'seller_accepted' THEN r.request_id END) as seller_accepted_count,
                    COUNT(DISTINCT CASE WHEN pd.status = 'rejected' THEN r.request_id END) as rejected_count,
                    COUNT(DISTINCT CASE WHEN rt.rating_id IS NOT NULL THEN r.request_id END) as rated_count
                  FROM requests r
                  LEFT JOIN request_approvals ra ON r.request_id = ra.request_id AND ra.seller_id = ?
                  LEFT JOIN part_details pd ON r.request_id = pd.request_id AND pd.seller_id = ?
                  LEFT JOIN ratings rt ON r.request_id = rt.request_id AND rt.seller_id = ?";
    
    $stats_stmt = $conn->prepare($stats_sql);
    if (!$stats_stmt) {
        throw new Exception("خطأ في إعداد استعلام الإحصائيات: " . $conn->error);
    }
    $stats_stmt->bind_param("iii", $seller_id, $seller_id, $seller_id);
    $stats_stmt->execute();
    $stats_result = $stats_stmt->get_result();
    
    if ($stats_result) {
        $stats_data = $stats_result->fetch_assoc();
        $accepted_count = $stats_data['accepted_count'] ?? 0;
        $sent_details_count = $stats_data['sent_details_count'] ?? 0;
        $approved_count = $stats_data['approved_count'] ?? 0;
        $seller_accepted_count = $stats_data['seller_accepted_count'] ?? 0;
        $rejected_count = $stats_data['rejected_count'] ?? 0;
        $rated_count = $stats_data['rated_count'] ?? 0;
    } else {
        $accepted_count = 0;
        $sent_details_count = 0;
        $approved_count = 0;
        $seller_accepted_count = 0;
        $rejected_count = 0;
        $rated_count = 0;
    }
    $stats_stmt->close();
    
} catch (Exception $e) {
    $error_msg = "خطأ في جلب البيانات: " . $e->getMessage();
    $result = null;
    $total_requests = 0;
    $accepted_count = 0;
    $sent_details_count = 0;
    $approved_count = 0;
    $seller_accepted_count = 0;
    $rejected_count = 0;
    $rated_count = 0;
}

// جلب التقييمات والإحصائيات
try {
    $ratings_sql = "SELECT 
                    AVG(rating) as avg_rating, 
                    COUNT(*) as total_ratings,
                    SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_stars,
                    SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_stars,
                    SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_stars,
                    SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_stars,
                    SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_stars
                  FROM ratings WHERE seller_id = ?";
    $ratings_stmt = $conn->prepare($ratings_sql);
    if ($ratings_stmt) {
        $ratings_stmt->bind_param("i", $seller_id);
        $ratings_stmt->execute();
        $ratings_result = $ratings_stmt->get_result();
        
        if ($ratings_result) {
            $ratings_data = $ratings_result->fetch_assoc();
            
            $avg_rating = $ratings_data['avg_rating'] ? round($ratings_data['avg_rating'], 1) : 0;
            $total_ratings = $ratings_data['total_ratings'] ? $ratings_data['total_ratings'] : 0;
            
            // حساب النسب المئوية
            $rating_percentages = [];
            for ($i = 1; $i <= 5; $i++) {
                $count = $ratings_data[$i . '_stars'] ?? 0;
                $percentage = $total_ratings > 0 ? round(($count / $total_ratings) * 100) : 0;
                $rating_percentages[$i] = $percentage;
            }
        }
        $ratings_stmt->close();
    }
} catch (Exception $e) {
    $avg_rating = 0;
    $total_ratings = 0;
    $rating_percentages = array_fill(1, 5, 0);
}

// جلب الرسائل من الجلسة
if (isset($_SESSION['success_msg'])) {
    $success_msg = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}

if (isset($_SESSION['error_msg'])) {
    $error_msg = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

// جلب الرسائل من URL
if (isset($_GET['msg']) && isset($_GET['type'])) {
    if ($_GET['type'] === 'success') {
        $success_msg = $_GET['msg'];
    } else {
        $error_msg = $_GET['msg'];
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم البائع - سوق قطع الغيار</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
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

        .search-filter-section {
            margin-bottom: 30px;
            padding: 25px;
        }

        .search-box {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .search-input {
            flex: 1;
            min-width: 300px;
            position: relative;
        }

        .search-input input {
            width: 100%;
            padding: 15px 45px 15px 15px;
            border: 2px solid #e9ecef;
            border-radius: var(--border-radius);
            font-size: 16px;
            transition: var(--transition);
        }

        .search-input input:focus {
            outline: none;
            border-color: var(--info-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .filter-select {
            min-width: 200px;
        }

        .filter-select select {
            width: 100%;
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: var(--border-radius);
            font-size: 16px;
            background: white;
            cursor: pointer;
            transition: var(--transition);
        }

        .filter-select select:focus {
            outline: none;
            border-color: var(--info-color);
        }

        .search-btn {
            background: linear-gradient(135deg, var(--info-color), #2980b9);
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: var(--border-radius);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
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

        .ratings-overview {
            margin-bottom: 30px;
            padding: 25px;
        }

        .rating-stats {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            align-items: center;
        }

        .rating-summary {
            text-align: center;
            padding: 30px;
        }

        .average-rating {
            font-size: 48px;
            font-weight: bold;
            color: var(--warning-color);
            margin-bottom: 10px;
        }

        .rating-stars {
            font-size: 24px;
            color: var(--warning-color);
            margin-bottom: 15px;
        }

        .total-ratings {
            color: #6c757d;
            font-size: 14px;
        }

        .rating-bars {
            padding: 20px;
        }

        .rating-bar {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            gap: 10px;
        }

        .rating-stars-small {
            color: var(--warning-color);
            width: 80px;
        }

        .rating-progress {
            flex: 1;
            background: #e9ecef;
            border-radius: 10px;
            overflow: hidden;
            height: 8px;
        }

        .rating-progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--warning-color), #e67e22);
            transition: width 1s ease;
        }

        .rating-percentage {
            width: 40px;
            text-align: left;
            font-size: 14px;
            color: #6c757d;
        }

        .requests-section {
            padding: 30px;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .section-title {
            color: var(--secondary-color);
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .badge {
            background: var(--primary-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 14px;
        }

        .view-options {
            display: flex;
            gap: 10px;
        }

        .view-btn {
            background: #e9ecef;
            color: #6c757d;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
        }

        .view-btn.active {
            background: var(--info-color);
            color: white;
        }

        .view-btn:hover {
            transform: translateY(-2px);
        }

        .request-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
            transition: var(--transition);
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .request-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .buyer-info {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }

        .buyer-avatar {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary-color), #c0392b);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
        }

        .buyer-details h3 {
            color: var(--secondary-color);
            margin: 0 0 8px 0;
            font-size: 18px;
        }

        .car-info {
            color: #6c757d;
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .urgency-badge {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }

        .urgent-high { border-left-color: #e74c3c !important; }
        .urgent-medium { border-left-color: #f39c12 !important; }
        .urgent-low { border-left-color: #27ae60 !important; }
        .urgency-badge.urgent-high { background: #e74c3c; color: white; }
        .urgency-badge.urgent-medium { background: #f39c12; color: white; }
        .urgency-badge.urgent-low { background: #27ae60; color: white; }

        .request-status {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .status-badge {
            background: var(--info-color);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .status-badge.success { background: var(--success-color); }
        .status-badge.warning { background: var(--warning-color); }
        .status-badge.info { background: var(--info-color); }
        .status-badge.danger { background: #ff4444; }

        .basic-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .info-item label {
            color: #6c757d;
            font-size: 12px;
            display: block;
            margin-bottom: 5px;
        }

        .info-item div {
            color: var(--secondary-color);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .details-toggle {
            background: var(--info-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }

        .details-toggle:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .hidden-details {
            display: none;
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-top: 15px;
            border: 1px solid #e9ecef;
            animation: fadeIn 0.3s ease;
        }

        .image-gallery {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .image-item {
            width: 120px;
            height: 120px;
            border-radius: 8px;
            overflow: hidden;
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid #e9ecef;
        }

        .image-item:hover {
            transform: scale(1.05);
            border-color: var(--info-color);
        }

        .image-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .contact-info {
            background: #e8f4fd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .contact-info h4 {
            color: var(--info-color);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .contact-item label {
            color: #6c757d;
            font-size: 12px;
            display: block;
            margin-bottom: 5px;
        }

        .contact-item div {
            color: var(--secondary-color);
            font-weight: 600;
        }

        .offer-status {
            background: #d1edff;
            color: #0c5460;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-right: 4px solid var(--info-color);
        }

        .offer-approved {
            background: #d4edda;
            color: #155724;
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            border-right: 4px solid var(--success-color);
        }

        .seller-accepted-box {
            background: #e8f5e8;
            color: #2d5016;
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            border-right: 4px solid #4caf50;
            border: 2px solid #4caf50;
        }

        .rejected-box {
            background: #ffe6e6;
            color: #cc0000;
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            border-right: 4px solid #ff4444;
            border: 2px solid #ff4444;
        }

        .rating-display {
            background: #fff3cd;
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            border-right: 4px solid var(--warning-color);
        }

        .user-rating {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .rating-comment {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }

        .part-details-form {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin: 20px 0;
            border: 2px solid #e9ecef;
        }

        .form-title {
            color: var(--secondary-color);
            font-size: 18px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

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

        .rating-form-container {
            background: #fff3cd;
            padding: 25px;
            border-radius: 10px;
            margin: 20px 0;
            border: 2px solid #ffeaa7;
        }

        .star-rating {
            display: flex;
            flex-direction: row-reverse;
            justify-content: flex-end;
            gap: 10px;
            margin-bottom: 20px;
        }

        .star-rating input {
            display: none;
        }

        .star-rating label {
            font-size: 35px;
            color: #ddd;
            cursor: pointer;
            transition: var(--transition);
        }

        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #f39c12;
        }

        .rating-btn {
            background: linear-gradient(135deg, var(--warning-color), #e67e22);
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

        .rating-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(243, 156, 18, 0.3);
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .accept-btn {
            background: linear-gradient(135deg, var(--primary-color), #c0392b);
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1;
            min-width: 200px;
        }

        .accept-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
        }

        .accept-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
        }

        .contact-btn {
            background: linear-gradient(135deg, #25D366, #128C7E);
            color: white;
            text-decoration: none;
            padding: 15px 25px;
            border-radius: 8px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: var(--transition);
            flex: 1;
            min-width: 200px;
        }

        .contact-btn:hover:not(.disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(37, 211, 102, 0.4);
        }

        .contact-btn.disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
        }

        .reject-btn {
            background: linear-gradient(135deg, #ff4444, #cc0000);
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1;
            min-width: 200px;
        }

        .reject-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 68, 68, 0.4);
        }

        .copy-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 8px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: var(--transition);
        }

        .copy-btn:hover {
            background: #5a6268;
            transform: translateY(-2px);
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

        .empty-state p {
            margin-bottom: 25px;
            font-size: 16px;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 90%;
            border-radius: 10px;
            animation: zoomIn 0.3s ease;
        }

        .close-modal {
            position: absolute;
            top: 20px;
            right: 35px;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
        }

        .close-modal:hover {
            color: var(--primary-color);
        }

        .alert-modal {
            display: none;
            position: fixed;
            top: 20px;
            right: 20px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 1001;
            border-right: 4px solid var(--success-color);
            max-width: 400px;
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

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes zoomIn {
            from { transform: scale(0.8); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .search-box {
                flex-direction: column;
            }
            
            .search-input {
                min-width: 100%;
            }
            
            .rating-stats {
                grid-template-columns: 1fr;
            }
            
            .request-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .accept-btn, .contact-btn, .reject-btn {
                min-width: 100%;
            }
            
            .modal-content {
                max-width: 95%;
            }
            
            .close-modal {
                top: 10px;
                right: 15px;
                font-size: 30px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .info-grid, .contact-grid {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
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

        <!-- الهيدر -->
        <div class="header glass-card">
            <div class="user-welcome">
                <h1>مرحباً، <?php echo htmlspecialchars($username); ?> 👋</h1>
                <p>لوحة تحكم البائع - إدارة عروض قطع الغيار</p>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                تسجيل الخروج
            </a>
        </div>

        <!-- شريط البحث والتصفية -->
        <div class="search-filter-section glass-card">
            <form method="GET" class="search-box">
                <div class="search-input">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" placeholder="ابحث في الطلبات..." value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
                <div class="filter-select">
                    <select name="status">
                        <option value="">جميع الحالات</option>
                        <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>طلبات جديدة</option>
                        <option value="interested" <?php echo $filter_status === 'interested' ? 'selected' : ''; ?>>مهتم بها</option>
                        <option value="sent" <?php echo $filter_status === 'sent' ? 'selected' : ''; ?>>عروض مرسلة</option>
                        <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>مقبولة</option>
                        <option value="seller_accepted" <?php echo $filter_status === 'seller_accepted' ? 'selected' : ''; ?>>مقبولة من البائع</option>
                        <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>مرفوضة</option>
                        <option value="rated" <?php echo $filter_status === 'rated' ? 'selected' : ''; ?>>مقيّمة</option>
                    </select>
                </div>
                <button type="submit" class="search-btn">
                    <i class="fas fa-filter"></i>
                    تطبيق
                </button>
                <?php if (!empty($search_term) || !empty($filter_status)): ?>
                    <a href="seller_dashboard.php" class="search-btn" style="background: linear-gradient(135deg, #6c757d, #495057);">
                        <i class="fas fa-times"></i>
                        إعادة الضبط
                    </a>
                <?php endif; ?>
            </form>

            <!-- إحصائيات سريعة -->
            <div class="quick-stats" style="display: flex; gap: 15px; flex-wrap: wrap;">
                <div style="background: var(--light-color); padding: 10px 15px; border-radius: 8px; font-size: 14px;">
                    <strong>النتائج:</strong> <?php echo $total_requests; ?> طلب
                </div>
                <?php if (!empty($search_term)): ?>
                    <div style="background: var(--info-color); color: white; padding: 10px 15px; border-radius: 8px; font-size: 14px;">
                        <i class="fas fa-search"></i> البحث: "<?php echo htmlspecialchars($search_term); ?>"
                    </div>
                <?php endif; ?>
                <?php if (!empty($filter_status)): ?>
                    <div style="background: var(--warning-color); color: white; padding: 10px 15px; border-radius: 8px; font-size: 14px;">
                        <i class="fas fa-filter"></i> مصفى حسب: <?php 
                            $status_names = [
                                'pending' => 'طلبات جديدة',
                                'interested' => 'مهتم بها',
                                'sent' => 'عروض مرسلة',
                                'approved' => 'مقبولة',
                                'seller_accepted' => 'مقبولة من البائع',
                                'rejected' => 'مرفوضة',
                                'rated' => 'مقيّمة'
                            ];
                            echo $status_names[$filter_status] ?? '';
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- الإحصائيات الرئيسية -->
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
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?php echo $accepted_count; ?></div>
                <div class="stat-label">طلبات مهتم بها</div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-paper-plane"></i>
                </div>
                <div class="stat-number"><?php echo $sent_details_count; ?></div>
                <div class="stat-label">عروض مرسلة</div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $approved_count; ?></div>
                <div class="stat-label">طلبات مقبولة</div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-number"><?php echo $seller_accepted_count; ?></div>
                <div class="stat-label">مقبولة من البائع</div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-number"><?php echo $rejected_count; ?></div>
                <div class="stat-label">طلبات مرفوضة</div>
            </div>
            <div class="stat-card glass-card">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-number"><?php echo $avg_rating; ?></div>
                <div class="stat-label">متوسط التقييم</div>
            </div>
        </div>

        <!-- قسم التقييمات -->
        <?php if ($total_ratings > 0): ?>
        <div class="ratings-overview glass-card">
            <div class="rating-stats">
                <div class="rating-summary">
                    <div class="average-rating"><?php echo $avg_rating; ?></div>
                    <div class="rating-stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <?php if ($i <= floor($avg_rating)): ?>
                                <i class="fas fa-star"></i>
                            <?php elseif ($i == ceil($avg_rating) && $avg_rating - floor($avg_rating) >= 0.5): ?>
                                <i class="fas fa-star-half-alt"></i>
                            <?php else: ?>
                                <i class="far fa-star"></i>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                    <div class="total-ratings">بناءً على <?php echo $total_ratings; ?> تقييم</div>
                </div>
                <div class="rating-bars">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <div class="rating-bar">
                            <div class="rating-stars-small">
                                <?php for ($j = 1; $j <= 5; $j++): ?>
                                    <?php if ($j <= $i): ?>
                                        <i class="fas fa-star"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <div class="rating-progress">
                                <div class="rating-progress-fill" style="width: <?php echo $rating_percentages[$i]; ?>%"></div>
                            </div>
                            <div class="rating-percentage"><?php echo $rating_percentages[$i]; ?>%</div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- قسم الطلبات -->
        <div class="requests-section glass-card">
            <div class="section-header">
                <h2 class="section-title">
                    <i class="fas fa-clipboard-list"></i>
                    طلبات المشترين
                    <span class="badge"><?php echo $total_requests; ?></span>
                </h2>
                
                <div class="view-options">
                    <button class="view-btn active" data-view="cards">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button class="view-btn" data-view="list">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>
            
            <?php if ($result && $result->num_rows === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>لا توجد طلبات</h3>
                    <p>
                        <?php if (!empty($search_term) || !empty($filter_status)): ?>
                            لم نتمكن من العثور على طلبات تطابق معايير البحث الخاصة بك.
                        <?php else: ?>
                            لا توجد طلبات متاحة حالياً من المشترين.
                        <?php endif; ?>
                    </p>
                    <?php if (!empty($search_term) || !empty($filter_status)): ?>
                        <a href="seller_dashboard.php" class="search-btn" style="display: inline-flex; align-items: center; gap: 8px;">
                            <i class="fas fa-redo"></i>
                            عرض جميع الطلبات
                        </a>
                    <?php endif; ?>
                </div>
            <?php elseif ($result): ?>
                <div class="requests-container" id="requestsContainer">
                    <?php while($row = $result->fetch_assoc()): ?>
                        <?php
                        $is_accepted_by_me = ($row['approval_status'] === 'approved');
                        $has_sent_details = ($row['part_details_status'] === 'pending');
                        $is_approved = ($row['part_details_status'] === 'accepted');
                        $is_seller_accepted = ($row['part_details_status'] === 'seller_accepted');
                        $is_rejected = ($row['part_details_status'] === 'rejected');
                        $is_rated = !empty($row['is_rated']);
                        $buyer_contact = $row['buyer_contact'] ?? '';
                        $has_image = !empty($row['image_path']);
                        $urgency_class = '';
                        
                        switch ($row['urgency_level'] ?? 'low') {
                            case 'high':
                                $urgency_class = 'urgent-high';
                                $urgency_icon = 'fas fa-exclamation-triangle';
                                $urgency_text = 'عاجل';
                                break;
                            case 'medium':
                                $urgency_class = 'urgent-medium';
                                $urgency_icon = 'fas fa-clock';
                                $urgency_text = 'متوسط';
                                break;
                            default:
                                $urgency_class = 'urgent-low';
                                $urgency_icon = 'fas fa-info-circle';
                                $urgency_text = 'عادي';
                        }
                        ?>
                        
                        <div class="request-card <?php echo $urgency_class; ?>" data-request-id="<?php echo $row['request_id']; ?>">
                            
                            <!-- رأس الطلب -->
                            <div class="request-header">
                                <div class="buyer-info">
                                    <div class="buyer-avatar">
                                        <?php echo strtoupper(substr($row['buyer_name'], 0, 1)); ?>
                                    </div>
                                    <div class="buyer-details">
                                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 8px;">
                                            <h3><?php echo htmlspecialchars($row['buyer_name']); ?></h3>
                                            <?php if (!empty($row['buyer_city'])): ?>
                                                <span style="background: #e9ecef; padding: 4px 12px; border-radius: 15px; font-size: 12px; color: #6c757d;">
                                                    <i class="fas fa-map-marker-alt"></i>
                                                    <?php echo htmlspecialchars($row['buyer_city']); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="car-info">
                                            <span style="display: flex; align-items: center; gap: 5px;">
                                                <i class="fas fa-car"></i>
                                                <?php echo htmlspecialchars($row['car_type']); ?>
                                            </span>
                                            <span style="display: flex; align-items: center; gap: 5px;">
                                                <i class="fas fa-cog"></i>
                                                <?php echo htmlspecialchars($row['part_type']); ?>
                                            </span>
                                            <span class="urgency-badge <?php echo $urgency_class; ?>">
                                                <i class="<?php echo $urgency_icon; ?>"></i>
                                                <?php echo $urgency_text; ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- حالة الطلب -->
                                <div class="request-status">
                                    <?php if ($is_rated): ?>
                                        <span class="status-badge success">
                                            <i class="fas fa-star"></i>
                                            تم التقييم
                                        </span>
                                    <?php elseif ($is_rejected): ?>
                                        <span class="status-badge danger">
                                            <i class="fas fa-times-circle"></i>
                                            مرفوض
                                        </span>
                                    <?php elseif ($is_seller_accepted): ?>
                                        <span class="status-badge success">
                                            <i class="fas fa-user-check"></i>
                                            تم قبول الطلب
                                        </span>
                                    <?php elseif ($is_approved): ?>
                                        <span class="status-badge warning">
                                            <i class="fas fa-check-circle"></i>
                                            مقبول من المشتري
                                        </span>
                                    <?php elseif ($has_sent_details): ?>
                                        <span class="status-badge info">
                                            <i class="fas fa-paper-plane"></i>
                                            تم إرسال التفاصيل
                                        </span>
                                    <?php elseif ($is_accepted_by_me): ?>
                                        <span class="status-badge warning">
                                            <i class="fas fa-heart"></i>
                                            مهتم بالطلب
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- المعلومات الأساسية -->
                            <div class="basic-info">
                                <div class="info-grid">
                                    <div class="info-item">
                                        <label>تاريخ الطلب</label>
                                        <div>
                                            <i class="fas fa-calendar"></i>
                                            <?php echo date('Y/m/d - h:i A', strtotime($row['request_date'])); ?>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <label>نوع القطعة</label>
                                        <div>
                                            <i class="fas fa-cog"></i>
                                            <?php echo htmlspecialchars($row['part_type']); ?>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <label>المواصفات</label>
                                        <div>
                                            <?php echo htmlspecialchars($row['specifications'] ?? 'لا توجد مواصفات محددة'); ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- زر إظهار/إخفاء التفاصيل -->
                                <button type="button" class="details-toggle" onclick="toggleDetails(<?php echo $row['request_id']; ?>)">
                                    <i class="fas fa-eye"></i>
                                    <span>إظهار التفاصيل الكاملة</span>
                                </button>

                                <!-- التفاصيل المخفية -->
                                <div id="details-<?php echo $row['request_id']; ?>" class="hidden-details">
                                    
                                    <?php if ($has_image): ?>
                                        <div style="margin-bottom: 20px;">
                                            <label style="color: var(--secondary-color); font-weight: 600; display: block; margin-bottom: 10px;">
                                                <i class="fas fa-image"></i>
                                                صورة الطلب
                                            </label>
                                            <div class="image-gallery">
                                                <div class="image-item">
                                                    <img src="<?php echo htmlspecialchars($row['image_path']); ?>" 
                                                         alt="صورة القطعة المطلوبة" 
                                                         onerror="this.style.display='none'"
                                                         onclick="openImageModal('<?php echo htmlspecialchars($row['image_path']); ?>')">
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="contact-info">
                                        <h4>
                                            <i class="fas fa-address-card"></i>
                                            معلومات التواصل
                                        </h4>
                                        <div class="contact-grid">
                                            <div class="contact-item">
                                                <label>اسم المشتري</label>
                                                <div><?php echo htmlspecialchars($row['buyer_name']); ?></div>
                                            </div>
                                            <?php if (!empty($buyer_contact)): ?>
                                                <div class="contact-item">
                                                    <label>رقم التواصل</label>
                                                    <div><?php echo htmlspecialchars($buyer_contact); ?></div>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['buyer_email'])): ?>
                                                <div class="contact-item">
                                                    <label>البريد الإلكتروني</label>
                                                    <div><?php echo htmlspecialchars($row['buyer_email']); ?></div>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['buyer_city'])): ?>
                                                <div class="contact-item">
                                                    <label>المدينة</label>
                                                    <div><?php echo htmlspecialchars($row['buyer_city']); ?></div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- عرض حالة التفاصيل المرسلة -->
                            <?php if ($has_sent_details && !$is_approved && !$is_rejected): ?>
                                <div class="offer-status">
                                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                        <i class="fas fa-paper-plane" style="font-size: 18px;"></i>
                                        <strong>تم إرسال عرضك للمشتري</strong>
                                    </div>
                                    <div style="display: flex; gap: 20px; flex-wrap: wrap; font-size: 14px;">
                                        <?php if (!empty($row['offered_price'])): ?>
                                            <span style="display: flex; align-items: center; gap: 5px;">
                                                <i class="fas fa-tag"></i>
                                                السعر: <strong><?php echo number_format($row['offered_price'], 2); ?> ر.س</strong>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($row['current_condition'])): ?>
                                            <span style="display: flex; align-items: center; gap: 5px;">
                                                <i class="fas fa-check-circle"></i>
                                                الحالة: <?php echo htmlspecialchars($row['current_condition']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($row['warranty_period'])): ?>
                                            <span style="display: flex; align-items: center; gap: 5px;">
                                                <i class="fas fa-shield-alt"></i>
                                                الضمان: <?php echo htmlspecialchars($row['warranty_period']); ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($row['delivery_time'])): ?>
                                            <span style="display: flex; align-items: center; gap: 5px;">
                                                <i class="fas fa-clock"></i>
                                                وقت التوصيل: <?php echo $row['delivery_time']; ?> يوم
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($row['offer_updated_at'])): ?>
                                            <span style="display: flex; align-items: center; gap: 5px;">
                                                <i class="fas fa-calendar"></i>
                                                <?php echo date('Y/m/d - h:i A', strtotime($row['offer_updated_at'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- عرض حالة العرض المقبول من المشتري -->
                            <?php if ($is_approved && !$is_seller_accepted && !$is_rejected): ?>
                                <div class="offer-approved">
                                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                        <i class="fas fa-check-circle" style="font-size: 20px;"></i>
                                        <strong style="font-size: 16px;">✅ تم قبول عرضك من قبل المشتري!</strong>
                                    </div>
                                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; font-size: 14px;">
                                        <?php if (!empty($row['offered_price'])): ?>
                                            <div>
                                                <label style="color: #6c757d; font-size: 12px;">السعر المتفق عليه</label>
                                                <div style="color: var(--success-color); font-weight: bold; font-size: 16px;">
                                                    <?php echo number_format($row['offered_price'], 2); ?> ر.س
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($row['current_condition'])): ?>
                                            <div>
                                                <label style="color: #6c757d; font-size: 12px;">حالة القطعة</label>
                                                <div style="color: var(--secondary-color); font-weight: 600;">
                                                    <?php echo htmlspecialchars($row['current_condition']); ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($row['warranty_period'])): ?>
                                            <div>
                                                <label style="color: #6c757d; font-size: 12px;">فترة الضمان</label>
                                                <div style="color: var(--secondary-color); font-weight: 600;">
                                                    <?php echo htmlspecialchars($row['warranty_period']); ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($row['delivery_time'])): ?>
                                            <div>
                                                <label style="color: #6c757d; font-size: 12px;">وقت التوصيل</label>
                                                <div style="color: var(--secondary-color); font-weight: 600;">
                                                    <?php echo $row['delivery_time']; ?> يوم
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- عرض حالة الطلب المقبول من البائع -->
                            <?php if ($is_seller_accepted): ?>
                                <div class="seller-accepted-box">
                                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                                        <i class="fas fa-user-check" style="font-size: 24px; color: #4caf50;"></i>
                                        <div>
                                            <h4 style="margin: 0; color: #2d5016;">✅ تم قبول الطلب</h4>
                                            <p style="margin: 5px 0 0 0; color: #4a7c2a; font-size: 14px;">
                                                لقد قبلت هذا الطلب ويمكنك الآن التواصل مع المشتري
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <!-- عرض تفاصيل القطعة المقبولة -->
                                    <div style="background: white; padding: 20px; border-radius: 8px; margin: 15px 0; border: 1px solid #e9ecef;">
                                        <h5 style="color: var(--secondary-color); margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                                            <i class="fas fa-info-circle"></i>
                                            تفاصيل القطعة المرسلة
                                        </h5>
                                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                                            <?php if (!empty($row['offered_price'])): ?>
                                                <div>
                                                    <label style="color: #6c757d; font-size: 12px;">السعر المتفق عليه</label>
                                                    <div style="color: var(--success-color); font-weight: bold; font-size: 16px;">
                                                        <?php echo number_format($row['offered_price'], 2); ?> ر.س
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['current_condition'])): ?>
                                                <div>
                                                    <label style="color: #6c757d; font-size: 12px;">حالة القطعة</label>
                                                    <div><?php echo htmlspecialchars($row['current_condition']); ?></div>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['warranty_period'])): ?>
                                                <div>
                                                    <label style="color: #6c757d; font-size: 12px;">فترة الضمان</label>
                                                    <div><?php echo htmlspecialchars($row['warranty_period']); ?></div>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($row['delivery_time'])): ?>
                                                <div>
                                                    <label style="color: #6c757d; font-size: 12px;">وقت التوصيل</label>
                                                    <div><?php echo $row['delivery_time']; ?> يوم</div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($row['current_description'])): ?>
                                            <div style="margin-top: 15px;">
                                                <label style="color: #6c757d; font-size: 12px; display: block; margin-bottom: 5px;">الوصف الإضافي:</label>
                                                <p style="color: var(--secondary-color); margin: 0; line-height: 1.6;"><?php echo htmlspecialchars($row['current_description']); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!empty($row['seller_accepted_at'])): ?>
                                        <div style="color: #4a7c2a; font-size: 14px; display: flex; align-items: center; gap: 5px;">
                                            <i class="fas fa-calendar-check"></i>
                                            تم القبول في: <?php echo date('Y/m/d - h:i A', strtotime($row['seller_accepted_at'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- عرض حالة الطلب المرفوض -->
                            <?php if ($is_rejected): ?>
                                <div class="rejected-box">
                                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                        <i class="fas fa-times-circle" style="font-size: 24px;"></i>
                                        <div>
                                            <h4 style="margin: 0;">❌ تم رفض الطلب</h4>
                                            <p style="margin: 5px 0 0 0; font-size: 14px;">
                                                لقد قمت برفض هذا الطلب ولا يمكن إرسال تفاصيل القطعة مرة أخرى
                                            </p>
                                        </div>
                                    </div>
                                    <?php if (!empty($row['rejection_reason'])): ?>
                                        <div style="background: white; padding: 15px; border-radius: 8px; margin-top: 10px;">
                                            <strong style="color: #cc0000; display: block; margin-bottom: 5px;">سبب الرفض:</strong>
                                            <p style="margin: 0; color: #666; line-height: 1.6;"><?php echo htmlspecialchars($row['rejection_reason']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($row['offer_updated_at'])): ?>
                                        <div style="color: #cc0000; font-size: 14px; display: flex; align-items: center; gap: 5px; margin-top: 10px;">
                                            <i class="fas fa-calendar-times"></i>
                                            تم الرفض في: <?php echo date('Y/m/d - h:i A', strtotime($row['offer_updated_at'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- عرض التقييم السابق -->
                            <?php if ($is_rated && !empty($row['user_rating'])): ?>
                                <div class="rating-display">
                                    <h4>
                                        <i class="fas fa-star"></i>
                                        تقييمك لهذا الطلب
                                    </h4>
                                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                                        <div class="user-rating">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $row['user_rating']): ?>
                                                    <i class="fas fa-star" style="color: var(--warning-color); font-size: 20px;"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star" style="color: var(--warning-color); font-size: 20px;"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                            <span style="margin-right: 10px; font-weight: bold; color: var(--secondary-color);">
                                                (<?php echo $row['user_rating']; ?>/5)
                                            </span>
                                        </div>
                                        <?php if (!empty($row['rating_date'])): ?>
                                            <span style="color: #6c757d; font-size: 14px;">
                                                <?php echo date('Y/m/d', strtotime($row['rating_date'])); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($row['rating_comment'])): ?>
                                        <div class="rating-comment">
                                            <strong style="color: var(--secondary-color); display: block; margin-bottom: 8px;">تعليقك:</strong>
                                            <p style="color: #6c757d; margin: 0; line-height: 1.6;"><?php echo htmlspecialchars($row['rating_comment']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- نموذج إرسال تفاصيل القطعة - لا يظهر بعد إرسال التفاصيل أو القبول أو الرفض -->
                            <?php if ($is_accepted_by_me && !$has_sent_details && !$is_approved && !$is_rejected && !$is_seller_accepted): ?>
                                <div class="part-details-form">
                                    <h3 class="form-title">
                                        <i class="fas fa-edit"></i>
                                        إرسال تفاصيل القطعة للمشتري
                                    </h3>
                                    <form method="POST" onsubmit="return validatePartForm(this)">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="request_id" value="<?php echo $row['request_id']; ?>">
                                        <input type="hidden" name="action" value="send_part_details">
                                        
                                        <div class="form-grid">
                                            <div class="form-group">
                                                <label class="form-label">نوع القطعة *</label>
                                                <input type="text" name="part_type" class="form-input" 
                                                       value="<?php echo htmlspecialchars($row['part_type']); ?>" required>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label class="form-label">حالة القطعة *</label>
                                                <select name="part_condition" class="form-select" required>
                                                    <option value="">اختر حالة القطعة</option>
                                                    <option value="جديدة">جديدة</option>
                                                    <option value="مستعملة بحالة جيدة">مستعملة بحالة جيدة</option>
                                                    <option value="مستعملة بحالة متوسطة">مستعملة بحالة متوسطة</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="form-grid">
                                            <div class="form-group">
                                                <label class="form-label">السعر (ريال سعودي) *</label>
                                                <input type="number" name="part_price" class="form-input" 
                                                       min="1" step="0.01" placeholder="أدخل سعر القطعة" required>
                                                <small style="color: #6c757d; font-size: 12px; display: block; margin-top: 5px;">
                                                    يجب أن يكون السعر أكبر من الصفر
                                                </small>
                                            </div>

                                            <div class="form-group">
                                                <label class="form-label">فترة الضمان</label>
                                                <select name="warranty" class="form-select">
                                                    <option value="بدون ضمان">بدون ضمان</option>
                                                    <option value="1 شهر">1 شهر</option>
                                                    <option value="3 أشهر">3 أشهر</option>
                                                    <option value="6 أشهر">6 أشهر</option>
                                                    <option value="12 شهر">12 شهر</option>
                                                </select>
                                            </div>

                                            <div class="form-group">
                                                <label class="form-label">وقت التوصيل المتوقع (أيام)</label>
                                                <input type="number" name="delivery_time" class="form-input" 
                                                       min="1" value="1" placeholder="عدد أيام التوصيل">
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">وصف إضافي للقطعة</label>
                                            <textarea name="part_description" class="form-textarea" 
                                                      placeholder="أضف وصفاً تفصيلياً للقطعة، أي معلومات إضافية، حالة القطعة الفعلية..."></textarea>
                                        </div>
                                        
                                        <button type="submit" class="submit-btn">
                                            <i class="fas fa-paper-plane"></i>
                                            إرسال التفاصيل للمشتري
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <!-- نموذج التقييم -->
                            <?php if ($is_seller_accepted && !$is_rated): ?>
                                <div class="rating-form-container">
                                    <h3 class="form-title">
                                        <i class="fas fa-star"></i>
                                        قيم تجربتك مع المشتري
                                    </h3>
                                    <form method="POST" onsubmit="return validateRatingForm(this)">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="request_id" value="<?php echo $row['request_id']; ?>">
                                        <input type="hidden" name="action" value="submit_rating">
                                        
                                        <div class="form-group">
                                            <label class="form-label">التقييم *</label>
                                            <div class="star-rating">
                                                <input type="radio" id="star5-<?php echo $row['request_id']; ?>" name="rating" value="5">
                                                <label for="star5-<?php echo $row['request_id']; ?>"><i class="fas fa-star"></i></label>
                                                
                                                <input type="radio" id="star4-<?php echo $row['request_id']; ?>" name="rating" value="4">
                                                <label for="star4-<?php echo $row['request_id']; ?>"><i class="fas fa-star"></i></label>
                                                
                                                <input type="radio" id="star3-<?php echo $row['request_id']; ?>" name="rating" value="3">
                                                <label for="star3-<?php echo $row['request_id']; ?>"><i class="fas fa-star"></i></label>
                                                
                                                <input type="radio" id="star2-<?php echo $row['request_id']; ?>" name="rating" value="2">
                                                <label for="star2-<?php echo $row['request_id']; ?>"><i class="fas fa-star"></i></label>
                                                
                                                <input type="radio" id="star1-<?php echo $row['request_id']; ?>" name="rating" value="1">
                                                <label for="star1-<?php echo $row['request_id']; ?>"><i class="fas fa-star"></i></label>
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label class="form-label">تعليق (اختياري)</label>
                                            <textarea name="comment" class="form-textarea" 
                                                      placeholder="شارك تجربتك مع هذا المشتري، مستوى التواصل، الدفع، التسليم..."></textarea>
                                        </div>
                                        
                                        <button type="submit" class="rating-btn">
                                            <i class="fas fa-star"></i>
                                            إرسال التقييم
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <!-- أزرار الإجراءات -->
                            <div class="action-buttons">
                                <?php if (!$is_accepted_by_me && !$has_sent_details && !$is_approved && !$is_rejected && !$is_seller_accepted): ?>
                                    <form method="POST" style="flex: 1; min-width: 200px;">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="request_id" value="<?php echo $row['request_id']; ?>">
                                        <input type="hidden" name="action" value="show_interest">
                                        <button type="submit" class="accept-btn">
                                            <i class="fas fa-heart"></i>
                                            إبداء الاهتمام بالطلب
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($is_seller_accepted): ?>
                                    <?php if (!empty($buyer_contact)): ?>
                                        <?php
                                        $whatsapp_message = "مرحباً " . urlencode($row['buyer_name']) . "، لقد قبلت طلبك للقطعة: " . urlencode($row['part_type']) . " لسيارة " . urlencode($row['car_type']) . ". يمكننا الآن التواصل لإنهاء العملية";
                                        ?>
                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $buyer_contact); ?>?text=<?php echo $whatsapp_message; ?>" 
                                           class="contact-btn" 
                                           target="_blank">
                                            <i class="fab fa-whatsapp"></i>
                                            التواصل عبر واتساب
                                        </a>
                                    <?php else: ?>
                                        <button class="contact-btn disabled">
                                            <i class="fas fa-phone"></i>
                                            لا يوجد رقم متاح
                                        </button>
                                    <?php endif; ?>
                                <?php elseif ($is_approved && !$is_seller_accepted && !$is_rejected): ?>
                                    <button class="contact-btn disabled">
                                        <i class="fas fa-lock"></i>
                                        في انتظار رد المشتري
                                    </button>
                                <?php elseif (($is_accepted_by_me || $has_sent_details) && !$is_approved && !$is_rejected && !$is_seller_accepted): ?>
                                    <button class="contact-btn disabled">
                                        <i class="fas fa-clock"></i>
                                        في انتظار رد المشتري
                                    </button>
                                <?php endif; ?>

                                <!-- زر نسخ معلومات الطلب -->
                                <button class="copy-btn" onclick="copyRequestInfo(<?php echo $row['request_id']; ?>)">
                                    <i class="fas fa-copy"></i>
                                    نسخ المعلومات
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- مودال عرض الصورة -->
    <div id="imageModal" class="modal">
        <span class="close-modal" onclick="closeImageModal()">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>

    <!-- نافذة التنبيه -->
    <div id="alertModal" class="alert-modal">
        <div style="display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-check-circle" style="color: var(--success-color); font-size: 20px;"></i>
            <div>
                <h4 style="margin: 0 0 5px 0; color: var(--secondary-color);">تم النسخ!</h4>
                <p style="margin: 0; color: #6c757d; font-size: 14px;">تم نسخ معلومات الطلب إلى الحافظة</p>
            </div>
        </div>
    </div>

    <script>
        // تأثيرات التحميل
        document.addEventListener('DOMContentLoaded', function() {
            const requestCards = document.querySelectorAll('.request-card');
            requestCards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(30px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });

            const progressBars = document.querySelectorAll('.rating-progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.transition = 'width 1s ease-in-out';
                    bar.style.width = width;
                }, 500);
            });

            initStarRating();
        });

        // وظيفة إظهار/إخفاء التفاصيل
        function toggleDetails(requestId) {
            const detailsElement = document.getElementById('details-' + requestId);
            const toggleButton = detailsElement.previousElementSibling;
            
            if (detailsElement.style.display === 'block') {
                detailsElement.style.display = 'none';
                toggleButton.innerHTML = '<i class="fas fa-eye"></i><span>إظهار التفاصيل الكاملة</span>';
            } else {
                detailsElement.style.display = 'block';
                toggleButton.innerHTML = '<i class="fas fa-eye-slash"></i><span>إخفاء التفاصيل</span>';
            }
        }

        // وظائف المودال
        function openImageModal(imageSrc) {
            const modal = document.getElementById('imageModal');
            const modalImg = document.getElementById('modalImage');
            modal.style.display = 'block';
            modalImg.src = imageSrc;
        }

        function closeImageModal() {
            document.getElementById('imageModal').style.display = 'none';
        }

        // إغلاق المودال عند النقر خارج الصورة
        window.onclick = function(event) {
            const modal = document.getElementById('imageModal');
            if (event.target === modal) {
                closeImageModal();
            }
        }

        // إغلاق المودال بالزر Escape
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeImageModal();
            }
        });

        // نظام النجوم التفاعلي
        function initStarRating() {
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
        }

        // التحقق من صحة نموذج القطعة
        function validatePartForm(form) {
            const price = parseFloat(form.part_price.value);
            const partType = form.part_type.value.trim();
            const partCondition = form.part_condition.value;
            const deliveryTime = parseInt(form.delivery_time.value);
            
            if (!partType) {
                showAlert('❌ يرجى إدخال نوع القطعة', 'error');
                form.part_type.focus();
                return false;
            }
            
            if (!partCondition) {
                showAlert('❌ يرجى اختيار حالة القطعة', 'error');
                form.part_condition.focus();
                return false;
            }
            
            if (price <= 0 || isNaN(price)) {
                showAlert('❌ يرجى إدخال سعر صحيح للقطعة (يجب أن يكون أكبر من الصفر)', 'error');
                form.part_price.focus();
                return false;
            }
            
            if (deliveryTime < 1 || isNaN(deliveryTime)) {
                showAlert('❌ يرجى إدخال وقت توصيل صحيح', 'error');
                form.delivery_time.focus();
                return false;
            }
            
            if (!confirm('هل أنت متأكد من إرسال العرض؟')) {
                return false;
            }
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
            submitBtn.disabled = true;
            
            return true;
        }

        // التحقق من صحة نموذج التقييم
        function validateRatingForm(form) {
            const rating = form.querySelector('input[name="rating"]:checked');
            
            if (!rating) {
                showAlert('❌ يرجى اختيار تقييم من 1 إلى 5 نجوم', 'error');
                return false;
            }
            
            if (!confirm('هل أنت متأكد من إرسال التقييم؟')) {
                return false;
            }
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...';
            submitBtn.disabled = true;
            
            return true;
        }

        // نسخ معلومات الطلب
        function copyRequestInfo(requestId) {
            const requestCard = document.querySelector(`[data-request-id="${requestId}"]`);
            const buyerName = requestCard.querySelector('.buyer-details h3').textContent;
            const carInfo = requestCard.querySelector('.car-info').textContent;
            const specifications = requestCard.querySelector('.info-item:last-child div').textContent;
            
            const requestInfo = `
اسم المشتري: ${buyerName}
${carInfo}
المواصفات: ${specifications}
معرف الطلب: #${requestId}
            `.trim();
            
            navigator.clipboard.writeText(requestInfo).then(() => {
                showAlert('✅ تم نسخ معلومات الطلب إلى الحافظة', 'success');
            }).catch(() => {
                showAlert('❌ فشل في نسخ المعلومات', 'error');
            });
        }

        // عرض التنبيهات
        function showAlert(message, type = 'success') {
            const alertModal = document.getElementById('alertModal');
            const icon = alertModal.querySelector('i');
            const title = alertModal.querySelector('h4');
            const text = alertModal.querySelector('p');
            
            if (type === 'success') {
                icon.className = 'fas fa-check-circle';
                icon.style.color = 'var(--success-color)';
                alertModal.style.borderRightColor = 'var(--success-color)';
            } else {
                icon.className = 'fas fa-exclamation-circle';
                icon.style.color = 'var(--primary-color)';
                alertModal.style.borderRightColor = 'var(--primary-color)';
            }
            
            title.textContent = type === 'success' ? 'تم بنجاح!' : 'خطأ!';
            text.textContent = message;
            
            alertModal.style.display = 'block';
            alertModal.style.animation = 'slideInRight 0.3s ease';
            
            setTimeout(() => {
                alertModal.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => {
                    alertModal.style.display = 'none';
                }, 300);
            }, 3000);
        }



    </script>
</body>
</html>
<?php
// إغلاق اتصال قاعدة البيانات
if (isset($stmt)) {
    $stmt->close();
}
if (isset($conn)) {
    $conn->close();
}