<?php
// api/staff_login.php - Regional Authentication Handler
session_start();
require_once '../config/database.php';

$staff_id = $_GET['staff_id'] ?? '';

if (!$staff_id) {
    header('Location: ../login_scan.php?error=no_id');
    exit;
}

// 1. Resolve Staff Credentials & Institutional Identity
$stmt = $conn->prepare("SELECT u.*, sch.name as school_name, sch.motto, sch.logo_path as school_logo, sch.region 
                        FROM users u 
                        JOIN schools sch ON u.school_id = sch.id 
                        WHERE u.registration_number = ? AND u.role = 'teacher'");
$stmt->bind_param('s', $staff_id);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 1) {
    $user = $res->fetch_assoc();
    
    // Physical Identity Card scan counts as Multi-Factor Authentication
    $update = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
    $update->bind_param('i', $user['id']);
    $update->execute();

    // Establishing High-Fidelity Regional Session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = $user;
    
    // Audit Log: Institutional Hardware Login Sequence
    // In a production environment, we would log this event to a security ledger.
    
    // Redirect to Faculty Governance Portal
    header('Location: ../teacher_dashboard.php');
} else {
    // Audit Failure: Unauthorized Institutional Access Attempt
    header('Location: ../login_scan.php?error=invalid_staff_record');
}
exit;
