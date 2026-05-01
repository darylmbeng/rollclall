<?php
// Restore original teacher-based attendance system
require_once __DIR__ . '/../config/database.php';

echo "<h2>Restoring Original Teacher-Based Attendance System</h2>";

// Drop modified tables
$dropTables = [
    "DROP TABLE IF EXISTS attendance_reports",
    "DROP TABLE IF EXISTS attendance",
    "DROP TABLE IF EXISTS sessions",
    "DROP TABLE IF EXISTS messages",
    "DROP TABLE IF EXISTS super_admin_codes"
];

foreach ($dropTables as $sql) {
    if ($conn->query($sql)) {
        echo "✓ Dropped table<br>";
    }
}

// Recreate original periods table
$createPeriods = "
CREATE TABLE IF NOT EXISTS periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME,
    status ENUM('active', 'completed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id)
)";

if ($conn->query($createPeriods)) {
    echo "✓ Created periods table<br>";
}

// Recreate original attendance table
$createAttendance = "
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    student_id INT NOT NULL,
    status ENUM('present', 'absent') DEFAULT 'absent',
    scan_time TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (period_id) REFERENCES periods(id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    UNIQUE KEY unique_period_student (period_id, student_id)
)";

if ($conn->query($createAttendance)) {
    echo "✓ Created attendance table<br>";
}

// Remove supervisor_id from classes table
$alterClasses = "ALTER TABLE classes DROP COLUMN IF EXISTS supervisor_id";
if ($conn->query($alterClasses)) {
    echo "✓ Removed supervisor_id from classes<br>";
}

// Remove supervisor role from users
$updateUsers = "UPDATE users SET role = 'teacher' WHERE role = 'supervisor'";
if ($conn->query($updateUsers)) {
    echo "✓ Converted supervisors to teachers<br>";
}

// Update user role enum to remove supervisor
$alterUsers = "ALTER TABLE users MODIFY role ENUM('admin', 'teacher', 'super_admin') NOT NULL";
if ($conn->query($alterUsers)) {
    echo "✓ Updated user roles<br>";
}

echo "<br><h3>✅ System restored to original teacher-based attendance!</h3>";
echo "<p>Teachers can now:</p>";
echo "<ul>";
echo "<li>Login with their credentials</li>";
echo "<li>Start teaching periods</li>";
echo "<li>Scan student QR codes for attendance</li>";
echo "<li>Generate PDF reports</li>";
echo "<li>Send reports to admin</li>";
echo "</ul>";

$conn->close();
?>
