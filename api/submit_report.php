<?php
header('Content-Type: application/json');
require_once '../config/database.php';

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Only teachers can submit reports
if ($user_role !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Only teachers can submit reports']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $period_id = isset($data['period_id']) ? (int)$data['period_id'] : 0;
    
    if ($period_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid period ID']);
        exit;
    }
    
    // Get period details
    $stmt = $conn->prepare("
        SELECT p.*, c.name as class_name, sub.name as subject_name
        FROM periods p
        JOIN classes c ON p.class_id = c.id
        JOIN subjects sub ON p.subject_id = sub.id
        WHERE p.id = ? AND p.teacher_id = ?
    ");
    $stmt->bind_param("ii", $period_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Period not found or access denied']);
        exit;
    }
    
    $period = $result->fetch_assoc();
    
    // Check if report already submitted
    $checkStmt = $conn->prepare("SELECT id FROM submitted_reports WHERE period_id = ?");
    $checkStmt->bind_param("i", $period_id);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Report already submitted for this period']);
        exit;
    }
    
    // Create reports directory if it doesn't exist
    $reportsDir = '../reports';
    if (!file_exists($reportsDir)) {
        mkdir($reportsDir, 0777, true);
    }
    
    // Generate PDF filename
    $pdfFilename = 'report_' . $period_id . '_' . time() . '.pdf';
    $pdfPath = $reportsDir . '/' . $pdfFilename;
    
    // Generate the PDF content using the print_attendance logic
    ob_start();
    include '../api/print_attendance.php';
    $htmlContent = ob_get_clean();
    
    // For simplicity, we'll store the HTML content that can be printed to PDF
    // In production, you'd use a library like TCPDF or DomPDF
    // Here we'll save as HTML that can be printed to PDF
    $htmlFilename = str_replace('.pdf', '.html', $pdfFilename);
    $htmlPath = $reportsDir . '/' . $htmlFilename;
    
    // Save HTML content
    file_put_contents($htmlPath, $htmlContent);
    
    // Insert into database
    $insertStmt = $conn->prepare("
        INSERT INTO submitted_reports (period_id, teacher_id, class_id, subject_id, pdf_path)
        VALUES (?, ?, ?, ?, ?)
    ");
    $insertStmt->bind_param("iiiss", $period_id, $user_id, $period['class_id'], $period['subject_id'], $htmlFilename);
    
    if ($insertStmt->execute()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Report submitted successfully',
            'report_id' => $insertStmt->insert_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit report']);
    }
    
    $insertStmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
