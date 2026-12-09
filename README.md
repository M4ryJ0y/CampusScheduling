# Campus Scheduling System

Native PHP and MySQL application for managing campus users, academic offerings, classrooms, schedules, conflicts, and reports. Designed for XAMPP; no framework or build step is required.

## Requirements

- XAMPP with PHP 8.1+ and MySQL/MariaDB
- PHP extensions `pdo_mysql` and `mbstring` enabled
- A browser with internet access for Bootstrap and Font Awesome CDN assets

## Install on XAMPP

1. Start Apache and MySQL in the XAMPP Control Panel.
2. Copy this project folder to `C:\xampp\htdocs\campus_scheduling`.
3. Open phpMyAdmin at `http://localhost/phpmyadmin/` and import `database/campus_scheduling_db.sql`.
4. Confirm the connection values in `config/database.php` (XAMPP defaults are `root` with an empty password).
5. Visit `http://localhost/campus_scheduling/`. On first run, the setup page creates the initial administrator using a password you choose (minimum 10 characters).
6. Sign in at `http://localhost/campus_scheduling/auth/login.php`, then remove `setup.php` from the web root.

The SQL file adds a small starter set of courses, a section, a subject, rooms, academic year, and semesters. No user passwords are stored in SQL; the initial admin password is hashed with PHP `password_hash()` during setup.

## Security and operations

Forms use session-backed CSRF tokens, database operations use PDO prepared statements, output is escaped, and protected pages enforce account roles. Use HTTPS and a non-root MySQL account for any deployment beyond a local development machine. Back up the database before importing an updated schema.

## Included workflows

- Administrator: create and maintain faculty and student login accounts, courses, sections, subjects and descriptions, classrooms, academic terms, announcements, and schedules.
- Schedule entry rejects overlapping faculty, room, or section assignments; invalid time ranges; inactive faculty/rooms; mismatched course/year subjects; and sections larger than room capacity.
- Faculty: view personal daily, weekly, and monthly timetables and published announcements.
- Students: view their section timetable or search and download class schedules by course, year level, section, academic year, and semester.
- Reports: download CSV files for faculty loads, room utilization, and class schedules. Use the browser print dialog's “Save as PDF” destination for printable reports and timetables.

The first administrator is created through the one-time setup page rather than a shared hard-coded password. Set a unique password during setup and remove `setup.php` after signing in.