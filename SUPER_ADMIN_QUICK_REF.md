# Super Admin Quick Reference

## Login Credentials
```
Email:    superadmin@rollcall.com
Password: SuperAdmin@2024
```

## Access Methods
1. **Footer Shield Icon** - Click ⚔️ in landing page footer
2. **Keyboard Shortcut** - Press `Ctrl+Shift+A` on landing page
3. **Direct Login** - Go to login.php

## Super Admin Dashboard Menu

```
Dashboard
├── Admin Management
│   ├── Pending Approvals (⏳)
│   ├── Approved Admins (✓)
│   └── Rejected Admins (✗)
├── Schools
│   └── All Schools
└── Analytics
    └── Platform Stats
```

## Admin Approval Workflow

### Step 1: Review Pending Requests
```
Admin Management → Pending Approvals
```
- View all pending admin requests
- See admin name, email, school, region
- See request date

### Step 2: Approve or Reject

**To Approve:**
1. Click "Approve" button
2. Add optional notes
3. Click "Approve Account"
4. Admin receives approval notification

**To Reject:**
1. Click "Reject" button
2. Enter rejection reason (required)
3. Click "Reject Account"
4. Admin receives rejection notification

### Step 3: Monitor Approved Admins
```
Admin Management → Approved Admins
```
- View all active administrators
- Can deactivate if needed

### Step 4: Manage Rejected Admins
```
Admin Management → Rejected Admins
```
- View rejected requests with reasons
- Can reactivate for re-review

## Account Status Reference

| Status | Can Login | Description |
|--------|-----------|-------------|
| PENDING | ❌ | Awaiting super admin approval |
| ACTIVE | ✅ | Approved, can manage school |
| REJECTED | ❌ | Rejected by super admin |
| INACTIVE | ❌ | Deactivated by super admin |

## Key Information Displayed

### Pending Admins
- First Name & Last Name
- Email Address
- School Name
- Education Type (Anglophone/Francophone/Bilingual)
- Region
- Request Date

### Approved Admins
- First Name & Last Name
- Email Address
- School Name
- Education Type
- Status: Active ✓
- Approval Date

### Rejected Admins
- First Name & Last Name
- Email Address
- School Name
- Status: Rejected ✗
- Rejection Reason

## Quick Actions

| Action | Location | Result |
|--------|----------|--------|
| Approve Admin | Pending Approvals | Status → ACTIVE |
| Reject Admin | Pending Approvals | Status → REJECTED |
| Deactivate Admin | Approved Admins | Status → INACTIVE |
| Reactivate Admin | Rejected Admins | Status → PENDING |

## Approval Count Badges

- **Pending Approvals** - Shows number of pending requests
- **Approved Admins** - Shows number of active admins
- **Rejected Admins** - Shows number of rejected requests

## Common Tasks

### Approve a New Admin
```
1. Login as Super Admin
2. Go to Admin Management → Pending Approvals
3. Find the admin to approve
4. Click "Approve" button
5. Add notes (optional)
6. Click "Approve Account"
7. Done! Admin can now login
```

### Reject an Admin Request
```
1. Login as Super Admin
2. Go to Admin Management → Pending Approvals
3. Find the admin to reject
4. Click "Reject" button
5. Enter rejection reason
6. Click "Reject Account"
7. Done! Admin receives notification
```

### Deactivate an Admin
```
1. Login as Super Admin
2. Go to Admin Management → Approved Admins
3. Find the admin to deactivate
4. Click "Deactivate" button
5. Confirm action
6. Done! Admin cannot login
```

### Reactivate a Rejected Admin
```
1. Login as Super Admin
2. Go to Admin Management → Rejected Admins
3. Find the admin to reactivate
4. Click "Reactivate" button
5. Done! Admin moves back to pending
```

## Tips & Best Practices

✓ **DO:**
- Review admin details carefully before approving
- Add notes when approving for documentation
- Provide clear reasons when rejecting
- Monitor approved admins regularly
- Keep super admin credentials secure

✗ **DON'T:**
- Approve without reviewing details
- Share super admin credentials
- Forget to add rejection reasons
- Leave rejected admins in system
- Approve duplicate accounts

## Keyboard Shortcuts

| Shortcut | Action |
|----------|--------|
| `Ctrl+Shift+A` | Open Super Admin login modal |
| `Tab` | Navigate between form fields |
| `Enter` | Submit form |
| `Esc` | Close modal |

## Status Indicators

- 🟡 **PENDING** - Awaiting approval (yellow)
- 🟢 **ACTIVE** - Approved and active (green)
- 🔴 **REJECTED** - Rejected (red)
- ⚫ **INACTIVE** - Deactivated (gray)

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Can't login | Check email/password, clear cache |
| Pending list empty | No pending requests, check later |
| Admin can't login after approval | Verify status is ACTIVE |
| Notification not received | Check spam folder, verify email |

## Important Notes

1. **Admin Registration**
   - Admins register with status: PENDING
   - Cannot login until approved
   - Must be approved by super admin

2. **Approval Process**
   - Only super admin can approve/reject
   - All actions are logged
   - Timestamps recorded
   - Audit trail maintained

3. **Security**
   - Passwords are hashed
   - Session management enforced
   - Role-based access control
   - SQL injection prevention

4. **Notifications**
   - Admins notified when approved
   - Admins notified when rejected
   - Admins notified when reactivated
   - Email sent to registered address

## Support

For issues or questions:
1. Check SUPER_ADMIN_GUIDE.md
2. Review ADMIN_APPROVAL_SYSTEM.md
3. Check system logs
4. Contact development team

---

**Quick Reference Version:** 1.0
**Last Updated:** 2024
