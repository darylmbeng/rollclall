<?php
require_once __DIR__ . '/../config/database.php';

$indexes = [
    "CREATE INDEX IF NOT EXISTS idx_users_email ON users(email)",
    "CREATE INDEX IF NOT EXISTS idx_users_role ON users(role)",
    "CREATE INDEX IF NOT EXISTS idx_users_school ON users(school_id)",
    "CREATE INDEX IF NOT EXISTS idx_users_status ON users(status)",
    "CREATE INDEX IF NOT EXISTS idx_students_school ON students(school_id)",
    "CREATE INDEX IF NOT EXISTS idx_students_class ON students(class_id)",
    "CREATE INDEX IF NOT EXISTS idx_students_registration ON students(registration_number)",
    "CREATE INDEX IF NOT EXISTS idx_attendance_session ON attendance(session_id)",
    "CREATE INDEX IF NOT EXISTS idx_attendance_student ON attendance(student_id)",
    "CREATE INDEX IF NOT EXISTS idx_attendance_date ON attendance(created_at)",
    "CREATE INDEX IF NOT EXISTS idx_classes_school ON classes(school_id)",
    "CREATE INDEX IF NOT EXISTS idx_classes_section ON classes(section_id)",
    "CREATE INDEX IF NOT EXISTS idx_sections_school ON sections(school_id)",
    "CREATE INDEX IF NOT EXISTS idx_notifications_user ON notifications(user_id)",
    "CREATE INDEX IF NOT EXISTS idx_messages_recipient ON messages(recipient_id)",
    "CREATE INDEX IF NOT EXISTS idx_pending_admin_email ON pending_school_admin_requests(email)",
    "CREATE INDEX IF NOT EXISTS idx_pending_teacher_email ON pending_teacher_requests(email)",
];

echo "Adding database indexes...\n";

foreach ($indexes as $sql) {
    try {
        $conn->query($sql);
        echo "✓ Created index\n";
    } catch (Exception $e) {
        echo "⚠ Index may already exist: " . $e->getMessage() . "\n";
    }
}

echo "\nIndex creation complete!\n";
$conn->close();
