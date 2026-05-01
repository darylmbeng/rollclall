<?php
require_once __DIR__ . '/../config/database.php';

echo "Starting Cameroon Education System Migration...\n\n";

// 1. Create schools table with education type
$sql = "CREATE TABLE IF NOT EXISTS schools (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    motto VARCHAR(255),
    logo_path VARCHAR(255),
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    education_type ENUM('Anglophone', 'Francophone', 'Bilingual') NOT NULL,
    region ENUM('Adamaoua', 'Centre', 'East', 'Far North', 'Littoral', 'North', 'North West', 'South', 'South West', 'West') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
if ($conn->query($sql)) echo "✓ Schools table created\n";

// 2. Create sections table
$sql = "CREATE TABLE IF NOT EXISTS sections (
    id INT PRIMARY KEY AUTO_INCREMENT,
    school_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    UNIQUE KEY unique_school_section (school_id, name)
)";
if ($conn->query($sql)) echo "✓ Sections table created\n";

// 3. Modify users table for multi-school
$migrations = [
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS school_id INT DEFAULT NULL",
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS status ENUM('active', 'inactive') DEFAULT 'active'",
    "ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'admin', 'supervisor', 'teacher') NOT NULL",
    "ALTER TABLE users ADD FOREIGN KEY IF NOT EXISTS (school_id) REFERENCES schools(id) ON DELETE CASCADE"
];

foreach ($migrations as $sql) {
    $conn->query($sql);
}
echo "✓ Users table updated\n";

// 4. Modify school_years table
$sql = "ALTER TABLE school_years ADD COLUMN IF NOT EXISTS school_id INT DEFAULT NULL";
$conn->query($sql);
$sql = "ALTER TABLE school_years ADD FOREIGN KEY IF NOT EXISTS (school_id) REFERENCES schools(id) ON DELETE CASCADE";
$conn->query($sql);
echo "✓ School years table updated\n";

// 5. Modify classes table
$migrations = [
    "ALTER TABLE classes ADD COLUMN IF NOT EXISTS school_id INT DEFAULT NULL",
    "ALTER TABLE classes ADD COLUMN IF NOT EXISTS section_id INT DEFAULT NULL",
    "ALTER TABLE classes ADD FOREIGN KEY IF NOT EXISTS (school_id) REFERENCES schools(id) ON DELETE CASCADE",
    "ALTER TABLE classes ADD FOREIGN KEY IF NOT EXISTS (section_id) REFERENCES sections(id) ON DELETE SET NULL"
];

foreach ($migrations as $sql) {
    $conn->query($sql);
}
echo "✓ Classes table updated\n";

// 6. Modify subjects table
$sql = "ALTER TABLE subjects ADD COLUMN IF NOT EXISTS school_id INT DEFAULT NULL";
$conn->query($sql);
$sql = "ALTER TABLE subjects ADD COLUMN IF NOT EXISTS section_id INT DEFAULT NULL";
$conn->query($sql);
echo "✓ Subjects table updated\n";

// 7. Modify students table
$migrations = [
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS school_id INT DEFAULT NULL",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS section_id INT DEFAULT NULL",
    "ALTER TABLE students ADD COLUMN IF NOT EXISTS gender ENUM('Male', 'Female') DEFAULT NULL",
    "ALTER TABLE students ADD FOREIGN KEY IF NOT EXISTS (school_id) REFERENCES schools(id) ON DELETE CASCADE",
    "ALTER TABLE students ADD FOREIGN KEY IF NOT EXISTS (section_id) REFERENCES sections(id) ON DELETE SET NULL"
];

foreach ($migrations as $sql) {
    $conn->query($sql);
}
echo "✓ Students table updated\n";

// 8. Create supervisor_classes table
$sql = "CREATE TABLE IF NOT EXISTS supervisor_classes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    supervisor_id INT NOT NULL,
    class_id INT NOT NULL,
    school_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    UNIQUE KEY unique_supervisor_class (supervisor_id, class_id)
)";
if ($conn->query($sql)) echo "✓ Supervisor classes table created\n";

// 9. Modify attendance table
$sql = "ALTER TABLE attendance ADD COLUMN IF NOT EXISTS school_id INT DEFAULT NULL";
$conn->query($sql);
echo "✓ Attendance table updated\n";

// 10. Create attendance_reports table
$sql = "CREATE TABLE IF NOT EXISTS attendance_reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    school_id INT NOT NULL,
    class_id INT NOT NULL,
    supervisor_id INT NOT NULL,
    date DATE NOT NULL,
    pdf_path VARCHAR(255),
    present_count INT DEFAULT 0,
    absent_count INT DEFAULT 0,
    total_students INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (supervisor_id) REFERENCES users(id) ON DELETE CASCADE
)";
if ($conn->query($sql)) echo "✓ Attendance reports table created\n";

// 11. Create super admin if not exists
$check = $conn->query("SELECT id FROM users WHERE role = 'super_admin' LIMIT 1");
if ($check->num_rows == 0) {
    $password = password_hash('SuperAdmin@2024', PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, school_id) VALUES (?, ?, ?, ?, ?, NULL)");
    $fname = "Super";
    $lname = "Admin";
    $email = "superadmin@rollcall.com";
    $role = "super_admin";
    $stmt->bind_param("sssss", $fname, $lname, $email, $password, $role);
    if ($stmt->execute()) {
        echo "✓ Super Admin created (superadmin@rollcall.com / SuperAdmin@2024)\n";
    }
    $stmt->close();
}

echo "\n✅ Migration completed successfully!\n";
echo "\nNext steps:\n";
echo "1. Login as Super Admin (superadmin@rollcall.com / SuperAdmin@2024)\n";
echo "2. Create schools with education type and region\n";
echo "3. Create school admins for each school\n";
echo "4. School admins can then create sections, classes, supervisors, and students\n";

$conn->close();
?>
