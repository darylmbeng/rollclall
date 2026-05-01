<?php
session_start();
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use TCPDF;

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_POST['period_id'])) {
    echo json_encode(['success' => false, 'message' => 'Period ID required']);
    exit;
}

$period_id = (int)$_POST['period_id'];
$teacher_id = (int)$_SESSION['user_id'];

$period = $conn->query("SELECT p.*, c.name as class_name, s.name as subject_name
    FROM periods p 
    JOIN classes c ON p.class_id = c.id 
    JOIN subjects s ON p.subject_id = s.id 
    WHERE p.id = $period_id AND p.teacher_id = $teacher_id")->fetch_assoc();

if (!$period) {
    echo json_encode(['success' => false, 'message' => 'Period not found']);
    exit;
}

$user = $conn->query("SELECT first_name, last_name FROM users WHERE id = $teacher_id")->fetch_assoc();
$school = $conn->query("SELECT name FROM schools WHERE id = " . (int)$user['school_id'])->fetch_assoc();

$students = $conn->query("
    SELECT st.first_name, st.last_name,
           COALESCE(a.status, 'absent') as status
    FROM students st
    LEFT JOIN attendance a ON a.student_id = st.id AND a.period_id = $period_id
    WHERE st.class_id = " . (int)$period['class_id'] . "
    ORDER BY st.last_name, st.first_name
");

$student_list = [];
$present_count = 0;
$absent_count = 0;

while ($st = $students->fetch_assoc()) {
    $student_list[] = $st;
    if ($st['status'] === 'present') $present_count++;
    else $absent_count++;
}

$total_students = count($student_list);
$attendance_percentage = $total_students > 0 ? round(($present_count / $total_students) * 100, 1) : 0;

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('RollCall');
$pdf->SetMargins(10, 15, 10);
$pdf->AddPage();

$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 8, 'ATTENDANCE REPORT', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 9);
$pdf->Ln(2);

$pdf->Cell(0, 5, 'Teacher: ' . $user['first_name'] . ' ' . $user['last_name'], 0, 1);
$pdf->Cell(0, 5, 'Subject: ' . $period['subject_name'] . ' | Class: ' . $period['class_name'], 0, 1);
$pdf->Cell(0, 5, 'Date: ' . date('d/m/Y', strtotime($period['date'])) . ' | Time: ' . date('H:i', strtotime($period['start_time'])) . ' - ' . ($period['end_time'] ? date('H:i', strtotime($period['end_time'])) : 'Ongoing'), 0, 1);
$pdf->Cell(0, 5, 'School: ' . ($school['name'] ?? 'N/A'), 0, 1);
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'SUMMARY', 0, 1, 'L');

$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(40, 8, 'Total: ' . $total_students, 1, 0, 'C');
$pdf->Cell(40, 8, 'Present: ' . $present_count, 1, 0, 'C');
$pdf->Cell(40, 8, 'Absent: ' . $absent_count, 1, 0, 'C');
$pdf->Cell(40, 8, 'Rate: ' . $attendance_percentage . '%', 1, 1, 'C');
$pdf->Ln(3);

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'STUDENT LIST', 0, 1, 'L');

$pdf->SetFont('helvetica', 'B', 8);
$pdf->Cell(15, 6, '#', 1, 0, 'C');
$pdf->Cell(60, 6, 'Student Name', 1, 0, 'L');
$pdf->Cell(40, 6, 'Status', 1, 1, 'C');

$pdf->SetFont('helvetica', '', 8);
$counter = 1;
foreach ($student_list as $st) {
    $status_text = $st['status'] === 'present' ? 'PRESENT' : 'ABSENT';
    $status_color = $st['status'] === 'present' ? '0,150,0' : '200,0,0';
    
    $pdf->Cell(15, 5, $counter, 1, 0, 'C');
    $pdf->Cell(60, 5, $st['first_name'] . ' ' . $st['last_name'], 1, 0, 'L');
    $pdf->SetTextColor($status_color);
    $pdf->Cell(40, 5, $status_text, 1, 1, 'C');
    $pdf->SetTextColor(0, 0, 0);
    $counter++;
}

$pdf->Ln(10);
$pdf->SetFont('helvetica', 'I', 7);
$pdf->Cell(0, 5, 'Generated: ' . date('d/m/Y H:i:s'), 0, 1, 'C');

$upload_dir = '../uploads/attendance_reports/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$filename = 'attendance_period_' . $period_id . '_' . date('YmdHis') . '.pdf';
$filepath = $upload_dir . $filename;
$pdf->Output($filepath, 'F');

echo json_encode([
    'success' => true,
    'pdf_path' => 'uploads/attendance_reports/' . $filename,
    'filename' => $filename
]);