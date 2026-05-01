<!-- views/teacher_management.php - Modular Faculty Lifecycle Component -->
<?php include 'views/components/modals.php'; ?>

<style>
.identity-frame {
    width: 120px;
    height: 140px;
    border: 3px solid #f1f5f9;
    border-radius: 12px;
    overflow: hidden;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
.identity-frame:hover {
    border-color: var(--bs-primary);
    transform: translateY(-2px);
}
.identity-frame img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.identity-frame i {
    font-size: 2rem;
    color: #cbd5e1;
}
.identity-frame .overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: rgba(15, 23, 42, 0.6);
    color: white;
    font-size: 0.65rem;
    padding: 4px;
    text-align: center;
    opacity: 0;
    transition: opacity 0.3s;
}
.identity-frame:hover .overlay { opacity: 1; }
</style>

<div class="row g-4">
    <!-- ══ TEACHER REGISTER ══ -->
    <div class="col-lg-4">
        <div class="section-card h-100 shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-person-badge-fill me-2"></i>
                    Authorize Faculty
                </h5>
            </div>

            <form method="POST" enctype="multipart/form-data" class="needs-validation">
                <input type="hidden" name="action" value="add_teacher">

                <div class="text-center mb-4 d-flex flex-column align-items-center">
                    <label class="form-label text-secondary small text-uppercase fw-bold mb-2">Institutional Identification</label>
                    <div class="identity-frame mb-2" onclick="document.getElementById('reg_photo').click()">
                        <img id="reg_preview" src="" style="display: none;">
                        <i class="bi bi-camera-fill" id="reg_icon"></i>
                        <div class="overlay fw-bold">SELECT PHOTO</div>
                    </div>
                    <input type="file" name="teacher_photo" id="reg_photo" class="d-none" accept="image/*" onchange="previewImage(this, 'reg_preview', 'reg_icon')">
                    <p class="text-muted" style="font-size: 0.65rem;">Passport-style photo recommended for ID cards.</p>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small text-uppercase fw-bold">First Name</label>
                        <input type="text" name="first_name" class="form-control rounded-3" required placeholder="Samuel">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small text-uppercase fw-bold">Last Name</label>
                        <input type="text" name="last_name" class="form-control rounded-3" required placeholder="Eto'o">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small text-uppercase fw-bold">Institutional Email</label>
                    <input type="email" name="email" class="form-control rounded-3" required placeholder="teacher@school.cm">
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small text-uppercase fw-bold">Gender Identifier</label>
                    <select name="gender" class="form-select rounded-3" required>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label text-secondary small text-uppercase fw-bold">Initial Credentials</label>
                    <div class="input-group shadow-sm">
                        <input type="password" name="password" id="facultyPassword" class="form-control rounded-start-3" required placeholder="········">
                        <button class="btn btn-outline-secondary border-start-0 rounded-end-3 bg-white" type="button" 
                                onclick="const p = document.getElementById('facultyPassword'); p.type = p.type === 'password' ? 'text' : 'password'; this.querySelector('i').classList.toggle('bi-eye'); this.querySelector('i').classList.toggle('bi-eye-slash');">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-4 shadow-sm transition hover-lift">
                    <i class="bi bi-cloud-check-fill me-2"></i>
                    Authorize Staff Agent
                </button>
            </form>
        </div>
    </div>

    <!-- ══ ACTIVE DIRECTORY ══ -->
    <div class="col-lg-8">
        <div class="section-card h-100 shadow-sm border-0" style="background: var(--bg-card); border-radius: 20px;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="fw-bold mb-0 text-navy">
                    <i class="bi bi-person-workspace me-2 text-primary"></i>
                    Academic Staff Ledger — <?= htmlspecialchars($current_user['school_name']) ?>
                </h5>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle custom-table">
                    <thead>
                        <tr class="small text-secondary text-uppercase fw-bold">
                            <th style="width: 60px;">#</th>
                            <th>High-Fidelity Identity</th>
                            <th>Staff ID & Contact</th>
                            <th>Assets</th>
                            <th class="text-end">Lifecycle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $tea_list = $conn->query("SELECT u.id, u.first_name, u.last_name, u.email, u.gender, u.registration_number, u.photo_path, u.temp_secret,
                                                (SELECT COUNT(*) FROM class_subjects WHERE teacher_id = u.id) as assignment_count 
                                                FROM users u 
                                                WHERE u.role = 'teacher' AND u.school_id = " . (int)$current_user['school_id'] . " 
                                                ORDER BY u.last_name ASC");
                        $idx = 1;
                        while($t = $tea_list->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?= $idx++ ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="staff-avatar-sm">
                                        <?php if($t['photo_path']): ?>
                                            <img src="<?= htmlspecialchars($t['photo_path']) ?>" class="rounded-circle shadow-sm" style="width: 44px; height: 44px; object-fit: cover; border: 2px solid white;">
                                        <?php else: ?>
                                            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center shadow-sm" style="width: 44px; height: 44px; border: 2px solid white;">
                                                <?= strtoupper(substr($t['first_name'], 0, 1)) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-navy"><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></div>
                                        <div class="text-secondary small fw-bold" style="font-size: 0.65rem;"><?= htmlspecialchars($t['gender'] ?? 'M') ?> — Regional Staff Agent</div>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                <div class="fw-bold text-primary"><?= htmlspecialchars($t['registration_number'] ?? 'PENDING') ?></div>
                                <div class="text-secondary opacity-75"><?= htmlspecialchars($t['email']) ?></div>
                            </td>
                            <td>
                                <span class="badge border border-primary-subtle text-primary px-3 py-1 bg-white rounded-pill shadow-sm" style="font-size: 0.7rem;">
                                    <?= $t['assignment_count'] ?> Assignments
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group shadow-sm rounded-pill overflow-hidden bg-white border">
                                    <button class="btn btn-sm btn-white border-0 px-3" 
                                            title="Modify Record"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editTeacherModal"
                                            data-id="<?= $t['id'] ?>"
                                            data-first="<?= htmlspecialchars($t['first_name']) ?>"
                                            data-last="<?= htmlspecialchars($t['last_name']) ?>"
                                            data-email="<?= htmlspecialchars($t['email']) ?>"
                                            data-gender="<?= htmlspecialchars($t['gender'] ?? 'Male') ?>"
                                            data-secret="<?= htmlspecialchars($t['temp_secret'] ?? '') ?>"
                                            data-photo="<?= htmlspecialchars($t['photo_path'] ?? '') ?>">
                                        <i class="bi bi-pencil-square text-primary"></i>
                                    </button>
                                    <a href="generate_staff_id_pdf.php?user_id=<?= $t['id'] ?>" target="_blank" class="btn btn-sm btn-white border-start border-0 px-3" title="Print credentials">
                                        <i class="bi bi-printer-fill text-success"></i>
                                    </a>
                                    <button class="btn btn-sm btn-white border-start border-0 px-3" 
                                            title="Send Direct Message"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#sendMessageModal"
                                            data-id="<?= $t['id'] ?>"
                                            data-name="<?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?>">
                                        <i class="bi bi-chat-square-text-fill text-info"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-white border-start border-0 px-3" 
                                            title="Retire Asset"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteConfirmModal"
                                            data-action="delete_teacher"
                                            data-id="<?= $t['id'] ?>"
                                            data-title="Retire Faculty Member?"
                                            data-subtitle="Are you sure you want to retire <?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?> from the regional office? This will remove all institutional access."
                                            data-extra="Safety Check: This faculty member has <?= $t['assignment_count'] ?> active curriculum assignments.">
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

<!-- ══ MODIFY STAFF MODAL ══ -->
<div class="modal fade" id="editTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-navy"><i class="bi bi-pencil-square text-primary me-2"></i>Modify Faculty Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="edit_teacher">
                    <input type="hidden" name="id" id="edit_id">
                    
                    <div class="text-center mb-4 d-flex flex-column align-items-center">
                        <div class="identity-frame mb-2" onclick="document.getElementById('edit_photo_file').click()">
                            <img id="edit_photo_preview" src="" style="display: none;">
                            <i class="bi bi-camera-fill" id="edit_photo_icon"></i>
                            <div class="overlay fw-bold text-uppercase">Update Photo</div>
                        </div>
                        <input type="file" name="teacher_photo" id="edit_photo_file" class="d-none" accept="image/*" onchange="previewImage(this, 'edit_photo_preview', 'edit_photo_icon')">
                        <div class="text-muted" style="font-size: 0.65rem;">Tap frame to upload institutional photo.</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label text-secondary small text-uppercase fw-bold">First Name</label>
                            <input type="text" name="first_name" id="edit_first" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Last Name</label>
                            <input type="text" name="last_name" id="edit_last" class="form-control rounded-3" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Institutional Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Gender Identifier</label>
                            <select name="gender" id="edit_gender" class="form-select rounded-3" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                        <div class="col-12 mt-4">
                            <label class="form-label text-secondary small text-uppercase fw-bold">Credential Override</label>
                            <div class="input-group shadow-sm">
                                <input type="password" name="password" id="edit_password" class="form-control rounded-start-3" placeholder="Leave blank to keep active">
                                <button class="btn btn-outline-secondary border-start-0 rounded-end-3 bg-white" type="button" 
                                        onclick="const p = document.getElementById('edit_password'); p.type = p.type === 'password' ? 'text' : 'password';">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-12 mt-3">
                            <label class="form-label text-secondary small text-uppercase fw-bold text-success"><i class="bi bi-unlock-fill me-1"></i> Assigned Baseline Password</label>
                            <input type="text" id="edit_secret" class="form-control rounded-3" readonly style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-weight: 700;" title="This is the password currently assigned to the faculty member.">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 p-4 gap-2">
                    <button type="button" class="btn btn-light rounded-pill flex-grow-1 py-2 fw-bold" data-bs-dismiss="modal">Discard Changes</button>
                    <button type="submit" class="btn btn-primary rounded-pill flex-grow-1 py-2 fw-bold shadow-sm transition hover-lift">Update Academic Identity</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══ SEND MESSAGE MODAL ══ -->
<div class="modal fade" id="sendMessageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px;">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h5 class="modal-title fw-bold text-navy"><i class="bi bi-chat-square-text-fill text-info me-2"></i>Direct Message</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="send_message">
                    <input type="hidden" name="teacher_id" id="msg_teacher_id">
                    <p class="text-secondary mb-3">Sending message to: <strong id="msg_target_name" class="text-navy"></strong></p>
                    <textarea name="message" class="form-control rounded-3" rows="4" required placeholder="Type your message here..."></textarea>
                </div>
                <div class="modal-footer border-0 pt-0 p-4 gap-2">
                    <button type="button" class="btn btn-light rounded-pill flex-grow-1 py-2 fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white rounded-pill flex-grow-1 py-2 fw-bold shadow-sm">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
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

document.addEventListener('DOMContentLoaded', function() {
    const editModalEl = document.getElementById('editTeacherModal');
    if (editModalEl) {
        const editModal = new bootstrap.Modal(editModalEl);
        
        function populateModal(data) {
            editModalEl.querySelector('#edit_id').value = data.id;
            editModalEl.querySelector('#edit_first').value = data.first;
            editModalEl.querySelector('#edit_last').value = data.last;
            editModalEl.querySelector('#edit_email').value = data.email;
            editModalEl.querySelector('#edit_gender').value = data.gender;
            editModalEl.querySelector('#edit_secret').value = data.secret ? data.secret : '•••••••• (Encrypted)';
            editModalEl.querySelector('#edit_password').value = '';

            const preview = editModalEl.querySelector('#edit_photo_preview');
            const icon = editModalEl.querySelector('#edit_photo_icon');
            if (data.photo) {
                preview.src = data.photo;
                preview.style.display = 'block';
                if (icon) icon.style.display = 'none';
            } else {
                preview.style.display = 'none';
                if (icon) icon.style.display = 'block';
            }
        }

        editModalEl.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            if (button) {
                const data = {
                    id: button.getAttribute('data-id'),
                    first: button.getAttribute('data-first'),
                    last: button.getAttribute('data-last'),
                    email: button.getAttribute('data-email'),
                    gender: button.getAttribute('data-gender'),
                    secret: button.getAttribute('data-secret'),
                    photo: button.getAttribute('data-photo')
                };
                populateModal(data);
            }
        });

        const urlParams = new URLSearchParams(window.location.search);
        const editId = urlParams.get('edit_id');
        if (editId) {
            const targetBtn = document.querySelector(`button[data-id="${editId}"]`);
            if (targetBtn) {
                const data = {
                    id: targetBtn.getAttribute('data-id'),
                    first: targetBtn.getAttribute('data-first'),
                    last: targetBtn.getAttribute('data-last'),
                    email: targetBtn.getAttribute('data-email'),
                    gender: targetBtn.getAttribute('data-gender'),
                    secret: targetBtn.getAttribute('data-secret'),
                    photo: targetBtn.getAttribute('data-photo')
                };
                populateModal(data);
                editModal.show();
            }
        }
    }
});
</script>
