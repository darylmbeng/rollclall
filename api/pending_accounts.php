<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'super_admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$stmt = $conn->prepare("
    SELECT u.id, u.first_name, u.last_name, u.email, u.role, u.created_at, u.status,
           s.name as school_name, s.education_type, s.region, s.logo_path
    FROM users u
    LEFT JOIN schools s ON u.school_id = s.id
    WHERE u.status = 'pending' AND u.role != 'super_admin'
    ORDER BY u.created_at DESC
");

$stmt->execute();
$result = $stmt->get_result();
$accounts = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode(['success' => true, 'accounts' => $accounts]);
