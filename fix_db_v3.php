<?php
// fix_db_v3.php - Institutional Multi-Tenancy & Teacher Identity Migration
require_once 'config/database.php';

echo "══ Institutional Migration Protocol Initiated ══\n";

// 1. Create Schools Table
$sql_schools = "CREATE TABLE IF NOT EXISTS `schools` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(255) NOT NULL,
    `motto` varchar(255) DEFAULT NULL,
    `location` varchar(255) DEFAULT NULL,
    `region` varchar(100) DEFAULT NULL,
    `education_type` enum('Francophone', 'Anglophone', 'Bilingual') DEFAULT 'Bilingual',
    `logo_path` varchar(255) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($sql_schools)) {
    echo "[OK] Schools table established.\n";
} else {
    echo "[ERROR] Schools table failed: " . $conn->error . "\n";
}

// 2. Add columns to USERS
$cols_users = [
    "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `school_id` int(11) DEFAULT NULL AFTER `id` ",
    "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `registration_number` varchar(50) DEFAULT NULL AFTER `last_name` ",
    "ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `gender` enum('Male', 'Female') DEFAULT 'Male' AFTER `registration_number` "
];

foreach ($cols_users as $sql) {
    if ($conn->query($sql)) echo "[OK] Unified User Column added/verified.\n";
}

// 3. Add columns to STUDENTS
$cols_students = [
    "ALTER TABLE `students` ADD COLUMN IF NOT EXISTS `school_id` int(11) DEFAULT NULL AFTER `id` ",
    "ALTER TABLE `students` ADD COLUMN IF NOT EXISTS `gender` enum('Male', 'Female') DEFAULT 'Male' AFTER `registration_number` "
];

foreach ($cols_students as $sql) {
    if ($conn->query($sql)) echo "[OK] Unified Student Column added/verified.\n";
}

// 4. Add school_id to ASSETS
$assets = ['classes', 'subjects', 'school_years'];
foreach ($assets as $table) {
    $sql = "ALTER TABLE `$table` ADD COLUMN IF NOT EXISTS `school_id` int(11) DEFAULT NULL AFTER `id` ";
    if ($conn->query($sql)) echo "[OK] School identity added to $table.\n";
}

// 5. Backfill existing data to School ID 1 (Initial Setup)
// First ensure School 1 exists
$check = $conn->query("SELECT id FROM schools WHERE id = 1");
if ($check->num_rows === 0) {
    $conn->query("INSERT INTO schools (id, name, motto, location, region) VALUES (1, 'RollCall Institutional Demo', 'Excellence in Digital Governance', 'Regional Office', 'Centre')");
    echo "[!] Initial Demographic school record created.\n";
}

$backfills = ['users', 'students', 'classes', 'subjects', 'school_years'];
foreach ($backfills as $table) {
    $conn->query("UPDATE `$table` SET school_id = 1 WHERE school_id IS NULL");
}
echo "[OK] Legacy data successfully migrated to Institutional ID 1.\n";

echo "══ Regional Migration complete. Baseline Established. ══\n";
?>
