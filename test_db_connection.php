<?php
header('Content-Type: application/json');

require_once 'config/database.php';

$response = [
    'database_connected' => false,
    'tables_exist' => [],
    'errors' => []
];

try {
    // Check if connection works
    if ($conn && !$conn->connect_error) {
        $response['database_connected'] = true;
        
        // Check for required tables
        $tables = ['users', 'schools', 'pending_school_admin_requests', 'pending_teacher_requests'];
        
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            $response['tables_exist'][$table] = ($result && $result->num_rows > 0);
        }
    } else {
        $response['errors'][] = 'Database connection failed: ' . ($conn->connect_error ?? 'Unknown error');
    }
} catch (Exception $e) {
    $response['errors'][] = $e->getMessage();
}

echo json_encode($response, JSON_PRETTY_PRINT);
$conn->close();
?>