# GRADEIQ 1.0 — Everything Still To Do

Created 2026-11-15 from `PLAN_1.0.md`, `TEST_FAILURES.md` and the current state of the `ui-migration` branch. **`PLAN_1.0.md` stays the guide**: this list only breaks it into tickable items. Tick with `[x]`.

**Who:** 👤 you · 🤖 Claude (only on your command) · 👥 together
**Deadline:** not set yet (see D-05). About 13 days left if it's around 28 Nov.

---

## A. Finish the new design (plan step 7) — today

- [ ] 👤 **Commit and push now**, before anything else. Six migrated pages and all deletions are uncommitted on `ui-migration`
      `git add -A gpa` → `git commit -m "Migrate public pages, auth and dashboard to new design"` → `git push -u origin ui-migration`
- [ ] 👤 `settings.php`: remove the preview bar (line ~142)
- [ ] 👤 `settings.php`: keep only the default state; remove the `.states` / `.state` wrappers and the "saved" and "error" states (lines ~182–280)
- [ ] 👤 `settings.php`: print the flash messages (`$success`, `$error`) with the design's message boxes
- [ ] 👤 `settings.php`: grading scale section shows only Hungarian unless `SHOW_US_SCALE` is `true` (keep the switch working)
- [ ] 👤 `settings.php`: links `dash.html` / `settings.html` → `.php`; Log Out → `logout.php`
- [ ] 👤 `settings.php`: add the `pageshow` reload (F-34 follow-up)
- [ ] 👤 `settings.php`: syntax check, then test all four forms + messages in Chrome
- [ ] 👤 Delete `gpa/videos/noon.mp4` (and the `videos` folder)
- [ ] 👤 Review `dash.php` yourself in the browser
- [ ] 👥 Retest every page: links between pages, login, register, all four auth error messages, flip to Register
- [ ] 👥 Rerun the F-34 checks on the new dashboard and Settings (Back/Refresh resend nothing)
- [ ] 👥 Check phone (375 px), tablet (768 px) and desktop on every page — real phone if possible
- [ ] 👥 Check dark mode and keyboard-only use on dashboard, Settings and auth
- [ ] 👥 Record the migration in `FIXED_RECORDED.md` and `TEST_PASSED.md`
- [ ] 👤 Commit and push

## B. Decisions — blocking steps 2–6

- [ ] 👤 **D-03** How failed courses count. Recommended: left out of the main average; "fails as 0" shown only in projections, labelled "GRADEIQ's view"
- [ ] 👤 **D-05** What "shipping 1.0" means and the date. Recommended: thesis-ready version, around 23 Nov
- [ ] 👤 **D-06** Total-credits field (degree progress). Recommended: yes
- [ ] 👤 **D-07** Approve database changes in `gradeiq_test`. Recommended: yes (`gradeiq` stays frozen)
- [ ] 👤 **D-08** Maximum credits per subject. Recommended: whole numbers 0–30 (check your thesis course's credits)
- [ ] 👤 F-04 / F-05: confirm "Forgot password?" and "Remember me" stay removed for 1.0 (the new login page already dropped them)
- [ ] 👤 Record each decision in `PLAN_1.0.md` §3 (you change the plan)
- [ ] 👤 Open question: does your Neptun still show *Tanulmányi átlagok* with semester credits and averages?
- [ ] 👤 Open question: which section of your TVSZ says how failed and pass/fail courses count?
- [x] Open question: commit `fb29253` — now in local history, nothing to pull

## C. Database (plan step 2) — after D-06, D-07

- [ ] 👥 Subjects can have no grade (NULL) = in progress
- [ ] 👥 Totals columns on semesters (credits earned, semester average, pass/fail credits)
- [ ] 👥 Saved goal (per student / current semester), replacing the session value (F-11)
- [ ] 👥 Total required credits on users (D-06)
- [ ] 👥 `utf8mb4` connection and tables (F-23, emoji)
- [ ] 👥 Credit limits per D-08
- [ ] 👥 Update `gradeiq_schema.sql` to match `gradeiq_test`
- [ ] 👥 Check existing test data still loads; `gradeiq` untouched

## D. Calculations (plan step 3) — after D-03 + step 2

- [ ] 👥 New functions in `bootstrap.php` replacing `calcGPA` / `neededGrade` (formulas in PLAN §5)
- [ ] 👥 Overall average across all semesters (P ÷ D), never an average of averages
- [ ] 👥 Credits earned
- [ ] 👥 Highest possible / lowest if all passed
- [ ] 👥 "Fails as 0" view (if D-03 keeps it)
- [ ] 👥 Average needed on remaining credits, shown as example whole grades
- [ ] 👥 Degree progress (D-06)
- [ ] 👥 Tests T-01 to T-12 pass and are recorded with dates

## E. Subject flow (plan step 4)

- [ ] 👥 Add a course with "Not Yet" (no grade)
- [ ] 👥 In-progress rows: enter the grade later with the 5–1 buttons + Save
- [ ] 👥 Edit row: "Not Yet" option to set a grade back
- [ ] 👥 Status chips: Completed / Failed / In progress
- [ ] 👥 Courses in progress never change a Final number

## F. Totals-only semesters (plan step 5)

- [ ] 👥 Empty semester shows the two choices (add courses / enter totals)
- [ ] 👥 Totals form with validation (pass/fail ≤ credits earned, average 1–5)
- [ ] 👥 Totals semester page; Edit Totals; Replace with Courses
- [ ] 👥 T-02 and T-09 work through the pages

## G. Goals (plan step 6)

- [ ] 👥 Summary card: overall average, possible range, goal (Final / Projection labels)
- [ ] 👥 Ruler shows the possible-range band (`--lo`, `--hi`)
- [ ] 👥 Goal saved in the database (fixes F-11)
- [ ] 👥 What's needed, replacing the fixed 15 credits (fixes U-02)
- [ ] 👥 Goal states: none / reachable / not reachable / met / missed
- [ ] 👥 "Semester finished" view and "What's Next"
- [ ] 👥 Messages after saving on the dashboard (flash, like Settings)
- [ ] 👥 New-account welcome card
- [ ] 👥 Degree progress bar or "add your total credits" prompt (T-12)
- [ ] 👥 T-03 to T-08 and T-11 work through the pages

## H. Remaining bugs (plan step 8, "Must fix")

Some may already be fixed by the new design: **retest before fixing**.

- [ ] F-09 Server accepts deleting the last semester (handler needs a count check)
- [ ] F-18 Blank semester names accepted (server side)
- [ ] F-19 Editing a subject can save a blank name (server side)
- [ ] F-23 Emoji saved as "????" (step 2)
- [ ] S-14 Database connection errors shown to visitors (`getDB()` in `bootstrap.php` prints the error)
- [ ] F-27 Dashboard unusable on phones — *likely fixed by migration, retest*
- [ ] F-28 Dashboard cut off on tablets — *likely fixed, retest*
- [ ] F-29 Landing page: Login hidden / no scroll on phones — *likely fixed, retest*
- [ ] F-30 Guide: Login button cut off on phones — *likely fixed, retest*
- [ ] F-31 Settings: Log Out unreachable on phones — *fixed once Settings is migrated, retest*
- [ ] F-01 Guide "Get Started Free" leads to a missing page — *retest*
- [ ] F-02 Footer "About" leads to a missing page — *retest*
- [ ] F-03 Creator page requests a missing stylesheet — *likely fixed (`shared.css` gone), retest*
- [ ] F-16 Hungarian labels differ between preview and reference — *dashboard now uses jeles … elégtelen, retest*
- [ ] F-17 Hungarian reference text broken — *old reference table removed, retest*
- [ ] S-11 Help text describes features the app lacks — check `guide.html` / `about.html` describe only 1.0
- [ ] F-15, U-03 — retest after steps 3–4
- [ ] Should fix if time: S-10 (CSRF tokens on forms), F-32 (login logo on phones — likely fixed)
- [ ] Record every fix in `TEST_FAILURES.md`, `TEST_PASSED.md`, `FIXED_RECORDED.md`

## I. Security and release checks

- [ ] 👤 S-13: confirm `config.php` has no login bypass (Claude can't check it)
- [ ] 👥 No database error details shown to visitors (S-14)
- [ ] 👥 No `display_errors` / debug output on pages
- [ ] 👥 Every printed name goes through `htmlspecialchars` (pages migrated so far: yes)

## J. Final checks and release (plan step 9)

- [ ] 👥 Full retest of everything (PLAN §8 definition of done)
- [ ] 👥 The §2 flow end to end: a first-year student, and a third-year student starting with totals
- [ ] 👥 Every number labelled Final, In progress or Projection; every unconfirmed rule says so
- [ ] 👤 README: features list still mentions the US scale — update to Hungarian only
- [ ] 👤 README: setup works from a fresh copy (Windows; Mac if available)
- [ ] 👤 Update `gradeiq_schema.sql` / sanitized SQL if changed
- [ ] 👤 5–8 students try it with synthetic data; write down findings
- [ ] 👤 Merge `ui-migration` into `main`: `git switch main` → `git merge ui-migration` → `git push`
- [ ] 👤 Mark plan steps done in `PLAN_1.0.md`
- [ ] Optional: remove old `config.example.php` references in `TEST_FAILURES.md`

## K. Supervisor and thesis

- [ ] 👤 Wait for the supervisor's reply and GitHub username
- [ ] 👤 Invite him as a collaborator (GitHub → Settings → Collaborators)
- [ ] 👤 Send him the working application (link to `main` + README setup) once 1.0 is merged
- [ ] 👤 Ask what the thesis draft must contain and its due date (if not answered)
- [ ] 👤 Write chapter 1 from the thesis scaffold
- [ ] 🤖 Review chapter 1 (on your request)
- [ ] 👤 Write the remaining chapters as features land (architecture, calculations, testing, evaluation with the 5–8 students)
- [ ] 👤 Submit the draft
