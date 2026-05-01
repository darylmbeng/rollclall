# QR Code Attendance System - Cameroon Education System

A comprehensive QR code-based attendance system designed for secondary schools in Cameroon, following the Cameroon education system structure.

## Features

### For Administrators (Principal, Vice Principal)
- **School Year Management**: Register and manage academic school years
- **Class Management**: Create and manage classes with subjects
- **Student Registration**: Register students with automatic QR code generation
- **Teacher Management**: Register teachers with photo verification
- **ID Card Printing**: Generate and print student ID cards with QR codes
- **Attendance Reports**: View and download attendance reports in PDF format
- **Notifications**: Receive attendance notifications from teachers

### For Teachers
- **Period Management**: Start and manage teaching periods
- **QR Code Scanning**: Scan student ID cards using device camera (front/back)
- **Real-time Attendance**: View attendance with green ticks (present) and red X (absent)
- **Attendance Validation**: System enforces attendance only during active periods
- **PDF Reports**: Generate attendance reports with specific naming format (e.g., `6a_english_attendance.pdf`)
- **Send to Admin**: Directly send attendance reports to administrators

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **UI Framework**: Bootstrap 5
- **PDF Generation**: TCPDF
- **QR Code**: QRCode.js

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (for dependency management)

### Setup Instructions

1. **Clone or download the project**
   ```bash
   cd QRCODE_SYS
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Configure database**
   - Create a MySQL database named `qr_attendance`
   - Update database credentials in `config/database.php`

4. **Run database schema**
   ```bash
   php database/schema.php
   ```

5. **Set up file permissions**
   ```bash
   chmod -R 755 uploads/
   ```

6. **Configure web server**
   - Point your web server to the project directory
   - Ensure PHP is properly configured

7. **Access the application**
    - Open your browser and navigate to `http://localhost/QRCODE_SYS`
    - Run `setup.php` to create database tables
    - Go to `register.php` to create your admin account
    - Login with your credentials at `login.php`

## Database Schema

The system uses the following main tables:

- **users**: Admin and teacher accounts
- **school_years**: Academic school years
- **classes**: School classes
- **subjects**: Available subjects
- **class_subjects**: Subject assignments to classes and teachers
- **students**: Student records with QR codes
- **periods**: Teaching periods
- **attendance**: Attendance records
- **notifications**: System notifications

## Usage

### Getting Started

1. **Run Setup**: Open `setup.php` in your browser to initialize the database tables
2. **Create Admin Account**: Go to `register.php` to create your admin account with your own credentials
3. **Login**: Use the email and password you set during registration at `login.php`
4. **Delete Setup File**: Remove `setup.php` after initial setup for security

### Admin Workflow

1. **Register School Year**: Create a new academic year
2. **Create Classes**: Add classes for the school year
3. **Register Teachers**: Add teachers with their subjects and photos (4x4)
4. **Register Students**: Add students with photos (automatic QR generation)
5. **Print ID Cards**: Generate and print student ID cards with QR codes
6. **Monitor Attendance**: View attendance reports and notifications

**Note**: Admin accounts can be created through the registration page. Teachers and students must still be registered by the admin through the admin dashboard. This ensures only authorized personnel have access to the system.

### Teacher Workflow

1. **Login**: Use credentials provided by the admin
2. **Start Period**: Begin a teaching period
3. **Scan QR Codes**: Students scan their ID cards using device camera
4. **View Attendance**: Real-time attendance list with status indicators
5. **Generate Report**: Create PDF attendance report
6. **Send to Admin**: Submit attendance to administrators

## Security Features

- Password hashing using PHP's password_hash()
- Prepared statements to prevent SQL injection
- Role-based access control (admin/teacher)
- Session management
- File upload validation

## File Structure

```
QRCODE_SYS/
├── api/                    # API endpoints
│   ├── login.php
│   ├── register.php
│   ├── dashboard_stats.php
│   ├── school_years.php
│   ├── classes.php
│   ├── students.php
│   ├── teachers.php
│   ├── periods.php
│   ├── active_periods.php
│   ├── period_students.php
│   ├── process_qr.php
│   ├── generate_attendance_pdf.php
│   ├── send_attendance.php
│   └── reports.php
├── assets/
│   └── js/
│       └── app.js         # Main JavaScript application
├── config/
│   └── database.php       # Database configuration
├── database/
│   └── schema.php         # Database schema
├── uploads/
│   └── photos/            # Uploaded photos
├── composer.json           # PHP dependencies
├── index.php              # Main application
├── login.php              # Login page
├── register.php           # Admin registration page
├── setup.php              # Database setup script
└── README.md              # This file
```

## PDF Report Naming Convention

Attendance reports follow the format: `{class_name}_{subject_name}_attendance.pdf`

Example: `6a_english_attendance.pdf`

## Camera Support

The system supports both front and back cameras for QR code scanning:
- Automatically detects available cameras
- Falls back to default camera if specific camera not available
- Works on laptops, tablets, and mobile devices

## Period Validation

The system enforces strict attendance timing:
- Attendance can only be taken during active periods
- Error message: "Unable to take attendance, period has passed"
- Period status: scheduled → active → completed

## Backup and Recovery

Regular database backups are recommended:
```bash
mysqldump -u root -p qr_attendance > backup_$(date +%Y%m%d).sql
```

## Support

For issues or questions, please contact the development team.

## License

This project is proprietary software for use in Cameroon secondary schools.

## Credits

Developed for the Cameroon Education System
QR Code Attendance System © 2024