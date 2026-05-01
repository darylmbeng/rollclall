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

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $conn->prepare("SELECT * FROM school_years WHERE school_id = ? ORDER BY year DESC");
    $stmt->bind_param("i", $school_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $schoolYears = [];
    while ($row = $result->fetch_assoc()) {
        $schoolYears[] = $row;
    }
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'school_years' => $schoolYears
    ]);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid school year ID']);
            exit;
        }
        
        // Check if school year has classes
        $checkStmt = $conn->prepare("SELECT COUNT(*) as count FROM classes WHERE school_year_id = ? AND school_id = ?");
        $checkStmt->bind_param("ii", $id, $school_id);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $row = $result->fetch_assoc();
        
        if ($row['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete school year with existing classes']);
            exit;
        }
        
        $stmt = $conn->prepare("DELETE FROM school_years WHERE id = ? AND school_id = ?");
        $stmt->bind_param("ii", $id, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'School year deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting school year']);
        }
        
        $stmt->close();
    } elseif ($action === 'activate') {
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'message' => 'Invalid school year ID']);
            exit;
        }
        
        // Deactivate all school years for this school
        $stmt = $conn->prepare("UPDATE school_years SET is_active = FALSE WHERE school_id = ?");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $stmt->close();
        
        // Activate the selected school year
        $stmt = $conn->prepare("UPDATE school_years SET is_active = TRUE WHERE id = ? AND school_id = ?");
        $stmt->bind_param("ii", $id, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'School year activated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error activating school year']);
        }
        
        $stmt->close();
    } else {
        // Add new school year
        $year = $_POST['year'] ?? '';
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        
        if (empty($year) || empty($startDate) || empty($endDate)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO school_years (year, start_date, end_date, school_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $year, $startDate, $endDate, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'School year added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding school year']);
        }
        
        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>