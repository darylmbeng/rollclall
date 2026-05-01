<!-- views/student_management.php - Modular Student Lifecycle Component -->
<?php include_once 'views/components/modals.php'; ?>

<style>
/* Reusing identity frame from teachers for consistency */
.identity-frame-st {
    width: 100px;
    height: 120px;
    border: 3px solid #f1f5f9;
    border-radius: 12px;
    overflow: hidden;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.identity-frame-st img { width: 100%; height: 100%; object-fit: cover; }
.identity-frame-st i { font-size: 1.5rem; color: #cbd5e1; }
</style>

<div class="row g-4">
    <!-- ══ DIRECTORY FILTER & ENROLL TRIGGER ══ -->
    <div class="col-lg-3">
        <div class="section-card h-100 shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
            <h5 class="fw-bold mb-4 text-primary"><i class="bi bi-funnel me-2"></i>Directory Filter</h5>
            <form method="GET">
                <input type="hidden" name="view" value="students">
                <div class="mb-4">
                    <label class="form-label small text-secondary fw-bold text-uppercase">Academic Classroom</label>
                    <select name="class_id" class="form-select rounded-3 shadow-sm" onchange="this.form.submit()">
                        <option value="">All Students...</option>
                        <?php
                        $clss = $conn->query("SELECT id, name FROM classes WHERE school_id = " . (int)$current_user['school_id']);
                        while($c = $clss->fetch_assoc()):
                        ?>
                        <option value="<?= $c['id'] ?>" <?= (isset($_GET['class_id']) && $_GET['class_id'] == $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="button" class="btn btn-primary w-100 py-3 fw-bold rounded-4 shadow-sm transition hover-lift" data-bs-toggle="modal" data-bs-target="#enrollStudentModal">
                    <i class="bi bi-person-plus-fill me-2"></i>Enroll Student
                </button>
            </form>
        </div>
    </div>

    <!-- ══ STUDENT LEDGER ══ -->
    <div class="col-lg-9">
        <div class="section-card h-100 shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0 text-navy">
                    <i class="bi bi-mortarboard-fill me-2 text-primary"></i>
                    Student Population Ledger — Academic Year 2026
                </h5>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle custom-table">
                    <thead>
                        <tr class="small text-secondary text-uppercase fw-bold">
                            <th style="width: 60px;">Photo</th>
                            <th>Official Name</th>
                            <th>Matricule Number</th>
                            <th>Classroom Asset</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $cid_f = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
                        $sql_st = "SELECT s.*, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id WHERE s.school_id = " . (int)$current_user['school_id'];
                        if ($cid_f > 0) $sql_st .= " AND s.class_id = $cid_f";
                        $sql_st .= " ORDER BY s.last_name ASC";
                        
                        $st = $conn->query($sql_st);
                        while($row = $st->fetch_assoc()):
                        ?>
                        <tr>
                            <td>
                                <?php if($row['photo_path']): ?>
                                    <img src="<?= htmlspecialchars($row['photo_path']) ?>" class="rounded-3 shadow-sm border" style="width: 44px; height: 50px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light border rounded-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 50px;"><i class="bi bi-person text-secondary opacity-50"></i></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-bold text-navy"><?= htmlspecialchars($row['first_name'] . ' ' . $row['middle_name'] . ' ' . $row['last_name']) ?></div>
                                <div class="text-secondary" style="font-size: 0.65rem;"><i class="bi bi-calendar-event me-1"></i>DOB: <?= $row['date_of_birth'] ?></div>
                            </td>
                            <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1"><?= htmlspecialchars($row['registration_number']) ?></span></td>
                            <td><span class="badge bg-white text-secondary border px-3 py-1 shadow-sm"><?= htmlspecialchars($row['class_name'] ?? 'Unassigned') ?></span></td>
                            <td class="text-end">
                                <div class="btn-group shadow-sm rounded-pill overflow-hidden bg-white border">
                                    <button class="btn btn-sm btn-white border-0 px-3" 
                                            title="Modify Student"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editStudentModal"
                                            data-id="<?= $row['id'] ?>"
                                            data-first="<?= htmlspecialchars($row['first_name']) ?>"
                                            data-middle="<?= htmlspecialchars($row['middle_name']) ?>"
                                            data-last="<?= htmlspecialchars($row['last_name']) ?>"
                                            data-class="<?= $row['class_id'] ?>"
                                            data-dob="<?= $row['date_of_birth'] ?>"
                                            data-gender="<?= $row['gender'] ?>"
                                            data-photo="<?= htmlspecialchars($row['photo_path'] ?? '') ?>">
                                        <i class="bi bi-pencil-square text-primary"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-white border-start border-0 px-3" 
                                            title="Retire Student"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteConfirmModal"
                                            data-action="delete_student"
                                            data-id="<?= $row['id'] ?>"
                                            data-title="Retire Student Record?"
                                            data-subtitle="Are you sure you want to remove <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?> from the institutional ledger? This will invalidate thier ID card."
                                            data-extra="Proceed with caution: All attendance data for this student will be archived.">
                                        <i class="bi bi-trash-fill text-danger"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ══ ENROLL STUDENT MODAL ══ -->
<div class="modal fade" id="enrollStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-navy"><i class="bi bi-mortarboard-fill text-primary me-2"></i>Institutional Enrollment Form</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="add_student">
                    
                    <div class="row g-4 align-items-center mb-4">
                        <div class="col-md-3 d-flex flex-column align-items-center">
                            <div class="identity-frame-st mb-2" onclick="document.getElementById('st_reg_photo').click()">
                                <img id="st_reg_preview" src="" style="display: none;">
                                <i class="bi bi-camera-fill" id="st_reg_icon"></i>
                            </div>
                            <input type="file" name="student_photo" id="st_reg_photo" class="d-none" accept="image/*" onchange="previewImage(this, 'st_reg_preview', 'st_reg_icon')">
                            <span class="text-muted" style="font-size: 0.6rem;">Capture Photo</span>
                        </div>
                        <div class="col-md-9">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label text-secondary small text-uppercase fw-bold">First Name</label>
                                    <input type="text" name="first_name" class="form-control rounded-3" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-secondary small text-uppercase fw-bold">Middle Name</label>
                                    <input type="text" name="middle_name" class="form-control rounded-3">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-secondary small text-uppercase fw-bold">Last Name</label>
                                    <input type="text" name="last_name" class="form-control rounded-3" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Gender Identifier</label>
                            <select name="gender" class="form-select rounded-3" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Date of Birth</label>
                            <input type="date" name="dob" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Class Assignment</label>
                            <select name="class_id" class="form-select rounded-3" required>
                                <option value="">Target Class...</option>
                                <?php
                                $cle = $conn->query("SELECT id, name FROM classes WHERE school_id = " . (int)$current_user['school_id']);
                                while($c = $cle->fetch_assoc()) echo "<option value='{$c['id']}'>{$c['name']}</option>";
                                ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 gap-2">
                    <button type="button" class="btn btn-light rounded-pill flex-grow-1 py-2 fw-bold" data-bs-dismiss="modal">Cancel Procedure</button>
                    <button type="submit" class="btn btn-primary rounded-pill flex-grow-1 py-2 fw-bold shadow-sm transition hover-lift">Authorize Enrollment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══ MODIFY STUDENT MODAL ══ -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-navy"><i class="bi bi-pencil-square text-primary me-2"></i>Recalibrate Student Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="edit_student">
                    <input type="hidden" name="id" id="edit_st_id">
                    
                    <div class="row g-4 align-items-center mb-4">
                        <div class="col-md-3 d-flex flex-column align-items-center">
                            <div class="identity-frame-st mb-2" onclick="document.getElementById('st_edit_photo').click()">
                                <img id="st_edit_preview" src="" style="display: none;">
                                <i class="bi bi-camera-fill" id="st_edit_icon"></i>
                            </div>
                            <input type="file" name="student_photo" id="st_edit_photo" class="d-none" accept="image/*" onchange="previewImage(this, 'st_edit_preview', 'st_edit_icon')">
                            <span class="text-muted" style="font-size: 0.6rem;">Modify Photo</span>
                        </div>
                        <div class="col-md-9">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label text-secondary small text-uppercase fw-bold">First Name</label>
                                    <input type="text" name="first_name" id="edit_st_first" class="form-control rounded-3" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-secondary small text-uppercase fw-bold">Middle Name</label>
                                    <input type="text" name="middle_name" id="edit_st_middle" class="form-control rounded-3">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label text-secondary small text-uppercase fw-bold">Last Name</label>
                                    <input type="text" name="last_name" id="edit_st_last" class="form-control rounded-3" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Gender Identifier</label>
                            <select name="gender" id="edit_st_gender" class="form-select rounded-3" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Date of Birth</label>
                            <input type="date" name="dob" id="edit_st_dob" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Class Assignment</label>
                            <select name="class_id" id="edit_st_class" class="form-select rounded-3" required>
                                <?php
                                $cle2 = $conn->query("SELECT id, name FROM classes WHERE school_id = " . (int)$current_user['school_id']);
                                while($c = $cle2->fetch_assoc()) echo "<option value='{$c['id']}'>{$c['name']}</option>";
                                ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 gap-2">
                    <button type="button" class="btn btn-light rounded-pill flex-grow-1 py-2 fw-bold" data-bs-dismiss="modal">Discard Modification</button>
                    <button type="submit" class="btn btn-primary rounded-pill flex-grow-1 py-2 fw-bold shadow-sm transition hover-lift">Sync Profile Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Reusing prefix preview utility if not already defined globally
if (typeof previewImage !== 'function') {
    function previewImage(input, previewId, iconId) {
        const preview = document.getElementById(previewId);
        const icon = document.getElementById(iconId);
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                if (icon) icon.style.display = 'none';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const editStModal = document.getElementById('editStudentModal');
    if (editStModal) {
        editStModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            editStModal.querySelector('#edit_st_id').value = button.getAttribute('data-id');
            editStModal.querySelector('#edit_st_first').value = button.getAttribute('data-first');
            editStModal.querySelector('#edit_st_middle').value = button.getAttribute('data-middle');
            editStModal.querySelector('#edit_st_last').value = button.getAttribute('data-last');
            editStModal.querySelector('#edit_st_class').value = button.getAttribute('data-class');
            editStModal.querySelector('#edit_st_dob').value = button.getAttribute('data-dob');
            editStModal.querySelector('#edit_st_gender').value = button.getAttribute('data-gender');

            const photo = button.getAttribute('data-photo');
            const preview = editStModal.querySelector('#st_edit_preview');
            const icon = editStModal.querySelector('#st_edit_icon');
            if (photo) {
                preview.src = photo;
                preview.style.display = 'block';
                if (icon) icon.style.display = 'none';
            } else {
                preview.style.display = 'none';
                if (icon) icon.style.display = 'block';
            }
        });
    }
});
</script>
