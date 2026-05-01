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
    $action = $_GET['action'] ?? 'list';
    
    if ($action === 'list') {
        $date = $_GET['date'] ?? date('Y-m-d');
        $stmt = $conn->prepare("
            SELECT * FROM sessions 
            WHERE school_id = ? AND date = ?
            ORDER BY start_time ASC
        ");
        $stmt->bind_param("is", $school_id, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        $sessions = [];
        while ($row = $result->fetch_assoc()) {
            $sessions[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'sessions' => $sessions]);
    } elseif ($action === 'get') {
        $session_id = $_GET['session_id'] ?? 0;
        $stmt = $conn->prepare("
            SELECT * FROM sessions 
            WHERE id = ? AND school_id = ?
        ");
        $stmt->bind_param("ii", $session_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $session = $result->fetch_assoc();
        $stmt->close();
        
        if ($session) {
            echo json_encode(['success' => true, 'session' => $session]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Session not found']);
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $name = $_POST['name'] ?? '';
        $start_time = $_POST['start_time'] ?? '';
        $end_time = $_POST['end_time'] ?? '';
        $date = $_POST['date'] ?? date('Y-m-d');
        
        if (empty($name) || empty($start_time) || empty($end_time)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }
        
        $stmt = $conn->prepare("
            INSERT INTO sessions (school_id, name, start_time, end_time, date, status)
            VALUES (?, ?, ?, ?, ?, 'scheduled')
        ");
        $stmt->bind_param("issss", $school_id, $name, $start_time, $end_time, $date);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Session created successfully', 'session_id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating session']);
        }
        $stmt->close();
    } elseif ($action === 'activate') {
        $session_id = $_POST['session_id'] ?? 0;
        
        if (!$session_id) {
            echo json_encode(['success' => false, 'message' => 'Session ID is required']);
            exit;
        }
        
        $stmt = $conn->prepare("
            UPDATE sessions 
            SET status = 'active' 
            WHERE id = ? AND school_id = ?
        ");
        $stmt->bind_param("ii", $session_id, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Session activated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error activating session']);
        }
        $stmt->close();
    } elseif ($action === 'complete') {
        $session_id = $_POST['session_id'] ?? 0;
        
        if (!$session_id) {
            echo json_encode(['success' => false, 'message' => 'Session ID is required']);
            exit;
        }
        
        $stmt = $conn->prepare("
            UPDATE sessions 
            SET status = 'completed' 
            WHERE id = ? AND school_id = ?
        ");
        $stmt->bind_param("ii", $session_id, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Session completed successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error completing session']);
        }
        $stmt->close();
    } elseif ($action === 'delete') {
        $session_id = $_POST['session_id'] ?? 0;
        
        if (!$session_id) {
            echo json_encode(['success' => false, 'message' => 'Session ID is required']);
            exit;
        }
        
        // Check if session has attendance records
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM attendance WHERE session_id = ?");
        $stmt->bind_param("i", $session_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        if ($row['count'] > 0) {
            echo json_encode(['success' => false, 'message' => 'Cannot delete session with existing attendance records']);
            exit;
        }
        
        $stmt = $conn->prepare("
            DELETE FROM sessions 
            WHERE id = ? AND school_id = ?
        ");
        $stmt->bind_param("ii", $session_id, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Session deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting session']);
        }
        $stmt->close();
    }
}

$conn->close();
?>
