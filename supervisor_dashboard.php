<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RollCall - Supervisor Dashboard</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/supervisor-dashboard.css">
</head>
<body>
    <nav class="navbar">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <img src="favicon.png" alt="Logo" style="height: 30px; vertical-align: middle; margin-right: 8px; border-radius: 4px;">
                <strong>RollCall</strong> Supervisor
            </a>
            <div class="d-flex align-items-center ms-auto gap-3">
                <span class="navbar-text" style="color: var(--text-dark);">
                    <i class="bi bi-person-circle me-1"></i>
                    <span id="currentUser">Supervisor</span>
                </span>
                <button class="btn btn-outline-danger btn-sm" onclick="logout()">
                    <i class="bi bi-box-arrow-right me-1"></i>
                    Logout
                </button>
            </div>
        </div>
    </nav>

    <div class="d-flex">
        <aside class="sidebar">
            <div class="nav-item active" onclick="setActiveMenu(this); showDashboard(); return false;">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </div>
            <div class="nav-item" onclick="setActiveMenu(this); showClasses(); return false;">
                <i class="bi bi-door-open"></i>
                <span>My Classes</span>
            </div>
            <div class="nav-item" onclick="setActiveMenu(this); showAttendance(); return false;">
                <i class="bi bi-clipboard-check"></i>
                <span>Take Attendance</span>
            </div>
            <div class="nav-item" onclick="setActiveMenu(this); showReports(); return false;">
                <i class="bi bi-file-earmark-pdf"></i>
                <span>Reports</span>
            </div>
            <div class="nav-item" onclick="setActiveMenu(this); showSettings(); return false;">
                <i class="bi bi-gear"></i>
                <span>Settings</span>
            </div>
        </aside>

        <main class="main-content">
            <div id="contentArea">
                <div class="page-header">
                    <h1 class="page-title">
                        <i class="bi bi-speedometer2"></i>
                        Dashboard
                    </h1>
                    <p class="page-subtitle">Welcome to your supervisor dashboard</p>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/supervisor-dashboard.js"></script>
</body>
</html>
