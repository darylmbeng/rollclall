<!-- views/class_management.php - Modular Classroom Asset Component -->
<?php include_once 'views/components/modals.php'; ?>

<div class="row g-4">
    <!-- ══ ADD CLASS & SELECTION ══ -->
    <div class="col-lg-4">
        <div class="section-card shadow-sm border-0 mb-4" style="background: var(--bg-card); border-radius: 20px;">
            <h5 class="fw-bold mb-4 text-primary"><i class="bi bi-plus-circle-fill me-2"></i>Register Classroom</h5>
            <form method="POST">
                <input type="hidden" name="action" value="add_class">
                <div class="mb-3">
                    <label class="form-label text-secondary small text-uppercase fw-bold">Class Name</label>
                    <input type="text" name="name" class="form-control rounded-3" required placeholder="e.g. Lower Sixth Science 1">
                </div>
                <div class="mb-4">
                    <label class="form-label text-secondary small text-uppercase fw-bold">Academic Level</label>
                    <select name="level" class="form-select rounded-3" required>
                        <option value="Primary">Primary Education</option>
                        <option value="Secondary (O-Level)">Secondary (O-Level)</option>
                        <option value="High School (A-Level)">High School (A-Level)</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-4 shadow-sm transition hover-lift">
                    <i class="bi bi-building-add me-2"></i>Authorize Classroom
                </button>
            </form>
        </div>

        <div class="section-card shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
            <h5 class="fw-bold mb-3 text-navy"><i class="bi bi-search me-2 text-primary"></i>Class Selection</h5>
            <form method="GET">
                <input type="hidden" name="view" value="classes">
                <select name="class_id" class="form-select bg-light border-0 py-3 px-4 rounded-4 shadow-sm fw-bold" onchange="this.form.submit()" style="font-size: 0.9rem;">
                    <option value="">Select Institutional Asset...</option>
                    <?php
                    $clss_list = $conn->query("SELECT id, name FROM classes WHERE school_id = " . (int)$current_user['school_id'] . " ORDER BY name ASC");
                    while($cl = $clss_list->fetch_assoc()):
                    ?>
                    <option value="<?= $cl['id'] ?>" <?= (isset($_GET['class_id']) && $_GET['class_id'] == $cl['id']) ? 'selected' : '' ?>>
                        [CLASS] <?= htmlspecialchars($cl['name']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
    </div>

    <!-- ══ CLASSROOM PROFILE ══ -->
    <div class="col-lg-8">
        <?php if (isset($_GET['class_id']) && !empty($_GET['class_id'])): 
            $cid = (int)$_GET['class_id'];
            $class_data = $conn->query("SELECT * FROM classes WHERE id = $cid AND school_id = " . (int)$current_user['school_id'])->fetch_assoc();
            if ($class_data):
        ?>
            <div class="section-card shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1 text-navy">
                            <i class="bi bi-info-circle-fill me-2 text-primary"></i>
                            Class Identifier: <?= htmlspecialchars($class_data['name']) ?>
                        </h4>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill"><?= htmlspecialchars($class_data['level']) ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary fw-bold rounded-pill px-4 shadow-sm transition hover-lift"
                                data-bs-toggle="modal" 
                                data-bs-target="#editClassModal"
                                data-id="<?= $cid ?>"
                                data-name="<?= htmlspecialchars($class_data['name']) ?>"
                                data-level="<?= htmlspecialchars($class_data['level']) ?>">
                            <i class="bi bi-pencil-square me-2"></i>Modify Asset
                        </button>
                        <button type="button" class="btn btn-outline-danger fw-bold rounded-pill px-4 shadow-sm transition hover-lift"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteConfirmModal"
                                data-action="delete_class"
                                data-id="<?= $cid ?>"
                                data-title="Retire Classroom Asset?"
                                data-subtitle="Warning: Removing '<?= htmlspecialchars($class_data['name']) ?>' will impact all linked student records and curriculum assignments."
                                data-extra="Safety Lock: System will audit enrollment before final deletion.">
                            <i class="bi bi-trash3-fill me-2"></i>Retire
                        </button>
                    </div>
                </div>

                <!-- ══ REUSING THE IN-LINE FACULTY & STUDENT LISTS ══ -->
                <div class="row g-4 mt-2">
                    <div class="col-lg-6">
                        <h6 class="text-secondary small fw-bold text-uppercase mb-3">Enrolled Student Roll</h6>
                        <div class="table-responsive border rounded-4 bg-white p-2 shadow-sm" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-hover table-sm mb-0">
                                <thead class="bg-light sticky-top">
                                    <tr><th class="small py-2 ps-2">NAME</th><th class="small py-2 border-start">MATRICULE</th></tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $stus = $conn->query("SELECT first_name, last_name, registration_number FROM students WHERE class_id = $cid ORDER BY last_name ASC");
                                    while($st = $stus->fetch_assoc()):
                                    ?>
                                    <tr>
                                        <td class="small fw-bold ps-2"><?= htmlspecialchars($st['first_name'] . ' ' . $st['last_name']) ?></td>
                                        <td class="small text-secondary border-start"><?= htmlspecialchars($st['registration_number']) ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <h6 class="text-secondary small fw-bold text-uppercase mb-3">Active Faculty Roster</h6>
                        <div class="list-group border rounded-4 bg-white p-2 shadow-sm" style="max-height: 400px; overflow-y: auto;">
                            <?php
                            $f_roster = $conn->query("SELECT u.first_name, u.last_name, u.photo_path FROM class_subjects cs JOIN users u ON cs.teacher_id = u.id WHERE cs.class_id = $cid GROUP BY u.id");
                            if ($f_roster->num_rows > 0):
                                while($f = $f_roster->fetch_assoc()):
                            ?>
                            <div class="list-group-item border-0 rounded-3 mb-2 bg-light p-2 d-flex align-items-center gap-3">
                                <?php if($f['photo_path']): ?>
                                    <img src="<?= htmlspecialchars($f['photo_path']) ?>" class="rounded-circle" style="width: 32px; height: 32px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; font-size: 0.6rem;">
                                        <?= strtoupper(substr($f['first_name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                                <span class="small fw-bold text-navy"><?= htmlspecialchars($f['first_name'] . ' ' . $f['last_name']) ?></span>
                            </div>
                            <?php endwhile; else: ?>
                            <div class="text-center py-4 small text-muted">No faculty assigned.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; else: ?>
            <div class="section-card shadow-sm border-0 text-center py-5 d-flex flex-column align-items-center justify-content-center" style="background: var(--bg-card); border-radius: 20px; min-height: 400px;">
                <div class="bg-primary-subtle rounded-circle p-4 mb-3 shadow-sm">
                    <i class="bi bi-buildings fs-1 text-primary"></i>
                </div>
                <h5 class="fw-bold text-navy">Classroom Management Center</h5>
                <p class="text-secondary small mb-0 px-5">Select a regional classroom asset from the left panel to inspect enrollment, curriculum, and faculty assignments.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ══ MODIFY CLASS MODAL ══ -->
<div class="modal fade" id="editClassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-navy"><i class="bi bi-pencil-square text-primary me-2"></i>Recalibrate Classroom Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="edit_class">
                    <input type="hidden" name="id" id="edit_cl_id">
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small text-uppercase fw-bold">Commercial Identifier</label>
                        <input type="text" name="name" id="edit_cl_name" class="form-control rounded-3 shadow-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-secondary small text-uppercase fw-bold">Academic Level</label>
                        <select name="level" id="edit_cl_level" class="form-select rounded-3 shadow-sm" required>
                            <option value="Primary">Primary Education</option>
                            <option value="Secondary (O-Level)">Secondary (O-Level)</option>
                            <option value="High School (A-Level)">High School (A-Level)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 gap-2">
                    <button type="button" class="btn btn-light rounded-pill flex-grow-1 py-2 fw-bold" data-bs-dismiss="modal">Discard Changes</button>
                    <button type="submit" class="btn btn-primary rounded-pill flex-grow-1 py-2 fw-bold shadow-sm transition hover-lift">Sync Regional Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editClModal = document.getElementById('editClassModal');
    if (editClModal) {
        editClModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            editClModal.querySelector('#edit_cl_id').value = button.getAttribute('data-id');
            editClModal.querySelector('#edit_cl_name').value = button.getAttribute('data-name');
            editClModal.querySelector('#edit_cl_level').value = button.getAttribute('data-level');
        });
    }
});
</script>
