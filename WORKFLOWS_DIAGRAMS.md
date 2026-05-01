# RollCall System - Visual Workflows & Diagrams

## 1. SUPER ADMIN ACCESS FLOW

```
┌─────────────────────────────────────────────────────────────────┐
│                    SUPER ADMIN LOGIN FLOW                       │
└─────────────────────────────────────────────────────────────────┘

    ┌──────────────┐
    │  auth.php    │
    │  Login Form  │
    └──────┬───────┘
           │
           │ Email: superadmin@rollcall.com
           │ Password: SuperAdmin@2024
           │
           ▼
    ┌──────────────────────────┐
    │  api/login.php           │
    │  Validate Credentials    │
    └──────┬───────────────────┘
           │
           │ Query: SELECT * FROM users WHERE email = ?
           │
           ▼
    ┌──────────────────────────┐
    │  Database Check          │
    │  role = 'super_admin'    │
    └──────┬───────────────────┘
           │
           │ Success
           │
           ▼
    ┌──────────────────────────┐
    │  Return User Object      │
    │  {                       │
    │    id: 1,                │
    │    role: 'super_admin',  │
    │    ...                   │
    │  }                       │
    └──────┬───────────────────┘
           │
           │ localStorage.setItem('user', JSON.stringify(user))
           │
           ▼
    ┌──────────────────────────┐
    │  dashboard.php           │
    │  Check User Role         │
    └──────┬───────────────────┘
           │
           │ if (user.role === 'super_admin')
           │
           ▼
    ┌──────────────────────────────────┐
    │  super_admin_dashboard.php       │
    │  ✓ View All Schools              │
    │  ✓ View All Admins               │
    │  ✓ Create Schools                │
    │  ✓ Create Admins                 │
    │  ✓ System Statistics             │
    └──────────────────────────────────┘
```

---

## 2. SCHOOL DIFFERENTIATION ARCHITECTURE

```
┌─────────────────────────────────────────────────────────────────┐
│              MULTI-TENANT SCHOOL SYSTEM                         │
└─────────────────────────────────────────────────────────────────┘

                    ┌─────────────────┐
                    │  Super Admin    │
                    │  Dashboard      │
                    └────────┬────────┘
                             │
                ┌────────────┼────────────┐
                │            │            │
                ▼            ▼            ▼
        ┌──────────────┐ ┌──────────────┐ ┌──────────────┐
        │   School 1   │ │   School 2   │ │   School 3   │
        │ Lycée Leclerc│ │ Lycée Douala │ │ Lycée Yaoundé│
        │ (Centre)     │ │ (Littoral)   │ │ (Centre)     │
        └──────┬───────┘ └──────┬───────┘ └──────┬───────┘
               │                │                │
        ┌──────┴────────┐ ┌─────┴──────┐ ┌──────┴────────┐
        │               │ │            │ │               │
        ▼               ▼ ▼            ▼ ▼               ▼
    ┌────────┐     ┌────────┐     ┌────────┐     ┌────────┐
    │ Admin1 │     │ Admin2 │     │ Admin3 │     │ Admin4 │
    │ School1│     │ School1│     │ School2│     │ School3│
    └────┬───┘     └────┬───┘     └────┬───┘     └────┬───┘
         │              │              │              │
         │ Can only     │ Can only     │ Can only     │ Can only
         │ see School1  │ see School1  │ see School2  │ see School3
         │ data         │ data         │ data         │ data
         │              │              │              │
         ▼              ▼              ▼              ▼
    ┌─────────────────────────────────────────────────────┐
    │  Database (school_id foreign key everywhere)        │
    │                                                     │
    │  users (school_id)                                  │
    │  classes (school_id)                                │
    │  students (school_id)                               │
    │  attendance (school_id)                             │
    │  teachers (school_id)                               │
    │  subjects (school_id)                               │
    └─────────────────────────────────────────────────────┘
```

**Data Isolation Example:**

```
School 1 (ID: 1) - Lycée Général Leclerc
├── Admin: Jean Dupont
├── Classes: 6A, 6B, 5A, 5B, 4A, 4B, 3A, 3B
├── Students: 450
├── Teachers: 25
└── Attendance Records: Only for School 1 students

School 2 (ID: 2) - Lycée Bilingue de Douala
├── Admin: Marie Nkomo
├── Classes: 6A, 6B, 5A, 5B, 4A, 4B, 3A, 3B
├── Students: 380
├── Teachers: 20
└── Attendance Records: Only for School 2 students

Query Example:
SELECT * FROM students WHERE school_id = 1
→ Returns only School 1 students (450)

SELECT * FROM students WHERE school_id = 2
→ Returns only School 2 students (380)

Admin from School 1 cannot see School 2 data
because queries filter by school_id
```

---

## 3. SUPERVISOR ATTENDANCE WORKFLOW

```
┌─────────────────────────────────────────────────────────────────┐
│           SUPERVISOR ATTENDANCE TAKING PROCESS                  │
└─────────────────────────────────────────────────────────────────┘

STEP 1: LOGIN
    ┌──────────────────────┐
    │ Supervisor Login     │
    │ Email & Password     │
    └──────┬───────────────┘
           │
           ▼
    ┌──────────────────────┐
    │ Verify role =        │
    │ 'supervisor'         │
    └──────┬───────────────┘
           │
           ▼
    ┌──────────────────────┐
    │ supervisor_dashboard │
    │ .php                 │
    └──────────────────────┘

STEP 2: SELECT CLASS
    ┌──────────────────────────────────┐
    │ My Assigned Classes              │
    │ ┌──────────────────────────────┐ │
    │ │ Class 6A (English)           │ │
    │ │ 45 Students                  │ │
    │ │ [Take Attendance] ◄──────┐   │ │
    │ └──────────────────────────────┘ │
    │ ┌──────────────────────────────┐ │
    │ │ Class 6B (Mathematics)       │ │
    │ │ 42 Students                  │ │
    │ │ [Take Attendance]            │ │
    │ └──────────────────────────────┘ │
    └──────────────────────────────────┘
           │
           │ Click "Take Attendance"
           │
           ▼
    ┌──────────────────────────────────┐
    │ api/supervisor.php               │
    │ action=start_session             │
    │ class_id=1                       │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ Create attendance_sessions       │
    │ session_id: session_abc123xyz    │
    │ status: 'active'                 │
    └──────────────────────────────────┘

STEP 3: QR SCANNING INTERFACE
    ┌─────────────────────────────────────────┐
    │  TAKE ATTENDANCE - CLASS 6A             │
    │  Session: session_abc123xyz             │
    ├─────────────────────────────────────────┤
    │                                         │
    │  📷 [CAMERA FEED - LIVE]                │
    │                                         │
    │  Point camera at student ID card        │
    │  QR code will be scanned automatically  │
    │                                         │
    ├─────────────────────────────────────────┤
    │  PRESENT (12/45)                        │
    │  ✓ John Doe (001) - 14:32               │
    │  ✓ Jane Smith (002) - 14:33             │
    │  ✓ Peter Johnson (003) - 14:34          │
    │                                         │
    │  [End Session] [Download Report]        │
    └─────────────────────────────────────────┘

STEP 4: QR CODE SCANNING PROCESS
    ┌──────────────────────────────────┐
    │ 1. Camera captures QR code       │
    │    from student ID card          │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ 2. jsQR library decodes QR       │
    │    Extracts: student_id, name    │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ 3. Send to API:                  │
    │    api/supervisor.php            │
    │    action=record_attendance      │
    │    session_id=session_abc123xyz  │
    │    qr_code=<decoded_data>        │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ 4. API validates:                │
    │    - Student exists in class     │
    │    - Session is active           │
    │    - Not already marked present  │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ 5. Record in database:           │
    │    INSERT INTO attendance        │
    │    (student_id, class_id,        │
    │     supervisor_id, status)       │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ 6. Return success response       │
    │    {                             │
    │      success: true,              │
    │      student: {                  │
    │        name: "John Doe",         │
    │        matric: "001"             │
    │      }                           │
    │    }                             │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ 7. Update UI:                    │
    │    - Add to "Present" list       │
    │    - Update counter (12/45)      │
    │    - Play success sound          │
    │    - Ready for next scan         │
    └──────────────────────────────────┘

STEP 5: END SESSION & GENERATE REPORT
    ┌──────────────────────────────────┐
    │ Supervisor clicks "End Session"  │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ api/supervisor.php               │
    │ action=end_session               │
    │ session_id=session_abc123xyz     │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ UPDATE attendance_sessions       │
    │ status = 'completed'             │
    │ end_time = NOW()                 │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ Generate Attendance Summary:     │
    │ - Total: 45                      │
    │ - Present: 12                    │
    │ - Absent: 33                     │
    │ - Rate: 26.7%                    │
    └──────┬───────────────────────────┘
           │
           ▼
    ┌──────────────────────────────────┐
    │ Generate PDF Report              │
    │ File: 6a_attendance_2024-01-15   │
    │ [Download] [Print]               │
    └──────────────────────────────────┘
```

---

## 4. ADMIN DASHBOARD CONTENT STRUCTURE

```
┌─────────────────────────────────────────────────────────────────┐
│                    ADMIN DASHBOARD LAYOUT                       │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────────┐
│ NAVBAR: RollCall | Language Selector | User Profile | Logout   │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│ SIDEBAR                          │ MAIN CONTENT AREA           │
│ ─────────────────────────────    │ ─────────────────────────   │
│ ▶ Dashboard                      │ Dashboard                   │
│ ▶ School Years                   │ ┌─────────────────────────┐ │
│ ▶ Classes                        │ │ STATISTICS CARDS        │ │
│ ▶ Subjects                       │ ├─────────────────────────┤ │
│ ▶ Students                       │ │ [450]    [8]    [25]    │ │
│ ▶ Teachers                       │ │ Students Classes Teachers│ │
│ ▶ Reports                        │ │                         │ │
│ ▶ Settings                       │ │ [380]                   │ │
│                                  │ │ Present Today           │ │
│                                  │ └─────────────────────────┘ │
│                                  │                             │
│                                  │ ┌──────────────┬──────────┐ │
│                                  │ │ School Year  │ Quick    │ │
│                                  │ │ 2024/2025    │ Actions  │ │
│                                  │ │ Jan - Dec    │ [+Stud]  │ │
│                                  │ │              │ [+Teach] │ │
│                                  │ │              │ [Report] │ │
│                                  │ └──────────────┴──────────┘ │
│                                  │                             │
└─────────────────────────────────────────────────────────────────┘

SCHOOL YEARS PAGE:
┌─────────────────────────────────────────────────────────────────┐
│ School Years                                    [+ Add Year]     │
├─────────────────────────────────────────────────────────────────┤
│ Year    │ Start Date │ End Date   │ Status │ Actions            │
│ ─────────────────────────────────────────────────────────────── │
│ 2024/25 │ Jan 2024   │ Dec 2024   │ Active │ [Edit] [Delete]   │
│ 2023/24 │ Jan 2023   │ Dec 2023   │ Closed │ [Edit] [Delete]   │
└─────────────────────────────────────────────────────────────────┘

CLASSES PAGE:
┌─────────────────────────────────────────────────────────────────┐
│ Classes                                       [+ Add Class]      │
├─────────────────────────────────────────────────────────────────┤
│ ┌──────────────┐  ┌──────────────┐  ┌──────────────┐           │
│ │ Class 6A     │  │ Class 6B     │  │ Class 5A     │           │
│ │ 45 Students  │  │ 42 Students  │  │ 48 Students  │           │
│ │ 2 Teachers   │  │ 2 Teachers   │  │ 2 Teachers   │           │
│ │ [Edit]       │  │ [Edit]       │  │ [Edit]       │           │
│ └──────────────┘  └──────────────┘  └──────────────┘           │
└─────────────────────────────────────────────────────────────────┘

STUDENTS PAGE:
┌─────────────────────────────────────────────────────────────────┐
│ Students                                  [+ Register Student]   │
├─────────────────────────────────────────────────────────────────┤
│ Search: [_____________________]                                 │
│                                                                 │
│ Name          │ Matric │ Class │ QR Code │ Actions             │
│ ──────────────────────────────────────────────────────────────  │
│ John Doe      │ 001    │ 6A    │ [View]  │ [Edit] [Delete]    │
│ Jane Smith    │ 002    │ 6A    │ [View]  │ [Edit] [Delete]    │
│ Peter Johnson │ 003    │ 6B    │ [View]  │ [Edit] [Delete]    │
└─────────────────────────────────────────────────────────────────┘

TEACHERS PAGE:
┌─────────────────────────────────────────────────────────────────┐
│ Teachers                                  [+ Register Teacher]   │
├─────────────────────────────────────────────────────────────────┤
│ Name        │ Email              │ Subjects      │ Actions      │
│ ────────────────────────────────────────────────────────────── │
│ Mr. Dupont  │ dupont@school.cm   │ English       │ [Edit]      │
│ Mrs. Nkomo  │ nkomo@school.cm    │ Math, French  │ [Edit]      │
│ Mr. Kamga   │ kamga@school.cm    │ Science       │ [Edit]      │
└─────────────────────────────────────────────────────────────────┘

REPORTS PAGE:
┌─────────────────────────────────────────────────────────────────┐
│ Attendance Reports                                              │
├─────────────────────────────────────────────────────────────────┤
│ Class: [6A ▼]  From: [2024-01-01]  To: [2024-01-31]           │
│                                      [Download PDF]            │
│                                                                 │
│ Student Name  │ Present │ Absent │ Rate   │ Actions            │
│ ──────────────────────────────────────────────────────────────  │
│ John Doe      │ 20      │ 2      │ 90.9%  │ [View Details]    │
│ Jane Smith    │ 19      │ 3      │ 86.4%  │ [View Details]    │
│ Peter Johnson │ 18      │ 4      │ 81.8%  │ [View Details]    │
└─────────────────────────────────────────────────────────────────┘

SETTINGS PAGE:
┌─────────────────────────────────────────────────────────────────┐
│ Settings                                                        │
├─────────────────────────────────────────────────────────────────┤
│ ┌──────────────────────────┐  ┌──────────────────────────┐     │
│ │ School Information       │  │ Your Profile             │     │
│ │ ──────────────────────── │  │ ──────────────────────── │     │
│ │ School: Lycée Leclerc    │  │ Name: Jean Dupont        │     │
│ │ Code: LGL-001            │  │ Email: admin@school.cm   │     │
│ │ Region: Centre           │  │ [Change Password]        │     │
│ └──────────────────────────┘  └──────────────────────────┘     │
└─────────────────────────────────────────────────────────────────┘
```

---

## 5. ROLE-BASED ACCESS CONTROL

```
┌─────────────────────────────────────────────────────────────────┐
│                    ROLE HIERARCHY & ACCESS                      │
└─────────────────────────────────────────────────────────────────┘

SUPER ADMIN
├── Dashboard: super_admin_dashboard.php
├── Permissions:
│   ├── View all schools
│   ├── Create/edit/delete schools
│   ├── Create/edit/delete school admins
│   ├── View system statistics
│   └── Access admin passwords
└── Data Access: ALL schools

ADMIN (School Administrator)
├── Dashboard: dashboard.php
├── Permissions:
│   ├── Manage own school only
│   ├── Create/edit classes
│   ├── Register students
│   ├── Register teachers
│   ├── Assign supervisors
│   ├── View attendance reports
│   └── Cannot access other schools
└── Data Access: Own school only

SUPERVISOR (Teacher/Staff)
├── Dashboard: supervisor_dashboard.php
├── Permissions:
│   ├── View assigned classes
│   ├── Take attendance (QR scanning)
│   ├── View attendance summary
│   ├── Generate reports
│   └── Cannot modify data
└── Data Access: Assigned classes only

TEACHER
├── Dashboard: dashboard.php (limited)
├── Permissions:
│   ├── View own profile
│   ├── View assigned classes
│   └── Cannot take attendance
└── Data Access: Own profile only
```

---

## 6. CAMEROON EDUCATION SYSTEM STRUCTURE

```
┌─────────────────────────────────────────────────────────────────┐
│           CAMEROON SECONDARY EDUCATION LEVELS                   │
└─────────────────────────────────────────────────────────────────┘

LOWER SECONDARY (4 years)
├── 6ème (Form 1) - First year
├── 5ème (Form 2)
├── 4ème (Form 3)
└── 3ème (Form 4) - Final year

UPPER SECONDARY (3 years)
├── 2nde (Form 5) - First year
├── 1ère (Form 6)
└── Terminale (Form 7) - Final year

REGIONS IN CAMEROON
├── Adamaoua
├── Centre
├── East
├── Far North
├── Littoral
├── North
├── North West
├── South
├── South West
└── West

EXAMPLE SCHOOL STRUCTURE:
Lycée Général Leclerc (Centre Region)
├── 6ème: 6A (45), 6B (42)
├── 5ème: 5A (48), 5B (46)
├── 4ème: 4A (44), 4B (43)
├── 3ème: 3A (47), 3B (45)
├── 2nde: 2A (50), 2B (48)
├── 1ère: 1A (46), 1B (44)
└── Terminale: TA (42), TB (40)

Total: 450 students across 14 classes
```

---

This comprehensive documentation covers:
✓ Super Admin access and routing
✓ Multi-tenant school differentiation
✓ Complete supervisor attendance workflow
✓ Professional admin dashboard structure
✓ Role-based access control
✓ Cameroon education system integration
