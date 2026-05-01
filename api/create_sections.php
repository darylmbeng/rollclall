<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Get school_id from request
$data = json_decode(file_get_contents('php://input'), true);
$school_id = $data['school_id'] ?? null;

if (!$school_id) {
    echo json_encode(['success' => false, 'message' => 'School ID required']);
    exit;
}

// Get school education type
$stmt = $conn->prepare("SELECT education_type FROM schools WHERE id = ?");
$stmt->bind_param("i", $school_id);
$stmt->execute();
$result = $stmt->get_result();
$school = $result->fetch_assoc();

if (!$school) {
    echo json_encode(['success' => false, 'message' => 'School not found']);
    exit;
}

$education_type = $school['education_type'];

// Check if sections already exist
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM sections WHERE school_id = ?");
$stmt->bind_param("i", $school_id);
$stmt->execute();
$result = $stmt->get_result();
$existing = $result->fetch_assoc();

if ($existing['count'] > 0) {
    echo json_encode(['success' => true, 'message' => 'Sections already exist']);
    exit;
}

// Create sections based on education type
$sections_created = [];

if ($education_type === 'Anglophone') {
    $stmt = $conn->prepare("INSERT INTO sections (name, type, school_id) VALUES ('English Section', 'English', ?)");
    $stmt->bind_param("i", $school_id);
    $stmt->execute();
    $sections_created[] = 'English Section';
} elseif ($education_type === 'Francophone') {
    $stmt = $conn->prepare("INSERT INTO sections (name, type, school_id) VALUES ('French Section', 'French', ?)");
    $stmt->bind_param("i", $school_id);
    $stmt->execute();
    $sections_created[] = 'French Section';
} elseif ($education_type === 'Bilingual') {
    $stmt = $conn->prepare("INSERT INTO sections (name, type, school_id) VALUES ('English Section', 'English', ?), ('French Section', 'French', ?)");
    $stmt->bind_param("ii", $school_id, $school_id);
    $stmt->execute();
    $sections_created[] = 'English Section';
    $sections_created[] = 'French Section';
}

echo json_encode([
    'success' => true,
    'message' => 'Sections created successfully',
    'sections' => $sections_created
]);

$conn->close();
?>
