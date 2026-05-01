@echo off
echo ========================================
echo RollCall - Cameroon Education System
echo Database Migration Script
echo ========================================
echo.

echo Starting migration...
echo.

php database\migrate_cameroon_system.php

echo.
echo ========================================
echo Migration Complete!
echo ========================================
echo.
echo Next Steps:
echo 1. Open your browser
echo 2. Go to: http://localhost/QRCODE_SYS
echo 3. Login as Super Admin:
echo    Email: superadmin@rollcall.com
echo    Password: SuperAdmin@2024
echo.
echo 4. Create your first school
echo 5. Create school admin
echo 6. School admin can then manage their school
echo.
pause
