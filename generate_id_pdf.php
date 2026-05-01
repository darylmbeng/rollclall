<?php
session_start();
require_once 'config/database.php';
require_once 'vendor/autoload.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['student_id'])) {
    die('Unauthorized access.');
}

$student_id = (int)$_GET['student_id'];
$user_id = $_SESSION['user_id'];

// Get school and student data
$stmt = $conn->prepare("SELECT s.*, c.name as class_name, sch.name as school_name, sch.motto, sch.logo_path as school_logo, sch.region, sch.location 
                        FROM students s 
                        JOIN classes c ON s.class_id = c.id 
                        JOIN schools sch ON s.school_id = sch.id 
                        WHERE s.id = ? AND s.school_id = (SELECT school_id FROM users WHERE id = ?)");
$stmt->bind_param('ii', $student_id, $user_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die('Student not found or access denied.');
}

// Clear any output buffer to prevent TCPDF headers error
if (ob_get_length()) ob_end_clean();

// Generate PDF in Portrait
$pdf = new TCPDF('P', 'mm', array(54, 85.6), true, 'UTF-8', false);
$pdf->SetCreator('RollCall');
$pdf->SetAuthor('RollCall System');
$pdf->SetTitle('Student ID Card - ' . $data['first_name']);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(0, 0, 0);
$pdf->SetAutoPageBreak(false, 0);
$pdf->AddPage();

// Border Frame
$pdf->SetLineStyle(array('width' => 0.5, 'cap' => 'butt', 'join' => 'miter', 'dash' => 0, 'color' => array(26, 86, 219)));
$pdf->Rect(0.25, 0.25, 53.5, 85.1);

// Wavy Header Background (Simulated)
$pdf->Rect(0, 0, 54, 25, 'F', array(), array(224, 242, 254));

// School Logo
if ($data['school_logo'] && file_exists($data['school_logo'])) {
    $pdf->Image($data['school_logo'], 3, 3, 8, 8);
}

// School Details
$pdf->SetTextColor(30, 58, 138);
$pdf->SetFont('helvetica', 'B', 7);
$pdf->SetXY(0, 3);
$pdf->Cell(54, 0, strtoupper($data['school_name']), 0, 1, 'C');

$pdf->SetTextColor(14, 165, 233);
$pdf->SetFont('helvetica', 'I', 4);
$pdf->SetXY(0, 6.5);
$pdf->Cell(54, 0, '"' . ($data['motto'] ?? 'Knowledge & Excellence') . '"', 0, 1, 'C');

$pdf->SetTextColor(100, 116, 139);
$pdf->SetFont('helvetica', 'B', 3.5);
$pdf->SetXY(0, 9);
$pdf->Cell(54, 0, strtoupper($data['region'] . ' REGION - CAMEROON'), 0, 1, 'C');

// Session Banner
$pdf->SetFillColor(30, 58, 138);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 5);
$pdf->Rect(0, 12, 54, 4, 'F');
$pdf->SetXY(0, 12.5);
$pdf->Cell(54, 0, 'Session - 2026 - 2027', 0, 1, 'C');

// QR and Photo Row
$qr_data = "https://portal.rollcall.cm/verify.php?id=" . $data['registration_number'];
$style = array('border' => 0, 'vpadding' => 'auto', 'hpadding' => 'auto', 'fgcolor' => array(0, 0, 0), 'bgcolor' => array(255, 255, 255));
$pdf->write2DBarcode($qr_data, 'QRCODE,L', 5, 20, 18, 18, $style, 'N');

if ($data['photo_path'] && file_exists($data['photo_path'])) {
    $pdf->Image($data['photo_path'], 30, 20, 18, 22, '', '', '', true, 300, '', false, false, 1, false, false, false);
} else {
    $pdf->Rect(30, 20, 18, 22, 'F', array(), array(241, 245, 249));
}

// Student Name
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', 'B', 7);
$pdf->SetXY(0, 44);
$fullName = trim($data['first_name'] . ' ' . ($data['middle_name'] ?? '') . ' ' . $data['last_name']);
$pdf->Cell(54, 0, strtoupper($fullName), 0, 1, 'C');

// Details Grid
$pdf->SetTextColor(30, 58, 138);
$pdf->SetFont('helvetica', 'B', 4.2);

$pdf->SetXY(5, 52); $pdf->Cell(18, 0, 'NAME / NOM:', 0, 0);
$pdf->SetTextColor(51, 65, 85); $pdf->Cell(30, 0, strtoupper($fullName), 0, 1);

$pdf->SetTextColor(30, 58, 138);
$pdf->SetXY(5, 55); $pdf->Cell(18, 0, 'CLASS / CLASSE:', 0, 0);
$pdf->SetTextColor(51, 65, 85); $pdf->Cell(30, 0, $data['class_name'], 0, 1);

$pdf->SetTextColor(30, 58, 138);
$pdf->SetXY(5, 58); $pdf->Cell(18, 0, 'MATRICULE / ID:', 0, 0);
$pdf->SetTextColor(30, 58, 138); $pdf->SetFont('courier', 'B', 5.5);
$pdf->Cell(30, 0, $data['registration_number'], 0, 1);

$pdf->SetFont('helvetica', 'B', 3.8);
$pdf->SetTextColor(30, 58, 138);
$pdf->SetXY(5, 62); $pdf->Cell(18, 0, 'D.O.B / NÉ(E) LE:', 0, 0);
$pdf->SetTextColor(51, 65, 85); $pdf->Cell(10, 0, date('d/m/Y', strtotime($data['date_of_birth'])), 0, 0);
$pdf->SetTextColor(30, 58, 138); $pdf->Cell(12, 0, 'SEXE / GENDER:', 0, 0);
$pdf->SetTextColor(51, 65, 85); $pdf->Cell(10, 0, strtoupper($data['gender'] ?? 'N/A'), 0, 1);

// Location Info
$pdf->SetFont('helvetica', 'B', 3.5);
$pdf->SetTextColor(100, 116, 139);
$pdf->SetXY(0, 72);
$pdf->Cell(54, 0, 'LOCATION: ' . strtoupper($data['location']), 0, 1, 'C');

// Footer logos strip
$pdf->Line(5, 78, 49, 78);
$pdf->SetFont('helvetica', 'B', 3.5);
$pdf->SetXY(0, 80);
$pdf->Cell(54, 0, 'AUTHORIZED INSTITUTIONAL DOCUMENT', 0, 1, 'C');

$pdf->Output('Student_ID_' . $data['registration_number'] . '.pdf', 'I');
