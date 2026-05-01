# Login Troubleshooting Guide

## Problem: Cannot login after running setup.php

### Quick Fix Steps

#### Step 1: Run the Diagnostic Script
Open your browser and navigate to:
```
http://localhost/QRCODE_SYS/diagnostic.php
```

This will check:
- ✓ Database connection
- ✓ Users table exists
- ✓ Admin user exists
- ✓ Password hash is correct
- ✓ All users in database

#### Step 2: Run the Login Test Script
If the diagnostic shows issues, run:
```
http://localhost/QRCODE_SYS/test_login.php
```

This will:
- Test the login credentials directly
- Verify password hash
- Test the actual API endpoint

### Common Issues and Solutions

#### Issue 1: Database Connection Failed
**Symptoms:** "Connection failed" error

**Solution:**
1. Check your MySQL/MariaDB server is running
2. Verify credentials in [`config/database.php`](config/database.php:1):
   - DB_HOST: usually 'localhost'
   - DB_USER: usually 'root'
   - DB_PASS: usually '' (empty) for XAMPP/WAMP
   - DB_NAME: 'qr_attendance'

3. Create the database if it doesn't exist:
```sql
CREATE DATABASE qr_attendance;
```

#### Issue 2: Admin User Not Found
**Symptoms:** "Admin user not found" error

**Solution:**
1. Run [`setup.php`](setup.php:1) to create database tables (if not already done)
2. Go to [`register.php`](register.php:1) to create your admin account
3. Or manually create the admin user:
```sql
INSERT INTO users (first_name, last_name, email, password_hash, role)
VALUES ('Admin', 'User', 'admin@school.cm',
        '$2y$10$YourHashedPasswordHere', 'admin');
```

#### Issue 3: Password Verification Failed
**Symptoms:** "Invalid email or password" error

**Solution:**
1. Make sure you're using the password you set during registration
2. If you forgot your password, you may need to delete the user and register again:
```sql
DELETE FROM users WHERE email = 'your@email.com';
```
3. Then go to [`register.php`](register.php:1) to create a new account

#### Issue 4: API Endpoint Not Working
**Symptoms:** "An error occurred. Please check your connection" error

**Solution:**
1. Check that [`api/login.php`](api/login.php:1) exists and is readable
2. Verify the file permissions (should be 644)
3. Check browser console for JavaScript errors (F12)
4. Ensure the path in [`login.php`](login.php:182) is correct:
```javascript
fetch('api/login.php', {
```

#### Issue 5: Session/LocalStorage Issues
**Symptoms:** Login succeeds but redirects back to login page

**Solution:**
1. Clear browser cookies and localStorage
2. Check browser console for errors (F12)
3. Verify [`index.php`](index.php:1) is loading [`assets/js/app.js`](assets/js/app.js:1)
4. Check that [`checkAuth()`](assets/js/app.js:11) function is working

### Creating Your Admin Account

The system now uses a registration-based approach instead of default credentials:

1. **Run [`setup.php`](setup.php:1)** - This creates the database tables and sample data
2. **Go to [`register.php`](register.php:1)** - Create your admin account with your own credentials
3. **Login at [`login.php`](login.php:1)** - Use the email and password you set during registration

### Registration Features

The [`register.php`](register.php:1) page includes:
- ✓ First name and last name fields
- ✓ Email validation
- ✓ Password with strength indicator
- ✓ Password confirmation
- ✓ Real-time password strength feedback
- ✓ Automatic redirect to login after successful registration

### Manual Database Check

You can also check the database directly using phpMyAdmin or MySQL CLI:

```sql
-- Check if database exists
SHOW DATABASES LIKE 'qr_attendance';

-- Check if users table exists
USE qr_attendance;
SHOW TABLES LIKE 'users';

-- Check all users
SELECT id, first_name, last_name, email, role FROM users;

-- Check password hash for a specific user
SELECT password_hash FROM users WHERE email = 'your@email.com';
```

### Testing the API Directly

You can test the login API using curl or Postman:

```bash
curl -X POST http://localhost/QRCODE_SYS/api/login.php \
  -d "email=your@email.com" \
  -d "password=yourpassword"
```

Expected response:
```json
{
  "success": true,
  "message": "Login successful",
  "user": {
    "id": 1,
    "first_name": "Your",
    "last_name": "Name",
    "email": "your@email.com",
    "role": "admin",
    "photo_path": null
  }
}
```

### Testing Registration API

You can also test the registration API:

```bash
curl -X POST http://localhost/QRCODE_SYS/api/register.php \
  -d "firstName=John" \
  -d "lastName=Doe" \
  -d "email=john@example.com" \
  -d "password=securepass123"
```

Expected response:
```json
{
  "success": true,
  "message": "Account created successfully",
  "user": {
    "id": 1,
    "first_name": "John",
    "last_name": "Doe",
    "email": "john@example.com",
    "role": "admin",
    "photo_path": null
  }
}
```

### Security Notes

⚠️ **Important:** After successful setup:
1. Delete [`setup.php`](setup.php:1), [`diagnostic.php`](diagnostic.php:1), and [`test_login.php`](test_login.php:1)
2. Update database credentials in [`config/database.php`](config/database.php:1)
3. Enable HTTPS in production (uncomment lines 5-6 in [`.htaccess`](.htaccess:5))
4. Use a strong password when registering your admin account
5. Consider implementing email verification for registration in production

### Still Having Issues?

If you're still unable to login after trying these steps:

1. Check PHP error logs: `C:\xampp\php\logs\php_error_log` (for XAMPP)
2. Check Apache error logs: `C:\xampp\apache\logs\error.log`
3. Enable error reporting in PHP temporarily:
```php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
```
4. Check browser console (F12) for JavaScript errors
5. Verify all files are in the correct directory structure
6. Make sure you've registered an account at [`register.php`](register.php:1) before trying to login

### File Structure Verification

Ensure your files are organized like this:
```
QRCODE_SYS/
├── api/
│   ├── login.php
│   └── register.php
├── assets/
│   └── js/
│       └── app.js
├── config/
│   └── database.php
├── database/
│   └── schema.php
├── index.php
├── login.php
├── register.php
├── setup.php
└── .htaccess
```

### Contact Support

If none of these solutions work, please provide:
1. Output from [`diagnostic.php`](diagnostic.php:1)
2. Output from [`test_login.php`](test_login.php:1)
3. Browser console errors (F12)
4. PHP/Apache error logs
5. Screenshot of any error messages you see
