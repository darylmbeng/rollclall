<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$query = $_GET['q'] ?? '';
if (strlen($query) < 2) {
    echo json_encode(['success' => false, 'message' => 'Query too short']);
    exit;
}

$searchTerm = "%$query%";
$results = ['students' => [], 'teachers' => [], 'classes' => []];

// Search students
$stmt = $conn->prepare("SELECT s.id, s.first_name, s.last_name, c.name as class_name 
                        FROM students s 
                        JOIN classes c ON s.class_id = c.id 
                        WHERE s.first_name LIKE ? OR s.last_name LIKE ? OR s.registration_number LIKE ? 
                        LIMIT 10");
$stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $results['students'][] = $row;
}
$stmt->close();

// Search teachers (admin only)
if ($_SESSION['role'] === 'admin') {
    $stmt = $conn->prepare("SELECT id, first_name, last_name, email 
                            FROM users 
                            WHERE role = 'teacher' AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?) 
                            LIMIT 10");
    $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $results['teachers'][] = $row;
    }
    $stmt->close();
    
    // Search classes
    $stmt = $conn->prepare("SELECT id, name, level FROM classes WHERE name LIKE ? OR level LIKE ? LIMIT 10");
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $results['classes'][] = $row;
    }
    $stmt->close();
}

echo json_encode(['success' => true, 'results' => $results]);
$conn->close();
?>
