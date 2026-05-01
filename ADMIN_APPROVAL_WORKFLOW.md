# Admin Approval Workflow - Fixed

## What Was Fixed

1. **Database Connection Error Handling**
   - Fixed `database.php` to throw exceptions instead of outputting HTML
   - This prevents "Invalid response" errors in API calls

2. **Admin Registration Flow**
   - When an admin registers, their account status is set to "pending"
   - Associated school is also set to "pending" status
   - Admin cannot login until approved

3. **Super Admin Approval System**
   - Created API endpoints for managing admin approvals
   - Super Admin dashboard shows pending, approved, and rejected admins
   - Badge counters show number of pending approvals

## Complete Workflow

### Step 1: Admin Registration
1. Admin goes to `auth.php` and clicks "Create account"
2. Fills in:
   - Email and password
   - School name (required)
   - Education type (required)
   - Region (required)
   - School motto, address, phone, email (optional)
   - School logo (optional)
3. Clicks "Create account"
4. Account is created with status = "pending"
5. Message shown: "Account created! Please wait 24 hours for approval"

### Step 2: Admin Tries to Login (Before Approval)
1. Admin tries to login
2. System checks account status
3. If status = "pending", shows error: "Your account is pending approval. Please wait for the Super Admin to approve your registration."
4. Login is blocked

### Step 3: Super Admin Approval
1. Super Admin logs into dashboard
2. Sees "Pending Approvals" badge with count
3. Clicks "Pending Approvals" in sidebar
4. Views list of pending admins with:
   - Name
   - Email
   - School name
   - Education type
   - Region
   - Approve/Reject buttons
5. Super Admin clicks "Approve" or "Reject"
6. If approved:
   - User status → "active"
   - School status → "active"
   - Admin can now login
7. If rejected:
   - User status → "rejected"
   - School status → "rejected"
   - Admin sees: "Sorry your account was not approved by our system"

### Step 4: Admin Login (After Approval)
1. Admin tries to login again
2. System checks status = "active"
3. Login successful
4. Redirected to admin dashboard

## API Endpoints Created

1. **api/admin_approval.php**
   - `GET ?action=pending_admins` - Get all pending admins
   - `GET ?action=approved_admins` - Get all approved admins
   - `GET ?action=rejected_admins` - Get all rejected admins
   - `POST action=approve_admin&admin_id=X` - Approve an admin
   - `POST action=reject_admin&admin_id=X` - Reject an admin

## Files Modified

1. **config/database.php** - Fixed error handling
2. **api/register.php** - Already sets status to "pending"
3. **api/login.php** - Already checks for pending/rejected status
4. **super_admin_dashboard.php** - Fixed session check
5. **views/super-admin-dashboard.php** - Fixed session check

## Files Created

1. **api/admin_approval.php** - Unified API for admin approval operations

## Testing the Workflow

1. **Create a Super Admin account first** (if not done):
   - Run `setup.php` to get secret code
   - Register as Super Admin using the code

2. **Test Admin Registration**:
   - Go to `auth.php`
   - Click "Create account"
   - Fill in all required fields
   - Submit
   - Should see success message about waiting for approval

3. **Test Login Before Approval**:
   - Try to login with the admin account
   - Should see: "Your account is pending approval..."

4. **Test Super Admin Approval**:
   - Login as Super Admin
   - Go to "Pending Approvals"
   - Should see the new admin account
   - Click "Approve"
   - Should see success message

5. **Test Admin Login After Approval**:
   - Logout
   - Login with admin account
   - Should successfully login and see admin dashboard

## Database Status Values

- **pending** - Waiting for Super Admin approval
- **active** - Approved and can login
- **rejected** - Rejected by Super Admin, cannot login

## Notes

- Super Admin accounts are automatically "active" (no approval needed)
- Only admin accounts require approval
- Both user and school records are updated when approving/rejecting
- The JavaScript already has all the functions needed - just needed the API endpoint
