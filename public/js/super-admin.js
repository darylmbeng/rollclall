// Authentication check
function checkAuth() {
    const user = JSON.parse(localStorage.getItem('user') || '{}');
    if (!user.id || user.role !== 'super_admin') {
        window.location.href = 'auth.php';
    }
    return user;
}

// Switch between sections
function switchSection(section) {
    document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.menu-item').forEach(m => m.classList.remove('active'));

    document.getElementById(section).classList.add('active');
    event.target.closest('.menu-item').classList.add('active');

    if (section === 'codes') loadCodes();
    if (section === 'settings') loadSettings();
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
            tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #8c959f;">No codes found</td></tr>';
            return;
        }

        data.codes.forEach(code => {
            const status = code.is_used 
                ? '<span class="badge badge-used">Used</span>' 
                : '<span class="badge badge-unused">Unused</span>';
            const usedBy = code.used_by_name ? `${code.used_by_name}<br><small style="color: #8c959f;">${code.used_by_email}</small>` : '-';
            const usedAt = code.used_at ? new Date(code.used_at).toLocaleDateString() : '-';
            const created = new Date(code.created_at).toLocaleDateString();

            tbody.innerHTML += `
                <tr>
                    <td><span class="code-text">${code.code}</span></td>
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
    document.getElementById('profileName').textContent = user.first_name + ' ' + user.last_name;
    document.getElementById('profileEmail').textContent = user.email;

    if (user.photo_path) {
        document.getElementById('profilePhoto').innerHTML = `<img src="${user.photo_path}" alt="Profile">`;
    }
}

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

    fetch('api/upload_super_admin_photo.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showAlert('settingsAlert', 'Photo uploaded successfully', 'success');
            document.getElementById('profilePhoto').innerHTML = `<img src="${data.photo_path}" alt="Profile">`;

            const user = JSON.parse(localStorage.getItem('user'));
            user.photo_path = data.photo_path;
            localStorage.setItem('user', JSON.stringify(user));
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

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    checkAuth();
});
