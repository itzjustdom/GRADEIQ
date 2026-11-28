# GradeIQ — Progress Summary

- **Date:** 28 November 2026
- **Version:** 1.0, in development · `main` branch, commit `fca72b9`
- **Setup and tests:** see [README.md](../README.md)

GradeIQ is a web application that helps students at Hungarian universities track their grades and credits. Students enter their semesters and courses, and GradeIQ calculates their credit-weighted averages, their credits, and how they stand against a goal average they choose. This summary covers what is built, how it has been tested, and what remains.

## 1. Completed functionality

**Accounts and security**
- Registration and login with hashed passwords (`password_hash`), a new session ID at every login, and an HttpOnly session cookie.
- Every course, semester and goal is checked against the logged-in user before it is shown or changed.
- Every form redirects after saving (Post/Redirect/Get), so Back and Refresh never resend it.
- User-entered text is escaped before it is displayed.

**Semesters and courses**
- Students add semesters and open each one on its own page. The newest semester is the current one.
- Students add, edit and delete courses on the Hungarian 1–5 scale (*jeles* 5 … *elégtelen* 1).
- **Courses in progress ("Not Yet"):** a course can be added before its grade is known. It never affects a final number and can be graded later in its own row.

**Calculations**
- **Semester average** and **overall average** across all semesters. Both are credit-weighted and leave failed courses (grade 1) out, following the national weighted-average definition (87/2015 Vhr. 57. § (3)). The overall average is never an average of semester averages.
- **Credits earned:** only passed courses (grades 2–5) earn credits.
- **Failed this semester** and **still to pass**, shown as separate figures.
- Values are calculated exactly and rounded to 2 decimals only on screen.
- With nothing to average, the app shows "No graded credits yet" instead of 0.00.

**Input validation**
- Grades must be whole numbers from 1 to 5. Anything else is refused, never silently changed.
- Course credits must be whole numbers from 0 to 99. Values from 31 to 99 are saved only after an "Are you sure?" confirmation, which is bound to the exact number entered.
- Courses worth 0 credits are accepted and do not change any average.
- Blank course and semester names are refused.

**Goal**
- One goal average per semester is saved in the database. It is compared with the overall average and shown as "At or above your goal" or "Below your goal so far".

**Interface**
- Three areas: a Dashboard (overall standing, current semester, goal), a Semesters list, and a page per semester.
- Works on phones, tablets and desktops, in light and dark mode. Statuses are shown with text and icons, not colour alone.

**Database**
- Foreign keys with cascading deletes, so deleting a semester removes its courses and goal.
- One goal per semester, enforced by the database.
- Columns and a table already prepared for the next features: academic year and half, the current semester, finished semesters entered as totals, and retake links.

## 2. Testing

**Automated tests** (`test/calc_test.php`): **50 tests, all passing** (run 28 November 2026). Most were written before the change they check, and failed until it was made.

| Area | Tests |
|---|---|
| Averages: failed courses left out, overall across semesters, exact values | 4 |
| Credits earned | 3 |
| "No average" instead of 0.00 | 2 |
| Grade validation (1–5) | 7 |
| Credit validation (0–99) and the 31–99 confirmation | 17 |
| 0-credit courses | 5 |
| Courses in progress ("Not Yet") | 12 |

**Manual tests:** 143 checks recorded in the running application, with their steps and results, in [TEST_PASSED.md](TEST_PASSED.md). All use synthetic accounts and a separate test database. On 28 November every earlier finding was tested again in the new interface rather than assumed fixed; layouts were measured at 320, 375, 667 and 768 px wide in desktop Chrome.

**Known failures** ([TEST_FAILURES.md](TEST_FAILURES.md)): 35 findings from the original 0.0 testing and later work.

| Status | Count | IDs |
|---|---|---|
| Resolved and verified | 26 | F-01, F-02, F-03, F-06, F-07, F-08, F-09, F-10, F-11, F-15, F-16, F-17, F-18, F-19, F-20, F-21, F-24, F-25, F-27, F-28, F-29, F-30, F-31, F-32, F-33, F-34 |
| Broken control removed, feature planned | 1 | F-05 ("Remember me") |
| No longer applicable (US scale hidden) | 4 | F-13, F-14, F-22, F-26 |
| Open | 4 | F-04 (two placeholder links on the Creator page), F-12 (no grade history), F-23 (emoji saved as "????"), F-35 (credits typed as "3.0" refused) |

Also open: S-11 (help pages describe features not built yet; confirmed), S-10 (no CSRF tokens on forms) and S-14 (database connection errors shown to visitors; not yet tested).

## 3. Remaining tasks

**Grade engine**
- Semesters ordered by academic year and half, with the student choosing the current semester.
- Finished semesters entered as totals copied from Neptun, for students who start in a later year.
- Failed courses: linking a retake to the failure, and marking a failure as "Passed later" or "Won't retake".
- **Goal planning:** the range of averages still reachable this semester, and the grades needed to reach the goal.
- A Final, In progress or Projection label on every number.

**Fixes and checks**
- Update the Guide, About and landing pages so they describe only what is built (S-11), and fill in the Creator page links (F-04).
- Fix F-23 (emoji in names), F-35 (credits typed as "3.0"), S-14 and S-10.
- "Forgot password?" and "Remember me" (F-04, F-05).

**Evaluation:** 5–8 students try the application with synthetic data, and their findings are recorded.

## 4. Limitations

- Supports the Hungarian 1–5 scale only.
- Not connected to Neptun: students enter their own data.
- Rules that differ between universities (rounding, pass/fail courses) follow the national definition and are labelled "Check your TVSZ" in the app. They are not confirmed for any specific institution.
- Tested on Windows in Chrome; macOS and other browsers are not tested yet.
