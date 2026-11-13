# GradeIQ

A GPA tracker for students: organise courses into semesters, record grades, and see your GPA and what you need to reach a target.

Started as a thesis project (version 0.0); being upgraded to 1.0. In development, not yet deployed.

## Features
- Register and log in (hashed passwords)
- Semesters with subjects, credits and grades
- Weighted GPA per semester
- Target GPA with the grade needed to reach it
- US 4.0 and Hungarian 1–5 grading
- Settings: grading system, account details, password, default credits

> Grade scales and rounding are not yet confirmed against an official grading policy.

## Tech
PHP 8 (no framework) · MariaDB · HTML/CSS · XAMPP (Apache)

## Files

| Path | What it is |
|---|---|
| `gpa/` | The app: pages, form handlers, styles |
| `gpa/bootstrap.php` | Shared code: session, database connection, GPA functions, login checks |
| `gpa/config.php` | Database settings. **Not in the repository.** |
| `gradeiq_schema.sql` | Current database structure (no data) |
| `gradeiq_sanitized.sql` | Original 0.0 structure, kept as a baseline |
| `docs/` | Test reports, fix records, research, plans |

## Setup
1. Install XAMPP; start Apache and MySQL.
2. Create a database and import `gradeiq_schema.sql` (phpMyAdmin → Import).
3. Copy the `gpa/` folder into `C:\xampp\htdocs\`. 
4. Create `C:\xampp\htdocs\gpa\config.php` with your database settings 
      (on a fresh XAMPP install: host `localhost`, user `root`, empty password):

   ```php
   <?php
   define('DB_HOST', 'your-host');
   define('DB_NAME', 'your-database');
   define('DB_USER', 'your-user');
   define('DB_PASS', 'your-password');

   require_once __DIR__ . '/bootstrap.php';
   ```
5. Open `http://localhost/gpa/index.html`.