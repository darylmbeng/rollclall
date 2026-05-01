# Installation Guide - QR Code Attendance System

## Quick Start

### 1. Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (for dependency management)

### 2. Database Setup

#### Create MySQL Database
```sql
CREATE DATABASE qr_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### Update Database Configuration
Edit `config/database.php` and update your database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'qr_attendance');
```

### 3. Install Dependencies

```bash
composer install
```

### 4. Run Setup Script

Open your browser and navigate to:
```
http://localhost/QRCODE_SYS/setup.php
```

This will:
- Create all database tables
- Create default admin user
- Set up necessary directories
- Insert sample subjects

**Default Admin Credentials:**
- Email: admin@school.cm
- Password: admin123

**⚠️ IMPORTANT: Change the default password after first login!**

### 5. Delete Setup File

For security, delete the setup script:
```bash
rm setup.php
```

### 6. Configure Web Server

#### Apache
Ensure mod_rewrite is enabled:
```bash
a2enmod rewrite
systemctl restart apache2
```

#### Nginx
Add the following to your server block:
```nginx
location /QRCODE_SYS {
    try_files $uri $uri/ /QRCODE_SYS/index.php?$query_string;
}
```

### 7. Set File Permissions

```bash
chmod -R 755 uploads/
chmod -R 644 config/
```

## First Login

1. Navigate to `http://localhost/QRCODE_SYS/login.php`
2. Login with default admin credentials
3. Change your password immediately
4. Start setting up your school:
   - Create a school year
   - Add classes
   - Register teachers
   - Register students

## Testing the System

### Test Admin Features
1. Create a school year (e.g., 2024-2025)
2. Add a class (e.g., "6A")
3. Register a teacher with photo
4. Register a student with photo (QR code auto-generated)
5. Print student ID card

### Test Teacher Features
1. Login as a teacher
2. Start a period
3. Scan student QR codes using camera
4. View real-time attendance (green ticks for present, red X for absent)
5. Generate PDF report
6. Send report to admin

## Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify database credentials in `config/database.php`
- Ensure database exists

### Camera Not Working
- Check browser permissions
- Ensure HTTPS is enabled (required for camera access)
- Try different browser (Chrome, Firefox, Safari)

### PDF Generation Error
- Run `composer install` to install TCPDF
- Check PHP write permissions in uploads directory

### File Upload Error
- Check `upload_max_filesize` in php.ini
- Verify directory permissions
- Ensure file size is within limits

## Security Checklist

- [ ] Delete `setup.php` after installation
- [ ] Change default admin password
- [ ] Enable HTTPS in production
- [ ] Set proper file permissions
- [ ] Regular database backups
- [ ] Keep PHP and dependencies updated

## Backup Strategy

### Automated Backup (Linux)
Add to crontab:
```bash
0 2 * * * mysqldump -u root -p qr_attendance > /backups/qr_attendance_$(date +\%Y\%m\%d).sql
```

### Manual Backup
```bash
mysqldump -u root -p qr_attendance > backup.sql
```

### Restore Backup
```bash
mysql -u root -p qr_attendance < backup.sql
```

## Production Deployment

1. **Environment Variables**
   - Set `APP_ENV=production`
   - Update database credentials
   - Configure email settings

2. **Web Server Configuration**
   - Enable HTTPS with SSL certificate
   - Configure firewall rules
   - Set up reverse proxy if needed

3. **Performance Optimization**
   - Enable OPcache
   - Configure database caching
   - Use CDN for static assets

4. **Monitoring**
   - Set up error logging
   - Monitor server resources
   - Track attendance statistics

## Support

For issues or questions:
- Check the README.md for detailed documentation
- Review error logs in `logs/` directory
- Contact development team

## Next Steps

After successful installation:
1. Customize school information
2. Add all classes and subjects
3. Register all teachers and students
4. Print student ID cards
5. Train staff on system usage
6. Set up regular backup schedule

---

**QR Attendance System - Cameroon Education System**
© 2024 All Rights Reserved