<?php
$conn = new mysqli('localhost', 'root', '', 'qr_attendance');
if ($conn->connect_error) die('Connection failed');

// Add middle_name if it doesn't exist
$res = $conn->query("SHOW COLUMNS FROM students LIKE 'middle_name'");
if ($res->num_rows === 0) {
    if ($conn->query("ALTER TABLE students ADD COLUMN middle_name VARCHAR(100) AFTER first_name")) {
        echo "Column middle_name added successfully.\n";
    } else {
        echo "Error adding column: " . $conn->error . "\n";
    }
} else {
    echo "Column middle_name already exists.\n";
}

// Add school_id to students if it doesn't exist (noticed it in some queries)
$res = $conn->query("SHOW COLUMNS FROM students LIKE 'school_id'");
if ($res->num_rows === 0) {
    $conn->query("ALTER TABLE students ADD COLUMN school_id INT(11) AFTER registration_number");
    echo "Column school_id added to students.\n";
}
?>
