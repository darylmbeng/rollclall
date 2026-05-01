<?php
require_once 'config/database.php';
$email = 'admin@school.com'; // Adjust if you know a better one, or just check all admins
$result = $conn->query("SELECT id, email, two_factor_code, two_factor_expires_at FROM users WHERE role = 'admin' LIMIT 5");
while($row = $result->fetch_assoc()) {
    echo "ID: {$row['id']} | Email: {$row['email']} | Code: {$row['two_factor_code']} | Expires: {$row['two_factor_expires_at']}\n";
}
?>
