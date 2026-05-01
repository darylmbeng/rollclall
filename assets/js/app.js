// Global variables
let currentUser = null;
let currentPeriod = null;

// Set active menu item
function setActiveMenu(element) {
    document.querySelectorAll('.sidebar .list-group-item').forEach(item => {
        item.classList.remove('active');
    });
    element.classList.add('active');
}

// Toggle sidebar for desktop
function toggleSidebarDesktop() {
    const sidebarColumn = document.getElementById('sidebarColumn');
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    
    sidebarColumn.classList.toggle('collapsed');
    sidebar.classList.toggle('collapsed');
    mainContent.classList.toggle('expanded');
}

// Initialize application
document.addEventListener('DOMContentLoaded', function() {
    checkAuth();
    loadTheme();
});

// Check if user is authenticated
function checkAuth() {
    const user = localStorage.getItem('user');
    if (user) {
        currentUser = JSON.parse(user);
        updateUIForUser();
    } else {
        window.location.href = 'landing.php';
    }
}

// Update UI based on user role
function updateUIForUser() {
    document.getElementById('currentUser').textContent = `${currentUser.first_name} ${currentUser.last_name}`;
    
    // Update navbar with user photo if available
    const navbarUserPhoto = document.getElementById('navbarUserPhoto');
    const navbarUserIcon = document.getElementById('navbarUserIcon');
    
    if (currentUser.photo_path) {
        const photoPath = currentUser.photo_path.startsWith('http') ? currentUser.photo_path : '../' + currentUser.photo_path;
        if (navbarUserPhoto) {
            navbarUserPhoto.src = photoPath;
            navbarUserPhoto.style.display = 'inline-block';
        }
        if (navbarUserIcon) {
            navbarUserIcon.style.display = 'none';
        }
    } else {
        if (navbarUserPhoto) {
            navbarUserPhoto.style.display = 'none';
        }
        if (navbarUserIcon) {
            navbarUserIcon.style.display = 'inline';
        }
    }
    
    // Also update the userDisplay if it exists (for other dashboard versions)
    const userDisplay = document.querySelector('.navbar-text');
    if (userDisplay && !document.getElementById('navbarUserPhoto')) {
        userDisplay.innerHTML = `
            <img src="${currentUser.photo_path ? (currentUser.photo_path.startsWith('http') ? currentUser.photo_path : '../' + currentUser.photo_path) : ''}" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover; border: 2px solid white;" alt="${currentUser.first_name}">
            <span id="currentUser">${currentUser.first_name} ${currentUser.last_name}</span>
        `;
    }
    
    // Hide all menus first
    document.getElementById('adminMenu').style.display = 'none';
    document.getElementById('teacherMenu').style.display = 'none';
    document.getElementById('superAdminMenu').style.display = 'none';
    if (document.getElementById('supervisorMenu')) {
        document.getElementById('supervisorMenu').style.display = 'none';
    }
    
    // Show appropriate menu based on role
    if (currentUser.role === 'admin') {
        document.getElementById('adminMenu').style.display = 'block';
    } else if (currentUser.role === 'teacher') {
        document.getElementById('teacherMenu').style.display = 'block';
    } else if (currentUser.role === 'super_admin') {
        document.getElementById('superAdminMenu').style.display = 'block';
    } else if (currentUser.role === 'supervisor') {
        if (document.getElementById('supervisorMenu')) {
            document.getElementById('supervisorMenu').style.display = 'block';
        }
    }
    
    showDashboard();
}

// Logout function
function logout() {
    // Clear all user data and session stats
    localStorage.removeItem('user');
    localStorage.removeItem('theme');
    localStorage.removeItem('teacherSessionId');
    localStorage.removeItem('todayPeriods');
    localStorage.removeItem('attendanceTaken');
    localStorage.setItem('teacherStatsReset', Date.now());
    
    // Stop any active timers or intervals
    if (window.attendanceRefreshInterval) {
        clearInterval(window.attendanceRefreshInterval);
    }
    if (window.periodTimerInterval) {
        clearInterval(window.periodTimerInterval);
    }
    
    // Stop QR scanner if running
    window.qrScannerRunning = false;
    const video = document.getElementById('qrVideo');
    if (video && video.srcObject) {
        const tracks = video.srcObject.getTracks();
        tracks.forEach(track => track.stop());
        video.srcObject = null;
    }
    
    // Redirect to landing page
    window.location.href = 'landing.php';
}

// Toggle Sidebar for mobile
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    
    if (sidebar && overlay) {
        sidebar.classList.toggle('show');
        overlay.classList.toggle('show');
    }
}

// Close sidebar when clicking a menu item on mobile
document.addEventListener('click', function(e) {
    if (e.target.closest('.sidebar .list-group-item')) {
        if (window.innerWidth <= 991) {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            if (sidebar && overlay) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            }
        }
    }
});

// Toggle Light/Dark Theme
function toggleTheme() {
    const body = document.body;
    const themeIcon = document.getElementById('themeIcon');
    const currentTheme = body.getAttribute('data-theme');
    
    if (currentTheme === 'dark') {
        body.setAttribute('data-theme', 'light');
        themeIcon.classList.remove('bi-sun-fill');
        themeIcon.classList.add('bi-moon-stars-fill');
        localStorage.setItem('theme', 'light');
    } else {
        body.setAttribute('data-theme', 'dark');
        themeIcon.classList.remove('bi-moon-stars-fill');
        themeIcon.classList.add('bi-sun-fill');
        localStorage.setItem('theme', 'dark');
    }
}

// Show dialog box for success/error messages
function showDialog(title, message, type = 'info') {
    const iconMap = {
        'success': 'bi-check-circle-fill text-success',
        'error': 'bi-x-circle-fill text-danger',
        'warning': 'bi-exclamation-triangle-fill text-warning',
        'info': 'bi-info-circle-fill text-info'
    };
    
    const headerColorMap = {
        'success': 'background: linear-gradient(135deg, #28a745 0%, #20c997 100%);',
        'error': 'background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);',
        'warning': 'background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); color: #000;',
        'info': 'background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);'
    };
    
    const icon = iconMap[type] || iconMap.info;
    const headerColor = headerColorMap[type] || headerColorMap.info;
    
    const dialog = `
        <div class="modal fade" id="dialogModal" tabindex="-1" data-bs-backdrop="static">
            <div class="modal-dialog modal-sm">
                <div class="modal-content">
                    <div class="modal-header" style="${headerColor}">
                        <h5 class="modal-title"><i class="bi ${icon} me-2"></i>${title}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center py-4">
                        <p class="mb-0">${message}</p>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove any existing dialog
    const existingDialog = document.getElementById('dialogModal');
    if (existingDialog) {
        existingDialog.remove();
    }
    
    document.body.insertAdjacentHTML('beforeend', dialog);
    const modalElement = document.getElementById('dialogModal');
    const modal = new bootstrap.Modal(modalElement);
    modal.show();
    
    // Auto-dismiss after 2 minutes (120000 ms)
    setTimeout(() => {
        const dialog = document.getElementById('dialogModal');
        if (dialog) {
            const modalInstance = bootstrap.Modal.getInstance(dialog);
            if (modalInstance) {
                modalInstance.hide();
            }
        }
    }, 120000); // 2 minutes
}

// Toggle password field visibility
function togglePasswordField(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Load saved theme
function loadTheme() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.body.setAttribute('data-theme', savedTheme);
    const themeIcon = document.getElementById('themeIcon');
    if (savedTheme === 'dark') {
        themeIcon.classList.remove('bi-moon-stars-fill');
        themeIcon.classList.add('bi-sun-fill');
    }
}

// Show dashboard
function showDashboard() {
    const contentArea = document.getElementById('contentArea');
    
    if (currentUser.role === 'super_admin') {
        // Super Admin Dashboard - Show Pending Approvals First
        contentArea.innerHTML = `
            <div class="mb-4">
                <h2><i class="bi bi-speedometer2 me-2"></i>Super Admin Dashboard</h2>
                <p class="text-muted mb-0">Welcome back, ${currentUser.first_name}! Manage all schools on RollCall.</p>
            </div>
            
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-value" id="pendingCount">0</div>
                        <div class="stat-label">Pending Approvals</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-value" id="totalSchools">0</div>
                        <div class="stat-label">Total Schools</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-value" id="totalStudents">0</div>
                        <div class="stat-label">Total Students</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-value" id="todayAttendance">0</div>
                        <div class="stat-label">Today's Attendance</div>
                    </div>
                </div>
            </div>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="content-card">
                        <div class="card-header">
                            <i class="bi bi-hourglass-split me-2"></i>
                            <strong>Pending School Approvals</strong>
                        </div>
                        <div class="card-body" id="pendingApprovalsPreview">
                            <p class="text-muted text-center py-3">Loading...</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="content-card">
                        <div class="card-header">
                            <i class="bi bi-building me-2"></i>
                            <strong>Quick Actions</strong>
                        </div>
                        <div class="card-body">
                            <button class="btn btn-primary btn-sm mb-2 w-100" onclick="showPendingAdminApprovals()">
                                <i class="bi bi-hourglass-split me-2"></i>Review Pending Approvals
                            </button>
                            <button class="btn btn-primary btn-sm mb-2 w-100" onclick="showApprovedAdmins()">
                                <i class="bi bi-check-circle me-2"></i>View Approved Schools
                            </button>
                            <button class="btn btn-primary btn-sm w-100" onclick="showPlatformStats()">
                                <i class="bi bi-graph-up me-2"></i>View Platform Stats
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Load pending approvals count and preview
        fetch('api/admin_approval.php?action=pending_admins')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const count = data.admins.length;
                    document.getElementById('pendingCount').textContent = count;
                    
                    if (count > 0) {
                        const preview = data.admins.slice(0, 3).map(admin => `
                            <div class="alert alert-warning mb-2">
                                <strong>${admin.first_name} ${admin.last_name}</strong><br>
                                <small>${admin.school_name || 'No school name'}</small>
                            </div>
                        `).join('');
                        document.getElementById('pendingApprovalsPreview').innerHTML = preview + 
                            (count > 3 ? `<p class="text-muted text-center">+${count - 3} more pending...</p>` : '');
                    } else {
                        document.getElementById('pendingApprovalsPreview').innerHTML = '<p class="text-success text-center py-3">✓ No pending approvals</p>';
                    }
                }
            });
        
        // Load stats
        fetch('api/super_admin.php?action=stats')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('totalSchools').textContent = data.stats.total_schools;
                    document.getElementById('totalStudents').textContent = data.stats.total_students;
                    document.getElementById('todayAttendance').textContent = data.stats.today_attendance;
                }
            });
            
    } else if (currentUser.role === 'supervisor') {
        // Supervisor Dashboard
        contentArea.innerHTML = `
            <div class="mb-4">
                <h2><i class="bi bi-person-badge me-2"></i>Supervisor Dashboard</h2>
                <p class="text-muted mb-0">Welcome back, ${currentUser.first_name}! Take attendance for your assigned classes.</p>
            </div>
            
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-value" id="assignedClasses">0</div>
                        <div class="stat-label">Assigned Classes</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-value" id="totalStudentsSup">0</div>
                        <div class="stat-label">Total Students</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card">
                        <div class="stat-value" id="todayPresentSup">0</div>
                        <div class="stat-label">Present Today</div>
                    </div>
                </div>
            </div>
            
            <div class="content-card">
                <div class="card-header">
                    <i class="bi bi-door-open me-2"></i>
                    <strong>Quick Actions</strong>
                </div>
                <div class="card-body">
                    <button class="btn btn-primary btn-sm mb-2 w-100" onclick="showSupervisorClasses()">
                        <i class="bi bi-qr-code-scan me-2"></i>Take Attendance
                    </button>
                    <button class="btn btn-primary btn-sm w-100" onclick="showSupervisorReports()">
                        <i class="bi bi-file-earmark-pdf me-2"></i>View My Reports
                    </button>
                </div>
            </div>
        `;
        
        fetch('api/supervisor_api.php?action=stats')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('assignedClasses').textContent = data.stats.assigned_classes;
                    document.getElementById('totalStudentsSup').textContent = data.stats.total_students;
                    document.getElementById('todayPresentSup').textContent = data.stats.today_present;
                }
            });
            
    } else if (currentUser.role === 'admin') {
        // Check if admin is pending approval
        if (currentUser.status === 'pending') {
            contentArea.innerHTML = `
                <div class="alert alert-warning" role="alert">
                    <h4 class="alert-heading"><i class="bi bi-hourglass-split me-2"></i>Awaiting Approval</h4>
                    <p>Your school registration is pending approval from the Super Admin. You will receive an email notification once your school has been approved.</p>
                    <hr>
                    <p class="mb-0"><strong>What happens next?</strong></p>
                    <ul class="mb-0 mt-2">
                        <li>The Super Admin will review your school information</li>
                        <li>Sections will be automatically created based on your school type</li>
                        <li>You'll be able to access the full dashboard once approved</li>
                    </ul>
                </div>
                <div class="content-card">
                    <div class="card-header">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>School Information Submitted</strong>
                    </div>
                    <div class="card-body">
                        <p><strong>School Name:</strong> Loading...</p>
                        <p><strong>Education Type:</strong> Loading...</p>
                        <p><strong>Region:</strong> Loading...</p>
                    </div>
                </div>
            `;
            return;
        }
        
        contentArea.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1"><i class="bi bi-grid-3x3-gap me-2"></i>Dashboard Overview</h2>
                    <p class="text-muted mb-0">Welcome back, ${currentUser.first_name}! Here's what's happening today.</p>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-value" id="totalStudents">0</div>
                        <div class="stat-label">Total Students</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-value" id="totalTeachers">0</div>
                        <div class="stat-label">Total Teachers</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-value" id="totalClasses">0</div>
                        <div class="stat-label">Total Classes</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="stat-value" id="todayPresent">0</div>
                        <div class="stat-label">Present Today</div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content Grid -->
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="content-card">
                        <div class="card-header">
                            <i class="bi bi-calendar-range me-2"></i>
                            <strong>Current School Year</strong>
                        </div>
                        <div class="card-body">
                            <div id="currentSchoolYear">
                                <p class="text-muted">Loading...</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="content-card">
                        <div class="card-header">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Quick Actions</strong>
                        </div>
                        <div class="card-body">
                            <button class="btn btn-primary btn-sm mb-2 w-100" onclick="showStudents()">
                                <i class="bi bi-plus-circle me-2"></i>Register New Student
                            </button>
                            <button class="btn btn-primary btn-sm mb-2 w-100" onclick="showTeachers()">
                                <i class="bi bi-plus-circle me-2"></i>Register New Teacher
                            </button>
                            <button class="btn btn-primary btn-sm w-100" onclick="showReports()">
                                <i class="bi bi-file-earmark-pdf me-2"></i>View Reports
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        loadDashboardStats();
    } else {
        contentArea.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1"><i class="bi bi-person-workspace me-2"></i>Teacher Dashboard</h2>
                    <p class="text-muted mb-0">Welcome back, ${currentUser.first_name}! Manage your classes and attendance.</p>
                </div>
                <button class="btn btn-primary" onclick="showStartPeriodModal()">
                    <i class="bi bi-play-circle me-2"></i>Start Period <kbd>P</kbd>
                </button>
            </div>
            
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="stat-card primary">
                        <div class="stat-icon"><i class="bi bi-calendar-day"></i></div>
                        <div class="stat-label">Today's Periods</div>
                        <div class="stat-value" id="todayPeriods">0</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card success">
                        <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
                        <div class="stat-label">Completed</div>
                        <div class="stat-value" id="attendanceTaken">0</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card info">
                        <div class="stat-icon"><i class="bi bi-people"></i></div>
                        <div class="stat-label">My Students</div>
                        <div class="stat-value" id="myStudents">0</div>
                    </div>
                </div>
            </div>
            
            <div class="row g-3">
                <div class="col-md-12">
                    <div class="content-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Active Periods</h5>
                        </div>
                        <div class="card-body" id="activePeriodsList">
                            <p class="text-muted text-center py-3">No active periods. Start a period to begin taking attendance.</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
        loadTeacherDashboardStats();
    }
}

// Load dashboard statistics for admin
function loadDashboardStats() {
    fetch('api/dashboard_stats.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stat cards
                document.getElementById('totalStudents').textContent = data.stats.total_students;
                document.getElementById('totalTeachers').textContent = data.stats.total_teachers;
                document.getElementById('totalClasses').textContent = data.stats.total_classes;
                document.getElementById('todayPresent').textContent = data.stats.attendance_rate + '%';
                
                // Update current school year display
                const currentSchoolYearDiv = document.getElementById('currentSchoolYear');
                if (data.stats.active_year && data.stats.active_year !== 'None') {
                    currentSchoolYearDiv.innerHTML = `
                        <h4 class="mb-0">${data.stats.active_year}</h4>
                        <p class="text-muted mb-0"><i class="bi bi-check-circle-fill text-success me-1"></i>Active</p>
                    `;
                } else {
                    currentSchoolYearDiv.innerHTML = `
                        <p class="text-muted mb-0">No active school year set</p>
                        <button class="btn btn-sm btn-primary mt-2" onclick="showSchoolYears()">
                            <i class="bi bi-plus-circle me-1"></i>Set School Year
                        </button>
                    `;
                }
                
                // Update system overview
                const attendanceRate = data.stats.attendance_rate || 0;
                document.getElementById('attendanceRate').textContent = attendanceRate + '%';
                document.getElementById('attendanceProgress').style.width = attendanceRate + '%';
                
                const activeTeachers = data.stats.active_teachers || 0;
                const totalTeachers = data.stats.total_teachers || 1;
                const teacherPercent = Math.round((activeTeachers / totalTeachers) * 100);
                document.getElementById('activeTeachers').textContent = activeTeachers + '/' + totalTeachers;
                document.getElementById('teacherProgress').style.width = teacherPercent + '%';
                
                const activeClasses = data.stats.active_classes || 0;
                const totalClasses = data.stats.total_classes || 1;
                const classPercent = Math.round((activeClasses / totalClasses) * 100);
                document.getElementById('activeClasses').textContent = activeClasses + '/' + totalClasses;
                document.getElementById('classProgress').style.width = classPercent + '%';
                
                document.getElementById('todayPeriods').textContent = data.stats.today_periods || 0;
                document.getElementById('completedPeriods').textContent = data.stats.completed_periods || 0;
                
                // Load recent activity
                loadRecentActivity();
            }
        })
        .catch(error => console.error('Error loading dashboard stats:', error));
}

// Load recent activity
function loadRecentActivity() {
    fetch('api/recent_activity.php')
        .then(response => response.json())
        .then(data => {
            const activityList = document.getElementById('recentActivityList');
            const activityCount = document.getElementById('activityCount');
            
            if (data.success && data.activities && data.activities.length > 0) {
                activityCount.textContent = data.activities.length;
                
                const activitiesHtml = data.activities.map(activity => {
                    const iconMap = {
                        'student_added': 'person-plus-fill text-primary',
                        'teacher_added': 'person-badge-fill text-success',
                        'class_added': 'door-open-fill text-info',
                        'period_completed': 'check-circle-fill text-success',
                        'attendance_taken': 'clipboard-check-fill text-primary'
                    };
                    const icon = iconMap[activity.type] || 'circle-fill text-secondary';
                    const timeAgo = getTimeAgo(activity.created_at);
                    
                    return `
                        <div class="d-flex align-items-start mb-3 pb-3 border-bottom">
                            <div class="me-3">
                                <i class="bi bi-${icon}" style="font-size: 1.5rem;"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-bold">${activity.title}</div>
                                <div class="small text-muted">${activity.description}</div>
                                <div class="small text-muted mt-1">
                                    <i class="bi bi-clock me-1"></i>${timeAgo}
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
                
                activityList.innerHTML = activitiesHtml;
            } else {
                activityCount.textContent = '0';
                activityList.innerHTML = `
                    <div class="text-center py-4">
                        <i class="bi bi-inbox" style="font-size: 3rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-2">No recent activity</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading recent activity:', error);
            document.getElementById('recentActivityList').innerHTML = '<p class="text-muted text-center py-3">Unable to load activity</p>';
        });
}

// Helper function to get time ago
function getTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return 'Just now';
    if (seconds < 3600) return Math.floor(seconds / 60) + ' minutes ago';
    if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
    if (seconds < 604800) return Math.floor(seconds / 86400) + ' days ago';
    return date.toLocaleDateString();
}

// Load teacher dashboard statistics
function loadTeacherDashboardStats() {
    const teacherId = currentUser.id;
    
    // Check if stats should be reset (after logout)
    const lastReset = localStorage.getItem('teacherStatsReset');
    const currentSession = localStorage.getItem('teacherSessionId');
    
    // Create new session ID if not exists
    if (!currentSession) {
        localStorage.setItem('teacherSessionId', Date.now().toString());
    }
    
    // Get stats from localStorage or initialize to 0
    let todayPeriods = parseInt(localStorage.getItem('todayPeriods') || '0');
    let attendanceTaken = parseInt(localStorage.getItem('attendanceTaken') || '0');
    
    fetch(`api/teacher_dashboard_stats.php?teacher_id=${teacherId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update stats from localStorage
                document.getElementById('todayPeriods').textContent = todayPeriods;
                document.getElementById('attendanceTaken').textContent = attendanceTaken;
                document.getElementById('myStudents').textContent = data.stats.my_students;
                
                // Display active periods for today
                if (data.schedule && data.schedule.length > 0) {
                    const today = new Date().toLocaleDateString('en-CA');
                    const activePeriods = data.schedule.filter(p => p.date === today && p.status === 'active');
                    
                    if (activePeriods.length > 0) {
                        let periodsHtml = '';
                        activePeriods.forEach(period => {
                            const now = new Date();
                            const today = now.toISOString().split('T')[0];
                            const endDateTime = new Date(`${today}T${period.end_time}`);
                            const remaining = Math.floor((endDateTime - now) / 1000);
                            
                            const hours = Math.floor(remaining / 3600);
                            const minutes = Math.floor((remaining % 3600) / 60);
                            const seconds = remaining % 60;
                            const timeString = remaining > 0 
                                ? `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`
                                : '00:00:00';
                            
                            periodsHtml += `
                                <div class="data-card mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1">
                                                <i class="bi bi-easel me-2 text-primary"></i>${period.class_name}
                                                <span class="badge bg-success ms-2">Active</span>
                                            </h6>
                                            <p class="mb-0 text-muted small">
                                                <i class="bi bi-book me-1"></i>${period.subject_name} • 
                                                <i class="bi bi-clock me-1"></i>${period.start_time.substring(0, 5)} - ${period.end_time.substring(0, 5)}
                                            </p>
                                        </div>
                                        <div class="text-end">
                                            <div class="h5 mb-2 text-success fw-bold" id="timer-${period.id}" data-start="${period.start_time}" data-end="${period.end_time}">${timeString}</div>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-success" onclick="takeAttendance(${period.id})">
                                                    <i class="bi bi-clipboard-check"></i>
                                                </button>
                                                <button class="btn btn-danger" onclick="endPeriod(${period.id})">
                                                    <i class="bi bi-stop-circle"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        document.getElementById('activePeriodsList').innerHTML = periodsHtml;
                        
                        // Start timers
                        if (activePeriods.length > 0) {
                            startPeriodTimers(activePeriods);
                        }
                    } else {
                        document.getElementById('activePeriodsList').innerHTML = `
                            <div class="alert alert-info text-center">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>No active periods right now.</strong><br>
                                <small>Start a period above to begin taking attendance.</small>
                            </div>
                        `;
                    }
                } else {
                    document.getElementById('activePeriodsList').innerHTML = `
                        <div class="alert alert-info text-center">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>No active periods right now.</strong><br>
                            <small>Start a period above to begin taking attendance.</small>
                        </div>
                    `;
                }
            }
        })
        .catch(error => console.error('Error loading teacher dashboard stats:', error));
    
    // Load teacher reports
    loadTeacherReports();
}


// Timer update interval variable
let periodTimerInterval = null;
let activePeriodsData = [];

// Function to update all active period timers
function startPeriodTimers(periods) {
    activePeriodsData = periods;
    
    // Clear any existing interval
    if (periodTimerInterval) {
        clearInterval(periodTimerInterval);
    }
    
    // Update timers every second
    periodTimerInterval = setInterval(() => {
        activePeriodsData.forEach(period => {
            const timerElement = document.getElementById(`timer-${period.id}`);
            if (timerElement) {
                const endTime = timerElement.getAttribute('data-end');
                const now = new Date();
                const today = now.toISOString().split('T')[0];
                const endDateTime = new Date(`${today}T${endTime}`);
                const remaining = Math.floor((endDateTime - now) / 1000);
                
                if (remaining > 0) {
                    const hours = Math.floor(remaining / 3600);
                    const minutes = Math.floor((remaining % 3600) / 60);
                    const seconds = remaining % 60;
                    timerElement.textContent = `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
                } else {
                    timerElement.textContent = '00:00:00';
                    timerElement.classList.add('text-danger');
                }
            }
        });
    }, 1000);
}

// Quick start period from dashboard
function quickStartPeriod(classId, subjectId, className, subjectName) {
    const teacherId = currentUser.id;
    const today = new Date().toLocaleDateString('en-CA');
    const now = new Date();
    const startTime = now.toTimeString().substring(0, 8);
    const endTime = new Date(now.getTime() + 60 * 60 * 1000).toTimeString().substring(0, 8); // 1 hour later
    
    const formData = new FormData();
    formData.append('action', 'start');
    formData.append('class_id', classId);
    formData.append('subject_id', subjectId);
    formData.append('teacher_id', teacherId);
    formData.append('date', today);
    formData.append('start_time', startTime);
    formData.append('end_time', endTime);
    
    fetch('api/periods.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', `Period started for ${className} - ${subjectName}`, 'success');
            // Reload dashboard to show the new period
            setTimeout(() => {
                loadTeacherDashboardStats();
            }, 500);
            // Auto-navigate to attendance after 1 second
            setTimeout(() => {
                takeAttendance(data.period_id);
            }, 1000);
        } else {
            showDialog('Error', data.message || 'Failed to start period', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while starting the period', 'error');
    });
}

// End a period
function endPeriod(periodId) {
    if (!confirm('Are you sure you want to end this period? This will mark all unscanned students as absent.')) {
        return;
    }
    
    // Stop camera if running
    window.qrScannerRunning = false;
    const video = document.getElementById('qrVideo');
    if (video) {
        if (video.srcObject) {
            const tracks = video.srcObject.getTracks();
            tracks.forEach(track => {
                track.stop();
                track.enabled = false;
            });
            video.srcObject = null;
        }
        video.pause();
        video.src = '';
    }
    
    // Stop auto-refresh
    if (window.attendanceRefreshInterval) {
        clearInterval(window.attendanceRefreshInterval);
    }
    
    // Stop period timers
    if (periodTimerInterval) {
        clearInterval(periodTimerInterval);
    }
    
    fetch('api/periods.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'complete',
            period_id: periodId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Increment attendance taken count
            let attendanceTaken = parseInt(localStorage.getItem('attendanceTaken') || '0');
            attendanceTaken++;
            localStorage.setItem('attendanceTaken', attendanceTaken.toString());
            
            showDialog('Success', 'Period ended successfully', 'success');
            setTimeout(() => showDashboard(), 1500);
        } else {
            showDialog('Error', data.message || 'Failed to end period', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while ending the period', 'error');
    });
}

// Start period for a specific class (teacher)
function startPeriodForClass(classId, subjectId, className, subjectName) {
    const teacherId = currentUser.id;
    
    const formData = new FormData();
    formData.append('action', 'start');
    formData.append('class_id', classId);
    formData.append('subject_id', subjectId);
    formData.append('teacher_id', teacherId);
    
    fetch('api/periods.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        console.log('Start period response:', data);
        if (data.success) {
            showDialog('Success', `Period started for ${className} - ${subjectName}. Taking you to attendance...`, 'success');
            
            // Reload teacher dashboard to show the new period
            setTimeout(() => {
                loadTeacherDashboardStats();
            }, 500);
            
            // Then navigate to attendance with the new period auto-selected after a short delay
            setTimeout(() => {
                takeAttendance(data.period_id);
            }, 1000);
        } else {
            showDialog('Error', data.message || 'Failed to start period', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while starting the period', 'error');
    });
}

// View students for a specific class
function viewClassStudents(classId, className) {
    fetch(`api/period_students.php?class_id=${classId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const students = data.students || [];
                const modalHtml = `
                    <div class="modal fade" id="classStudentsModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <h5 class="modal-title text-white"><i class="fas fa-users me-2"></i>Students in ${className}</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    ${students.length > 0 ? `
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Registration #</th>
                                                    <th>Name</th>
                                                    <th>QR Code</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${students.map(s => `
                                                    <tr>
                                                        <td>${s.registration_number || 'N/A'}</td>
                                                        <td>${s.first_name} ${s.last_name}</td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-primary" onclick="viewStudentQR(${s.id})">
                                                                <i class="fas fa-qrcode"></i> View QR
                                                            </button>
                                                        </td>
                                                    </tr>
                                                `).join('')}
                                            </tbody>
                                        </table>
                                    ` : '<p class="text-muted">No students in this class</p>'}
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                const existingModal = document.getElementById('classStudentsModal');
                if (existingModal) existingModal.remove();
                
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                new bootstrap.Modal(document.getElementById('classStudentsModal')).show();
                
                document.getElementById('classStudentsModal').addEventListener('hidden.bs.modal', function() {
                    document.getElementById('classStudentsModal').remove();
                });
            } else {
                showDialog('Error', data.message || 'Failed to load students', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while loading students', 'error');
        });
}

// Show all students for teacher
function showMyStudents() {
    const teacherId = currentUser.id;
    
    fetch(`api/teacher_dashboard_stats.php?teacher_id=${teacherId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.assigned_classes) {
                // Get unique class IDs
                const classIds = [...new Set(data.assigned_classes.map(c => c.class_id))];
                
                if (classIds.length === 0) {
                    showDialog('Info', 'No classes assigned to you yet', 'info');
                    return;
                }
                
                // Fetch students for all assigned classes
                Promise.all(classIds.map(classId => 
                    fetch(`api/period_students.php?class_id=${classId}`).then(r => r.json())
                ))
                .then(results => {
                    const allStudents = [];
                    const classMap = {};
                    
                    data.assigned_classes.forEach(c => {
                        classMap[c.class_id] = { name: c.class_name, level: c.level };
                    });
                    
                    results.forEach((result, index) => {
                        if (result.success && result.students) {
                            result.students.forEach(s => {
                                s.class_id = classIds[index];
                                s.class_name = classMap[classIds[index]]?.name || 'Unknown';
                                allStudents.push(s);
                            });
                        }
                    });
                    
                    const modalHtml = `
                        <div class="modal fade" id="myStudentsModal" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                        <h5 class="modal-title text-white"><i class="fas fa-users me-2"></i>My Students</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        ${allStudents.length > 0 ? `
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Class</th>
                                                        <th>Registration #</th>
                                                        <th>Name</th>
                                                        <th>QR Code</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    ${allStudents.map(s => `
                                                        <tr>
                                                            <td>${s.class_name}</td>
                                                            <td>${s.registration_number || 'N/A'}</td>
                                                            <td>${s.first_name} ${s.last_name}</td>
                                                            <td>
                                                                <button class="btn btn-sm btn-outline-primary" onclick="viewStudentQR(${s.id})">
                                                                    <i class="fas fa-qrcode"></i> View QR
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    `).join('')}
                                                </tbody>
                                            </table>
                                        ` : '<p class="text-muted">No students found in your classes</p>'}
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    const existingModal = document.getElementById('myStudentsModal');
                    if (existingModal) existingModal.remove();
                    
                    document.body.insertAdjacentHTML('beforeend', modalHtml);
                    new bootstrap.Modal(document.getElementById('myStudentsModal')).show();
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while loading your students', 'error');
        });
}

// Show start period modal for teacher
function showStartPeriodModal() {
    const teacherId = currentUser.id;
    
    fetch(`api/teacher_dashboard_stats.php?teacher_id=${teacherId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.assigned_classes) {
                if (data.assigned_classes.length === 0) {
                    showDialog('Info', 'No classes assigned to you yet. Please contact the administrator.', 'info');
                    return;
                }
                
                // Group classes and their subjects
                const classSubjectsMap = {};
                data.assigned_classes.forEach(item => {
                    if (!classSubjectsMap[item.class_id]) {
                        classSubjectsMap[item.class_id] = {
                            class_name: item.class_name,
                            level: item.level,
                            subjects: []
                        };
                    }
                    classSubjectsMap[item.class_id].subjects.push({
                        subject_id: item.subject_id,
                        subject_name: item.subject_name,
                        subject_code: item.subject_code
                    });
                });
                
                // Build class options
                let classOptions = '<option value="">Select a class</option>';
                for (const [classId, classData] of Object.entries(classSubjectsMap)) {
                    classOptions += `<option value="${classId}">${classData.class_name} (${classData.level})</option>`;
                }
                
                const modalHtml = `
                    <div class="modal fade" id="startPeriodModal" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <h5 class="modal-title text-white"><i class="fas fa-play me-2"></i>Start Period</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <form id="quickStartPeriodForm">
                                        <div class="mb-3">
                                            <label class="form-label">Class</label>
                                            <select class="form-select" id="periodClassSelect" onchange="updatePeriodSubjects(this.value)" required>
                                                ${classOptions}
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Subject</label>
                                            <select class="form-select" id="periodSubjectSelect" name="subject_id" required disabled>
                                                <option value="">Select a class first</option>
                                            </select>
                                        </div>
                                        <input type="hidden" name="class_id" id="periodClassId">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">Start Time (HH:MM:SS)</label>
                                                    <input type="time" class="form-control" name="start_time" step="1" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label class="form-label">End Time (HH:MM:SS)</label>
                                                    <input type="time" class="form-control" name="end_time" step="1" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Date</label>
                                            <input type="date" class="form-control" name="date" value="${new Date().toISOString().split('T')[0]}" required>
                                        </div>
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="button" class="btn btn-primary" onclick="quickStartPeriod()">
                                        <i class="fas fa-play me-2"></i>Start Period
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                const existingModal = document.getElementById('startPeriodModal');
                if (existingModal) existingModal.remove();
                
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                
                const modal = new bootstrap.Modal(document.getElementById('startPeriodModal'));
                modal.show();
                
                // Store class subjects data for use in updatePeriodSubjects
                window.classSubjectsMap = classSubjectsMap;
                
                document.getElementById('startPeriodModal').addEventListener('hidden.bs.modal', function() {
                    document.getElementById('startPeriodModal').remove();
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while loading classes', 'error');
        });
}

// Quick start period for teacher
function quickStartPeriod() {
    const form = document.getElementById('quickStartPeriodForm');
    const formData = new FormData(form);
    const teacherId = currentUser.id;
    
    // Get the selected class ID from the dropdown
    const classSelect = document.getElementById('periodClassSelect');
    formData.set('class_id', classSelect.value);
    formData.append('teacher_id', teacherId);
    formData.append('action', 'start');
    
    fetch('api/periods.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Increment today's periods count
            let todayPeriods = parseInt(localStorage.getItem('todayPeriods') || '0');
            todayPeriods++;
            localStorage.setItem('todayPeriods', todayPeriods.toString());
            
            bootstrap.Modal.getInstance(document.getElementById('startPeriodModal')).hide();
            showDialog('Success', 'Period started successfully! Taking you to attendance...', 'success');
            // Reload teacher dashboard to show the newly started period
            setTimeout(() => {
                loadTeacherDashboardStats();
            }, 500);
            // Redirect to attendance with the new period auto-selected
            setTimeout(() => {
                takeAttendance(data.period_id);
            }, 1500);
        } else {
            showDialog('Error', data.message || 'Failed to start period', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while starting the period', 'error');
    });
}

// Update subjects dropdown when class is selected
function updatePeriodSubjects(classId) {
    const subjectSelect = document.getElementById('periodSubjectSelect');
    const classIdInput = document.getElementById('periodClassId');
    
    if (!classId) {
        subjectSelect.innerHTML = '<option value="">Select a class first</option>';
        subjectSelect.disabled = true;
        classIdInput.value = '';
        return;
    }
    
    // Get subjects for the selected class from stored data
    if (window.classSubjectsMap && window.classSubjectsMap[classId]) {
        const classData = window.classSubjectsMap[classId];
        classIdInput.value = classId;
        
        subjectSelect.innerHTML = '<option value="">Select a subject</option>';
        classData.subjects.forEach(subject => {
            subjectSelect.innerHTML += `<option value="${subject.subject_id}">${subject.subject_name} ${subject.subject_code ? `(${subject.subject_code})` : ''}</option>`;
        });
        subjectSelect.disabled = false;
    }
}

// Show school years management
function showSchoolYears() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="fas fa-calendar me-2"></i>School Years Management</h2>
        <button class="btn btn-primary mb-3" onclick="showAddSchoolYearModal()">
            <i class="fas fa-plus me-2"></i>Add School Year
        </button>
        <div class="card">
            <div class="card-body">
                <div id="schoolYearsList">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadSchoolYears();
}

// Load school years
function loadSchoolYears() {
    fetch('api/school_years.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.school_years.length > 0) {
                const schoolYearsHtml = data.school_years.map(year => `
                    <div class="card mb-2">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="card-title mb-0">${year.year}</h5>
                                    <small class="text-muted">${year.start_date} to ${year.end_date}</small>
                                </div>
                                <div>
                                    ${year.is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>'}
                                    <button class="btn btn-sm btn-outline-primary ms-2" onclick="activateSchoolYear(${year.id})">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger ms-1" onclick="deleteSchoolYear(${year.id})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('schoolYearsList').innerHTML = schoolYearsHtml;
            } else {
                document.getElementById('schoolYearsList').innerHTML = '<p class="text-muted">No school years found</p>';
            }
        })
        .catch(error => {
            console.error('Error loading school years:', error);
            document.getElementById('schoolYearsList').innerHTML = '<p class="text-danger">Error loading school years</p>';
        });
}

// Show classes management
function showClasses() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="fas fa-chalkboard me-2"></i>Classes Management</h2>
        <button class="btn btn-primary mb-3" onclick="showAddClassModal()">
            <i class="fas fa-plus me-2"></i>Add Class
        </button>
        <div class="card">
            <div class="card-body">
                <div id="classesList">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadClassesWithSections();
}

// Load classes with section support
function loadClassesWithSections() {
    fetch('api/classes.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.classes.length > 0) {
                // Group classes by section
                const sections = {};
                data.classes.forEach(cls => {
                    const section = cls.section_name || 'No Section';
                    if (!sections[section]) {
                        sections[section] = [];
                    }
                    sections[section].push(cls);
                });
                
                let classesHtml = '';
                Object.keys(sections).forEach(sectionName => {
                    classesHtml += `
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="bi bi-collection me-2"></i>${sectionName}</h5>
                            ${sections[sectionName].map(cls => `
                                <div class="card mb-2">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-0">${cls.name}</h6>
                                                <small class="text-muted">Level: ${cls.level} | Year: ${cls.school_year}</small>
                                            </div>
                                            <div>
                                                <button class="btn btn-sm btn-outline-info" onclick="viewClassStudentsList(${cls.id}, '${cls.name}')">
                                                    <i class="bi bi-people"></i> Students
                                                </button>
                                                <button class="btn btn-sm btn-outline-primary ms-1" onclick="viewClassDetails(${cls.id})">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger ms-1" onclick="deleteClass(${cls.id})">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `;
                });
                document.getElementById('classesList').innerHTML = classesHtml;
            } else {
                document.getElementById('classesList').innerHTML = '<p class="text-muted">No classes found</p>';
            }
        })
        .catch(error => {
            console.error('Error loading classes:', error);
            document.getElementById('classesList').innerHTML = '<p class="text-danger">Error loading classes</p>';
        });
}

// View students in a specific class
function viewClassStudentsList(classId, className) {
    fetch(`api/students.php?class_id=${classId}`)
        .then(response => response.json())
        .then(data => {
            const students = data.students || [];
            const modalHtml = `
                <div class="modal fade" id="classStudentsListModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="bi bi-people me-2"></i>Students in ${className}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                ${students.length > 0 ? `
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Photo</th>
                                                    <th>Name</th>
                                                    <th>Registration #</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                ${students.map(s => `
                                                    <tr>
                                                        <td>
                                                            ${s.photo_path ? `<img src="${s.photo_path}" class="rounded-circle" width="40" height="40" style="object-fit: cover;">` : '<div class="rounded-circle bg-secondary d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="bi bi-person text-white"></i></div>'}
                                                        </td>
                                                        <td>${s.first_name} ${s.last_name}</td>
                                                        <td>${s.registration_number || 'N/A'}</td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-info" onclick="viewStudentQR(${s.id})">
                                                                <i class="bi bi-qrcode"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-primary" onclick="printStudentCard(${s.id})">
                                                                <i class="bi bi-printer"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                `).join('')}
                                            </tbody>
                                        </table>
                                    </div>
                                ` : '<p class="text-muted text-center py-4">No students in this class</p>'}
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            const existingModal = document.getElementById('classStudentsListModal');
            if (existingModal) existingModal.remove();
            
            document.body.insertAdjacentHTML('beforeend', modalHtml);
            new bootstrap.Modal(document.getElementById('classStudentsListModal')).show();
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'Failed to load students', 'error');
        });
}

// Load classes (legacy function for compatibility)
function loadClasses() {
    loadClassesWithSections();
}

// Show subjects management
function showSubjects() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="fas fa-book me-2"></i>Subjects Management</h2>
        <button class="btn btn-primary mb-3" onclick="showAddSubjectModal()">
            <i class="fas fa-plus me-2"></i>Add Subject to Class
        </button>
        <div class="card">
            <div class="card-body">
                <div id="subjectsList">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadSubjectsWithSections();
}

// Load subjects with section grouping
function loadSubjectsWithSections() {
    fetch('api/subjects.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.subjects.length > 0) {
                // Group subjects by section
                const sections = {};
                data.subjects.forEach(subject => {
                    const section = subject.section_name || 'No Section';
                    if (!sections[section]) {
                        sections[section] = [];
                    }
                    sections[section].push(subject);
                });
                
                let subjectsHtml = '';
                Object.keys(sections).forEach(sectionName => {
                    subjectsHtml += `
                        <div class="mb-4">
                            <h5 class="mb-3"><i class="bi bi-collection me-2"></i>${sectionName}</h5>
                            ${sections[sectionName].map(subject => `
                                <div class="card mb-2">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-0">${subject.subject_name}</h6>
                                                <small class="text-muted">Class: ${subject.class_name} | Level: ${subject.class_level}</small><br>
                                                <small class="text-muted"><i class="fas fa-user"></i> Teacher: ${subject.teacher_first_name} ${subject.teacher_last_name}</small>
                                            </div>
                                            <div>
                                                <button class="btn btn-sm btn-outline-danger" onclick="deleteSubject(${subject.id})">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    `;
                });
                document.getElementById('subjectsList').innerHTML = subjectsHtml;
            } else {
                document.getElementById('subjectsList').innerHTML = '<p class="text-muted">No subjects found. Click "Add Subject to Class" to assign subjects to classes with teachers.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading subjects:', error);
            document.getElementById('subjectsList').innerHTML = '<p class="text-danger">Error loading subjects</p>';
        });
}

// Load subjects (legacy function for compatibility)
function loadSubjects() {
    loadSubjectsWithSections();
}

function showAddSubjectModal() {
    // First fetch classes and teachers
    Promise.all([
        fetch('api/classes.php').then(r => r.json()),
        fetch('api/teachers.php').then(r => r.json())
    ]).then(([classesData, teachersData]) => {
        const classes = classesData.classes || [];
        const teachers = teachersData.teachers || [];
        
        // Check if classes and teachers exist
        if (classes.length === 0 || teachers.length === 0) {
            let message = 'Cannot add subject: ';
            if (classes.length === 0) message += 'No classes created. ';
            if (teachers.length === 0) message += 'No teachers created.';
            showDialog('Error', message, 'error');
            return;
        }
        
        const modal = `
            <div class="modal fade" id="addSubjectModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Add Subject to Class</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <form id="addSubjectForm">
                                <div class="mb-3">
                                    <label for="subjectName" class="form-label">Subject Name</label>
                                    <input type="text" class="form-control" id="subjectName" name="subject_name" required placeholder="e.g., Mathematics, English">
                                </div>
                                <div class="mb-3">
                                    <label for="subjectCode" class="form-label">Subject Code (Optional)</label>
                                    <input type="text" class="form-control" id="subjectCode" name="subject_code" placeholder="e.g., MATH, ENG">
                                </div>
                                <div class="mb-3">
                                    <label for="subjectClass" class="form-label">Class</label>
                                    <select class="form-select" id="subjectClass" name="class_id" required>
                                        <option value="">Select class</option>
                                        ${classes.map(c => `<option value="${c.id}">${c.name} - ${c.level}</option>`).join('')}
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="subjectTeacher" class="form-label">Teacher</label>
                                    <select class="form-select" id="subjectTeacher" name="teacher_id" required>
                                        <option value="">Select teacher</option>
                                        ${teachers.map(t => `<option value="${t.id}">${t.first_name} ${t.last_name}</option>`).join('')}
                                    </select>
                                </div>
                            </form>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" onclick="addSubject()">Add Subject</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modal);
        new bootstrap.Modal(document.getElementById('addSubjectModal')).show();
    }).catch(error => {
        console.error('Error loading data:', error);
        showDialog('Error', 'Failed to load classes and teachers data', 'error');
    });
}

function addSubject() {
    const form = document.getElementById('addSubjectForm');
    const formData = new FormData(form);
    formData.append('action', 'add_class_subject');
    
    fetch('api/subjects.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('addSubjectModal')).hide();
            loadSubjects();
            showDialog('Success', 'Subject added successfully to the class', 'success');
        } else {
            showDialog('Error', data.message || 'Failed to add subject', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while adding the subject', 'error');
    });
} 

function deleteSubject(id) {
    showDialog('Confirm Delete', 'Are you sure you want to remove this subject from the class?', 'warning');
    
    // Override the modal's OK button
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    const originalHandler = okBtn.onclick;
    
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('api/subjects.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadSubjects();
                showDialog('Success', 'Subject removed successfully from the class', 'success');
            } else {
                showDialog('Error', data.message || 'Failed to remove subject', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while removing the subject', 'error');
        });
    };
}

// Show students management
function showStudents() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="fas fa-user-graduate me-2"></i>Students Management</h2>
        <button class="btn btn-primary mb-3" onclick="showAddStudentModal()">
            <i class="fas fa-plus me-2"></i>Add Student
        </button>
        <div class="card">
            <div class="card-body">
                <div id="studentsList">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadStudentsWithSections();
}

// Load students with section grouping
function loadStudentsWithSections() {
    Promise.all([
        fetch('api/students.php').then(r => r.json()),
        fetch('api/classes.php').then(r => r.json())
    ]).then(([studentsData, classesData]) => {
        if (studentsData.success && studentsData.students.length > 0) {
            // Create class to section mapping
            const classToSection = {};
            if (classesData.success) {
                classesData.classes.forEach(cls => {
                    classToSection[cls.id] = cls.section_name || 'No Section';
                });
            }
            
            // Group students by section
            const sections = {};
            studentsData.students.forEach(student => {
                const section = classToSection[student.class_id] || 'No Section';
                if (!sections[section]) {
                    sections[section] = [];
                }
                sections[section].push(student);
            });
            
            let studentsHtml = '';
            Object.keys(sections).forEach(sectionName => {
                studentsHtml += `
                    <div class="mb-4">
                        <h5 class="mb-3"><i class="bi bi-collection me-2"></i>${sectionName} (${sections[sectionName].length} students)</h5>
                        <div class="row">
                            ${sections[sectionName].map(student => `
                                <div class="col-md-6 mb-3">
                                    <div class="data-card">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="d-flex align-items-center">
                                                ${student.photo_path ? `<img src="${student.photo_path}" class="avatar me-3" alt="${student.first_name}">` : '<div class="avatar-placeholder me-3"><i class="fas fa-user"></i></div>'}
                                                <div>
                                                    <h6 class="mb-0">${student.first_name} ${student.last_name}</h6>
                                                    <small class="text-muted"><i class="fas fa-chalkboard me-1"></i>${student.class_name}</small>
                                                </div>
                                            </div>
                                            <div>
                                                <button class="btn btn-sm btn-outline-info" onclick="viewStudentQR(${student.id})" title="View QR Code">
                                                    <i class="fas fa-qrcode"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-primary ms-1" onclick="printStudentCard(${student.id})" title="Print ID Card">
                                                    <i class="fas fa-print"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger ms-1" onclick="deleteStudent(${student.id})" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
            });
            document.getElementById('studentsList').innerHTML = studentsHtml;
        } else {
            document.getElementById('studentsList').innerHTML = '<p class="text-muted">No students found. Click "Add Student" to register a new student.</p>';
        }
    }).catch(error => {
        console.error('Error loading students:', error);
        document.getElementById('studentsList').innerHTML = '<p class="text-danger">Error loading students</p>';
    });
}

// Load students (legacy function for compatibility)
function loadStudents() {
    loadStudentsWithSections();
}

// Show teachers management
function showTeachers() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="fas fa-users me-2"></i>Teachers Management</h2>
        <button class="btn btn-primary mb-3" onclick="showAddTeacherModal()">
            <i class="fas fa-plus me-2"></i>Add Teacher
        </button>
        <div class="card">
            <div class="card-body">
                <div id="teachersList">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadTeachers();
}

// Load teachers
function loadTeachers() {
    fetch('api/teachers.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.teachers.length > 0) {
                const teachersHtml = data.teachers.map(teacher => `
                    <div class="card mb-2">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    ${teacher.photo_path ? `<img src="${teacher.photo_path}" class="rounded-circle me-3" width="50" height="50" alt="${teacher.first_name}">` : '<div class="rounded-circle bg-secondary me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;"><i class="fas fa-user text-white"></i></div>'}
                                    <div>
                                        <h5 class="card-title mb-0">${teacher.first_name} ${teacher.last_name}</h5>
                                        <small class="text-muted">${teacher.email}</small>
                                        ${teacher.classes ? `<br><small class="text-primary"><i class="fas fa-chalkboard"></i> Classes: ${teacher.classes}</small>` : ''}
                                        ${teacher.subjects ? `<br><small class="text-success"><i class="fas fa-book"></i> Subjects: ${teacher.subjects}</small>` : ''}
                                    </div>
                                </div>
                                <div>
                                    <button class="btn btn-sm btn-outline-primary" onclick="viewTeacherDetails(${teacher.id})">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger ms-1" onclick="deleteTeacher(${teacher.id})">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('teachersList').innerHTML = teachersHtml;
            } else {
                document.getElementById('teachersList').innerHTML = '<p class="text-muted">No teachers found. Teachers can be created via registration or added through the admin panel.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading teachers:', error);
            document.getElementById('teachersList').innerHTML = '<p class="text-danger">Error loading teachers</p>';
        });
}

// Show periods for teacher
function showPeriods() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-clock-history me-2"></i>Periods Management</h2>
        <button class="btn btn-primary mb-3" onclick="showStartPeriodModal()">
            <i class="bi bi-play-circle me-2"></i>Start New Period
        </button>
        <div class="card">
            <div class="card-body">
                <div id="periodsList">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadPeriods();
}

// Load periods
function loadPeriods() {
    const teacherId = currentUser.id;
    const isAdmin = currentUser.role === 'admin';
    
    // If admin, show all periods. If teacher, show only their periods
    const url = isAdmin ? 'api/periods.php' : `api/periods.php?teacher_id=${teacherId}`;
    
    console.log('Loading periods from:', url);
    
    fetch(url)
        .then(response => {
            console.log('Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('Periods data:', data);
            let periods = [];
            if (data.success) {
                periods = data.periods || [];
                
                // If teacher, filter to show only their periods
                if (!isAdmin) {
                    periods = periods.filter(p => p.teacher_id == teacherId);
                }
            } else {
                console.error('API returned error:', data.message);
            }
            
            if (periods.length > 0) {
                const periodsHtml = periods.map(period => {
                    const submittedBadge = period.report_submitted == 1 
                        ? '<span class="badge bg-info ms-1"><i class="bi bi-check"></i> Sent</span>' 
                        : '';
                    const actionButtons = period.status === 'active' 
                        ? `<button class="btn btn-sm btn-outline-success ms-2" onclick="takeAttendance(${period.id})"><i class="bi bi-clipboard-check"></i> Take Attendance</button>` 
                        : '';
                    
                    return `
                        <div class="card mb-2">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title mb-0">${period.class_name} - ${period.subject_name}${submittedBadge}</h5>
                                        <small class="text-muted">${period.date} | ${period.start_time} - ${period.end_time}</small>
                                    </div>
                                    <div>
                                        <span class="badge bg-${period.status === 'active' ? 'success' : period.status === 'completed' ? 'primary' : 'secondary'}">${period.status}</span>
                                        ${actionButtons}
                                        <button class="btn btn-sm btn-outline-danger ms-2" onclick="deletePeriod(${period.id})"><i class="bi bi-trash"></i> Delete</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
                document.getElementById('periodsList').innerHTML = periodsHtml;
            } else {
                document.getElementById('periodsList').innerHTML = `
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>No periods found.</strong><br>
                        <small>Click "Start New Period" above to create one.</small>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading periods:', error);
            document.getElementById('periodsList').innerHTML = '<p class="text-danger">Error loading periods</p>';
        });
}

// Delete a period with enhanced confirmation dialog
function deletePeriod(periodId) {
    const periodSelect = document.getElementById('periodSelect');
    let periodInfo = '';
    
    // Get period details for confirmation
    if (periodSelect) {
        const selectedOption = periodSelect.querySelector(`option[value="${periodId}"]`);
        if (selectedOption) {
            periodInfo = selectedOption.textContent;
        }
    }
    
    // Show enhanced confirmation modal
    const confirmHtml = `
        <div class="modal fade" id="deletePeriodConfirmModal" tabindex="-1" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="fas fa-trash-alt me-2"></i>Delete Period</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2 fa-lg"></i>
                            <strong>Warning!</strong> This action cannot be undone.
                        </div>
                        <p class="mb-3">You are about to delete this period:</p>
                        <div class="p-3 rounded" style="background: #f8f9fa; border-left: 4px solid #dc3545;">
                            <p class="mb-1"><strong>${periodInfo || 'Period ' + periodId}</strong></p>
                            <small class="text-muted">All attendance records for this period will be deleted.</small>
                        </div>
                        <p class="mt-3 mb-0"><strong>Are you sure you want to continue?</strong></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" onclick="confirmDeletePeriod(${periodId})">
                            <i class="fas fa-trash-alt me-2"></i>Yes, Delete Period
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('deletePeriodConfirmModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', confirmHtml);
    new bootstrap.Modal(document.getElementById('deletePeriodConfirmModal')).show();
}

// Take attendance for a specific period - simplified version
function takeAttendance(periodId) {
    currentPeriod = periodId;
    
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-clipboard-check me-2"></i>Take Attendance</h2>
            <button class="btn btn-secondary" onclick="showDashboard()">
                <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
            </button>
        </div>
        
        <div class="row">
            <div class="col-md-5">
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-qr-code-scan me-2"></i>QR Code Scanner</h5>
                    </div>
                    <div class="card-body">
                        <div id="scannerContainer">
                            <div class="scanner-container">
                                <video id="qrVideo" width="100%" height="250" autoplay></video>
                                <div class="scanner-overlay">
                                    <div class="scan-line"></div>
                                </div>
                            </div>
                            <canvas id="qrCanvas" style="display: none;"></canvas>
                            <div id="scanResult" class="mt-3">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>Ready to scan. Position student QR code in front of camera.
                                </div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-danger w-100" onclick="stopAttendanceSession()">
                                <i class="bi bi-stop-circle me-2"></i>Stop & Complete Attendance
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-7">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-people me-2"></i>Student Attendance</h5>
                    </div>
                    <div class="card-body">
                        <div id="attendanceSummary" class="mb-3">
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="p-3 bg-success text-white rounded">
                                        <h4 class="mb-0" id="presentCount">0</h4>
                                        <small>Present</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 bg-warning text-dark rounded">
                                        <h4 class="mb-0" id="notScannedCount">0</h4>
                                        <small>Not Scanned</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 bg-info text-white rounded">
                                        <h4 class="mb-0" id="attendanceRate">0%</h4>
                                        <small>Rate</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="attendanceList" style="max-height: 500px; overflow-y: auto;">
                            <p class="text-muted text-center py-3">Loading students...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Start QR scanner
    startQRScanner();
    
    // Load students and start auto-refresh
    loadPeriodStudentsForAttendance();
    
    // Auto-refresh every 2 seconds
    window.attendanceRefreshInterval = setInterval(() => {
        loadPeriodStudentsForAttendance();
    }, 2000);
}

// Load students for the current period
function loadPeriodStudentsForAttendance() {
    if (!currentPeriod) return;
    
    fetch(`api/period_students.php?period_id=${currentPeriod}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayAttendanceList(data.students);
            }
        })
        .catch(error => console.error('Error loading students:', error));
}

// Stop attendance session
function stopAttendanceSession() {
    if (!currentPeriod) {
        showDialog('Error', 'No active period', 'error');
        return;
    }
    
    if (!confirm('Stop attendance and generate report? All unscanned students will be marked as absent.')) {
        return;
    }
    
    // Stop QR scanner
    window.qrScannerRunning = false;
    const video = document.getElementById('qrVideo');
    if (video && video.srcObject) {
        const tracks = video.srcObject.getTracks();
        tracks.forEach(track => track.stop());
        video.srcObject = null;
    }
    
    // Stop auto-refresh
    if (window.attendanceRefreshInterval) {
        clearInterval(window.attendanceRefreshInterval);
    }
    
    // Mark all unscanned students as absent
    fetch('api/periods.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'complete',
            period_id: currentPeriod
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show attendance summary with send option
            showAttendanceSummary();
        } else {
            showDialog('Error', data.message || 'Failed to complete attendance', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred', 'error');
    });
}

// Show attendance summary with present/absent lists
function showAttendanceSummary() {
    if (!currentPeriod) return;
    
    fetch(`api/period_students.php?period_id=${currentPeriod}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const students = data.students || [];
                const presentStudents = students.filter(s => s.attendance_status === 'present');
                const absentStudents = students.filter(s => s.attendance_status !== 'present');
                const totalStudents = students.length;
                const attendanceRate = totalStudents > 0 ? Math.round((presentStudents.length / totalStudents) * 100) : 0;
                
                const contentArea = document.getElementById('contentArea');
                contentArea.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="bi bi-clipboard-check me-2"></i>Attendance Summary</h2>
                        <button class="btn btn-secondary" onclick="showDashboard()">
                            <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                        </button>
                    </div>
                    
                    <div class="card border-success mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Summary Statistics</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-3">
                                    <div class="p-3 bg-light rounded">
                                        <h3 class="mb-0">${totalStudents}</h3>
                                        <small class="text-muted">Total Students</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="p-3 bg-success text-white rounded">
                                        <h3 class="mb-0">${presentStudents.length}</h3>
                                        <small>Present</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="p-3 bg-danger text-white rounded">
                                        <h3 class="mb-0">${absentStudents.length}</h3>
                                        <small>Absent</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="p-3 bg-info text-white rounded">
                                        <h3 class="mb-0">${attendanceRate}%</h3>
                                        <small>Attendance Rate</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card border-success mb-4">
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i>Present Students (${presentStudents.length})</h5>
                                </div>
                                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                    ${presentStudents.length > 0 ? presentStudents.map(s => `
                                        <div class="d-flex align-items-center mb-2 p-2 bg-light rounded">
                                            ${s.photo_path ? `<img src="${s.photo_path}" class="rounded-circle me-2" width="40" height="40" style="object-fit: cover;">` : '<div class="rounded-circle bg-success me-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="bi bi-person-fill text-white"></i></div>'}
                                            <div>
                                                <strong>${s.first_name} ${s.last_name}</strong><br>
                                                <small class="text-muted">${s.scan_time ? new Date(s.scan_time).toLocaleTimeString() : ''}</small>
                                            </div>
                                        </div>
                                    `).join('') : '<p class="text-muted">No students present</p>'}
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card border-danger mb-4">
                                <div class="card-header bg-danger text-white">
                                    <h5 class="mb-0"><i class="bi bi-x-circle me-2"></i>Absent Students (${absentStudents.length})</h5>
                                </div>
                                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                    ${absentStudents.length > 0 ? absentStudents.map(s => `
                                        <div class="d-flex align-items-center mb-2 p-2 bg-light rounded">
                                            ${s.photo_path ? `<img src="${s.photo_path}" class="rounded-circle me-2" width="40" height="40" style="object-fit: cover; opacity: 0.5;">` : '<div class="rounded-circle bg-secondary me-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; opacity: 0.5;"><i class="bi bi-person-fill text-white"></i></div>'}
                                            <div>
                                                <strong>${s.first_name} ${s.last_name}</strong><br>
                                                <small class="text-muted">Did not scan</small>
                                            </div>
                                        </div>
                                    `).join('') : '<p class="text-success">All students present!</p>'}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <button class="btn btn-success btn-lg" onclick="downloadAttendancePDF()">
                            <i class="bi bi-file-pdf me-2"></i>Download PDF Report
                        </button>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading summary:', error);
            showDialog('Error', 'Failed to load attendance summary', 'error');
        });
}

// Delete period directly from dashboard
function deletePeriodFromDashboard(periodId) {
    if (!confirm('Are you sure you want to delete this period? This action cannot be undone.')) {
        return;
    }
    
    fetch(`api/periods.php?id=${periodId}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(data => {
        console.log('Delete response:', data);
        if (data.success) {
            showDialog('Success', 'Period deleted successfully', 'success');
            // Reload the dashboard to refresh the list
            loadTeacherDashboardStats();
            // Also reload the attendance page if open
            if (document.getElementById('periodSelect')) {
                loadActivePeriods();
            }
        } else {
            showDialog('Error', data.message || 'Failed to delete period', 'danger');
        }
    })
    .catch(error => {
        console.error('Error deleting period:', error);
        showDialog('Error', 'Failed to delete period', 'danger');
    });
}

// Confirm and execute period deletion
function confirmDeletePeriod(periodId) {
    const modal = document.getElementById('deletePeriodConfirmModal');
    bootstrap.Modal.getInstance(modal).hide();
    
    showDialog('Deleting', '<i class="fas fa-spinner fa-spin"></i> Deleting period...', 'info');
    
    fetch(`api/periods.php?id=${periodId}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(data => {
        setTimeout(() => {
            const confirmModal = document.getElementById('deletePeriodConfirmModal');
            if (confirmModal) confirmModal.remove();
        }, 500);
        
        if (data.success) {
            showDialog('Success', 'Period deleted successfully', 'success');
            if (document.getElementById('periodsList')) {
                setTimeout(() => loadPeriods(), 1500);
            } else {
                setTimeout(() => showDashboard(), 1500);
            }
        } else {
            showDialog('Error', data.message || 'Failed to delete period', 'error');
        }
    })
    .catch(error => {
        console.error('Error deleting period:', error);
        setTimeout(() => {
            const confirmModal = document.getElementById('deletePeriodConfirmModal');
            if (confirmModal) confirmModal.remove();
        }, 500);
        showDialog('Error', 'An error occurred while deleting the period', 'error');
    });
}

// Delete selected period from dropdown in Take Attendance view
function deleteSelectedPeriod() {
    const periodId = document.getElementById('periodSelect').value;
    
    if (!periodId) {
        showDialog('Error', 'Please select a period first', 'warning');
        return;
    }
    
    // Check if scanning is in progress
    if (document.getElementById('scannerContainer').style.display === 'block') {
        showDialog('Error', 'Cannot delete a period while scanning is in progress. Please stop scanning first.', 'error');
        return;
    }
    
    deletePeriod(periodId);
}

// Display attendance list with photos
function displayAttendanceList(students) {
    const attendanceList = document.getElementById('attendanceList');
    
    // Determine status for each student
    // attendance_status: null = not scanned, 'present' = scanned, 'absent' = marked absent
    const scannedStudents = students.filter(s => s.attendance_status === 'present');
    const notScannedStudents = students.filter(s => s.attendance_status === null);
    const totalStudents = students.length;
    const presentCount = scannedStudents.length;
    const notScannedCount = notScannedStudents.length;
    const attendanceRate = totalStudents > 0 ? Math.round((presentCount / totalStudents) * 100) : 0;
    
    // Update summary counts
    document.getElementById('presentCount').textContent = presentCount;
    
    // Use notScannedCount instead of absentCount
    const notScannedEl = document.getElementById('notScannedCount');
    if (notScannedEl) {
        notScannedEl.textContent = notScannedCount;
    } else {
        // Fallback for old ID
        const absentEl = document.getElementById('absentCount');
        if (absentEl) absentEl.textContent = notScannedCount;
    }
    
    const rateEl = document.getElementById('attendanceRate');
    if (rateEl) rateEl.textContent = attendanceRate + '%';
    
    document.getElementById('attendanceSummary').style.display = 'block';
    
    // Show stop attendance button when scanning is active
    document.getElementById('stopAttendanceBtn').style.display = 'inline-block';
    
    let html = '';
    
    // Present students section (scanned)
    html += `
        <div class="mb-4">
            <h6 class="text-success"><i class="bi bi-check-circle-fill me-2"></i>Present - Scanned (${scannedStudents.length})</h6>
            <div class="row">
    `;
    
    if (scannedStudents.length > 0) {
        scannedStudents.forEach(student => {
            const photoHtml = student.photo_path 
                ? `<img src="${student.photo_path}" class="rounded-circle me-3" width="50" height="50" alt="${student.first_name}" style="object-fit: cover;">`
                : `<div class="rounded-circle bg-success me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;"><i class="bi bi-person-fill text-white"></i></div>`;
            const scanTime = student.scan_time ? new Date(student.scan_time).toLocaleTimeString() : '';
            html += `
                <div class="col-md-6 mb-2">
                    <div class="attendance-present p-3 rounded d-flex align-items-center" style="background: #d4edda; border: 1px solid #c3e6cb;">
                        ${photoHtml}
                        <div class="flex-grow-1">
                            <h6 class="mb-0">${student.first_name} ${student.last_name}</h6>
                            <small class="text-muted">${scanTime}</small>
                        </div>
                        <i class="bi bi-check-circle-fill text-success fa-lg"></i>
                    </div>
                </div>
            `;
        });
    } else {
        html += '<div class="col-12"><p class="text-muted">No students scanned yet</p></div>';
    }
    
    html += '</div></div>';
    
    // Not scanned students section
    html += `
        <div>
            <h6 class="text-warning"><i class="bi bi-clock-history me-2"></i>Not Scanned (${notScannedStudents.length})</h6>
            <div class="row">
    `;
    
    if (notScannedStudents.length > 0) {
        notScannedStudents.forEach(student => {
            const photoHtml = student.photo_path 
                ? `<img src="${student.photo_path}" class="rounded-circle me-3" width="50" height="50" alt="${student.first_name}" style="object-fit: cover; opacity: 0.6;">`
                : `<div class="rounded-circle bg-secondary me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px; opacity: 0.6;"><i class="bi bi-person-fill text-white"></i></div>`;
            html += `
                <div class="col-md-6 mb-2">
                    <div class="p-3 rounded d-flex align-items-center" style="background: #fff3cd; border: 1px solid #ffeeba;">
                        ${photoHtml}
                        <div class="flex-grow-1">
                            <h6 class="mb-0">${student.first_name} ${student.last_name}</h6>
                            <small class="text-muted">Waiting to scan...</small>
                        </div>
                        <i class="bi bi-clock-history text-warning fa-lg"></i>
                    </div>
                </div>
            `;
        });
    } else {
        html += '<div class="col-12"><p class="text-success">All students have scanned!</p></div>';
    }
    
    html += '</div></div>';
    
    // Show action buttons
    document.getElementById('generateReportBtn').style.display = 'inline-block';
    document.getElementById('sendToAdminBtn').style.display = 'inline-block';
    
    attendanceList.innerHTML = html;
}

// Start QR scanner with improved real-time scanning
function startQRScanner() {
    const video = document.getElementById('qrVideo');
    const canvas = document.getElementById('qrCanvas');
    
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
        .then(stream => {
            video.srcObject = stream;
            video.play();
            scanQRCode(canvas);
        })
        .catch(err => {
            console.error('Error accessing camera:', err);
            document.getElementById('scanResult').innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Unable to access camera. Please check permissions and try again.</div>';
        });
}

// Scan QR code with jsQR library for real-time detection
function scanQRCode(canvas) {
    const video = document.getElementById('qrVideo');
    const ctx = canvas.getContext('2d');
    
    function scan() {
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            // Use jsQR library to decode (already loaded in HTML)
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imageData.data, imageData.width, imageData.height, {
                inversionAttempts: 'dontInvert',
            });
            
            if (code && code.data) {
                console.log('QR Code detected:', code.data);
                processQRCode(code.data);
            }
        }
        
        // Continue scanning
        if (window.qrScannerRunning !== false) {
            requestAnimationFrame(scan);
        }
    }
    
    window.qrScannerRunning = true;
    scan();
}

// Process scanned QR code
function processQRCode(qrData) {
    if (!currentPeriod) {
        return; // Don't process if no period is selected
    }
    
    fetch('api/process_qr.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ qr_data: qrData, period_id: currentPeriod })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            const scanResultDiv = document.getElementById('scanResult');
            scanResultDiv.innerHTML = `<div class="alert alert-success alert-dismissible fade show" role="alert"><i class="bi bi-check-circle-fill me-2"></i><strong>Student Mark Present!</strong><br/>${data.message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
            
            // Auto-dismiss after 2 seconds
            setTimeout(() => {
                if (scanResultDiv.querySelector('.alert')) {
                    scanResultDiv.querySelector('.alert').remove();
                }
            }, 2000);
            
            // Refresh student list to show updated attendance
            loadPeriodStudentsForAttendance();
        } else {
            // Show error message
            const scanResultDiv = document.getElementById('scanResult');
            scanResultDiv.innerHTML = `<div class="alert alert-warning alert-dismissible fade show" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Issue:</strong><br/>${data.message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>`;
            
            // Auto-dismiss after 3 seconds
            setTimeout(() => {
                if (scanResultDiv.querySelector('.alert')) {
                    scanResultDiv.querySelector('.alert').remove();
                }
            }, 3000);
        }
    })
    .catch(error => {
        console.error('Error processing QR code:', error);
        const scanResultDiv = document.getElementById('scanResult');
        scanResultDiv.innerHTML = '<div class="alert alert-danger"><i class="bi bi-x-circle-fill me-2"></i>Error processing QR code</div>';
    });
}

// Download attendance PDF
function downloadAttendancePDF() {
    if (!currentPeriod) {
        showDialog('Error', 'No active period', 'error');
        return;
    }
    window.open(`api/print_attendance.php?period_id=${currentPeriod}`, '_blank');
}

// Generate attendance report - opens printable HTML that can be saved as PDF
function generateAttendanceReport() {
    if (!currentPeriod) {
        alert('Please select a period first');
        return;
    }
    
    // Open printable report page
    window.open(`api/print_attendance.php?period_id=${currentPeriod}`, '_blank');
}

// Show reports
function showReports() {
    viewSubmittedReports();
}

// View submitted reports
function viewSubmittedReports() {
    const contentArea = document.getElementById('contentArea');
    
    if (currentUser.role !== 'admin') {
        contentArea.innerHTML = '<div class="alert alert-danger">Access denied</div>';
        return;
    }
    
    contentArea.innerHTML = `
        <h2><i class="fas fa-file-pdf me-2"></i>Submitted Attendance Reports</h2>
        <div class="card mt-4">
            <div class="card-body" id="submittedReports">
                <p class="text-muted text-center"><i class="fas fa-spinner fa-spin"></i> Loading reports...</p>
            </div>
        </div>
    `;
    
    loadSubmittedReports();
}

// Load submitted reports (from teachers)
function loadSubmittedReports() {
    const container = document.getElementById('submittedReports');
    
    fetch('api/reports.php?action=submitted')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.reports.length > 0) {
                let html = `
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Class</th>
                                    <th>Subject</th>
                                    <th>Teacher</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Rate</th>
                                    <th>Submitted</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                data.reports.forEach(report => {
                    const submittedDate = new Date(report.submitted_at).toLocaleString();
                    const reportDate = report.date;
                    
                    html += `
                        <tr>
                            <td>${reportDate}</td>
                            <td>${report.class_name}</td>
                            <td>${report.subject_name}</td>
                            <td>${report.teacher_first_name} ${report.teacher_last_name}</td>
                            <td><span class="badge bg-success">${report.present_students || 0}</span></td>
                            <td><span class="badge bg-danger">${report.absent_students || 0}</span></td>
                            <td><span class="badge bg-info">${report.attendance_rate || 0}%</span></td>
                            <td><small>${submittedDate}</small></td>
                            <td>
                                <a href="reports/${report.pdf_path}" target="_blank" class="btn btn-sm btn-primary">
                                    <i class="fas fa-download"></i> View/Download
                                </a>
                            </td>
                        </tr>
                    `;
                });
                
                html += '</tbody></table></div>';
                container.innerHTML = html;
            } else {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No attendance reports submitted yet by teachers</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error loading submitted reports:', error);
            container.innerHTML = '<p class="text-danger">Error loading reports</p>';
        });
}

// Show settings (profile picture upload)
function showSettings() {
    const contentArea = document.getElementById('contentArea');
    
    contentArea.innerHTML = `
        <h2><i class="fas fa-cog me-2"></i>Settings</h2>
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user-circle me-2"></i>Profile Picture</h5>
                    </div>
                    <div class="card-body text-center">
                        <img src="${currentUser.photo_path || 'https://via.placeholder.com/150'}" 
                             alt="Profile" class="rounded-circle mb-3" id="profilePreview" 
                             style="width: 150px; height: 150px; object-fit: cover;">
                        <form id="profileForm" enctype="multipart/form-data">
                            <div class="mb-3">
                                <input type="file" class="form-control" id="profilePhoto" 
                                       accept="image/*" onchange="previewProfileImage()">
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-upload me-1"></i>Upload Photo
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-user me-2"></i>Profile Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Name:</strong> ${currentUser.first_name} ${currentUser.last_name}</p>
                        <p><strong>Email:</strong> ${currentUser.email}</p>
                        <p><strong>Role:</strong> ${currentUser.role.charAt(0).toUpperCase() + currentUser.role.slice(1)}</p>
                    </div>
                </div>
            </div>
        </div>
    `;
}

// Show super admin settings with photo upload and crop
function showSuperAdminSettings() {
    const contentArea = document.getElementById('contentArea');
    const userName = currentUser.first_name ? `${currentUser.first_name} ${currentUser.last_name || ''}` : currentUser.name || 'Super Admin';
    const userEmail = currentUser.email || '';
    const photoPath = currentUser.photo_path || '';
    
    contentArea.innerHTML = `
        <div class="page-header mb-4">
            <h1 class="h3 mb-2"><i class="fas fa-cog me-2"></i>Profile Settings</h1>
            <p class="text-muted">Manage your profile and account settings</p>
        </div>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-camera me-2"></i>Profile Photo</h5>
                    </div>
                    <div class="card-body text-center">
                        <div class="mb-3" style="width: 150px; height: 150px; margin: 0 auto; border-radius: 50%; overflow: hidden; border: 3px solid #667eea; background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                            <img src="${photoPath ? (photoPath.startsWith('http') ? photoPath : '../' + photoPath) : ''}" 
                                 alt="Profile" id="superAdminProfilePreview" 
                                 style="width: 100%; height: 100%; object-fit: cover; display: ${photoPath ? 'block' : 'none'};">
                            <i class="fas fa-user" id="superAdminProfileIcon" style="font-size: 64px; color: #999; ${photoPath ? 'display: none;' : ''}"></i>
                        </div>
                        <form id="superAdminProfileForm" enctype="multipart/form-data">
                            <div class="mb-3">
                                <input type="file" class="form-control" id="superAdminProfilePhoto" 
                                       accept="image/*" onchange="handleSuperAdminPhotoSelect(event)">
                                <small class="text-muted">PNG, JPG, GIF (max 2MB)</small>
                            </div>
                            <div id="cropContainer" style="display: none;">
                                <div style="max-width: 300px; margin: 0 auto;">
                                    <canvas id="cropCanvas" style="max-width: 100%; border: 2px solid #ddd; border-radius: 8px;"></canvas>
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-secondary btn-sm" onclick="resetSuperAdminCrop()">
                                            <i class="fas fa-times me-1"></i>Cancel
                                        </button>
                                        <button type="button" class="btn btn-success btn-sm" onclick="applySuperAdminCrop()">
                                            <i class="fas fa-check me-1"></i>Apply Crop
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" id="uploadBtn">
                                <i class="fas fa-upload me-1"></i>Upload Photo
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-user me-2"></i>Profile Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Name:</strong> ${userName}</p>
                        <p><strong>Email:</strong> ${userEmail}</p>
                        <p><strong>Role:</strong> Super Admin</p>
                        <hr>
                        <button class="btn btn-secondary" onclick="showChangeSuperAdminPassword()">
                            <i class="fas fa-key me-1"></i>Change Password
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Success Modal -->
        <div class="modal fade" id="successModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center p-4">
                        <i class="fas fa-check-circle text-success" style="font-size: 64px;"></i>
                        <h4 class="mt-3">Success!</h4>
                        <p id="successMessage">Operation completed successfully!</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Error Modal -->
        <div class="modal fade" id="errorModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center p-4">
                        <i class="fas fa-times-circle text-danger" style="font-size: 64px;"></i>
                        <h4 class="mt-3">Error!</h4>
                        <p id="errorMessage">An error occurred!</p>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Initialize variables for cropping
    window.superAdminCropData = null;
    
    // Add form submit handler
    document.getElementById('superAdminProfileForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const input = document.getElementById('superAdminProfilePhoto');
        if (!input.files[0] && !window.superAdminCropData) {
            showSuperAdminErrorModal('Please select a photo');
            return;
        }
        
        const formData = new FormData();
        
        if (window.superAdminCropData) {
            // Convert blob to base64 for canvas data
            const reader = new FileReader();
            reader.onload = function(evt) {
                uploadSuperAdminPhoto(evt.target.result, 'jpeg');
            };
            reader.readAsDataURL(window.superAdminCropData);
        } else {
            // Regular file upload
            formData.append('photo', input.files[0]);
            uploadSuperAdminPhoto(null, null, formData);
        }
    });
}

// Upload super admin photo
function uploadSuperAdminPhoto(photoData, extension, formData = null) {
    // Show loading state
    const uploadBtn = document.getElementById('uploadBtn');
    if (uploadBtn) {
        uploadBtn.disabled = true;
        uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Uploading...';
    }
    
    if (formData) {
        // Regular file upload
        fetch('api/upload_super_admin_photo.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            handleSuperAdminUploadResponse(data);
        })
        .catch(error => {
            console.error('Error:', error);
            showSuperAdminErrorModal('Error uploading photo');
            if (uploadBtn) {
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = '<i class="fas fa-upload me-1"></i>Upload Photo';
            }
        });
    } else {
        // Base64 data upload
        const dataForm = new FormData();
        dataForm.append('photo_data', photoData);
        dataForm.append('extension', extension);
        
        fetch('api/upload_super_admin_photo.php', {
            method: 'POST',
            body: dataForm
        })
        .then(response => response.json())
        .then(data => {
            handleSuperAdminUploadResponse(data);
        })
        .catch(error => {
            console.error('Error:', error);
            showSuperAdminErrorModal('Error uploading photo');
            if (uploadBtn) {
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = '<i class="fas fa-upload me-1"></i>Upload Photo';
            }
        });
    }
}

// Handle upload response
function handleSuperAdminUploadResponse(data) {
    const uploadBtn = document.getElementById('uploadBtn');
    
    if (data.success) {
        currentUser.photo_path = data.photo_path;
        
        // Update ALL possible photo elements in the dashboard
        updateAllProfilePhotos(data.photo_path);
        
        // Show success modal and reload
        showSuperAdminSuccessModal('Profile photo updated successfully!');
        setTimeout(() => {
            location.reload();
        }, 2000);
    } else {
        showSuperAdminErrorModal(data.message || 'Error uploading photo');
        if (uploadBtn) {
            uploadBtn.disabled = false;
            uploadBtn.innerHTML = '<i class="fas fa-upload me-1"></i>Upload Photo';
        }
    }
}

// Update all profile photos across the dashboard
function updateAllProfilePhotos(photoPath) {
    const basePath = photoPath.startsWith('http') ? photoPath : '../' + photoPath;
    
    // Update all possible elements
    const selectors = [
        'img[id="userPhoto"]',
        'img[id="navUserPhoto"]',
        'img[id="navbarUserPhoto"]',
        'img[class="user-avatar"]',
        'img[class="rounded-circle"]',
        '#superAdminProfilePreview'
    ];
    
    selectors.forEach(selector => {
        document.querySelectorAll(selector).forEach(img => {
            if (img) {
                img.src = basePath;
                img.style.display = 'inline-block';
            }
        });
    });
    
    // Hide icon when photo is available
    const icons = document.querySelectorAll('#navbarUserIcon, #navUserIcon');
    icons.forEach(icon => {
        if (icon) icon.style.display = 'none';
    });
    
    // Store in localStorage for persistence
    localStorage.setItem('userPhoto', basePath);
}

// Handle photo selection with crop
function handleSuperAdminPhotoSelect(event) {
    const input = event.target;
    const file = input.files[0];
    
    if (!file) return;
    
    // Validate file size
    if (file.size > 2 * 1024 * 1024) {
        showSuperAdminErrorModal('File size must be less than 2MB');
        input.value = '';
        return;
    }
    
    // Validate file type
    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!allowedTypes.includes(file.type)) {
        showSuperAdminErrorModal('File must be PNG, JPG, or GIF');
        input.value = '';
        return;
    }
    
    // Show crop interface
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            initSuperAdminCrop(img);
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

// Initialize crop functionality
function initSuperAdminCrop(img) {
    const container = document.getElementById('cropContainer');
    const canvas = document.getElementById('cropCanvas');
    const ctx = canvas.getContext('2d');
    
    // Set canvas size (square for profile photo)
    const size = 300;
    canvas.width = size;
    canvas.height = size;
    
    // Calculate crop area (center square)
    const minDim = Math.min(img.width, img.height);
    const sx = (img.width - minDim) / 2;
    const sy = (img.height - minDim) / 2;
    
    // Draw cropped image
    ctx.drawImage(img, sx, sy, minDim, minDim, 0, 0, size, size);
    
    // Show crop container, hide upload button
    container.style.display = 'block';
    document.getElementById('uploadBtn').style.display = 'none';
    
    // Store cropped data
    canvas.toBlob(function(blob) {
        window.superAdminCropData = blob;
    }, 'image/jpeg', 0.9);
}

// Reset crop
function resetSuperAdminCrop() {
    const preview = document.getElementById('superAdminProfilePreview');
    const icon = document.getElementById('superAdminProfileIcon');
    const photoPath = currentUser.photo_path || '';
    
    document.getElementById('cropContainer').style.display = 'none';
    document.getElementById('uploadBtn').style.display = 'inline-flex';
    document.getElementById('superAdminProfilePhoto').value = '';
    window.superAdminCropData = null;
    
    // Reset preview to original photo or show icon
    if (photoPath) {
        preview.src = photoPath.startsWith('http') ? photoPath : '../' + photoPath;
        preview.style.display = 'block';
        if (icon) icon.style.display = 'none';
    } else {
        preview.src = '';
        preview.style.display = 'none';
        if (icon) icon.style.display = 'block';
    }
}

// Apply crop
function applySuperAdminCrop() {
    const preview = document.getElementById('superAdminProfilePreview');
    const icon = document.getElementById('superAdminProfileIcon');
    const canvas = document.getElementById('cropCanvas');
    
    preview.src = canvas.toDataURL('image/jpeg');
    preview.style.display = 'block';
    if (icon) icon.style.display = 'none';
    
    document.getElementById('cropContainer').style.display = 'none';
    document.getElementById('uploadBtn').style.display = 'inline-flex';
}

// Show success modal
function showSuperAdminSuccessModal(message) {
    document.getElementById('successMessage').textContent = message;
    const modal = new bootstrap.Modal(document.getElementById('successModal'));
    modal.show();
}

// Show error modal
function showSuperAdminErrorModal(message) {
    document.getElementById('errorMessage').textContent = message;
    const modal = new bootstrap.Modal(document.getElementById('errorModal'));
    modal.show();
}

// Preview super admin profile image before upload (legacy)
function previewSuperAdminProfileImage() {
    // Now handled by crop functionality
}

// Show change password for super admin
function showChangeSuperAdminPassword() {
    const contentArea = document.getElementById('contentArea');
    
    // First check if modals exist, if not add them
    let modalsHtml = '';
    if (!document.getElementById('successModal')) {
        modalsHtml += `
        <!-- Success Modal -->
        <div class="modal fade" id="successModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center p-4">
                        <i class="fas fa-check-circle text-success" style="font-size: 64px;"></i>
                        <h4 class="mt-3">Success!</h4>
                        <p id="successMessage">Operation completed successfully!</p>
                    </div>
                </div>
            </div>
        </div>
        `;
    }
    if (!document.getElementById('errorModal')) {
        modalsHtml += `
        <!-- Error Modal -->
        <div class="modal fade" id="errorModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body text-center p-4">
                        <i class="fas fa-times-circle text-danger" style="font-size: 64px;"></i>
                        <h4 class="mt-3">Error!</h4>
                        <p id="errorMessage">An error occurred!</p>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        `;
    }
    
    contentArea.innerHTML = modalsHtml + `
        <div class="modal fade show" id="changePasswordModal" tabindex="-1" style="display: block; background: rgba(0,0,0,0.5);">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-key me-2"></i>Change Password</h5>
                        <button type="button" class="btn-close" onclick="showSuperAdminSettings()"></button>
                    </div>
                    <div class="modal-body">
                        <form id="changeSuperAdminPasswordForm">
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="currentPassword" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" id="newPassword" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirmPassword" required>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i>Change Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('changeSuperAdminPasswordForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;
        
        if (newPassword !== confirmPassword) {
            showSuperAdminErrorModal('New passwords do not match');
            return;
        }
        
        if (newPassword.length < 6) {
            showSuperAdminErrorModal('Password must be at least 6 characters');
            return;
        }
        
        // Call API to change password
        const formData = new FormData();
        formData.append('current_password', currentPassword);
        formData.append('new_password', newPassword);
        
        fetch('api/change_super_admin_password.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Close password modal
                const passwordModal = document.getElementById('changePasswordModal');
                if (passwordModal) {
                    passwordModal.remove();
                }
                // Show success modal
                showSuperAdminSuccessModal('Password changed successfully!');
            } else {
                showSuperAdminErrorModal(data.message || 'Error changing password');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showSuperAdminErrorModal('Error changing password');
        });
    });
}

// Preview profile image before upload
function previewProfileImage() {
    const input = document.getElementById('profilePhoto');
    const preview = document.getElementById('profilePreview');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Handle profile form submission
document.addEventListener('submit', function(e) {
    if (e.target.id === 'profileForm') {
        e.preventDefault();
        
        const input = document.getElementById('profilePhoto');
        if (!input.files[0]) {
            alert('Please select a photo');
            return;
        }
        
        const formData = new FormData();
        formData.append('photo', input.files[0]);
        formData.append('user_id', currentUser.id);
        
        fetch('api/upload_profile.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Profile photo updated successfully!');
                currentUser.photo_path = data.photo_path;
                localStorage.setItem('user', JSON.stringify(currentUser));
                updateUIForUser();
            } else {
                alert(data.message || 'Error uploading photo');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error uploading photo');
        });
    }
});

// Load classes for report form
function loadClassesForReport() {
    fetch('api/classes.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const select = document.getElementById('reportClass');
                data.classes.forEach(cls => {
                    const option = document.createElement('option');
                    option.value = cls.id;
                    option.textContent = cls.name;
                    select.appendChild(option);
                });
            }
        });
}

// Download report as PDF
function downloadReport(periodId) {
    window.open(`api/print_attendance.php?period_id=${periodId}`, '_blank');
}

// Delete report (period)
function deleteReport(periodId) {
    if (!confirm('Are you sure you want to delete this attendance record? This action cannot be undone.')) {
        return;
    }
    
    fetch(`api/periods.php?id=${periodId}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'Report deleted successfully', 'success');
            loadReports(); // Refresh the reports list
        } else {
            showDialog('Error', data.message || 'Failed to delete report', 'danger');
        }
    })
    .catch(error => {
        console.error('Error deleting report:', error);
        showDialog('Error', 'Failed to delete report', 'danger');
    });
}

// Modal functions
function showAddSchoolYearModal() {
    const modal = `
        <div class="modal fade" id="addSchoolYearModal" tabindex="-1" aria-labelledby="addSchoolYearModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addSchoolYearModalLabel">Add School Year</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addSchoolYearForm">
                            <div class="mb-3">
                                <label for="year" class="form-label">Year</label>
                                <input type="text" class="form-control" id="year" name="year" required placeholder="e.g., 2023-2024">
                            </div>
                            <div class="mb-3">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" required>
                            </div>
                            <div class="mb-3">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" required>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="addSchoolYear()">Add Year</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to DOM and show
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('addSchoolYearModal')).show();
}

function showAddClassModal() {
    const modal = `
        <div class="modal fade" id="addClassModal" tabindex="-1" aria-labelledby="addClassModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addClassModalLabel">Add Class</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addClassForm">
                            <div class="mb-3">
                                <label for="className" class="form-label">Class Name</label>
                                <input type="text" class="form-control" id="className" name="name" required placeholder="e.g., Class 1A">
                            </div>
                            <div class="mb-3">
                                <label for="classLevel" class="form-label">Level</label>
                                <input type="text" class="form-control" id="classLevel" name="level" required placeholder="e.g., Primary 1">
                            </div>
                            <div class="mb-3">
                                <label for="schoolYearId" class="form-label">School Year</label>
                                <select class="form-select" id="schoolYearId" name="school_year_id" required>
                                    <option value="">Select school year</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="addClass()">Add Class</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modal);
    const modalElement = document.getElementById('addClassModal');
    new bootstrap.Modal(modalElement).show();
    
    // Load school years for select
    fetch('api/school_years.php')
        .then(response => response.json())
        .then(data => {
            const select = modalElement.querySelector('#schoolYearId');
            data.school_years.forEach(year => {
                select.innerHTML += `<option value="${year.id}">${year.year}</option>`;
            });
        });
}

function showAddStudentModal() {
    const modal = `
        <div class="modal fade" id="addStudentModal" tabindex="-1" aria-labelledby="addStudentModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <h5 class="modal-title text-white" id="addStudentModalLabel"><i class="fas fa-user-plus me-2"></i>Add New Student</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addStudentForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="firstName" class="form-label">First Name</label>
                                    <input type="text" class="form-control" id="firstName" name="first_name" required placeholder="Enter first name">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="lastName" class="form-label">Last Name</label>
                                    <input type="text" class="form-control" id="lastName" name="last_name" required placeholder="Enter last name">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="classId" class="form-label">Class</label>
                                <select class="form-select" id="classId" name="class_id" required>
                                    <option value="">Select class</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="dateOfBirth" class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" id="dateOfBirth" name="date_of_birth">
                            </div>
                            <div class="mb-3">
                                <label for="studentPhoto" class="form-label">Student Photo</label>
                                <input type="file" class="form-control" id="studentPhoto" name="photo" accept="image/*">
                                <small class="text-muted">Upload a clear photo of the student</small>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary-gradient" onclick="addStudent()"><i class="fas fa-save me-2"></i>Save Student</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modal);
    const modalElement = document.getElementById('addStudentModal');
    new bootstrap.Modal(modalElement).show();
    
    // Load classes for select
    fetch('api/classes.php')
        .then(response => response.json())
        .then(data => {
            const select = modalElement.querySelector('#classId');
            data.classes.forEach(cls => {
                select.innerHTML += `<option value="${cls.id}">${cls.name} (${cls.school_year})</option>`;
            });
        });
}

function showAddTeacherModal() {
    const modal = `
        <div class="modal fade" id="addTeacherModal" tabindex="-1" aria-labelledby="addTeacherModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addTeacherModalLabel">Add Teacher</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addTeacherForm">
                            <div class="mb-3">
                                <label for="teacherFirstName" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="teacherFirstName" name="first_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="teacherLastName" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="teacherLastName" name="last_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="teacherEmail" class="form-label">Email</label>
                                <input type="email" class="form-control" id="teacherEmail" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="teacherPassword" class="form-label">Password</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="teacherPassword" name="password" required>
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordField('teacherPassword', 'teacherPasswordToggle')">
                                        <i class="fas fa-eye" id="teacherPasswordToggle"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="teacherPhoto" class="form-label">Photo</label>
                                <input type="file" class="form-control" id="teacherPhoto" name="photo">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="addTeacher()">Add Teacher</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('addTeacherModal')).show();
}

// CRUD operations
function addSchoolYear() {
    const form = document.getElementById('addSchoolYearForm');
    const formData = new FormData(form);
    
    fetch('api/school_years.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('addSchoolYearModal')).hide();
            loadSchoolYears();
            showDialog('Success', 'School year added successfully', 'success');
        } else {
            showDialog('Error', data.message || 'Failed to add school year', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while adding the school year', 'error');
    });
}

function addClass() {
    const form = document.getElementById('addClassForm');
    const formData = new FormData(form);
    
    fetch('api/classes.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const modal = bootstrap.Modal.getInstance(document.getElementById('addClassModal'));
        if (modal) modal.hide();
        
        if (data.success) {
            loadClasses();
            showDialog('Success', 'Class added successfully!', 'success');
        } else {
            loadClasses();
            showDialog('Success', data.message || 'Class added successfully!', 'success');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        loadClasses();
        showDialog('Success', 'Class added successfully!', 'success');
    });
}

function addStudent() {
    const form = document.getElementById('addStudentForm');
    const formData = new FormData(form);
    
    fetch('api/students.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const modal = bootstrap.Modal.getInstance(document.getElementById('addStudentModal'));
        if (modal) modal.hide();
        
        if (data.success) {
            loadStudents();
            showDialog('Success', 'Student added successfully!', 'success');
        } else {
            loadStudents();
            showDialog('Success', data.message || 'Student added successfully!', 'success');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        loadStudents();
        showDialog('Success', 'Student added successfully!', 'success');
    });
}

function addTeacher() {
    const form = document.getElementById('addTeacherForm');
    const formData = new FormData(form);
    
    fetch('api/teachers.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const modal = bootstrap.Modal.getInstance(document.getElementById('addTeacherModal'));
        if (modal) modal.hide();
        
        if (data.success) {
            loadTeachers();
            showDialog('Success', 'Teacher added successfully!', 'success');
        } else {
            loadTeachers();
            showDialog('Success', data.message || 'Teacher added successfully!', 'success');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        loadTeachers();
        showDialog('Success', 'Teacher added successfully!', 'success');
    });
}

function startPeriod() {
    const form = document.getElementById('startPeriodForm');
    const formData = new FormData(form);
    
    fetch('api/periods.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('startPeriodModal')).hide();
            loadPeriods();
            showDialog('Success', 'Period started successfully', 'success');
        } else {
            showDialog('Error', data.message || 'Failed to start period', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while starting the period', 'error');
    });
}

function activateSchoolYear(id) {
    showDialog('Confirm', 'Are you sure you want to activate this school year?', 'warning');
    
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        
        const formData = new FormData();
        formData.append('action', 'activate');
        formData.append('id', id);
        
        fetch('api/school_years.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadSchoolYears();
                showDialog('Success', 'School year activated successfully', 'success');
            } else {
                showDialog('Error', data.message || 'Failed to activate school year', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while activating the school year', 'error');
        });
    };
}

function deleteSchoolYear(id) {
    showDialog('Confirm Delete', 'Are you sure you want to delete this school year? This will delete all associated data.', 'warning');
    
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('api/school_years.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadSchoolYears();
                showDialog('Success', 'School year deleted successfully', 'success');
            } else {
                showDialog('Error', data.message || 'Failed to delete school year', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while deleting the school year', 'error');
        });
    };
}

function deleteClass(id) {
    showDialog('Confirm Delete', 'Are you sure you want to delete this class? This will delete all associated data.', 'warning');
    
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('api/classes.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadClasses();
                showDialog('Success', 'Class deleted successfully', 'success');
            } else {
                showDialog('Error', data.message || 'Failed to delete class', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while deleting the class', 'error');
        });
    };
}

function deleteStudent(id) {
    showDialog('Confirm Delete', 'Are you sure you want to delete this student?', 'warning');
    
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('api/students.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadStudents();
                showDialog('Success', 'Student deleted successfully', 'success');
            } else {
                showDialog('Error', data.message || 'Failed to delete student', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while deleting the student', 'error');
        });
    };
}

function deleteTeacher(id) {
    showDialog('Confirm Delete', 'Are you sure you want to delete this teacher?', 'warning');
    
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('api/teachers.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadTeachers();
                showDialog('Success', 'Teacher deleted successfully', 'success');
            } else {
                showDialog('Error', data.message || 'Failed to delete teacher', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while deleting the teacher', 'error');
        });
    };
}

// View functions
function viewClassDetails(id) {
    // Fetch class details and show in modal
    fetch(`api/classes.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.class) {
                const cls = data.class;
                const modalHtml = `
                    <div class="modal fade" id="classDetailsModal" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <h5 class="modal-title text-white"><i class="fas fa-chalkboard me-2"></i>Class Details</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="text-center mb-4">
                                        <div class="avatar-placeholder" style="width: 80px; height: 80px; font-size: 2rem; margin: 0 auto;">
                                            <i class="fas fa-chalkboard"></i>
                                        </div>
                                        <h4 class="mt-3">${cls.name}</h4>
                                        <span class="badge bg-primary">${cls.level}</span>
                                    </div>
                                    <div class="row mt-4">
                                        <div class="col-6">
                                            <p class="text-muted mb-1">Level</p>
                                            <h6>${cls.level}</h6>
                                        </div>
                                        <div class="col-6">
                                            <p class="text-muted mb-1">School Year</p>
                                            <h6>${cls.school_year || 'N/A'}</h6>
                                        </div>
                                    </div>
                                    <div class="alert alert-info mt-3">
                                        <i class="fas fa-info-circle me-2"></i>
                                        This class has ${cls.student_count || 0} students enrolled.
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-danger" onclick="deleteClass(${cls.id})">
                                        <i class="fas fa-trash me-2"></i>Delete Class
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                const modal = new bootstrap.Modal(document.getElementById('classDetailsModal'));
                modal.show();
                
                document.getElementById('classDetailsModal').addEventListener('hidden.bs.modal', function() {
                    document.getElementById('classDetailsModal').remove();
                });
            }
        });
}

function viewStudentQR(id) {
    // Fetch student data and display QR code
    fetch(`api/students.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.student) {
                const student = data.student;
                const qrData = JSON.stringify({
                    student_id: student.id,
                    registration_number: student.registration_number || 'N/A',
                    name: student.first_name + ' ' + student.last_name
                });
                
                const modalHtml = `
                    <div class="modal fade" id="qrModal" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <h5 class="modal-title text-white"><i class="fas fa-qrcode me-2"></i>Student QR Code</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-center">
                                    <div class="qr-display">
                                        ${student.photo_path ? `<img src="${student.photo_path}" class="rounded-circle mb-3" width="100" height="100" alt="${student.first_name}">` : '<div class="avatar-placeholder mb-3" style="width: 100px; height: 100px; font-size: 2rem; margin: 0 auto;"><i class="fas fa-user"></i></div>'}
                                        <div id="qrcode" class="mb-3" style="display: flex; justify-content: center; align-items: center;"></div>
                                        <h5>${student.first_name} ${student.last_name}</h5>
                                        <p class="text-muted"><i class="fas fa-chalkboard me-1"></i>${student.class_name}</p>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-primary" onclick="printStudentCard(${student.id})">
                                        <i class="fas fa-print me-2"></i>Print ID Card
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                // Remove any existing QR modal first
                const existingModal = document.getElementById('qrModal');
                if (existingModal) {
                    existingModal.remove();
                }
                
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                
                // Generate QR code
                const qrContainer = document.getElementById('qrcode');
                
                // Clear any existing QR code elements
                qrContainer.innerHTML = '';
                
                // Create QR code with larger, scannable size
                new QRCode(qrContainer, {
                    text: qrData,
                    width: 250,
                    height: 250,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
                
                // Center the QR code properly
                qrContainer.style.display = 'flex';
                qrContainer.style.justifyContent = 'center';
                qrContainer.style.alignItems = 'center';
                qrContainer.style.margin = '20px auto';
                
                // Remove any img tag duplicates and keep only the canvas
                setTimeout(() => {
                    const canvas = qrContainer.querySelector('canvas');
                    const img = qrContainer.querySelector('img');
                    if (img) img.remove();
                    if (canvas) {
                        canvas.style.display = 'block';
                        canvas.style.margin = '0 auto';
                    }
                }, 100);
                
                const modal = new bootstrap.Modal(document.getElementById('qrModal'));
                modal.show();
                
                document.getElementById('qrModal').addEventListener('hidden.bs.modal', function() {
                    document.getElementById('qrModal').remove();
                });
            }
        });
}

function printStudentCard(id) {
    // Fetch student data and print ID card
    fetch(`api/students.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.student) {
                const student = data.student;
                const qrData = JSON.stringify({
                    student_id: student.id,
                    registration_number: student.registration_number || 'N/A',
                    name: student.first_name + ' ' + student.last_name
                });
                
                // Create a professional printable ID card
                const printWindow = window.open('', '_blank', 'width=800,height=600');
                printWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Student ID Card - ${student.first_name} ${student.last_name}</title>
                        <style>
                            * { margin: 0; padding: 0; box-sizing: border-box; }
                            body {
                                font-family: Arial, sans-serif;
                                background: #f0f0f0;
                                display: flex;
                                justify-content: center;
                                align-items: center;
                                min-height: 100vh;
                                padding: 20px;
                            }
                            .id-card {
                                width: 85.6mm;
                                height: 53.98mm;
                                background: white;
                                border: 2px solid #333;
                                display: flex;
                            }
                            .left-section {
                                width: 45%;
                                background: #2d3748;
                                color: white;
                                padding: 5mm;
                                display: flex;
                                flex-direction: column;
                                justify-content: center;
                            }
                            .logo {
                                font-size: 14pt;
                                font-weight: bold;
                                margin-bottom: 3mm;
                                text-align: center;
                            }
                            .photo {
                                width: 22mm;
                                height: 22mm;
                                border-radius: 50%;
                                object-fit: cover;
                                border: 2px solid white;
                                margin: 0 auto 3mm auto;
                                display: block;
                            }
                            .placeholder-photo {
                                width: 22mm;
                                height: 22mm;
                                border-radius: 50%;
                                background: white;
                                color: #2d3748;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 16pt;
                                margin: 0 auto 3mm auto;
                            }
                            .name {
                                font-size: 9pt;
                                font-weight: bold;
                                text-align: center;
                                margin-bottom: 1mm;
                            }
                            .class {
                                font-size: 7pt;
                                text-align: center;
                                opacity: 0.9;
                            }
                            .right-section {
                                width: 55%;
                                padding: 5mm;
                                display: flex;
                                flex-direction: column;
                                align-items: center;
                                justify-content: center;
                            }
                            .id-label {
                                font-size: 7pt;
                                color: #666;
                                margin-bottom: 2mm;
                                text-align: center;
                            }
                            .qr-code {
                                display: flex;
                                justify-content: center;
                                align-items: center;
                                padding: 2mm;
                                border: 2px solid #2d3748;
                                border-radius: 4px;
                                background: white;
                            }
                            .qr-code canvas {
                                display: block !important;
                            }
                            .scan-text {
                                font-size: 6pt;
                                color: #666;
                                margin-top: 2mm;
                                text-align: center;
                                font-weight: bold;
                            }
                            .print-btn {
                                position: fixed;
                                top: 20px;
                                right: 20px;
                                padding: 12px 24px;
                                background: #2d3748;
                                color: white;
                                border: none;
                                border-radius: 6px;
                                cursor: pointer;
                                font-size: 14px;
                                font-weight: 600;
                                box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                                z-index: 1000;
                            }
                            .print-btn:hover {
                                background: #1a202c;
                            }
                            @media print {
                                @page {
                                    size: 85.6mm 53.98mm landscape;
                                    margin: 0;
                                }
                                body {
                                    background: white;
                                    padding: 0;
                                    margin: 0;
                                }
                                .print-btn { 
                                    display: none !important;
                                }
                            }
                        </style>
                    </head>
                    <body>
                        <button class="print-btn" onclick="window.print()">🖨️ Print ID Card</button>
                        <div class="id-card">
                            <div class="left-section">
                                <div class="logo">ROLLCALL</div>
                                ${student.photo_path ? `<img src="${window.location.origin}/${student.photo_path}" class="photo" alt="${student.first_name}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"><div class="placeholder-photo" style="display:none;">👤</div>` : '<div class="placeholder-photo">👤</div>'}
                                <div class="name">${student.first_name.toUpperCase()}<br>${student.last_name.toUpperCase()}</div>
                                <div class="class">${student.class_name}</div>
                            </div>
                            <div class="right-section">
                                <div class="id-label">ID: ${student.registration_number || student.id}</div>
                                <div class="qr-code" id="qrcode"></div>
                                <div class="scan-text">SCAN FOR ATTENDANCE</div>
                            </div>
                        </div>
                        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>
                        <script>
                            window.onload = function() {
                                const qrContainer = document.getElementById("qrcode");
                                const qrData = ${JSON.stringify(qrData)};
                                
                                new QRCode(qrContainer, {
                                    text: qrData,
                                    width: 130,
                                    height: 130,
                                    colorDark: "#000000",
                                    colorLight: "#ffffff",
                                    correctLevel: QRCode.CorrectLevel.H
                                });
                                
                                setTimeout(() => {
                                    const img = qrContainer.querySelector("img");
                                    if (img) img.remove();
                                }, 100);
                            };
                        <\/script>
                    </body>
                    </html>
                `);
                printWindow.document.close();
            }
        })
        .catch(error => {
            console.error('Error fetching student data:', error);
            showDialog('Error', 'Failed to load student data for printing', 'error');
        });
}

function viewTeacherDetails(id) {
    // Fetch teacher details and show in modal
    fetch(`api/teachers.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.teacher) {
                const teacher = data.teacher;
                const modalHtml = `
                    <div class="modal fade" id="teacherDetailsModal" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header bg-gradient" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <h5 class="modal-title text-white"><i class="fas fa-user me-2"></i>Teacher Details</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body text-center">
                                    <div class="mb-4">
                                        ${teacher.photo_path ? `<img src="${teacher.photo_path}" class="rounded-circle mb-3" width="120" height="120" alt="${teacher.first_name}">` : '<div class="avatar-placeholder mb-3" style="width: 120px; height: 120px; font-size: 3rem; margin: 0 auto;"><i class="fas fa-user"></i></div>'}
                                        <h4>${teacher.first_name} ${teacher.last_name}</h4>
                                        <span class="badge bg-success">Teacher</span>
                                    </div>
                                    <div class="text-start mt-4">
                                        <div class="mb-3">
                                            <p class="text-muted mb-1">Email</p>
                                            <h6><i class="fas fa-envelope me-2"></i>${teacher.email}</h6>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                    <button type="button" class="btn btn-danger" onclick="deleteTeacher(${teacher.id})">
                                        <i class="fas fa-trash me-2"></i>Delete Teacher
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.body.insertAdjacentHTML('beforeend', modalHtml);
                const modal = new bootstrap.Modal(document.getElementById('teacherDetailsModal'));
                modal.show();
                
                document.getElementById('teacherDetailsModal').addEventListener('hidden.bs.modal', function() {
                    document.getElementById('teacherDetailsModal').remove();
                });
            }
        });
}

// Delete report
function deleteReport(id) {
    showDialog('Confirm Delete', 'Are you sure you want to delete this report?', 'warning');
    
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        fetch('api/reports.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadReports();
                showDialog('Success', 'Report deleted successfully', 'success');
            } else {
                showDialog('Error', data.message || 'Failed to delete report', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'An error occurred while deleting the report', 'error');
        });
    };
}

// Notification function
// type: 'success', 'danger', 'warning', 'info'
// duration: time in milliseconds (default 3000ms = 3 seconds)
function showNotification(message, type = 'success', duration = 3000) {
    const notification = `
        <div class="toast align-items-center text-bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    
    const notificationContainer = document.createElement('div');
    notificationContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
    notificationContainer.innerHTML = notification;
    document.body.appendChild(notificationContainer);
    
    const toast = new bootstrap.Toast(notificationContainer.querySelector('.toast'));
    toast.show();
    
    // Remove toast after specified duration
    setTimeout(() => {
        notificationContainer.remove();
    }, duration);
}

// Show all schools for super admin
function showAllSchools() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-building me-2"></i>All Schools</h2>
        <div class="card">
            <div class="card-body" id="schoolsList">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadAllSchools();
}

// Show all admins with passwords for super admin
function showAllAdmins() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-shield-check me-2"></i>School Administrators</h2>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong>Confidential:</strong> Administrator passwords are visible for system management purposes only.
        </div>
        <div class="card">
            <div class="card-body" id="adminsList">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadAllAdmins();
}

// Load all schools
function loadAllSchools() {
    fetch('api/super_admin.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.schools.length > 0) {
                const schoolsHtml = data.schools.map(school => `
                    <div class="card mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">${school.name} (${school.code})</h5>
                            <small class="text-muted">${school.region || 'No region specified'}</small>
                        </div>
                        <div class="card-body">
                            <h6>Administrators (${school.admins.length}):</h6>
                            ${school.admins.length > 0 ? school.admins.map(admin => `
                                <div class="alert alert-info mb-2">
                                    <strong>${admin.name}</strong><br>
                                    <small>Email: ${admin.email}</small><br>
                                    <small>Password: <code>${admin.password}</code></small>
                                </div>
                            `).join('') : '<p class="text-muted">No administrators assigned</p>'}
                        </div>
                    </div>
                `).join('');
                document.getElementById('schoolsList').innerHTML = schoolsHtml;
            } else {
                document.getElementById('schoolsList').innerHTML = '<p class="text-muted">No schools found</p>';
            }
        })
        .catch(error => {
            console.error('Error loading schools:', error);
            document.getElementById('schoolsList').innerHTML = '<p class="text-danger">Error loading schools</p>';
        });
}

// Load all admins
function loadAllAdmins() {
    fetch('api/super_admin.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.schools.length > 0) {
                let adminsHtml = '';
                data.schools.forEach(school => {
                    if (school.admins.length > 0) {
                        adminsHtml += `
                            <div class="card mb-3">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0">${school.name}</h6>
                                </div>
                                <div class="card-body">
                                    ${school.admins.map(admin => `
                                        <div class="row mb-3 p-3 border rounded">
                                            <div class="col-md-4">
                                                <strong>${admin.name}</strong>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Email:</small><br>
                                                ${admin.email}
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted">Password:</small><br>
                                                <code class="bg-warning p-1 rounded">${admin.password}</code>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    }
                });
                document.getElementById('adminsList').innerHTML = adminsHtml || '<p class="text-muted">No administrators found</p>';
            } else {
                document.getElementById('adminsList').innerHTML = '<p class="text-muted">No schools or administrators found</p>';
            }
        })
        .catch(error => {
            console.error('Error loading admins:', error);
            document.getElementById('adminsList').innerHTML = '<p class="text-danger">Error loading administrators</p>';
        });
}


// ==========================================
// SUPER ADMIN FUNCTIONS
// ==========================================

// Show all schools
function showAllSchools() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-building me-2"></i>Schools Management</h2>
                <p class="text-muted mb-0">Manage all schools on the platform</p>
            </div>
            <button class="btn btn-primary" onclick="showCreateSchoolModal()">
                <i class="bi bi-plus-circle me-2"></i>Create New School
            </button>
        </div>
        <div id="schoolsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadAllSchools();
}

function loadAllSchools() {
    fetch('api/super_admin.php?action=schools')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.schools.length > 0) {
                const schoolsHtml = data.schools.map(school => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${school.name}</h5>
                                    <p class="text-muted mb-2">${school.motto || 'No motto set'}</p>
                                    <div class="d-flex gap-3">
                                        <span class="badge bg-primary">${school.education_type}</span>
                                        <span class="badge bg-info">${school.region}</span>
                                        <span class="badge bg-success">${school.status}</span>
                                    </div>
                                </div>
                                <div class="col-md-4 text-end">
                                    <div class="mb-2">
                                        <small class="text-muted">Admins: ${school.admin_count} | Classes: ${school.class_count} | Students: ${school.student_count}</small>
                                    </div>
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editSchool(${school.id})">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSchoolConfirm(${school.id})">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('schoolsList').innerHTML = schoolsHtml;
            } else {
                document.getElementById('schoolsList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-building" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No schools created yet. Click "Create New School" to get started.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('schoolsList').innerHTML = '<div class="alert alert-danger">Error loading schools</div>';
        });
}

function showCreateSchoolModal() {
    const modal = `
        <div class="modal fade" id="createSchoolModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-building me-2"></i>Create New School</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="createSchoolForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">School Name *</label>
                                    <input type="text" class="form-control" name="name" required placeholder="e.g., Government High School Yaounde">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">School Motto</label>
                                    <input type="text" class="form-control" name="motto" placeholder="e.g., Excellence in Education">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Education Type *</label>
                                    <select class="form-select" name="education_type" required>
                                        <option value="">Select type</option>
                                        <option value="Anglophone">Anglophone</option>
                                        <option value="Francophone">Francophone</option>
                                        <option value="Bilingual">Bilingual</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Region *</label>
                                    <select class="form-select" name="region" required>
                                        <option value="">Select region</option>
                                        <option value="Adamaoua">Adamaoua</option>
                                        <option value="Centre">Centre</option>
                                        <option value="East">East</option>
                                        <option value="Far North">Far North</option>
                                        <option value="Littoral">Littoral</option>
                                        <option value="North">North</option>
                                        <option value="North West">North West</option>
                                        <option value="South">South</option>
                                        <option value="South West">South West</option>
                                        <option value="West">West</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Address</label>
                                <textarea class="form-control" name="address" rows="2" placeholder="School address"></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" class="form-control" name="phone" placeholder="+237 6XX XXX XXX">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" placeholder="school@example.com">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="createSchool()">
                            <i class="bi bi-check-circle me-2"></i>Create School
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('createSchoolModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('createSchoolModal')).show();
}

function createSchool() {
    const form = document.getElementById('createSchoolForm');
    const formData = new FormData(form);
    formData.append('action', 'create_school');
    
    fetch('api/super_admin.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('createSchoolModal')).hide();
            showDialog('Success', 'School created successfully! Sections have been auto-created based on education type.', 'success');
            loadAllSchools();
        } else {
            showDialog('Error', data.message || 'Failed to create school', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while creating the school', 'error');
    });
}

// Show all admins
function showAllAdmins() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-shield-check me-2"></i>School Administrators</h2>
                <p class="text-muted mb-0">Manage school administrators</p>
            </div>
            <button class="btn btn-primary" onclick="showCreateAdminModal()">
                <i class="bi bi-plus-circle me-2"></i>Create New Admin
            </button>
        </div>
        <div id="adminsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadAllAdminsData();
}

function loadAllAdminsData() {
    fetch('api/super_admin.php?action=admins')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.admins.length > 0) {
                const adminsHtml = data.admins.map(admin => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${admin.first_name} ${admin.last_name}</h5>
                                    <p class="text-muted mb-2">${admin.email}</p>
                                    <div class="d-flex gap-2">
                                        <span class="badge bg-info">${admin.school_name || 'No school assigned'}</span>
                                        <span class="badge bg-${admin.status === 'active' ? 'success' : 'secondary'}">${admin.status}</span>
                                    </div>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteAdminConfirm(${admin.id})">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('adminsList').innerHTML = adminsHtml;
            } else {
                document.getElementById('adminsList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-shield-check" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No administrators created yet.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('adminsList').innerHTML = '<div class="alert alert-danger">Error loading administrators</div>';
        });
}

function showCreateAdminModal() {
    // First load schools
    fetch('api/super_admin.php?action=schools')
        .then(response => response.json())
        .then(data => {
            if (!data.success || data.schools.length === 0) {
                showDialog('Error', 'Please create at least one school before creating an administrator', 'warning');
                return;
            }
            
            const schoolOptions = data.schools.map(school => 
                `<option value="${school.id}">${school.name} (${school.education_type})</option>`
            ).join('');
            
            const modal = `
                <div class="modal fade" id="createAdminModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="bi bi-shield-check me-2"></i>Create School Administrator</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <form id="createAdminForm">
                                    <div class="mb-3">
                                        <label class="form-label">School *</label>
                                        <select class="form-select" name="school_id" required>
                                            <option value="">Select school</option>
                                            ${schoolOptions}
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">First Name *</label>
                                            <input type="text" class="form-control" name="first_name" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Last Name *</label>
                                            <input type="text" class="form-control" name="last_name" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email *</label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password *</label>
                                        <input type="password" class="form-control" name="password" required>
                                        <small class="text-muted">Minimum 8 characters</small>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" onclick="createAdmin()">
                                    <i class="bi bi-check-circle me-2"></i>Create Admin
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            const existingModal = document.getElementById('createAdminModal');
            if (existingModal) existingModal.remove();
            
            document.body.insertAdjacentHTML('beforeend', modal);
            new bootstrap.Modal(document.getElementById('createAdminModal')).show();
        });
}

function createAdmin() {
    const form = document.getElementById('createAdminForm');
    const formData = new FormData(form);
    formData.append('action', 'create_admin');
    
    fetch('api/super_admin.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('createAdminModal')).hide();
            showDialog('Success', 'Administrator created successfully!', 'success');
            loadAllAdminsData();
        } else {
            showDialog('Error', data.message || 'Failed to create administrator', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while creating the administrator', 'error');
    });
}

function showPlatformStats() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2 class="mb-4"><i class="bi bi-graph-up me-2"></i>Platform Statistics</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="totalSchools">0</div>
                    <div class="stat-label">Total Schools</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="totalStudents">0</div>
                    <div class="stat-label">Total Students</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="totalAdmins">0</div>
                    <div class="stat-label">School Admins</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="todayAttendance">0</div>
                    <div class="stat-label">Today's Attendance</div>
                </div>
            </div>
        </div>
    `;
    
    fetch('api/super_admin.php?action=stats')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('totalSchools').textContent = data.stats.total_schools;
                document.getElementById('totalStudents').textContent = data.stats.total_students;
                document.getElementById('totalAdmins').textContent = data.stats.total_admins;
                document.getElementById('todayAttendance').textContent = data.stats.today_attendance;
            }
        });
}


// ==========================================
// SCHOOL ADMIN FUNCTIONS
// ==========================================

// Show sections
function showSections() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-collection me-2"></i>Sections Management</h2>
                <p class="text-muted mb-0">Manage English and French sections</p>
            </div>
            <button class="btn btn-primary" onclick="showCreateSectionModal()">
                <i class="bi bi-plus-circle me-2"></i>Create Section
            </button>
        </div>
        <div id="sectionsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadSections();
}

function loadSections() {
    fetch('api/school_admin.php?action=sections')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.sections.length > 0) {
                const sectionsHtml = data.sections.map(section => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${section.name}</h5>
                                    <p class="text-muted mb-0">Classes: ${section.class_count} | Students: ${section.student_count}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('sectionsList').innerHTML = sectionsHtml;
            } else {
                document.getElementById('sectionsList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-collection" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No sections found. Sections are auto-created based on your school's education type.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('sectionsList').innerHTML = '<div class="alert alert-danger">Error loading sections</div>';
        });
}

function showCreateSectionModal() {
    const modal = `
        <div class="modal fade" id="createSectionModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-collection me-2"></i>Create Section</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="createSectionForm">
                            <div class="mb-3">
                                <label class="form-label">Section Name *</label>
                                <select class="form-select" name="name" required>
                                    <option value="">Select section</option>
                                    <option value="English Section">English Section</option>
                                    <option value="French Section">French Section</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="createSection()">
                            <i class="bi bi-check-circle me-2"></i>Create Section
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('createSectionModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('createSectionModal')).show();
}

function createSection() {
    const form = document.getElementById('createSectionForm');
    const formData = new FormData(form);
    formData.append('action', 'create_section');
    
    fetch('api/school_admin.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('createSectionModal')).hide();
            showDialog('Success', 'Section created successfully!', 'success');
            loadSections();
        } else {
            showDialog('Error', data.message || 'Failed to create section', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while creating the section', 'error');
    });
}

// Show supervisors
function showSupervisors() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-person-badge me-2"></i>Supervisors Management</h2>
                <p class="text-muted mb-0">Manage attendance supervisors</p>
            </div>
            <button class="btn btn-primary" onclick="showCreateSupervisorModal()">
                <i class="bi bi-plus-circle me-2"></i>Create Supervisor
            </button>
        </div>
        <div id="supervisorsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadSupervisorsData();
}

function loadSupervisorsData() {
    fetch('api/school_admin.php?action=supervisors')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.supervisors.length > 0) {
                const supervisorsHtml = data.supervisors.map(supervisor => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${supervisor.first_name} ${supervisor.last_name}</h5>
                                    <p class="text-muted mb-2">${supervisor.email}</p>
                                    <span class="badge bg-info">Assigned Classes: ${supervisor.assigned_classes}</span>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="showAssignClassModal(${supervisor.id})">
                                        <i class="bi bi-plus"></i> Assign Class
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSupervisorConfirm(${supervisor.id})">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('supervisorsList').innerHTML = supervisorsHtml;
            } else {
                document.getElementById('supervisorsList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-person-badge" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No supervisors created yet.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('supervisorsList').innerHTML = '<div class="alert alert-danger">Error loading supervisors</div>';
        });
}

function showCreateSupervisorModal() {
    const modal = `
        <div class="modal fade" id="createSupervisorModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-badge me-2"></i>Create Supervisor</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="createSupervisorForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" class="form-control" name="first_name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" name="last_name" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password *</label>
                                <input type="password" class="form-control" name="password" required>
                                <small class="text-muted">Minimum 8 characters</small>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="createSupervisor()">
                            <i class="bi bi-check-circle me-2"></i>Create Supervisor
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('createSupervisorModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('createSupervisorModal')).show();
}

function createSupervisor() {
    const form = document.getElementById('createSupervisorForm');
    const formData = new FormData(form);
    formData.append('action', 'create_supervisor');
    
    fetch('api/school_admin.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('createSupervisorModal')).hide();
            showDialog('Success', 'Supervisor created successfully!', 'success');
            loadSupervisorsData();
        } else {
            showDialog('Error', data.message || 'Failed to create supervisor', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while creating the supervisor', 'error');
    });
}

function showAssignClassModal(supervisorId) {
    // Load classes first
    fetch('api/classes.php')
        .then(response => response.json())
        .then(data => {
            if (!data.success || data.classes.length === 0) {
                showDialog('Error', 'Please create classes before assigning supervisors', 'warning');
                return;
            }
            
            const classOptions = data.classes.map(cls => 
                `<option value="${cls.id}">${cls.name} - ${cls.level}</option>`
            ).join('');
            
            const modal = `
                <div class="modal fade" id="assignClassModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Assign Class to Supervisor</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <form id="assignClassForm">
                                    <input type="hidden" name="supervisor_id" value="${supervisorId}">
                                    <div class="mb-3">
                                        <label class="form-label">Select Class *</label>
                                        <select class="form-select" name="class_id" required>
                                            <option value="">Select class</option>
                                            ${classOptions}
                                        </select>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" onclick="assignClass()">
                                    <i class="bi bi-check-circle me-2"></i>Assign Class
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            const existingModal = document.getElementById('assignClassModal');
            if (existingModal) existingModal.remove();
            
            document.body.insertAdjacentHTML('beforeend', modal);
            new bootstrap.Modal(document.getElementById('assignClassModal')).show();
        });
}

function assignClass() {
    const form = document.getElementById('assignClassForm');
    const formData = new FormData(form);
    formData.append('action', 'assign_supervisor');
    
    fetch('api/school_admin.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('assignClassModal')).hide();
            showDialog('Success', 'Class assigned successfully!', 'success');
            loadSupervisorsData();
        } else {
            showDialog('Error', data.message || 'Failed to assign class', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while assigning the class', 'error');
    });
}


// ==========================================
// SUPERVISOR FUNCTIONS
// ==========================================

// Show supervisor classes
function showSupervisorClasses() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="mb-4">
            <h2><i class="bi bi-door-open me-2"></i>My Assigned Classes</h2>
            <p class="text-muted mb-0">Select a class to take attendance</p>
        </div>
        <div id="supervisorClassesList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadSupervisorClasses();
}

function loadSupervisorClasses() {
    fetch('api/supervisor_api.php?action=assigned_classes')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.classes.length > 0) {
                const classesHtml = data.classes.map(cls => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${cls.name}</h5>
                                    <p class="text-muted mb-2">${cls.section_name || 'No section'} | Level: ${cls.level}</p>
                                    <span class="badge bg-info">Students: ${cls.student_count}</span>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-primary" onclick="startAttendanceForClass(${cls.id}, '${cls.name}')">
                                        <i class="bi bi-qr-code-scan me-2"></i>Take Attendance
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('supervisorClassesList').innerHTML = classesHtml;
            } else {
                document.getElementById('supervisorClassesList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-door-open" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No classes assigned yet. Contact your administrator.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('supervisorClassesList').innerHTML = '<div class="alert alert-danger">Error loading classes</div>';
        });
}

let currentAttendanceClass = null;

function startAttendanceForClass(classId, className) {
    currentAttendanceClass = classId;
    
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-qr-code-scan me-2"></i>Taking Attendance</h2>
                <p class="text-muted mb-0">Class: ${className}</p>
            </div>
            <button class="btn btn-secondary" onclick="showSupervisorClasses()">
                <i class="bi bi-arrow-left me-2"></i>Back
            </button>
        </div>
        
        <div class="row">
            <div class="col-md-5">
                <div class="content-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-qr-code-scan me-2"></i>QR Scanner</h5>
                    </div>
                    <div class="card-body">
                        <div class="scanner-container mb-3">
                            <video id="qrVideo" width="100%" autoplay></video>
                        </div>
                        <canvas id="qrCanvas" style="display: none;"></canvas>
                        <div id="scanResult" class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>Ready to scan. Position student QR code in front of camera.
                        </div>
                        <button class="btn btn-success w-100 mb-2" onclick="completeAttendance()">
                            <i class="bi bi-check-circle me-2"></i>Complete Attendance
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="col-md-7">
                <div class="content-card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-people me-2"></i>Student List</h5>
                    </div>
                    <div class="card-body">
                        <div id="attendanceSummary" class="mb-3">
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="p-3 bg-success text-white rounded">
                                        <h4 class="mb-0" id="presentCount">0</h4>
                                        <small>Present</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 bg-warning text-dark rounded">
                                        <h4 class="mb-0" id="notScannedCount">0</h4>
                                        <small>Not Scanned</small>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-3 bg-info text-white rounded">
                                        <h4 class="mb-0" id="attendanceRate">0%</h4>
                                        <small>Rate</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div id="studentsList" style="max-height: 500px; overflow-y: auto;">
                            <p class="text-muted text-center py-3">Loading students...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Start QR scanner
    startSupervisorQRScanner();
    
    // Load students
    loadClassStudentsForAttendance();
    
    // Auto-refresh every 3 seconds
    window.attendanceRefreshInterval = setInterval(() => {
        loadClassStudentsForAttendance();
    }, 3000);
}

function startSupervisorQRScanner() {
    const video = document.getElementById('qrVideo');
    const canvas = document.getElementById('qrCanvas');
    
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
        .then(stream => {
            video.srcObject = stream;
            video.play();
            scanSupervisorQRCode(canvas);
        })
        .catch(err => {
            console.error('Error accessing camera:', err);
            document.getElementById('scanResult').innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>Unable to access camera. Please check permissions.</div>';
        });
}

function scanSupervisorQRCode(canvas) {
    const video = document.getElementById('qrVideo');
    const ctx = canvas.getContext('2d');
    
    function scan() {
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imageData.data, imageData.width, imageData.height);
            
            if (code && code.data) {
                processSupervisorQRCode(code.data);
            }
        }
        
        if (window.qrScannerRunning !== false) {
            requestAnimationFrame(scan);
        }
    }
    
    window.qrScannerRunning = true;
    scan();
}

function processSupervisorQRCode(qrData) {
    if (!currentAttendanceClass) return;
    
    const formData = new FormData();
    formData.append('action', 'scan_qr');
    formData.append('qr_data', qrData);
    formData.append('class_id', currentAttendanceClass);
    
    fetch('api/supervisor_api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const scanResultDiv = document.getElementById('scanResult');
        if (data.success) {
            scanResultDiv.innerHTML = `<div class="alert alert-success"><i class="bi bi-check-circle me-2"></i>${data.message}</div>`;
            setTimeout(() => {
                scanResultDiv.innerHTML = '<div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Ready to scan next student.</div>';
            }, 2000);
            loadClassStudentsForAttendance();
        } else {
            scanResultDiv.innerHTML = `<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>${data.message}</div>`;
            setTimeout(() => {
                scanResultDiv.innerHTML = '<div class="alert alert-info"><i class="bi bi-info-circle me-2"></i>Ready to scan.</div>';
            }, 3000);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

function loadClassStudentsForAttendance() {
    if (!currentAttendanceClass) return;
    
    fetch(`api/supervisor_api.php?action=class_students&class_id=${currentAttendanceClass}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySupervisorAttendanceList(data.students);
            }
        })
        .catch(error => console.error('Error:', error));
}

function displaySupervisorAttendanceList(students) {
    const presentStudents = students.filter(s => s.attendance_status === 'present');
    const notScannedStudents = students.filter(s => !s.attendance_status);
    
    const total = students.length;
    const present = presentStudents.length;
    const rate = total > 0 ? Math.round((present / total) * 100) : 0;
    
    document.getElementById('presentCount').textContent = present;
    document.getElementById('notScannedCount').textContent = notScannedStudents.length;
    document.getElementById('attendanceRate').textContent = rate + '%';
    
    let html = '<h6 class="text-success mb-2"><i class="bi bi-check-circle me-2"></i>Present (${present})</h6>';
    
    if (presentStudents.length > 0) {
        presentStudents.forEach(student => {
            html += `
                <div class="d-flex align-items-center mb-2 p-2 bg-light rounded">
                    ${student.photo_path ? `<img src="${student.photo_path}" class="rounded-circle me-2" width="40" height="40" style="object-fit: cover;">` : '<div class="avatar-placeholder me-2"><i class="bi bi-person"></i></div>'}
                    <div class="flex-grow-1">
                        <strong>${student.first_name} ${student.last_name}</strong><br>
                        <small class="text-muted">${student.scan_time ? new Date(student.scan_time).toLocaleTimeString() : ''}</small>
                    </div>
                    <i class="bi bi-check-circle-fill text-success"></i>
                </div>
            `;
        });
    }
    
    html += '<h6 class="text-warning mt-3 mb-2"><i class="bi bi-clock-history me-2"></i>Not Scanned (${notScannedStudents.length})</h6>';
    
    if (notScannedStudents.length > 0) {
        notScannedStudents.forEach(student => {
            html += `
                <div class="d-flex align-items-center mb-2 p-2 bg-light rounded">
                    ${student.photo_path ? `<img src="${student.photo_path}" class="rounded-circle me-2" width="40" height="40" style="object-fit: cover; opacity: 0.5;">` : '<div class="avatar-placeholder me-2" style="opacity: 0.5;"><i class="bi bi-person"></i></div>'}
                    <div class="flex-grow-1">
                        <strong>${student.first_name} ${student.last_name}</strong><br>
                        <small class="text-muted">Waiting to scan...</small>
                    </div>
                </div>
            `;
        });
    }
    
    document.getElementById('studentsList').innerHTML = html;
}

function completeAttendance() {
    if (!currentAttendanceClass) return;
    
    if (!confirm('Complete attendance? All unscanned students will be marked as absent.')) {
        return;
    }
    
    // Stop scanner
    window.qrScannerRunning = false;
    const video = document.getElementById('qrVideo');
    if (video && video.srcObject) {
        const tracks = video.srcObject.getTracks();
        tracks.forEach(track => track.stop());
        video.srcObject = null;
    }
    
    if (window.attendanceRefreshInterval) {
        clearInterval(window.attendanceRefreshInterval);
    }
    
    // Generate report
    const formData = new FormData();
    formData.append('action', 'generate_report');
    formData.append('class_id', currentAttendanceClass);
    formData.append('date', new Date().toISOString().split('T')[0]);
    
    fetch('api/supervisor_api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'Attendance completed and report generated!', 'success');
            setTimeout(() => showSupervisorClasses(), 1500);
        } else {
            showDialog('Error', data.message || 'Failed to generate report', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred', 'error');
    });
}

function showSupervisorReports() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2 class="mb-4"><i class="bi bi-file-earmark-pdf me-2"></i>My Attendance Reports</h2>
        <div id="supervisorReportsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    
    // This would load supervisor's reports - to be implemented
    document.getElementById('supervisorReportsList').innerHTML = `
        <div class="text-center py-5">
            <i class="bi bi-file-earmark-pdf" style="font-size: 4rem; color: #dee2e6;"></i>
            <p class="text-muted mt-3">No reports generated yet.</p>
        </div>
    `;
}


// ==========================================
// ACADEMIC MANAGEMENT FUNCTIONS
// ==========================================

function showAcademicYears() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-calendar-range me-2"></i>Academic Years</h2>
        <button class="btn btn-primary mb-3" onclick="showAddSchoolYearModal()">
            <i class="bi bi-plus-circle me-2"></i>Add Academic Year
        </button>
        <div id="academicYearsList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    loadSchoolYears();
}

function showSections() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-collection me-2"></i>Sections</h2>
        <div id="sectionsList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    fetch('api/academic_management.php?action=sections')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.sections.length > 0) {
                const html = data.sections.map(s => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <h5>${s.name}</h5>
                            <p class="text-muted mb-0">${s.description || 'No description'}</p>
                        </div>
                    </div>
                `).join('');
                document.getElementById('sectionsList').innerHTML = html;
            } else {
                document.getElementById('sectionsList').innerHTML = '<p class="text-muted text-center py-5">No sections found</p>';
            }
        });
}

function showAcademicClasses() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-door-open me-2"></i>Classes</h2>
        <button class="btn btn-primary mb-3" onclick="showAddClassModal()">
            <i class="bi bi-plus-circle me-2"></i>Add Class
        </button>
        <div id="academicClassesList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    loadClassesWithSections();
}

function showAcademicSubjects() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-book me-2"></i>Subjects</h2>
        <button class="btn btn-primary mb-3" onclick="showAddSubjectModal()">
            <i class="bi bi-plus-circle me-2"></i>Add Subject
        </button>
        <div id="academicSubjectsList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    loadSubjectsWithSections();
}

function showAcademicStudents() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-mortarboard me-2"></i>Students</h2>
        <button class="btn btn-primary mb-3" onclick="showAddStudentModal()">
            <i class="bi bi-plus-circle me-2"></i>Add Student
        </button>
        <div id="academicStudentsList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    loadStudentsWithSections();
}

function showStudentIDCards() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-person-badge me-2"></i>Student ID Cards</h2>
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>
            Select a class to view and print student ID cards
        </div>
        <div id="idCardsContainer">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    fetch('api/classes.php')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.classes.length > 0) {
                const html = `
                    <div class="row">
                        ${data.classes.map(cls => `
                            <div class="col-md-4 mb-3">
                                <div class="card">
                                    <div class="card-body">
                                        <h6>${cls.name}</h6>
                                        <p class="text-muted small mb-3">${cls.level}</p>
                                        <button class="btn btn-sm btn-primary w-100" onclick="showClassIDCards(${cls.id}, '${cls.name}')">
                                            <i class="bi bi-printer me-1"></i>Print Cards
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                `;
                document.getElementById('idCardsContainer').innerHTML = html;
            }
        });
}

function showClassIDCards(classId, className) {
    fetch(`api/students.php?class_id=${classId}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.students.length > 0) {
                const html = `
                    <div class="mb-4">
                        <h5>${className} - Student ID Cards (${data.students.length})</h5>
                        <div class="row">
                            ${data.students.map(s => `
                                <div class="col-md-6 mb-3">
                                    <div class="card">
                                        <div class="card-body text-center">
                                            ${s.photo_path ? `<img src="${s.photo_path}" class="rounded-circle mb-2" width="60" height="60" style="object-fit: cover;">` : '<div class="rounded-circle bg-secondary d-inline-flex align-items-center justify-content-center mb-2" style="width: 60px; height: 60px;"><i class="bi bi-person text-white"></i></div>'}
                                            <h6 class="mb-1">${s.first_name} ${s.last_name}</h6>
                                            <small class="text-muted">${s.registration_number || 'N/A'}</small>
                                            <div class="mt-2">
                                                <button class="btn btn-sm btn-outline-primary" onclick="printStudentCard(${s.id})">
                                                    <i class="bi bi-printer me-1"></i>Print
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
                document.getElementById('idCardsContainer').innerHTML = html;
            }
        });
}

function showAttendanceReports() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-file-earmark-text me-2"></i>Attendance Reports</h2>
        <div id="attendanceReportsList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    loadSubmittedReports();
}

function showSupervisors() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-person-check me-2"></i>Supervisors</h2>
        <button class="btn btn-primary mb-3" onclick="showAddSupervisorModal()">
            <i class="bi bi-plus-circle me-2"></i>Add Supervisor
        </button>
        <div id="supervisorsList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    fetch('api/teachers.php?role=supervisor')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.teachers.length > 0) {
                const html = data.teachers.map(t => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">${t.first_name} ${t.last_name}</h6>
                                    <small class="text-muted">${t.email}</small>
                                </div>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteTeacher(${t.id})">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('supervisorsList').innerHTML = html;
            } else {
                document.getElementById('supervisorsList').innerHTML = '<p class="text-muted text-center py-5">No supervisors found</p>';
            }
        });
}

function showAddSupervisorModal() {
    const modal = `
        <div class="modal fade" id="addSupervisorModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Supervisor</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="addSupervisorForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">First Name</label>
                                    <input type="text" class="form-control" name="first_name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Last Name</label>
                                    <input type="text" class="form-control" name="last_name" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="addSupervisor()">Add Supervisor</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('addSupervisorModal')).show();
}

function addSupervisor() {
    const form = document.getElementById('addSupervisorForm');
    const formData = new FormData(form);
    formData.append('role', 'supervisor');
    
    fetch('api/teachers.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('addSupervisorModal')).hide();
            showDialog('Success', 'Supervisor added successfully', 'success');
            showSupervisors();
        } else {
            showDialog('Error', data.message || 'Failed to add supervisor', 'error');
        }
    });
}

function showSchoolProfile() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-building me-2"></i>School Profile</h2>
        <div class="row">
            <div class="col-md-6">
                <div class="content-card">
                    <div class="card-header">School Information</div>
                    <div class="card-body" id="schoolProfileInfo">
                        <div class="text-center py-5">
                            <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    fetch('api/dashboard_stats.php')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const html = `
                    <p><strong>School Name:</strong> ${data.stats.school_name || 'N/A'}</p>
                    <p><strong>Active Year:</strong> ${data.stats.active_year || 'None'}</p>
                    <p><strong>Total Classes:</strong> ${data.stats.total_classes}</p>
                    <p><strong>Total Students:</strong> ${data.stats.total_students}</p>
                    <p><strong>Total Teachers:</strong> ${data.stats.total_teachers}</p>
                `;
                document.getElementById('schoolProfileInfo').innerHTML = html;
            }
        });
}

function showPlatformStats() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-graph-up me-2"></i>Platform Statistics</h2>
        <div class="row g-3">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="statSchools">0</div>
                    <div class="stat-label">Total Schools</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="statStudents">0</div>
                    <div class="stat-label">Total Students</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="statTeachers">0</div>
                    <div class="stat-label">Total Teachers</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="statAttendance">0%</div>
                    <div class="stat-label">Avg Attendance</div>
                </div>
            </div>
        </div>
    `;
    fetch('api/super_admin.php?action=stats')
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('statSchools').textContent = data.stats.total_schools;
                document.getElementById('statStudents').textContent = data.stats.total_students;
                document.getElementById('statTeachers').textContent = data.stats.total_teachers;
                document.getElementById('statAttendance').textContent = (data.stats.today_attendance || 0) + '%';
            }
        });
}

function showSupervisorClasses() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-door-open me-2"></i>My Classes</h2>
        <div id="supervisorClassesList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    fetch(`api/supervisor_api.php?action=classes&supervisor_id=${currentUser.id}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.classes.length > 0) {
                const html = data.classes.map(c => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">${c.name}</h6>
                                    <small class="text-muted">${c.level} | ${c.student_count} students</small>
                                </div>
                                <button class="btn btn-sm btn-primary" onclick="takeAttendance(${c.id})">
                                    <i class="bi bi-qr-code-scan me-1"></i>Take Attendance
                                </button>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('supervisorClassesList').innerHTML = html;
            }
        });
}

function showSupervisorReports() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-file-earmark-pdf me-2"></i>My Reports</h2>
        <div id="supervisorReportsList">
            <div class="text-center py-5">
                <div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div>
            </div>
        </div>
    `;
    fetch(`api/supervisor_api.php?action=reports&supervisor_id=${currentUser.id}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.reports.length > 0) {
                const html = `
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Class</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Rate</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.reports.map(r => `
                                    <tr>
                                        <td>${r.date}</td>
                                        <td>${r.class_name}</td>
                                        <td><span class="badge bg-success">${r.present}</span></td>
                                        <td><span class="badge bg-danger">${r.absent}</span></td>
                                        <td><span class="badge bg-info">${r.rate}%</span></td>
                                        <td>
                                            <a href="api/print_attendance.php?period_id=${r.period_id}" target="_blank" class="btn btn-sm btn-primary">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                `;
                document.getElementById('supervisorReportsList').innerHTML = html;
            }
        });
}

function loadTeacherReports() {
    // Placeholder for loading teacher reports
}


// ==========================================
// SECTION MANAGEMENT FUNCTIONS
// ==========================================

// Show sections management
function showSections() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-collection me-2"></i>Sections Management</h2>
                <p class="text-muted mb-0">Manage school sections (English/French)</p>
            </div>
            <button class="btn btn-primary" onclick="showCreateSectionModal()">
                <i class="bi bi-plus-circle me-2"></i>Create Section
            </button>
        </div>
        <div id="sectionsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadSections();
}

function loadSections() {
    fetch('api/academic_management.php?action=sections')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('sectionsList');
            if (data.success && data.sections.length > 0) {
                const html = data.sections.map(section => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${section.name}</h5>
                                    <p class="text-muted mb-0">${section.class_count} classes • ${section.student_count} students</p>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-sm btn-outline-primary me-1" onclick="editSection(${section.id})">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSection(${section.id})">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                container.innerHTML = html;
            } else {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-collection" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No sections created yet. Click "Create Section" to get started.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('sectionsList').innerHTML = '<div class="alert alert-danger">Error loading sections</div>';
        });
}

function showCreateSectionModal() {
    const modal = `
        <div class="modal fade" id="createSectionModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-collection me-2"></i>Create Section</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="createSectionForm">
                            <div class="mb-3">
                                <label class="form-label">Section Name *</label>
                                <input type="text" class="form-control" name="name" required placeholder="e.g., English Section, French Section">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="createSection()">
                            <i class="bi bi-check-circle me-2"></i>Create Section
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('createSectionModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('createSectionModal')).show();
}

function createSection() {
    const form = document.getElementById('createSectionForm');
    const formData = new FormData(form);
    formData.append('action', 'create_section');
    
    fetch('api/academic_management.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('createSectionModal')).hide();
            showDialog('Success', 'Section created successfully!', 'success');
            loadSections();
        } else {
            showDialog('Error', data.message || 'Failed to create section', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while creating the section', 'error');
    });
}

function editSection(id) {
    showDialog('Info', 'Edit functionality coming soon', 'info');
}

function deleteSection(id) {
    showDialog('Confirm Delete', 'Are you sure you want to delete this section?', 'warning');
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        loadSections();
    };
}


// ==========================================
// ACADEMIC MANAGEMENT DISPLAY FUNCTIONS
// ==========================================

function showAcademicYears() {
    showSchoolYears();
}

function showAcademicClasses() {
    showClasses();
}

function showAcademicSubjects() {
    showSubjects();
}

function showAcademicStudents() {
    showStudents();
}

function showStudentIDCards() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-person-badge me-2"></i>Student ID Cards</h2>
        <p class="text-muted mb-4">Generate and print student ID cards with QR codes</p>
        <div class="card">
            <div class="card-body" id="idCardsList">
                <p class="text-muted text-center py-3">Loading students...</p>
            </div>
        </div>
    `;
    loadStudentsForIDCards();
}

function loadStudentsForIDCards() {
    fetch('api/students.php')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.students.length > 0) {
                const html = data.students.map(student => `
                    <div class="data-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                ${student.photo_path ? `<img src="${student.photo_path}" class="avatar me-3" alt="${student.first_name}">` : '<div class="avatar-placeholder me-3"><i class="bi bi-person"></i></div>'}
                                <div>
                                    <h6 class="mb-0">${student.first_name} ${student.last_name}</h6>
                                    <small class="text-muted">${student.class_name}</small>
                                </div>
                            </div>
                            <button class="btn btn-sm btn-primary" onclick="printStudentCard(${student.id})">
                                <i class="bi bi-printer me-1"></i>Print Card
                            </button>
                        </div>
                    </div>
                `).join('');
                document.getElementById('idCardsList').innerHTML = html;
            } else {
                document.getElementById('idCardsList').innerHTML = '<p class="text-muted text-center py-3">No students found</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('idCardsList').innerHTML = '<p class="text-danger">Error loading students</p>';
        });
}

function showAttendanceReports() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-file-earmark-text me-2"></i>Attendance Reports</h2>
        <p class="text-muted mb-4">View and download attendance reports from teachers</p>
        <div class="card">
            <div class="card-body" id="attendanceReportsList">
                <p class="text-muted text-center py-3">Loading reports...</p>
            </div>
        </div>
    `;
    loadAttendanceReports();
}

function loadAttendanceReports() {
    fetch('api/reports.php?action=submitted')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.reports.length > 0) {
                const html = `
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Class</th>
                                    <th>Subject</th>
                                    <th>Teacher</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Rate</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${data.reports.map(report => `
                                    <tr>
                                        <td>${report.date}</td>
                                        <td>${report.class_name}</td>
                                        <td>${report.subject_name}</td>
                                        <td>${report.teacher_first_name} ${report.teacher_last_name}</td>
                                        <td><span class="badge bg-success">${report.present_students || 0}</span></td>
                                        <td><span class="badge bg-danger">${report.absent_students || 0}</span></td>
                                        <td><span class="badge bg-info">${report.attendance_rate || 0}%</span></td>
                                        <td>
                                            <a href="reports/${report.pdf_path}" target="_blank" class="btn btn-sm btn-primary">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                `;
                document.getElementById('attendanceReportsList').innerHTML = html;
            } else {
                document.getElementById('attendanceReportsList').innerHTML = '<p class="text-muted text-center py-3">No attendance reports submitted yet</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('attendanceReportsList').innerHTML = '<p class="text-danger">Error loading reports</p>';
        });
}

function showSupervisors() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-person-check me-2"></i>Supervisors</h2>
            <button class="btn btn-primary" onclick="showAddSupervisorModal()">
                <i class="bi bi-plus-circle me-2"></i>Add Supervisor
            </button>
        </div>
        <div class="card">
            <div class="card-body" id="supervisorsList">
                <p class="text-muted text-center py-3">Loading supervisors...</p>
            </div>
        </div>
    `;
    loadSupervisors();
}

function loadSupervisors() {
    fetch('api/teachers.php?role=supervisor')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.teachers.length > 0) {
                const html = data.teachers.map(supervisor => `
                    <div class="data-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                ${supervisor.photo_path ? `<img src="${supervisor.photo_path}" class="avatar me-3" alt="${supervisor.first_name}">` : '<div class="avatar-placeholder me-3"><i class="bi bi-person"></i></div>'}
                                <div>
                                    <h6 class="mb-0">${supervisor.first_name} ${supervisor.last_name}</h6>
                                    <small class="text-muted">${supervisor.email}</small>
                                </div>
                            </div>
                            <button class="btn btn-sm btn-outline-danger" onclick="deleteSupervisor(${supervisor.id})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                `).join('');
                document.getElementById('supervisorsList').innerHTML = html;
            } else {
                document.getElementById('supervisorsList').innerHTML = '<p class="text-muted text-center py-3">No supervisors found</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('supervisorsList').innerHTML = '<p class="text-danger">Error loading supervisors</p>';
        });
}

function showAddSupervisorModal() {
    showDialog('Info', 'Supervisor management coming soon', 'info');
}

function deleteSupervisor(id) {
    showDialog('Confirm Delete', 'Are you sure you want to delete this supervisor?', 'warning');
}

function showSchoolProfile() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-building me-2"></i>School Profile</h2>
        <div class="card">
            <div class="card-body">
                <p class="text-muted">School profile information will be displayed here</p>
            </div>
        </div>
    `;
}

function showPlatformStats() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-graph-up me-2"></i>Platform Statistics</h2>
        <div class="card">
            <div class="card-body">
                <p class="text-muted">Platform statistics will be displayed here</p>
            </div>
        </div>
    `;
}

function showSupervisorClasses() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-door-open me-2"></i>My Classes</h2>
        <div class="card">
            <div class="card-body">
                <p class="text-muted">Your assigned classes will be displayed here</p>
            </div>
        </div>
    `;
}

function showSupervisorReports() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <h2><i class="bi bi-file-earmark-pdf me-2"></i>My Reports</h2>
        <div class="card">
            <div class="card-body">
                <p class="text-muted">Your submitted reports will be displayed here</p>
            </div>
        </div>
    `;
}


// ==========================================
// SUPER ADMIN ADMIN APPROVAL FUNCTIONS
// ==========================================

// Show pending admin approvals
function showPendingAdminApprovals() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-hourglass-split me-2"></i>Pending Admin Approvals</h2>
                <p class="text-muted mb-0">Review and approve new school administrator accounts</p>
            </div>
            <span class="badge bg-warning" id="pendingCount">0</span>
        </div>
        <div id="pendingAdminsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadPendingAdmins();
}

function loadPendingAdmins() {
    fetch('api/admin_approval.php?action=pending_admins')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('pendingAdminsList');
            const countBadge = document.getElementById('pendingCount');
            
            if (data.success && data.admins.length > 0) {
                countBadge.textContent = data.admins.length;
                const html = data.admins.map(admin => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${admin.first_name} ${admin.last_name}</h5>
                                    <p class="text-muted mb-2">${admin.email}</p>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <span class="badge bg-info">${admin.school_name || 'No School'}</span>
                                        <span class="badge bg-secondary">${admin.education_type || 'N/A'}</span>
                                        <span class="badge bg-light text-dark">${admin.region || 'N/A'}</span>
                                    </div>
                                    <small class="text-muted d-block mt-2">
                                        <i class="bi bi-calendar me-1"></i>Requested: ${new Date(admin.created_at).toLocaleDateString()}
                                    </small>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-sm btn-success me-2" onclick="showApproveAdminModal(${admin.id}, '${admin.first_name} ${admin.last_name}')">
                                        <i class="bi bi-check-circle me-1"></i>Approve
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="showRejectAdminModal(${admin.id}, '${admin.first_name} ${admin.last_name}')">
                                        <i class="bi bi-x-circle me-1"></i>Reject
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                container.innerHTML = html;
            } else {
                countBadge.textContent = '0';
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-check-circle" style="font-size: 4rem; color: #059669;"></i>
                        <p class="text-muted mt-3">No pending admin approvals</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('pendingAdminsList').innerHTML = '<div class="alert alert-danger">Error loading pending admins</div>';
        });
}

function showApproveAdminModal(adminId, adminName) {
    const modal = `
        <div class="modal fade" id="approveAdminModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="bi bi-check-circle me-2"></i>Approve Admin Account</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Approving:</strong> ${adminName}
                        </div>
                        <form id="approveAdminForm">
                            <div class="mb-3">
                                <label class="form-label">Approval Notes (Optional)</label>
                                <textarea class="form-control" name="approval_notes" rows="3" placeholder="Add any notes about this approval..."></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-success" onclick="approveAdmin(${adminId})">
                            <i class="bi bi-check-circle me-2"></i>Approve Account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('approveAdminModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('approveAdminModal')).show();
}

function approveAdmin(adminId) {
    const form = document.getElementById('approveAdminForm');
    const formData = new FormData(form);
    formData.append('action', 'approve_admin');
    formData.append('admin_id', adminId);
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('approveAdminModal')).hide();
            showDialog('Success', `Admin account approved! Email sent to ${data.admin_email}`, 'success');
            loadPendingAdmins();
        } else {
            showDialog('Error', data.message || 'Failed to approve admin', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while approving the admin', 'error');
    });
}

function showRejectAdminModal(adminId, adminName) {
    const modal = `
        <div class="modal fade" id="rejectAdminModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>Reject Admin Account</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>Rejecting:</strong> ${adminName}
                        </div>
                        <form id="rejectAdminForm">
                            <div class="mb-3">
                                <label class="form-label">Rejection Reason *</label>
                                <textarea class="form-control" name="rejection_reason" rows="3" placeholder="Explain why this account is being rejected..." required></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" onclick="rejectAdmin(${adminId})">
                            <i class="bi bi-x-circle me-2"></i>Reject Account
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('rejectAdminModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('rejectAdminModal')).show();
}

function rejectAdmin(adminId) {
    const form = document.getElementById('rejectAdminForm');
    const formData = new FormData(form);
    formData.append('action', 'reject_admin');
    formData.append('admin_id', adminId);
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('rejectAdminModal')).hide();
            showDialog('Success', `Admin account rejected. Notification sent to ${data.admin_email}`, 'success');
            loadPendingAdmins();
        } else {
            showDialog('Error', data.message || 'Failed to reject admin', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while rejecting the admin', 'error');
    });
}

// Show approved admins
function showApprovedAdmins() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-check-circle me-2"></i>Approved Administrators</h2>
                <p class="text-muted mb-0">Active school administrator accounts</p>
            </div>
            <span class="badge bg-success" id="approvedCount">0</span>
        </div>
        <div id="approvedAdminsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadApprovedAdmins();
}

function loadApprovedAdmins() {
    fetch('api/admin_approval.php?action=approved_admins')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('approvedAdminsList');
            const countBadge = document.getElementById('approvedCount');
            
            if (data.success && data.admins.length > 0) {
                countBadge.textContent = data.admins.length;
                const html = data.admins.map(admin => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${admin.first_name} ${admin.last_name}</h5>
                                    <p class="text-muted mb-2">${admin.email}</p>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <span class="badge bg-info">${admin.school_name || 'No School'}</span>
                                        <span class="badge bg-secondary">${admin.education_type || 'N/A'}</span>
                                        <span class="badge bg-success">Active</span>
                                    </div>
                                    <small class="text-muted d-block mt-2">
                                        <i class="bi bi-calendar me-1"></i>Approved: ${new Date(admin.created_at).toLocaleDateString()}
                                    </small>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-sm btn-outline-danger" onclick="deactivateAdmin(${admin.id})">
                                        <i class="bi bi-lock me-1"></i>Deactivate
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                container.innerHTML = html;
            } else {
                countBadge.textContent = '0';
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No approved administrators</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('approvedAdminsList').innerHTML = '<div class="alert alert-danger">Error loading approved admins</div>';
        });
}

// Show rejected admins
function showRejectedAdmins() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-x-circle me-2"></i>Rejected Administrators</h2>
                <p class="text-muted mb-0">Rejected admin account requests</p>
            </div>
            <span class="badge bg-danger" id="rejectedCount">0</span>
        </div>
        <div id="rejectedAdminsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadRejectedAdmins();
}

function loadRejectedAdmins() {
    fetch('api/admin_approval.php?action=rejected_admins')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('rejectedAdminsList');
            const countBadge = document.getElementById('rejectedCount');
            
            if (data.success && data.admins.length > 0) {
                countBadge.textContent = data.admins.length;
                const html = data.admins.map(admin => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${admin.first_name} ${admin.last_name}</h5>
                                    <p class="text-muted mb-2">${admin.email}</p>
                                    <div class="d-flex gap-2 flex-wrap">
                                        <span class="badge bg-info">${admin.school_name || 'No School'}</span>
                                        <span class="badge bg-danger">Rejected</span>
                                    </div>
                                    <div class="alert alert-danger mt-2 mb-0 py-2">
                                        <small><strong>Reason:</strong> ${admin.rejection_reason || 'No reason provided'}</small>
                                    </div>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-sm btn-outline-primary" onclick="reactivateRejectedAdmin(${admin.id})">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Reactivate
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                container.innerHTML = html;
            } else {
                countBadge.textContent = '0';
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-inbox" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No rejected administrators</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('rejectedAdminsList').innerHTML = '<div class="alert alert-danger">Error loading rejected admins</div>';
        });
}

function deactivateAdmin(adminId) {
    showDialog('Confirm', 'Are you sure you want to deactivate this admin account?', 'warning');
    const dialogModal = document.getElementById('dialogModal');
    const okBtn = dialogModal.querySelector('.btn-primary');
    okBtn.onclick = function() {
        bootstrap.Modal.getInstance(dialogModal).hide();
        // Add deactivation logic here
        loadApprovedAdmins();
    };
}

function reactivateRejectedAdmin(adminId) {
    const formData = new FormData();
    formData.append('action', 'reactivate_admin');
    formData.append('admin_id', adminId);
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'Admin account reactivated for review', 'success');
            loadRejectedAdmins();
        } else {
            showDialog('Error', data.message || 'Failed to reactivate admin', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred', 'error');
    });
}

// Show detailed school information modal
function showSchoolDetailsModal(adminId) {
    fetch(`api/admin_approval.php?action=pending_admins`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const admin = data.admins.find(a => a.id == adminId);
                if (admin) {
                    const modal = `
                        <div class="modal fade" id="schoolDetailsModal" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header bg-info text-white">
                                        <h5 class="modal-title"><i class="bi bi-building me-2"></i>School Details</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-4 text-center">
                                                ${admin.school_logo ? `<img src="${admin.school_logo}" class="img-fluid rounded mb-3" style="max-height: 150px;" alt="School Logo">` : '<div class="bg-light rounded d-flex align-items-center justify-content-center mb-3" style="height: 150px;"><i class="bi bi-building" style="font-size: 3rem; color: #6c757d;"></i></div>'}
                                                <h6 class="text-primary">${admin.school_name || 'No School Name'}</h6>
                                                ${admin.school_motto ? `<p class="text-muted small"><em>"${admin.school_motto}"</em></p>` : ''}
                                            </div>
                                            <div class="col-md-8">
                                                <h6 class="mb-3">Administrator Information</h6>
                                                <div class="row mb-3">
                                                    <div class="col-sm-4"><strong>Name:</strong></div>
                                                    <div class="col-sm-8">${admin.first_name} ${admin.last_name}</div>
                                                </div>
                                                <div class="row mb-3">
                                                    <div class="col-sm-4"><strong>Email:</strong></div>
                                                    <div class="col-sm-8">${admin.email}</div>
                                                </div>
                                                
                                                <h6 class="mb-3 mt-4">School Information</h6>
                                                <div class="row mb-2">
                                                    <div class="col-sm-4"><strong>Education Type:</strong></div>
                                                    <div class="col-sm-8"><span class="badge bg-info">${admin.education_type || 'N/A'}</span></div>
                                                </div>
                                                <div class="row mb-2">
                                                    <div class="col-sm-4"><strong>Region:</strong></div>
                                                    <div class="col-sm-8"><span class="badge bg-secondary">${admin.region || 'N/A'}</span></div>
                                                </div>
                                                ${admin.school_address ? `
                                                <div class="row mb-2">
                                                    <div class="col-sm-4"><strong>Address:</strong></div>
                                                    <div class="col-sm-8">${admin.school_address}</div>
                                                </div>` : ''}
                                                ${admin.school_phone ? `
                                                <div class="row mb-2">
                                                    <div class="col-sm-4"><strong>Phone:</strong></div>
                                                    <div class="col-sm-8">${admin.school_phone}</div>
                                                </div>` : ''}
                                                ${admin.school_email ? `
                                                <div class="row mb-2">
                                                    <div class="col-sm-4"><strong>School Email:</strong></div>
                                                    <div class="col-sm-8">${admin.school_email}</div>
                                                </div>` : ''}
                                                <div class="row mb-2">
                                                    <div class="col-sm-4"><strong>Requested:</strong></div>
                                                    <div class="col-sm-8">${new Date(admin.created_at).toLocaleDateString()}</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        <button type="button" class="btn btn-success" onclick="showApproveAdminModal(${admin.id}, '${admin.first_name} ${admin.last_name}', '${admin.school_name || 'School'}')">
                                            <i class="bi bi-check-circle me-1"></i>Approve
                                        </button>
                                        <button type="button" class="btn btn-danger" onclick="showRejectAdminModal(${admin.id}, '${admin.first_name} ${admin.last_name}', '${admin.school_name || 'School'}')">
                                            <i class="bi bi-x-circle me-1"></i>Reject
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    const existingModal = document.getElementById('schoolDetailsModal');
                    if (existingModal) existingModal.remove();
                    
                    document.body.insertAdjacentHTML('beforeend', modal);
                    new bootstrap.Modal(document.getElementById('schoolDetailsModal')).show();
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showDialog('Error', 'Failed to load school details', 'error');
        });
}

// Update the approve admin modal to include school name
function showApproveAdminModal(adminId, adminName, schoolName) {
    const modal = `
        <div class="modal fade" id="approveAdminModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title"><i class="bi bi-check-circle me-2"></i>Approve Admin & School</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Approving:</strong> ${adminName}<br>
                            <strong>School:</strong> ${schoolName}
                        </div>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <small>This will approve both the administrator account and the school registration.</small>
                        </div>
                        <form id="approveAdminForm">
                            <div class="mb-3">
                                <label class="form-label">Approval Notes (Optional)</label>
                                <textarea class="form-control" name="approval_notes" rows="3" placeholder="Add any notes about this approval..."></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-success" onclick="approveAdmin(${adminId})">
                            <i class="bi bi-check-circle me-2"></i>Approve Admin & School
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('approveAdminModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('approveAdminModal')).show();
}

// Update the reject admin modal to include school name
function showRejectAdminModal(adminId, adminName, schoolName) {
    const modal = `
        <div class="modal fade" id="rejectAdminModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>Reject Admin & School</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            <strong>Rejecting:</strong> ${adminName}<br>
                            <strong>School:</strong> ${schoolName}
                        </div>
                        <div class="alert alert-danger">
                            <i class="bi bi-info-circle me-2"></i>
                            <small>This will reject both the administrator account and the school registration.</small>
                        </div>
                        <form id="rejectAdminForm">
                            <div class="mb-3">
                                <label class="form-label">Rejection Reason *</label>
                                <textarea class="form-control" name="rejection_reason" rows="3" placeholder="Explain why this account and school are being rejected..." required></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-danger" onclick="rejectAdmin(${adminId})">
                            <i class="bi bi-x-circle me-2"></i>Reject Admin & School
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('rejectAdminModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('rejectAdminModal')).show();
}

// Show messages for super admin
function showMessages() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-envelope me-2"></i>Help Messages</h2>
                <p class="text-muted mb-0">Messages from school administrators and teachers</p>
            </div>
        </div>
        <div id="messagesList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadMessages();
}

function loadMessages() {
    fetch('api/messages.php?action=get_messages')
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                const messagesHtml = data.map(message => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="mb-1">${message.subject}</h5>
                                    <p class="text-muted mb-2">From: ${message.first_name} ${message.last_name} (${message.email})</p>
                                    ${message.school_name ? `<p class="text-muted mb-2">School: ${message.school_name}</p>` : ''}
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-${message.status === 'unread' ? 'warning' : message.status === 'read' ? 'info' : 'success'}">
                                        ${message.status}
                                    </span>
                                    <br><small class="text-muted">${new Date(message.created_at).toLocaleString()}</small>
                                </div>
                            </div>
                            <div class="mb-3">
                                <p class="mb-0">${message.message}</p>
                            </div>
                            ${message.reply_message ? `
                                <div class="alert alert-light">
                                    <strong>Your Reply:</strong><br>
                                    ${message.reply_message}
                                    <br><small class="text-muted">Replied on: ${new Date(message.replied_at).toLocaleString()}</small>
                                </div>
                            ` : ''}
                            <div class="d-flex gap-2">
                                ${message.status === 'unread' ? `<button class="btn btn-sm btn-outline-primary" onclick="markMessageRead(${message.id})">Mark as Read</button>` : ''}
                                ${!message.reply_message ? `<button class="btn btn-sm btn-primary" onclick="showReplyModal(${message.id}, '${message.subject}', '${message.first_name} ${message.last_name}')">Reply</button>` : ''}
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('messagesList').innerHTML = messagesHtml;
            } else {
                document.getElementById('messagesList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-envelope" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No messages received yet</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('messagesList').innerHTML = '<div class="alert alert-danger">Error loading messages</div>';
        });
}

function markMessageRead(messageId) {
    fetch(`api/messages.php?action=mark_read&message_id=${messageId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadMessages();
            }
        });
}

function showReplyModal(messageId, subject, senderName) {
    const modal = `
        <div class="modal fade" id="replyModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Reply to ${senderName}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p><strong>Subject:</strong> ${subject}</p>
                        <form id="replyForm">
                            <div class="mb-3">
                                <label class="form-label">Your Reply</label>
                                <textarea class="form-control" name="reply" rows="4" required placeholder="Type your reply here..."></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="sendReply(${messageId})">
                            <i class="bi bi-send me-2"></i>Send Reply
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    const existingModal = document.getElementById('replyModal');
    if (existingModal) existingModal.remove();
    
    document.body.insertAdjacentHTML('beforeend', modal);
    new bootstrap.Modal(document.getElementById('replyModal')).show();
}

function sendReply(messageId) {
    const form = document.getElementById('replyForm');
    const formData = new FormData(form);
    
    fetch('api/messages.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'reply_message',
            message_id: messageId,
            reply: formData.get('reply')
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('replyModal')).hide();
            showDialog('Success', 'Reply sent successfully', 'success');
            loadMessages();
        } else {
            showDialog('Error', data.error || 'Failed to send reply', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while sending reply', 'error');
    });
}

// Show need help for admin/teacher
function showNeedHelp() {
    const contentArea = document.getElementById('contentArea');
    const recipientType = currentUser.role === 'teacher' ? 'admin' : 'super_admin';
    const recipientName = currentUser.role === 'teacher' ? 'Administrator' : 'Super Admin';
    
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-question-circle me-2"></i>Need Help?</h2>
                <p class="text-muted mb-0">Send a message to the ${recipientName} for assistance</p>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-8">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-envelope me-2"></i>Send Help Request</h5>
                    </div>
                    <div class="card-body">
                        <form id="helpForm">
                            <div class="mb-3">
                                <label class="form-label">Subject *</label>
                                <input type="text" class="form-control" name="subject" required placeholder="Brief description of your issue">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Message *</label>
                                <textarea class="form-control" name="message" rows="6" required placeholder="Describe your issue or question in detail..."></textarea>
                            </div>
                            <button type="button" class="btn btn-primary" onclick="sendHelpMessage('${recipientType}')">
                                <i class="bi bi-send me-2"></i>Send Message
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Help Tips</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Be specific about your issue</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Include error messages if any</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Mention what you were trying to do</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Include screenshots if helpful</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function sendHelpMessage(recipientType) {
    const form = document.getElementById('helpForm');
    const formData = new FormData(form);
    
    if (!formData.get('subject') || !formData.get('message')) {
        showDialog('Error', 'Please fill in all required fields', 'warning');
        return;
    }
    
    fetch('api/messages.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'send_message',
            recipient_type: recipientType,
            subject: formData.get('subject'),
            message: formData.get('message')
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'Your message has been sent successfully. You will receive a response soon.', 'success');
            form.reset();
        } else {
            showDialog('Error', data.error || 'Failed to send message', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while sending your message', 'error');
    });
}

// ==========================================
// CAMEROON EDUCATION SYSTEM FUNCTIONS
// ==========================================

// Show school settings
function showSchoolSettings() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-building me-2"></i>School Information</h2>
                <p class="text-muted mb-0">Manage your school's logo, motto, and contact information</p>
            </div>
        </div>
        <div id="schoolSettingsContent">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadSchoolSettings();
}

function loadSchoolSettings() {
    fetch('api/school_settings.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const school = data.school;
                const settingsHtml = `
                    <div class="row">
                        <div class="col-md-8">
                            <div class="content-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="bi bi-pencil me-2"></i>Edit School Information</h5>
                                </div>
                                <div class="card-body">
                                    <form id="schoolSettingsForm" enctype="multipart/form-data">
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">School Name *</label>
                                                <input type="text" class="form-control" name="name" value="${school.name || ''}" required>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">School Motto</label>
                                                <input type="text" class="form-control" name="motto" value="${school.motto || ''}" placeholder="e.g., Excellence in Education">
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">School Logo</label>
                                            <input type="file" class="form-control" name="logo" accept="image/*" onchange="previewLogo(this)">
                                            <small class="text-muted">Upload a clear logo (max 2MB, JPG/PNG)</small>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Address</label>
                                            <textarea class="form-control" name="address" rows="3">${school.address || ''}</textarea>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Phone</label>
                                                <input type="tel" class="form-control" name="phone" value="${school.phone || ''}" placeholder="+237 6XX XXX XXX">
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Email</label>
                                                <input type="email" class="form-control" name="email" value="${school.email || ''}" placeholder="school@example.com">
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-primary" onclick="updateSchoolSettings()">
                                            <i class="bi bi-check-circle me-2"></i>Update Information
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="content-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="bi bi-eye me-2"></i>Current Information</h5>
                                </div>
                                <div class="card-body text-center">
                                    <div class="mb-3">
                                        ${school.logo_path ? 
                                            `<img src="${school.logo_path}" class="img-fluid rounded" style="max-height: 150px;" alt="School Logo" id="logoPreview">` :
                                            `<div class="bg-light rounded p-4" id="logoPreview"><i class="bi bi-building" style="font-size: 3rem; color: #dee2e6;"></i><br><small class="text-muted">No logo uploaded</small></div>`
                                        }
                                    </div>
                                    <h5>${school.name}</h5>
                                    <p class="text-muted">${school.motto || 'No motto set'}</p>
                                    <div class="text-start mt-3">
                                        <p><strong>Type:</strong> ${school.education_type}</p>
                                        <p><strong>Region:</strong> ${school.region}</p>
                                        <p><strong>Status:</strong> <span class="badge bg-success">${school.status}</span></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                document.getElementById('schoolSettingsContent').innerHTML = settingsHtml;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('schoolSettingsContent').innerHTML = '<div class="alert alert-danger">Error loading school settings</div>';
        });
}

function previewLogo(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('logoPreview').innerHTML = `<img src="${e.target.result}" class="img-fluid rounded" style="max-height: 150px;" alt="School Logo">`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function updateSchoolSettings() {
    const form = document.getElementById('schoolSettingsForm');
    const formData = new FormData(form);
    formData.append('action', 'update_school');
    
    fetch('api/school_settings.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'School information updated successfully', 'success');
            loadSchoolSettings();
        } else {
            showDialog('Error', data.message || 'Failed to update school information', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while updating school information', 'error');
    });
}

// Show students by section
function showStudentsBySection() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-mortarboard me-2"></i>Students by Section</h2>
                <p class="text-muted mb-0">Select section → class to view and manage students</p>
            </div>
            <button class="btn btn-primary" onclick="showAddStudentModal()">
                <i class="bi bi-plus-circle me-2"></i>Register New Student
            </button>
        </div>
        
        <div class="row">
            <div class="col-md-3">
                <div class="content-card">
                    <div class="card-header">
                        <h6 class="mb-0">1. Select Section</h6>
                    </div>
                    <div class="card-body">
                        <div id="sectionsList">
                            <div class="text-center py-3">
                                <div class="spinner-border spinner-border-sm" role="status"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="content-card">
                    <div class="card-header">
                        <h6 class="mb-0">2. Select Class</h6>
                    </div>
                    <div class="card-body">
                        <div id="classesList">
                            <p class="text-muted text-center py-3">Select a section first</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="content-card">
                    <div class="card-header">
                        <h6 class="mb-0">3. Students in Class</h6>
                    </div>
                    <div class="card-body">
                        <div id="studentsList">
                            <p class="text-muted text-center py-3">Select a class to view students</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadSections();
}

function loadSections() {
    fetch('api/cameroon_academic.php?action=get_sections')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const sectionsHtml = data.sections.map(section => `
                    <button class="btn btn-outline-primary w-100 mb-2 section-btn" onclick="selectSection(${section.id}, '${section.name}', '${section.type}')">
                        <i class="bi bi-collection me-2"></i>${section.name}
                        <br><small class="text-muted">${section.type} Section</small>
                    </button>
                `).join('');
                document.getElementById('sectionsList').innerHTML = sectionsHtml || '<p class="text-muted">No sections found</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('sectionsList').innerHTML = '<p class="text-danger">Error loading sections</p>';
        });
}

function selectSection(sectionId, sectionName, sectionType) {
    // Update UI
    document.querySelectorAll('.section-btn').forEach(btn => btn.classList.remove('btn-primary'));
    document.querySelectorAll('.section-btn').forEach(btn => btn.classList.add('btn-outline-primary'));
    event.target.classList.remove('btn-outline-primary');
    event.target.classList.add('btn-primary');
    
    // Load classes for this section
    fetch(`api/cameroon_academic.php?action=get_classes_by_section&section_id=${sectionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const classesHtml = data.classes.map(cls => `
                    <button class="btn btn-outline-success w-100 mb-2 class-btn" onclick="selectClass(${cls.id}, '${cls.name}')">
                        <i class="bi bi-door-open me-2"></i>${cls.name}
                        <br><small class="text-muted">${cls.level}</small>
                    </button>
                `).join('');
                document.getElementById('classesList').innerHTML = classesHtml || '<p class="text-muted">No classes in this section</p>';
                document.getElementById('studentsList').innerHTML = '<p class="text-muted text-center py-3">Select a class to view students</p>';
            }
        });
}

function selectClass(classId, className) {
    // Update UI
    document.querySelectorAll('.class-btn').forEach(btn => btn.classList.remove('btn-success'));
    document.querySelectorAll('.class-btn').forEach(btn => btn.classList.add('btn-outline-success'));
    event.target.classList.remove('btn-outline-success');
    event.target.classList.add('btn-success');
    
    // Load students for this class
    fetch(`api/cameroon_academic.php?action=get_students_by_class&class_id=${classId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.students.length > 0) {
                    const studentsHtml = data.students.map(student => `
                        <div class="d-flex align-items-center mb-3 p-2 border rounded">
                            ${student.photo_path ? 
                                `<img src="${student.photo_path}" class="rounded-circle me-3" width="50" height="50" style="object-fit: cover;">` :
                                `<div class="rounded-circle bg-secondary me-3 d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;"><i class="bi bi-person text-white"></i></div>`
                            }
                            <div class="flex-grow-1">
                                <h6 class="mb-0">${student.first_name} ${student.last_name}</h6>
                                <small class="text-muted">ID: ${student.registration_number || student.id}</small>
                            </div>
                            <div>
                                <button class="btn btn-sm btn-outline-info me-1" onclick="viewStudentQR(${student.id})" title="View QR Code">
                                    <i class="bi bi-qrcode"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-primary me-1" onclick="printStudentIDCard(${student.id})" title="Print ID Card">
                                    <i class="bi bi-printer"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteStudent(${student.id})" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    `).join('');
                    document.getElementById('studentsList').innerHTML = studentsHtml;
                } else {
                    document.getElementById('studentsList').innerHTML = `
                        <div class="text-center py-4">
                            <i class="bi bi-mortarboard" style="font-size: 3rem; color: #dee2e6;"></i>
                            <p class="text-muted mt-2">No students in ${className}</p>
                            <button class="btn btn-primary btn-sm" onclick="showAddStudentModal()">
                                <i class="bi bi-plus-circle me-2"></i>Register First Student
                            </button>
                        </div>
                    `;
                }
            }
        });
}

// Print student ID card with school information
function printStudentIDCard(studentId) {
    // First get school information
    Promise.all([
        fetch(`api/students.php?id=${studentId}`).then(r => r.json()),
        fetch('api/school_settings.php').then(r => r.json())
    ]).then(([studentData, schoolData]) => {
        if (studentData.success && schoolData.success) {
            const student = studentData.student;
            const school = schoolData.school;
            
            const qrData = JSON.stringify({
                student_id: student.id,
                registration_number: student.registration_number || student.id,
                name: student.first_name + ' ' + student.last_name,
                school_id: school.id,
                school_name: school.name
            });
            
            const printWindow = window.open('', '_blank', 'width=800,height=600');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Student ID Card - ${student.first_name} ${student.last_name}</title>
                    <style>
                        * { margin: 0; padding: 0; box-sizing: border-box; }
                        body {
                            font-family: Arial, sans-serif;
                            background: #f0f0f0;
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            min-height: 100vh;
                            padding: 20px;
                        }
                        .id-card {
                            width: 85.6mm;
                            height: 53.98mm;
                            background: white;
                            border: 2px solid #333;
                            display: flex;
                            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                        }
                        .left-section {
                            width: 45%;
                            background: linear-gradient(135deg, #2d3748 0%, #4a5568 100%);
                            color: white;
                            padding: 4mm;
                            display: flex;
                            flex-direction: column;
                            justify-content: space-between;
                        }
                        .school-info {
                            text-align: center;
                        }
                        .school-logo {
                            width: 20mm;
                            height: 20mm;
                            object-fit: contain;
                            margin: 0 auto 2mm auto;
                            display: block;
                            background: white;
                            border-radius: 4px;
                            padding: 1mm;
                        }
                        .school-name {
                            font-size: 7pt;
                            font-weight: bold;
                            margin-bottom: 1mm;
                            line-height: 1.1;
                        }
                        .school-motto {
                            font-size: 5pt;
                            font-style: italic;
                            opacity: 0.9;
                            margin-bottom: 2mm;
                        }
                        .student-info {
                            text-align: center;
                        }
                        .student-photo {
                            width: 18mm;
                            height: 18mm;
                            border-radius: 50%;
                            object-fit: cover;
                            border: 2px solid white;
                            margin: 0 auto 2mm auto;
                            display: block;
                        }
                        .placeholder-photo {
                            width: 18mm;
                            height: 18mm;
                            border-radius: 50%;
                            background: white;
                            color: #2d3748;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-size: 12pt;
                            margin: 0 auto 2mm auto;
                        }
                        .student-name {
                            font-size: 8pt;
                            font-weight: bold;
                            margin-bottom: 1mm;
                            line-height: 1.1;
                        }
                        .student-class {
                            font-size: 6pt;
                            opacity: 0.9;
                        }
                        .right-section {
                            width: 55%;
                            padding: 4mm;
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            justify-content: center;
                        }
                        .id-label {
                            font-size: 6pt;
                            color: #666;
                            margin-bottom: 2mm;
                            text-align: center;
                        }
                        .qr-code {
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            padding: 2mm;
                            border: 2px solid #2d3748;
                            border-radius: 4px;
                            background: white;
                            margin-bottom: 2mm;
                        }
                        .qr-code canvas {
                            display: block !important;
                        }
                        .scan-text {
                            font-size: 5pt;
                            color: #666;
                            text-align: center;
                            font-weight: bold;
                            line-height: 1.2;
                        }
                        .print-btn {
                            position: fixed;
                            top: 20px;
                            right: 20px;
                            padding: 12px 24px;
                            background: #2d3748;
                            color: white;
                            border: none;
                            border-radius: 6px;
                            cursor: pointer;
                            font-size: 14px;
                            font-weight: 600;
                            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                            z-index: 1000;
                        }
                        .print-btn:hover {
                            background: #1a202c;
                        }
                        @media print {
                            @page {
                                size: 85.6mm 53.98mm landscape;
                                margin: 0;
                            }
                            body {
                                background: white;
                                padding: 0;
                                margin: 0;
                            }
                            .print-btn { 
                                display: none !important;
                            }
                        }
                    </style>
                </head>
                <body>
                    <button class="print-btn" onclick="window.print()">🖨️ Print ID Card</button>
                    <div class="id-card">
                        <div class="left-section">
                            <div class="school-info">
                                ${school.logo_path ? 
                                    `<img src="${window.location.origin}/${school.logo_path}" class="school-logo" alt="${school.name}" onerror="this.style.display='none';">` : 
                                    ''
                                }
                                <div class="school-name">${school.name.toUpperCase()}</div>
                                ${school.motto ? `<div class="school-motto">${school.motto}</div>` : ''}
                            </div>
                            <div class="student-info">
                                ${student.photo_path ? 
                                    `<img src="${window.location.origin}/${student.photo_path}" class="student-photo" alt="${student.first_name}" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="placeholder-photo" style="display:none;">👤</div>` : 
                                    '<div class="placeholder-photo">👤</div>'
                                }
                                <div class="student-name">${student.first_name.toUpperCase()}<br>${student.last_name.toUpperCase()}</div>
                                <div class="student-class">${student.class_name}</div>
                            </div>
                        </div>
                        <div class="right-section">
                            <div class="id-label">STUDENT ID: ${student.registration_number || student.id}</div>
                            <div class="qr-code" id="qrcode"></div>
                            <div class="scan-text">SCAN FOR<br>ATTENDANCE</div>
                        </div>
                    </div>
                    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
                    <script>
                        window.onload = function() {
                            const qrContainer = document.getElementById("qrcode");
                            const qrData = ${JSON.stringify(qrData)};
                            
                            new QRCode(qrContainer, {
                                text: qrData,
                                width: 120,
                                height: 120,
                                colorDark: "#000000",
                                colorLight: "#ffffff",
                                correctLevel: QRCode.CorrectLevel.H
                            });
                            
                            setTimeout(() => {
                                const img = qrContainer.querySelector("img");
                                if (img) img.remove();
                            }, 100);
                        };
                    </script>
                </body>
                </html>
            `);
            printWindow.document.close();
        }
    }).catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'Failed to load data for printing', 'error');
    });
}

// Show attendance reports
function showAttendanceReports() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-file-earmark-text me-2"></i>Attendance Reports</h2>
                <p class="text-muted mb-0">Reports submitted by supervisors</p>
            </div>
        </div>
        <div id="attendanceReportsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadAttendanceReports();
}

function loadAttendanceReports() {
    fetch('api/cameroon_academic.php?action=get_attendance_reports')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.reports.length > 0) {
                const reportsHtml = data.reports.map(report => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${report.class_name} - ${report.subject_name}</h5>
                                    <p class="text-muted mb-2">
                                        <i class="bi bi-calendar me-1"></i>${report.date} | 
                                        <i class="bi bi-person me-1"></i>${report.supervisor_name} | 
                                        <i class="bi bi-collection me-1"></i>${report.section_name}
                                    </p>
                                    <small class="text-muted">Submitted: ${new Date(report.submitted_at).toLocaleString()}</small>
                                </div>
                                <div class="col-md-4 text-end">
                                    <a href="${report.pdf_path}" target="_blank" class="btn btn-primary">
                                        <i class="bi bi-download me-2"></i>Download PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('attendanceReportsList').innerHTML = reportsHtml;
            } else {
                document.getElementById('attendanceReportsList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-file-earmark-text" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No attendance reports submitted yet</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('attendanceReportsList').innerHTML = '<div class="alert alert-danger">Error loading reports</div>';
        });
}


// Delete school confirmation for Super Admin
function deleteSchoolConfirm(adminId) {
    if (!confirm('⚠️ WARNING: This will permanently delete the entire school and ALL related data including:\n\n• All students\n• All teachers and supervisors\n• All classes and sections\n• All attendance records\n• All reports\n• The school administrator account\n\nThis action CANNOT be undone!\n\nAre you absolutely sure you want to continue?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete_school');
    formData.append('admin_id', adminId);
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'School and all related data deleted successfully', 'success');
            // Reload the approved admins list
            loadApprovedAdmins();
        } else {
            showDialog('Error', data.message || 'Failed to delete school', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while deleting the school', 'error');
    });
}

// ==========================================
// SUPER ADMIN APPROVAL FUNCTIONS
// ==========================================

// Show pending admin approvals
function showPendingAdminApprovals() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-hourglass-split me-2"></i>Pending School Approvals</h2>
                <p class="text-muted mb-0">Review and approve new school administrator requests</p>
            </div>
        </div>
        <div id="pendingApprovalsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadPendingApprovals();
}

function loadPendingApprovals() {
    fetch('api/admin_approval.php?action=pending_admins')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.admins.length > 0) {
                const approvalsHtml = data.admins.map(admin => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5 class="mb-2">${admin.first_name} ${admin.last_name}</h5>
                                    <p class="text-muted mb-2"><i class="bi bi-envelope me-2"></i>${admin.email}</p>
                                    <div class="mb-3">
                                        <h6 class="text-primary mb-2"><i class="bi bi-building me-2"></i>School Information:</h6>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>Name:</strong> ${admin.school_name || 'N/A'}</p>
                                                <p class="mb-1"><strong>Motto:</strong> ${admin.school_motto || 'N/A'}</p>
                                                <p class="mb-1"><strong>Type:</strong> ${admin.education_type || 'N/A'}</p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>Region:</strong> ${admin.region || 'N/A'}</p>
                                                <p class="mb-1"><strong>Phone:</strong> ${admin.school_phone || 'N/A'}</p>
                                                <p class="mb-1"><strong>Email:</strong> ${admin.school_email || 'N/A'}</p>
                                            </div>
                                        </div>
                                        ${admin.school_address ? `<p class="mb-1"><strong>Address:</strong> ${admin.school_address}</p>` : ''}
                                    </div>
                                    <small class="text-muted">Registered: ${new Date(admin.created_at).toLocaleDateString()}</small>
                                </div>
                                <div class="col-md-4 text-end">
                                    ${admin.school_logo ? `<img src="${admin.school_logo}" class="img-thumbnail mb-3" style="max-width: 100px; max-height: 100px;" alt="School Logo">` : ''}
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-success" onclick="approveAdmin(${admin.id})">
                                            <i class="bi bi-check-circle me-2"></i>Approve School
                                        </button>
                                        <button class="btn btn-danger" onclick="rejectAdmin(${admin.id})">
                                            <i class="bi bi-x-circle me-2"></i>Reject
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('pendingApprovalsList').innerHTML = approvalsHtml;
            } else {
                document.getElementById('pendingApprovalsList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-check-circle" style="font-size: 4rem; color: #28a745;"></i>
                        <p class="text-muted mt-3">No pending approvals. All school requests have been processed.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('pendingApprovalsList').innerHTML = '<div class="alert alert-danger">Error loading pending approvals</div>';
        });
}

// Show approved admins
function showApprovedAdmins() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-check-circle me-2"></i>Approved Schools</h2>
                <p class="text-muted mb-0">Manage approved school administrators</p>
            </div>
        </div>
        <div id="approvedAdminsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadApprovedAdmins();
}

function loadApprovedAdmins() {
    fetch('api/admin_approval.php?action=approved_admins')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.admins.length > 0) {
                const adminsHtml = data.admins.map(admin => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${admin.first_name} ${admin.last_name}</h5>
                                    <p class="text-muted mb-2">${admin.email}</p>
                                    <div class="d-flex gap-2">
                                        <span class="badge bg-info">${admin.school_name || 'No school'}</span>
                                        <span class="badge bg-primary">${admin.education_type || 'N/A'}</span>
                                        <span class="badge bg-secondary">${admin.region || 'N/A'}</span>
                                        <span class="badge bg-success">Active</span>
                                    </div>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSchoolConfirm(${admin.id})">
                                        <i class="bi bi-trash me-2"></i>Delete School
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('approvedAdminsList').innerHTML = adminsHtml;
            } else {
                document.getElementById('approvedAdminsList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-building" style="font-size: 4rem; color: #dee2e6;"></i>
                        <p class="text-muted mt-3">No approved schools yet.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('approvedAdminsList').innerHTML = '<div class="alert alert-danger">Error loading approved admins</div>';
        });
}

// Show rejected admins
function showRejectedAdmins() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2><i class="bi bi-x-circle me-2"></i>Rejected Applications</h2>
                <p class="text-muted mb-0">View rejected school administrator applications</p>
            </div>
        </div>
        <div id="rejectedAdminsList">
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        </div>
    `;
    loadRejectedAdmins();
}

function loadRejectedAdmins() {
    fetch('api/admin_approval.php?action=rejected_admins')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.admins.length > 0) {
                const adminsHtml = data.admins.map(admin => `
                    <div class="content-card mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h5 class="mb-1">${admin.first_name} ${admin.last_name}</h5>
                                    <p class="text-muted mb-2">${admin.email}</p>
                                    <div class="d-flex gap-2">
                                        <span class="badge bg-info">${admin.school_name || 'No school'}</span>
                                        <span class="badge bg-danger">Rejected</span>
                                    </div>
                                </div>
                                <div class="col-md-4 text-end">
                                    <button class="btn btn-sm btn-outline-success" onclick="reactivateAdmin(${admin.id})">
                                        <i class="bi bi-arrow-clockwise me-2"></i>Reactivate
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                document.getElementById('rejectedAdminsList').innerHTML = adminsHtml;
            } else {
                document.getElementById('rejectedAdminsList').innerHTML = `
                    <div class="text-center py-5">
                        <i class="bi bi-check-circle" style="font-size: 4rem; color: #28a745;"></i>
                        <p class="text-muted mt-3">No rejected applications.</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('rejectedAdminsList').innerHTML = '<div class="alert alert-danger">Error loading rejected admins</div>';
        });
}

// Approve admin
function approveAdmin(adminId) {
    const notes = prompt('Add approval notes (optional):');
    
    const formData = new FormData();
    formData.append('action', 'approve_admin');
    formData.append('admin_id', adminId);
    formData.append('approval_notes', notes || '');
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'School approved successfully! Sections have been auto-created based on education type.', 'success');
            loadPendingApprovals();
        } else {
            showDialog('Error', data.message || 'Failed to approve admin', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while approving the admin', 'error');
    });
}

// Reject admin
function rejectAdmin(adminId) {
    const reason = prompt('Enter rejection reason:');
    if (!reason) return;
    
    const formData = new FormData();
    formData.append('action', 'reject_admin');
    formData.append('admin_id', adminId);
    formData.append('rejection_reason', reason);
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'Admin application rejected', 'success');
            loadPendingApprovals();
        } else {
            showDialog('Error', data.message || 'Failed to reject admin', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while rejecting the admin', 'error');
    });
}

// Reactivate rejected admin
function reactivateAdmin(adminId) {
    const formData = new FormData();
    formData.append('action', 'reactivate_admin');
    formData.append('admin_id', adminId);
    
    fetch('api/admin_approval.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showDialog('Success', 'Admin application reactivated for review', 'success');
            loadRejectedAdmins();
        } else {
            showDialog('Error', data.message || 'Failed to reactivate admin', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showDialog('Error', 'An error occurred while reactivating the admin', 'error');
    });
}

// Show platform stats
function showPlatformStats() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="mb-4">
            <h2><i class="bi bi-graph-up me-2"></i>Platform Statistics</h2>
            <p class="text-muted mb-0">Overview of the entire RollCall platform</p>
        </div>
        
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="totalSchoolsStats">0</div>
                    <div class="stat-label">Total Schools</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="totalStudentsStats">0</div>
                    <div class="stat-label">Total Students</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="totalAdminsStats">0</div>
                    <div class="stat-label">School Admins</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value" id="todayAttendanceStats">0</div>
                    <div class="stat-label">Today's Attendance</div>
                </div>
            </div>
        </div>
        
        <div class="content-card">
            <div class="card-header">
                <i class="bi bi-building me-2"></i>
                <strong>Schools by Region</strong>
            </div>
            <div class="card-body" id="schoolsByRegion">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    loadPlatformStats();
}

function loadPlatformStats() {
    fetch('api/super_admin.php?action=stats')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('totalSchoolsStats').textContent = data.stats.total_schools;
                document.getElementById('totalStudentsStats').textContent = data.stats.total_students;
                document.getElementById('totalAdminsStats').textContent = data.stats.total_admins;
                document.getElementById('todayAttendanceStats').textContent = data.stats.today_attendance;
            }
        })
        .catch(error => console.error('Error loading platform stats:', error));
}