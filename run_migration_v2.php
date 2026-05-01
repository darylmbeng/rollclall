<?php
require_once 'config/database.php';

try {
    $sql = file_get_contents('database/migration_v2.sql');
    
    // Split combined SQL statements (assuming each statement is separated by ;)
    $statements = explode(';', $sql);
    
    foreach ($statements as $statement) {
        $stmt = trim($statement);
        if ($stmt) {
            $conn->query($stmt);
        }
    }
    
    echo "Migration completed successfully!";
} catch (Exception $e) {
    echo "Error during migration: " . $e->getMessage();
}
?>
