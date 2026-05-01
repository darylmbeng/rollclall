<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$school_id = $_SESSION['user']['school_id'] ?? null;
if (!$school_id && $_SESSION['user']['role'] !== 'super_admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No school assigned']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $studentId = $data['student_id'] ?? 0;
    $periodId = $data['period_id'] ?? 0;
    $status = $data['status'] ?? '';
    
    if (!$studentId || !$periodId || !$status) {
        echo json_encode(['success' => false, 'message' => 'Student ID, Period ID, and Status are required']);
        exit;
    }
    
    // Verify period and student belong to this school
    $stmt = $conn->prepare("
        SELECT p.id FROM periods p
        JOIN classes c ON p.class_id = c.id
        WHERE p.id = ? AND c.school_id = ?
    ");
    $stmt->bind_param("ii", $periodId, $school_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid period']);
        exit;
    }
    $stmt->close();
    
    $stmt = $conn->prepare("
        SELECT id FROM students WHERE id = ? AND school_id = ?
    ");
    $stmt->bind_param("ii", $studentId, $school_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid student']);
        exit;
    }
    $stmt->close();
    
    // Check if attendance already exists
    $stmt = $conn->prepare("SELECT id FROM attendance WHERE period_id = ? AND student_id = ?");
    $stmt->bind_param("ii", $periodId, $studentId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing attendance
        $stmt = $conn->prepare("UPDATE attendance SET status = ?, timestamp = NOW() WHERE period_id = ? AND student_id = ?");
        $stmt->bind_param("sii", $status, $periodId, $studentId);
    } else {
        // Insert new attendance
        $stmt = $conn->prepare("INSERT INTO attendance (period_id, student_id, status, timestamp) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iis", $periodId, $studentId, $status);
    }
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Attendance recorded successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error recording attendance']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
