<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use TCPDF;

session_start();

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$school_id = $_SESSION['user']['school_id'] ?? null;
if (!$school_id) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No school assigned']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'generate') {
        $session_id = $_POST['session_id'] ?? 0;
        $class_id = $_POST['class_id'] ?? 0;
        
        if (!$session_id || !$class_id) {
            echo json_encode(['success' => false, 'message' => 'Session ID and Class ID are required']);
            exit;
        }
        
        // Get school details
        $stmt = $conn->prepare("SELECT * FROM schools WHERE id = ?");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $school = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$school) {
            echo json_encode(['success' => false, 'message' => 'School not found']);
            exit;
        }
        
        // Get session details
        $stmt = $conn->prepare("
            SELECT * FROM sessions 
            WHERE id = ? AND school_id = ?
        ");
        $stmt->bind_param("ii", $session_id, $school_id);
        $stmt->execute();
        $session = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$session) {
            echo json_encode(['success' => false, 'message' => 'Session not found']);
            exit;
        }
        
        // Get class details
        $stmt = $conn->prepare("
            SELECT c.*, s.name as section_name 
            FROM classes c
            LEFT JOIN sections s ON c.section_id = s.id
            WHERE c.id = ? AND c.school_id = ?
        ");
        $stmt->bind_param("ii", $class_id, $school_id);
        $stmt->execute();
        $class = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$class) {
            echo json_encode(['success' => false, 'message' => 'Class not found']);
            exit;
        }
        
        // Get attendance data
        $stmt = $conn->prepare("
            SELECT s.first_name, s.last_name, s.registration_number, a.status
            FROM students s
            LEFT JOIN attendance a ON a.student_id = s.id AND a.session_id = ? AND a.class_id = ?
            WHERE s.class_id = ? AND s.school_id = ?
            ORDER BY s.last_name, s.first_name
        ");
        $stmt->bind_param("iiii", $session_id, $class_id, $class_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $students = [];
        $present_count = 0;
        $absent_count = 0;
        
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
            if ($row['status'] === 'present') {
                $present_count++;
            } elseif ($row['status'] === 'absent') {
                $absent_count++;
            }
        }
        $stmt->close();
        
        $total_students = count($students);
        $attendance_percentage = $total_students > 0 ? round(($present_count / $total_students) * 100, 2) : 0;
        
        // Generate unique report ID
        $report_id = 'RPT-' . $school_id . '-' . date('YmdHis') . '-' . rand(1000, 9999);
        
        // Create PDF
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_PAGE_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(TRUE, 15);
        $pdf->AddPage();
        
        // Set font
        $pdf->SetFont('helvetica', '', 10);
        
        // School Header
        $header_html = '<table cellpadding="5" cellspacing="0" border="0" width="100%">';
        $header_html .= '<tr>';
        
        // Logo
        if (!empty($school['logo_path']) && file_exists('../' . $school['logo_path'])) {
            $header_html .= '<td width="15%" align="center"><img src="../' . $school['logo_path'] . '" width="60" height="60"></td>';
        } else {
            $header_html .= '<td width="15%"></td>';
        }
        
        // School Info
        $header_html .= '<td width="70%" align="center">';
        $header_html .= '<h2 style="margin: 0; font-size: 16px;">' . htmlspecialchars($school['name']) . '</h2>';
        $header_html .= '<p style="margin: 2px 0; font-size: 11px;"><i>' . htmlspecialchars($school['motto']) . '</i></p>';
        $header_html .= '<p style="margin: 2px 0; font-size: 10px;">' . htmlspecialchars($school['address']) . '</p>';
        $header_html .= '<p style="margin: 2px 0; font-size: 10px;">Phone: ' . htmlspecialchars($school['phone']) . ' | Email: ' . htmlspecialchars($school['email']) . '</p>';
        $header_html .= '<p style="margin: 2px 0; font-size: 10px;">Region: ' . htmlspecialchars($school['region']) . '</p>';
        $header_html .= '</td>';
        
        $header_html .= '<td width="15%"></td>';
        $header_html .= '</tr>';
        $header_html .= '</table>';
        $header_html .= '<hr style="border: 1px solid #000; margin: 10px 0;">';
        
        $pdf->writeHTML($header_html, true, false, true, false, '');
        
        // Report Title and Details
        $title_html = '<h3 style="text-align: center; margin: 10px 0;">ATTENDANCE REPORT</h3>';
        $title_html .= '<table cellpadding="5" cellspacing="0" border="0" width="100%">';
        $title_html .= '<tr>';
        $title_html .= '<td width="50%"><strong>Class:</strong> ' . htmlspecialchars($class['name']) . '</td>';
        $title_html .= '<td width="50%"><strong>Session:</strong> ' . htmlspecialchars($session['name']) . '</td>';
        $title_html .= '</tr>';
        $title_html .= '<tr>';
        $title_html .= '<td width="50%"><strong>Date:</strong> ' . date('d/m/Y', strtotime($session['date'])) . '</td>';
        $title_html .= '<td width="50%"><strong>Time:</strong> ' . $session['start_time'] . ' - ' . $session['end_time'] . '</td>';
        $title_html .= '</tr>';
        $title_html .= '</table>';
        $title_html .= '<hr style="border: 1px solid #ccc; margin: 10px 0;">';
        
        $pdf->writeHTML($title_html, true, false, true, false, '');
        
        // Attendance Summary
        $summary_html = '<table cellpadding="5" cellspacing="0" border="1" width="100%">';
        $summary_html .= '<tr style="background-color: #f0f0f0;">';
        $summary_html .= '<td width="25%" align="center"><strong>Total Students</strong></td>';
        $summary_html .= '<td width="25%" align="center"><strong>Present</strong></td>';
        $summary_html .= '<td width="25%" align="center"><strong>Absent</strong></td>';
        $summary_html .= '<td width="25%" align="center"><strong>Attendance %</strong></td>';
        $summary_html .= '</tr>';
        $summary_html .= '<tr>';
        $summary_html .= '<td align="center">' . $total_students . '</td>';
        $summary_html .= '<td align="center" style="color: green;"><strong>' . $present_count . '</strong></td>';
        $summary_html .= '<td align="center" style="color: red;"><strong>' . $absent_count . '</strong></td>';
        $summary_html .= '<td align="center"><strong>' . $attendance_percentage . '%</strong></td>';
        $summary_html .= '</tr>';
        $summary_html .= '</table>';
        $summary_html .= '<br>';
        
        $pdf->writeHTML($summary_html, true, false, true, false, '');
        
        // Student List
        $list_html = '<h4>Student Attendance List</h4>';
        $list_html .= '<table cellpadding="5" cellspacing="0" border="1" width="100%">';
        $list_html .= '<tr style="background-color: #f0f0f0;">';
        $list_html .= '<td width="5%" align="center"><strong>#</strong></td>';
        $list_html .= '<td width="20%"><strong>Registration No.</strong></td>';
        $list_html .= '<td width="40%"><strong>Student Name</strong></td>';
        $list_html .= '<td width="35%" align="center"><strong>Status</strong></td>';
        $list_html .= '</tr>';
        
        $counter = 1;
        foreach ($students as $student) {
            $status_text = $student['status'] === 'present' ? '✓ PRESENT' : ($student['status'] === 'absent' ? '✗ ABSENT' : 'NOT SCANNED');
            $status_color = $student['status'] === 'present' ? 'green' : ($student['status'] === 'absent' ? 'red' : 'gray');
            
            $list_html .= '<tr>';
            $list_html .= '<td align="center">' . $counter . '</td>';
            $list_html .= '<td>' . htmlspecialchars($student['registration_number']) . '</td>';
            $list_html .= '<td>' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '</td>';
            $list_html .= '<td align="center" style="color: ' . $status_color . ';"><strong>' . $status_text . '</strong></td>';
            $list_html .= '</tr>';
            $counter++;
        }
        
        $list_html .= '</table>';
        $pdf->writeHTML($list_html, true, false, true, false, '');
        
        // Footer with security info
        $supervisor = $_SESSION['user'];
        $footer_html = '<hr style="border: 1px solid #ccc; margin: 20px 0;">';
        $footer_html .= '<table cellpadding="5" cellspacing="0" border="0" width="100%">';
        $footer_html .= '<tr>';
        $footer_html .= '<td width="50%">';
        $footer_html .= '<strong>Generated By:</strong><br>';
        $footer_html .= htmlspecialchars($supervisor['first_name'] . ' ' . $supervisor['last_name']) . '<br>';
        $footer_html .= 'Email: ' . htmlspecialchars($supervisor['email']) . '<br>';
        $footer_html .= 'ID: ' . $supervisor['id'];
        $footer_html .= '</td>';
        $footer_html .= '<td width="50%" align="right">';
        $footer_html .= '<strong>Report Details:</strong><br>';
        $footer_html .= 'Report ID: ' . $report_id . '<br>';
        $footer_html .= 'Generated: ' . date('d/m/Y H:i:s') . '<br>';
        $footer_html .= 'School ID: ' . $school_id;
        $footer_html .= '</td>';
        $footer_html .= '</tr>';
        $footer_html .= '</table>';
        
        $pdf->writeHTML($footer_html, true, false, true, false, '');
        
        // Save PDF
        $upload_dir = '../uploads/attendance_reports/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $filename = $report_id . '.pdf';
        $filepath = $upload_dir . $filename;
        $pdf->Output($filepath, 'F');
        
        // Store report in database
        $supervisor_id = $_SESSION['user']['id'];
        $pdf_path = 'uploads/attendance_reports/' . $filename;
        
        $stmt = $conn->prepare("
            INSERT INTO attendance_reports 
            (report_id, school_id, class_id, session_id, supervisor_id, pdf_path, total_students, present_count, absent_count, attendance_percentage)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("siiiisiiid", $report_id, $school_id, $class_id, $session_id, $supervisor_id, $pdf_path, $total_students, $present_count, $absent_count, $attendance_percentage);
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'message' => 'Report generated successfully',
                'report_id' => $report_id,
                'pdf_path' => $pdf_path,
                'filename' => $filename
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error saving report']);
        }
        $stmt->close();
    }
}

$conn->close();
?>
