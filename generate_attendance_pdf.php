<?php
session_start();
require_once 'config/database.php';
require_once 'vendor/autoload.php';

if (!isset($_SESSION['user_id'])) {
    die('Unauthorized Access.');
}

$pid = (int)($_GET['period_id'] ?? 0);
if (!$pid) die('Invalid Session Identifier.');

// 1. Fetch Session Data
$qry = $conn->query("SELECT p.*, c.name as class_name, s.name as subject_name, s.code as subject_code, 
                    u.first_name as t_fname, u.last_name as t_lname,
                    sch.name as school_name, sch.motto, sch.logo_path as school_logo, sch.region, sch.location
                    FROM periods p 
                    JOIN classes c ON p.class_id = c.id 
                    JOIN subjects s ON p.subject_id = s.id 
                    JOIN users u ON p.teacher_id = u.id
                    JOIN schools sch ON c.school_id = sch.id 
                    WHERE p.id = $pid");
$data = $qry->fetch_assoc();

if (!$data) die('Institutional Session Record Not Found.');

// 2. Setup TCPDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('RollCall — Institutional Attendance');
$pdf->SetAuthor($data['t_fname'] . ' ' . $data['t_lname']);
$pdf->SetTitle('Attendance Report — ' . $data['subject_name']);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(15, 15, 15);
$pdf->AddPage();

// 3. High-Fidelity Header
if ($data['school_logo'] && file_exists($data['school_logo'])) {
    $pdf->Image($data['school_logo'], 15, 15, 20);
}
$pdf->SetFont('helvetica', 'B', 16);
$pdf->SetTextColor(30, 58, 138);
$pdf->Cell(0, 10, strtoupper($data['school_name']), 0, 1, 'C');
$pdf->SetFont('helvetica', 'I', 10);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(0, 5, '"' . ($data['motto'] ?? 'Knowledge & Excellence') . '"', 0, 1, 'C');
$pdf->Ln(5);
$pdf->SetDrawColor(30, 58, 138);
$pdf->Line(15, 40, 195, 40);
$pdf->Ln(10);

// 4. Report Overview Metadata
$pdf->SetFont('helvetica', 'B', 12);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 10, 'OFFICIAL SESSION ATTENDANCE REGISTER', 0, 1, 'L');
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(90, 7, 'CLASSROOM ASSET: ' . $data['class_name'], 0, 0);
$pdf->Cell(90, 7, 'DATE: ' . date('d M Y', strtotime($data['date'])), 0, 1, 'R');
$pdf->Cell(90, 7, 'SUBJECT: ' . $data['subject_name'] . ' (' . $data['subject_code'] . ')', 0, 0);
$pdf->Cell(90, 7, 'SESSION RANGE: ' . $data['start_time'] . ' — ' . $data['end_time'], 0, 1, 'R');
$pdf->Cell(90, 7, 'AUTHORIZED INSTRUCTOR: ' . $data['t_fname'] . ' ' . $data['t_lname'], 0, 1);
$pdf->Ln(10);

// 5. Present Roll List
$pdf->SetFillColor(241, 245, 249);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, ' PHYSICALLY PRESENT STUDENTS (VERIFIED BY QR SCANS)', 1, 1, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(15, 8, '#', 1, 0, 'C');
$pdf->Cell(100, 8, ' FULL STUDENT NAME', 1, 0, 'L');
$pdf->Cell(65, 8, ' REGISTRATION NUMBER', 1, 1, 'C');

$present_qry = $conn->query("SELECT s.first_name, s.middle_name, s.last_name, s.registration_number 
                           FROM attendance a 
                           JOIN students s ON a.student_id = s.id 
                           WHERE a.period_id = $pid AND a.status = 'present'
                           ORDER BY s.last_name ASC");
$i = 1;
while($row = $present_qry->fetch_assoc()) {
    $pdf->Cell(15, 8, $i++, 1, 0, 'C');
    $pdf->Cell(100, 8, ' ' . $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'], 1, 0, 'L');
    $pdf->Cell(65, 8, $row['registration_number'], 1, 1, 'C');
}
if ($i == 1) $pdf->Cell(180, 8, 'No students marked present.', 1, 1, 'C');

$pdf->Ln(10);

// 6. Absent Roll List
$pdf->SetFillColor(254, 242, 242);
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, ' RECORDED ABSENCES (NON-SCAN INACTIVE ENTITIES)', 1, 1, 'L', true);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(15, 8, '#', 1, 0, 'C');
$pdf->Cell(100, 8, ' FULL STUDENT NAME', 1, 0, 'L');
$pdf->Cell(65, 8, ' REGISTRATION NUMBER', 1, 1, 'C');

$absent_qry = $conn->query("SELECT s.first_name, s.middle_name, s.last_name, s.registration_number 
                          FROM attendance a 
                          JOIN students s ON a.student_id = s.id 
                          WHERE a.period_id = $pid AND a.status = 'absent'
                          ORDER BY s.last_name ASC");
$i = 1;
while($row = $absent_qry->fetch_assoc()) {
    $pdf->Cell(15, 8, $i++, 1, 0, 'C');
    $pdf->Cell(100, 8, ' ' . $row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name'], 1, 0, 'L');
    $pdf->Cell(65, 8, $row['registration_number'], 1, 1, 'C');
}
if ($i == 1) $pdf->Cell(180, 8, 'No absences recorded.', 1, 1, 'C');

// 7. Signature Footer
$pdf->Ln(20);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 10, '________________________', 0, 0, 'C');
$pdf->Cell(90, 10, '________________________', 0, 1, 'C');
$pdf->Cell(90, 5, 'Instructor Signature', 0, 0, 'C');
$pdf->Cell(90, 5, 'Regional Principal Approval', 0, 1, 'C');

// Output (Either download or save)
if (isset($_GET['save']) && $_GET['save'] === 'true') {
    if (!is_dir('uploads/reports')) mkdir('uploads/reports', 0777, true);
    $filename = 'Attendance_' . $pid . '_' . uniqid() . '.pdf';
    $path = 'uploads/reports/' . $filename;
    $pdf->Output(__DIR__ . '/' . $path, 'F');
    // Also notify admin
    $msg = "Teacher " . $current_user['first_name'] . " has submitted a high-fidelity attendance report for " . $data['class_name'] . " — " . $data['subject_name'] . ". Download <a href='$path'>here</a>.";
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) SELECT id, 'New Attendance Submission', ?, 'info' FROM users WHERE role = 'admin' AND school_id = ?");
    $stmt->bind_param('si', $msg, $current_user['school_id']);
    $stmt->execute();
    
    header('Location: teacher_dashboard.php?report_sent=true');
} else {
    $pdf->Output('ROLLCALL_ATTENDANCE_' . $pid . '.pdf', 'I');
}
