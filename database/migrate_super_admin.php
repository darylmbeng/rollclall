<?php
require_once '../config/database.php';

$migrations = [
    "CREATE TABLE IF NOT EXISTS schools (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        code VARCHAR(50) UNIQUE NOT NULL,
        region VARCHAR(255),
        city VARCHAR(255),
        address TEXT,
        phone VARCHAR(20),
        email VARCHAR(255),
        principal_name VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS school_id INT DEFAULT NULL",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS plain_password VARCHAR(255) DEFAULT NULL",
    
    "CREATE TABLE IF NOT EXISTS supervisor_assignments (
        id INT PRIMARY KEY AUTO_INCREMENT,
        supervisor_id INT NOT NULL,
        class_id INT NOT NULL,
        school_id INT NOT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
        FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
        UNIQUE KEY unique_supervisor_class (supervisor_id, class_id)
    )",
    
    "CREATE TABLE IF NOT EXISTS audit_logs (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        action VARCHAR(255),
        entity_type VARCHAR(100),
        entity_id INT,
        old_values JSON,
        new_values JSON,
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )"
];

foreach ($migrations as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "✓ Migration executed\n";
    } else {
        if (strpos($conn->error, 'already exists') === false && strpos($conn->error, 'Duplicate column') === false) {
            echo "✗ Error: " . $conn->error . "\n";
        }
    }
}

$superAdminCheck = $conn->query("SELECT id FROM users WHERE role = 'super_admin' LIMIT 1");
if ($superAdminCheck->num_rows == 0) {
    $superAdminPassword = password_hash('SuperAdmin@2024', PASSWORD_BCRYPT);
    $plainPassword = 'SuperAdmin@2024';
    
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, plain_password, role, school_id) VALUES (?, ?, ?, ?, ?, ?, NULL)");
    $stmt->bind_param("ssssss", $fname, $lname, $email, $superAdminPassword, $plainPassword, $role);
    
    $fname = "Super";
    $lname = "Admin";
    $email = "superadmin@rollcall.com";
    $role = "super_admin";
    
    if ($stmt->execute()) {
        echo "✓ Default super admin created: superadmin@rollcall.com / SuperAdmin@2024\n";
    }
    $stmt->close();
}

$conn->close();
echo "✓ Migration completed!\n";
?>
