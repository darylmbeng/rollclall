<?php
require_once 'config/database.php';
$result = $conn->query("SELECT id, first_name, email, role FROM users");
while($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']} | Name: {$row['first_name']} | Email: {$row['email']} | Role: {$row['role']}\n";
}
?>
