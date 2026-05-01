<?php
header('Content-Type: application/json');
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user']['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized faculty access.']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$first   = $_POST['first_name'] ?? '';
$last    = $_POST['last_name'] ?? '';
$email   = $_POST['email'] ?? '';

if (!$first || !$last || !$email) {
    echo json_encode(['success' => false, 'message' => 'Institutional identity fields are mandatory.']);
    exit;
}

$photo_path = null;
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    $dir  = '../assets/profiles/';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $ext  = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
    $name = 'teacher_' . $user_id . '_' . time() . '.' . $ext;
    $dest = $dir . $name;
    
    if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
        $photo_path = 'assets/profiles/' . $name;
    }
}

if ($photo_path) {
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, photo_path = ? WHERE id = ?");
    $stmt->bind_param('ssssi', $first, $last, $email, $photo_path, $user_id);
} else {
    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?");
    $stmt->bind_param('sssi', $first, $last, $email, $user_id);
}

if ($stmt->execute()) {
    // Sync session
    $_SESSION['user']['first_name'] = $first;
    $_SESSION['user']['last_name']  = $last;
    $_SESSION['user']['email']      = $email;
    if ($photo_path) $_SESSION['user']['photo_path'] = $photo_path;
    
    echo json_encode(['success' => true, 'message' => 'Faculty identity updated successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error sync with administrative database.']);
}
