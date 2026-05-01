<?php
$conn = new mysqli('localhost', 'root', '', 'qr_attendance');
if ($conn->connect_error) die('Connection failed');

// 1. Make teacher_id nullable in class_subjects to allow mapping before teachers are added
$res = $conn->query("SHOW CREATE TABLE class_subjects");
$row = $res->fetch_row();
$schema = $row[1];

// Find any foreign key name to teacher_id
if (preg_match("/CONSTRAINT `([^`]+)` FOREIGN KEY \(`teacher_id`\)/", $schema, $matches)) {
    $fk_name = $matches[1];
    $conn->query("ALTER TABLE class_subjects DROP FOREIGN KEY `$fk_name`") or die($conn->error);
    echo "Dropped Foreign Key: $fk_name\n";
}

// Ensure teacher_id can be NULL
$conn->query("ALTER TABLE class_subjects MODIFY COLUMN teacher_id INT(11) NULL") or die($conn->error);
echo "Made teacher_id nullable.\n";

// 2. Clear any orphaned subjects mapping
// $conn->query("DELETE FROM class_subjects WHERE teacher_id = 0");

// 3. Optional: Create a 'Staff Unassigned' teacher if we must have one
$res = $conn->query("SELECT id FROM teachers WHERE id = 1");
if ($res->num_rows === 0) {
    // Just in case we need a dummy
    $conn->query("INSERT IGNORE INTO teachers (id, first_name, last_name, email) VALUES (1, 'System', 'Unassigned', 'unassigned@rollcall.cm')");
}

echo "Database recalibration complete.\n";
?>
