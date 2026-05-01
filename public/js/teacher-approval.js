// Teacher Approval Functions for School Admin Dashboard

let currentTeacherRequestId = null;

// Load pending teacher approvals
function loadTeacherApprovals() {
    fetch('api/school_admin.php?action=teacher_approvals')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayTeacherApprovals(data.requests);
                document.getElementById('pendingTeacherCount').textContent = data.requests.length;
            } else {
                document.getElementById('teacherApprovalsList').innerHTML = 
                    '<p class="text-danger">Error loading approvals</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('teacherApprovalsList').innerHTML = 
                '<p class="text-danger">Error loading approvals</p>';
        });
}

// Display teacher approvals in the list
function displayTeacherApprovals(requests) {
    const container = document.getElementById('teacherApprovalsList');
    
    if (!container) return;
    
    if (requests.length === 0) {
        container.innerHTML = '<p class="text-muted text-center">No pending teacher requests</p>';
        return;
    }
    
    let html = '<div class="list-group">';
    requests.forEach(request => {
        const date = new Date(request.created_at).toLocaleDateString();
        html += `
            <div class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" 
                 onclick="showTeacherApprovalModal(${request.id})" style="cursor: pointer;">
                <div>
                    <strong>${request.teacher_name}</strong><br>
                    <small class="text-muted">${request.email}</small><br>
                    <small class="text-muted">Subject: ${request.subject}</small>
                </div>
                <div class="text-end">
                    <small class="text-muted">${date}</small><br>
                    <span class="badge bg-warning">Pending</span>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    container.innerHTML = html;
}

// Show teacher approval modal with details
function showTeacherApprovalModal(requestId) {
    currentTeacherRequestId = requestId;
    
    fetch('api/school_admin.php?action=teacher_approvals')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const request = data.requests.find(r => r.id === requestId);
                if (request) {
                    const modalContent = document.getElementById('teacherApprovalDetails');
                    modalContent.innerHTML = `
                        <div class="text-center mb-3">
                            <i class="bi bi-person-circle" style="font-size: 48px;"></i>
                        </div>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td>${request.teacher_name}</td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td>${request.email}</td>
                            </tr>
                            <tr>
                                <td><strong>Subject:</strong></td>
                                <td>${request.subject}</td>
                            </tr>
                            <tr>
                                <td><strong>Phone:</strong></td>
                                <td>${request.phone || 'Not provided'}</td>
                            </tr>
                            <tr>
                                <td><strong>Requested:</strong></td>
                                <td>${new Date(request.created_at).toLocaleString()}</td>
                            </tr>
                        </table>
                    `;
                    
                    const modal = new bootstrap.Modal(document.getElementById('teacherApprovalModal'));
                    modal.show();
                }
            }
        });
}

// Approve teacher request
function approveTeacherRequest() {
    if (!currentTeacherRequestId) return;
    
    if (!confirm('Are you sure you want to approve this teacher request?')) return;
    
    const formData = new FormData();
    formData.append('action', 'approve');
    formData.append('request_id', currentTeacherRequestId);
    
    fetch('api/teacher_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Teacher account approved successfully!');
            bootstrap.Modal.getInstance(document.getElementById('teacherApprovalModal')).hide();
            loadTeacherApprovals();
            // Refresh teachers list if function exists
            if (typeof loadTeachers === 'function') {
                loadTeachers();
            }
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to approve teacher request');
    });
}

// Reject teacher request
function rejectTeacherRequest() {
    if (!currentTeacherRequestId) return;
    
    if (!confirm('Are you sure you want to reject this teacher request?')) return;
    
    const formData = new FormData();
    formData.append('action', 'reject');
    formData.append('request_id', currentTeacherRequestId);
    
    fetch('api/teacher_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Teacher request rejected');
            bootstrap.Modal.getInstance(document.getElementById('teacherApprovalModal')).hide();
            loadTeacherApprovals();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to reject teacher request');
    });
}

// Load pending teacher count for badge
function loadPendingTeacherCount() {
    fetch('api/school_admin.php?action=teacher_approvals&sub_action=count')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const badge = document.getElementById('pendingTeacherCount');
                if (badge) {
                    badge.textContent = data.count;
                    badge.style.display = data.count > 0 ? 'inline' : 'none';
                }
            }
        })
        .catch(error => {
            console.error('Error loading teacher count:', error);
        });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Only run if we're on admin dashboard
    if (document.getElementById('teacherApprovalsList')) {
        loadTeacherApprovals();
        loadPendingTeacherCount();
    }
});
