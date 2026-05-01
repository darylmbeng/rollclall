<?php
header('Content-Type: application/json');
require_once '../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user_id = $_SESSION['user_id'] ?? 0;
$user_role = $_SESSION['user_role'] ?? '';
$school_id = $_SESSION['school_id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    // Get sections with class count
    if ($action === 'sections') {
        $stmt = $conn->prepare("
            SELECT s.*, COUNT(DISTINCT c.id) as class_count, COUNT(DISTINCT st.id) as student_count
            FROM sections s
            LEFT JOIN classes c ON s.id = c.section_id AND c.school_id = ?
            LEFT JOIN students st ON c.id = st.class_id
            WHERE s.school_id = ?
            GROUP BY s.id
            ORDER BY s.name
        ");
        $stmt->bind_param("ii", $school_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $sections = [];
        while ($row = $result->fetch_assoc()) {
            $sections[] = $row;
        }
        $stmt->close();
        
        if (empty($sections)) {
            echo json_encode(['success' => false, 'message' => 'No sections found. Please create sections first.', 'sections' => []]);
        } else {
            echo json_encode(['success' => true, 'sections' => $sections]);
        }
    }
    
    // Get classes by section
    elseif ($action === 'classes_by_section') {
        $section_id = $_GET['section_id'] ?? 0;
        $year_id = $_GET['year_id'] ?? 0;
        
        $query = "
            SELECT c.*, s.name as section_name, sy.year as school_year,
                   COUNT(DISTINCT st.id) as student_count,
                   COUNT(DISTINCT cs.id) as subject_count
            FROM classes c
            LEFT JOIN sections s ON c.section_id = s.id
            LEFT JOIN school_years sy ON c.school_year_id = sy.id
            LEFT JOIN students st ON c.id = st.class_id
            LEFT JOIN class_subjects cs ON c.id = cs.class_id
            WHERE c.school_id = ? AND c.section_id = ?
        ";
        
        $params = [$school_id, $section_id];
        $types = "ii";
        
        if ($year_id > 0) {
            $query .= " AND c.school_year_id = ?";
            $params[] = $year_id;
            $types .= "i";
        }
        
        $query .= " GROUP BY c.id ORDER BY c.name";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $classes = [];
        while ($row = $result->fetch_assoc()) {
            $classes[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'classes' => $classes]);
    }
    
    // Get subjects by class
    elseif ($action === 'subjects_by_class') {
        $class_id = $_GET['class_id'] ?? 0;
        
        $stmt = $conn->prepare("
            SELECT cs.id, s.name as subject_name, s.code as subject_code,
                   u.first_name as teacher_first_name, u.last_name as teacher_last_name,
                   c.name as class_name
            FROM class_subjects cs
            JOIN subjects s ON cs.subject_id = s.id
            JOIN classes c ON cs.class_id = c.id
            LEFT JOIN users u ON cs.teacher_id = u.id
            WHERE cs.class_id = ? AND c.school_id = ?
            ORDER BY s.name
        ");
        $stmt->bind_param("ii", $class_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $subjects = [];
        while ($row = $result->fetch_assoc()) {
            $subjects[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'subjects' => $subjects]);
    }
    
    // Get students by class
    elseif ($action === 'students_by_class') {
        $class_id = $_GET['class_id'] ?? 0;
        
        $stmt = $conn->prepare("
            SELECT s.*, c.name as class_name, sec.name as section_name
            FROM students s
            JOIN classes c ON s.class_id = c.id
            LEFT JOIN sections sec ON c.section_id = sec.id
            WHERE s.class_id = ? AND c.school_id = ?
            ORDER BY s.last_name, s.first_name
        ");
        $stmt->bind_param("ii", $class_id, $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $students = [];
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'students' => $students]);
    }
    
    // Get filtered students
    elseif ($action === 'students_filtered') {
        $section_id = $_GET['section_id'] ?? 0;
        $class_id = $_GET['class_id'] ?? 0;
        $year_id = $_GET['year_id'] ?? 0;
        
        $query = "
            SELECT s.*, c.name as class_name, sec.name as section_name, sy.year as school_year
            FROM students s
            JOIN classes c ON s.class_id = c.id
            LEFT JOIN sections sec ON c.section_id = sec.id
            LEFT JOIN school_years sy ON c.school_year_id = sy.id
            WHERE c.school_id = ?
        ";
        
        $params = [$school_id];
        $types = "i";
        
        if ($section_id > 0) {
            $query .= " AND c.section_id = ?";
            $params[] = $section_id;
            $types .= "i";
        }
        
        if ($class_id > 0) {
            $query .= " AND c.id = ?";
            $params[] = $class_id;
            $types .= "i";
        }
        
        if ($year_id > 0) {
            $query .= " AND c.school_year_id = ?";
            $params[] = $year_id;
            $types .= "i";
        }
        
        $query .= " ORDER BY sec.name, c.name, s.last_name, s.first_name";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $students = [];
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'students' => $students]);
    }
    
    // Get academic years
    elseif ($action === 'academic_years') {
        $stmt = $conn->prepare("
            SELECT * FROM school_years
            WHERE school_id = ?
            ORDER BY year DESC
        ");
        $stmt->bind_param("i", $school_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $years = [];
        while ($row = $result->fetch_assoc()) {
            $years[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'years' => $years]);
    }
    
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Create section
    if ($action === 'create_section') {
        $name = $_POST['name'] ?? '';
        
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Section name is required']);
            exit;
        }
        
        $stmt = $conn->prepare("
            INSERT INTO sections (name, school_id)
            VALUES (?, ?)
        ");
        $stmt->bind_param("si", $name, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Section created successfully', 'section_id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating section']);
        }
        $stmt->close();
    }
    
    // Create class
    elseif ($action === 'create_class') {
        $name = $_POST['name'] ?? '';
        $level = $_POST['level'] ?? '';
        $section_id = $_POST['section_id'] ?? 0;
        $year_id = $_POST['year_id'] ?? 0;
        
        if (empty($name) || empty($section_id) || empty($year_id)) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }
        
        $stmt = $conn->prepare("
            INSERT INTO classes (name, level, section_id, school_year_id, school_id)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssiii", $name, $level, $section_id, $year_id, $school_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Class created successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating class']);
        }
        $stmt->close();
    }
    
    // Add subject to class
    elseif ($action === 'add_subject') {
        $subject_name = $_POST['subject_name'] ?? '';
        $subject_code = $_POST['subject_code'] ?? '';
        $class_id = $_POST['class_id'] ?? 0;
        $teacher_id = $_POST['teacher_id'] ?? 0;
        
        if (empty($subject_name) || empty($class_id)) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }
        
        // Check if subject exists
        $stmt = $conn->prepare("SELECT id FROM subjects WHERE name = ? OR code = ?");
        $stmt->bind_param("ss", $subject_name, $subject_code);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $subject = $result->fetch_assoc();
            $subject_id = $subject['id'];
        } else {
            $stmt = $conn->prepare("INSERT INTO subjects (name, code) VALUES (?, ?)");
            $stmt->bind_param("ss", $subject_name, $subject_code);
            $stmt->execute();
            $subject_id = $conn->insert_id;
        }
        $stmt->close();
        
        // Add to class
        $stmt = $conn->prepare("
            INSERT INTO class_subjects (class_id, subject_id, teacher_id)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iii", $class_id, $subject_id, $teacher_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Subject added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding subject']);
        }
        $stmt->close();
    }
    
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

$conn->close();
?>
