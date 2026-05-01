<?php
session_start();
require_once 'config/database.php';

// Check auth
if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit;
}

$user = $_SESSION['user'];
$user_id = $user['id'];

// Get fresh user and school data
$stmt = $conn->prepare("SELECT u.*, s.name as school_name, s.motto, s.location, s.education_type, s.region, s.logo_path as school_logo 
                        FROM users u 
                        LEFT JOIN schools s ON u.school_id = s.id 
                        WHERE u.id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$current_user = $stmt->get_result()->fetch_assoc();

if (!$current_user) {
    session_destroy();
    header('Location: auth.php');
    exit;
}

$dash_error = '';
$dash_success = '';

$needs_setup = false;
$active_sy_id = null;
$sy_check = $conn->query("SELECT id FROM school_years WHERE school_id = " . (int)$current_user['school_id'] . " AND is_active = 1 LIMIT 1");
if ($sy_check && $sy_check->num_rows > 0) {
    $active_sy_id = $sy_check->fetch_row()[0];
} else {
    $needs_setup = true;
}

// Process POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'setup_year' && isset($_POST['year_label'])) {
        $year_label = trim($_POST['year_label']);
        $start = $_POST['start_date'];
        $end = $_POST['end_date'];
        
        $conn->query("UPDATE school_years SET is_active = 0 WHERE school_id = " . (int)$current_user['school_id']);
        
        $stmt = $conn->prepare("INSERT INTO school_years (year, start_date, end_date, is_active, school_id) VALUES (?, ?, ?, 1, ?)");
        $stmt->bind_param('sssi', $year_label, $start, $end, $current_user['school_id']);
        if($stmt->execute()) {
            $dash_success = 'Academic year configured successfully. Dashboard unlocked.';
            $needs_setup = false;
            $active_sy_id = $conn->insert_id;
        } else {
            $dash_error = 'Failed to setup academic year. Please try again.';
        }
    }
    if ($_POST['action'] === 'update_theme') {
        $theme = $_POST['theme'] === 'dark' ? 'dark' : 'light';
        $update = $conn->prepare("UPDATE users SET theme_preference = ? WHERE id = ?");
        $update->bind_param('si', $theme, $user_id);
        $update->execute();
        $current_user['theme_preference'] = $theme;
    }
    
    // Admin personal photo upload
    if ($_POST['action'] === 'upload_photo' && isset($_FILES['photo'])) {
        $file = $_FILES['photo'];
        
        if ($file['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($file_info, $file['tmp_name']);
            finfo_close($file_info);
            
            if (in_array($mime_type, $allowed_types)) {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'uploads/admin/admin_' . $user_id . '_' . uniqid() . '.' . $ext;
                
                if (!is_dir('uploads/admin')) {
                    mkdir('uploads/admin', 0777, true);
                }
                
                if (move_uploaded_file($file['tmp_name'], $filename)) {
                    $update = $conn->prepare("UPDATE users SET photo_path = ? WHERE id = ?");
                    $update->bind_param('si', $filename, $user_id);
                    $update->execute();
                    $current_user['photo_path'] = $filename;
                    $dash_success = 'Profile photo updated successfully.';
                } else {
                    $dash_error = 'Failed to save the uploaded image.';
                }
            } else {
                $dash_error = 'Invalid file format. Please upload an image (JPG, PNG, GIF, WEBP).';
            }
        } else {
            $dash_error = 'Error during file upload (Code: ' . $file['error'] . ').';
        }
    }
    
    // Update school settings (motto & location)
    if ($_POST['action'] === 'update_institutional' && isset($_POST['motto'])) {
        $motto = trim($_POST['motto']);
        $location = trim($_POST['location']);
        $update = $conn->prepare("UPDATE schools SET motto = ?, location = ? WHERE id = ?");
        $update->bind_param('ssi', $motto, $location, $current_user['school_id']);
        $update->execute();
        $current_user['motto'] = $motto;
        $current_user['location'] = $location;
        $dash_success = 'Institutional data updated successfully.';
    }
    
    // Classes Management
    if ($_POST['action'] === 'add_class' && isset($_POST['name'], $_POST['level'])) {
        $name = trim($_POST['name']);
        $level = trim($_POST['level']);
        // Fetch active school year
        $sy_id = $active_sy_id; 
        
        $stmt = $conn->prepare("INSERT INTO classes (name, level, school_year_id, school_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssii', $name, $level, $sy_id, $current_user['school_id']);
        if($stmt->execute()) {
            $dash_success = 'Class added successfully.';
        } else {
            $dash_error = 'Failed to add class.';
        }
    }
    
    if ($_POST['action'] === 'delete_class' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        
        $check_stu = $conn->prepare("SELECT COUNT(*) FROM students WHERE class_id = ?");
        $check_stu->bind_param('i', $id);
        $check_stu->execute();
        $st_count = $check_stu->get_result()->fetch_row()[0];
        
        if ($st_count > 0) {
            $dash_error = "Institutional Safety Lock: Cannot delete a class with $st_count assigned students. Please reassign the students before removing this asset.";
        } else {
            $conn->begin_transaction();
            try {
                $rem_sub = $conn->prepare("DELETE FROM class_subjects WHERE class_id = ?");
                $rem_sub->bind_param('i', $id);
                $rem_sub->execute();
                
                $stmt = $conn->prepare("DELETE FROM classes WHERE id = ? AND school_id = ?");
                $stmt->bind_param('ii', $id, $current_user['school_id']);
                $stmt->execute();
                
                $conn->commit();
                $dash_success = 'Institutional Class retired successfully.';
            } catch (Exception $e) { $conn->rollback(); $dash_error = 'Error retiring asset: ' . $e->getMessage(); }
        }
    }

    if ($_POST['action'] === 'edit_class' && isset($_POST['id'], $_POST['name'])) {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $level = $_POST['level'];
        $stmt = $conn->prepare("UPDATE classes SET name = ?, level = ? WHERE id = ? AND school_id = ?");
        $stmt->bind_param('ssii', $name, $level, $id, $current_user['school_id']);
        $stmt->execute();
        $dash_success = 'Institutional Class identifier updated.';
    }
    
    // Subjects Management
    if ($_POST['action'] === 'add_subject' && isset($_POST['name'], $_POST['code'], $_POST['class_id'])) {
        $name = trim($_POST['name']);
        $code = trim($_POST['code']);
        $class_id = (int)$_POST['class_id'];
        
        $conn->begin_transaction();
        try {
            // First check if subject exists
            $check = $conn->prepare("SELECT id FROM subjects WHERE code = ? AND school_id = ?");
            $check->bind_param('si', $code, $current_user['school_id']);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows > 0) {
                $subject_id = $result->fetch_assoc()['id'];
            } else {
                $stmt = $conn->prepare("INSERT INTO subjects (name, code, school_id) VALUES (?, ?, ?)");
                $stmt->bind_param('ssi', $name, $code, $current_user['school_id']);
                $stmt->execute();
                $subject_id = $conn->insert_id;
            }
            
            // Link to class
            if ($class_id > 0) {
                $link = $conn->prepare("INSERT IGNORE INTO class_subjects (class_id, subject_id, teacher_id) VALUES (?, ?, NULL)");
                $link->bind_param('ii', $class_id, $subject_id);
                $link->execute();
            }
            
            $conn->commit();
            $dash_success = 'Institutional Subject registered successfully.';
        } catch (Exception $e) {
            $conn->rollback();
            $dash_error = 'Curriculum Error: ' . $e->getMessage();
        }
    }

    if ($_POST['action'] === 'delete_subject' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $conn->begin_transaction();
        try {
            $rem_link = $conn->prepare("DELETE FROM class_subjects WHERE subject_id = ?");
            $rem_link->bind_param('i', $id);
            $rem_link->execute();
            
            $stmt = $conn->prepare("DELETE FROM subjects WHERE id = ? AND school_id = ?");
            $stmt->bind_param('ii', $id, $current_user['school_id']);
            $stmt->execute();
            
            $conn->commit();
            $dash_success = 'Curriculum Asset retired.';
        } catch (Exception $e) { $conn->rollback(); }
    }

    if ($_POST['action'] === 'edit_subject' && isset($_POST['id'], $_POST['name'])) {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $code = trim($_POST['code']);
        $stmt = $conn->prepare("UPDATE subjects SET name = ?, code = ? WHERE id = ? AND school_id = ?");
        $stmt->bind_param('ssii', $name, $code, $id, $current_user['school_id']);
        $stmt->execute();
        $dash_success = 'Subject curriculum record updated.';
    }
    
    if ($_POST['action'] === 'assign_teacher' && isset($_POST['class_id'], $_POST['subject_id'], $_POST['teacher_id'])) {
        $cid = (int)$_POST['class_id'];
        $sid = (int)$_POST['subject_id'];
        $tid = empty($_POST['teacher_id']) ? NULL : (int)$_POST['teacher_id'];
        
        $stmt = $conn->prepare("UPDATE class_subjects SET teacher_id = ? WHERE class_id = ? AND subject_id = ?");
        $stmt->bind_param('iii', $tid, $cid, $sid);
        if ($stmt->execute()) {
            $dash_success = 'Staff assignment successfully authorized.';
        } else {
            $dash_error = 'Failed to attribute staff to this academic asset.';
        }
    }
    
    // Student Management
    if ($_POST['action'] === 'add_student' && isset($_POST['first_name'], $_POST['last_name'], $_POST['class_id'], $_POST['dob'])) {
        $fname = trim($_POST['first_name']);
        $mname = trim($_POST['middle_name'] ?? '');
        $lname = trim($_POST['last_name']);
        $class_id = (int)$_POST['class_id'];
        $dob = $_POST['dob'];
        $gender = $_POST['gender'] ?? 'Male';
        
        $reg_num = 'RC-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5));
        $qr_data = json_encode(['registration_number' => $reg_num, 'name' => "$fname $mname $lname"]);
        
        $photo_path = null;
        if (isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] === UPLOAD_ERR_OK) {
            if (!is_dir('uploads/students')) mkdir('uploads/students', 0777, true);
            $ext = pathinfo($_FILES['student_photo']['name'], PATHINFO_EXTENSION);
            $photo_path = 'uploads/students/stu_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['student_photo']['tmp_name'], $photo_path);
        }
        
        $stmt = $conn->prepare("INSERT INTO students (first_name, middle_name, last_name, class_id, date_of_birth, gender, registration_number, qr_code_data, photo_path, school_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssisssssi', $fname, $mname, $lname, $class_id, $dob, $gender, $reg_num, $qr_data, $photo_path, $current_user['school_id']);
        if($stmt->execute()) {
            $dash_success = "Student enrolled successfully. Reg #: $reg_num";
        } else {
            $dash_error = 'Failed to enroll student.';
        }
    }
    
    if ($_POST['action'] === 'delete_student' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ? AND school_id = ?");
        $stmt->bind_param('ii', $id, $current_user['school_id']);
        $stmt->execute();
        $dash_success = 'Student record retired.';
    }

    if ($_POST['action'] === 'edit_student' && isset($_POST['id'], $_POST['first_name'])) {
        $id = (int)$_POST['id'];
        $fname = trim($_POST['first_name']);
        $mname = trim($_POST['middle_name'] ?? '');
        $lname = trim($_POST['last_name']);
        $class_id = (int)$_POST['class_id'];
        $dob = $_POST['dob'];
        $gender = $_POST['gender'];
        
        // Fetch old record for photo cleanup
        $old_stmt = $conn->prepare("SELECT photo_path FROM students WHERE id = ? AND school_id = ?");
        $old_stmt->bind_param('ii', $id, $current_user['school_id']);
        $old_stmt->execute();
        $old_data = $old_stmt->get_result()->fetch_assoc();
        
        $photo_path = $old_data['photo_path'] ?? null;
        if (isset($_FILES['student_photo']) && $_FILES['student_photo']['error'] === UPLOAD_ERR_OK) {
            if (!is_dir('uploads/students')) mkdir('uploads/students', 0777, true);
            if ($photo_path && file_exists($photo_path)) unlink($photo_path);
            
            $ext = pathinfo($_FILES['student_photo']['name'], PATHINFO_EXTENSION);
            $photo_path = 'uploads/students/stu_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['student_photo']['tmp_name'], $photo_path);
        }
        
        $stmt = $conn->prepare("UPDATE students SET first_name = ?, middle_name = ?, last_name = ?, class_id = ?, date_of_birth = ?, gender = ?, photo_path = ? WHERE id = ? AND school_id = ?");
        $stmt->bind_param('sssisssii', $fname, $mname, $lname, $class_id, $dob, $gender, $photo_path, $id, $current_user['school_id']);
        if ($stmt->execute()) {
            $dash_success = "Student Identity for $fname $lname updated successfully.";
        } else {
            $dash_error = "Institutional failure during student record reconciliation.";
        }
    }

    // Faculty Management
    if ($_POST['action'] === 'add_teacher' && isset($_POST['first_name'], $_POST['last_name'], $_POST['email'], $_POST['password'])) {
        $fname = trim($_POST['first_name']);
        $lname = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $gender = $_POST['gender'] ?? 'Male';
        $raw_pass = $_POST['password'];
        $pass = password_hash($raw_pass, PASSWORD_BCRYPT);
        $sid = (int)$current_user['school_id'];
        
        // Generate Staff ID
        $staff_id = 'STAFF-'.date('Y').'-'.strtoupper(substr(uniqid(), -5));
        
        $photo_path = null;
        if (isset($_FILES['teacher_photo']) && $_FILES['teacher_photo']['error'] === UPLOAD_ERR_OK) {
            if (!is_dir('uploads/teachers')) mkdir('uploads/teachers', 0777, true);
            $ext = pathinfo($_FILES['teacher_photo']['name'], PATHINFO_EXTENSION);
            $photo_path = 'uploads/teachers/tea_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['teacher_photo']['tmp_name'], $photo_path);
        }
        
        // Check if email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $dash_error = 'Conflict: Communication identifier (email) already formally registered.';
        } else {
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, temp_secret, role, school_id, registration_number, gender, photo_path, is_verified) VALUES (?, ?, ?, ?, ?, 'teacher', ?, ?, ?, ?, 1)");
            $stmt->bind_param('sssssisss', $fname, $lname, $email, $pass, $raw_pass, $sid, $staff_id, $gender, $photo_path);
            if ($stmt->execute()) {
                $dash_success = "Faculty Authorized: Staff ID $staff_id assigned.";
            } else {
                $dash_error = 'Failed to authorize faculty account.';
            }
        }
    }

    if ($_POST['action'] === 'edit_teacher') {
        $id = (int)$_POST['id'];
        $fn = trim($_POST['first_name']);
        $ln = trim($_POST['last_name']);
        $em = trim($_POST['email']);
        $gn = trim($_POST['gender']);
        $pw = $_POST['password'] ?? '';

        // Fetch old record for photo cleanup
        $old_stmt = $conn->prepare("SELECT photo_path FROM users WHERE id = ? AND school_id = ?");
        $old_stmt->bind_param('ii', $id, $current_user['school_id']);
        $old_stmt->execute();
        $old_data = $old_stmt->get_result()->fetch_assoc();

        $photo_path = $old_data['photo_path'] ?? null;
        if (isset($_FILES['teacher_photo']) && $_FILES['teacher_photo']['error'] === UPLOAD_ERR_OK) {
            if (!is_dir('uploads/teachers')) mkdir('uploads/teachers', 0777, true);
            
            // Delete old photo if it exists
            if ($photo_path && file_exists($photo_path)) unlink($photo_path);
            
            $ext = pathinfo($_FILES['teacher_photo']['name'], PATHINFO_EXTENSION);
            $photo_path = 'uploads/teachers/tea_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['teacher_photo']['tmp_name'], $photo_path);
        }

        $up_stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, gender = ?, photo_path = ? WHERE id = ? AND school_id = ?");
        $up_stmt->bind_param('sssssii', $fn, $ln, $em, $gn, $photo_path, $id, $current_user['school_id']);
        
        if ($up_stmt->execute()) {
            if (!empty($pw)) {
                $hpw = password_hash($pw, PASSWORD_DEFAULT);
                $p_stmt = $conn->prepare("UPDATE users SET password_hash = ?, temp_secret = ? WHERE id = ?");
                $p_stmt->bind_param('ssi', $hpw, $pw, $id);
                $p_stmt->execute();
            }
            $dash_success = "Faculty Record for $fn $ln has been successfully updated.";
        } else {
            $dash_error = "Institutional failure during faculty record reconciliation.";
        }
    }

    if ($_POST['action'] === 'delete_teacher' && isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        
        // Check if they have active assignments
        $check = $conn->prepare("SELECT COUNT(*) FROM class_subjects WHERE teacher_id = ?");
        $check->bind_param('i', $id);
        $check->execute();
        $count = $check->get_result()->fetch_row()[0];
        
        if ($count > 0) {
            $dash_error = "Safety Lock: Faculty member has $count active curriculum assignments. Reassign those assets before removal.";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'teacher' AND school_id = ?");
            $stmt->bind_param('ii', $id, $current_user['school_id']);
            $stmt->execute();
            $dash_success = 'Faculty record retired from the regional office.';
        }
    }

    if ($_POST['action'] === 'send_message' && isset($_POST['teacher_id'], $_POST['message'])) {
        $tid = (int)$_POST['teacher_id'];
        $msg = trim($_POST['message']);
        
        if ($msg) {
            $stmt = $conn->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, 'system', 'Message from Administration', ?)");
            $stmt->bind_param('is', $tid, $msg);
            if ($stmt->execute()) {
                $dash_success = 'Institutional directive securely dispatched to the selected Faculty member.';
            } else {
                $dash_error = 'Failed to transmit the communication packet.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= htmlspecialchars($current_user['theme_preference']) ?>" data-bs-theme="<?= htmlspecialchars($current_user['theme_preference']) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RollCall — Administrator Dashboard</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="shortcut icon" href="favicon.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/dashboard.css">
</head>
<body>

    <!-- ══ SIDEBAR ══ -->
    <aside class="sidebar d-flex flex-column" style="height: 100vh; position: fixed;">
        <div class="sidebar-brand">
            <div class="logo-icon bg-white">
                <img src="favicon.png" style="width: 100%; height: 100%; object-fit: contain;">
            </div>
            <span class="logo-text">RollCall.cm</span>
        </div>

        <ul class="sidebar-menu flex-grow-1 overflow-y-auto">
            <?php 
            $view = $_GET['view'] ?? 'overview'; 
            // Anti-delay Aliasing: Ensure instant resolution for legacy/alternate links
            if ($view === 'main') $view = 'overview';
            if ($view === 'classrooms') $view = 'classes';
            if ($view === 'id_cards') $view = 'id-cards';
            ?>
            <li><div class="menu-label">Academic Management</div></li>
            <li><a href="?view=overview" class="menu-item <?= $view === 'overview' ? 'active' : '' ?>"><i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span></a></li>
            <li><a href="?view=classes" class="menu-item <?= $view === 'classes' ? 'active' : '' ?>"><i class="bi bi-houses-fill"></i><span>Classrooms</span></a></li>
            <li><a href="?view=subjects" class="menu-item <?= $view === 'subjects' ? 'active' : '' ?>"><i class="bi bi-journal-check"></i><span>Subjects</span></a></li>
            
            <li><div class="menu-label">Staff & Students</div></li>
            <li><a href="?view=students" class="menu-item <?= $view === 'students' ? 'active' : '' ?>"><i class="bi bi-people-fill"></i><span>Students</span></a></li>
            <li><a href="?view=teachers" class="menu-item <?= $view === 'teachers' ? 'active' : '' ?>"><i class="bi bi-person-video3"></i><span>Teachers</span></a></li>
            <li><a href="?view=id-cards" class="menu-item <?= $view === 'id-cards' ? 'active' : '' ?>"><i class="bi bi-qr-code-scan"></i><span>ID Cards</span></a></li>

            <li><div class="menu-label">Notifications</div></li>
            <li><a href="messages.php" class="menu-item position-relative"><i class="bi bi-chat-right-text-fill"></i><span>Messages</span><span id="sidebar-msg-badge" style="display:none; position:absolute; right:15px; top:50%; transform:translateY(-50%); background:#ef4444; color:white; border-radius:9px; font-size:0.6rem; font-weight:700; min-width:18px; height:18px; align-items:center; justify-content:center; border:2px solid var(--sidebar-bg); padding:0 4px;"></span></a></li>
        </ul>
        
        <div class="sidebar-footer">
            <a href="auth.php?action=logout" class="menu-item text-danger py-3"><i class="bi bi-box-arrow-left fs-5"></i><span class="fw-bold">Sign Out System</span></a>
        </div>
    </aside>

    <!-- ══ MAIN ══ -->
    <main class="main-container">
        <nav class="top-nav">
                <div class="d-flex align-items-center gap-3">
                    <?php if($current_user['school_logo']): ?>
                        <div class="bg-white rounded-circle p-1 shadow-sm" style="width: 50px; height: 50px;">
                            <img src="<?= htmlspecialchars($current_user['school_logo']) ?>" style="width: 100%; height: 100%; object-fit: contain;">
                        </div>
                    <?php endif; ?>
                    <div>
                        <h1 class="fs-4 fw-bold mb-0"><?= htmlspecialchars($current_user['school_name'] ?? 'Regional Dashboard') ?></h1>
                        <p class="text-secondary small mb-0 fw-bold text-uppercase" style="letter-spacing: 1px; font-size: 0.65rem;">
                            <i class="bi bi-geo-alt-fill me-1"></i><?= htmlspecialchars($current_user['region'] . ' Province') ?> — 
                            <span class="text-primary italic">"<?= htmlspecialchars($current_user['motto'] ?? 'Excellence in Digitization') ?>"</span>
                        </p>
                    </div>
                </div>

            <div class="user-actions align-items-center">
                <!-- ═══ LIVE MESSAGE NOTIFICATION BADGE ════════════════════ -->
                <div class="dropdown me-2" id="msgDropdownWrapper">
                    <button class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold shadow-sm position-relative"
                            id="msgDropBtn" data-bs-toggle="dropdown" aria-expanded="false" style="min-width:52px;">
                        <i class="bi bi-chat-dots-fill me-1"></i>
                        <span id="nav-msg-badge"
                              style="display:none;position:absolute;top:-6px;right:-6px;
                                     background:#ef4444;color:#fff;border-radius:9px;
                                     padding:0 5px;height:18px;font-size:.6rem;font-weight:700;
                                     align-items:center;justify-content:center;
                                     border:2px solid #fff;min-width:18px;">
                        </span>
                    </button>
                    <!-- Dropdown: Conversation Previews -->
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-0"
                        id="msgDropMenu"
                        style="width:320px;border-radius:1rem;overflow:hidden;margin-top:.5rem!important;">
                        <li style="background:linear-gradient(135deg,#1e3a8a,#2563eb);padding:.85rem 1.1rem;">
                            <div style="color:white;font-weight:700;font-size:.9rem;">
                                <i class="bi bi-chat-right-dots-fill me-2"></i>Messages
                            </div>
                            <div style="color:rgba(255,255,255,.7);font-size:.72rem;">
                                Institutional Communication Hub
                            </div>
                        </li>
                        <div id="msgConvList" style="max-height:300px;overflow-y:auto;">
                            <li class="p-4 text-center text-muted" id="msgConvEmpty" style="font-size:.8rem;">
                                <i class="bi bi-inbox" style="font-size:1.5rem;display:block;margin-bottom:.4rem;opacity:.3;"></i>
                                Loading conversations...
                            </li>
                        </div>
                        <li style="border-top:1px solid #f1f5f9;">
                            <a href="messages.php"
                               class="d-block text-center py-2 text-primary fw-bold"
                               style="font-size:.8rem;text-decoration:none;">
                                Open Full Messaging Hub &rarr;
                            </a>
                        </li>
                    </ul>
                </div>
                <!-- Google Translate Module -->
                <script type="text/javascript">
                    function googleTranslateElementInit() {
                        new google.translate.TranslateElement({
                            pageLanguage: 'en',
                            includedLanguages: 'en,fr',
                            layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
                            autoDisplay: false
                        }, 'google_translate_element');
                    }
                </script>
                <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

                <form action="dashboard.php" method="POST" id="themeForm">
                    <input type="hidden" name="action" value="update_theme">
                    <input type="hidden" name="theme" value="<?= $current_user['theme_preference'] == 'dark' ? 'light' : 'dark' ?>">
                    <div class="theme-toggle" onclick="document.getElementById('themeForm').submit()">
                        <i class="bi bi-<?= $current_user['theme_preference'] == 'dark' ? 'sun' : 'moon-stars' ?>"></i>
                    </div>
                </form>

                <div class="user-profile" onclick="location.href='?view=profile'">
                    <div class="profile-img">
                        <?php if ($current_user['photo_path']): ?>
                            <img src="<?= htmlspecialchars($current_user['photo_path']) ?>" alt="Profile">
                        <?php else: ?>
                            <?= strtoupper(substr($current_user['first_name'], 0, 1)) ?>
                        <?php endif; ?>
                    </div>
                    <div class="d-none d-md-block">
                        <div style="font-size: 0.8rem; font-weight: 700; color: var(--text-main)"><?= htmlspecialchars($current_user['first_name']) ?></div>
                        <div style="font-size: 0.65rem; color: var(--text-secondary)"><?= htmlspecialchars($current_user['school_name']) ?></div>
                    </div>
                </div>
            </div>
        </nav>

        <?php if ($dash_error): ?>
            <div class="alert mb-4" style="background:#fef2f2; border:1px solid #fee2e2; color:#b91c1c; padding:1.25rem; border-radius:0.75rem; font-size:0.875rem; display:flex; align-items:center; gap:0.75rem;">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?= htmlspecialchars($dash_error) ?>
            </div>
        <?php endif; ?>
        <?php if ($dash_success): ?>
            <div class="alert mb-4" style="background:#f0fdf4; border:1px solid #bbf7d0; color:#15803d; padding:1.25rem; border-radius:0.75rem; font-size:0.875rem; display:flex; align-items:center; gap:0.75rem;">
                <i class="bi bi-check-circle-fill"></i>
                <?= htmlspecialchars($dash_success) ?>
            </div>
        <?php endif; ?>

        <?php
        // $view already set earlier
        
        if ($needs_setup):
        ?>
            <div class="row min-vh-100 align-items-center justify-content-center p-4" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);">
                <div class="col-md-5">
                    <div class="card border-0 shadow-lg p-5 text-center overflow-hidden" style="border-radius: 2rem;">
                        <div class="bg-primary-subtle rounded-4 py-4 mb-4">
                            <i class="bi bi-gear-wide-connected text-primary display-3"></i>
                        </div>
                        <h2 class="fw-bold text-navy mb-3">Institutional Setup</h2>
                        <p class="text-secondary mb-5">Configure the current academic year to unlock your administrative dashboard.</p>
                        
                        <div class="text-start">
                            <form action="dashboard.php" method="POST">
                                <input type="hidden" name="action" value="setup_year">
                                
                                <div class="mb-4">
                                    <label class="form-label text-secondary small fw-bold text-uppercase">Academic Year Label</label>
                                    <input type="text" name="year_label" class="form-control rounded-3" placeholder="e.g., 2026-2027" required>
                                </div>
                                
                                <div class="row g-3 mb-4">
                                    <div class="col-6">
                                        <label class="form-label text-secondary small fw-bold text-uppercase">Start Date</label>
                                        <input type="date" name="start_date" class="form-control rounded-3" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label text-secondary small fw-bold text-uppercase">End Date</label>
                                        <input type="date" name="end_date" class="form-control rounded-3" required>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100 py-3 rounded-3 fw-bold shadow-sm">Save Configuration</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php
        elseif ($view === 'overview'):
            $s_count = $conn->query("SELECT COUNT(*) FROM students WHERE school_id = " . (int)$current_user['school_id'])->fetch_row()[0];
            $c_count = $conn->query("SELECT COUNT(*) FROM classes WHERE school_id = " . (int)$current_user['school_id'])->fetch_row()[0];
            $sub_count = $conn->query("SELECT COUNT(*) FROM subjects WHERE school_id = " . (int)$current_user['school_id'])->fetch_row()[0];
        ?>
            <div class="dashboard-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="color: #3b82f6; background: rgba(59, 130, 246, 0.1);"><i class="bi bi-people"></i></div>
                    <div class="stat-value"><?= $s_count ?></div>
                    <div class="stat-label">Enrolled Students</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: #059669; background: rgba(5, 150, 105, 0.1);">
                        <?php if($current_user['school_logo']): ?><img src="<?= $current_user['school_logo'] ?>" style="width:24px; height:24px; object-fit:contain;"><?php else: ?><i class="bi bi-shield-check"></i><?php endif; ?>
                    </div>
                    <div class="stat-value"><?= $c_count ?></div>
                    <div class="stat-label">Academic Classes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: #d97706; background: rgba(217, 119, 6, 0.1);"><i class="bi bi-journal-text"></i></div>
                    <div class="stat-value"><?= $sub_count ?></div>
                    <div class="stat-label">Total Subjects</div>
                </div>
            </div>
            
            <div class="row mt-5">
                <div class="col-lg-12">
                    <h5 class="fw-bold text-navy mb-4 d-flex align-items-center gap-2">
                        <i class="bi bi-bell-fill text-primary"></i> Regional Institutional Notifications
                    </h5>
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <?php
                        $notifs = $conn->query("SELECT * FROM notifications WHERE user_id = " . (int)$current_user['id'] . " ORDER BY created_at DESC LIMIT 8");
                        if ($notifs->num_rows > 0):
                            while($n = $notifs->fetch_assoc()):
                                $icon = ($n['type'] === 'info') ? 'bi-info-circle text-primary' : (($n['type'] === 'warning') ? 'bi-exclamation-triangle text-warning' : 'bi-x-circle text-danger');
                        ?>
                            <div class="d-flex gap-3 mb-4 last-mb-0 pb-3 border-bottom border-light">
                                <div class="fs-4"><i class="bi <?= $icon ?>"></i></div>
                                <div class="w-100">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="fw-bold small"><?= htmlspecialchars($n['title']) ?></div>
                                        <div class="text-muted" style="font-size: 0.7rem;"><?= date('d M Y, H:i', strtotime($n['created_at'])) ?></div>
                                    </div>
                                    <div class="small text-secondary mb-1"><?= $n['message'] // Links trusted in admin environment ?></div>
                                </div>
                            </div>
                        <?php endwhile; else: ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-mailbox fs-1 opacity-25"></i>
                                <p class="small mt-2">No institutional notifications currently active.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <style>
                .last-mb-0:last-child { margin-bottom: 0 !important; border-bottom: none !important; padding-bottom: 0 !important; }
            </style>

        <?php elseif ($view === 'classes'): ?>
            <?php include 'views/class_management.php'; ?>

        <?php elseif ($view === 'subjects'): ?>
            <?php include 'views/subject_management.php'; ?>

        <?php elseif ($view === 'students'): ?>
            <?php include 'views/student_management.php'; ?>

        <?php elseif ($view === 'teachers'): ?>
            <?php include 'views/teacher_management.php'; ?>

        <?php elseif ($view === 'class_details'): ?>
            <?php include 'views/class_details.php'; ?>

        <?php elseif ($view === 'id-cards'): ?>
            <div class="section-card mb-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="section-title mb-0"><i class="bi bi-person-badge"></i> ID Card Rendering Center</h2>
                    <form method="GET" class="d-flex gap-2">
                        <input type="hidden" name="view" value="id-cards">
                        <select name="class_id" class="form-select w-auto" onchange="this.form.submit()">
                            <option value="">Select a Classroom asset...</option>
                            <?php
                            $clss = $conn->query("SELECT id, name FROM classes WHERE school_id = " . (int)$current_user['school_id']);
                            while($c = $clss->fetch_assoc()):
                            ?>
                            <option value="<?= $c['id'] ?>" <?= (isset($_GET['class_id']) && $_GET['class_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </form>
                </div>

                <?php if (isset($_GET['class_id']) && !empty($_GET['class_id'])): 
                    $cid_c = (int)$_GET['class_id'];
                ?>
                    <div class="row g-4">
                        <?php
                        $students = $conn->query("SELECT s.*, c.name as class_name 
                                                 FROM students s 
                                                 JOIN classes c ON s.class_id = c.id 
                                                 WHERE s.class_id = $cid_c AND s.school_id = " . (int)$current_user['school_id']);
                        while ($st = $students->fetch_assoc()):
                            $qr_data = "https://portal.rollcall.cm/verify.php?id=" . $st['registration_number'];
                            $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($qr_data);
                        ?>
                        <div class="col-md-6 col-lg-4 d-flex justify-content-center">
                            <div class="id-card-item">
                                <div class="id-card-header">
                                    <div class="id-school-logo-top">
                                        <img src="favicon.png" style="width: 100%; height: 100%; object-fit: contain;">
                                    </div>
                                    <h2 class="id-school-name-top"><?= htmlspecialchars($current_user['school_name']) ?></h2>
                                    <p class="id-school-loc-top"><?= htmlspecialchars($current_user['region']) ?></p>
                                    <p class="id-school-contact-top">Institutional Identity Card</p>
                                    <div class="id-session-banner">Session - 2026 - 2027</div>
                                </div>

                                <div class="id-middle-section">
                                    <div class="id-qr-zone">
                                        <img src="<?= $qr_url ?>" alt="QR">
                                    </div>
                                    <div class="id-photo-zone">
                                        <?php if($st['photo_path']): ?><img src="<?= $st['photo_path'] ?>"><?php else: ?><div class="w-100 h-100 d-flex align-items-center justify-content-center bg-light text-muted"><i class="bi bi-person-fill fs-2"></i></div><?php endif; ?>
                                    </div>
                                </div>

                                    <h3 class="id-student-name-v3"><?= htmlspecialchars($st['first_name'] . ' ' . $st['middle_name'] . ' ' . $st['last_name']) ?></h3>

                                <div class="id-details-v3">
                                    <div class="id-row-v3"><span class="id-label-v3">ACAD. AREA:</span><span class="id-value-v3"><?= $st['class_name'] ?></span></div>
                                    <div class="id-row-v3"><span class="id-label-v3">DOB:</span><span class="id-value-v3"><?= date('d/m/Y', strtotime($st['date_of_birth'])) ?></span></div>
                                    
                                    <div class="id-grid-v3">
                                        <div class="id-grid-item-v3">
                                            <span class="id-grid-label-v3">ID NUMBER</span>
                                            <span class="id-grid-val-v3"><?= $st['registration_number'] ?></span>
                                        </div>
                                        <div class="id-grid-item-v3">
                                            <span class="id-grid-label-v3">GENDER</span>
                                            <span class="id-grid-val-v3"><?= strtoupper($st['gender']) ?></span>
                                        </div>
                                    </div>

                                    <div class="id-address-v3 text-muted text-center italic">
                                        <?= htmlspecialchars($current_user['location']) ?>
                                    </div>
                                </div>

                                <div class="id-card-footer-v3">
                                    <i class="bi bi-patch-check-fill text-success"></i>
                                    <span class="small fw-bold opacity-50">AUTHORIZED DOCUMENT</span>
                                    <i class="bi bi-qr-code text-primary"></i>
                                </div>

                                <div class="p-2 text-center bg-light border-top">
                                    <a href="generate_id_pdf.php?student_id=<?= $st['id'] ?>" target="_blank" class="btn btn-primary btn-sm w-100">
                                        <i class="bi bi-printer-fill me-1"></i> Print PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                        <?php if($students->num_rows === 0) echo '<div class="col-12 py-5 text-center text-secondary">No students enrolled in this classroom asset.</div>'; ?>
                    </div>
                <?php else: ?>
                    <div class="py-5 text-center text-secondary opacity-50">
                        <i class="bi bi-credit-card-2-front fs-1"></i>
                        <p class="mt-3">Select a classroom asset to begin high-fidelity identity rendering.</p>
                    </div>
                <?php endif; ?>
            </div>
            
        <?php elseif ($view === 'profile'): ?>
            <div class="row">
                <div class="col-md-6">
                    <div class="section-card">
                        <h2 class="section-title"><i class="bi bi-person-circle"></i> Administrator Profile</h2>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="upload_photo">
                            <div class="mb-4 text-center">
                                <div class="profile-img mx-auto mb-3" style="width: 120px; height: 120px; font-size: 3rem;">
                                    <?php if ($current_user['photo_path']): ?>
                                        <img src="<?= htmlspecialchars($current_user['photo_path']) ?>" alt="Profile">
                                    <?php else: ?>
                                        <?= strtoupper(substr($current_user['first_name'], 0, 1)) ?>
                                    <?php endif; ?>
                                </div>
                                <label class="btn btn-outline-primary btn-sm">
                                    Change Photo
                                    <input type="file" name="photo" hidden onchange="this.form.submit()">
                                </label>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Administrator Email</label>
                                <input type="email" class="form-control" value="<?= htmlspecialchars($current_user['email']) ?>" readonly>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="section-card">
                        <h2 class="section-title"><i class="bi bi-building"></i> Institutional Settings</h2>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_institutional">
                            <div class="mb-3">
                                <label class="form-label">School Name</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($current_user['school_name']) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Operation Region</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($current_user['region']) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Specific Location (Address)</label>
                                <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($current_user['location']) ?>" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">School Motto</label>
                                <textarea name="motto" class="form-control" rows="2" required><?= htmlspecialchars($current_user['motto']) ?></textarea>
                            </div>
                            <button type="submit" class="btn-auth w-100">Update Institutional Data</button>
                        </form>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="section-card">
                <p class="text-muted">Module [<?= $view ?>] interface is loading...</p>
            </div>
        <?php endif; ?>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // ═══ Live Message Badge Polling (Admin Dashboard) ══════════
    (function() {
        const topBadge    = document.getElementById('nav-msg-badge');
        const sideBadge   = document.getElementById('sidebar-msg-badge');
        const convList    = document.getElementById('msgConvList');
        const convEmpty   = document.getElementById('msgConvEmpty');

        function updateBadges(total) {
            const badges = [topBadge, sideBadge];
            badges.forEach(b => {
                if (!b) return;
                b.textContent = total > 99 ? '99+' : total;
                b.style.display = total > 0 ? 'inline-flex' : 'none';
            });
        }

        function pollStatus() {
            fetch('api/msg_status.php')
                .then(r => r.json())
                .then(data => {
                    updateBadges(data.unread_total || 0);
                });
        }

        function pollPreviews() {
            fetch('api/msg_poll.php')
                .then(r => r.json())
                .then(data => {
                    updateBadges(data.unread_total || 0);
                    
                    if (convList && data.conversations) {
                        if (data.conversations.length === 0) {
                            if (convEmpty) convEmpty.innerHTML = '<i class="bi bi-inbox" style="font-size:1.5rem;display:block;margin-bottom:.4rem;opacity:.3;"></i>No conversations yet.';
                            return;
                        }
                        if (convEmpty) convEmpty.style.display = 'none';

                        let html = '';
                        data.conversations.slice(0, 5).forEach(conv => {
                            const initials  = conv.name.split(' ').map(n=>n[0]).join('').toUpperCase().slice(0,2);
                            const unreadBl  = conv.unread > 0
                                ? `<span style="display:inline-flex;align-items:center;justify-content:center;background:#ef4444;color:white;border-radius:9px;padding:0 5px;height:18px;font-size:.6rem;font-weight:700;min-width:18px;">${conv.unread}</span>`
                                : '';
                            const photo     = conv.photo
                                ? `<img src="${conv.photo}" style="width:38px;height:38px;border-radius:10px;object-fit:cover;">`
                                : `<div style="width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#dbeafe,#bfdbfe);color:#1e3a8a;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;">${initials}</div>`;

                            html += `
                                <li style="border-bottom:1px solid #f8fafc;">
                                    <a href="messages.php?chat=${conv.user_id}"
                                       style="display:flex;align-items:center;gap:.75rem;padding:.75rem 1rem;text-decoration:none;color:inherit;transition:background .15s;"
                                       onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background=''">
                                        <div style="position:relative;flex-shrink:0;">${photo}</div>
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-weight:600;font-size:.82rem;color:#1e293b;">${conv.name}</div>
                                            <div style="font-size:.73rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${conv.last_msg}</div>
                                        </div>
                                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;flex-shrink:0;">
                                            ${unreadBl}
                                        </div>
                                    </a>
                                </li>`;
                        });
                        convList.innerHTML = html;
                    }
                })
                .catch(() => {});
        }

        pollPreviews(); // Initial full poll
        setInterval(pollStatus, 15000); // Lightweight status poll
        setInterval(pollPreviews, 60000); // Heavier preview poll
    })();
    </script>
</body>
</html>
