let currentUser = null;

function setActiveMenu(element) {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    element.classList.add('active');
}

function logout() {
    localStorage.removeItem('user');
    window.location.href = 'login.php';
}

function showDashboard() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-speedometer2"></i>
                Dashboard
            </h1>
            <p class="page-subtitle">Your attendance overview</p>
        </div>
        
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-door-open me-2"></i>Your Assigned Classes</h5>
            </div>
            <div class="card-body" id="classesGrid">
                <p class="text-muted text-center">Loading classes...</p>
            </div>
        </div>
    `;
    
    loadDashboardStats();
}

function loadDashboardStats() {
    fetch('api/supervisor.php?action=dashboard')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const stats = data.stats;
                document.getElementById('statsGrid').innerHTML = `
                    <div class="stat-card">
                        <div class="stat-icon primary"><i class="bi bi-door-open"></i></div>
                        <div class="stat-label">Assigned Classes</div>
                        <div class="stat-value">${stats.assigned_classes}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success"><i class="bi bi-mortarboard"></i></div>
                        <div class="stat-label">Total Students</div>
                        <div class="stat-value">${stats.total_students}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon warning"><i class="bi bi-check-circle"></i></div>
                        <div class="stat-label">Today Present</div>
                        <div class="stat-value">${stats.today_present}</div>
                    </div>
                `;
            }
        })
        .catch(error => console.error('Error:', error));
    
    loadAssignedClasses();
}

function loadAssignedClasses() {
    fetch('api/supervisor.php?action=assigned_classes')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.classes.length > 0) {
                const classesHtml = data.classes.map(cls => `
                    <div class="class-card" onclick="selectClass(${cls.id}, '${cls.name}')">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1">${cls.name}</h6>
                                <small class="text-muted">${cls.level}</small>
                            </div>
                            <span class="badge bg-primary">${cls.student_count} Students</span>
                        </div>
                    </div>
                `).join('');
                document.getElementById('classesGrid').innerHTML = classesHtml;
            } else {
                document.getElementById('classesGrid').innerHTML = '<p class="text-muted text-center">No classes assigned yet</p>';
            }
        })
        .catch(error => console.error('Error:', error));
}

function showClasses() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-door-open"></i>
                My Classes
            </h1>
            <p class="page-subtitle">Classes assigned to you</p>
        </div>
        
        <div id="classesContainer">
            <p class="text-muted text-center">Loading classes...</p>
        </div>
    `;
    
    fetch('api/supervisor.php?action=assigned_classes')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.classes.length > 0) {
                const classesHtml = data.classes.map(cls => `
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5>${cls.name}</h5>
                                    <p class="text-muted mb-0">${cls.level} • ${cls.student_count} Students</p>
                                </div>
                                <button class="btn btn-primary btn-sm" onclick="selectClass(${cls.id}, '${cls.name}')">
                                    <i class="bi bi-clipboard-check me-1"></i>Take Attendance
                                </button>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('classesContainer').innerHTML = classesHtml;
            } else {
                document.getElementById('classesContainer').innerHTML = '<p class="text-muted text-center">No classes assigned yet</p>';
            }
        })
        .catch(error => console.error('Error:', error));
}

function showAttendance() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-clipboard-check"></i>
                Take Attendance
            </h1>
            <p class="page-subtitle">Select a class to take attendance</p>
        </div>
        
        <div id="attendanceContainer">
            <p class="text-muted text-center">Loading classes...</p>
        </div>
    `;
    
    fetch('api/supervisor.php?action=assigned_classes')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.classes.length > 0) {
                const classesHtml = data.classes.map(cls => `
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">${cls.name}</h6>
                                    <small class="text-muted">${cls.level} • ${cls.student_count} Students</small>
                                </div>
                                <button class="btn btn-success" onclick="takeClassAttendance(${cls.id}, '${cls.name}')">
                                    <i class="bi bi-play-circle me-1"></i>Start Attendance
                                </button>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('attendanceContainer').innerHTML = classesHtml;
            } else {
                document.getElementById('attendanceContainer').innerHTML = '<p class="text-muted text-center">No classes assigned yet</p>';
            }
        })
        .catch(error => console.error('Error:', error));
}

function showReports() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-file-earmark-pdf"></i>
                Reports
            </h1>
            <p class="page-subtitle">Attendance reports for your classes</p>
        </div>
        
        <div class="card">
            <div class="card-body">
                <p class="text-muted text-center">Reports feature coming soon</p>
            </div>
        </div>
    `;
}

function showSettings() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-gear"></i>
                Settings
            </h1>
            <p class="page-subtitle">Your profile and preferences</p>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Profile Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Name:</strong> <span id="settingsName">-</span></p>
                        <p><strong>Email:</strong> <span id="settingsEmail">-</span></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Role:</strong> Supervisor</p>
                        <p><strong>Status:</strong> <span class="badge bg-success">Active</span></p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    if (currentUser) {
        document.getElementById('settingsName').textContent = currentUser.first_name + ' ' + currentUser.last_name;
        document.getElementById('settingsEmail').textContent = currentUser.email;
    }
}

function selectClass(classId, className) {
    alert('Class selected: ' + className);
}

function takeClassAttendance(classId, className) {
    alert('Taking attendance for: ' + className);
}

window.addEventListener('load', function() {
    const user = localStorage.getItem('user');
    if (user) {
        currentUser = JSON.parse(user);
        document.getElementById('currentUser').textContent = currentUser.first_name + ' ' + currentUser.last_name;
    }
    showDashboard();
});
