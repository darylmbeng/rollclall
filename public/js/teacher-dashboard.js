let activePeriodId = null;
let qrScanner = null;
let attendanceData = [];

// Navigation
document.querySelectorAll('.list-group-item').forEach(item => {
    item.addEventListener('click', (e) => {
        e.preventDefault();
        document.querySelectorAll('.list-group-item').forEach(i => i.classList.remove('active'));
        item.classList.add('active');
        
        const section = item.dataset.section;
        document.querySelectorAll('.content-section').forEach(s => s.style.display = 'none');
        
        if (section === 'dashboard') {
            document.getElementById('dashboard-section').style.display = 'block';
            loadDashboardStats();
        } else if (section === 'periods') {
            document.getElementById('periods-section').style.display = 'block';
            loadPeriods();
        } else if (section === 'start-period') {
            document.getElementById('start-period-section').style.display = 'block';
            loadClassesAndSubjects();
        } else if (section === 'reports') {
            document.getElementById('reports-section').style.display = 'block';
            loadReports();
        }
    });
});

// Load dashboard statistics
async function loadDashboardStats() {
    try {
        const response = await fetch('api/teacher_dashboard_stats.php');
        const data = await response.json();
        
        if (data.success) {
            // Update statistics
            document.getElementById('total-classes').textContent = data.stats.total_classes;
            document.getElementById('total-students').textContent = data.stats.total_students;
            document.getElementById('total-subjects').textContent = data.stats.total_subjects;
            
            // Display classes
            const classesList = document.getElementById('classes-list');
            if (data.classes && data.classes.length > 0) {
                classesList.innerHTML = data.classes.map(c => `
                    <div class="class-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${c.name}</strong>
                                <br>
                                <small class="text-muted">${c.student_count} students</small>
                            </div>
                            <span class="badge bg-primary">${c.subject_count} subjects</span>
                        </div>
                    </div>
                `).join('');
            } else {
                classesList.innerHTML = '<p class="text-muted">No classes assigned yet</p>';
            }
            
            // Display subjects
            const subjectsList = document.getElementById('subjects-list');
            if (data.subjects && data.subjects.length > 0) {
                subjectsList.innerHTML = data.subjects.map(s => `
                    <div class="subject-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong>${s.name}</strong>
                                <br>
                                <small class="text-muted">${s.classes.join(', ')}</small>
                            </div>
                        </div>
                    </div>
                `).join('');
            } else {
                subjectsList.innerHTML = '<p class="text-muted">No subjects assigned yet</p>';
            }
        }
    } catch (error) {
        console.error('Error loading dashboard stats:', error);
    }
}

// Load periods
async function loadPeriods() {
    const response = await fetch('api/periods.php');
    const data = await response.json();
    
    const list = document.getElementById('periods-list');
    if (data.periods && data.periods.length > 0) {
        list.innerHTML = data.periods.map(p => `
            <div class="period-card ${p.status}">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>${p.class_name} - ${p.subject_name}</h6>
                        <small>${new Date(p.start_time).toLocaleString()}</small>
                    </div>
                    <div>
                        <span class="badge bg-${p.status === 'active' ? 'success' : 'secondary'}">${p.status}</span>
                    </div>
                </div>
            </div>
        `).join('');
        
        // Check for active period
        const active = data.periods.find(p => p.status === 'active');
        if (active) {
            activePeriodId = active.id;
            showActivePeriod(active);
        }
    } else {
        list.innerHTML = '<p class="text-muted">No periods yet</p>';
    }
}

// Load classes and subjects
async function loadClassesAndSubjects() {
    const classSelect = document.getElementById('period-class');
    const subjectSelect = document.getElementById('period-subject');
    
    const response = await fetch('api/class_subjects.php');
    const data = await response.json();
    
    if (data.classes) {
        classSelect.innerHTML = '<option value="">Select Class</option>' + 
            data.classes.map(c => `<option value="${c.id}">${c.name}</option>`).join('');
    }
    
    classSelect.addEventListener('change', async () => {
        const classId = classSelect.value;
        if (classId) {
            const res = await fetch(`api/class_subjects.php?class_id=${classId}`);
            const d = await res.json();
            subjectSelect.innerHTML = '<option value="">Select Subject</option>' + 
                d.subjects.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
        }
    });
}

// Start period
document.getElementById('start-period-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const classId = document.getElementById('period-class').value;
    const subjectId = document.getElementById('period-subject').value;
    
    const response = await fetch('api/periods.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'start', class_id: classId, subject_id: subjectId})
    });
    
    const data = await response.json();
    if (data.success) {
        activePeriodId = data.period_id;
        alert('Period started successfully!');
        loadPeriods();
        showActivePeriod({id: data.period_id, class_id: classId, subject_id: subjectId});
    }
});

// Show active period
async function showActivePeriod(period) {
    document.querySelectorAll('.content-section').forEach(s => s.style.display = 'none');
    document.getElementById('active-period-section').style.display = 'block';
    
    // Load period details
    const response = await fetch(`api/periods.php?id=${period.id}`);
    const data = await response.json();
    
    document.getElementById('active-class').textContent = data.class_name;
    document.getElementById('active-subject').textContent = data.subject_name;
    document.getElementById('active-start-time').textContent = new Date(data.start_time).toLocaleString();
    
    // Load students
    await loadStudents(period.id);
    
    // Start QR scanner
    startQRScanner();
}

// Load students
async function loadStudents(periodId) {
    const response = await fetch(`api/period_students.php?period_id=${periodId}`);
    const data = await response.json();
    
    attendanceData = data.students.map(s => ({
        id: s.id,
        name: `${s.first_name} ${s.last_name}`,
        status: 'absent',
        scan_time: null
    }));
    
    updateAttendanceList();
}

// Update attendance list
function updateAttendanceList() {
    const list = document.getElementById('attendance-list');
    list.innerHTML = attendanceData.map(s => `
        <div class="attendance-item ${s.status}">
            <span>${s.name}</span>
            <span class="status-icon">${s.status === 'present' ? '✅' : '❌'}</span>
        </div>
    `).join('');
}

// Start QR scanner
async function startQRScanner() {
    const video = document.getElementById('qr-video');
    const cameraSelect = document.getElementById('camera-select');
    
    try {
        const devices = await navigator.mediaDevices.enumerateDevices();
        const cameras = devices.filter(d => d.kind === 'videoinput');
        
        cameraSelect.innerHTML = cameras.map((c, i) => 
            `<option value="${c.deviceId}">${c.label || `Camera ${i+1}`}</option>`
        ).join('');
        
        const stream = await navigator.mediaDevices.getUserMedia({
            video: {deviceId: cameras[0].deviceId}
        });
        
        video.srcObject = stream;
        video.play();
        
        scanQRCode(video);
        
        cameraSelect.addEventListener('change', async () => {
            stream.getTracks().forEach(t => t.stop());
            const newStream = await navigator.mediaDevices.getUserMedia({
                video: {deviceId: cameraSelect.value}
            });
            video.srcObject = newStream;
            video.play();
        });
    } catch (err) {
        alert('Camera access denied');
    }
}

// Scan QR code
function scanQRCode(video) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    
    setInterval(() => {
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0);
            
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imageData.data, canvas.width, canvas.height);
            
            if (code) {
                processQRCode(code.data);
            }
        }
    }, 300);
}

// Process QR code
async function processQRCode(qrData) {
    const response = await fetch('api/process_qr.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({period_id: activePeriodId, qr_data: qrData})
    });
    
    const data = await response.json();
    if (data.success) {
        const student = attendanceData.find(s => s.id === data.student_id);
        if (student && student.status === 'absent') {
            student.status = 'present';
            student.scan_time = new Date();
            updateAttendanceList();
        }
    }
}

// End period
document.getElementById('end-period-btn').addEventListener('click', async () => {
    if (confirm('End this period?')) {
        const response = await fetch('api/periods.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'end', period_id: activePeriodId})
        });
        
        const data = await response.json();
        if (data.success) {
            alert('Period ended');
            activePeriodId = null;
            document.getElementById('qr-video').srcObject.getTracks().forEach(t => t.stop());
            loadPeriods();
        }
    }
});

// Generate PDF
document.getElementById('generate-pdf-btn').addEventListener('click', async () => {
    const response = await fetch('api/generate_attendance_pdf.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({period_id: activePeriodId})
    });
    
    const data = await response.json();
    if (data.success) {
        window.open(data.pdf_url, '_blank');
    }
});

// Send to admin
document.getElementById('send-admin-btn').addEventListener('click', async () => {
    const response = await fetch('api/send_attendance.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({period_id: activePeriodId})
    });
    
    const data = await response.json();
    if (data.success) {
        alert('Attendance sent to admin');
    }
});

// Load reports
async function loadReports() {
    const response = await fetch('api/teacher_reports.php');
    const data = await response.json();
    
    const list = document.getElementById('reports-list');
    if (data.reports && data.reports.length > 0) {
        list.innerHTML = data.reports.map(r => `
            <div class="report-card">
                <h6>${r.class_name} - ${r.subject_name}</h6>
                <p>${new Date(r.created_at).toLocaleString()}</p>
                <a href="${r.pdf_path}" target="_blank" class="btn btn-sm btn-primary">View PDF</a>
            </div>
        `).join('');
    } else {
        list.innerHTML = '<p class="text-muted">No reports yet</p>';
    }
}

// Initial load
loadDashboardStats();
