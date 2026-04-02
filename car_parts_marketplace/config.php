<?php
// config.php
$servername = "localhost";
$usernameDB = "root"; 
$passwordDB = ""; 
$dbname = "car_parts_market";

// إنشاء الاتصال
$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);

// فحص الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال: " . $conn->connect_error);
}

// تعيين الترميز
$conn->set_charset("utf8");
?>