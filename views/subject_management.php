<!-- views/subject_management.php - Modular Curriculum Asset Component -->
<?php include_once 'views/components/modals.php'; ?>

<div class="row g-4">
    <!-- ══ ADD SUBJECT & SELECTION ══ -->
    <div class="col-lg-4">
        <div class="section-card shadow-sm border-0 mb-4" style="background: var(--bg-card); border-radius: 20px;">
            <h5 class="fw-bold mb-4 text-primary"><i class="bi bi-journal-plus me-2"></i>Register Subject</h5>
            <form method="POST">
                <input type="hidden" name="action" value="add_subject">
                <div class="mb-3">
                    <label class="form-label text-secondary small text-uppercase fw-bold">Subject Title</label>
                    <input type="text" name="name" class="form-control rounded-3" required placeholder="e.g. Pure Mathematics">
                </div>
                <div class="mb-3">
                    <label class="form-label text-secondary small text-uppercase fw-bold">Internal Reference Code</label>
                    <input type="text" name="code" class="form-control rounded-3" required placeholder="e.g. PMAT-001">
                </div>
                <div class="mb-4">
                    <label class="form-label text-secondary small text-uppercase fw-bold">Initial Classroom Link</label>
                    <select name="class_id" class="form-select rounded-3 shadow-sm" required>
                        <option value="">Link to Class...</option>
                        <?php
                        $clss = $conn->query("SELECT id, name FROM classes WHERE school_id = " . (int)$current_user['school_id'] . " ORDER BY name ASC");
                        while($c = $clss->fetch_assoc()) echo "<option value='{$c['id']}'>{$c['name']}</option>";
                        ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-4 shadow-sm transition hover-lift">
                    <i class="bi bi-journal-check me-2"></i>Authorize Curriculum Asset
                </button>
            </form>
        </div>

        <div class="section-card shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
            <h5 class="fw-bold mb-3 text-navy"><i class="bi bi-search me-2 text-primary"></i>Subject Selection</h5>
            <form method="GET">
                <input type="hidden" name="view" value="subjects">
                <select name="subject_id" class="form-select bg-light border-0 py-3 px-4 rounded-4 shadow-sm fw-bold" onchange="this.form.submit()" style="font-size: 0.9rem;">
                    <option value="">Select Curriculum Asset...</option>
                    <?php
                    $subs_list = $conn->query("SELECT id, name, code FROM subjects WHERE school_id = " . (int)$current_user['school_id'] . " ORDER BY name ASC");
                    while($sl = $subs_list->fetch_assoc()):
                    ?>
                    <option value="<?= $sl['id'] ?>" <?= (isset($_GET['subject_id']) && $_GET['subject_id'] == $sl['id']) ? 'selected' : '' ?>>
                        [<?= htmlspecialchars($sl['code']) ?>] <?= htmlspecialchars($sl['name']) ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
    </div>

    <!-- ══ SUBJECT PROFILE ══ -->
    <div class="col-lg-8">
        <?php if (isset($_GET['subject_id']) && !empty($_GET['subject_id'])): 
            $sid = (int)$_GET['subject_id'];
            $subj_data = $conn->query("SELECT * FROM subjects WHERE id = $sid AND school_id = " . (int)$current_user['school_id'])->fetch_assoc();
            if ($subj_data):
        ?>
            <div class="section-card shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                    <div>
                        <h4 class="fw-bold mb-1 text-navy">
                            <i class="bi bi-intersect text-primary me-2"></i>
                            Subject: <?= htmlspecialchars($subj_data['name']) ?>
                        </h4>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill fw-bold"><?= htmlspecialchars($subj_data['code']) ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-primary fw-bold rounded-pill px-4 shadow-sm transition hover-lift"
                                data-bs-toggle="modal" 
                                data-bs-target="#editSubjectModal"
                                data-id="<?= $sid ?>"
                                data-name="<?= htmlspecialchars($subj_data['name']) ?>"
                                data-code="<?= htmlspecialchars($subj_data['code']) ?>">
                            <i class="bi bi-pencil-square me-2"></i>Recalibrate Asset
                        </button>
                        <button type="button" class="btn btn-outline-danger fw-bold rounded-pill px-4 shadow-sm transition hover-lift"
                                data-bs-toggle="modal"
                                data-bs-target="#deleteConfirmModal"
                                data-action="delete_subject"
                                data-id="<?= $sid ?>"
                                data-title="Remove Subject Globally?"
                                data-subtitle="Danger: This will dismantle '<?= htmlspecialchars($subj_data['name']) ?>' from all classrooms and archive all linked academic performance data."
                                data-extra="Operational Audit: Curriculum re-mapping required post-deletion.">
                            <i class="bi bi-trash3-fill me-2 text-danger"></i>Retire Subject
                        </button>
                    </div>
                </div>

                <div class="mt-4">
                    <h6 class="text-secondary small fw-bold text-uppercase mb-3"><i class="bi bi-buildings-fill me-2"></i>Regional Institutional Distribution</h6>
                    <div class="table-responsive border rounded-4 bg-white p-2 shadow-sm">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr class="small text-secondary text-uppercase fw-bold">
                                    <th class="border-0 ps-3">Classroom Asset</th>
                                    <th class="border-0 text-center">Current Capacity</th>
                                    <th class="border-0">Assigned Staff Agent</th>
                                    <th class="border-0 text-end pe-3">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $linked = $conn->query("SELECT c.id as cid, c.name, cs.teacher_id, (SELECT COUNT(*) FROM students WHERE class_id = c.id) as stu_count FROM classes c JOIN class_subjects cs ON c.id = cs.class_id WHERE cs.subject_id = $sid AND c.school_id = " . (int)$current_user['school_id']);
                                if ($linked->num_rows > 0):
                                    while($l = $linked->fetch_assoc()):
                                ?>
                                <tr>
                                    <td class="small fw-bold ps-3 text-navy"><?= htmlspecialchars($l['name']) ?></td>
                                    <td class="text-center small"><span class="badge bg-light text-secondary"><?= $l['stu_count'] ?> Students</span></td>
                                    <td>
                                        <form method="POST" id="assignForm_<?= $l['cid'] ?>">
                                            <input type="hidden" name="action" value="assign_teacher">
                                            <input type="hidden" name="class_id" value="<?= $l['cid'] ?>">
                                            <input type="hidden" name="subject_id" value="<?= $sid ?>">
                                            <select name="teacher_id" class="form-select form-select-sm rounded-pill shadow-sm border-0 bg-light px-3" style="min-width: 180px;">
                                                <option value="">Unassigned</option>
                                                <?php
                                                $tea = $conn->query("SELECT id, first_name, last_name FROM users WHERE role = 'teacher' AND school_id = " . (int)$current_user['school_id'] . " ORDER BY last_name ASC");
                                                while($t = $tea->fetch_assoc()) {
                                                    $sel = ($l['teacher_id'] == $t['id']) ? 'selected' : '';
                                                    echo "<option value='{$t['id']}' $sel>{$t['first_name']} {$t['last_name']}</option>";
                                                }
                                                ?>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="submit" form="assignForm_<?= $l['cid'] ?>" class="btn btn-sm btn-outline-success fw-bold rounded-pill px-3 shadow-sm transition hover-lift">
                                            <i class="bi bi-save2 me-1"></i>Set Agent
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted small">No regional class assignments found for this curriculum.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; else: ?>
            <div class="section-card shadow-sm border-0 text-center py-5 d-flex flex-column align-items-center justify-content-center" style="background: var(--bg-card); border-radius: 20px; min-height: 400px;">
                <div class="bg-success-subtle rounded-circle p-4 mb-3 shadow-sm">
                    <i class="bi bi-journal-check fs-1 text-success"></i>
                </div>
                <h5 class="fw-bold text-navy">Curriculum Management Center</h5>
                <p class="text-secondary small mb-0 px-5">Select a curriculum subject from the left panel to visual its academic footprint and assign faculty agents across the campus.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ══ MODIFY SUBJECT MODAL ══ -->
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-navy"><i class="bi bi-pencil-square text-primary me-2"></i>Modify Curriculum Asset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="edit_subject">
                    <input type="hidden" name="id" id="edit_sub_id">
                    
                    <div class="mb-3">
                        <label class="form-label text-secondary small text-uppercase fw-bold">Academic Title</label>
                        <input type="text" name="name" id="edit_sub_name" class="form-control rounded-3 shadow-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label text-secondary small text-uppercase fw-bold">Internal Code</label>
                        <input type="text" name="code" id="edit_sub_code" class="form-control rounded-3 shadow-sm" required>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 gap-2">
                    <button type="button" class="btn btn-light rounded-pill flex-grow-1 py-2 fw-bold" data-bs-dismiss="modal">Discard Modifications</button>
                    <button type="submit" class="btn btn-primary rounded-pill flex-grow-1 py-2 fw-bold shadow-sm transition hover-lift">Sync Regional Curriculum</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const editSubModal = document.getElementById('editSubjectModal');
    if (editSubModal) {
        editSubModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            editSubModal.querySelector('#edit_sub_id').value = button.getAttribute('data-id');
            editSubModal.querySelector('#edit_sub_name').value = button.getAttribute('data-name');
            editSubModal.querySelector('#edit_sub_code').value = button.getAttribute('data-code');
        });
    }
});
</script>
