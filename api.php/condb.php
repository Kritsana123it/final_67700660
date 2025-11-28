<?php
// ตั้งค่าการเชื่อมต่อฐานข้อมูล
$host = 'localhost';
$dbname = 'profile_db';  // ชื่อฐานข้อมูลของคุณ
$username = 'root';       // username ของ MySQL
$password = '';           // password ของ MySQL (ปกติจะเป็นค่าว่าง)

try {
    // สร้าง PDO connection
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4", 
        $username, 
        $password
    );
    
    // ตั้งค่า error mode
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // ตั้งค่า charset
    $conn->exec("SET NAMES utf8mb4");
    
} catch(PDOException $e) {
    // แสดง error ถ้าเชื่อมต่อไม่ได้
    die(json_encode([
        "success" => false,
        "message" => "เชื่อมต่อฐานข้อมูลไม่สำเร็จ: " . $e->getMessage()
    ]));
}
?>