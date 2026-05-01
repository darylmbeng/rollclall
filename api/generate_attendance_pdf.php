<?php
session_start();
require_once '../config/database.php';
require_once '../vendor/autoload.php';

use TCPDF;

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$period_id = $data['period_id'] ?? 0;

// Get period details
$stmt = $conn->prepare("SELECT p.*, c.name as class_name, s.name as subject_name, 
    u.first_name, u.last_name 
    FROM periods p 
    JOIN classes c ON p.class_id = c.id 
    JOIN subjects s ON p.subject_id = s.id 
    JOIN users u ON p.teacher_id = u.id 
    WHERE p.id = ?");
$stmt->bind_param("i", $period_id);
$stmt->execute();
$period = $stmt->get_result()->fetch_assoc();

// Get attendance
$stmt = $conn->prepare("SELECT s.first_name, s.last_name, a.status, a.scan_time 
    FROM students s 
    JOIN attendance a ON s.id = a.student_id 
    WHERE a.period_id = ? 
    ORDER BY s.last_name, s.first_name");
$stmt->bind_param("i", $period_id);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
$present = 0;
$absent = 0;
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
    if ($row['status'] === 'present') $present++;
    else $absent++;
}

// Generate PDF
$pdf = new TCPDF();
$pdf->AddPage();
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Attendance Report', 0, 1, 'C');

$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 8, 'Class: ' . $period['class_name'], 0, 1);
$pdf->Cell(0, 8, 'Subject: ' . $period['subject_name'], 0, 1);
$pdf->Cell(0, 8, 'Teacher: ' . $period['first_name'] . ' ' . $period['last_name'], 0, 1);
$pdf->Cell(0, 8, 'Date: ' . date('Y-m-d H:i', strtotime($period['start_time'])), 0, 1);
$pdf->Cell(0, 8, 'Present: ' . $present . ' | Absent: ' . $absent, 0, 1);
$pdf->Ln(5);

// Table
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(80, 8, 'Student Name', 1);
$pdf->Cell(50, 8, 'Status', 1);
$pdf->Cell(60, 8, 'Scan Time', 1);
$pdf->Ln();

$pdf->SetFont('helvetica', '', 10);
foreach ($students as $s) {
    $pdf->Cell(80, 8, $s['first_name'] . ' ' . $s['last_name'], 1);
    $pdf->Cell(50, 8, ucfirst($s['status']), 1);
    $pdf->Cell(60, 8, $s['scan_time'] ? date('H:i:s', strtotime($s['scan_time'])) : '-', 1);
    $pdf->Ln();
}

// Save PDF
$filename = strtolower($period['class_name']) . '_' . strtolower($period['subject_name']) . '_attendance.pdf';
$filepath = '../uploads/reports/' . $filename;

if (!is_dir('../uploads/reports')) {
    mkdir('../uploads/reports', 0755, true);
}

$pdf->Output($filepath, 'F');

echo json_encode(['success' => true, 'pdf_url' => 'uploads/reports/' . $filename]);
?>
