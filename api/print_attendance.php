<?php
session_start();
require_once '../config/database.php';
require_once '../vendor/autoload.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    die('Unauthorized Access.');
}

$pid = (int)($_GET['period_id'] ?? 0);
if (!$pid) die('Invalid Session Identifier.');

// 1. Fetch Comprehensive Data (Session, Class, Subject, Teacher, School)
$qry = $conn->query("SELECT p.*, c.name as class_name, s.name as subject_name, s.code as subject_code, 
                    u.first_name as t_fname, u.last_name as t_lname, u.photo_path as t_photo, u.registration_number as t_reg,
                    sch.name as school_name, sch.motto, sch.logo_path as school_logo, sch.region, sch.location
                    FROM periods p 
                    JOIN classes c ON p.class_id = c.id 
                    JOIN subjects s ON p.subject_id = s.id 
                    JOIN users u ON p.teacher_id = u.id
                    JOIN schools sch ON c.school_id = sch.id 
                    WHERE p.id = $pid AND p.teacher_id = " . (int)$_SESSION['user_id']);
$data = $qry->fetch_assoc();

if (!$data) die('Institutional Session Record Not Found or Access Denied.');

// 2. Setup TCPDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('RollCall — Institutional Attendance');
$pdf->SetAuthor($data['t_fname'] . ' ' . $data['t_lname']);
$pdf->SetTitle('Attendance Report — ' . $data['subject_name']);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(15, 15, 15);
$pdf->AddPage();

// ── 3. SCHOOL BRANDING (HEADER) ─────────────────────────────
if ($data['school_logo'] && file_exists('../' . $data['school_logo'])) {
    $pdf->Image('../' . $data['school_logo'], 15, 15, 22);
}

$pdf->SetFont('helvetica', 'B', 18);
$pdf->SetTextColor(30, 58, 138); // RollCall Blue
$pdf->Cell(0, 8, strtoupper($data['school_name']), 0, 1, 'C');

$pdf->SetFont('helvetica', 'I', 11);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(0, 6, '"' . ($data['motto'] ?? 'Excellence through Discipline') . '"', 0, 1, 'C');

$pdf->SetFont('helvetica', '', 9);
$pdf->Cell(0, 5, strtoupper($data['region'] . ' · ' . $data['location']), 0, 1, 'C');

$pdf->Ln(4);
$pdf->SetDrawColor(30, 58, 138);
$pdf->SetLineWidth(0.8);
$pdf->Line(15, 42, 195, 42);
$pdf->Ln(10);

// ── 4. TEACHER PROFILE & SESSION DETAILS ─────────────────────
// Create a box for the teacher
$pdf->SetXY(15, 48);
$pdf->SetFillColor(248, 250, 252);
$pdf->Rect(15, 48, 180, 45, 'F'); // Box for profile

// Teacher Photo
$hasPhoto = false;
if ($data['t_photo'] && file_exists('../' . $data['t_photo'])) {
    $pdf->Image('../' . $data['t_photo'], 20, 53, 35, 35, '', '', '', true, 300, '', false, false, 1, false, false, false);
    $hasPhoto = true;
} else {
    // Placeholder for photo
    $pdf->SetFillColor(226, 232, 240);
    $pdf->Rect(20, 53, 35, 35, 'F');
    $pdf->SetXY(20, 65);
    $pdf->SetFont('helvetica', 'B', 20);
    $pdf->SetTextColor(148, 163, 184);
    $pdf->Cell(35, 10, strtoupper(substr($data['t_fname'],0,1)), 0, 0, 'C');
}

// Teacher details text
$pdf->SetXY(60, 53);
$pdf->SetTextColor(15, 23, 42);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 7, htmlspecialchars($data['t_fname'] . ' ' . $data['t_lname']), 0, 1);

$pdf->SetX(60);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->SetTextColor(37, 99, 235);
$pdf->Cell(0, 5, 'AUTHORIZED INSTRUCTOR', 0, 1);

$pdf->SetX(60);
$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor(71, 85, 105);
$pdf->Cell(0, 5, 'Staff ID: ' . ($data['t_reg'] ?? 'N/A'), 0, 1);

$pdf->SetX(60);
$pdf->Ln(3);
$pdf->SetX(60);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(30, 6, 'Subject:', 0, 0);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, $data['subject_name'] . ' (' . $data['subject_code'] . ')', 0, 1);

$pdf->SetX(60);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(30, 6, 'Classroom:', 0, 0);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, $data['class_name'], 0, 1);

$pdf->SetX(60);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(30, 6, 'Session Time:', 0, 0);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, date('d M Y', strtotime($data['date'])) . ' | ' . $data['start_time'] . ' - ' . ($data['end_time'] ?? '--:--'), 0, 1);

$pdf->Ln(15);

// ── 5. ATTENDANCE STATISTICS ────────────────────────────────
$present_qry = $conn->query("SELECT COUNT(*) FROM attendance WHERE period_id = $pid AND status = 'present'");
$present_count = $present_qry->fetch_row()[0];

$total_qry = $conn->query("SELECT COUNT(*) FROM students WHERE class_id = " . (int)$data['class_id']);
$total_students = $total_qry->fetch_row()[0];
$absent_count = $total_students - $present_count;
$attendance_rate = $total_students > 0 ? round(($present_count / $total_students) * 100, 1) : 0;

$pdf->SetFont('helvetica', 'B', 11);
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(0, 10, 'SUMMARY STATISTICS', 0, 1);

$pdf->SetFillColor(241, 245, 249);
$pdf->Cell(45, 12, ' TOTAL ROSTER', 1, 0, 'C', true);
$pdf->Cell(45, 12, ' PRESENT (SCANNED)', 1, 0, 'C', true);
$pdf->Cell(45, 12, ' ABSENT (REMAINING)', 1, 0, 'C', true);
$pdf->Cell(45, 12, ' ATTENDANCE RATE', 1, 1, 'C', true);

$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(45, 15, $total_students, 1, 0, 'C');
$pdf->SetTextColor(16, 185, 129); // Success color
$pdf->Cell(45, 15, $present_count, 1, 0, 'C');
$pdf->SetTextColor(239, 68, 68); // Danger color
$pdf->Cell(45, 15, $absent_count, 1, 0, 'C');
$pdf->SetTextColor(15, 23, 42);
$pdf->Cell(45, 15, $attendance_rate . '%', 1, 1, 'C');

$pdf->Ln(10);

// ── 6. COMPREHENSIVE STUDENT LIST (PRESENT & ABSENT) ────────
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 10, 'DETAILED ATTENDANCE REGISTER', 0, 1);

$pdf->SetFillColor(30, 58, 138);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(15, 10, '#', 1, 0, 'C', true);
$pdf->Cell(100, 10, ' STUDENT NAME', 1, 0, 'L', true);
$pdf->Cell(40, 10, ' REG. NUMBER', 1, 0, 'C', true);
$pdf->Cell(25, 10, ' STATUS', 1, 1, 'C', true);

// Fetch all students for this class with their attendance status
$students_qry = $conn->query("
    SELECT s.first_name, s.last_name, s.registration_number,
           COALESCE(a.status, 'absent') as status
    FROM students s
    LEFT JOIN attendance a ON s.id = a.student_id AND a.period_id = $pid
    WHERE s.class_id = " . (int)$data['class_id'] . "
    ORDER BY s.id ASC
");

$pdf->SetTextColor(15, 23, 42);
$pdf->SetFont('helvetica', '', 10);
$i = 1;
while($row = $students_qry->fetch_assoc()) {
    $pdf->SetFillColor(($i % 2 === 0) ? 248 : 255); // Alternating rows
    $pdf->Cell(15, 9, $i, 1, 0, 'C', true);
    $pdf->Cell(100, 9, ' ' . strtoupper($row['last_name']) . ' ' . $row['first_name'], 1, 0, 'L', true);
    $pdf->Cell(40, 9, $row['registration_number'], 1, 0, 'C', true);
    
    if ($row['status'] === 'present') {
        $pdf->SetTextColor(16, 185, 129);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(25, 9, 'PRESENT', 1, 1, 'C', true);
    } else {
        $pdf->SetTextColor(239, 68, 68);
        $pdf->SetFont('helvetica', 'B', 9);
        $pdf->Cell(25, 9, 'ABSENT', 1, 1, 'C', true);
    }
    $pdf->SetTextColor(15, 23, 42);
    $pdf->SetFont('helvetica', '', 10);
    $i++;
}

// ── 7. OFFICIAL SIGNATURES ───────────────────────────────────
$pdf->Ln(25);
if ($pdf->GetY() > 250) $pdf->AddPage(); // Prevent signature cut-off

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 8, '____________________________', 0, 0, 'C');
$pdf->Cell(90, 8, '____________________________', 0, 1, 'C');
$pdf->Cell(90, 5, 'Instructor Signature (Faculty)', 0, 0, 'C');
$pdf->Cell(90, 5, 'Regional Office Stamp & Date', 0, 1, 'C');

$pdf->SetY(-20);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(148, 163, 184);
$pdf->Cell(0, 10, 'Generated via RollCall Governance System on ' . date('d M Y H:i:s') . ' | Page ' . $pdf->getAliasNumPage() . '/' . $pdf->getAliasNbPages(), 0, 0, 'C');

// Output (In-browser download)
$pdf->Output('ROLLCALL_REPORT_' . $pid . '.pdf', 'I');