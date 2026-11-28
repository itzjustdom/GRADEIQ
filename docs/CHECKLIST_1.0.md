# GRADEIQ 1.0 — Everything Still To Do

Created 2026-11-15 from `PLAN_1.0.md`, `TEST_FAILURES.md` and the current state of the `ui-migration` branch. **`PLAN_1.0.md` stays the guide**: this list only breaks it into tickable items. Tick with `[x]`. The milestone view (Grade Engine GE + Thesis-ready TR) is in `GRADEIQ_1.0_THESIS_READY.md`; hosting is `GRADEIQ_1.1_LAUNCH_READY.md`.

**Who:** 👤 you · 🤖 Claude (only on your command) · 👥 together
**Deadline:** **30 Nov 2026** (D-05). All 1.0 decisions are made.

---

## A. Finish the new design (plan step 7) — today

- [x] 👤 Commit the migration (`92bd8d1`, `f436cc0`, `e773778`, 15 Nov)
- [ ] 👤 **Push** `ui-migration`: GitHub still only has `main` → `git push -u origin ui-migration`
- [x] 👤 `settings.php`: remove the preview bar (15 Nov)
- [x] 👤 `settings.php`: keep only the default state; remove the `.states` / `.state` wrappers and the "saved" and "error" states (15 Nov)
- [x] 👤 `settings.php`: print the flash messages (`$success`, `$error`) with the design's message boxes (15 Nov; error box tested)
- [ ] 👤 `settings.php`: grading scale section shows only Hungarian unless `SHOW_US_SCALE` is `true` (keep the switch working)
- [x] 👤 `settings.php`: links `dash.html` / `settings.html` → `.php`; Log Out → `logout.php` (15 Nov)
- [x] 👤 `settings.php`: real username, email and member-since date instead of `[PLACEHOLDERS]`, printed through `h()` (15 Nov)
- [x] 👤 `settings.php`: sidebar lists the student's real semesters (loop) instead of the design's samples (15 Nov)
- [ ] 👤 `settings.php`: add the `pageshow` reload (F-34 follow-up)
- [x] 👤 `settings.php`: default credits box shows the saved value (`$user['default_credits']`) (15 Nov)
- [x] 👤 `settings.php`: default credits follow D-09: reject below 1, above 10 and non-whole numbers with the D-09 message, instead of silently clamping (15 Nov; 12 rejected on the server and in Chrome, value unchanged)
- [ ] 👤 `settings.php`: syntax check, then test all four forms + messages in Chrome (default credits done; grading scale, account, password still to test)
- [x] 🤖 Peek-and-pin sidebar on dashboard and Settings: hover the toolbar button to peek, click to pin, Esc closes (15 Nov, `enhance.js` §3 + `09-app-layout.css` §1; tested in Chrome, flash on closing fixed). *Not in `PLAN_1.0.md` yet: add it under step 7*
- [x] 👤 Sidebar Log Out shown as a small button on dashboard and Settings (15 Nov, owner's choice)
- [ ] 👤 Delete `gpa/videos/noon.mp4` (and the `videos` folder)
- [ ] 👤 Review `dash.php` yourself in the browser
- [ ] 👥 Retest every page: links between pages, login, register, all four auth error messages, flip to Register
- [ ] 👥 Rerun the F-34 checks on the new dashboard and Settings (Back/Refresh resend nothing)
- [ ] 👥 Check phone (375 px), tablet (768 px) and desktop on every page — real phone if possible
- [ ] 👥 Check dark mode and keyboard-only use on dashboard, Settings and auth
- [ ] 👥 Record the migration in `FIXED_RECORDED.md` and `TEST_PASSED.md`
- [ ] 👤 Commit and push

## B. Decisions — blocking steps 2–6

- [x] 👤 **D-03** Failed courses are left out of the average (national formula); "credits failed" shown next to it; no "counted as 0" view (decided 15 Nov)
- [x] 👤 **D-05** 1.0 thesis-ready by **30 Nov 2026**; 1.1 launch-ready (decided 15 Nov)
- [x] 👤 **D-06** No: semester averages and the overall average only; degree progress later (PL-06) (decided 15 Nov)
- [x] 👤 **D-07** Yes: `gradeiq_test` changes approved; it stays the working database until hosting; `gradeiq` frozen (decided 15 Nov)
- [x] 👤 **D-08** Credits on each subject: below 0 rejected · 0–30 saved · 31–99 "Are you sure?" · above 99 rejected · whole numbers only (decided 15 Nov, PLAN §3.1)
- [x] 👤 **D-09** Default credits setting: whole numbers 1–10 only, anything else rejected with a message, no confirmation, no silent clamping (decided 15 Nov, PLAN §3.2)
- [x] 👤 **D-12** Credits failed: "Failed this semester" (fixed) + "Still to pass" (shrinks via "Passed later" / "Won't retake") (decided 15 Nov, PLAN §3.3)
- [x] 👤 **D-13** Semesters by academic year + half, student picks the current one, no future semesters, earlier ones stay editable (decided 15 Nov, PLAN §3.4)
- [x] 👤 F-04 / F-05: "Forgot password?" and "Remember me" are built in 1.0, **after the Grade Engine is ready** (decided 15 Nov)
- [x] 🤖 Record each decision in `PLAN_1.0.md` §3: all recorded 15 Nov
- [ ] 👤 Open question: does your Neptun still show *Tanulmányi átlagok* with semester credits and averages?
- [ ] 👤 Open question: which section of your TVSZ says how failed and pass/fail courses count?
- [x] Open question: commit `fb29253` — now in local history, nothing to pull

## C. Database (plan step 2) — ready to start (D-07 ✅)

- [x] 👥 Subjects can have no grade (NULL) = in progress (grade defaults NULL, 19 Nov)
- [x] 👥 Totals for semesters: new table `semester_totals` (19 Nov)
- [x] 👥 Saved goal (per semester), replacing the session value (F-11): `target_gpa` fixed and used, 15 Nov
- [ ] 👥 `utf8mb4` connection and tables (F-23, emoji)
- [ ] 👥 Credit limits per D-08
- [x] 👥 Academic year + half on semesters (unique per student) and the student's current semester (D-13) (19 Nov)
- [x] 👥 "Passed later / won't retake" on failed subjects; `retake_of` link on subjects (nullable, `ON DELETE SET NULL`); credits failed and credits still to pass on totals semesters (D-12) (19 Nov)
- [x] 👥 Fix `gradeiq_schema.sql` by hand: the 4 CHECK rules and ENGINE/charset on `semesters` and `semester_totals` (phpMyAdmin's export dropped them) — done 20 Nov from the owner's `SHOW CREATE TABLE`
- [ ] 👥 Back up `gradeiq_test` before the first change
- [ ] 👥 Update `gradeiq_schema.sql` to match `gradeiq_test`
- [ ] 👥 Check existing test data still loads; `gradeiq` untouched

## D. Calculations (plan step 3) — after D-03 + step 2

- [ ] 👥 New functions in `bootstrap.php` replacing `calcGPA` / `neededGrade` (formulas in PLAN §5)
- [ ] 👥 Overall average across all semesters (P ÷ D), never an average of averages
- [ ] 👥 Credits earned
- [ ] 👥 Highest possible / lowest if all passed
- [ ] 👥 "Fails as 0" view (if D-03 keeps it)
- [ ] 👥 Average needed on remaining credits, shown as example whole grades
- [ ] 👥 Tests T-01 to T-12 (except T-10, T-12) and HG-01 to HG-08 pass and are recorded with dates

## E. Subject flow (plan step 4)

- [x] 👥 Add a course with "Not Yet" (no grade) — done 20 Nov (GE-D14)
- [x] 👥 In-progress rows: enter the grade later with the 5–1 buttons + Save — done 20 Nov (GE-D14)
- [x] 👥 Edit row: "Not Yet" option to set a grade back (D-16) — done 20 Nov (GE-D14)
- [x] 👥 Status chips: Completed / Failed / In progress — done 20 Nov (GE-D14)
- [x] 👥 Courses in progress never change a Final number — done 20 Nov (GE-D14, P-134, P-135)
- [x] 👥 Course credits follow D-08 on add and edit (server checks, both Credits boxes, the footnote on `dash.php`); fixes F-20 — done 20 Nov (GE-D12, P-128 – P-132)
- [x] 👥 ~~Signature-only subjects can be entered without a 1–5 grade~~ Moved after 1.0 (`PLANS.md` PL-08, 20 Nov). Graded 0-credit subjects work (GE-05)

## F. Totals-only semesters (plan step 5)

- [ ] 👥 Empty semester shows the two choices (add courses / enter totals)
- [ ] 👥 Totals form with validation (pass/fail ≤ credits earned, average 1–5)
- [ ] 👥 Totals semester page; Edit Totals; Replace with Courses
- [ ] 👥 T-02 and T-09 work through the pages

## G. Goals (plan step 6)

- [ ] 👥 Summary card: overall average, possible range, goal (Final / Projection labels)
- [ ] 👥 Ruler shows the possible-range band (`--lo`, `--hi`)
- [x] 👥 Goal saved in the database (fixes F-11): 15 Nov, P-98 – P-104
- [ ] 👥 What's needed, replacing the fixed 15 credits (fixes U-02)
- [ ] 👥 Goal states: none / reachable / not reachable / met / missed
- [ ] 👥 "Semester finished" view and "What's Next"
- [ ] 👥 Messages after saving on the dashboard (flash, like Settings)
- [ ] 👥 New-account welcome card
- [ ] 👥 T-03 to T-08 and T-11 work through the pages
- [ ] 👥 After the Grade Engine is ready: "Forgot password?" and "Remember me" (F-04, F-05)

## H. Remaining bugs (plan step 8, "Must fix")

Some may already be fixed by the new design: **retest before fixing**.

**Retested 2026-11-28** (P-136 – P-143): results below are tested, not assumed.

- [x] F-09 Server accepts deleting the last semester — fixed 19 Nov, refusal tested 28 Nov (P-142)
- [x] F-18 Blank semester names accepted — 19 Nov (P-113)
- [x] F-19 Editing a subject can save a blank name — 19 Nov (P-112)
- [ ] F-23 Emoji saved as "????" — **still happens** (retested 28 Nov); fix: `utf8mb4` in `getDB()`
- [ ] S-14 Database connection errors shown to visitors (`getDB()` in `bootstrap.php` prints the error) — not tested: needs MySQL stopped
- [x] F-27 Dashboard unusable on phones — resolved by the new design (P-138)
- [x] F-28 Dashboard cut off on tablets — resolved (P-138)
- [x] F-29 Landing page: Login hidden / no scroll on phones — resolved (P-140)
- [x] F-30 Guide: Login button cut off on phones — resolved (P-140)
- [x] F-31 Settings: Log Out unreachable on phones — resolved (P-139)
- [x] F-01 Guide "Get Started Free" leads to a missing page — resolved (P-136)
- [x] F-02 Footer "About" leads to a missing page — resolved (P-136)
- [x] F-03 Creator page requests a missing stylesheet — resolved (P-136)
- [x] F-16 Hungarian labels differ between preview and reference — resolved on screen (P-137)
- [x] F-17 Hungarian reference text broken — resolved (P-137)
- [ ] S-11 Help text describes features the app lacks — **confirmed 28 Nov**: Guide, About and the landing page describe features not built yet
- [x] F-15 — resolved (P-137); U-03 answered by GE-01 (failed courses left out, D-03)
- [ ] F-04 creator placeholders (`[GITHUB_URL]`, `[EMAIL_LINK]`) still lead nowhere; F-35 ("3.0" credits refused silently) confirmed 28 Nov
- [ ] Should fix if time: S-10 (CSRF tokens on forms)
- [x] F-32 (login logo on phones) — resolved (P-141)
- [x] Record every fix in `TEST_FAILURES.md`, `TEST_PASSED.md`, `FIXED_RECORDED.md` — done for the 28 Nov retest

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
