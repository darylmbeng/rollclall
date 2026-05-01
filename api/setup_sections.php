<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$school_id = $_SESSION['school_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Initialize sections for a school
    if ($action === 'init_sections') {
        $education_type = $_POST['education_type'] ?? 'Anglophone';
        
        // Define sections based on education type
        $sections = [];
        if ($education_type === 'Anglophone') {
            $sections = ['English Section'];
        } elseif ($education_type === 'Francophone') {
            $sections = ['French Section'];
        } elseif ($education_type === 'Bilingual') {
            $sections = ['English Section', 'French Section'];
        }
        
        // Create sections
        $created = 0;
        foreach ($sections as $section_name) {
            $stmt = $conn->prepare("
                INSERT INTO sections (name, school_id)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)
            ");
            $stmt->bind_param("si", $section_name, $school_id);
            if ($stmt->execute()) {
                $created++;
            }
            $stmt->close();
        }
        
        echo json_encode([
            'success' => true,
            'message' => "Initialized $created sections for school",
            'sections_created' => $created
        ]);
    }
}
?>
