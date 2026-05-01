# Academic Management System - Implementation Guide

## Current Status

### ✅ Completed
1. **Menu Structure** - Updated dashboard.php with professional hierarchical menu
2. **API Endpoint** - Created academic_management.php with hierarchical data queries
3. **Database Structure** - Sections table exists, classes linked to sections

### 🔨 To Implement

## 1. Academic Years Management
**Function**: `showAcademicYears()`
- Display all academic years
- Mark active year prominently
- Add/Edit/Delete/Activate year
- Show year statistics (classes, students)

## 2. Sections Management  
**Function**: `showSections()`
- Display sections (English Section, French Section)
- Show section statistics
- Auto-created based on school type
- Cannot delete if classes exist

## 3. Class Management (CRITICAL)
**Function**: `showAcademicClasses()`

**Layout**:
```
┌─────────────────────────────────────┐
│ Class Management                     │
│ [Academic Year Dropdown] [+ Add]     │
├─────────────────────────────────────┤
│ [English Section] [French Section]   │ ← Tabs
├─────────────────────────────────────┤
│ English Section Classes:             │
│ ┌──────────────────────────────┐   │
│ │ Form 1    [50 students] [→]  │   │
│ │ Form 2    [48 students] [→]  │   │
│ │ Form 3    [52 students] [→]  │   │
│ └──────────────────────────────┘   │
└─────────────────────────────────────┘
```

**Features**:
- Tab navigation between sections
- Click class → View students/subjects
- Add class to specific section
- Edit/Delete class

## 4. Subject Management
**Function**: `showAcademicSubjects()`

**Layout**:
```
┌─────────────────────────────────────┐
│ Subject Management                   │
│ [Section ▼] [Class ▼] [+ Add]       │
├─────────────────────────────────────┤
│ English Section → Form 1             │
├─────────────────────────────────────┤
│ Subject          Teacher      Actions│
│ Mathematics      John Doe     [Edit] │
│ English Lang     Jane Smith   [Edit] │
│ Biology          Bob Wilson   [Edit] │
└─────────────────────────────────────┘
```

**Features**:
- Dropdown filters: Section → Class
- Table view of subjects
- Assign teacher to subject
- Add/Edit/Delete subjects

## 5. Student Management (CRITICAL)
**Function**: `showAcademicStudents()`

**Layout**:
```
┌─────────────────────────────────────────────┐
│ Student Management                           │
│ [Section ▼] [Class ▼] [Year ▼] [+ Add]     │
├─────────────────────────────────────────────┤
│ Showing: English Section → Form 3 (52)      │
├─────────────────────────────────────────────┤
│ Photo  Name           Reg#      Actions      │
│ [img]  John Doe       STU001    [QR][Print] │
│ [img]  Jane Smith     STU002    [QR][Print] │
│ [img]  Bob Wilson     STU003    [QR][Print] │
└─────────────────────────────────────────────┘
```

**Features**:
- Filter by Section, Class, Year
- Professional table layout
- Quick actions (View QR, Print ID)
- Bulk operations

## 6. Student ID Cards
**Function**: `showStudentIDCards()`
- Filter by section/class
- Bulk print ID cards
- Preview before printing

## 7. Attendance Reports
**Function**: `showAttendanceReports()`
- Filter by section/class/date
- Export to PDF/Excel
- Visual statistics

## 8. School Profile
**Function**: `showSchoolProfile()`
- School information
- Logo upload
- Education type (Anglophone/Francophone/Bilingual)
- Contact details

## Implementation Priority

### Phase 1 (Essential)
1. ✅ Menu structure
2. ✅ API endpoints
3. 🔨 Academic Years page
4. 🔨 Class Management (with tabs)
5. 🔨 Student Management (with filters)

### Phase 2 (Important)
6. Subject Management
7. Student ID Cards
8. Attendance Reports

### Phase 3 (Enhancement)
9. School Profile
10. Advanced filtering
11. Bulk operations

## Design Principles

### Professional UI
- Clean white backgrounds
- Subtle borders (#e2e8f0)
- Primary color: #2563eb
- Consistent spacing
- No excessive icons

### Navigation Pattern
```
Section → Class → Students
Section → Class → Subjects
Section → Class → Attendance
```

### Data Hierarchy
```
School
  └─ Academic Year
      └─ Section (English/French)
          └─ Class (Form 1, 6ème, etc.)
              ├─ Subjects
              └─ Students
```

## Technical Requirements

### JavaScript Functions Needed
```javascript
// Academic Years
showAcademicYears()
createAcademicYear()
activateAcademicYear()

// Classes
showAcademicClasses()
loadClassesBySection(sectionId, yearId)
createClass(sectionId, yearId)
viewClassDetails(classId)

// Subjects
showAcademicSubjects()
loadSubjectsByClass(classId)
addSubjectToClass(classId)

// Students
showAcademicStudents()
filterStudents(sectionId, classId, yearId)
loadStudentTable(filters)
```

### API Endpoints Needed
```
GET  /api/academic_management.php?action=sections
GET  /api/academic_management.php?action=classes_by_section&section_id=1
GET  /api/academic_management.php?action=subjects_by_class&class_id=1
GET  /api/academic_management.php?action=students_filtered&section_id=1&class_id=1
POST /api/academic_management.php (action=create_class)
POST /api/academic_management.php (action=add_subject)
```

## Next Steps

1. Implement `showAcademicClasses()` with tab navigation
2. Implement `showAcademicStudents()` with filters
3. Test hierarchical navigation
4. Add remaining functions
5. Polish UI/UX

## Notes

- All queries must filter by school_id for multi-tenancy
- Use Bootstrap tabs for section navigation
- Use Bootstrap tables for data display
- Implement loading states
- Add error handling
- Ensure mobile responsiveness
