# Project Structure Guide

## Folder Organization

```
QRCODE_SYS/
├── public/                          # Public assets
│   ├── css/                         # Stylesheets
│   │   ├── super-admin.css         # Super admin dashboard styles
│   │   └── [other CSS files]
│   ├── js/                          # JavaScript files
│   │   ├── super-admin.js          # Super admin dashboard scripts
│   │   └── [other JS files]
│   └── images/                      # Images and icons
│
├── views/                           # View templates
│   ├── super-admin-dashboard.php   # Super admin dashboard HTML
│   └── [other view files]
│
├── src/                             # Source code (controllers, helpers)
│   ├── Controllers/
│   ├── Helpers/
│   └── [other source files]
│
├── api/                             # API endpoints
│   ├── manage_super_admin_codes.php
│   ├── upload_super_admin_photo.php
│   ├── change_super_admin_password.php
│   └── [other API files]
│
├── config/                          # Configuration files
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
├── super_admin_dashboard.php        # Main entry point (includes view)
├── auth.php
├── login.php
├── register.php
└── [other root files]
```

## File Organization Pattern

### 1. CSS Files (public/css/)
- Keep all stylesheets in `public/css/`
- Name files by feature: `super-admin.css`, `auth.css`, `dashboard.css`
- Link in HTML: `<link rel="stylesheet" href="public/css/super-admin.css">`

### 2. JavaScript Files (public/js/)
- Keep all scripts in `public/js/`
- Name files by feature: `super-admin.js`, `auth.js`, `dashboard.js`
- Link in HTML: `<script src="public/js/super-admin.js"></script>`

### 3. View Files (views/)
- Keep HTML templates in `views/`
- Name files descriptively: `super-admin-dashboard.php`, `auth-login.php`
- Include views in main PHP files using: `include 'views/filename.php';`

### 4. Entry Points (Root)
- Main entry files stay in root: `super_admin_dashboard.php`, `auth.php`
- These files handle session/auth checks and include the view

## Example: Super Admin Dashboard

### File Structure:
```
super_admin_dashboard.php          (Entry point - handles auth)
├── views/super-admin-dashboard.php (HTML template)
├── public/css/super-admin.css      (Styles)
└── public/js/super-admin.js        (JavaScript)
```

### super_admin_dashboard.php (Entry Point):
```php
<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'super_admin') {
    header('Location: auth.php');
    exit();
}
include 'views/super-admin-dashboard.php';
?>
```

### views/super-admin-dashboard.php (HTML):
```html
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="public/css/super-admin.css">
</head>
<body>
    <!-- HTML content -->
    <script src="public/js/super-admin.js"></script>
</body>
</html>
```

### public/css/super-admin.css:
```css
/* All CSS styles */
```

### public/js/super-admin.js:
```javascript
// All JavaScript functions
```

## Benefits of This Structure

✅ **Separation of Concerns** - HTML, CSS, JS are separate
✅ **Easy Maintenance** - Find files quickly
✅ **Reusability** - CSS and JS can be shared across pages
✅ **Scalability** - Easy to add new pages/features
✅ **Performance** - CSS/JS can be cached by browsers
✅ **Clean Code** - No mixed languages in one file

## How to Add New Pages

1. Create view file: `views/new-page.php`
2. Create CSS file: `public/css/new-page.css`
3. Create JS file: `public/js/new-page.js`
4. Create entry point: `new_page.php` (includes the view)
5. Link CSS and JS in the view file

## Current Implementation

✅ Super Admin Dashboard is now organized:
- Entry: `super_admin_dashboard.php`
- View: `views/super-admin-dashboard.php`
- CSS: `public/css/super-admin.css`
- JS: `public/js/super-admin.js`
