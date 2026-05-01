# COMPLETE SYSTEM RESTORATION GUIDE
## Teacher-Based Attendance System

This guide restores the platform to the original teacher-based attendance system where teachers login, start periods, scan QR codes, and generate reports.

---

## STEP 1: RUN DATABASE RESTORATION

1. Open your browser and navigate to:
   ```
   http://localhost/QRCODE_SYS/RESTORE_SYSTEM.php
   ```

2. This script will:
   - ✓ Drop supervisor-related tables (sessions, attendance_reports)
   - ✓ Drop old attendance table
   - ✓ Create new periods table
   - ✓ Create new attendance table
   - ✓ Remove supervisor_id from classes table
   - ✓ Convert all supervisors to teachers
   - ✓ Update user roles enum

3. Wait for "System Restoration Complete!" message

---

## STEP 2: VERIFY DATABASE STRUCTURE

The restored database has these key tables:

### periods table
```sql
- id (PRIMARY KEY)
- teacher_id (FOREIGN KEY → users.id)
- class_id (FOREIGN KEY → classes.id)
- subject_id (FOREIGN KEY → subjects.id)
- school_id (FOREIGN KEY → schools.id)
- start_time (TIMESTAMP)
- end_time (TIMESTAMP)
- status (ENUM: 'active', 'completed')
- created_at (TIMESTAMP)
```

### attendance table
```sql
- id (PRIMARY KEY)
- period_id (FOREIGN KEY → periods.id)
- student_id (FOREIGN KEY → students.id)
- status (ENUM: 'present', 'absent')
- scan_time (TIMESTAMP)
- created_at (TIMESTAMP)
- UNIQUE KEY (period_id, student_id)
```

---

## STEP 3: SYSTEM WORKFLOW

### For Teachers:

1. **Login**
   - Go to `auth.php` or `login.php`
   - Enter teacher credentials
   - System redirects to `teacher_dashboard.php`

2. **Start Period**
   - Click "Start Period" in navigation
   - Select Class from dropdown
   - Select Subject from dropdown
   - Click "Start Period" button
   - System creates period and attendance records for all students

3. **Scan QR Codes**
   - Active period section appears automatically
   - Camera starts automatically
   - Students scan their ID card QR codes
   - Real-time attendance list updates:
     - ✅ Green checkmark = Present
     - ❌ Red X = Absent

4. **Generate Report**
   - Click "Generate PDF" button
   - PDF created with format: `{class}_{subject}_attendance.pdf`
   - Example: `6a_english_attendance.pdf`

5. **Send to Admin**
   - Click "Send to Admin" button
   - Notification sent to school administrator

6. **End Period**
   - Click "End Period" button
   - Period status changes to 'completed'
   - Camera stops

---

## STEP 4: FILES CREATED/UPDATED

### New Files:
1. `RESTORE_SYSTEM.php` - Database restoration script
2. `teacher_dashboard.php` - Teacher dashboard HTML
3. `public/css/teacher-dashboard.css` - Dashboard styling
4. `public/js/teacher-dashboard.js` - Dashboard functionality
5. `api/periods.php` - Period management API
6. `api/period_students.php` - Get students for period
7. `api/process_qr.php` - Process QR code scans
8. `api/generate_attendance_pdf.php` - Generate PDF reports
9. `api/send_attendance.php` - Send reports to admin
10. `api/teacher_reports.php` - List teacher reports

### Updated Files:
1. `auth.php` - Updated login redirect for teachers
2. `api/login.php` - Updated session variables

---

## STEP 5: API ENDPOINTS

### GET /api/periods.php
- List all periods for logged-in teacher
- Get specific period details: `?id={period_id}`

### POST /api/periods.php
- Start period: `{action: 'start', class_id: X, subject_id: Y}`
- End period: `{action: 'end', period_id: X}`

### GET /api/period_students.php?period_id=X
- Get all students for a period with attendance status

### POST /api/process_qr.php
- Mark attendance: `{period_id: X, qr_data: 'QR_CODE_STRING'}`

### POST /api/generate_attendance_pdf.php
- Generate PDF: `{period_id: X}`
- Returns: `{success: true, pdf_url: 'uploads/reports/...'}`

### POST /api/send_attendance.php
- Send to admin: `{period_id: X}`
- Creates notification for admin

### GET /api/teacher_reports.php
- List all completed periods with PDF links

---

## STEP 6: TESTING CHECKLIST

- [ ] Run RESTORE_SYSTEM.php successfully
- [ ] Login as teacher
- [ ] Redirected to teacher_dashboard.php
- [ ] Can see "My Periods" section
- [ ] Can click "Start Period"
- [ ] Classes load in dropdown
- [ ] Subjects load when class selected
- [ ] Can start a period
- [ ] Active period section appears
- [ ] Camera starts automatically
- [ ] Can select different cameras
- [ ] Attendance list shows all students as absent
- [ ] Can scan QR code (test with student QR)
- [ ] Student marked present with ✅
- [ ] Can generate PDF
- [ ] PDF downloads with correct naming
- [ ] Can send to admin
- [ ] Admin receives notification
- [ ] Can end period
- [ ] Camera stops
- [ ] Period appears in "My Periods" as completed
- [ ] Can view reports in "Reports" section

---

## STEP 7: SECURITY NOTES

- All API endpoints check for logged-in teacher
- Prepared statements prevent SQL injection
- Only active periods can record attendance
- Each student can only be marked once per period
- Session management prevents unauthorized access

---

## STEP 8: TROUBLESHOOTING

### Camera not working?
- Check browser permissions
- Try different camera from dropdown
- Ensure HTTPS or localhost

### QR code not scanning?
- Ensure good lighting
- Hold QR code steady
- Check QR code data format in database

### PDF not generating?
- Check `uploads/reports/` folder exists
- Verify TCPDF library installed: `composer install`
- Check file permissions: `chmod 755 uploads/`

### Students not loading?
- Verify students exist in class
- Check class_id matches
- Verify foreign key relationships

---

## STEP 9: NEXT STEPS

1. Delete `RESTORE_SYSTEM.php` after successful restoration
2. Test with real teacher accounts
3. Register students with QR codes
4. Print student ID cards
5. Train teachers on new workflow

---

## SUPPORT

For issues:
1. Check browser console for JavaScript errors
2. Check PHP error logs
3. Verify database structure
4. Test API endpoints individually

---

**System Restored Successfully! ✓**

The platform is now back to the original teacher-based attendance system.
