# QR Code Attendance System - Setup Guide

## Issue Fixed
The system was trying to access a `sections` table that didn't exist in the database, causing "section not found" errors and preventing classes, subjects, and students from loading.

## Solution Implemented

### 1. Database Schema Updated
- Added `sections` table to store school sections (English/French)
- Added `schools` table for multi-school support
- Updated `classes`, `users`, `school_years`, and `students` tables with `school_id` and `section_id` foreign keys
- Updated `attendance` table to use `attendance_status` instead of `status`

### 2. New Files Created
- **database/schema.php** - Updated with new table structure
- **api/academic_management.php** - API for managing sections, classes, subjects, and students
- **api/setup_sections.php** - API endpoint for initializing sections
- **init_sections.php** - Web interface for setting up sections

### 3. Dashboard Updates
- Added "Sections" menu item in Academic Management section
- Added section management functions to app.js
- All academic management functions now properly handle sections

## How to Use

### Step 1: Run Database Setup
1. Open your browser and navigate to: `http://localhost/QRCODE_SYS/setup.php`
2. This will create all database tables with the new schema

### Step 2: Initialize Sections
1. After login, navigate to: `http://localhost/QRCODE_SYS/init_sections.php`
2. Select your school's education type:
   - **Anglophone**: Creates "English Section"
   - **Francophone**: Creates "French Section"
   - **Bilingual**: Creates both "English Section" and "French Section"
3. Click "Create Sections"

### Step 3: Create Academic Years
1. Go to Dashboard → Academic Management → Academic Years
2. Click "Add School Year"
3. Enter year, start date, and end date

### Step 4: Create Classes
1. Go to Dashboard → Academic Management → Classes
2. Click "Add Class"
3. Select section, class name, level, and school year
4. Classes will be grouped by section automatically

### Step 5: Add Subjects
1. Go to Dashboard → Academic Management → Subjects
2. Click "Add Subject to Class"
3. Select class, subject name, and teacher

### Step 6: Register Students
1. Go to Dashboard → Student Management → Students
2. Click "Add Student"
3. Enter student details and select class
4. Students will be grouped by section

## Features Now Working

✅ Sections Management - Create and manage school sections
✅ Classes Management - Create classes within sections
✅ Subjects Management - Assign subjects to classes with teachers
✅ Students Management - Register students with automatic QR code generation
✅ Student ID Cards - Print ID cards with QR codes
✅ Attendance Reports - View submitted attendance reports
✅ Supervisors Management - Manage school supervisors
✅ School Profile - View and manage school information

## Database Structure

### Sections Table
- Stores school sections (English/French)
- Linked to schools for multi-school support
- Classes are organized within sections

### Classes Table
- Now includes `section_id` to group classes by section
- Includes `school_id` for multi-school support
- Maintains relationship with school years and teachers

### Students Table
- Now includes `school_id` for multi-school support
- Linked to classes which are linked to sections
- Automatic QR code generation on registration

## Troubleshooting

### "Section not found" Error
- Run `init_sections.php` to create sections for your school
- Ensure you've selected the correct education type

### Classes/Subjects/Students Not Loading
- Check that sections exist for your school
- Verify that classes are assigned to sections
- Clear browser cache and reload

### QR Code Not Generating
- Ensure student has a valid class assignment
- Check that the class is linked to a section
- Verify database connection is working

## Next Steps

1. Create your academic year
2. Initialize sections for your school
3. Create classes within sections
4. Add subjects and assign teachers
5. Register students
6. Print student ID cards
7. Start taking attendance!

For more information, refer to the main README.md file.
