<?php
// COMPLETE SYSTEM RESTORATION SCRIPT
// This restores the original teacher-based attendance system

require_once __DIR__ . '/config/database.php';

echo "<h2>Starting System Restoration...</h2>";

// Step 1: Drop supervisor-related tables
echo "<p>Step 1: Removing supervisor-related tables...</p>";
$conn->query("DROP TABLE IF EXISTS attendance_reports");
$conn->query("DROP TABLE IF EXISTS sessions");
echo "<p style='color:green;'>✓ Supervisor tables removed</p>";

// Step 2: Drop old attendance table
echo "<p>Step 2: Removing old attendance table...</p>";
$conn->query("DROP TABLE IF EXISTS attendance");
echo "<p style='color:green;'>✓ Old attendance table removed</p>";

// Step 3: Create original periods table
echo "<p>Step 3: Creating periods table...</p>";
$sql = "CREATE TABLE IF NOT EXISTS periods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    school_id INT NOT NULL,
    start_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    end_time TIMESTAMP NULL,
    status ENUM('active', 'completed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (subject_id) REFERENCES subjects(id),
    FOREIGN KEY (school_id) REFERENCES schools(id)
)";
$conn->query($sql);
echo "<p style='color:green;'>✓ Periods table created</p>";

// Step 4: Create original attendance table
echo "<p>Step 4: Creating attendance table...</p>";
$sql = "CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    period_id INT NOT NULL,
    student_id INT NOT NULL,
    status ENUM('present', 'absent') DEFAULT 'absent',
    scan_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (period_id) REFERENCES periods(id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    UNIQUE KEY unique_period_student (period_id, student_id)
)";
$conn->query($sql);
echo "<p style='color:green;'>✓ Attendance table created</p>";

// Step 5: Remove supervisor_id from classes
echo "<p>Step 5: Updating classes table...</p>";
$conn->query("ALTER TABLE classes DROP FOREIGN KEY IF EXISTS classes_ibfk_4");
$conn->query("ALTER TABLE classes DROP COLUMN IF EXISTS supervisor_id");
echo "<p style='color:green;'>✓ Classes table updated</p>";

// Step 6: Convert supervisors to teachers
echo "<p>Step 6: Converting supervisors to teachers...</p>";
$conn->query("UPDATE users SET role = 'teacher' WHERE role = 'supervisor'");
echo "<p style='color:green;'>✓ Supervisors converted to teachers</p>";

// Step 7: Update users table role enum
echo "<p>Step 7: Updating user roles...</p>";
$conn->query("ALTER TABLE users MODIFY role ENUM('admin', 'teacher', 'super_admin') NOT NULL");
echo "<p style='color:green;'>✓ User roles updated</p>";

echo "<h2 style='color:green;'>✓ System Restoration Complete!</h2>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li>Teachers can now login and start periods</li>";
echo "<li>Teachers scan QR codes during active periods</li>";
echo "<li>Attendance is recorded in real-time</li>";
echo "<li>Teachers can generate PDF reports</li>";
echo "</ul>";
echo "<p><a href='login.php'>Go to Login</a></p>";

$conn->close();
?>
