<?php
header('Content-Type: application/json');
require_once '../config/database.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields']);
        exit;
    }

    try {
        // Prepare statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, first_name, last_name, email, password_hash, role, photo_path, school_id, status FROM users WHERE email = ?");
        
        if (!$stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        
        $stmt->bind_param("s", $email);
        
        if (!$stmt->execute()) {
            throw new Exception('Query execution error: ' . $stmt->error);
        }
        
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Check if user is rejected
            if (isset($user['status']) && $user['status'] === 'rejected') {
                echo json_encode(['success' => false, 'message' => 'Sorry your account was not approved by our system']);
                $stmt->close();
                exit;
            }
            
            // Check if user is pending (only for non-super_admin)
            if (isset($user['status']) && $user['status'] === 'pending' && $user['role'] !== 'super_admin') {
                echo json_encode(['success' => false, 'message' => 'Your account is pending approval. Please wait for the Super Admin to approve your registration.']);
                $stmt->close();
                exit;
            }
            
            if (password_verify($password, $user['password_hash'])) {
                // Remove password from response
                unset($user['password_hash']);
                
                // Store in session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['school_id'] = $user['school_id'];
                $_SESSION['user'] = $user;
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => $user
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
            }
        } else {
            // Check pending teacher requests
            $stmt = $conn->prepare("SELECT id, status FROM pending_teacher_requests WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $pendingResult = $stmt->get_result();
            
            if ($pendingResult->num_rows > 0) {
                $pendingUser = $pendingResult->fetch_assoc();
                if ($pendingUser['status'] === 'pending') {
                    echo json_encode(['success' => false, 'message' => 'Your teacher account is pending approval. Please wait for the school administrator to approve your registration.']);
                } elseif ($pendingUser['status'] === 'rejected') {
                    echo json_encode(['success' => false, 'message' => 'Your teacher account was rejected. Please contact the school administrator.']);
                }
                $stmt->close();
                exit;
            }
            $stmt->close();
            
            // Check pending admin requests
            $stmt = $conn->prepare("SELECT id FROM pending_school_admin_requests WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $adminPendingResult = $stmt->get_result();
            
            if ($adminPendingResult->num_rows > 0) {
                echo json_encode(['success' => false, 'message' => 'Your school admin account is pending approval. Please wait for the Super Admin to approve your registration.']);
                $stmt->close();
                exit;
            }
            $stmt->close();
            
            echo json_encode(['success' => false, 'message' => 'Account not found please create one first']);
        }

        $stmt->close();
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Login error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
