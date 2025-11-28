<?php
// เปิดการแสดง error เพื่อดู error message (แก้ไขชั่วคราว)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ตั้งค่า Headers
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// จัดการ OPTIONS request (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ตรวจสอบว่ามีไฟล์ condb.php หรือไม่
if (!file_exists('condb.php')) {
    echo json_encode([
        "success" => false,
        "message" => "ไม่พบไฟล์ condb.php"
    ]);
    exit;
}

// เชื่อมต่อฐานข้อมูล
require_once 'condb.php';

try {
    $method = $_SERVER['REQUEST_METHOD'];

    // ========================
    // 📖 GET - ดึงข้อมูลพนักงานทั้งหมด
    // ========================
    if ($method === 'GET') {
        $stmt = $conn->prepare("SELECT * FROM employees ORDER BY emp_id DESC");
        $stmt->execute();
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // แปลง emp_id ให้เป็น integer เสมอ (เพื่อป้องกัน '00000000' หรือ null)
        foreach ($employees as &$row) {
            if (isset($row['emp_id'])) {
                $row['emp_id'] = intval($row['emp_id']);
            } else {
                $row['emp_id'] = 0;
            }
        }
        unset($row);

        echo json_encode([
            "success" => true,
            "data" => $employees,
            "count" => count($employees)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ========================
    // 📝 POST - เพิ่ม / แก้ไข / ลบ พนักงาน
    // ========================
    if ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        // ========================
        // ➕ เพิ่มพนักงานใหม่
        // ========================
        if ($action === 'add') {
            // ตรวจสอบข้อมูลที่จำเป็น
            if (empty($_POST['first_name']) || empty($_POST['last_name'])) {
                echo json_encode([
                    "success" => false,
                    "message" => "กรุณากรอกชื่อและนามสกุล"
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $first_name = trim($_POST['first_name']);
            $last_name = trim($_POST['last_name']);
            $address = trim($_POST['address'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            // จัดการ Upload รูปภาพ
            $image = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'uploads/';

                // สร้างโฟลเดอร์ถ้ายังไม่มี
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                // ตรวจสอบประเภทไฟล์
                $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $fileType = $_FILES['image']['type'];

                if (!in_array($fileType, $allowedTypes)) {
                    echo json_encode([
                        "success" => false,
                        "message" => "อนุญาตเฉพาะไฟล์รูปภาพ (JPG, PNG, GIF)"
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // ตรวจสอบขนาดไฟล์ (ไม่เกิน 5MB)
                if ($_FILES['image']['size'] > 5242880) {
                    echo json_encode([
                        "success" => false,
                        "message" => "ขนาดไฟล์ต้องไม่เกิน 5MB"
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                // สร้างชื่อไฟล์ใหม่
                $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $fileName = 'employee_' . time() . '_' . uniqid() . '.' . $extension;
                $targetPath = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                    $image = $fileName;
                } else {
                    echo json_encode([
                        "success" => false,
                        "message" => "เกิดข้อผิดพลาดในการอัปโหลดรูปภาพ"
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }

            // เพิ่มข้อมูลลงฐานข้อมูล
            $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, address, phone, image) 
                                   VALUES (:first_name, :last_name, :address, :phone, :image)");

            $stmt->bindParam(':first_name', $first_name);
            $stmt->bindParam(':last_name', $last_name);
            $stmt->bindParam(':address', $address);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':image', $image);

            try {
                if ($stmt->execute()) {
                    $newId = intval($conn->lastInsertId());

                    // ดึงข้อมูลแถวที่เพิ่มแล้วกลับไป (จะช่วยให้ฝั่ง Vue เก็บ emp_id ที่แท้จริง)
                    $fetch = $conn->prepare("SELECT * FROM employees WHERE emp_id = :emp_id LIMIT 1");
                    $fetch->bindParam(':emp_id', $newId);
                    $fetch->execute();
                    $newRow = $fetch->fetch(PDO::FETCH_ASSOC);
                    if ($newRow && isset($newRow['emp_id'])) $newRow['emp_id'] = intval($newRow['emp_id']);

                    echo json_encode([
                        "success" => true,
                        "message" => "เพิ่มพนักงานสำเร็จ",
                        "emp_id" => $newId,
                        "data" => $newRow
                    ], JSON_UNESCAPED_UNICODE);
                } else {
                    echo json_encode([
                        "success" => false,
                        "message" => "เกิดข้อผิดพลาดในการเพิ่มพนักงาน"
                    ], JSON_UNESCAPED_UNICODE);
                }
            } catch (PDOException $e) {
                echo json_encode([
                    "success" => false,
                    "message" => "เกิดข้อผิดพลาดในการเพิ่มพนักงาน: " . $e->getMessage()
                ], JSON_UNESCAPED_UNICODE);
            }
        }

        // ========================
        // ✏️ แก้ไขข้อมูลพนักงาน
        // ========================
        elseif ($action === 'update') {
            // ตรวจสอบข้อมูลที่จำเป็น
            if (!isset($_POST['emp_id']) || empty($_POST['first_name']) || empty($_POST['last_name'])) {
                echo json_encode([
                    "success" => false,
                    "message" => "กรุณากรอกข้อมูลให้ครบถ้วน"
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            // แปลงเป็น integer และตรวจว่า > 0
            $emp_id = intval($_POST['emp_id']);
            if ($emp_id < 1) {
                echo json_encode([
                    "success" => false,
                    "message" => "emp_id ไม่ถูกต้อง (emp_id = " . htmlspecialchars($_POST['emp_id']) . ")"
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $first_name = trim($_POST['first_name']);
            $last_name = trim($_POST['last_name']);
            $address = trim($_POST['address'] ?? '');
            $phone = trim($_POST['phone'] ?? '');

            // จัดการรูปภาพใหม่ (ถ้ามี)
            $image = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = 'uploads/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                // ตรวจสอบประเภทไฟล์
                $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                $fileType = $_FILES['image']['type'];

                if (!in_array($fileType, $allowedTypes)) {
                    echo json_encode([
                        "success" => false,
                        "message" => "อนุญาตเฉพาะไฟล์รูปภาพ (JPG, PNG, GIF)"
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                if ($_FILES['image']['size'] > 5242880) {
                    echo json_encode([
                        "success" => false,
                        "message" => "ขนาดไฟล์ต้องไม่เกิน 5MB"
                    ], JSON_UNESCAPED_UNICODE);
                    exit;
                }

                $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $fileName = 'employee_' . time() . '_' . uniqid() . '.' . $extension;
                $targetPath = $uploadDir . $fileName;

                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                    // ลบรูปเก่า
                    $oldStmt = $conn->prepare("SELECT image FROM employees WHERE emp_id = :emp_id");
                    $oldStmt->bindParam(':emp_id', $emp_id);
                    $oldStmt->execute();
                    $oldData = $oldStmt->fetch(PDO::FETCH_ASSOC);

                    if ($oldData && !empty($oldData['image'])) {
                        $oldImagePath = $uploadDir . $oldData['image'];
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }

                    $image = $fileName;
                }
            }

            // อัปเดตข้อมูล
            try {
                if ($image) {
                    // มีรูปใหม่
                    $stmt = $conn->prepare("UPDATE employees SET 
                                           first_name = :first_name, 
                                           last_name = :last_name, 
                                           address = :address, 
                                           phone = :phone, 
                                           image = :image 
                                           WHERE emp_id = :emp_id");
                    $stmt->bindParam(':image', $image);
                } else {
                    // ไม่มีรูปใหม่
                    $stmt = $conn->prepare("UPDATE employees SET 
                                           first_name = :first_name, 
                                           last_name = :last_name, 
                                           address = :address, 
                                           phone = :phone 
                                           WHERE emp_id = :emp_id");
                }

                $stmt->bindParam(':first_name', $first_name);
                $stmt->bindParam(':last_name', $last_name);
                $stmt->bindParam(':address', $address);
                $stmt->bindParam(':phone', $phone);
                $stmt->bindParam(':emp_id', $emp_id);

                if ($stmt->execute()) {
                    // คืนข้อมูลแถวที่อัปเดตกลับไป (option)
                    $fetch = $conn->prepare("SELECT * FROM employees WHERE emp_id = :emp_id LIMIT 1");
                    $fetch->bindParam(':emp_id', $emp_id);
                    $fetch->execute();
                    $updatedRow = $fetch->fetch(PDO::FETCH_ASSOC);
                    if ($updatedRow && isset($updatedRow['emp_id'])) $updatedRow['emp_id'] = intval($updatedRow['emp_id']);

                    echo json_encode([
                        "success" => true,
                        "message" => "แก้ไขข้อมูลพนักงานสำเร็จ",
                        "data" => $updatedRow
                    ], JSON_UNESCAPED_UNICODE);
                } else {
                    echo json_encode([
                        "success" => false,
                        "message" => "เกิดข้อผิดพลาดในการแก้ไขข้อมูลพนักงาน"
                    ], JSON_UNESCAPED_UNICODE);
                }
            } catch (PDOException $e) {
                echo json_encode([
                    "success" => false,
                    "message" => "เกิดข้อผิดพลาดในการแก้ไข: " . $e->getMessage()
                ], JSON_UNESCAPED_UNICODE);
            }
        }

        // ========================
        // 🗑️ ลบพนักงาน
        // ========================
        elseif ($action === 'delete') {
            if (!isset($_POST['emp_id'])) {
                echo json_encode([
                    "success" => false,
                    "message" => "ไม่พบรหัสพนักงาน"
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            $emp_id = intval($_POST['emp_id']);
            if ($emp_id < 1) {
                echo json_encode([
                    "success" => false,
                    "message" => "emp_id ไม่ถูกต้องสำหรับการลบ"
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            try {
                // ดึงข้อมูลรูปภาพก่อนลบ
                $stmt = $conn->prepare("SELECT image FROM employees WHERE emp_id = :emp_id");
                $stmt->bindParam(':emp_id', $emp_id);
                $stmt->execute();
                $employee = $stmt->fetch(PDO::FETCH_ASSOC);

                // ลบรูปภาพ (ถ้ามี)
                if ($employee && !empty($employee['image'])) {
                    $imagePath = 'uploads/' . $employee['image'];
                    if (file_exists($imagePath)) {
                        unlink($imagePath);
                    }
                }

                // ลบข้อมูลจากฐานข้อมูล
                $stmt = $conn->prepare("DELETE FROM employees WHERE emp_id = :emp_id");
                $stmt->bindParam(':emp_id', $emp_id);

                if ($stmt->execute()) {
                    echo json_encode([
                        "success" => true,
                        "message" => "ลบพนักงานสำเร็จ"
                    ], JSON_UNESCAPED_UNICODE);
                } else {
                    echo json_encode([
                        "success" => false,
                        "message" => "เกิดข้อผิดพลาดในการลบพนักงาน"
                    ], JSON_UNESCAPED_UNICODE);
                }
            } catch (PDOException $e) {
                echo json_encode([
                    "success" => false,
                    "message" => "เกิดข้อผิดพลาดในการลบ: " . $e->getMessage()
                ], JSON_UNESCAPED_UNICODE);
            }
        }

        // ========================
        // ❌ Action ไม่ถูกต้อง
        // ========================
        else {
            echo json_encode([
                "success" => false,
                "message" => "Action ไม่ถูกต้อง: " . $action
            ], JSON_UNESCAPED_UNICODE);
        }
    }

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "เกิดข้อผิดพลาดจากฐานข้อมูล: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
