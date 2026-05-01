<?php
session_start();
require_once 'config/database.php';

$school_id = $_SESSION['school_id'] ?? 0;
$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        ");
        $stmt->bind_param("si", $section_name, $school_id);
        if ($stmt->execute()) {
            $created++;
        }
        $stmt->close();
    }
    
    if ($created > 0) {
        $success = true;
        $message = "Successfully created $created sections!";
    } else {
        $message = "Failed to create sections";
    }
}

// Get existing sections
$sections = [];
if ($school_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM sections WHERE school_id = ?");
    $stmt->bind_param("i", $school_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $sections[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Initialize Sections</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Initialize School Sections</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $message; ?></div>
                        <?php elseif ($message): ?>
                            <div class="alert alert-danger"><?php echo $message; ?></div>
                        <?php endif; ?>
                        
                        <?php if (count($sections) > 0): ?>
                            <div class="alert alert-info">
                                <strong>Existing Sections:</strong>
                                <ul class="mb-0 mt-2">
                                    <?php foreach ($sections as $section): ?>
                                        <li><?php echo htmlspecialchars($section['name']); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Education Type</label>
                                    <select name="education_type" class="form-select" required>
                                        <option value="Anglophone">Anglophone (English Section)</option>
                                        <option value="Francophone">Francophone (French Section)</option>
                                        <option value="Bilingual">Bilingual (English & French Sections)</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Create Sections</button>
                            </form>
                        <?php endif; ?>
                        
                        <hr>
                        <a href="dashboard.php" class="btn btn-secondary w-100">Go to Dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
