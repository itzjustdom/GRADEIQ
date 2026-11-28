# GradeIQ

A grade tracker for students at Hungarian universities. Add your semesters and courses, enter each grade when it arrives, and see your credit-weighted average, your credits, and how you stand against the goal you choose.

Started as a thesis project (version 0.0) and being upgraded to 1.0. In development, not deployed. GradeIQ is not an official record and is not connected to Neptun.

## Features

**Accounts**
- Register and log in. Passwords are hashed, and the session ID changes at login.
- Settings: username, email, password, default credits for new courses, and light or dark appearance.

**Semesters and courses**
- Add semesters and open each one on its own page. The newest semester is the current one.
- Add, edit and delete courses on the Hungarian 1–5 scale: *jeles* 5, *jó* 4, *közepes* 3, *elégséges* 2, *elégtelen* 1 (failed).
- **Not Yet:** a course can be added before its grade is known. It shows as *In progress*, never changes a final number, and can be graded later in its own row.
- Input checks:
  - grades are whole numbers 1–5 only
  - credits are whole numbers 0–99, and 31–99 need an "Are you sure?" confirmation
  - blank names are refused

**Calculations**
- Semester average and overall average across all semesters, both credit-weighted. Failed courses (grade 1) are left out, following the national weighted-average definition (87/2015 Vhr. 57. § (3)).
- Credits earned, credits failed this semester, and credits still to pass.
- Values are calculated exactly and rounded to 2 decimals only on screen.
- With no graded credits, the app says "No graded credits yet" instead of showing 0.00.

**Goal**
- One saved goal average for the current semester, compared with the overall average ("At or above your goal" / "Below your goal so far").

**Interface**
- Dashboard, Semesters list and a page per semester.
- Works on phones, tablets and desktops, in light and dark mode.

> Rules that can differ between universities (how failed and pass/fail courses count, rounding) are marked **Check your TVSZ** in the app. They follow the national definition and are not confirmed for any specific institution.

**Planned, not built yet:** semesters by academic year and half, choosing the current semester, finished semesters entered as totals from Neptun, linking a retake to a failed course, and goal planning (the possible range and the grades needed to reach a goal).

## Tech

PHP 8 (no framework) · MariaDB · HTML, CSS, JavaScript · XAMPP (Apache)

## Files

| Path | What it is |
|---|---|
| `gpa/` | The app: pages, form handlers, styles and scripts |
| `gpa/bootstrap.php` | Shared code: session, database connection, grade and credit calculations, input checks, login checks |
| `gpa/course_actions.php` | Add, edit and delete a course (shared by the Dashboard and the semester page) |
| `gpa/partials/` | Shared page parts: sidebar, phone tab bar, course list |
| `gpa/assets/` | Stylesheets (`css/`, entry point `main.css`) and `enhance.js` |
| `gpa/config.php` | Database settings. **Not in the repository**; you create it (see Setup) |
| `gradeiq_schema.sql` | Current database structure (no data) |
| `gradeiq_sanitized.sql` | Original 0.0 structure, kept as a baseline |
| `test/calc_test.php` | Automated tests for the calculations and input checks |
| `docs/` | Plan, decisions, test reports, fix records and research |

## Setup

1. Install [XAMPP](https://www.apachefriends.org/) with PHP 8 and start **Apache** and **MySQL**.
2. Clone or download this repository.
3. In phpMyAdmin, create a database (for example `gradeiq`, collation `utf8mb4_general_ci`) and import `gradeiq_schema.sql` into it (**Import** tab).
4. Copy the `gpa/` folder into XAMPP's `htdocs` folder (on Windows, `C:\xampp\htdocs\`).
5. Create `htdocs/gpa/config.php` with your database settings. On a fresh XAMPP install: host `localhost`, user `root`, empty password.

   ```php
   <?php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'gradeiq');
   define('DB_USER', 'root');
   define('DB_PASS', '');

   require_once __DIR__ . '/bootstrap.php';
   ```

   If MySQL runs on a port other than 3306, add it to the host, for example `'127.0.0.1;port=3307'`.
6. Open `http://localhost/gpa/index.html` and create an account. Your first semester is created for you.

Tested on Windows with XAMPP (PHP 8.2, MariaDB 10.4). macOS has not been tested yet.

## Running the tests

From the repository folder:

```
C:\xampp\php\php.exe test\calc_test.php
```

On other systems, run `php test/calc_test.php` with your PHP 8 installation. Each line reports `PASS` or `FAIL` with the expected and actual value. The test file only loads `gpa/bootstrap.php`; it needs no database.

## Data and privacy

- `gpa/config.php` is git-ignored and never committed.
- All testing uses synthetic accounts and data in a separate test database.
