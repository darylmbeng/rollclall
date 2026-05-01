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
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    
    if ($action === 'submitted') {
        // Get submitted reports (for admin)
        if ($_SESSION['user']['role'] !== 'admin' && $_SESSION['user']['role'] !== 'super_admin') {
            echo json_encode(['success' => false, 'message' => 'Access denied']);
            exit;
        }
        
        $stmt = $conn->prepare("
            SELECT 
                sr.id as report_id,
                sr.period_id,
                sr.pdf_path,
                sr.submitted_at,
                c.name as class_name,
                sub.name as subject_name,
                u.first_name as teacher_first_name,
                u.last_name as teacher_last_name,
                p.date,
                p.start_time,
                p.end_time,
                COUNT(DISTINCT a.id) as total_students,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_students,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_students
            FROM submitted_reports sr
            JOIN periods p ON sr.period_id = p.id
            JOIN classes c ON sr.class_id = c.id
            JOIN subjects sub ON sr.subject_id = sub.id
            JOIN users u ON sr.teacher_id = u.id
            LEFT JOIN attendance a ON p.id = a.period_id
            WHERE c.school_id = ?
            GROUP BY sr.id, sr.period_id, sr.pdf_path, sr.submitted_at, c.name, sub.name, 
                     u.first_name, u.last_name, p.date, p.start_time, p.end_time
            ORDER BY sr.submitted_at DESC
        ");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $reports = [];
        while ($row = $result->fetch_assoc()) {
            $row['attendance_rate'] = $row['total_students'] > 0 
                ? round(($row['present_students'] / $row['total_students']) * 100, 1) 
                : 0;
            $reports[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'reports' => $reports
        ]);
    } else {
        // Get all attendance reports grouped by class, subject, and date (for admin to generate)
        $stmt = $conn->prepare("
            SELECT 
                p.id as period_id,
                c.name as class_name,
                s.name as subject_name,
                p.date,
                p.start_time,
                p.end_time,
                u.first_name as teacher_first_name,
                u.last_name as teacher_last_name,
                COUNT(DISTINCT a.id) as total_students,
                SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_students,
                SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_students
            FROM periods p
            JOIN classes c ON p.class_id = c.id
            JOIN subjects s ON p.subject_id = s.id
            JOIN users u ON p.teacher_id = u.id
            LEFT JOIN attendance a ON p.id = a.period_id
            WHERE c.school_id = ?
            GROUP BY p.id, c.name, s.name, p.date, p.start_time, p.end_time, u.first_name, u.last_name
            ORDER BY p.date DESC
        ");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $reports = [];
        while ($row = $result->fetch_assoc()) {
            $row['attendance_rate'] = $row['total_students'] > 0 
                ? round(($row['present_students'] / $row['total_students']) * 100, 1) 
                : 0;
            $reports[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'reports' => $reports
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
