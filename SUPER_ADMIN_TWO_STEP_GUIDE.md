# Super Admin Two-Step Registration Guide

## Overview

The RollCall system uses a secure two-step registration process for Super Admin accounts:

1. **Step 1**: Super Admin fills in their personal details (name, email, password)
2. **Step 2**: Super Admin provides the secret code from the platform owner to complete registration

This ensures that only authorized individuals with the secret code can create Super Admin accounts.

## Getting Started

### For the Platform Owner

1. Run the setup script to generate a secret code:
   ```
   http://localhost/QRCODE_SYS/setup_super_admin.php
   ```

2. Save the secret code securely (password manager, encrypted file, etc.)

3. Delete the `setup_super_admin.php` file for security

4. Share the secret code with the person who needs to create a Super Admin account

### For the Super Admin Candidate

1. Go to the login page: `http://localhost/QRCODE_SYS/auth.php`

2. Look for the **"Are you a Super Admin?"** section at the bottom

3. Click **"Register as Super Admin"** button

## Step-by-Step Registration Process

### Step 1: Account Details

On the Super Admin registration page (`super_admin_register.php`), you'll see:

**Step 1 of 2: Account Details**

Fill in the following information:

- **First Name** (required): Your first name
- **Last Name** (required): Your last name
- **Email Address** (required): Your email address
- **Password** (required): Create a strong password (minimum 6 characters)
  - Recommended: Use 12+ characters with mixed case, numbers, and symbols
- **Confirm Password** (required): Re-enter your password to confirm

**Validation:**
- All fields are required
- Email must be valid format
- Password must be at least 6 characters
- Passwords must match

Once you've filled in all details correctly, click **"Next: Verify Secret Code"** to proceed to Step 2.

### Step 2: Secret Code Verification

On Step 2, you'll see:

**Step 2 of 2: Secret Code**

- **Secret Code** (required): Enter the secret code provided by the platform owner
- **Show code** (optional): Check this box to display the code as you type

**Important Notes:**
- The secret code is case-sensitive
- Each code can only be used once
- If you don't have a code, contact the platform owner
- The code format is: `SA-XXXXXXXXXXXXXXXXXXXXXXXX`

Once you've entered the correct secret code, click **"Complete Registration"** to finish.

### Success!

After successful registration, you'll see:

**Registration Complete!**

Your Super Admin account has been created successfully. You can now login with your credentials.

Click **"Go to Login"** to return to the login page and sign in.

## Logging In

1. Go to `http://localhost/QRCODE_SYS/auth.php`

2. Enter your email and password

3. Click **"Sign in"**

4. You'll be redirected to the **Super Admin Dashboard**

## Super Admin Dashboard

Once logged in, you can:

- View the dashboard with system statistics
- View the Secret Codes History to see which codes have been used
- Manage system settings (coming soon)

## Troubleshooting

### "Please fill in all fields" error
- Make sure all required fields are completed
- Check that you haven't left any field empty

### "Please enter a valid email address" error
- Your email must contain an @ symbol
- Example: `john.doe@example.com`

### "Password must be at least 6 characters" error
- Your password is too short
- Create a password with at least 6 characters

### "Passwords do not match" error
- The password and confirm password fields don't match
- Re-enter both passwords carefully

### "Invalid secret code" error
- The secret code you entered is incorrect
- Check for typos (codes are case-sensitive)
- Ask the platform owner to verify the code

### "This secret code has already been used" error
- The code can only be used once
- Request a new code from the platform owner
- The platform owner can run `setup_super_admin.php` again to generate a new code

### "Email already registered" error
- This email address is already in use
- Use a different email address
- Or contact the platform owner if you believe this is an error

### Cannot proceed to Step 2
- Make sure all Step 1 fields are filled correctly
- Check that your password is at least 6 characters
- Verify that your passwords match

## Security Best Practices

### For Super Admins

1. **Use Strong Passwords**
   - Minimum 6 characters (recommend 12+)
   - Mix uppercase and lowercase letters
   - Include numbers and special characters
   - Don't use personal information

2. **Protect Your Credentials**
   - Don't share your password with anyone
   - Use a password manager to store your credentials
   - Change your password regularly

3. **Secret Code Handling**
   - Only use the code once during registration
   - Don't share the code after using it
   - If you lose the code before using it, ask the platform owner for a new one

### For Platform Owners

1. **Code Generation**
   - Generate codes only when needed
   - Share codes through secure channels
   - Keep track of who received which code

2. **Code Management**
   - Delete unused codes if they're no longer needed
   - Monitor code usage in the Super Admin Dashboard
   - Regenerate codes if they're compromised

3. **Setup File Security**
   - Delete `setup_super_admin.php` immediately after initial setup
   - Never leave it accessible on the server
   - Only run it when you need to generate new codes

## File Structure

```
QRCODE_SYS/
├── setup_super_admin.php          # Platform owner runs this to generate codes
├── auth.php                        # Login/Registration page (links to super admin registration)
├── super_admin_register.php        # Two-step Super Admin registration page
├── super_admin_dashboard.php       # Super Admin dashboard
├── api/
│   ├── super_admin_register.php    # Registration API (validates secret code)
│   ├── manage_super_admin_codes.php # View code history
│   └── login.php                   # Login API
└── database/
    └── schema.php                  # Database schema
```

## API Details

### Super Admin Registration API

**Endpoint:** `api/super_admin_register.php`
**Method:** POST

**Parameters:**
- `first_name`: First name (required)
- `last_name`: Last name (required)
- `email`: Email address (required)
- `password`: Password, minimum 6 characters (required)
- `secret_code`: Valid, unused secret code (required)

**Response on Success:**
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

**Response on Error:**
```json
{
    "success": false,
    "message": "Error message describing what went wrong"
}
```

## Next Steps

1. Get the secret code from the platform owner
2. Go to `super_admin_register.php`
3. Complete Step 1 with your account details
4. Complete Step 2 with the secret code
5. Login to the Super Admin Dashboard
6. Start managing the system

## Support

For issues or questions about the Super Admin registration process, contact the development team.

---

**Last Updated:** 2024
**Version:** 1.0
