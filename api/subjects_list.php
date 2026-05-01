<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id'])) {
        // Get single subject by ID
        $id = $_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM subjects WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $subject = $result->fetch_assoc();
        
        if ($subject) {
            echo json_encode(['success' => true, 'subject' => $subject]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Subject not found']);
        }
        $stmt->close();
    } else {
        // Get all unique subjects
        $result = $conn->query("SELECT * FROM subjects ORDER BY name");
        $subjects = [];
        while ($row = $result->fetch_assoc()) {
            $subjects[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'subjects' => $subjects
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>
