<?php
require_once 'config/database.php';
$res = $conn->query("SELECT id, email, photo_path, role FROM users WHERE role = 'super_admin'");
if ($res) {
    while($row = $res->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo "Error: " . $conn->error;
}
?>
