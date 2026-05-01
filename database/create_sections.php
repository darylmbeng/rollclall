<?php
require_once __DIR__ . '/../config/database.php';

// Get all schools
$schools_result = $conn->query("SELECT id, education_type FROM schools");

if ($schools_result->num_rows > 0) {
    while ($school = $schools_result->fetch_assoc()) {
        $school_id = $school['id'];
        $education_type = $school['education_type'];
        
        // Create sections based on education type
        if ($education_type === 'Anglophone') {
            // Create English section only
            $stmt = $conn->prepare("INSERT IGNORE INTO sections (name, type, school_id) VALUES ('English Section', 'English', ?)");
            $stmt->bind_param("i", $school_id);
            $stmt->execute();
            echo "Created English section for school ID {$school_id}\n";
            
        } elseif ($education_type === 'Francophone') {
            // Create French section only
            $stmt = $conn->prepare("INSERT IGNORE INTO sections (name, type, school_id) VALUES ('French Section', 'French', ?)");
            $stmt->bind_param("i", $school_id);
            $stmt->execute();
            echo "Created French section for school ID {$school_id}\n";
            
        } elseif ($education_type === 'Bilingual') {
            // Create both sections
            $stmt = $conn->prepare("INSERT IGNORE INTO sections (name, type, school_id) VALUES ('English Section', 'English', ?), ('French Section', 'French', ?)");
            $stmt->bind_param("ii", $school_id, $school_id);
            $stmt->execute();
            echo "Created both English and French sections for school ID {$school_id}\n";
        }
    }
    echo "Sections created successfully for all schools!\n";
} else {
    echo "No schools found.\n";
}

$conn->close();
?>