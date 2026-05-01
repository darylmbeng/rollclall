<?php
require_once 'config/database.php';
$sql = file_get_contents('database/update_2fa.sql');
$statements = explode(';', $sql);
foreach($statements as $stmt) {
    if(trim($stmt)) {
        if ($conn->query($stmt)) {
            echo "Success: $stmt\n";
        } else {
            echo "Error: " . $conn->error . "\n";
        }
    }
}
?>
