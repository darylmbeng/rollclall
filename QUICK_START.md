# Quick Start Guide

## Complete Setup Workflow

### 1. Database Setup (First Time Only)
```
URL: http://localhost/QRCODE_SYS/setup.php
Action: Creates all database tables
```

### 2. Create Admin Account
```
URL: http://localhost/QRCODE_SYS/register.php
Action: Register your admin account
```

### 3. Login
```
URL: http://localhost/QRCODE_SYS/login.php
Action: Login with your credentials
```

### 4. Initialize Sections
```
URL: http://localhost/QRCODE_SYS/init_sections.php
Action: Create sections based on education type
- Anglophone: English Section
- Francophone: French Section
- Bilingual: English + French Sections
```

### 5. Create Academic Year
```
Dashboard → Academic Management → Academic Years
Click: Add School Year
Enter: Year (e.g., 2024-2025), Start Date, End Date
```

### 6. Create Classes
```
Dashboard → Academic Management → Classes
Click: Add Class
Select: Section, Enter Class Name, Level, School Year
```

### 7. Add Subjects
```
Dashboard → Academic Management → Subjects
Click: Add Subject to Class
Select: Class, Subject Name, Teacher
```

### 8. Register Students
```
Dashboard → Student Management → Students
Click: Add Student
Enter: First Name, Last Name, Select Class, Upload Photo
```

### 9. Print Student ID Cards
```
Dashboard → Student Management → Student ID Cards
Click: Print Card (for each student)
Action: Print with QR code
```

### 10. Start Taking Attendance
```
Teacher Dashboard → Start Period
Select: Class, Subject, Time
Scan: Student QR codes
Generate: Attendance Report
```

## Menu Structure

### Admin Dashboard
```
├── Dashboard
├── Academic Management
│   ├── Academic Years
│   ├── Sections
│   ├── Classes
│   └── Subjects
├── Student Management
│   ├── Students
│   └── Student ID Cards
├── Attendance
│   └── Attendance Reports
├── Staff Management
│   ├── Supervisors
│   └── Teachers
└── Settings
    └── School Profile
```

### Teacher Dashboard
```
├── Dashboard
├── My Periods
└── Settings
```

## Key Features

### Sections
- Organize classes by section (English/French)
- Auto-created based on school education type
- Manage from: Academic Management → Sections

### Classes
- Create within sections
- Link to academic years
- Assign teachers
- Manage from: Academic Management → Classes

### Subjects
- Assign to classes
- Link to teachers
- Manage from: Academic Management → Subjects

### Students
- Register with photos
- Auto-generate QR codes
- Group by section
- Manage from: Student Management → Students

### Attendance
- Scan QR codes
- Real-time tracking
- Generate PDF reports
- View from: Attendance → Attendance Reports

## Important Notes

1. **Sections Must Be Created First**
   - Run init_sections.php after login
   - Select correct education type

2. **Classes Need Sections**
   - All classes must be assigned to a section
   - Classes are grouped by section in the UI

3. **Students Need Classes**
   - Students must be assigned to a class
   - Classes must be linked to sections

4. **QR Codes Auto-Generate**
   - Generated when student is registered
   - Contains student ID and name
   - Used for attendance scanning

5. **Teachers Can Only See Their Classes**
   - Teachers see only classes they teach
   - Can start periods and take attendance
   - Can generate and submit reports

## Troubleshooting

| Issue | Solution |
|-------|----------|
| "Section not found" | Run init_sections.php |
| Classes not loading | Check sections exist |
| Students not showing | Verify class assignments |
| QR code not scanning | Check student has class |
| Can't create class | Create section first |

## Support

For detailed information, see:
- README.md - Full documentation
- SETUP_GUIDE.md - Detailed setup instructions
- Database schema - database/schema.php
