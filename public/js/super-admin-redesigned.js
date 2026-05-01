// Authentication check
function checkAuth() {
    const user = JSON.parse(localStorage.getItem('user') || '{}');
    if (!user.id || user.role !== 'super_admin') {
        window.location.href = 'auth.php';
    }
    return user;
}

// Toggle notification panel
let notificationPanelOpen = false;
function showNotificationPanel() {
    const panel = document.getElementById('notificationPanel');
    notificationPanelOpen = !notificationPanelOpen;
    panel.style.display = notificationPanelOpen ? 'block' : 'none';
    
    if (notificationPanelOpen) {
        loadNotificationList();
    }
}

// Load notification list for panel
function loadNotificationList() {
    const container = document.getElementById('notificationList');
    
    fetch('api/admin_approval.php?action=pending_admins')
        .then(r => r.json())
        .then(data => {
            if (!data.success || !data.admins || data.admins.length === 0) {
                container.innerHTML = `
                    <div style="padding: 1.5rem; text-align: center; color: var(--text-muted);">
                        <i class="bi bi-check-circle" style="font-size: 2rem; color: var(--success); margin-bottom: 0.5rem;"></i>
                        <p style="margin: 0; font-size: 0.85rem;">No pending approvals</p>
                    </div>
                `;
                return;
            }
            
            let html = '';
            data.admins.slice(0, 5).forEach(admin => {
                const date = new Date(admin.created_at).toLocaleDateString();
                const adminId = parseInt(admin.id, 10);
                html += `
                    <div style="padding: 0.875rem 1rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 0.75rem;">
                        <div style="width: 36px; height: 36px; background: var(--bg-tertiary); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-building" style="color: var(--text-muted);"></i>
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <p style="margin: 0; font-size: 0.8rem; font-weight: 500; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${admin.school_name || 'New School'}</p>
                            <p style="margin: 0; font-size: 0.7rem; color: var(--text-muted);">${admin.email}</p>
                        </div>
                        <div style="display: flex; gap: 0.25rem;">
                            <button class="btn btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.7rem; background: var(--success); color: white; border: none; border-radius: 4px;" data-approve-id="${adminId}">
                                <i class="bi bi-check"></i>
                            </button>
                            <button class="btn btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.7rem; background: var(--danger); color: white; border: none; border-radius: 4px;" data-delete-id="${adminId}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            
            if (data.admins.length > 5) {
                html += `
                    <div style="padding: 0.75rem; text-align: center; background: var(--bg-secondary);">
                        <span style="font-size: 0.75rem; color: var(--text-muted);">+${data.admins.length - 5} more</span>
                    </div>
                `;
            }
            
            container.innerHTML = html;
            
            // Attach event listeners via delegation for notification panel buttons
            container.querySelectorAll('[data-approve-id]').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const id = parseInt(this.getAttribute('data-approve-id'), 10);
                    document.getElementById('notificationPanel').style.display = 'none';
                    notificationPanelOpen = false;
                    approveRequest(id);
                });
            });
            container.querySelectorAll('[data-delete-id]').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const id = parseInt(this.getAttribute('data-delete-id'), 10);
                    document.getElementById('notificationPanel').style.display = 'none';
                    notificationPanelOpen = false;
                    deleteRequest(id);
                });
            });
        })
        .catch(() => {
            container.innerHTML = `
                <div style="padding: 1.5rem; text-align: center; color: var(--gray-500);">
                    <i class="bi bi-exclamation-triangle" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>
                    <p style="margin: 0; font-size: 0.85rem;">Error loading notifications</p>
                </div>
            `;
        });
}

// Switch between sections
function switchSection(section, event) {
    if (event) {
        event.preventDefault();
    }

    // Hide all sections
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    
    // Remove active class from all nav links
    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));

    // Show selected section
    document.getElementById(section).classList.add('active');
    
    // Add active class to clicked nav link
    if (event) {
        event.target.closest('.nav-link').classList.add('active');
    }

    // Load data for specific sections
    if (section === 'codes') {
        loadCodes();
    } else if (section === 'settings') {
        loadSettings();
    } else if (section === 'approvals') {
        loadPendingAdmins();
    } else if (section === 'approved') {
        loadApprovedAdmins();
    } else if (section === 'rejected') {
        loadRejectedAdmins();
    } else if (section === 'schools') {
        loadAllSchools();
    } else if (section === 'teachers') {
        loadAllTeachers();
    }
}

// Load secret codes
function loadCodes() {
    fetch('api/manage_super_admin_codes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=list'
    })
    .then(r => r.json())
    .then(data => {
        const tbody = document.getElementById('codesTable');
        tbody.innerHTML = '';

        if (!data.success || !data.codes || data.codes.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No codes found</td></tr>';
            return;
        }

        data.codes.forEach(code => {
            const status = code.is_used 
                ? '<span class="badge badge-success">Used</span>' 
                : '<span class="badge badge-warning">Unused</span>';
            const usedBy = code.used_by_name ? `${code.used_by_name}<br><small style="color: #94a3b8;">${code.used_by_email}</small>` : '-';
            const usedAt = code.used_at ? new Date(code.used_at).toLocaleDateString() : '-';
            const created = new Date(code.created_at).toLocaleDateString();

            tbody.innerHTML += `
                <tr>
                    <td><code>${code.code}</code></td>
                    <td>${status}</td>
                    <td>${usedBy}</td>
                    <td>${usedAt}</td>
                    <td>${created}</td>
                </tr>
            `;
        });
    })
    .catch(() => showAlert('codesAlert', 'Error loading codes', 'error'));
}

// Load settings
function loadSettings() {
    const user = checkAuth();
    const fullName = (user.first_name || '') + ' ' + (user.last_name || '');
    
    const profileName = document.getElementById('profileName');
    const profileEmail = document.getElementById('profileEmail');
    
    if (profileName) profileName.textContent = fullName.trim() || 'Super Admin';
    if (profileEmail) profileEmail.textContent = user.email || '-';
    
    // Update nav user info with photo or initials
    const userInfo = document.getElementById('userInfoNav');
    if (userInfo) {
        if (user.photo_path) {
            userInfo.innerHTML = `
                <img src="${user.photo_path}" alt="User">
                <span class="user-name">${fullName.trim()}</span>
            `;
        } else {
            const initials = ((user.first_name?.charAt(0) || '') + (user.last_name?.charAt(0) || '')).toUpperCase();
            userInfo.innerHTML = `
                <div class="user-avatar">${initials || 'SA'}</div>
                <span class="user-name">${fullName.trim()}</span>
            `;
        }
    }
    
    // Load profile photo in settings
    const profilePhoto = document.getElementById('profilePhoto');
    if (profilePhoto && user.photo_path) {
        profilePhoto.innerHTML = `<img src="${user.photo_path}" alt="Profile">`;
    } else if (profilePhoto) {
        profilePhoto.innerHTML = '<i class="bi bi-person-circle"></i>';
    }
}

// Load pending admins with approve/delete buttons
function loadPendingAdmins() {
    const container = document.querySelector('#approvals .content-card');
    if (!container) return;
    
    container.innerHTML = '<p class="text-muted">Loading...</p>';
    
    fetch('api/admin_approval.php?action=pending_admins')
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                container.innerHTML = '<p class="text-danger">Error loading pending admins</p>';
                return;
            }
            
            if (!data.admins || data.admins.length === 0) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 3rem; color: var(--gray-500);">
                        <i class="bi bi-check-circle" style="font-size: 3rem; color: var(--success); margin-bottom: 1rem;"></i>
                        <p style="font-size: 1.1rem;">No pending admin approvals</p>
                        <p style="font-size: 0.9rem;">All school admin registrations have been reviewed.</p>
                    </div>
                `;
                return;
            }
            
            let html = '<div class="pending-admins-list">';
            
            data.admins.forEach(admin => {
                const createdDate = new Date(admin.created_at).toLocaleDateString() + ' ' + new Date(admin.created_at).toLocaleTimeString();
                const adminId = parseInt(admin.id, 10);
                html += `
                    <div class="admin-card" style="background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem;">
                            <div>
                                <h3 style="margin: 0 0 0.25rem 0; font-size: 1.1rem; color: var(--gray-900);">${admin.school_name || 'N/A'}</h3>
                                <p style="margin: 0; font-size: 0.85rem; color: var(--gray-500);">Requested: ${createdDate}</p>
                            </div>
                            <span class="badge" style="background: #fef3c7; color: #92400e; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.75rem; font-weight: 600;">PENDING</span>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <p style="margin: 0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--gray-500); font-weight: 600;">Email</p>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.9rem; color: var(--gray-800);">${admin.email}</p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--gray-500); font-weight: 600;">Education Type</p>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.9rem; color: var(--gray-800);">${admin.education_type || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--gray-500); font-weight: 600;">Region</p>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.9rem; color: var(--gray-800);">${admin.region || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--gray-500); font-weight: 600;">Phone</p>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.9rem; color: var(--gray-800);">${admin.school_phone || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--gray-500); font-weight: 600;">School Motto</p>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.9rem; color: var(--gray-800);">${admin.school_motto || 'N/A'}</p>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--gray-500); font-weight: 600;">Address</p>
                                <p style="margin: 0.25rem 0 0 0; font-size: 0.9rem; color: var(--gray-800);">${admin.school_address || 'N/A'}</p>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 0.5rem; border-top: 1px solid var(--gray-200); padding-top: 1rem;">
                            <button class="btn pending-approve-btn" style="flex: 1; background: var(--success); color: white; border: none; padding: 0.75rem; border-radius: 8px; font-weight: 600; cursor: pointer;" data-request-id="${adminId}">
                                <i class="bi bi-check-circle"></i> Approve
                            </button>
                            <button class="btn pending-reject-btn" style="flex: 1; background: var(--warning); color: white; border: none; padding: 0.75rem; border-radius: 8px; font-weight: 600; cursor: pointer;" data-request-id="${adminId}">
                                <i class="bi bi-x-circle"></i> Reject
                            </button>
                            <button class="btn pending-delete-btn" style="flex: 0.5; background: var(--gray-500); color: white; border: none; padding: 0.75rem; border-radius: 8px; font-weight: 600; cursor: pointer;" data-request-id="${adminId}" title="Delete permanently">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            
            html += '</div>';
            container.innerHTML = html;
            
            // Attach event listeners to approve/reject/delete buttons
            container.querySelectorAll('.pending-approve-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = parseInt(this.getAttribute('data-request-id'), 10);
                    if (id > 0) approveRequest(id);
                });
            });
            container.querySelectorAll('.pending-reject-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = parseInt(this.getAttribute('data-request-id'), 10);
                    if (id > 0) rejectRequest(id);
                });
            });
            container.querySelectorAll('.pending-delete-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const id = parseInt(this.getAttribute('data-request-id'), 10);
                    if (id > 0) deleteRequest(id);
                });
            });
        })
        .catch(() => {
            container.innerHTML = '<p class="text-danger">Error loading data</p>';
        });
}

// Load approved admins
function loadApprovedAdmins() {
    const container = document.querySelector('#approved .content-card');
    if (!container) return;
    
    container.innerHTML = '<p class="text-muted">Loading...</p>';
    
    fetch('api/admin_approval.php?action=approved_admins')
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                container.innerHTML = '<p class="text-danger">Error loading approved admins</p>';
                return;
            }
            
            if (!data.admins || data.admins.length === 0) {
                container.innerHTML = '<p class="text-muted">No approved admins</p>';
                return;
            }
            
            let html = '<div class="table-responsive">';
            html += '<table class="table table-hover">';
            html += '<thead><tr><th>Name</th><th>Email</th><th>School</th><th>Type</th><th>Approved Date</th></tr></thead>';
            html += '<tbody>';
            
            data.admins.forEach(admin => {
                const approvedDate = admin.updated_at ? new Date(admin.updated_at).toLocaleDateString() : 'N/A';
                html += '<tr>';
                html += `<td>${admin.first_name} ${admin.last_name}</td>`;
                html += `<td>${admin.email}</td>`;
                html += `<td>${admin.school_name || 'N/A'}</td>`;
                html += `<td>${admin.education_type || 'N/A'}</td>`;
                html += `<td>${approvedDate}</td>`;
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
            container.innerHTML = html;
        })
        .catch(() => {
            container.innerHTML = '<p class="text-danger">Error loading data</p>';
        });
}

// Load rejected admins
function loadRejectedAdmins() {
    const container = document.querySelector('#rejected .content-card');
    if (!container) return;
    
    container.innerHTML = '<p class="text-muted">Loading...</p>';
    
    fetch('api/admin_approval.php?action=rejected_admins')
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                container.innerHTML = '<p class="text-danger">Error loading rejected admins</p>';
                return;
            }
            
            if (!data.admins || data.admins.length === 0) {
                container.innerHTML = '<p class="text-muted">No rejected admin requests</p>';
                return;
            }
            
            let html = '<div class="table-responsive">';
            html += '<table class="table table-hover">';
            html += '<thead><tr><th>Email</th><th>School Name</th><th>Education Type</th><th>Region</th><th>Rejected Date</th></tr></thead>';
            html += '<tbody>';
            
            data.admins.forEach(admin => {
                const rejectedDate = admin.rejected_at ? new Date(admin.rejected_at).toLocaleDateString() : 'N/A';
                html += '<tr>';
                html += `<td>${admin.email}</td>`;
                html += `<td>${admin.school_name || 'N/A'}</td>`;
                html += `<td>${admin.education_type || 'N/A'}</td>`;
                html += `<td>${admin.region || 'N/A'}</td>`;
                html += `<td>${rejectedDate}</td>`;
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
            container.innerHTML = html;
        })
        .catch(() => {
            container.innerHTML = '<p class="text-danger">Error loading data</p>';
        });
}

// Load all schools for super admin
function loadAllSchools() {
    const container = document.querySelector('#schools .content-card');
    if (!container) return;
    
    fetch('api/super_admin.php?action=schools')
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                container.innerHTML = '<p class="text-danger">Error loading schools</p>';
                return;
            }
            
            if (!data.schools || data.schools.length === 0) {
                container.innerHTML = '<p class="text-muted">No schools registered</p>';
                return;
            }
            
            let html = '<div class="table-responsive">';
            html += '<table class="table table-hover">';
            html += '<thead><tr><th>School Name</th><th>Code</th><th>Education Type</th><th>Region</th><th>Admins</th><th>Students</th></tr></thead>';
            html += '<tbody>';
            
            data.schools.forEach(school => {
                html += '<tr>';
                html += `<td>${school.school_name || 'N/A'}</td>`;
                html += `<td>${school.code || 'N/A'}</td>`;
                html += `<td>${school.education_type || 'N/A'}</td>`;
                html += `<td>${school.region || 'N/A'}</td>`;
                html += `<td>${school.admin_count || 0}</td>`;
                html += `<td>${school.student_count || 0}</td>`;
                html += '</tr>';
            });
            
            html += '</tbody></table></div>';
            container.innerHTML = html;
        })
        .catch(() => {
            container.innerHTML = '<p class="text-danger">Error loading data</p>';
        });
}

// Load all teachers for super admin
function loadAllTeachers() {
    const container = document.querySelector('#teachers .content-card');
    if (!container) return;
    
    fetch('api/super_admin.php?action=teachers')
        .then(r => r.json())
        .then(data => {
            // Update total count
            const totalEl = document.getElementById('totalTeachers');
            if (totalEl && data.teachers) {
                totalEl.textContent = data.teachers.length;
            }
            
            const tableBody = document.querySelector('#teachersTable tbody');
            if (!tableBody) return;
            
            if (!data.success) {
                tableBody.innerHTML = '<tr><td colspan="5" class="text-danger">Error loading teachers</td></tr>';
                return;
            }
            
            if (!data.teachers || data.teachers.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="5" class="text-muted">No teachers found</td></tr>';
                return;
            }
            
            let html = '';
            data.teachers.forEach(teacher => {
                const statusBadge = teacher.status === 'active' 
                    ? '<span class="badge bg-success">Active</span>' 
                    : '<span class="badge bg-secondary">Inactive</span>';
                html += '<tr>';
                html += `<td>${teacher.first_name} ${teacher.last_name}</td>`;
                html += `<td>${teacher.email}</td>`;
                html += `<td>${teacher.school_name || 'N/A'}</td>`;
                html += `<td>${statusBadge}</td>`;
                html += `<td><button class="btn btn-sm btn-info" onclick="viewTeacher(${teacher.id})">View</button></td>`;
                html += '</tr>';
            });
            
            tableBody.innerHTML = html;
        })
        .catch(() => {
            const tableBody = document.querySelector('#teachersTable tbody');
            if (tableBody) {
                tableBody.innerHTML = '<tr><td colspan="5" class="text-danger">Error loading data</td></tr>';
            }
        });
}

// Approve request
function approveRequest(requestId) {
    if (!confirm('Are you sure you want to approve this admin registration? This will create the admin account and school in the database.')) return;
    
    const formData = new FormData();
    formData.append('action', 'approve_admin');
    formData.append('request_id', requestId);
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Admin approved successfully! Account has been created.');
            loadPendingAdmins(); // Refresh list
            loadAdminCounts(); // Update badges
        } else {
            alert(data.message || 'Error approving admin');
        }
    })
    .catch(() => alert('Error connecting to server'));
}

// Reject request
function rejectRequest(requestId) {
    if (!confirm('Are you sure you want to reject this admin registration?')) return;
    
    const formData = new FormData();
    formData.append('action', 'reject_admin');
    formData.append('request_id', requestId);
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('Admin rejected successfully!');
            loadPendingAdmins(); // Refresh list
            loadAdminCounts(); // Update badges
        } else {
            alert(data.message || 'Error rejecting admin');
        }
    })
    .catch(() => alert('Error connecting to server'));
}

// Delete request permanently
function deleteRequest(requestId) {
    const id = parseInt(requestId, 10);
    console.log('deleteRequest called:', { original: requestId, parsed: id });
    
    if (!id || isNaN(id) || id <= 0) {
        alert('Error: Invalid request ID (' + requestId + '). Please refresh the page and try again.');
        return;
    }
    
    if (!confirm('Are you sure you want to permanently delete this registration request? This action cannot be undone.')) {
        return;
    }
    
    // Switch to FormData (more robust default for most PHP configs)
    const formData = new FormData();
    formData.append('action', 'delete_admin');
    formData.append('request_id', id);
    
    // Send ID in BOTH body and URL as fallback for non-standard server configs
    fetch('api/admin_approval.php?id=' + id, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Request deleted successfully!');
            loadPendingAdmins();
            loadAdminCounts();
        } else {
            console.error('Delete failed:', data);
            const debugStr = data.debug ? '\n\nDebug Info: ' + JSON.stringify(data.debug) : '';
            alert((data.message || 'Error deleting request') + debugStr);
        }
    })
    .catch(error => {
        console.error('Network/request error:', error);
        alert('Error connecting to server. Please try again.');
    });
}

// Event delegation removed - using inline onclick handlers instead

// Upload profile photo
function uploadPhoto(event) {
    const file = event.target.files[0];
    if (!file) return;

    if (file.size > 2 * 1024 * 1024) {
        showAlert('settingsAlert', 'File size must be less than 2MB', 'error');
        return;
    }

    const formData = new FormData();
    formData.append('photo', file);

    console.log('Attempting photo upload for super admin...');

    fetch('api/upload_super_admin_photo.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showAlert('settingsAlert', 'Photo uploaded successfully', 'success');
            
            const photoPath = data.photo_path;
            
            // Update profile photo in settings
            const profilePhoto = document.getElementById('profilePhoto');
            if (profilePhoto) {
                profilePhoto.innerHTML = `<img src="${photoPath}" alt="Profile">`;
            }
            
            // Update nav user info with photo
            const userInfo = document.getElementById('userInfoNav');
            const storedUser = JSON.parse(localStorage.getItem('user') || '{}');
            const fullName = (storedUser.first_name || '') + ' ' + (storedUser.last_name || '');
            
            if (userInfo) {
                userInfo.innerHTML = `
                    <img src="${photoPath}" alt="User">
                    <span class="user-name">${fullName.trim()}</span>
                `;
            }
            
            // Update local storage
            storedUser.photo_path = photoPath;
            localStorage.setItem('user', JSON.stringify(storedUser));
            
            // Also update PHP session
            fetch('api/update_user_photo.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'photo_path=' + encodeURIComponent(photoPath)
            }).then(() => {
                // Reload user profile to ensure consistency
                loadUserProfile();
            });
        } else {
            showAlert('settingsAlert', data.message || 'Upload failed', 'error');
        }
    })
    .catch(() => showAlert('settingsAlert', 'Error uploading photo', 'error'));
}

// Change password
function changePassword() {
    const newPassword = prompt('Enter new password (min 6 characters):');
    if (!newPassword || newPassword.length < 6) {
        showAlert('settingsAlert', 'Password must be at least 6 characters', 'error');
        return;
    }

    const confirmPassword = prompt('Confirm new password:');
    if (newPassword !== confirmPassword) {
        showAlert('settingsAlert', 'Passwords do not match', 'error');
        return;
    }

    const formData = new FormData();
    formData.append('new_password', newPassword);

    fetch('api/change_super_admin_password.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showAlert('settingsAlert', 'Password changed successfully', 'success');
        } else {
            showAlert('settingsAlert', data.message || 'Failed to change password', 'error');
        }
    })
    .catch(() => showAlert('settingsAlert', 'Error changing password', 'error'));
}

// Show alert message
function showAlert(id, message, type) {
    const alert = document.getElementById(id);
    alert.className = `alert alert-${type}`;
    alert.textContent = message;
    alert.style.display = 'block';
    setTimeout(() => alert.style.display = 'none', 5000);
}

// Logout
function logout() {
    localStorage.removeItem('user');
    window.location.href = 'auth.php';
}

// Load admin approval counts for badges (using lightweight endpoint)
function loadAdminCounts() {
    fetch('api/admin_approval.php?action=counts')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.counts) {
                // Update sidebar badges
                const pendingBadge = document.getElementById('pendingBadge');
                const approvedBadge = document.getElementById('approvedBadge');
                const rejectedBadge = document.getElementById('rejectedBadge');
                
                if (pendingBadge) {
                    pendingBadge.textContent = data.counts.pending;
                    pendingBadge.style.background = data.counts.pending > 0 ? 'var(--danger)' : 'var(--gray-400)';
                }
                
                if (approvedBadge) {
                    approvedBadge.textContent = data.counts.approved;
                }
                
                if (rejectedBadge) {
                    rejectedBadge.textContent = data.counts.rejected;
                }
                
                // Update notification bell
                const notificationBadge = document.getElementById('notificationBadge');
                if (notificationBadge) {
                    if (data.counts.pending > 0) {
                        notificationBadge.textContent = data.counts.pending;
                        notificationBadge.style.display = 'flex';
                    } else {
                        notificationBadge.style.display = 'none';
                    }
                }
            }
        })
        .catch(() => {});
}

// Poll for new pending approvals every 30 seconds
let pollInterval;
function startPolling() {
    pollInterval = setInterval(loadAdminCounts, 30000);
}

function stopPolling() {
    if (pollInterval) clearInterval(pollInterval);
}

// Theme Toggle
function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    
    if (newTheme === 'dark') {
        html.setAttribute('data-theme', 'dark');
        localStorage.setItem('theme', 'dark');
    } else {
        html.removeAttribute('data-theme');
        localStorage.setItem('theme', 'light');
    }
}

// Load user profile from server (to get latest photo)
function loadUserProfile() {
    return fetch('api/super_admin.php?action=profile')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.user) {
                const user = data.user;
                const fullName = (user.first_name || '') + ' ' + (user.last_name || '');
                
                // Update localStorage with latest user data
                const storedUser = JSON.parse(localStorage.getItem('user') || '{}');
                storedUser.first_name = user.first_name;
                storedUser.last_name = user.last_name;
                storedUser.email = user.email;
                storedUser.photo_path = user.photo_path;
                localStorage.setItem('user', JSON.stringify(storedUser));
                
                // Update nav user info with photo or initials
                const userInfo = document.getElementById('userInfoNav');
                if (userInfo) {
                    if (user.photo_path) {
                        userInfo.innerHTML = `
                            <img src="${user.photo_path}" alt="User">
                            <span class="user-name">${fullName.trim()}</span>
                        `;
                    } else {
                        const initials = ((user.first_name?.charAt(0) || '') + (user.last_name?.charAt(0) || '')).toUpperCase();
                        userInfo.innerHTML = `
                            <div class="user-avatar">${initials || 'SA'}</div>
                            <span class="user-name">${fullName.trim()}</span>
                        `;
                    }
                }
                
                // Update profile photo in settings
                const profilePhoto = document.getElementById('profilePhoto');
                if (profilePhoto) {
                    if (user.photo_path) {
                        profilePhoto.innerHTML = `<img src="${user.photo_path}" alt="Profile">`;
                    } else {
                        profilePhoto.innerHTML = '<i class="bi bi-person-circle"></i>';
                    }
                }
                
                // Update profile details
                const profileName = document.getElementById('profileName');
                const profileEmail = document.getElementById('profileEmail');
                if (profileName) profileName.textContent = fullName.trim() || 'Super Admin';
                if (profileEmail) profileEmail.textContent = user.email || '-';
                
                return user;
            }
            return null;
        })
        .catch(() => null);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    try {
        console.log('Super Admin Dashboard Initializing...');
        const user = checkAuth();
        
        // Load profile from server first (to get latest photo)
        loadUserProfile().then(() => {
            loadStats(); // Load overview stats
            loadSettings();
            loadAdminCounts(); // Load badge counts on page load
        }).catch(err => console.error('Profile loading error:', err));
        
        // Load theme from localStorage and apply
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        
        // Initialize all event listeners
        initEventListeners();
        
        startPolling(); // Start polling for new pending approvals
        
        // Stop polling when leaving page
        window.addEventListener('beforeunload', stopPolling);
        
        // Initial check for new registrations
        setTimeout(function() {
            fetch('api/admin_approval.php?action=counts')
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.counts) {
                        lastPendingCount = data.counts.pending;
                        if (data.counts.pending > 0) {
                            hasShownPopupThisSession = false;
                            fetchLatestPendingRegistration();
                        }
                    }
                }).catch(() => {});
        }, 1500);
    } catch (e) {
        console.error('Fatal initialization error:', e);
    }
});

// Load overview stats
function loadStats() {
    // Load schools count
    fetch('api/super_admin.php?action=schools')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.schools) {
                document.getElementById('totalSchools').textContent = data.schools.length;
            }
        });
    
    // Load admins count
    fetch('api/admin_approval.php?action=approved_admins')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.admins) {
                document.getElementById('totalAdmins').textContent = data.admins.length;
            }
        });
    
    // Load pending count
    fetch('api/admin_approval.php?action=pending_admins')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.admins) {
                document.getElementById('pendingApprovals').textContent = data.admins.length;
            }
        });
}

// Initialize event listeners
function initEventListeners() {
    // Nav links - use event delegation
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const section = this.getAttribute('data-section');
            switchSection(section);
        });
    });
    
    // Theme toggle
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }
    
    // Notification bell
    const notificationBell = document.getElementById('notificationBell');
    if (notificationBell) {
        notificationBell.addEventListener('click', function(e) {
            e.stopPropagation();
            showNotificationPanel();
        });
    }
    
    // Close notification panel when clicking outside
    document.addEventListener('click', function(e) {
        const panel = document.getElementById('notificationPanel');
        const bell = document.getElementById('notificationBell');
        if (panel && !panel.contains(e.target) && !bell.contains(e.target)) {
            panel.style.display = 'none';
            notificationPanelOpen = false;
        }
    });
    
    // View all notifications
    const viewAllNotifications = document.getElementById('viewAllNotifications');
    if (viewAllNotifications) {
        viewAllNotifications.addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('notificationPanel').style.display = 'none';
            notificationPanelOpen = false;
            switchSection('approvals');
        });
    }
    
    // Photo edit button
    const photoEditBtn = document.getElementById('photoEditBtn');
    if (photoEditBtn) {
        photoEditBtn.addEventListener('click', function() {
            document.getElementById('photoInput').click();
        });
    }
    
    // Photo input change
    const photoInput = document.getElementById('photoInput');
    if (photoInput) {
        photoInput.addEventListener('change', uploadPhoto);
    }
    
    // Upload zone click
    const uploadZone = document.getElementById('uploadZone');
    if (uploadZone) {
        uploadZone.addEventListener('click', function() {
            document.getElementById('photoInput').click();
        });
    }
    
    // Change password button
    const changePasswordBtn = document.getElementById('changePasswordBtn');
    if (changePasswordBtn) {
        changePasswordBtn.addEventListener('click', changePassword);
    }
    
    // Logout button
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', logout);
    }
    
    // Modal event listeners
    const closeModalBtn = document.getElementById('closeModalBtn');
    if (closeModalBtn) {
        closeModalBtn.addEventListener('click', closeNewRegModal);
    }
    
    const viewAllBtn = document.getElementById('viewAllBtn');
    if (viewAllBtn) {
        viewAllBtn.addEventListener('click', viewNewRegistrations);
    }
    
    // Close modal when clicking outside
    const modal = document.getElementById('newRegistrationModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeNewRegModal();
            }
        });
    }
}

// Modal functions
function showNewRegistrationModal(school, email, type, region) {
    const modal = document.getElementById('newRegistrationModal');
    if (!modal) return;
    
    document.getElementById('newRegSchool').textContent = school || 'N/A';
    document.getElementById('newRegEmail').textContent = email || 'N/A';
    document.getElementById('newRegType').textContent = type || 'N/A';
    document.getElementById('newRegRegion').textContent = region || 'N/A';
    modal.style.display = 'flex';
}

function closeNewRegModal() {
    const modal = document.getElementById('newRegistrationModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

function viewNewRegistrations() {
    closeNewRegModal();
    switchSection('approvals');
}

// Track for new registration popup
let lastPendingCount = 0;
let hasShownPopupThisSession = false;

// Check for new pending registrations
function checkForNewRegistrations() {
    fetch('api/admin_approval.php?action=counts')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.counts) {
                const currentPending = data.counts.pending;
                
                if (currentPending > lastPendingCount && lastPendingCount > 0) {
                    fetchLatestPendingRegistration();
                }
                
                lastPendingCount = currentPending;
            }
        })
        .catch(() => {});
}

function fetchLatestPendingRegistration() {
    if (hasShownPopupThisSession) return;
    
    fetch('api/admin_approval.php?action=pending_admins')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.admins && data.admins.length > 0) {
                const latest = data.admins[0];
                showNewRegistrationModal(
                    latest.school_name,
                    latest.email,
                    latest.education_type,
                    latest.region
                );
                hasShownPopupThisSession = true;
            }
        })
        .catch(() => {});
}


