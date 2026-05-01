# SYSTEM ARCHITECTURE - TEACHER-BASED ATTENDANCE

## 📊 DATABASE STRUCTURE

```
┌─────────────────┐
│     schools     │
└────────┬────────┘
         │
    ┌────┴────┬──────────┬──────────┐
    │         │          │          │
┌───▼────┐ ┌─▼──────┐ ┌─▼──────┐ ┌─▼────────┐
│sections│ │  users │ │classes │ │school_   │
│        │ │(teacher)│ │        │ │years     │
└────────┘ └───┬────┘ └───┬────┘ └──────────┘
               │          │
          ┌────┴────┐     │
          │         │     │
      ┌───▼────┐ ┌──▼─────▼──┐
      │subjects│ │  students │
      └───┬────┘ └─────┬─────┘
          │            │
      ┌───▼────────────▼───┐
      │   class_subjects   │
      └────────────────────┘
               │
          ┌────▼────┐
          │ periods │ ← Teacher starts period
          └────┬────┘
               │
          ┌────▼────────┐
          │ attendance  │ ← QR codes mark present
          └─────────────┘
```

---

## 🔄 WORKFLOW DIAGRAM

```
┌──────────────────────────────────────────────────────────────┐
│                      TEACHER WORKFLOW                         │
└──────────────────────────────────────────────────────────────┘

1. LOGIN
   ┌─────────┐
   │ auth.php│
   └────┬────┘
        │ (teacher credentials)
        ▼
   ┌─────────────────────┐
   │ api/login.php       │
   │ - Verify password   │
   │ - Create session    │
   │ - Set role=teacher  │
   └────┬────────────────┘
        │
        ▼
   ┌─────────────────────┐
   │teacher_dashboard.php│
   └─────────────────────┘

2. START PERIOD
   ┌─────────────────────┐
   │ Select Class        │
   │ Select Subject      │
   └────┬────────────────┘
        │
        ▼
   ┌─────────────────────┐
   │ api/periods.php     │
   │ POST {action:start} │
   └────┬────────────────┘
        │
        ├─► Create period record
        │   (teacher_id, class_id, subject_id)
        │
        └─► Create attendance records
            (period_id, student_id, status='absent')

3. SCAN QR CODES
   ┌─────────────────────┐
   │ Camera starts       │
   │ jsQR library        │
   └────┬────────────────┘
        │ (QR code detected)
        ▼
   ┌─────────────────────┐
   │ api/process_qr.php  │
   │ POST {qr_data}      │
   └────┬────────────────┘
        │
        ├─► Find student by qr_code_data
        │
        └─► UPDATE attendance
            SET status='present', scan_time=NOW()
            WHERE period_id=X AND student_id=Y

4. REAL-TIME UPDATE
   ┌─────────────────────┐
   │ Attendance List     │
   │ ✅ John Doe         │
   │ ❌ Jane Smith       │
   │ ✅ Bob Johnson      │
   └─────────────────────┘

5. GENERATE PDF
   ┌─────────────────────────────┐
   │ api/generate_attendance_    │
   │ pdf.php                     │
   └────┬────────────────────────┘
        │
        ├─► Get period details
        ├─► Get attendance records
        ├─► Create PDF with TCPDF
        └─► Save: {class}_{subject}_attendance.pdf

6. SEND TO ADMIN
   ┌─────────────────────┐
   │ api/send_           │
   │ attendance.php      │
   └────┬────────────────┘
        │
        └─► Create notification for admin
            (title, message, user_id=admin_id)

7. END PERIOD
   ┌─────────────────────┐
   │ api/periods.php     │
   │ POST {action:end}   │
   └────┬────────────────┘
        │
        └─► UPDATE periods
            SET status='completed', end_time=NOW()
            WHERE id=X
```

---

## 🎯 DATA FLOW

```
TEACHER LOGIN
     │
     ▼
START PERIOD ──────► periods table (status='active')
     │                    │
     │                    ▼
     │              attendance table (all students='absent')
     │
     ▼
SCAN QR CODE ──────► process_qr.php
     │                    │
     │                    ▼
     │              Find student by qr_code_data
     │                    │
     │                    ▼
     │              UPDATE attendance (status='present')
     │
     ▼
REAL-TIME UI ◄────── JavaScript updates display
     │                    ✅ Present
     │                    ❌ Absent
     ▼
GENERATE PDF ──────► TCPDF creates report
     │                    │
     │                    ▼
     │              uploads/reports/{class}_{subject}_attendance.pdf
     │
     ▼
SEND TO ADMIN ─────► notifications table
     │                    │
     │                    ▼
     │              Admin sees notification
     │
     ▼
END PERIOD ────────► periods table (status='completed')
```

---

## 🔐 SECURITY LAYERS

```
┌─────────────────────────────────────────┐
│ 1. SESSION VALIDATION                   │
│    - Check $_SESSION['user_id']         │
│    - Check $_SESSION['role']=='teacher' │
└─────────────────────────────────────────┘
                  │
                  ▼
┌─────────────────────────────────────────┐
│ 2. PREPARED STATEMENTS                  │
│    - All SQL uses bind_param()          │
│    - Prevents SQL injection             │
└─────────────────────────────────────────┘
                  │
                  ▼
┌─────────────────────────────────────────┐
│ 3. PERIOD VALIDATION                    │
│    - Only active periods can scan       │
│    - Teacher owns the period            │
└─────────────────────────────────────────┘
                  │
                  ▼
┌─────────────────────────────────────────┐
│ 4. UNIQUE CONSTRAINTS                   │
│    - One attendance per student/period  │
│    - Prevents duplicate scans           │
└─────────────────────────────────────────┘
```

---

## 📱 FRONTEND COMPONENTS

```
teacher_dashboard.php
├── Navigation Sidebar
│   ├── My Periods
│   ├── Start Period
│   └── Reports
│
├── My Periods Section
│   └── List of periods (active/completed)
│
├── Start Period Section
│   ├── Class Dropdown
│   ├── Subject Dropdown
│   └── Start Button
│
├── Active Period Section
│   ├── Period Details
│   ├── QR Scanner (video element)
│   ├── Camera Selector
│   ├── Attendance List (real-time)
│   ├── Generate PDF Button
│   ├── Send to Admin Button
│   └── End Period Button
│
└── Reports Section
    └── List of completed periods with PDF links
```

---

## 🔌 API ENDPOINTS

```
GET  /api/periods.php
     → List teacher's periods
     → Get period details (?id=X)

POST /api/periods.php
     → Start period {action:'start', class_id, subject_id}
     → End period {action:'end', period_id}

GET  /api/period_students.php?period_id=X
     → Get students with attendance status

POST /api/process_qr.php
     → Mark attendance {period_id, qr_data}

POST /api/generate_attendance_pdf.php
     → Create PDF report {period_id}

POST /api/send_attendance.php
     → Notify admin {period_id}

GET  /api/teacher_reports.php
     → List completed periods with PDFs
```

---

## 📦 FILE STRUCTURE

```
QRCODE_SYS/
├── RESTORE_SYSTEM.php          ← RUN THIS FIRST!
├── teacher_dashboard.php       ← Teacher interface
├── auth.php                    ← Login page
│
├── api/
│   ├── login.php              ← Authentication
│   ├── periods.php            ← Period management
│   ├── period_students.php    ← Student list
│   ├── process_qr.php         ← QR scanning
│   ├── generate_attendance_pdf.php ← PDF creation
│   ├── send_attendance.php    ← Admin notification
│   └── teacher_reports.php    ← Report listing
│
├── public/
│   ├── css/
│   │   └── teacher-dashboard.css
│   └── js/
│       └── teacher-dashboard.js
│
└── uploads/
    └── reports/               ← PDF storage
        └── {class}_{subject}_attendance.pdf
```

---

**SYSTEM ARCHITECTURE COMPLETE! ✓**
