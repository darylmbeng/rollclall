<?php
require_once 'vendor/autoload.php';
require_once 'config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

echo "SMTP Host: " . ($_ENV['SMTP_HOST'] ?? 'not set') . "\n";
echo "SMTP User: " . ($_ENV['SMTP_USER'] ?? 'not set') . "\n";
echo "SMTP Port: " . ($_ENV['SMTP_PORT'] ?? 'not set') . "\n";

$mail = new PHPMailer(true);

try {
    // Enable verbose debug output
    $mail->SMTPDebug = SMTP::DEBUG_SERVER; 
    
    $mail->isSMTP();
    $mail->Host       = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = $_ENV['SMTP_USER'] ?? '';
    $mail->Password   = $_ENV['SMTP_PASS'] ?? '';
    // Use STARTTLS for port 587
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int)($_ENV['SMTP_PORT'] ?? 587);

    // Some systems prefer SMTPS on 465 instead of STARTTLS on 587. We'll test with the .env first.

    $mail->setFrom($_ENV['SMTP_FROM'] ?? $_ENV['SMTP_USER'] ?? 'noreply@rollcall.cm', 'RollCall Verification');
    $mail->addAddress($_ENV['SMTP_USER']); // send to self

    $mail->isHTML(true);
    $mail->Subject = 'Test Email Integration';
    $mail->Body    = 'This is a test email sent from the diagnostic script.';

    echo "Attempting to send email...\n";
    $mail->send();
    echo "Message has been sent successfully!\n";
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}\n";
}
?>
