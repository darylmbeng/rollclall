# Super Admin Account Approval System

## Super Admin Login Credentials

**Email:** `superadmin@rollcall.com`  
**Password:** `SuperAdmin@2024`

### Access Methods

1. **Via Footer Shield Icon**
   - Click the discreet shield icon (⚔️) in the footer of the landing page
   - Opens the Super Admin login modal

2. **Via Keyboard Shortcut**
   - Press `Ctrl+Shift+A` on the landing page
   - Opens the Super Admin login modal

3. **Direct URL**
   - Navigate to: `http://localhost/QRCODE_SYS/login.php`
   - Select "Super Admin" role (if available)

## Super Admin Dashboard

After logging in, the Super Admin has access to:

### 1. Admin Management
- **Pending Approvals** - Review new admin account requests
- **Approved Admins** - View active administrator accounts
- **Rejected Admins** - View rejected requests with reasons

### 2. Schools Management
- **All Schools** - View and manage all schools on the platform
- Create new schools
- View school details and statistics

### 3. Platform Analytics
- **Platform Stats** - View system-wide statistics
- Total schools, students, teachers
- Attendance metrics

## Admin Account Approval Workflow

### Step 1: School Admin Registration
1. School admin visits `register.php`
2. Fills in registration form:
   - First Name
   - Last Name
   - Email
   - Password
   - School (if available)
3. Submits registration
4. Account is created with status: **PENDING**

### Step 2: Super Admin Reviews Request
1. Super Admin logs in
2. Goes to: **Admin Management → Pending Approvals**
3. Views pending admin requests with:
   - Admin name and email
   - School name and type
   - Region
   - Request date

### Step 3: Super Admin Approves or Rejects

#### Approve Account
1. Click **"Approve"** button
2. Optional: Add approval notes
3. Click **"Approve Account"**
4. Account status changes to: **ACTIVE**
5. Admin can now login and manage their school

#### Reject Account
1. Click **"Reject"** button
2. Enter rejection reason (required)
3. Click **"Reject Account"**
4. Account status changes to: **REJECTED**
5. Admin receives notification with rejection reason

### Step 4: Manage Approved Admins
1. Go to: **Admin Management → Approved Admins**
2. View all active administrator accounts
3. Can deactivate accounts if needed

### Step 5: Manage Rejected Admins
1. Go to: **Admin Management → Rejected Admins**
2. View rejected requests with reasons
3. Can reactivate for re-review if needed

## Account Status Flow

```
Registration
    ↓
PENDING (Awaiting Super Admin Review)
    ↓
    ├─→ APPROVED → ACTIVE (Can Login)
    │
    └─→ REJECTED (Cannot Login)
            ↓
        Can be REACTIVATED → PENDING
```

## Admin Account States

### PENDING
- Account created but not yet approved
- Admin cannot login
- Awaiting super admin review
- Can be approved or rejected

### ACTIVE
- Account approved by super admin
- Admin can login and manage school
- Can manage classes, students, teachers
- Can take attendance

### REJECTED
- Account rejected by super admin
- Admin cannot login
- Rejection reason provided
- Can be reactivated for re-review

### INACTIVE
- Account deactivated by super admin
- Admin cannot login
- Can be reactivated

## Super Admin Responsibilities

1. **Review Applications**
   - Check admin credentials
   - Verify school information
   - Ensure no duplicate accounts

2. **Approve Qualified Admins**
   - Verify school legitimacy
   - Check admin qualifications
   - Add approval notes if needed

3. **Reject Invalid Applications**
   - Provide clear rejection reasons
   - Communicate with applicants
   - Maintain system security

4. **Monitor Active Admins**
   - Track admin activity
   - Deactivate problematic accounts
   - Ensure compliance

5. **Manage Schools**
   - Create new schools
   - Update school information
   - Monitor school statistics

## Key Features

### Approval Notifications
- Admins receive email notifications when:
  - Account is approved
  - Account is rejected
  - Account is reactivated

### Audit Trail
- All approvals/rejections are logged
- Timestamps recorded
- Super admin who approved/rejected is tracked

### Bulk Management
- View all pending requests at once
- Quick approve/reject actions
- Filter by school or status

### Security
- Only super admin can approve/reject
- Passwords stored securely
- Session management enforced

## Best Practices

1. **Review Carefully**
   - Check all admin details before approving
   - Verify school information
   - Ensure no duplicate accounts

2. **Provide Feedback**
   - Add notes when approving
   - Provide clear reasons when rejecting
   - Help admins understand requirements

3. **Monitor Activity**
   - Regularly check approved admins
   - Deactivate inactive accounts
   - Track system usage

4. **Maintain Security**
   - Keep super admin credentials secure
   - Don't share login information
   - Log out after each session

## Troubleshooting

### Can't Login as Super Admin
- Verify email: `superadmin@rollcall.com`
- Verify password: `SuperAdmin@2024`
- Check caps lock
- Clear browser cache

### Admin Can't Login After Approval
- Verify account status is "ACTIVE"
- Check if account was deactivated
- Verify email and password are correct
- Check if account was rejected

### Pending Approvals Not Showing
- Refresh the page
- Check if there are actually pending requests
- Verify you're logged in as super admin
- Check browser console for errors

### Email Notifications Not Received
- Check spam/junk folder
- Verify email address is correct
- Check email configuration
- Contact system administrator

## Database Schema

### Users Table (Admin Approval Fields)
```sql
- status: ENUM('active', 'inactive', 'pending', 'rejected')
- approval_notes: TEXT (notes from super admin)
- rejection_reason: TEXT (reason for rejection)
- approved_by: INT (super admin user ID)
- approved_at: TIMESTAMP (when approved)
```

## API Endpoints

### Get Pending Admins
```
GET /api/admin_approval.php?action=pending_admins
```

### Get Approved Admins
```
GET /api/admin_approval.php?action=approved_admins
```

### Get Rejected Admins
```
GET /api/admin_approval.php?action=rejected_admins
```

### Approve Admin
```
POST /api/admin_approval.php
- action: approve_admin
- admin_id: [ID]
- approval_notes: [optional notes]
```

### Reject Admin
```
POST /api/admin_approval.php
- action: reject_admin
- admin_id: [ID]
- rejection_reason: [reason]
```

### Reactivate Admin
```
POST /api/admin_approval.php
- action: reactivate_admin
- admin_id: [ID]
```

## Support

For issues or questions about the admin approval system:
1. Check this guide
2. Review troubleshooting section
3. Check system logs
4. Contact development team

---

**Last Updated:** 2024
**Version:** 1.0
