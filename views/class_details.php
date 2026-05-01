<!-- views/class_details.php - Structured Classroom Faculty Roster -->
<?php
$cid = (int)($_GET['class_id'] ?? 0);
$class_stmt = $conn->prepare("SELECT * FROM classes WHERE id = ? AND school_id = ?");
$class_stmt->bind_param('ii', $cid, $current_user['school_id']);
$class_stmt->execute();
$class_info = $class_stmt->get_result()->fetch_assoc();

if (!$class_info) {
    echo '<div class="alert alert-danger">Institutional Classroom Asset not found.</div>';
    return;
}

// Fetch Teachers assigned to this class with thier subjects
$roster_stmt = $conn->prepare("
    SELECT u.id as teacher_id, u.first_name, u.last_name, u.registration_number, u.photo_path, u.gender,
           GROUP_CONCAT(s.name SEPARATOR ', ') as subjects_taught
    FROM class_subjects cs
    JOIN users u ON cs.teacher_id = u.id
    JOIN subjects s ON cs.subject_id = s.id
    WHERE cs.class_id = ?
    GROUP BY u.id
    ORDER BY u.last_name ASC
");
$roster_stmt->bind_param('i', $cid);
$roster_stmt->execute();
$roster = $roster_stmt->get_result();
?>

<div class="row g-4 mb-5">
    <div class="col-12">
        <div class="section-card shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                <div>
                    <h4 class="fw-bold mb-1 text-navy">
                        <i class="bi bi-buildings-fill me-2 text-primary"></i>
                        Classroom Faculty Roster: <?= htmlspecialchars($class_info['name']) ?>
                    </h4>
                    <p class="text-secondary small mb-0">Regional Digital Infrastructure — Academic Year 2026</p>
                </div>
                <a href="?view=classes" class="btn btn-outline-secondary rounded-pill px-4">
                    <i class="bi bi-arrow-left me-2"></i>Exit Inspection
                </a>
            </div>

            <div class="row g-4">
                <?php if ($roster->num_rows > 0): ?>
                    <?php while($f = $roster->fetch_assoc()): ?>
                        <div class="col-xl-4 col-md-6">
                            <div class="p-4 border rounded-4 bg-white h-100 shadow-sm hover-lift transition">
                                <div class="d-flex align-items-start gap-3">
                                    <?php if ($f['photo_path']): ?>
                                        <div class="flex-shrink-0">
                                            <img src="<?= htmlspecialchars($f['photo_path']) ?>" 
                                                 class="rounded-3 shadow-sm" style="width: 80px; height: 100px; object-fit: cover; border: 3px solid #f1f5f9;">
                                        </div>
                                    <?php else: ?>
                                        <div class="flex-shrink-0 rounded-3 bg-light d-flex flex-column align-items-center justify-content-center text-secondary border border-dashed" 
                                             style="width: 80px; height: 100px;">
                                            <i class="bi bi-person-fill fs-2 opacity-25"></i>
                                            <div style="font-size: 0.6rem;" class="fw-bold text-uppercase mt-2">No Photo</div>
                                        </div>
                                    <?php endif; ?>

                                    <div class="flex-grow-1">
                                        <div class="badge bg-primary-subtle text-primary mb-2" style="font-size: 0.65rem; letter-spacing: 0.5px;">
                                            <?= htmlspecialchars($f['registration_number'] ?? 'PENDING') ?>
                                        </div>
                                        <h5 class="fw-bold mb-1 text-navy"><?= htmlspecialchars($f['first_name'] . ' ' . $f['last_name']) ?></h5>
                                        <div class="text-secondary small mb-3">
                                            <i class="bi bi-gender-ambiguous me-1"></i><?= htmlspecialchars($f['gender'] ?? 'M') ?> — Institutional Staff
                                        </div>
                                        
                                        <div class="bg-light p-2 rounded-3 border-start border-3 border-primary">
                                            <div class="text-secondary fw-bold text-uppercase mb-1" style="font-size: 0.55rem;">Curriculum Attribution</div>
                                            <div class="small fw-bold text-navy" style="line-height: 1.2;">
                                                <?= htmlspecialchars($f['subjects_taught']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center">
                                    <div class="d-flex gap-2">
                                        <a href="?view=teachers&edit_id=<?= $f['teacher_id'] ?>" class="btn btn-sm btn-link p-0 text-decoration-none text-primary fw-bold" style="font-size: 0.75rem;">Modify Record</a>
                                    </div>
                                    <span class="text-secondary" style="font-size: 0.65rem;"><i class="bi bi-shield-check text-success me-1"></i>Verified Identity</span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 py-5 text-center">
                        <div class="opacity-25 mb-3"><i class="bi bi-person-slash fs-1"></i></div>
                        <h5 class="text-secondary fw-bold">No High-Fidelity Faculty Assigned</h5>
                        <p class="text-secondary small mb-0">Use the curriculum management center to link subjects to faculty members for this classroom asset.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
