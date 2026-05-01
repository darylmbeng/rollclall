<?php
// generate_staff_id_pdf.php - High-Fidelity Faculty ID Generator
session_start();
require_once 'config/database.php';
require_once 'vendor/autoload.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['user_id'])) {
    die('Unauthorized access.');
}

$target_user_id = (int)$_GET['user_id'];
$admin_id = $_SESSION['user_id'];

// Get school and faculty data
$stmt = $conn->prepare("SELECT u.*, sch.name as school_name, sch.motto, sch.logo_path as school_logo, sch.region, sch.location 
                        FROM users u 
                        JOIN schools sch ON u.school_id = sch.id 
                        WHERE u.id = ? AND u.school_id = (SELECT school_id FROM users WHERE id = ?)");
$stmt->bind_param('ii', $target_user_id, $admin_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die('Faculty record not found or access denied.');
}

// Get comprehensive academic assignments for the ID card display
$assets_res = $conn->query("SELECT c.name as class_name, s.name as subject_name 
                            FROM class_subjects cs 
                            JOIN classes c ON cs.class_id = c.id 
                            JOIN subjects s ON cs.subject_id = s.id 
                            WHERE cs.teacher_id = $target_user_id");
$assignments = [];
while($a = $assets_res->fetch_assoc()) {
    $assignments[] = $a['subject_name'] . ' (' . $a['class_name'] . ')';
}
$assignment_text = empty($assignments) ? 'REGIONAL STAFF AGENT' : implode(', ', $assignments);
if(strlen($assignment_text) > 80) $assignment_text = substr($assignment_text, 0, 77) . '...';

// Primary Subject for Role Display
$primary_subject = !empty($assignments) ? explode(' (', $assignments[0])[0] : 'ACADEMIC';

// Clear any output buffer
if (ob_get_length()) ob_end_clean();

// Generate PDF in Portrait (Standard CR80 Size: 54mm x 85.6mm)
$pdf = new TCPDF('P', 'mm', array(54, 85.6), true, 'UTF-8', false);
$pdf->SetCreator('RollCall');
$pdf->SetAuthor('RollCall Institutional');
$pdf->SetTitle('Staff ID - ' . $data['first_name']);
$pdf->setPrintHeader(false); $pdf->setPrintFooter(false);
$pdf->SetMargins(0, 0, 0); $pdf->SetAutoPageBreak(false, 0);
$pdf->AddPage();

// ══ DESIGN: SKY BLUE INSTITUTIONAL THEME ══
$skyBlue = array(114, 164, 217);
$navyDark = array(15, 23, 42);
$white = array(255, 255, 255);

// Background
$pdf->SetFillColor(255, 255, 255);
$pdf->Rect(0, 0, 54, 85.6, 'F');

// Header Section (Branded Sky Blue)
$pdf->SetFillColor($skyBlue[0], $skyBlue[1], $skyBlue[2]);
$pdf->Rect(0, 0, 54, 24, 'F');

// School Logo (Square Frame on left as per image)
if ($data['school_logo'] && file_exists($data['school_logo'])) {
    $pdf->Image($data['school_logo'], 4, 4, 12, 12, '', '', '', true, 300, '', false, false, 0, false, false, false);
} else {
    $pdf->SetFillColor(255, 255, 255, 50); // Semi-transparent white
    $pdf->Rect(4, 4, 12, 12, 'F');
}

// School Identity Text (Right Aligned in Header)
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 7.5);
$pdf->SetXY(18, 5);
$pdf->MultiCell(34, 4, strtoupper($data['school_name']), 0, 'L');

$pdf->SetFont('helvetica', '', 4.5);
$pdf->SetXY(18, 14);
$school_info = strtoupper($data['location'] . ', ' . $data['region']);
$pdf->MultiCell(34, 3, $school_info . "\n" . 'ESTABLISHED REGIONAL FACULTY', 0, 'L');

// ══ IDENTITY CORE ══
// Photo (Left side of middle section)
if ($data['photo_path'] && file_exists($data['photo_path'])) {
    // Large Photo as per image
    $pdf->Image($data['photo_path'], 4, 28, 22, 28, '', '', '', true, 300, '', false, false, 1, false, false, false);
} else {
    $pdf->SetFillColor(241, 245, 249);
    $pdf->Rect(4, 28, 22, 28, 'F');
    $pdf->SetTextColor(148, 163, 184);
    $pdf->SetFont('helvetica', 'B', 4);
    $pdf->SetXY(4, 40);
    $pdf->Cell(22, 0, 'PHOTO', 0, 1, 'C');
}

// QR Code (Right side of photo)
$host = $_SERVER['HTTP_HOST'];
$qr_url = "http://$host/verify_staff.php?id=" . $data['registration_number'];
$qr_style = array('border' => 0, 'vpadding' => 0, 'hpadding' => 0, 'fgcolor' => $navyDark, 'bgcolor' => $white);
$pdf->write2DBarcode($qr_url, 'QRCODE,L', 30, 30, 20, 20, $qr_style, 'N');

// Name Section (Large & Bold as per image)
$pdf->SetXY(0, 58);
$pdf->SetTextColor($navyDark[0], $navyDark[1], $navyDark[2]);
$pdf->SetFont('helvetica', 'B', 10);
$fullName = $data['first_name'] . ' ' . strtoupper($data['last_name']);
$pdf->Cell(54, 8, $fullName, 'T', 1, 'C'); // T for specific separator line look

// Role & Identification
$pdf->SetFont('helvetica', 'I', 5.5);
$role_text = strtoupper($primary_subject . ' TEACHER');
$pdf->Cell(54, 4, $role_text, 0, 1, 'C');

$pdf->SetFont('helvetica', 'B', 5);
$pdf->SetTextColor(100, 116, 139);
$pdf->Cell(54, 3, 'ID NUMBER: ' . $data['registration_number'], 0, 1, 'C');

// Assignments (Multi-Class/Subject)
$pdf->SetFont('helvetica', '', 4.5);
$pdf->SetTextColor($navyDark[0], $navyDark[1], $navyDark[2]);
$pdf->SetXY(4, 74);
$pdf->MultiCell(46, 6, $assignment_text, 0, 'C');

// ══ FOOTER BANNER ══
$pdf->SetFillColor($skyBlue[0], $skyBlue[1], $skyBlue[2]);
$pdf->Rect(0, 79, 54, 6.6, 'F'); // Slightly larger for impact
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 9); // High-impact large font
$pdf->SetXY(0, 80.2);
$pdf->Cell(54, 0, 'T E A C H E R', 0, 1, 'C');

// Output PDF
$pdf->Output('Faculty_ID_' . $data['registration_number'] . '.pdf', 'I');

// Output PDF
$pdf->Output('Staff_ID_' . $data['registration_number'] . '.pdf', 'I');
