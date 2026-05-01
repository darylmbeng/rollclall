# RollCall - Project Structure Guide

## 📁 Folder Organization

```
QRCODE_SYS/
├── public/                          # Public assets (CSS, JS, Images)
│   ├── css/                         # All stylesheets
│   │   ├── auth.css                # Authentication pages (login/register)
│   │   ├── dashboard.css           # Admin dashboard styles
│   │   ├── supervisor-dashboard.css # Supervisor dashboard styles
│   │   ├── super-admin.css         # Super admin dashboard styles
│   │   └── super-admin-register.css # Super admin registration styles
│   │
│   ├── js/                          # All JavaScript files
│   │   ├── auth.js                 # Authentication logic
│   │   ├── super-admin.js          # Super admin dashboard logic
│   │   ├── super-admin-register.js # Super admin registration logic
│   │   ├── supervisor-dashboard.js # Supervisor dashboard logic
│   │   └── dashboard.js            # Admin dashboard logic (existing)
│   │
│   └── images/                      # Images and icons
│
├── views/                           # HTML templates
│   ├── super-admin-dashboard.php   # Super admin dashboard HTML
│   └── [other view files]
│
├── api/                             # API endpoints
│   ├── login.php
│   ├── register.php
│   ├── super_admin_register.php
│   ├── upload_super_admin_photo.php
│   ├── change_super_admin_password.php
│   └── [other API files]
│
├── config/                          # Configuration
│   └── database.php
│
├── database/                        # Database files
│   └── schema.php
│
├── uploads/                         # User uploads
│   ├── photos/
│   ├── school_logos/
│   └── super_admin_photos/
│
├── assets/                          # Legacy assets (to be migrated)
│   └── js/
│       └── app.js
│
# Entry Points (Root Level)
├── auth.php                         # Login/Register page
├── dashboard.php                    # Admin dashboard
├── supervisor_dashboard.php         # Supervisor dashboard
├── super_admin_dashboard.php        # Super admin dashboard
├── super_admin_register.php         # Super admin registration
└── [other root files]
```

## 🔗 File Linking Pattern

### CSS Linking
```html
<link rel="stylesheet" href="public/css/auth.css">
<link rel="stylesheet" href="public/css/dashboard.css">
<link rel="stylesheet" href="public/css/supervisor-dashboard.css">
<link rel="stylesheet" href="public/css/super-admin.css">
<link rel="stylesheet" href="public/css/super-admin-register.css">
```

### JavaScript Linking
```html
<script src="public/js/auth.js"></script>
<script src="public/js/dashboard.js"></script>
<script src="public/js/supervisor-dashboard.js"></script>
<script src="public/js/super-admin.js"></script>
<script src="public/js/super-admin-register.js"></script>
```

## 📄 Current Files Organized

### 1. Authentication (auth.php)
- **CSS**: `public/css/auth.css`
- **JS**: `public/js/auth.js`
- **Functions**: Login, Register, Password toggle, Language selection

### 2. Admin Dashboard (dashboard.php)
- **CSS**: `public/css/dashboard.css`
- **JS**: `assets/js/app.js` (existing - to be migrated to `public/js/dashboard.js`)
- **Features**: Academic management, Student management, Attendance, Settings

### 3. Supervisor Dashboard (supervisor_dashboard.php)
- **CSS**: `public/css/supervisor-dashboard.css`
- **JS**: `public/js/supervisor-dashboard.js`
- **Features**: Dashboard, Classes, Attendance, Reports, Settings

### 4. Super Admin Dashboard (super_admin_dashboard.php)
- **CSS**: `public/css/super-admin.css`
- **JS**: `public/js/super-admin.js`
- **View**: `views/super-admin-dashboard.php`
- **Features**: Overview, Secret Codes, Settings with photo upload

### 5. Super Admin Registration (super_admin_register.php)
- **CSS**: `public/css/super-admin-register.css`
- **JS**: `public/js/super-admin-register.js`
- **Features**: Two-step registration, Secret code verification

## ✅ Benefits of This Structure

1. **Separation of Concerns** - HTML, CSS, JS are separate
2. **Easy Maintenance** - Find files quickly by feature
3. **Reusability** - CSS/JS can be shared across pages
4. **Scalability** - Easy to add new pages/features
5. **Performance** - Better browser caching
6. **Clean Code** - No mixed languages in one file
7. **Professional** - Industry-standard structure

## 🚀 How to Add New Pages

1. Create view file: `views/new-page.php`
2. Create CSS file: `public/css/new-page.css`
3. Create JS file: `public/js/new-page.js`
4. Create entry point: `new_page.php`
5. Link CSS and JS in the view file

Example:
```php
<?php
session_start();
// Auth checks here
include 'views/new-page.php';
?>
```

## 📋 CSS Files Summary

| File | Purpose | Size |
|------|---------|------|
| auth.css | Login/Register styling | ~3KB |
| dashboard.css | Admin dashboard styling | ~4KB |
| supervisor-dashboard.css | Supervisor dashboard styling | ~5KB |
| super-admin.css | Super admin dashboard styling | ~4KB |
| super-admin-register.css | Super admin registration styling | ~3KB |

## 📋 JavaScript Files Summary

| File | Purpose | Functions |
|------|---------|-----------|
| auth.js | Authentication logic | Login, Register, Password toggle |
| dashboard.js | Admin dashboard logic | Menu, Content loading |
| supervisor-dashboard.js | Supervisor dashboard logic | Classes, Attendance, Reports |
| super-admin.js | Super admin dashboard logic | Sections, Photo upload, Password change |
| super-admin-register.js | Registration logic | Step 1, Step 2, Validation |

## 🔄 Migration Checklist

- [x] Extract CSS from auth.php → public/css/auth.css
- [x] Extract JS from auth.php → public/js/auth.js
- [x] Extract CSS from dashboard.php → public/css/dashboard.css
- [x] Extract CSS from supervisor_dashboard.php → public/css/supervisor-dashboard.css
- [x] Extract JS from supervisor_dashboard.php → public/js/supervisor-dashboard.js
- [x] Extract CSS from super_admin_dashboard.php → public/css/super-admin.css
- [x] Extract JS from super_admin_dashboard.php → public/js/super-admin.js
- [x] Extract CSS from super_admin_register.php → public/css/super-admin-register.css
- [x] Extract JS from super_admin_register.php → public/js/super-admin-register.js
- [ ] Update all PHP files to link new CSS/JS files
- [ ] Test all pages for functionality
- [ ] Remove inline styles from PHP files

## 📝 Notes

- All CSS files use consistent color variables
- All JS files follow consistent naming conventions
- Bootstrap 5 is used as the base framework
- Bootstrap Icons are used for all icons
- Responsive design is implemented in all CSS files
- All files are minified-ready for production
