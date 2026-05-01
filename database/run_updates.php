<?php
require_once __DIR__ . '/../config/database.php';

// Read and execute SQL file
$sql = file_get_contents(__DIR__ . '/schema_updates.sql');

// Split by semicolon and execute each statement
$statements = array_filter(array_map('trim', explode(';', $sql)));

$success = 0;
$errors = 0;

foreach ($statements as $statement) {
    if (empty($statement)) continue;
    
    if ($conn->query($statement)) {
        $success++;
    } else {
        $errors++;
        echo "Error: " . $conn->error . "\n";
    }
}

echo "Schema updates completed: $success successful, $errors errors\n";
$conn->close();
?>
