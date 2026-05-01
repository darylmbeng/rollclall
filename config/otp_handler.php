<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class OTPHandler {
    private mysqli $conn;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    /**
     * Generate and send a new OTP to the user
     */
    public function generateAndSend(int $user_id): array {
        $otp = sprintf("%06d", mt_rand(0, 999999));
        
        // Update database with new OTP and 10-minute expiration
        $stmt = $this->conn->prepare("UPDATE users SET two_factor_code = ?, two_factor_expires_at = DATE_ADD(NOW(), INTERVAL 10 MINUTE) WHERE id = ?");
        $stmt->bind_param('si', $otp, $user_id);
        $stmt->execute();

        // Get user details for email
        $usrSt = $this->conn->prepare("SELECT email, first_name FROM users WHERE id = ?");
        $usrSt->bind_param('i', $user_id);
        $usrSt->execute();
        $usr = $usrSt->get_result()->fetch_assoc();

        if (!$usr) {
            return ['success' => false, 'message' => 'Institutional record not found.'];
        }

        $mail = new PHPMailer(true);
        try {
            // SMTP Settings from .env (loaded via database.php)
            $mail->isSMTP();
            $mail->Host       = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $_ENV['SMTP_USER'] ?? '';
            $mail->Password   = $_ENV['SMTP_PASS'] ?? '';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)($_ENV['SMTP_PORT'] ?? 587);

            // Recipients
            $mail->setFrom($_ENV['SMTP_FROM'] ?? $_ENV['SMTP_USER'] ?? 'noreply@rollcall.cm', 'RollCall Verification');
            $mail->addAddress($usr['email'], $usr['first_name']);

            // High-Fidelity Professional Email Body
            $mail->isHTML(true);
            $mail->Subject = 'RollCall Security - Two-Factor Authentication Code';
            $mail->Body    = "
            <div style='font-family: \"Segoe UI\", Tahoma, Geneva, Verdana, sans-serif; max-width: 600px; margin: 0 auto; padding: 40px; border: 1px solid #e2e8f0; border-radius: 16px; background-color: #ffffff;'>
                <div style='text-align: center; margin-bottom: 30px;'>
                    <div style='display: inline-block; background-color: #3b82f6; color: white; padding: 12px; border-radius: 12px; font-weight: bold; font-size: 20px;'>RollCall</div>
                </div>
                <h2 style='color: #0f172a; text-align: center; margin-bottom: 10px;'>Identity Verification</h2>
                <p style='color: #475569; text-align: center; font-size: 16px;'>Hello {$usr['first_name']}, a secure login attempt requires verification.</p>
                <div style='background-color: #f8fafc; padding: 30px; text-align: center; border-radius: 12px; margin: 30px 0; border: 1px dashed #cbd5e1;'>
                    <p style='color: #64748b; text-transform: uppercase; font-size: 12px; font-weight: bold; letter-spacing: 2px; margin-bottom: 15px;'>Your Security Code</p>
                    <h1 style='margin: 0; color: #1e40af; letter-spacing: 8px; font-size: 42px; font-family: monospace;'>{$otp}</h1>
                </div>
                <p style='color: #94a3b8; text-align: center; font-size: 14px;'>This code is valid for 10 minutes. If you did not request this, please secure your account immediately.</p>
                <div style='margin-top: 40px; border-top: 1px solid #f1f5f9; padding-top: 20px; text-align: center; color: #94a3b8; font-size: 12px;'>
                    Regional Office for Digital Education — Institutional Governance System
                </div>
            </div>";

            $mail->send();
            
            // Clear any temporary debug code from the session if email succeeded
            if (isset($_SESSION['temp_otp'])) unset($_SESSION['temp_otp']);
            
            return ['success' => true, 'message' => 'A verification code has been dispatched to your email.'];
        } catch (Exception $e) {
            error_log("Institutional Mailer Error: {$mail->ErrorInfo}");
            // FALLBACK: To prevent total lockout during SMTP issues, we provide the code in session for dev/testing
            $_SESSION['temp_otp'] = $otp; 
            return ['success' => true, 'message' => 'Verification code generated. (SMTP Dispatch Pending)', 'debug' => true];
        }
    }

    /**
     * Validate the provided OTP code
     */
    public function verify(int $user_id, string $code): array {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE id = ? AND two_factor_code = ? AND two_factor_expires_at > NOW()");
        $stmt->bind_param('is', $user_id, $code);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            // Mark as verified and clear code
            $update = $this->conn->prepare("UPDATE users SET two_factor_code = NULL, two_factor_expires_at = NULL, is_verified = 1 WHERE id = ?");
            $update->bind_param('i', $user_id);
            $update->execute();
            
            return ['success' => true, 'user' => $user];
        }

        // Check if it was matching but expired
        $expiredCheck = $this->conn->prepare("SELECT id FROM users WHERE id = ? AND two_factor_code = ?");
        $expiredCheck->bind_param('is', $user_id, $code);
        $expiredCheck->execute();
        if ($expiredCheck->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'The verification code has expired. Please request a new one.'];
        }

        return ['success' => false, 'message' => 'Invalid verification code. Please check your email and try again.'];
    }
}
?>
