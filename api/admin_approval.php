<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0;
$user_role = $_SESSION['role'] ?? $_SESSION['user']['role'] ?? '';

// Check if we received JSON input
if (empty($_POST) && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    if ($data) $_POST = $data;
}

// Get counts only (lightweight endpoint)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'counts') {
    $counts = [
        'pending' => 0,
        'approved' => 0,
        'rejected' => 0
    ];
    
    $result = $conn->query("SELECT COUNT(*) as count FROM pending_school_admin_requests");
    if ($result) $counts['pending'] = $result->fetch_assoc()['count'];
    
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin' AND status = 'active'");
    if ($result) $counts['approved'] = $result->fetch_assoc()['count'];
    
    $result = $conn->query("SELECT COUNT(*) as count FROM rejected_school_admin_requests");
    if ($result) $counts['rejected'] = $result->fetch_assoc()['count'];
    
    echo json_encode(['success' => true, 'counts' => $counts]);
    $conn->close();
    exit;
}

// Get pending admin requests
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    // Get pending admin requests (from pending_school_admin_requests table)
    if ($action === 'pending_admins') {
        if ($user_role !== 'super_admin') {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
        
        $stmt = $conn->prepare("
            SELECT * FROM pending_school_admin_requests 
            ORDER BY created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $requests = [];
        while ($row = $result->fetch_assoc()) {
            $requests[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'admins' => $requests]);
    }
    
    // Get approved admins
    elseif ($action === 'approved_admins') {
        if ($user_role !== 'super_admin') {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
        
        $stmt = $conn->prepare("
            SELECT u.*, s.name as school_name, s.education_type, s.region
            FROM users u
            LEFT JOIN schools s ON u.school_id = s.id
            WHERE u.role = 'admin' AND u.status = 'active'
            ORDER BY u.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $admins = [];
        while ($row = $result->fetch_assoc()) {
            $admins[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'admins' => $admins]);
    }
    
    // Get rejected admins
    elseif ($action === 'rejected_admins') {
        if ($user_role !== 'super_admin') {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
        
        $stmt = $conn->prepare("
            SELECT * FROM rejected_school_admin_requests 
            ORDER BY rejected_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $admins = [];
        while ($row = $result->fetch_assoc()) {
            $admins[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'admins' => $admins]);
    }
}

// Handle approve/reject actions
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Assign all needed $_POST values to local variables with fallback to $_REQUEST and $_GET
    $post_action = $_POST['action'] ?? $_REQUEST['action'] ?? $_GET['action'] ?? '';
    // Look everywhere for the request_id
    $post_request_id = $_POST['request_id'] ?? $_REQUEST['request_id'] ?? $_GET['id'] ?? $_GET['request_id'] ?? 0;
    $post_reason = $_POST['reason'] ?? $_REQUEST['reason'] ?? '';
    
    // Debug info for response
    $debug_info = [
        'received_id' => $post_request_id,
        'method' => $_SERVER['REQUEST_METHOD'],
        'post_keys' => array_keys($_POST),
        'get_keys' => array_keys($_GET)
    ];
    
    // Approve admin request
    if ($post_action === 'approve_admin') {
        if ($user_role !== 'super_admin') {
            echo json_encode(['success' => false, 'message' => 'Access denied - Please login as Super Admin']);
            exit;
        }
        
        $request_id = intval($post_request_id);
        
        if (empty($request_id) || $request_id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Request ID required. ID received: ' . $post_request_id,
                'debug' => $debug_info
            ]);
            exit;
        }
        
        // Get the pending request
        $stmt = $conn->prepare("SELECT * FROM pending_school_admin_requests WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Request not found. It may have already been processed.']);
            $stmt->close();
            exit;
        }
        
        $request = $result->fetch_assoc();
        $stmt->close();
        
        $conn->begin_transaction();
        
        try {
            // Create school first
            $stmt = $conn->prepare("
                INSERT INTO schools (name, motto, education_type, region, address, phone, email, logo_path, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmt->bind_param("ssssssss", 
                $request['school_name'], 
                $request['school_motto'], 
                $request['education_type'], 
                $request['region'], 
                $request['school_address'], 
                $request['school_phone'], 
                $request['school_email'], 
                $request['school_logo']
            );
            $stmt->execute();
            $school_id = $conn->insert_id;
            $stmt->close();
            
            // Create user/admin account
            $firstName = $request['school_name'];
            $lastName = 'Admin';
            $status = 'active';
            
            $stmt = $conn->prepare("
                INSERT INTO users (first_name, last_name, email, password_hash, role, school_id, status) 
                VALUES (?, ?, ?, ?, 'admin', ?, ?)
            ");
            $stmt->bind_param("ssssis", $firstName, $lastName, $request['email'], $request['password_hash'], $school_id, $status);
            $stmt->execute();
            $user_id = $conn->insert_id;
            $stmt->close();
            
            // Delete from pending requests
            $stmt = $conn->prepare("DELETE FROM pending_school_admin_requests WHERE id = ?");
            $stmt->bind_param("i", $request_id);
            $stmt->execute();
            $stmt->close();
            
            $conn->commit();
            
            echo json_encode(['success' => true, 'message' => 'Admin approved successfully!']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
    
    // Reject admin request
    elseif ($post_action === 'reject_admin') {
        if ($user_role !== 'super_admin') {
            echo json_encode(['success' => false, 'message' => 'Access denied - Please login as Super Admin']);
            exit;
        }
        
        $request_id = intval($post_request_id);
        
        if (empty($request_id) || $request_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Request ID required. ID received: ' . $post_request_id]);
            exit;
        }
        
        // Get the pending request first
        $stmt = $conn->prepare("SELECT * FROM pending_school_admin_requests WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Request not found. It may have already been processed.']);
            $stmt->close();
            exit;
        }
        
        $request = $result->fetch_assoc();
        $stmt->close();
        
        // Create table for rejected requests if not exists
        $conn->query("
            CREATE TABLE IF NOT EXISTS rejected_school_admin_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(100) NOT NULL,
                school_name VARCHAR(255) NOT NULL,
                school_motto VARCHAR(255),
                education_type VARCHAR(50) NOT NULL,
                region VARCHAR(100) NOT NULL,
                school_address TEXT,
                school_phone VARCHAR(20),
                school_email VARCHAR(100),
                rejection_reason TEXT,
                rejected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        // Save to rejected requests
        $stmt = $conn->prepare("
            INSERT INTO rejected_school_admin_requests 
            (email, school_name, school_motto, education_type, region, school_address, school_phone, school_email) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssssssss", 
            $request['email'], 
            $request['school_name'], 
            $request['school_motto'], 
            $request['education_type'], 
            $request['region'], 
            $request['school_address'], 
            $request['school_phone'], 
            $request['school_email']
        );
        $stmt->execute();
        $stmt->close();
        
        // Delete from pending requests
        $stmt = $conn->prepare("DELETE FROM pending_school_admin_requests WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Admin rejected successfully!']);
    }
    
    // Delete admin request permanently
    elseif ($post_action === 'delete_admin') {
        if ($user_role !== 'super_admin') {
            echo json_encode(['success' => false, 'message' => 'Access denied - Please login as Super Admin']);
            exit;
        }
        
        $request_id = intval($post_request_id);
        
        if (empty($request_id) || $request_id <= 0) {
            echo json_encode([
                'success' => false, 
                'message' => 'Request ID required. ID received: ' . $post_request_id,
                'debug' => $debug_info
            ]);
            exit;
        }
        
        // Verify the request exists
        $stmt = $conn->prepare("SELECT id, school_name FROM pending_school_admin_requests WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Request not found. It may have already been processed.']);
            $stmt->close();
            exit;
        }
        
        $request_info = $result->fetch_assoc();
        $stmt->close();
        
        // Delete from pending requests permanently
        $stmt = $conn->prepare("DELETE FROM pending_school_admin_requests WHERE id = ?");
        $stmt->bind_param("i", $request_id);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => 'Request for "' . $request_info['school_name'] . '" has been deleted successfully!'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting request: ' . $stmt->error]);
        }
        $stmt->close();
        exit;
    }
}

$conn->close();
?>
