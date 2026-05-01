<?php
require_once 'config/database.php';

header('Content-Type: text/plain');
echo "Institutional Identity Audit\n";
echo "============================\n\n";

$res = $conn->query("SELECT id, first_name, last_name, role, school_id, photo_path FROM users");
while($row = $res->fetch_assoc()) {
    echo "[" . $row['role'] . "] ID: " . $row['id'] . " | " . $row['first_name'] . " " . $row['last_name'] . " | School: " . $row['school_id'] . "\n";
}

echo "\nAudit Complete.\n";
?>
