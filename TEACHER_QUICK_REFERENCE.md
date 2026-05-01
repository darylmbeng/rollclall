# 📋 TEACHER QUICK REFERENCE CARD

## 🚀 GETTING STARTED

### Login
```
URL: http://localhost/QRCODE_SYS/auth.php
Enter: Teacher email & password
Result: Redirects to teacher_dashboard.php
```

---

## 📖 MAIN MENU

```
┌─────────────────────────┐
│  TEACHER DASHBOARD      │
├─────────────────────────┤
│ 📅 My Periods           │ ← View all your periods
│ ▶️  Start Period        │ ← Begin new teaching period
│ 📄 Reports              │ ← View past reports
└─────────────────────────┘
```

---

## ⚡ QUICK ACTIONS

### 1️⃣ START PERIOD (30 seconds)
```
Click "Start Period"
  ↓
Select Class (e.g., Form 6A)
  ↓
Select Subject (e.g., English)
  ↓
Click "Start Period" button
  ↓
✅ Period started! Camera activates automatically
```

### 2️⃣ SCAN QR CODES (2-3 seconds per student)
```
Camera starts automatically
  ↓
Student holds ID card to camera
  ↓
QR code detected
  ↓
✅ Student marked PRESENT (green)
```

### 3️⃣ GENERATE PDF (5 seconds)
```
Click "Generate PDF"
  ↓
PDF created: {class}_{subject}_attendance.pdf
  ↓
PDF opens in new tab
  ↓
✅ Download or print
```

### 4️⃣ SEND TO ADMIN (2 seconds)
```
Click "Send to Admin"
  ↓
Notification sent
  ↓
✅ Admin receives report
```

### 5️⃣ END PERIOD (2 seconds)
```
Click "End Period"
  ↓
Confirm
  ↓
✅ Period completed, camera stops
```

---

## 🎨 VISUAL INDICATORS

### Attendance Status
```
✅ Green checkmark = PRESENT
❌ Red X = ABSENT
```

### Student List Colors
```
🟢 Green background = Present
🔴 Red background = Absent
```

### Period Status
```
🟢 Active = Currently taking attendance
⚫ Completed = Period finished
```

---

## 📱 CAMERA CONTROLS

### Camera Selection
```
Dropdown menu shows available cameras:
├─ Front Camera (laptop/phone)
├─ Back Camera (phone)
└─ External Camera (USB)

Click dropdown to switch cameras
```

### Camera Tips
```
✅ Good lighting
✅ Hold QR code steady
✅ Distance: 15-30cm from camera
✅ Ensure QR code is clear and visible
```

---

## 📊 ATTENDANCE LIST

### Real-Time Updates
```
┌─────────────────────────────┐
│ ATTENDANCE LIST             │
├─────────────────────────────┤
│ ✅ John Doe        09:15:23 │ ← Present (green)
│ ❌ Jane Smith              │ ← Absent (red)
│ ✅ Bob Johnson     09:15:45 │ ← Present (green)
│ ❌ Alice Brown             │ ← Absent (red)
└─────────────────────────────┘
```

---

## 📄 PDF REPORT FORMAT

### Filename
```
{class}_{subject}_attendance.pdf

Examples:
- form6a_english_attendance.pdf
- form5b_mathematics_attendance.pdf
- form4c_physics_attendance.pdf
```

### Report Contents
```
┌─────────────────────────────────┐
│ ATTENDANCE REPORT               │
├─────────────────────────────────┤
│ Class: Form 6A                  │
│ Subject: English                │
│ Teacher: Mr. John Smith         │
│ Date: 2024-01-15 09:00          │
│ Present: 25 | Absent: 5         │
├─────────────────────────────────┤
│ STUDENT LIST                    │
├─────────────────────────────────┤
│ Name          Status  Scan Time │
│ John Doe      Present 09:15:23  │
│ Jane Smith    Absent  -         │
│ Bob Johnson   Present 09:15:45  │
└─────────────────────────────────┘
```

---

## ⏱️ TYPICAL WORKFLOW TIMING

```
Start Period:           30 seconds
Scan 30 students:       2 minutes
Generate PDF:           5 seconds
Send to Admin:          2 seconds
End Period:             2 seconds
─────────────────────────────────
TOTAL TIME:             ~3 minutes
```

---

## 🔧 TROUBLESHOOTING

### Camera Not Working?
```
1. Check browser permissions
2. Try different camera from dropdown
3. Refresh page
4. Try different browser
```

### QR Code Not Scanning?
```
1. Improve lighting
2. Hold QR code steady
3. Move closer/farther from camera
4. Ensure QR code is not damaged
```

### Student Already Marked?
```
✅ System prevents duplicate scans
Each student can only be marked once per period
```

### Period Won't Start?
```
1. Check if you have an active period
2. End current period first
3. Refresh page and try again
```

---

## 🎯 BEST PRACTICES

### Before Class
```
✅ Login 5 minutes early
✅ Test camera
✅ Ensure good lighting
✅ Have student list ready
```

### During Class
```
✅ Start period at beginning of class
✅ Scan students as they arrive
✅ Monitor attendance list
✅ Address any scanning issues
```

### After Class
```
✅ Generate PDF report
✅ Send to admin
✅ End period
✅ Review attendance if needed
```

---

## 📞 QUICK HELP

### Common Questions

**Q: Can I start multiple periods at once?**
A: No, only one active period at a time.

**Q: What if I forget to end a period?**
A: End it manually from "My Periods" section.

**Q: Can I edit attendance after ending period?**
A: No, attendance is final once period ends.

**Q: What if a student arrives late?**
A: Scan their QR code anytime during active period.

**Q: Can I view old reports?**
A: Yes, go to "Reports" section.

---

## 🔑 KEYBOARD SHORTCUTS

```
None currently - all actions via mouse/touch
```

---

## 📱 MOBILE USAGE

### Phone/Tablet
```
✅ Fully responsive design
✅ Touch-friendly buttons
✅ Front/back camera support
✅ Same features as desktop
```

### Tips for Mobile
```
✅ Use back camera for better quality
✅ Hold phone steady
✅ Landscape mode for better view
✅ Ensure good lighting
```

---

## 🎓 TRAINING CHECKLIST

For new teachers:

- [ ] Login successfully
- [ ] Navigate dashboard
- [ ] Start a period
- [ ] Switch cameras
- [ ] Scan a QR code
- [ ] View attendance list
- [ ] Generate PDF
- [ ] Send to admin
- [ ] End period
- [ ] View reports

---

## 📊 DASHBOARD SECTIONS

### My Periods
```
Shows: All your periods (active & completed)
Actions: View details, continue active period
```

### Start Period
```
Shows: Class and subject selection
Actions: Start new teaching period
```

### Reports
```
Shows: All completed periods with PDFs
Actions: View/download PDF reports
```

---

## ⚡ POWER USER TIPS

1. **Pre-select Camera**: Choose preferred camera at start
2. **Quick Scan**: Have students line up for faster scanning
3. **Monitor List**: Watch attendance list for missed students
4. **Generate Early**: Create PDF before ending period
5. **Send Immediately**: Send to admin right after generating PDF

---

## 🏆 SUCCESS METRICS

### Good Attendance Taking
```
✅ Period started on time
✅ All students scanned within 5 minutes
✅ PDF generated
✅ Report sent to admin
✅ Period ended properly
```

---

## 📞 SUPPORT

### Need Help?
```
1. Check this quick reference
2. Ask admin for assistance
3. Review full documentation
4. Contact IT support
```

---

**QUICK REFERENCE v2.0**
**Teacher-Based Attendance System**

---

## 🎯 REMEMBER

```
START → SCAN → GENERATE → SEND → END
```

**That's it! Simple and effective attendance tracking.**

---

*Keep this card handy for quick reference during classes!*
