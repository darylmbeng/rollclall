<?php
header('Content-Type: application/json');
require_once '../config/database.php';

// Whitelist of allowed emails for super admin registration
$allowed_super_admin_emails = ['dascorey2@gmail.com'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');

    // Validate inputs
    if (empty($email) || empty($password) || empty($firstName) || empty($lastName)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit;
    }

    // Check if email is in whitelist
    if (!in_array($email, $allowed_super_admin_emails)) {
        echo json_encode(['success' => false, 'message' => 'You are not authorized to create a super admin account. Only the platform owner can register as a super admin.']);
        exit;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
        exit;
    }

    // Validate password length
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        exit;
    }

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        exit;
    }
    $stmt->close();

    // Hash the password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $role = 'super_admin';
    $status = 'active';

    // Start transaction
    $conn->begin_transaction();

    try {
        // Insert new super admin user
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $firstName, $lastName, $email, $passwordHash, $role, $status);

        if (!$stmt->execute()) {
            throw new Exception('Failed to create super admin account');
        }

        $userId = $conn->insert_id;
        $stmt->close();

        // Commit transaction
        $conn->commit();

        // Get the created user data
        $stmt = $conn->prepare("SELECT id, first_name, last_name, email, role FROM users WHERE id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        echo json_encode([
            'success' => true,
            'message' => 'Super Admin account created successfully! You can now login.',
            'user' => $user
        ]);

    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
