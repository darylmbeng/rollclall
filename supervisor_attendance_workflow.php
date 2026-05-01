<?php
/**
 * Supervisor Attendance Workflow
 * Handles QR code scanning, attendance recording, and reporting
 */

// Get supervisor's assigned classes
function getSupervisorClasses($supervisorId) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT DISTINCT c.id, c.name, c.level, COUNT(s.id) as student_count
        FROM classes c
        JOIN supervisor_assignments sa ON c.id = sa.class_id
        JOIN students s ON c.id = s.class_id
        WHERE sa.supervisor_id = ?
        GROUP BY c.id
    ");
    $stmt->bind_param("i", $supervisorId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get students in a class
function getClassStudents($classId) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT id, first_name, last_name, matric_number, qr_code
        FROM students
        WHERE class_id = ?
        ORDER BY first_name, last_name
    ");
    $stmt->bind_param("i", $classId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Start attendance session
function startAttendanceSession($supervisorId, $classId) {
    global $conn;
    $sessionId = uniqid('session_');
    $timestamp = date('Y-m-d H:i:s');
    
    $stmt = $conn->prepare("
        INSERT INTO attendance_sessions (session_id, supervisor_id, class_id, start_time, status)
        VALUES (?, ?, ?, ?, 'active')
    ");
    $stmt->bind_param("sii", $sessionId, $supervisorId, $classId, $timestamp);
    
    if ($stmt->execute()) {
        return ['success' => true, 'session_id' => $sessionId];
    }
    return ['success' => false, 'message' => 'Failed to start session'];
}

// Record attendance from QR code
function recordAttendanceFromQR($sessionId, $qrCode) {
    global $conn;
    
    // Find student by QR code
    $stmt = $conn->prepare("SELECT id, first_name, last_name FROM students WHERE qr_code = ?");
    $stmt->bind_param("s", $qrCode);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    
    if (!$student) {
        return ['success' => false, 'message' => 'Student not found'];
    }
    
    // Get session details
    $stmt = $conn->prepare("SELECT supervisor_id, class_id FROM attendance_sessions WHERE session_id = ?");
    $stmt->bind_param("s", $sessionId);
    $stmt->execute();
    $session = $stmt->get_result()->fetch_assoc();
    
    if (!$session) {
        return ['success' => false, 'message' => 'Session not found'];
    }
    
    // Record attendance
    $timestamp = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("
        INSERT INTO attendance (student_id, class_id, supervisor_id, attendance_date, status, recorded_at)
        VALUES (?, ?, ?, DATE(?), 'present', ?)
        ON DUPLICATE KEY UPDATE status = 'present', recorded_at = ?
    ");
    $stmt->bind_param("iiiss", $student['id'], $session['class_id'], $session['supervisor_id'], $timestamp, $timestamp, $timestamp);
    
    if ($stmt->execute()) {
        return [
            'success' => true,
            'message' => 'Attendance recorded',
            'student' => $student
        ];
    }
    return ['success' => false, 'message' => 'Failed to record attendance'];
}

// Get attendance summary for a session
function getAttendanceSummary($sessionId) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT 
            s.id, s.first_name, s.last_name, s.matric_number,
            COALESCE(a.status, 'absent') as status
        FROM students s
        JOIN attendance_sessions asess ON s.class_id = asess.class_id
        LEFT JOIN attendance a ON s.id = a.student_id AND asess.class_id = a.class_id AND DATE(a.attendance_date) = CURDATE()
        WHERE asess.session_id = ?
        ORDER BY s.first_name, s.last_name
    ");
    $stmt->bind_param("s", $sessionId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// End attendance session
function endAttendanceSession($sessionId) {
    global $conn;
    $timestamp = date('Y-m-d H:i:s');
    
    $stmt = $conn->prepare("
        UPDATE attendance_sessions
        SET status = 'completed', end_time = ?
        WHERE session_id = ?
    ");
    $stmt->bind_param("ss", $timestamp, $sessionId);
    
    return $stmt->execute();
}

// Generate attendance report
function generateAttendanceReport($classId, $fromDate, $toDate) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT 
            s.id, s.first_name, s.last_name, s.matric_number,
            COUNT(CASE WHEN a.status = 'present' THEN 1 END) as present_count,
            COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absent_count,
            COUNT(a.id) as total_days
        FROM students s
        LEFT JOIN attendance a ON s.id = a.student_id AND a.class_id = ? AND a.attendance_date BETWEEN ? AND ?
        WHERE s.class_id = ?
        GROUP BY s.id
        ORDER BY s.first_name, s.last_name
    ");
    $stmt->bind_param("issi", $classId, $fromDate, $toDate, $classId);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
