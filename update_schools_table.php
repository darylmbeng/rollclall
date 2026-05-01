<?php
require_once 'config/database.php';

echo "Updating schools table status enum...\n";

$sql = "ALTER TABLE schools MODIFY COLUMN status ENUM('active', 'inactive', 'pending', 'rejected') DEFAULT 'pending'";

if ($conn->query($sql)) {
    echo "✅ Schools table updated successfully!\n";
    echo "Status values now include: active, inactive, pending, rejected\n";
} else {
    echo "❌ Error updating table: " . $conn->error . "\n";
}

$conn->close();
