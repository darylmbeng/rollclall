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
        $class_id = $_GET['class_id'] ?? null;
        $session_id = $_GET['session_id'] ?? null;
        $date = $_GET['date'] ?? null;
        
        $query = "
            SELECT ar.*, c.name as class_name, s.name as session_name, s.date as session_date,
                   CONCAT(u.first_name, ' ', u.last_name) as supervisor_name, u.email as supervisor_email
            FROM attendance_reports ar
            JOIN classes c ON ar.class_id = c.id
            JOIN sessions s ON ar.session_id = s.id
            JOIN users u ON ar.supervisor_id = u.id
            WHERE ar.school_id = ?
        ";
        
        $params = [$school_id];
        $types = "i";
        
        if ($class_id) {
            $query .= " AND ar.class_id = ?";
            $params[] = $class_id;
            $types .= "i";
        }
        
        if ($session_id) {
            $query .= " AND ar.session_id = ?";
            $params[] = $session_id;
            $types .= "i";
        }
        
        if ($date) {
            $query .= " AND s.date = ?";
            $params[] = $date;
            $types .= "s";
        }
        
        $query .= " ORDER BY ar.generated_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $reports = [];
        
        while ($row = $result->fetch_assoc()) {
            $reports[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'reports' => $reports]);
    } elseif ($action === 'get') {
        $report_id = $_GET['report_id'] ?? '';
        
        if (empty($report_id)) {
            echo json_encode(['success' => false, 'message' => 'Report ID is required']);
            exit;
        }
        
        $stmt = $conn->prepare("
            SELECT ar.*, c.name as class_name, s.name as session_name, s.date as session_date,
                   CONCAT(u.first_name, ' ', u.last_name) as supervisor_name, u.email as supervisor_email
            FROM attendance_reports ar
            JOIN classes c ON ar.class_id = c.id
            JOIN sessions s ON ar.session_id = s.id
            JOIN users u ON ar.supervisor_id = u.id
            WHERE ar.report_id = ? AND ar.school_id = ?
        ");
        $stmt->bind_param("si", $report_id, $school_id);
        $stmt->execute();
        $report = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($report) {
            echo json_encode(['success' => true, 'report' => $report]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Report not found']);
        }
    } elseif ($action === 'statistics') {
        // Get attendance statistics for the school
        $date = $_GET['date'] ?? date('Y-m-d');
        
        $stmt = $conn->prepare("
            SELECT 
                COUNT(DISTINCT ar.id) as total_reports,
                SUM(ar.total_students) as total_students,
                SUM(ar.present_count) as total_present,
                SUM(ar.absent_count) as total_absent,
                AVG(ar.attendance_percentage) as average_attendance
            FROM attendance_reports ar
            JOIN sessions s ON ar.session_id = s.id
            WHERE ar.school_id = ? AND s.date = ?
        ");
        $stmt->bind_param("is", $school_id, $date);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        echo json_encode(['success' => true, 'statistics' => $stats]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $report_id = $_GET['report_id'] ?? '';
    
    if (empty($report_id)) {
        echo json_encode(['success' => false, 'message' => 'Report ID is required']);
        exit;
    }
    
    // Get report to delete PDF file
    $stmt = $conn->prepare("
        SELECT pdf_path FROM attendance_reports 
        WHERE report_id = ? AND school_id = ?
    ");
    $stmt->bind_param("si", $report_id, $school_id);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$report) {
        echo json_encode(['success' => false, 'message' => 'Report not found']);
        exit;
    }
    
    // Delete PDF file
    if (!empty($report['pdf_path']) && file_exists('../' . $report['pdf_path'])) {
        unlink('../' . $report['pdf_path']);
    }
    
    // Delete report from database
    $stmt = $conn->prepare("
        DELETE FROM attendance_reports 
        WHERE report_id = ? AND school_id = ?
    ");
    $stmt->bind_param("si", $report_id, $school_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Report deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting report']);
    }
    $stmt->close();
}

$conn->close();
?>
