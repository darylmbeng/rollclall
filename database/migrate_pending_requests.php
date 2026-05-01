<?php
// Migration script to add pending_school_admin_requests and pending_teacher_requests tables
require_once __DIR__ . '/../config/database.php';

echo "<h2>Adding Pending Requests Tables</h2>";

// Create pending_school_admin_requests table
$sql1 = "
CREATE TABLE IF NOT EXISTS pending_school_admin_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    school_name VARCHAR(255) NOT NULL,
    school_motto VARCHAR(255),
    education_type VARCHAR(50) NOT NULL,
    region VARCHAR(100) NOT NULL,
    school_address TEXT,
    school_phone VARCHAR(20),
    school_email VARCHAR(100),
    school_logo VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_email (email)
);
";

if ($conn->query($sql1)) {
    echo "<p style='color: green;'>✓ pending_school_admin_requests table created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating pending_school_admin_requests table: " . $conn->error . "</p>";
}

// Create pending_teacher_requests table
$sql2 = "
CREATE TABLE IF NOT EXISTS pending_teacher_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    teacher_name VARCHAR(255) NOT NULL,
    school_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'pending' COMMENT 'pending, approved, rejected'
);
";

if ($conn->query($sql2)) {
    echo "<p style='color: green;'>✓ pending_teacher_requests table created successfully</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating pending_teacher_requests table: " . $conn->error . "</p>";
}

// Check if tables exist and show count
echo "<h3>Verification</h3>";

$result1 = $conn->query("SHOW TABLES LIKE 'pending_school_admin_requests'");
if ($result1->num_rows > 0) {
    $count1 = $conn->query("SELECT COUNT(*) as count FROM pending_school_admin_requests")->fetch_assoc()['count'];
    echo "<p>pending_school_admin_requests table exists with $count1 records</p>";
} else {
    echo "<p style='color: red;'>pending_school_admin_requests table does not exist</p>";
}

$result2 = $conn->query("SHOW TABLES LIKE 'pending_teacher_requests'");
if ($result2->num_rows > 0) {
    $count2 = $conn->query("SELECT COUNT(*) as count FROM pending_teacher_requests")->fetch_assoc()['count'];
    echo "<p>pending_teacher_requests table exists with $count2 records</p>";
} else {
    echo "<p style='color: red;'>pending_teacher_requests table does not exist</p>";
}

echo "<h3>Migration Complete!</h3>";
echo "<p><a href='../super_admin_dashboard.php'>Go to Super Admin Dashboard</a></p>";

$conn->close();
?>
