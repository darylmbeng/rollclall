<?php
require_once 'config/database.php';

$result = $conn->query('SELECT * FROM pending_school_admin_requests');
$rows = $result->fetch_all(MYSQLI_ASSOC);

echo "Pending requests count: " . count($rows) . "\n";
print_r($rows);
?>
