<?php
require_once '../config/database.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$school_id = $_SESSION['school_id'] ?? null;

switch ($method) {
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (isset($data['action'])) {
            switch ($data['action']) {
                case 'send_message':
                    $recipient_type = $data['recipient_type'];
                    $subject = $data['subject'];
                    $message = $data['message'];
                    
                    $stmt = $conn->prepare("INSERT INTO messages (sender_id, recipient_type, school_id, subject, message) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("isiss", $user_id, $recipient_type, $school_id, $subject, $message);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Message sent successfully']);
                    } else {
                        echo json_encode(['error' => 'Failed to send message']);
                    }
                    break;
                    
                case 'reply_message':
                    $message_id = $data['message_id'];
                    $reply = $data['reply'];
                    
                    $stmt = $conn->prepare("UPDATE messages SET reply_message = ?, replied_at = NOW(), status = 'replied' WHERE id = ?");
                    $stmt->bind_param("si", $reply, $message_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true, 'message' => 'Reply sent successfully']);
                    } else {
                        echo json_encode(['error' => 'Failed to send reply']);
                    }
                    break;
            }
        }
        break;
        
    case 'GET':
        if (isset($_GET['action'])) {
            switch ($_GET['action']) {
                case 'get_messages':
                    if ($user_role === 'super_admin') {
                        $stmt = $conn->prepare("
                            SELECT m.*, u.first_name, u.last_name, u.email, s.name as school_name, s.motto, s.phone, s.email as school_email 
                            FROM messages m 
                            JOIN users u ON m.sender_id = u.id 
                            LEFT JOIN schools s ON m.school_id = s.id 
                            WHERE m.recipient_type = 'super_admin' 
                            ORDER BY m.created_at DESC
                        ");
                    } else {
                        $stmt = $conn->prepare("
                            SELECT m.*, u.first_name, u.last_name, u.email 
                            FROM messages m 
                            JOIN users u ON m.sender_id = u.id 
                            WHERE m.recipient_type = 'admin' AND m.school_id = ? 
                            ORDER BY m.created_at DESC
                        ");
                        $stmt->bind_param("i", $school_id);
                    }
                    
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $messages = $result->fetch_all(MYSQLI_ASSOC);
                    
                    echo json_encode($messages);
                    break;
                    
                case 'mark_read':
                    $message_id = $_GET['message_id'];
                    
                    $stmt = $conn->prepare("UPDATE messages SET status = 'read' WHERE id = ?");
                    $stmt->bind_param("i", $message_id);
                    
                    if ($stmt->execute()) {
                        echo json_encode(['success' => true]);
                    } else {
                        echo json_encode(['error' => 'Failed to mark as read']);
                    }
                    break;
            }
        }
        break;
}
?>