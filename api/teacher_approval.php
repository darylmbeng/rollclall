<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

// Check if user is logged in and is a school admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$school_id = $_SESSION['school_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Get pending teacher requests for this school
    $action = $_GET['action'] ?? 'list';
    
    if ($action === 'list') {
        $stmt = $conn->prepare("
            SELECT id, email, teacher_name, subject, phone, created_at, status 
            FROM pending_teacher_requests 
            WHERE school_id = ? AND status = 'pending'
            ORDER BY created_at DESC
        ");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $requests = [];
        while ($row = $result->fetch_assoc()) {
            $requests[] = $row;
        }
        
        echo json_encode(['success' => true, 'requests' => $requests]);
        $stmt->close();
    } elseif ($action === 'count') {
        // Get count of pending requests
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM pending_teacher_requests 
            WHERE school_id = ? AND status = 'pending'
        ");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        echo json_encode(['success' => true, 'count' => $row['count']]);
        $stmt->close();
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $request_id = $_POST['request_id'] ?? 0;
    
    if (empty($request_id)) {
        echo json_encode(['success' => false, 'message' => 'Request ID is required']);
        exit;
    }
    
    // Verify the request belongs to this school
    $stmt = $conn->prepare("SELECT * FROM pending_teacher_requests WHERE id = ? AND school_id = ?");
    $stmt->bind_param("ii", $request_id, $school_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Request not found']);
        $stmt->close();
        exit;
    }
    
    $teacherRequest = $result->fetch_assoc();
    $stmt->close();
    
    if ($action === 'approve') {
        // Create the teacher user account
        $email = $teacherRequest['email'];
        $password_hash = $teacherRequest['password_hash'];
        $teacher_name = $teacherRequest['teacher_name'];
        $subject = $teacherRequest['subject'];
        $phone = $teacherRequest['phone'];
        
        // Split name into first and last
        $nameParts = explode(' ', $teacher_name, 2);
        $first_name = $nameParts[0];
        $last_name = isset($nameParts[1]) ? $nameParts[1] : '';
        
        // Insert into users table with role='teacher' and school_id
        $stmt = $conn->prepare("
            INSERT INTO users (email, password_hash, first_name, last_name, role, school_id, status, created_at)
            VALUES (?, ?, ?, ?, 'teacher', ?, 'active', NOW())
        ");
        $stmt->bind_param("ssssi", $email, $password_hash, $first_name, $last_name, $school_id);
        
        if ($stmt->execute()) {
            // Update pending request status
            $stmt3 = $conn->prepare("UPDATE pending_teacher_requests SET status = 'approved' WHERE id = ?");
            $stmt3->bind_param("i", $request_id);
            $stmt3->execute();
            $stmt3->close();
            
            echo json_encode(['success' => true, 'message' => 'Teacher account approved successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create teacher account']);
        }
        $stmt->close();
        
    } elseif ($action === 'reject') {
        // Update pending request status
        $stmt = $conn->prepare("UPDATE pending_teacher_requests SET status = 'rejected' WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Teacher request rejected']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to reject request']);
        }
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
