<?php
// request_product.php
session_start();
include 'config.php';

// التحقق من تسجيل الدخول والمصادقة
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    echo json_encode(['success' => false, 'message' => 'يجب تسجيل الدخول كمشتري']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $product_id = intval($input['product_id']);
    $buyer_id = $_SESSION['user_id'];

    // جلب معلومات المنتج
    $product_sql = "SELECT * FROM products WHERE product_id = ?";
    $product_stmt = $conn->prepare($product_sql);
    $product_stmt->bind_param("i", $product_id);
    $product_stmt->execute();
    $product_result = $product_stmt->get_result();
    
    if ($product_result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'المنتج غير موجود']);
        exit();
    }
    
    $product = $product_result->fetch_assoc();
    
    // إنشاء طلب جديد
    $stmt = $conn->prepare("INSERT INTO requests (buyer_id, car_type, part_type, specifications) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $buyer_id, $product['car_type'], $product['part_type'], $product['specifications']);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'تم إرسال الطلب بنجاح']);
    } else {
        echo json_encode(['success' => false, 'message' => 'حدث خطأ في إرسال الطلب']);
    }
    
    $stmt->close();
    $product_stmt->close();
}
?>