<?php
require_once '../config/database.php';

echo "Starting multi-tenant migration...\n";

// 1. Create schools table
$sql = "CREATE TABLE IF NOT EXISTS schools (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) UNIQUE NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    region VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql)) {
    echo "✓ Schools table created\n";
} else {
    echo "✗ Error creating schools table: " . $conn->error . "\n";
}

// 2. Add school_id to users table
$sql = "ALTER TABLE users ADD COLUMN school_id INT NULL AFTER id";
if ($conn->query($sql)) {
    echo "✓ Added school_id to users\n";
} else {
    echo "Note: school_id may already exist in users\n";
}

// 3. Modify role enum to include super_admin and supervisor
$sql = "ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'supervisor', 'admin', 'teacher') NOT NULL DEFAULT 'admin'";
if ($conn->query($sql)) {
    echo "✓ Updated user roles\n";
} else {
    echo "✗ Error updating roles: " . $conn->error . "\n";
}

// 4. Add plain_password column for super_admin to view admin passwords
$sql = "ALTER TABLE users ADD COLUMN plain_password VARCHAR(255) NULL AFTER password_hash";
if ($conn->query($sql)) {
    echo "✓ Added plain_password column\n";
} else {
    echo "Note: plain_password may already exist\n";
}

// 5. Add school_id to all relevant tables
$tables = ['school_years', 'classes', 'students', 'periods', 'attendance', 'notifications'];
foreach ($tables as $table) {
    $sql = "ALTER TABLE $table ADD COLUMN school_id INT NULL AFTER id";
    if ($conn->query($sql)) {
        echo "✓ Added school_id to $table\n";
    } else {
        echo "Note: school_id may already exist in $table\n";
    }
}

// 6. Create default super admin
$email = 'superadmin@rollcall.com';
$password = 'SuperAdmin@2024';
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (first_name, last_name, email, password_hash, plain_password, role, school_id) 
        VALUES ('Super', 'Admin', '$email', '$passwordHash', '$password', 'super_admin', NULL)
        ON DUPLICATE KEY UPDATE role='super_admin'";
if ($conn->query($sql)) {
    echo "✓ Super admin created\n";
    echo "  Email: $email\n";
    echo "  Password: $password\n";
} else {
    echo "✗ Error creating super admin: " . $conn->error . "\n";
}

echo "\nMigration completed!\n";
echo "Super Admin Login:\n";
echo "Email: superadmin@rollcall.com\n";
echo "Password: SuperAdmin@2024\n";

$conn->close();
?>
