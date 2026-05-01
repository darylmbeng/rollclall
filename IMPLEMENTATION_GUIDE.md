# QR Code Attendance System - Super Admin Approval Implementation

## System Flow

### 1. Admin Registration (School Registration)
- Admin fills registration form with:
  - Personal details (First Name, Last Name, Email, Password)
  - School details (Name, Motto, Education Type, Region, Address, Phone, Email, Logo)
- System creates:
  - School record with status = 'pending'
  - Admin user with status = 'pending'
  - Admin can login but sees "Awaiting Approval" message

### 2. Super Admin Approval Process
- Super Admin logs in with credentials:
  - Email: superadmin@rollcall.com
  - Password: SuperAdmin@2024
- Super Admin sees dashboard with:
  - **Pending Approvals count** (prominently displayed)
  - **Pending Approvals preview** (first 3 pending schools)
  - Quick action button: "Review Pending Approvals"

### 3. Reviewing Pending Approvals
- Super Admin clicks "Review Pending Approvals"
- Sees full list of pending school applications with:
  - Admin name and email
  - School name, motto, type, region
  - School address, phone, email
  - School logo (if uploaded)
  - Approve/Reject buttons

### 4. Approval Action
- Super Admin clicks "Approve School"
- System automatically:
  - Sets admin status to 'active'
  - Sets school status to 'active'
  - Creates sections based on education type:
    - Anglophone → English Section
    - Francophone → French Section
    - Bilingual → English Section + French Section
  - Admin can now access full dashboard

### 5. School-Specific Dashboards
- Each admin only sees their own school's data
- Dashboard filters all queries by school_id
- Multi-tenancy is enforced at database level

## Database Schema

### Users Table
- id (PK)
- first_name, last_name
- email (UNIQUE)
- password_hash
- role (admin, teacher, supervisor, super_admin)
- school_id (FK to schools)
- section_id (FK to sections)
- status (active, inactive, pending, rejected)
- approval_notes, rejection_reason
- approved_by (FK to users), approved_at

### Schools Table
- id (PK)
- name, motto
- education_type (Anglophone, Francophone, Bilingual)
- region, address, phone, email
- logo_path
- status (active, inactive, pending, rejected)

### Sections Table
- id (PK)
- name (English Section, French Section)
- type (English, French)
- school_id (FK to schools)

## API Endpoints

### Admin Approval API (`api/admin_approval.php`)

**GET Endpoints:**
- `?action=pending_admins` - Get all pending admin approvals
- `?action=approved_admins` - Get all approved admins
- `?action=rejected_admins` - Get all rejected admins

**POST Endpoints:**
- `action=approve_admin` - Approve an admin (creates sections)
- `action=reject_admin` - Reject an admin
- `action=reactivate_admin` - Reactivate a rejected admin
- `action=delete_school` - Delete a school and all related data

### Admin Dashboard API (`api/admin_dashboard.php`)

**GET Endpoints:**
- `?action=get_school_info` - Get school information
- `?action=get_sections` - Get sections for school
- `?action=get_classes_by_section` - Get classes in a section
- `?action=get_students_by_class` - Get students in a class
- `?action=get_supervisors` - Get supervisors
- `?action=get_teachers` - Get teachers
- `?action=get_subjects_by_section` - Get subjects for section type

## Testing the System

### Step 1: Create Super Admin Account
```
Email: superadmin@rollcall.com
Password: SuperAdmin@2024
Role: super_admin
```

### Step 2: Register a School
1. Go to registration page
2. Fill in admin details
3. Select "Admin" role
4. Fill in school details:
   - School Name: "Test School"
   - Education Type: "Bilingual"
   - Region: "Centre"
   - Other details as needed
5. Submit

### Step 3: Check Pending Approvals
1. Login as Super Admin
2. Dashboard shows "Pending Approvals: 1"
3. Click "Review Pending Approvals"
4. See the school application

### Step 4: Approve School
1. Click "Approve School" button
2. Sections are automatically created
3. Admin can now login and access full dashboard

### Step 5: Verify School-Specific Dashboard
1. Login as the approved admin
2. Dashboard shows only their school's data
3. All menus show only their school's students, teachers, classes, etc.

## Key Features Implemented

✅ Admin registration with school information
✅ Pending approval status for new admins
✅ Super Admin approval workflow
✅ Automatic section creation based on education type
✅ School-specific dashboards (multi-tenancy)
✅ Delete school functionality for Super Admin
✅ Pending approvals prominently displayed on Super Admin login
✅ Approval notes and rejection reasons
✅ Reactivation of rejected applications

## Files Modified/Created

### Modified:
- `api/login.php` - Allow pending admins to login
- `api/register.php` - Create pending admins with school info
- `api/admin_approval.php` - Approval workflow with section creation
- `assets/js/app.js` - Super Admin dashboard and approval functions
- `database/schema.php` - Updated user status field

### Created:
- `api/create_sections.php` - Section creation API
- `test_pending.php` - Test script to check pending admins

## Security Notes

- All queries filter by school_id to ensure data isolation
- Passwords are hashed with PASSWORD_DEFAULT
- Only Super Admin can approve/reject schools
- Only Super Admin can delete schools
- Admin status must be 'active' to access full dashboard
- Pending admins see limited dashboard with approval message
