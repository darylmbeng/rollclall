<?php
header('Content-Type: text/html');
session_start();

// Test the delete action directly
echo "<h2>Delete Test</h2>";
echo "<p>Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "</p>";
echo "<p>Session user.id: " . ($_SESSION['user']['id'] ?? 'NOT SET') . "</p>";
echo "<p>Session role: " . ($_SESSION['role'] ?? 'NOT SET') . "</p>";
echo "<p>Session user.role: " . ($_SESSION['user']['role'] ?? 'NOT SET') . "</p>";
echo "<hr>";

// Show all session keys
echo "<h3>All Session Keys:</h3><pre>";
print_r($_SESSION);
echo "</pre>";

echo "<hr><h3>POST Test (submit to delete)</h3>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<p>POST data received:</p><pre>";
    print_r($_POST);
    echo "</pre>";
    echo "<p>request_id value: " . ($_POST['request_id'] ?? 'NOT FOUND') . "</p>";
    echo "<p>intval: " . intval($_POST['request_id'] ?? 0) . "</p>";
}

// Show the pending requests
require_once 'config/database.php';
$result = $conn->query("SELECT id, school_name, email FROM pending_school_admin_requests LIMIT 10");
echo "<h3>Pending Requests in DB:</h3>";
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        echo "<p>ID: <strong>{$id}</strong> | School: {$row['school_name']} | Email: {$row['email']}</p>";
        echo "<form method='POST'>
            <input type='hidden' name='request_id' value='{$id}'>
            <button type='submit'>Test POST with ID={$id}</button>
        </form><br>";
    }
} else {
    echo "<p>No pending requests found. Error: " . $conn->error . "</p>";
}
?>
