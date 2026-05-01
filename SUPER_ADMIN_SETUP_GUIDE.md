# RollCall Super Admin Setup Guide

## Overview

The RollCall system uses a secure secret code system for Super Admin account creation. Only the platform owner can generate secret codes, which ensures controlled access to the Super Admin role.

## Initial Setup Process

### Step 1: Run the Setup Script

1. Open your browser and navigate to:
   ```
   http://localhost/QRCODE_SYS/setup_super_admin.php
   ```

2. The script will:
   - Check if setup has already been completed
   - Generate a unique secret code (format: `SA-XXXXXXXXXXXXXXXXXXXXXXXX`)
   - Display the code on the screen

3. You'll see a page with your secret code displayed prominently

### Step 2: Save Your Secret Code

**IMPORTANT:** Save this code in a secure location:
- Password manager (LastPass, 1Password, Bitwarden, etc.)
- Encrypted file
- Secure note-taking app
- Write it down and store in a safe place

**DO NOT:**
- Share it via email or chat
- Store it in plain text files
- Leave it visible on your screen

### Step 3: Create Your Super Admin Account

1. Go to `auth.php` (the login page)
2. Click **"Create one"** to switch to registration
3. Select **"Super Admin"** from the Account type dropdown
4. Fill in the registration form:
   - **Email address**: Your email
   - **First Name**: Your first name
   - **Last Name**: Your last name
   - **Secret Code**: Paste the code from Step 1
   - **Password**: Create a strong password (minimum 6 characters, recommend 12+)
   - **Confirm password**: Re-enter your password
5. Click **"Create account"**
6. You'll see a success message
7. Click **"Sign in"** to go back to login
8. Login with your email and password

### Step 4: Delete the Setup File

**CRITICAL SECURITY STEP:**

After creating your Super Admin account, delete the setup file:

```bash
# On Windows
del setup_super_admin.php

# On Linux/Mac
rm setup_super_admin.php
```

Or delete it through your file manager/FTP client.

**Why?** The setup file should only be used once. Leaving it accessible allows anyone to generate new secret codes.

## Using Your Super Admin Account

### Login
1. Go to `auth.php`
2. Enter your email and password
3. You'll be redirected to the Super Admin Dashboard

### Super Admin Dashboard

The dashboard has two main sections:

#### Dashboard
- View total schools registered
- View total active admins
- View pending approvals

#### Secret Codes History
- View all generated secret codes
- See who used each code and when
- View code creation dates

## Generating Additional Secret Codes

If you need to create more Super Admin accounts:

1. Run `setup_super_admin.php` again
2. A new secret code will be generated
3. Share the code securely with the person who needs to create a Super Admin account
4. They can use it to register at `auth.php`

**Note:** Each code can only be used once. Once used, it cannot be reused.

## Security Best Practices

### Secret Code Management
- Generate codes only when needed
- Share codes through secure channels (encrypted email, password manager, in-person)
- Each code can only be used once
- Codes are tracked with who used them and when
- Delete unused codes if they're no longer needed

### Password Management
- Use strong passwords (minimum 6 characters, but recommend 12+ with mixed case, numbers, symbols)
- Don't share your Super Admin password
- Change your password regularly
- Use a password manager to store your credentials securely

### Account Security
- Only create Super Admin accounts for trusted personnel
- Monitor who has Super Admin access
- Regularly review the Secret Codes History
- Delete the setup file after initial setup

## Troubleshooting

### "Setup has already been completed" error
- This means the system has already been initialized
- If you need a new code, run the setup script again
- It will generate a new secret code

### "Invalid secret code" error during registration
- Verify the code is correct (copy-paste to avoid typos)
- Check that the code hasn't already been used
- Ask the platform owner to generate a new code

### "This secret code has already been used" error
- The code can only be used once
- Request a new code from the platform owner
- They can run `setup_super_admin.php` again

### Cannot access Super Admin Dashboard
- Make sure you're logged in as a Super Admin
- Check that your role is set to "super_admin"
- Clear your browser cache and try again
- Check that you're using the correct URL: `super_admin_dashboard.php`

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
-- first_name, last_name, email, password_hash (required)
```

## API Endpoints

### Super Admin Registration
**Endpoint:** `api/super_admin_register.php`
**Method:** POST
**Parameters:**
- `email`: Email address (required)
- `first_name`: First name (required)
- `last_name`: Last name (required)
- `password`: Password, minimum 6 characters (required)
- `secret_code`: Valid, unused secret code (required)

**Response:**
```json
{
    "success": true,
    "message": "Super Admin account created successfully! You can now login.",
    "user": {
        "id": 1,
        "first_name": "John",
        "last_name": "Doe",
        "email": "john@example.com",
        "role": "super_admin"
    }
}
```

### View Secret Codes
**Endpoint:** `api/manage_super_admin_codes.php`
**Method:** POST
**Requires:** Super Admin authentication (session)
**Parameters:**
- `action`: "list"

**Response:**
```json
{
    "success": true,
    "codes": [
        {
            "id": 1,
            "code": "SA-A1B2C3D4E5F6G7H8I9J0K1L2M3N4O5P6",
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

## File Structure

```
QRCODE_SYS/
├── setup_super_admin.php          # Platform owner runs this to generate secret codes
├── auth.php                        # Login/Registration page
├── super_admin_dashboard.php       # Super Admin dashboard
├── api/
│   ├── super_admin_register.php    # Super Admin registration API
│   ├── manage_super_admin_codes.php # View secret codes history
│   └── login.php                   # Login API
├── database/
│   └── schema.php                  # Database schema (includes super_admin_codes table)
└── config/
    └── database.php                # Database configuration
```

## Next Steps

1. Run `setup_super_admin.php` to generate your first secret code
2. Create your Super Admin account using the code
3. Delete `setup_super_admin.php` for security
4. Login to the Super Admin Dashboard
5. View the Secret Codes History to track code usage
6. Generate new codes as needed for additional Super Admins

## Support

For issues or questions about the Super Admin system, contact the development team.

---

**Last Updated:** 2024
**Version:** 1.0
