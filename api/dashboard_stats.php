<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = $_SESSION['user_id'] ?? 0;
    $user_role = $_SESSION['user_role'] ?? '';
    
    // Get total students
    $result = $conn->query("SELECT COUNT(*) as count FROM students");
    $totalStudents = $result->fetch_assoc()['count'];
    
    // Get total teachers
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'");
    $totalTeachers = $result->fetch_assoc()['count'];
    
    // Get total classes
    $result = $conn->query("SELECT COUNT(*) as count FROM classes");
    $totalClasses = $result->fetch_assoc()['count'];
    
    // Get active school year
    $result = $conn->query("SELECT year FROM school_years WHERE is_active = 1 LIMIT 1");
    $activeYearRow = $result->fetch_assoc();
    $activeYear = $activeYearRow ? $activeYearRow['year'] : 'None';
    
    // Calculate attendance rate (today)
    $today = date('Y-m-d');
    $attendanceRate = 0;
    $result = $conn->query("SELECT 
        (SELECT COUNT(DISTINCT student_id) FROM attendance a 
         JOIN periods p ON a.period_id = p.id 
         WHERE p.date = '$today' AND a.status = 'present') as present,
        (SELECT COUNT(*) FROM students) as total
    ");
    $row = $result->fetch_assoc();
    if ($row['total'] > 0) {
        $attendanceRate = round(($row['present'] / $row['total']) * 100);
    }
    
    // Get active teachers (teachers who took attendance today)
    $result = $conn->query("SELECT COUNT(DISTINCT teacher_id) as count FROM periods WHERE date = '$today'");
    $activeTeachers = $result->fetch_assoc()['count'];
    
    // Get active classes (classes with periods today)
    $result = $conn->query("SELECT COUNT(DISTINCT class_id) as count FROM periods WHERE date = '$today'");
    $activeClasses = $result->fetch_assoc()['count'];
    
    // Get today's periods
    $result = $conn->query("SELECT COUNT(*) as count FROM periods WHERE date = '$today'");
    $todayPeriods = $result->fetch_assoc()['count'];
    
    // Get completed periods today
    $result = $conn->query("SELECT COUNT(*) as count FROM periods WHERE date = '$today' AND status = 'completed'");
    $completedPeriods = $result->fetch_assoc()['count'];
    
    // Get recent notifications
    // Admin sees ALL notifications, regular users see only their own
    $notifications = [];
    if ($user_role === 'admin') {
        // Admin sees all notifications
        $result = $conn->query("SELECT id, title, message, type, created_at FROM notifications ORDER BY created_at DESC LIMIT 20");
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
    } elseif ($user_id > 0) {
        // Other users see only their notifications
        $stmt = $conn->prepare("SELECT id, title, message, type, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        $stmt->close();
    }
    
    echo json_encode([
        'success' => true,
        'stats' => [
            'total_students' => $totalStudents,
            'total_teachers' => $totalTeachers,
            'total_classes' => $totalClasses,
            'active_year' => $activeYear,
            'attendance_rate' => $attendanceRate,
            'active_teachers' => $activeTeachers,
            'active_classes' => $activeClasses,
            'today_periods' => $todayPeriods,
            'completed_periods' => $completedPeriods
        ],
        'notifications' => $notifications,
        'user_id' => $user_id,
        'user_role' => $user_role
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>