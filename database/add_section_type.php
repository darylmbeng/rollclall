<?php
require_once __DIR__ . '/../config/database.php';

// Add section_type column to subjects table
$sql = "ALTER TABLE subjects ADD COLUMN section_type ENUM('English', 'French', 'Both') DEFAULT 'Both' AFTER code";

if ($conn->query($sql)) {
    echo "Column section_type added successfully to subjects table!\n";
} else {
    echo "Error adding column: " . $conn->error . "\n";
}

$conn->close();
?>