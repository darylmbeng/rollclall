<?php
/**
 * Admin Dashboard Content Structure
 * Provides well-organized, professional dashboard sections
 */

// Dashboard Overview
function getDashboardContent() {
    return <<<HTML
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-value" id="totalStudents">0</div>
                <div class="stat-label">Total Students</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-value" id="totalClasses">0</div>
                <div class="stat-label">Classes</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-value" id="totalTeachers">0</div>
                <div class="stat-label">Teachers</div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-value" id="todayPresent">0</div>
                <div class="stat-label">Present Today</div>
            </div>
        </div>
    </div>

    <div class="row">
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
    HTML;
}

// School Years Management
function getSchoolYearsContent() {
    return <<<HTML
    <div class="content-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-calendar-range me-2"></i>
                <strong>School Years</strong>
            </div>
            <button class="btn btn-primary btn-sm" onclick="showCreateSchoolYearModal()">
                <i class="bi bi-plus-circle me-1"></i>Add School Year
            </button>
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Year</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="schoolYearsTable">
                    <tr><td colspan="5" class="text-center text-muted">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    HTML;
}

// Classes Management
function getClassesContent() {
    return <<<HTML
    <div class="content-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-door-open me-2"></i>
                <strong>Classes</strong>
            </div>
            <button class="btn btn-primary btn-sm" onclick="showCreateClassModal()">
                <i class="bi bi-plus-circle me-1"></i>Add Class
            </button>
        </div>
        <div class="card-body">
            <div class="row" id="classesGrid">
                <p class="text-muted text-center w-100">Loading...</p>
            </div>
        </div>
    </div>
    HTML;
}

// Students Management
function getStudentsContent() {
    return <<<HTML
    <div class="content-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-mortarboard me-2"></i>
                <strong>Students</strong>
            </div>
            <button class="btn btn-primary btn-sm" onclick="showCreateStudentModal()">
                <i class="bi bi-plus-circle me-1"></i>Register Student
            </button>
        </div>
        <div class="card-body">
            <div class="mb-3">
                <input type="text" class="form-control" id="studentSearch" placeholder="Search students..." onkeyup="filterStudents()">
            </div>
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Matric Number</th>
                        <th>Class</th>
                        <th>QR Code</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="studentsTable">
                    <tr><td colspan="5" class="text-center text-muted">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    HTML;
}

// Teacher Approvals (for pending teacher registrations)
function getTeacherApprovalsContent() {
    return <<<HTML
    <div class="content-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-person-check me-2"></i>
                <strong>Teacher Approvals</strong>
                <span class="badge bg-warning ms-2" id="pendingTeacherCount">0</span>
            </div>
            <button class="btn btn-primary btn-sm" onclick="loadTeacherApprovals()">
                <i class="bi bi-arrow-clockwise me-1"></i>Refresh
            </button>
        </div>
        <div class="card-body">
            <div id="teacherApprovalsList">
                <p class="text-muted text-center">Loading...</p>
            </div>
        </div>
    </div>
    
    <!-- Teacher Approval Modal -->
    <div class="modal fade" id="teacherApprovalModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Teacher Request Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="teacherApprovalDetails">
                    <!-- Details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" onclick="rejectTeacherRequest()">Reject</button>
                    <button type="button" class="btn btn-success" onclick="approveTeacherRequest()">Approve</button>
                </div>
            </div>
        </div>
    </div>
    HTML;
}

// Teachers Management
function getTeachersContent() {
    return <<<HTML
    <div class="content-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-people me-2"></i>
                <strong>Teachers</strong>
            </div>
            <button class="btn btn-primary btn-sm" onclick="showCreateTeacherModal()">
                <i class="bi bi-plus-circle me-1"></i>Register Teacher
            </button>
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Subjects</th>
                        <th>Classes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="teachersTable">
                    <tr><td colspan="5" class="text-center text-muted">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    HTML;
}

// Subjects Management
function getSubjectsContent() {
    return <<<HTML
    <div class="content-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-book me-2"></i>
                <strong>Subjects</strong>
            </div>
            <button class="btn btn-primary btn-sm" onclick="showCreateSubjectModal()">
                <i class="bi bi-plus-circle me-1"></i>Add Subject
            </button>
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Subject Name</th>
                        <th>Code</th>
                        <th>Classes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="subjectsTable">
                    <tr><td colspan="4" class="text-center text-muted">Loading...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    HTML;
}

// Reports
function getReportsContent() {
    return <<<HTML
    <div class="content-card">
        <div class="card-header">
            <i class="bi bi-file-earmark-pdf me-2"></i>
            <strong>Attendance Reports</strong>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-3">
                    <label class="form-label">Select Class</label>
                    <select class="form-select" id="reportClass" onchange="loadReportData()">
                        <option value="">All Classes</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">From Date</label>
                    <input type="date" class="form-control" id="reportFromDate" onchange="loadReportData()">
                </div>
                <div class="col-md-3">
                    <label class="form-label">To Date</label>
                    <input type="date" class="form-control" id="reportToDate" onchange="loadReportData()">
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label>
                    <button class="btn btn-success w-100" onclick="downloadReport()">
                        <i class="bi bi-download me-1"></i>Download PDF
                    </button>
                </div>
            </div>
            <div id="reportPreview">
                <p class="text-muted text-center">Select filters to view report</p>
            </div>
        </div>
    </div>
    HTML;
}

// Settings
function getSettingsContent() {
    return <<<HTML
    <div class="row">
        <div class="col-md-6">
            <div class="content-card">
                <div class="card-header">
                    <i class="bi bi-gear me-2"></i>
                    <strong>School Information</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">School Name</label>
                        <input type="text" class="form-control" id="schoolName" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">School Code</label>
                        <input type="text" class="form-control" id="schoolCode" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Region</label>
                        <input type="text" class="form-control" id="schoolRegion" readonly>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="content-card">
                <div class="card-header">
                    <i class="bi bi-person-circle me-2"></i>
                    <strong>Your Profile</strong>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" id="adminName" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="text" class="form-control" id="adminEmail" readonly>
                    </div>
                    <button class="btn btn-primary" onclick="showChangePasswordModal()">
                        <i class="bi bi-key me-1"></i>Change Password
                    </button>
                </div>
            </div>
        </div>
    </div>
    HTML;
}
?>
