<?php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$school_id = $_SESSION['school_id'];

switch ($method) {
    case 'GET':
        // Get school information
        $stmt = $conn->prepare("SELECT * FROM schools WHERE id = ?");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $school = $result->fetch_assoc();
        
        if ($school) {
            echo json_encode(['success' => true, 'school' => $school]);
        } else {
            echo json_encode(['success' => false, 'message' => 'School not found']);
        }
        break;
        
    case 'POST':
        if (isset($_POST['action']) && $_POST['action'] === 'update_school') {
            $name = $_POST['name'];
            $motto = $_POST['motto'];
            $address = $_POST['address'];
            $phone = $_POST['phone'];
            $email = $_POST['email'];
            
            $logo_path = null;
            
            // Handle logo upload
            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/school_logos/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_extension, $allowed_extensions) && $_FILES['logo']['size'] <= 2 * 1024 * 1024) {
                    $filename = 'school_' . $school_id . '_' . time() . '.' . $file_extension;
                    $filepath = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['logo']['tmp_name'], $filepath)) {
                        $logo_path = 'uploads/school_logos/' . $filename;
                    }
                }
            }
            
            // Update school information
            if ($logo_path) {
                $stmt = $conn->prepare("
                    UPDATE schools 
                    SET name = ?, motto = ?, address = ?, phone = ?, email = ?, logo_path = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("ssssssi", $name, $motto, $address, $phone, $email, $logo_path, $school_id);
            } else {
                $stmt = $conn->prepare("
                    UPDATE schools 
                    SET name = ?, motto = ?, address = ?, phone = ?, email = ?
                    WHERE id = ?
                ");
                $stmt->bind_param("sssssi", $name, $motto, $address, $phone, $email, $school_id);
            }
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'School information updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update school information']);
            }
        }
        break;
}
?>