<?php
require_once __DIR__ . '/../config/database.php';

// Insert default subjects for Cameroon education system
$subjects = [
    // English Section Subjects
    ['English Language', 'ENG', 'English'],
    ['Literature in English', 'LIT', 'English'],
    ['Mathematics', 'MATH', 'Both'],
    ['Physics', 'PHY', 'Both'],
    ['Chemistry', 'CHEM', 'Both'],
    ['Biology', 'BIO', 'Both'],
    ['Geography', 'GEO', 'Both'],
    ['History', 'HIST', 'Both'],
    ['Economics', 'ECON', 'Both'],
    ['Computer Science', 'CS', 'Both'],
    ['Additional Mathematics', 'ADD_MATH', 'English'],
    ['Further Mathematics', 'F_MATH', 'English'],
    ['Accounting', 'ACC', 'Both'],
    ['Commerce', 'COM', 'English'],
    ['Government', 'GOV', 'English'],
    ['Religious Studies', 'RS', 'Both'],
    ['Physical Education', 'PE', 'Both'],
    ['Art', 'ART', 'Both'],
    ['Music', 'MUS', 'Both'],
    // French Section Subjects
    ['Francais', 'FR', 'French'],
    ['Litterature Francaise', 'LIT_FR', 'French'],
    ['Mathematiques', 'MATH_FR', 'French'],
    ['Physique', 'PHY_FR', 'French'],
    ['Chimie', 'CHEM_FR', 'French'],
    ['Sciences de la Vie et de la Terre', 'SVT', 'French'],
    ['Geographie', 'GEO_FR', 'French'],
    ['Histoire', 'HIST_FR', 'French'],
    ['Economie', 'ECON_FR', 'French'],
    ['Informatique', 'INFO', 'French'],
    ['Philosophie', 'PHILO', 'French'],
    ['Education Civique et Morale', 'ECM', 'French'],
    ['Education Physique et Sportive', 'EPS', 'French']
];

$stmt = $conn->prepare("INSERT IGNORE INTO subjects (name, code, section_type) VALUES (?, ?, ?)");

$inserted = 0;
foreach ($subjects as $subject) {
    $stmt->bind_param("sss", $subject[0], $subject[1], $subject[2]);
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $inserted++;
        }
    } else {
        echo "Error inserting {$subject[0]}: " . $stmt->error . "\n";
    }
}

echo "Successfully inserted {$inserted} subjects for Cameroon education system!\n";

$conn->close();
?>