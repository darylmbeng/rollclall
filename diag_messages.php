<?php
require_once 'config/database.php';
$r = $conn->query('DESCRIBE messages');
if($r) {
    echo "{\n";
    while($row = $r->fetch_assoc()) {
        echo "  \"" . $row['Field'] . "\": \"" . $row['Type'] . "\",\n";
    }
    echo "}\n";
} else {
    echo $conn->error;
}
?>
