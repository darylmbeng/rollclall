// Selector-based Classes Management
function showClasses() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-door-open me-2"></i>Classes Management</h2>
            <button class="btn btn-primary" onclick="showAddClassModal()">
                <i class="bi bi-plus-circle me-2"></i>Add New Class
            </button>
        </div>
        
        <div class="row g-3">
            <div class="col-md-4">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Select Class</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Choose a class to view details</label>
                            <select class="form-select" id="classSelector" onchange="loadClassDetails(this.value)">
                                <option value="">-- Select Class --</option>
                            </select>
                        </div>
                        <div id="classListPreview"></div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Class Details</h5>
                    </div>
                    <div class="card-body" id="classDetailsView">
                        <div class="text-center py-5">
                            <i class="bi bi-arrow-left-circle" style="font-size: 3rem; color: #dee2e6;"></i>
                            <p class="text-muted mt-3">Select a class from the left to view details</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadClassesForSelector();
}

function loadClassesForSelector() {
    fetch('api/classes.php')
        .then(response => response.json())
        .then(data => {
            const selector = document.getElementById('classSelector');
            const preview = document.getElementById('classListPreview');
            
            if (data.success && data.classes.length > 0) {
                data.classes.forEach(cls => {
                    selector.innerHTML += `<option value="${cls.id}">${cls.name} - ${cls.level}</option>`;
                });
                
                preview.innerHTML = `
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>${data.classes.length}</strong> classes available
                    </div>
                `;
            } else {
                preview.innerHTML = '<p class="text-muted">No classes found. Create one to get started.</p>';
            }
        })
        .catch(error => console.error('Error loading classes:', error));
}

function loadClassDetails(classId) {
    if (!classId) {
        document.getElementById('classDetailsView').innerHTML = `
            <div class="text-center py-5">
                <i class="bi bi-arrow-left-circle" style="font-size: 3rem; color: #dee2e6;"></i>
                <p class="text-muted mt-3">Select a class from the left to view details</p>
            </div>
        `;
        return;
    }
    
    document.getElementById('classDetailsView').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
    `;
    
    Promise.all([
        fetch(`api/classes.php?id=${classId}`).then(r => r.json()),
        fetch(`api/students.php`).then(r => r.json())
    ]).then(([classData, studentsData]) => {
        const cls = classData.class;
        const allStudents = studentsData.students || [];
        const students = allStudents.filter(s => s.class_id == classId);
        
        const detailsHtml = `
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="mb-1">${cls.name}</h3>
                        <p class="text-muted mb-0">${cls.level} • ${cls.school_year || 'N/A'}</p>
                    </div>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteClass(${cls.id})">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="row g-3 mb-4">
                <div class="col-md-12">
                    <div class="stat-card primary" style="padding: 20px;">
                        <div class="stat-label" style="font-size: 0.85rem;">Total Students</div>
                        <div class="stat-value" style="font-size: 2rem;">${students.length}</div>
                    </div>
                </div>
            </div>
            
            <h5 class="mb-3"><i class="bi bi-people me-2"></i>Students (${students.length})</h5>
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
                                        ${s.photo_path ? 
                                            `<img src="${s.photo_path}" class="rounded-circle" width="40" height="40" style="object-fit: cover;">` : 
                                            `<div class="rounded-circle bg-secondary d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="bi bi-person text-white"></i></div>`
                                        }
                                    </td>
                                    <td>${s.first_name} ${s.last_name}</td>
                                    <td>${s.registration_number || 'N/A'}</td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewStudentQR(${s.id})">
                                            <i class="bi bi-qrcode"></i>
                                        </button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            ` : '<p class="text-muted text-center py-4">No students in this class</p>'}
        `;
        
        document.getElementById('classDetailsView').innerHTML = detailsHtml;
    }).catch(error => {
        console.error('Error loading class details:', error);
        document.getElementById('classDetailsView').innerHTML = '<p class="text-danger">Error loading class details</p>';
    });
}


// Selector-based Students Management
function showStudents() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-people me-2"></i>Students Management</h2>
            <button class="btn btn-primary" onclick="showAddStudentModal()">
                <i class="bi bi-plus-circle me-2"></i>Add New Student
            </button>
        </div>
        
        <div class="row g-3">
            <div class="col-md-4">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Select Student</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Choose a student to view details</label>
                            <select class="form-select" id="studentSelector" onchange="loadStudentDetails(this.value)">
                                <option value="">-- Select Student --</option>
                            </select>
                        </div>
                        <div id="studentListPreview"></div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Student Details</h5>
                    </div>
                    <div class="card-body" id="studentDetailsView">
                        <div class="text-center py-5">
                            <i class="bi bi-arrow-left-circle" style="font-size: 3rem; color: #dee2e6;"></i>
                            <p class="text-muted mt-3">Select a student from the left to view details</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadStudentsForSelector();
}

function loadStudentsForSelector() {
    fetch('api/students.php')
        .then(response => response.json())
        .then(data => {
            const selector = document.getElementById('studentSelector');
            const preview = document.getElementById('studentListPreview');
            
            if (data.success && data.students.length > 0) {
                data.students.forEach(student => {
                    selector.innerHTML += `<option value="${student.id}">${student.first_name} ${student.last_name} - ${student.registration_number || 'N/A'}</option>`;
                });
                
                preview.innerHTML = `
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>${data.students.length}</strong> students registered
                    </div>
                `;
            } else {
                preview.innerHTML = '<p class="text-muted">No students found.</p>';
            }
        })
        .catch(error => console.error('Error loading students:', error));
}

function loadStudentDetails(studentId) {
    if (!studentId) {
        document.getElementById('studentDetailsView').innerHTML = `
            <div class="text-center py-5">
                <i class="bi bi-arrow-left-circle" style="font-size: 3rem; color: #dee2e6;"></i>
                <p class="text-muted mt-3">Select a student from the left to view details</p>
            </div>
        `;
        return;
    }
    
    document.getElementById('studentDetailsView').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
    `;
    
    fetch(`api/students.php?id=${studentId}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success) throw new Error('Failed to load student');
            
            const student = data.student;
            const detailsHtml = `
                <div class="row">
                    <div class="col-md-4 text-center mb-4">
                        ${student.photo_path ? 
                            `<img src="${student.photo_path}" class="img-fluid rounded" style="max-width: 200px;">` : 
                            `<div class="bg-secondary rounded d-flex align-items-center justify-content-center" style="width: 200px; height: 200px; margin: 0 auto;"><i class="bi bi-person" style="font-size: 5rem; color: white;"></i></div>`
                        }
                        <div class="mt-3">
                            <button class="btn btn-primary btn-sm" onclick="viewStudentQR(${student.id})">
                                <i class="bi bi-qrcode me-2"></i>View QR Code
                            </button>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <h3 class="mb-3">${student.first_name} ${student.last_name}</h3>
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">Registration Number:</th>
                                <td>${student.registration_number || 'N/A'}</td>
                            </tr>
                            <tr>
                                <th>Date of Birth:</th>
                                <td>${student.date_of_birth || 'N/A'}</td>
                            </tr>
                            <tr>
                                <th>Gender:</th>
                                <td>${student.gender || 'N/A'}</td>
                            </tr>
                            <tr>
                                <th>Class:</th>
                                <td>${student.class_name || 'Not assigned'}</td>
                            </tr>
                            <tr>
                                <th>Parent Name:</th>
                                <td>${student.parent_name || 'N/A'}</td>
                            </tr>
                            <tr>
                                <th>Parent Phone:</th>
                                <td>${student.parent_phone || 'N/A'}</td>
                            </tr>
                        </table>
                        <div class="mt-4">
                            <button class="btn btn-danger" onclick="deleteStudent(${student.id})">
                                <i class="bi bi-trash me-2"></i>Delete Student
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            document.getElementById('studentDetailsView').innerHTML = detailsHtml;
        })
        .catch(error => {
            console.error('Error loading student details:', error);
            document.getElementById('studentDetailsView').innerHTML = '<p class="text-danger">Error loading student details</p>';
        });
}

// Selector-based Teachers Management
function showTeachers() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-person-badge me-2"></i>Teachers Management</h2>
            <button class="btn btn-primary" onclick="showAddTeacherModal()">
                <i class="bi bi-plus-circle me-2"></i>Add New Teacher
            </button>
        </div>
        
        <div class="row g-3">
            <div class="col-md-4">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Select Teacher</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Choose a teacher to view details</label>
                            <select class="form-select" id="teacherSelector" onchange="loadTeacherDetails(this.value)">
                                <option value="">-- Select Teacher --</option>
                            </select>
                        </div>
                        <div id="teacherListPreview"></div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Teacher Details</h5>
                    </div>
                    <div class="card-body" id="teacherDetailsView">
                        <div class="text-center py-5">
                            <i class="bi bi-arrow-left-circle" style="font-size: 3rem; color: #dee2e6;"></i>
                            <p class="text-muted mt-3">Select a teacher from the left to view details</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadTeachersForSelector();
}

function loadTeachersForSelector() {
    fetch('api/teachers.php')
        .then(response => response.json())
        .then(data => {
            const selector = document.getElementById('teacherSelector');
            const preview = document.getElementById('teacherListPreview');
            
            if (data.success && data.teachers.length > 0) {
                data.teachers.forEach(teacher => {
                    selector.innerHTML += `<option value="${teacher.id}">${teacher.first_name} ${teacher.last_name}</option>`;
                });
                
                preview.innerHTML = `
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>${data.teachers.length}</strong> teachers registered
                    </div>
                `;
            } else {
                preview.innerHTML = '<p class="text-muted">No teachers found.</p>';
            }
        })
        .catch(error => console.error('Error loading teachers:', error));
}

function loadTeacherDetails(teacherId) {
    if (!teacherId) {
        document.getElementById('teacherDetailsView').innerHTML = `
            <div class="text-center py-5">
                <i class="bi bi-arrow-left-circle" style="font-size: 3rem; color: #dee2e6;"></i>
                <p class="text-muted mt-3">Select a teacher from the left to view details</p>
            </div>
        `;
        return;
    }
    
    document.getElementById('teacherDetailsView').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
    `;
    
    Promise.all([
        fetch(`api/teachers.php?id=${teacherId}`).then(r => r.json()),
        fetch('api/class_subjects.php').then(r => r.json())
    ]).then(([teacherData, assignmentsData]) => {
        if (!teacherData.success) throw new Error('Failed to load teacher');
        
        const teacher = teacherData.teacher;
        const assignments = assignmentsData.assignments?.filter(a => a.teacher_id == teacherId) || [];
        
        const detailsHtml = `
            <div class="row">
                <div class="col-md-4 text-center mb-4">
                    ${teacher.photo_path ? 
                        `<img src="${teacher.photo_path}" class="img-fluid rounded" style="max-width: 200px;">` : 
                        `<div class="bg-secondary rounded d-flex align-items-center justify-content-center" style="width: 200px; height: 200px; margin: 0 auto;"><i class="bi bi-person" style="font-size: 5rem; color: white;"></i></div>`
                    }
                </div>
                <div class="col-md-8">
                    <h3 class="mb-3">${teacher.first_name} ${teacher.last_name}</h3>
                    <table class="table table-borderless">
                        <tr>
                            <th width="40%">Email:</th>
                            <td>${teacher.email || 'N/A'}</td>
                        </tr>
                        <tr>
                            <th>Phone:</th>
                            <td>${teacher.phone || 'N/A'}</td>
                        </tr>
                        <tr>
                            <th>Specialization:</th>
                            <td>${teacher.specialization || 'N/A'}</td>
                        </tr>
                    </table>
                    
                    <div class="mt-4">
                        <h5><i class="bi bi-book me-2"></i>Class Assignments (${assignments.length})</h5>
                        ${assignments.length > 0 ? `
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Class</th>
                                            <th>Subject</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${assignments.map(a => `
                                            <tr>
                                                <td>${a.class_name || 'N/A'}</td>
                                                <td>${a.subject_name || 'N/A'}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        ` : '<p class="text-muted">No class assignments</p>'}
                    </div>
                    
                    <div class="mt-4">
                        <button class="btn btn-danger" onclick="deleteTeacher(${teacher.id})">
                            <i class="bi bi-trash me-2"></i>Delete Teacher
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        document.getElementById('teacherDetailsView').innerHTML = detailsHtml;
    }).catch(error => {
        console.error('Error loading teacher details:', error);
        document.getElementById('teacherDetailsView').innerHTML = '<p class="text-danger">Error loading teacher details</p>';
    });
}

// Selector-based Subjects Management
function showSubjects() {
    const contentArea = document.getElementById('contentArea');
    contentArea.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-book me-2"></i>Subjects Management</h2>
            <button class="btn btn-primary" onclick="showAddSubjectModal()">
                <i class="bi bi-plus-circle me-2"></i>Add New Subject
            </button>
        </div>
        
        <div class="row g-3">
            <div class="col-md-4">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Select Subject</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Choose a subject to view details</label>
                            <select class="form-select" id="subjectSelector" onchange="loadSubjectDetails(this.value)">
                                <option value="">-- Select Subject --</option>
                            </select>
                        </div>
                        <div id="subjectListPreview"></div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="content-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Subject Details</h5>
                    </div>
                    <div class="card-body" id="subjectDetailsView">
                        <div class="text-center py-5">
                            <i class="bi bi-arrow-left-circle" style="font-size: 3rem; color: #dee2e6;"></i>
                            <p class="text-muted mt-3">Select a subject from the left to view details</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    loadSubjectsForSelector();
}

function loadSubjectsForSelector() {
    fetch('api/subjects_list.php')
        .then(response => response.json())
        .then(data => {
            const selector = document.getElementById('subjectSelector');
            const preview = document.getElementById('subjectListPreview');
            
            if (data.success && data.subjects.length > 0) {
                data.subjects.forEach(subject => {
                    selector.innerHTML += `<option value="${subject.id}">${subject.name}</option>`;
                });
                
                preview.innerHTML = `
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>${data.subjects.length}</strong> subjects available
                    </div>
                `;
            } else {
                preview.innerHTML = '<p class="text-muted">No subjects found.</p>';
            }
        })
        .catch(error => console.error('Error loading subjects:', error));
}

function loadSubjectDetails(subjectId) {
    if (!subjectId) {
        document.getElementById('subjectDetailsView').innerHTML = `
            <div class="text-center py-5">
                <i class="bi bi-arrow-left-circle" style="font-size: 3rem; color: #dee2e6;"></i>
                <p class="text-muted mt-3">Select a subject from the left to view details</p>
            </div>
        `;
        return;
    }
    
    document.getElementById('subjectDetailsView').innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
    `;
    
    Promise.all([
        fetch(`api/subjects_list.php?id=${subjectId}`).then(r => r.json()),
        fetch('api/class_subjects.php').then(r => r.json())
    ]).then(([subjectData, assignmentsData]) => {
        if (!subjectData.success) throw new Error('Failed to load subject');
        
        const subject = subjectData.subject;
        const assignments = assignmentsData.assignments?.filter(a => a.subject_id == subjectId) || [];
        
        const detailsHtml = `
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h3 class="mb-1">${subject.name}</h3>
                        <p class="text-muted mb-0">${subject.code || 'No code'}</p>
                    </div>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteSubject(${subject.id})">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
            
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="stat-card primary" style="padding: 20px;">
                        <div class="stat-label" style="font-size: 0.85rem;">Classes Teaching</div>
                        <div class="stat-value" style="font-size: 2rem;">${assignments.length}</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="stat-card success" style="padding: 20px;">
                        <div class="stat-label" style="font-size: 0.85rem;">Teachers Assigned</div>
                        <div class="stat-value" style="font-size: 2rem;">${new Set(assignments.map(a => a.teacher_id)).size}</div>
                    </div>
                </div>
            </div>
            
            <h5 class="mb-3"><i class="bi bi-list-check me-2"></i>Class Assignments</h5>
            ${assignments.length > 0 ? `
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Teacher</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${assignments.map(a => `
                                <tr>
                                    <td>${a.class_name || 'N/A'}</td>
                                    <td>${a.teacher_name || 'N/A'}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            ` : '<p class="text-muted text-center py-4">No class assignments for this subject</p>'}
        `;
        
        document.getElementById('subjectDetailsView').innerHTML = detailsHtml;
    }).catch(error => {
        console.error('Error loading subject details:', error);
        document.getElementById('subjectDetailsView').innerHTML = '<p class="text-danger">Error loading subject details</p>';
    });
}
