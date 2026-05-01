# Session-Based Attendance System Implementation

## Overview
Replaced the period-based system with a session-based attendance system designed for the Cameroon education context. Supervisors now scan students during Morning/Evening sessions instead of class-specific periods.

## Key Changes

### 1. Database Schema Updates

**Removed:**
- `periods` table (class-specific teaching periods)
- `submitted_reports` table (old report structure)

**Added:**
- `sessions` table - School-wide morning/evening sessions
- `attendance_reports` table - Generated reports with security details

**Updated:**
- `attendance` table - Now includes `session_id`, `class_id`, `school_id`, and `status` field

### 2. New Tables

#### sessions
```sql
CREATE TABLE sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,           -- "Morning Session", "Evening Session"
    start_time TIME NOT NULL,              -- 7:00 AM
    end_time TIME NOT NULL,                -- 12:00 PM
    date DATE NOT NULL,
    status ENUM('scheduled', 'active', 'completed'),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id)
);
```

#### attendance (Updated)
```sql
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,               -- Links to session
    class_id INT NOT NULL,                 -- Links to class
    student_id INT NOT NULL,               -- Links to student
    school_id INT NOT NULL,                -- School isolation
    status ENUM('present', 'absent', 'not_scanned'),
    scanned_by INT,                        -- Supervisor who scanned
    scan_time TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_session_student_class (session_id, student_id, class_id),
    FOREIGN KEY (session_id) REFERENCES sessions(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (school_id) REFERENCES schools(id),
    FOREIGN KEY (scanned_by) REFERENCES users(id)
);
```

#### attendance_reports (New)
```sql
CREATE TABLE attendance_reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id VARCHAR(50) UNIQUE NOT NULL,  -- Unique report identifier
    school_id INT NOT NULL,
    class_id INT NOT NULL,
    session_id INT NOT NULL,
    supervisor_id INT NOT NULL,             -- Who generated the report
    pdf_path VARCHAR(255),                  -- Path to PDF file
    total_students INT DEFAULT 0,
    present_count INT DEFAULT 0,
    absent_count INT DEFAULT 0,
    attendance_percentage DECIMAL(5,2),
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id),
    FOREIGN KEY (class_id) REFERENCES classes(id),
    FOREIGN KEY (session_id) REFERENCES sessions(id),
    FOREIGN KEY (supervisor_id) REFERENCES users(id)
);
```

## New APIs

### 1. Sessions API (`api/sessions.php`)

**GET /api/sessions.php?action=list&date=YYYY-MM-DD**
- Lists all sessions for a specific date
- Returns: `[{id, name, start_time, end_time, date, status}, ...]`

**GET /api/sessions.php?action=get&session_id=X**
- Gets a specific session
- Returns: `{id, name, start_time, end_time, date, status}`

**POST /api/sessions.php**
- `action=create` - Create new session
  - Parameters: `name`, `start_time`, `end_time`, `date`
  - Returns: `{success, message, session_id}`

- `action=activate` - Activate session for scanning
  - Parameters: `session_id`
  - Returns: `{success, message}`

- `action=complete` - Mark session as completed
  - Parameters: `session_id`
  - Returns: `{success, message}`

- `action=delete` - Delete session (only if no attendance records)
  - Parameters: `session_id`
  - Returns: `{success, message}`

### 2. Supervisor Attendance API (`api/supervisor_attendance.php`)

**GET /api/supervisor_attendance.php?action=assigned_classes**
- Lists classes assigned to the supervisor
- Returns: `[{id, name, level, section_name, total_students}, ...]`

**GET /api/supervisor_attendance.php?action=class_students&class_id=X&session_id=Y**
- Lists all students in a class with their attendance status for a session
- Returns: `[{id, first_name, last_name, registration_number, photo_path, status, scan_time}, ...]`

**GET /api/supervisor_attendance.php?action=attendance_summary&class_id=X&session_id=Y**
- Gets attendance summary for a class in a session
- Returns: `{total_students, present_count, absent_count, not_scanned_count, attendance_percentage}`

**POST /api/supervisor_attendance.php**
- `action=scan_qr` - Record attendance via QR scan
  - Parameters: `qr_data` (JSON), `session_id`, `class_id`
  - Returns: `{success, message}`

- `action=mark_absent` - Manually mark student as absent
  - Parameters: `student_id`, `session_id`, `class_id`
  - Returns: `{success, message}`

### 3. Report Generation API (`api/generate_attendance_report.php`)

**POST /api/generate_attendance_report.php**
- `action=generate` - Generate PDF report
  - Parameters: `session_id`, `class_id`
  - Returns: `{success, message, report_id, pdf_path, filename}`

**Report Contents:**
- School header with logo, name, motto, address, phone, email, region
- Report title with class name and session details
- Attendance summary table (total, present, absent, percentage)
- Student list with registration number and status
- Footer with security information:
  - Generated by: Supervisor name and email
  - Report ID: Unique identifier
  - Generated timestamp
  - School ID

### 4. Admin Reports API (`api/admin_reports.php`)

**GET /api/admin_reports.php?action=list**
- Lists all generated reports for the school
- Optional filters: `class_id`, `session_id`, `date`
- Returns: `[{report_id, class_name, session_name, session_date, supervisor_name, total_students, present_count, absent_count, attendance_percentage, generated_at}, ...]`

**GET /api/admin_reports.php?action=get&report_id=X**
- Gets a specific report details
- Returns: `{report_id, class_name, session_name, session_date, supervisor_name, supervisor_email, total_students, present_count, absent_count, attendance_percentage, generated_at, pdf_path}`

**GET /api/admin_reports.php?action=statistics&date=YYYY-MM-DD**
- Gets attendance statistics for a specific date
- Returns: `{total_reports, total_students, total_present, total_absent, average_attendance}`

**DELETE /api/admin_reports.php?report_id=X**
- Deletes a report and its PDF file
- Returns: `{success, message}`

## Supervisor Workflow

1. **Login** - Supervisor logs in with their credentials
2. **Select Class** - Choose from their assigned classes
3. **Select Session** - Choose Morning or Evening session
4. **View Student List** - See all students with current attendance status
5. **Scan QR Codes** - Scan student ID cards to mark present
6. **Mark Absent** - Manually mark students not present
7. **View Summary** - See attendance statistics in real-time
8. **Generate Report** - Create PDF report with all details
9. **Submit Report** - Report is saved and available to admin

## Admin Workflow

1. **View Sessions** - See all sessions for the school
2. **Create Sessions** - Set up Morning/Evening sessions
3. **Activate Session** - Enable scanning for a session
4. **View Reports** - See all generated attendance reports
5. **Filter Reports** - Filter by class, session, or date
6. **View Statistics** - See daily attendance trends
7. **Download Reports** - Access PDF files
8. **Delete Reports** - Remove old reports if needed

## Report Security Features

- **Unique Report ID** - Format: `RPT-{school_id}-{timestamp}-{random}`
- **Generated By** - Supervisor name, email, and ID
- **Timestamp** - Exact date and time of generation
- **School ID** - For verification and audit trail
- **PDF Signature** - Report includes all security details
- **School Isolation** - Reports only accessible to their school's admin

## Data Isolation

- Sessions are school-specific
- Attendance records include school_id
- Reports are school-specific
- Supervisors can only see their assigned classes
- Admins can only see their school's data

## File Structure

```
api/
├── sessions.php                    # Session management
├── supervisor_attendance.php       # Supervisor scanning interface
├── generate_attendance_report.php  # PDF report generation
└── admin_reports.php              # Admin report viewing

uploads/
└── attendance_reports/            # Generated PDF reports
```

## Migration Notes

If migrating from the old period-based system:

1. Backup existing data
2. Run new schema (creates sessions and attendance_reports tables)
3. Create sessions for each school (Morning/Evening)
4. Migrate old attendance data if needed
5. Delete old periods table after verification

## Testing Checklist

- [ ] Create sessions for a school
- [ ] Activate session
- [ ] Supervisor scans QR codes
- [ ] Attendance recorded correctly
- [ ] Supervisor marks students absent
- [ ] Generate report with all school details
- [ ] Report includes supervisor information
- [ ] Report ID is unique
- [ ] Admin can view all reports
- [ ] Admin can filter reports by class/session/date
- [ ] Admin can view statistics
- [ ] Report PDF displays correctly
- [ ] School logo appears in report
- [ ] School motto appears in report
- [ ] Security information is complete

## Future Enhancements

- Email reports to admin
- SMS notifications for low attendance
- Attendance trends analysis
- Export reports to Excel
- Bulk attendance import
- Attendance policies enforcement
