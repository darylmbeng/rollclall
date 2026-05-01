<?php
/**
 * Simple Contact Form Email Handler
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get form data
$institution = trim($_POST['institution_name'] ?? '');
$email = trim($_POST['email_address'] ?? '');
$message = trim($_POST['message'] ?? '');

// Validate
if (empty($institution) || empty($email) || strlen($message) < 10) {
    $errors = [];
    if (empty($institution)) $errors[] = 'Institution required';
    if (empty($email)) $errors[] = 'Email required';
    if (strlen($message) < 10) $errors[] = 'Message too short';
    
    http_response_code(400);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

// Prepare email
$recipient = 'dascorey2@gmail.com';
$subject = 'Contact Form: ' . htmlspecialchars($institution);

$body = "
<html>
<body style='font-family: Arial, sans-serif;'>
    <h2>New Contact Form Submission</h2>
    <p><strong>Institution:</strong> " . htmlspecialchars($institution) . "</p>
    <p><strong>From:</strong> " . htmlspecialchars($email) . "</p>
    <p><strong>Message:</strong></p>
    <p>" . nl2br(htmlspecialchars($message)) . "</p>
    <hr>
    <small>Submitted: " . date('Y-m-d H:i:s') . "</small>
</body>
</html>
";

// Headers
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/html; charset=UTF-8\r\n";
$headers .= "From: " . $email . "\r\n";
$headers .= "Reply-To: " . $email . "\r\n";

// Send email
$result = @mail($recipient, $subject, $body, $headers);

// Return response
if ($result) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Email sent successfully!'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to send email. Please try again.'
    ]);
}

exit;

