# Super Admin Account Setup Guide

## Overview
The RollCall system now includes a Super Admin role that can manage secret codes for creating additional Super Admin accounts. This provides a secure way to initialize the system with administrative access.

## Initial Setup

### Step 1: Create the First Super Admin Account

Since there are no Super Admin accounts initially, you need to manually insert the first Super Admin into the database:

```sql
-- Insert first Super Admin account
INSERT INTO users (first_name, last_name, email, password_hash, role, status) 
VALUES (
    'System',
    'Administrator',
    'superadmin@rollcall.local',
    '$2y$10$YOUR_HASHED_PASSWORD_HERE',
    'super_admin',
    'active'
);

-- Generate a secret code for the first Super Admin
INSERT INTO super_admin_codes (code, is_used, used_by, used_at) 
VALUES ('SA-INITIAL-SETUP-CODE', TRUE, 1, NOW());
```

**To generate a hashed password**, use PHP:
```php
echo password_hash('your_password_here', PASSWORD_DEFAULT);
```

### Step 2: Login as Super Admin

1. Go to `auth.php`
2. Click "Sign in to your account"
3. Enter your Super Admin email and password
4. You'll be redirected to `super_admin_dashboard.php`

## Managing Secret Codes

### Generate New Secret Codes

1. Login as Super Admin
2. Go to **Secret Codes** section
3. Click **Generate New Code** button
4. A new code will be generated (format: `SA-XXXXXXXXXXXXXXXX`)
5. Share this code with the person who needs to create a Super Admin account

### View All Codes

In the **Secret Codes** section, you can see:
- **Code**: The secret code (masked for security)
- **Status**: Whether it's used or unused
- **Used By**: Name and email of the person who used it
- **Used At**: When the code was used
- **Created**: When the code was generated

### Delete Unused Codes

1. Go to **Secret Codes** section
2. Find the unused code you want to delete
3. Click the **Delete** button (trash icon)
4. Confirm the deletion

**Note**: You cannot delete codes that have already been used.

## Creating a New Super Admin Account

### For New Super Admin Users

1. Go to `auth.php`
2. Click "Create one" to switch to registration
3. Select **Super Admin** from the Account type dropdown
4. Fill in the form:
   - **Email address**: Your email
   - **First Name**: Your first name
   - **Last Name**: Your last name
   - **Secret Code**: The code provided by the existing Super Admin
   - **Password**: At least 6 characters
   - **Confirm password**: Re-enter your password
5. Click **Create account**
6. You'll see a success message and be redirected to login
7. Login with your credentials

## Super Admin Dashboard Features

### Dashboard Section
- View total schools registered
- View total active admins
- View pending approvals

### Secret Codes Section
- Generate new secret codes
- View all codes and their usage status
- Delete unused codes

### Schools Section (Coming Soon)
- View all registered schools
- Approve/reject school applications
- View school details

### Users Section (Coming Soon)
- View all users in the system
- Manage user accounts
- View user roles and status

## Security Best Practices

1. **Secret Codes**
   - Generate codes only when needed
   - Share codes through secure channels
   - Delete unused codes after a reasonable time
   - Each code can only be used once

2. **Password Management**
   - Use strong passwords (minimum 6 characters, but recommend 12+)
   - Don't share passwords
   - Change passwords regularly

3. **Account Access**
   - Only create Super Admin accounts for trusted personnel
   - Monitor who has Super Admin access
   - Regularly review active Super Admin accounts

## API Endpoints

### Super Admin Registration
**Endpoint**: `api/super_admin_register.php`
**Method**: POST
**Parameters**:
- `email`: Email address
- `first_name`: First name
- `last_name`: Last name
- `password`: Password (min 6 characters)
- `secret_code`: Valid secret code

**Response**:
```json
{
    "success": true,
    "message": "Super Admin account created successfully!",
    "user": {
        "id": 1,
        "first_name": "John",
        "last_name": "Doe",
        "email": "john@example.com",
        "role": "super_admin"
    }
}
```

### Manage Secret Codes
**Endpoint**: `api/manage_super_admin_codes.php`
**Method**: POST
**Requires**: Super Admin authentication (session)

**Actions**:

#### Generate Code
**Parameters**:
- `action`: "generate"

**Response**:
```json
{
    "success": true,
    "message": "Secret code generated successfully",
    "code": "SA-A1B2C3D4E5F6G7H8"
}
```

#### List Codes
**Parameters**:
- `action`: "list"

**Response**:
```json
{
    "success": true,
    "codes": [
        {
            "id": 1,
            "code": "SA-A1B2C3D4E5F6G7H8",
            "is_used": 1,
            "used_by": 1,
            "used_by_name": "John Doe",
            "used_by_email": "john@example.com",
            "used_at": "2024-01-15 10:30:00",
            "created_at": "2024-01-15 09:00:00"
        }
    ]
}
```

#### Delete Code
**Parameters**:
- `action`: "delete"
- `code_id`: ID of the code to delete

**Response**:
```json
{
    "success": true,
    "message": "Code deleted successfully"
}
```

## Troubleshooting

### "Invalid secret code" error
- Verify the code is correct (case-sensitive)
- Check if the code has already been used
- Ask the Super Admin to generate a new code

### "This secret code has already been used" error
- The code can only be used once
- Request a new code from the Super Admin

### Cannot login as Super Admin
- Verify your email and password are correct
- Check that your account status is "active"
- Ensure you're using the correct login page (`auth.php`)

### Cannot access Super Admin Dashboard
- Make sure you're logged in as a Super Admin
- Check that your role is set to "super_admin" in the database
- Clear browser cache and try again

## Database Schema

### super_admin_codes Table
```sql
CREATE TABLE super_admin_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) UNIQUE NOT NULL,
    is_used BOOLEAN DEFAULT FALSE,
    used_by INT NULL,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (used_by) REFERENCES users(id) ON DELETE SET NULL
);
```

### users Table (Super Admin Role)
```sql
-- Super Admin users have:
-- role = 'super_admin'
-- school_id = NULL (not associated with any school)
-- status = 'active' (automatically set on creation)
```

## Next Steps

1. Create your first Super Admin account using the SQL script
2. Login to the Super Admin Dashboard
3. Generate secret codes for other Super Admins
4. Share codes securely with authorized personnel
5. Monitor code usage and delete unused codes

## Support

For issues or questions about the Super Admin system, contact the development team.
