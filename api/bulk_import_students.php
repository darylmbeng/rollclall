<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'File upload error']);
        exit;
    }
    
    $classId = $_POST['class_id'] ?? 0;
    if (!$classId) {
        echo json_encode(['success' => false, 'message' => 'Class ID required']);
        exit;
    }
    
    $handle = fopen($file['tmp_name'], 'r');
    $header = fgetcsv($handle); // Skip header row
    
    $imported = 0;
    $errors = [];
    
    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) < 2) continue;
        
        $firstName = trim($row[0]);
        $lastName = trim($row[1]);
        $regNumber = isset($row[2]) ? trim($row[2]) : null;
        $dob = isset($row[3]) ? trim($row[3]) : null;
        $parentName = isset($row[4]) ? trim($row[4]) : null;
        $parentPhone = isset($row[5]) ? trim($row[5]) : null;
        
        if (empty($firstName) || empty($lastName)) {
            $errors[] = "Skipped row: Missing name";
            continue;
        }
        
        // Generate QR code data
        $qrData = uniqid('STU-', true);
        
        $stmt = $conn->prepare("INSERT INTO students (first_name, last_name, class_id, registration_number, date_of_birth, parent_name, parent_phone, qr_code_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssisssss", $firstName, $lastName, $classId, $regNumber, $dob, $parentName, $parentPhone, $qrData);
        
        if ($stmt->execute()) {
            $imported++;
        } else {
            $errors[] = "Failed: $firstName $lastName";
        }
        $stmt->close();
    }
    
    fclose($handle);
    
    echo json_encode([
        'success' => true,
        'imported' => $imported,
        'errors' => $errors
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

$conn->close();
?>
