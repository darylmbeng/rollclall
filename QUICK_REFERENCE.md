# ROLLCALL - QUICK REFERENCE CARD

## 🚀 QUICK START

### First Time Setup
1. Run: `run_migration.bat`
2. Login: superadmin@rollcall.com / SuperAdmin@2024
3. Create your first school
4. Create school admin
5. Done!

---

## 👥 USER ROLES & CREDENTIALS

### Super Admin (Platform Owner)
- **Email**: superadmin@rollcall.com
- **Password**: SuperAdmin@2024
- **Access**: All schools, all data

### School Admin (Created by Super Admin)
- **Access**: One school only
- **Can**: Manage students, supervisors, classes, sections

### Supervisor (Created by School Admin)
- **Access**: Assigned classes only
- **Can**: Take attendance, generate reports

---

## 📋 COMMON TASKS

### Super Admin Tasks
```
✓ Create School
  → Schools Management → Create New School
  → Fill: Name, Motto, Education Type, Region
  
✓ Create School Admin
  → Administrators → Create Admin
  → Select school, enter details
```

### School Admin Tasks
```
✓ Create Section
  → Sections → Create Section
  → Enter: English Section / French Section
  
✓ Create Class
  → Classes → Create Class
  → Select section, enter class name
  → Anglophone: Form 1-5, Lower/Upper Sixth
  → Francophone: 6ème-Terminale
  
✓ Register Student
  → Students → Register Student
  → Fill details, upload photo
  → System auto-generates QR code
  
✓ Print ID Card
  → Students → View Student → Print ID Card
  
✓ Create Supervisor
  → Supervisors → Create Supervisor
  → Enter details, assign to classes
  
✓ View Reports
  → Reports → View all submitted reports
```

### Supervisor Tasks
```
✓ Take Attendance
  → Dashboard → Select Class → Start Attendance
  → QR scanner opens automatically
  → Students scan ID cards
  
✓ Complete Attendance
  → Stop & Complete → View Summary
  
✓ Generate Report
  → Generate PDF Report
  
✓ Send to Admin
  → Send Report to Admin
```

---

## 🎓 EDUCATION SYSTEMS

### Anglophone Classes
- Form 1, Form 2, Form 3, Form 4, Form 5
- Lower Sixth, Upper Sixth

### Francophone Classes
- 6ème, 5ème, 4ème, 3ème
- Seconde, Première, Terminale

### Bilingual Schools
- Both English and French sections
- Separate classes per section

---

## 🗺️ CAMEROON REGIONS

1. Adamaoua
2. Centre
3. East
4. Far North
5. Littoral
6. North
7. North West
8. South
9. South West
10. West

---

## 🔐 SECURITY RULES

### Data Isolation
- ✅ Each school's data is completely separate
- ✅ Admins can ONLY see their school
- ✅ Supervisors can ONLY see assigned classes
- ✅ QR codes are school-specific

### Access Control
- ✅ Super Admin → All schools
- ✅ School Admin → One school
- ✅ Supervisor → Assigned classes only

---

## 📊 ATTENDANCE WORKFLOW

```
1. Admin creates student → QR code generated
2. Admin prints ID card → Student receives card
3. Admin creates supervisor → Assigns to class
4. Supervisor logs in → Views assigned classes
5. Supervisor starts attendance → QR scanner opens
6. Students scan cards → Marked present instantly
7. Supervisor completes → Generates PDF report
8. Supervisor sends report → Admin receives it
9. Admin views report → Downloads if needed
```

---

## 🆘 TROUBLESHOOTING

### Can't Login?
- Check email and password
- Verify account is active
- Clear browser cache

### QR Scanner Not Working?
- Allow camera permissions
- Use HTTPS or localhost
- Check camera is not in use

### Data Not Showing?
- Verify you're logged in
- Check you have correct role
- Ensure data belongs to your school

### Migration Failed?
- Check database credentials
- Verify MySQL is running
- Check user has CREATE permissions

---

## 📁 IMPORTANT FILES

### Configuration
- `config/database.php` - Database settings

### Migration
- `database/migrate_cameroon_system.php` - Main migration
- `run_migration.bat` - Quick migration script

### APIs
- `api/super_admin.php` - Super Admin endpoints
- `api/school_admin.php` - School Admin endpoints
- `api/supervisor_api.php` - Supervisor endpoints
- `api/login.php` - Authentication

### Documentation
- `SETUP_GUIDE.md` - Complete setup instructions
- `IMPLEMENTATION_SUMMARY.md` - What's been built
- `QUICK_REFERENCE.md` - This file

---

## 🔗 API QUICK REFERENCE

### Super Admin
```
GET  /api/super_admin.php?action=stats
GET  /api/super_admin.php?action=schools
POST /api/super_admin.php?action=create_school
POST /api/super_admin.php?action=create_admin
```

### School Admin
```
GET  /api/school_admin.php?action=stats
GET  /api/school_admin.php?action=sections
POST /api/school_admin.php?action=create_supervisor
GET  /api/school_admin.php?action=reports
```

### Supervisor
```
GET  /api/supervisor_api.php?action=assigned_classes
GET  /api/supervisor_api.php?action=class_students
POST /api/supervisor_api.php?action=scan_qr
POST /api/supervisor_api.php?action=generate_report
```

---

## ✅ CHECKLIST FOR NEW SCHOOL

### Super Admin
- [ ] Create school with education type
- [ ] Create school admin account
- [ ] Provide credentials to admin

### School Admin
- [ ] Login and configure school profile
- [ ] Create academic year
- [ ] Verify sections (auto-created)
- [ ] Create classes in each section
- [ ] Register students with photos
- [ ] Print student ID cards
- [ ] Create supervisors
- [ ] Assign supervisors to classes
- [ ] Provide credentials to supervisors

### Supervisor
- [ ] Login and view assigned classes
- [ ] Test QR scanner
- [ ] Take attendance for first class
- [ ] Generate test report
- [ ] Send report to admin

---

## 📞 SUPPORT

For help:
1. Read `SETUP_GUIDE.md`
2. Check `IMPLEMENTATION_SUMMARY.md`
3. Review troubleshooting section above
4. Contact system administrator

---

## 🎯 SYSTEM GOALS

✅ Professional appearance (no AI look)
✅ Multi-school support
✅ Complete data isolation
✅ Cameroon education system support
✅ Simple, clean interface
✅ Fast QR scanning
✅ Reliable attendance tracking
✅ PDF report generation
✅ Secure authentication

---

**RollCall** - Professional Attendance Management for Cameroon Schools
**Version**: 1.0 | **Year**: 2024
