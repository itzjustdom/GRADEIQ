# GRADEIQ 1.0 — Thesis-ready: Grade Engine (GE) + Thesis-ready (TR)

Created 2026-11-15. **Target: 30 November 2026** (D-05). **All 1.0 decisions are made**; nothing new is added unless the owner chooses to. GRADEIQ 1.0 is **thesis-ready**: it runs on the owner's laptop, calculates correctly, is tested, and is shown to the supervisor and 5–8 testers using synthetic data. Hosting for real students is **GRADEIQ 1.1** (`GRADEIQ_1.1_LAUNCH_READY.md`).

- **`PLAN_1.0.md` stays the guide.** This file groups the work into two lists. The owner decides; Claude records the decisions in the plan.
- **`CHECKLIST_1.0.md`** keeps the small step-by-step tasks.
- Grading rules come from `HUNGARIAN_GRADING_AND_CREDITS.md`. Rules not confirmed for the owner's institution stay labelled "check your TVSZ".

**Status:** ✅ Done · 🟡 Decided, not built · ⏳ Decision needed · ⬜ To do

| List | Done | To do |
|---|---|---|
| Grade Engine (GE) | 13 | 9 (GE-12 part done; GE-16 started) |
| Thesis-ready (TR) | 9 | 9 |

---

## 1. Grade Engine (GE)

Everything GRADEIQ calculates or decides about grades, credits and averages: the main use of GRADEIQ. All of it is needed for 1.0.

### To do

| ID | Item | Status | Where |
|---|---|---|---|
| GE-01 | ~~Failed courses left out; overall average across all semesters~~ ✅ done 18–19 Nov (GE-D6, GE-D7). Totals semesters join it with GE-10 | ✅ | Plan step 3 |
| GE-02 | Failures: "Failed this semester" (never changes) and "Still to pass" (both shown since 19 Nov). Still to build: **"Retaking a failed course?" in the add row, linking the retake (`retake_of`)** so a passing retake removes the failure from "Still to pass" by itself; "Passed later" / "Won't retake" / undo by hand; editable "still to pass" for totals semesters (D-12, extended 19 Nov) | 🟡 Part done | Steps 2, 4 |
| GE-03 | Grade 1 = Failed: status "Failed", no credits earned | 🟡 D-02 | Step 4 |
| GE-04 | ~~Grades are whole numbers 1–5 only~~ ✅ done 20 Nov (GE-D11). ~~A blank grade means "in progress" ("Not Yet")~~ ✅ done 20 Nov (GE-D14) | ✅ | Step 4 |
| GE-05 | ~~Course credits follow D-08~~ ✅ done 20 Nov (GE-D12) | ✅ | Step 4 |
| GE-06 | ~~0-credit courses (e.g. PE) count as completed and change no averages~~ ✅ done 20 Nov (GE-D13) | ✅ | Step 3 |
| GE-07 | ~~No graded credits yet → words, never 0.00~~ ✅ done 20 Nov (GE-D10) | ✅ | Step 3 |
| GE-08 | ~~Exact maths; round only on screen~~ ✅ done 20 Nov by the owner (GE-D9) | ✅ | Step 3 |
| GE-09 | A changed grade replaces the old one (latest result counts), labelled "check your TVSZ" | ⬜ (works; label missing) | Step 4 |
| GE-10 | Totals-only semesters: credits earned, Neptun's weighted average, pass/fail credits, and **credits failed (optional)** | 🟡 D-01 + owner, 15 Nov | Steps 2, 5 |
| GE-11 | Possible range: highest possible and lowest if everything is passed | ⬜ | Step 6 |
| GE-12 | ~~Goal saved in the database (fixes F-11)~~ ✅ done 15 Nov (GE-D5). Still to do: "what's needed" from real remaining credits (fixes U-02); goal states reachable / not reachable / met / missed (state "none" done) | 🟡 Part done | Step 6 |
| ~~GE-13~~ | *Not in 1.0: D-06 is "no". Semester averages and the overall average only. Later: `PLANS.md` PL-06* | — | — |
| GE-14 | Semesters saved as academic year + half ("2025/26/1"), sorted in academic order; the student picks the current semester; no future semesters; earlier semesters stay editable (today they're sorted by creation date) | 🟡 D-13 (15 Nov) | Steps 2, 6 |
| GE-15 | Every number labelled Final, In progress or Projection; every unconfirmed rule says so | ⬜ | Step 9 |
| GE-16 | One test script that runs every worked example (PLAN §5 T-01–T-12 except T-10 and T-12, and HG-01–HG-08 below). Started 18 Nov: `test/calc_test.php` runs HG-01 and HG-02 (`C:\xampp\php\php.exe test\calc_test.php`) | 🟡 Started | Step 3 |

### GE work order (owner, 15 Nov 2026)

**The Grade Engine comes first, most important to least. TR waits until it's done.** The order follows importance, then what each item needs first.

| Phase | Items | Why this order |
|---|---|---|
| **0. Saved goal first** (owner, 15 Nov) | GE-12, the saving part: the goal is stored in `target_gpa` instead of the session (fixes F-11); one goal per semester, deleted with its semester. "What's needed" and goal states stay in phase 5 | The owner's priority: today the goal is lost at logout |
| **1. Correct numbers now** (no database change) | GE-16 test script → GE-01 failed courses left out, overall average → GE-08 exact maths, round on screen → GE-07 "No graded credits yet" | The average is the main use and is wrong today. Tests come first so every later change can be checked |
| **2. Input rules** (no database change) | GE-04 whole grades 1–5 only → GE-05 course credits (D-08) → GE-06 0-credit courses | Stops wrong data getting in |
| **3. Database** (plan step 2, one change after a backup) — ✅ done 19 Nov (GE-D8) | Blank grade = in progress; year + half and current semester; "passed later / won't retake"; totals columns; saved goal | Phases 4–5 need these columns |
| **4. Semesters and status** | GE-04 blank = in progress → GE-03 Failed status → GE-14 semester order and current semester → GE-02 credits failed → GE-10 totals semesters | Makes the overall average work for real students |
| **5. Goals and labels** | GE-12 saved goal and what's needed → GE-11 possible range → GE-09 "latest counts" label → GE-15 Final / In progress / Projection labels | Builds on everything above |

**Grade Engine tests** (from `HUNGARIAN_GRADING_AND_CREDITS.md`, renamed so they don't clash with PLAN §5):

| ID | Input | Expected |
|---|---|---|
| HG-01 | (5 cr, 4), (4 cr, 5), (6 cr, 3), (3 cr, 1) | Average **3.87**; "3 credits failed" |
| HG-02 | The same, with the 6-credit course also failed | Average **4.44**; 9 credits completed |
| HG-03 | A 0-credit course completed | Credits and average unchanged |
| HG-04 | Grade 4.5, or credits 2.5 | Rejected |
| HG-05 | Only 0-credit courses | "No graded credits yet" |
| HG-06 | Course credits 45 / 120 | "Are you sure?" then saved / rejected |
| HG-07 | Average exactly 4.505 | Shows **4.51** |
| HG-08 | Totals: 25 cr earned, average 4.00, 0 pass/fail, 5 failed; plus a current course (4 cr, grade 1) | Average **4.00**; "9 credits failed" |

### Done

| ID | Item | Done |
|---|---|---|
| GE-D1 | Hungarian 1–5 scale only; US scale hidden behind `SHOW_US_SCALE` in `bootstrap.php`, kept for future scales (D-04 / D-10) | 14 Nov 2026 |
| GE-D2 | Default credits follow D-09: 1–10 whole numbers, anything else rejected with the D-09 message, no silent clamping. Tested on the server and in Chrome | 15 Nov 2026 |
| GE-D3 | Grading and credit rules researched across 8 institutions (`HUNGARIAN_GRADING_AND_CREDITS.md`) | 15 Nov 2026 |
| GE-D4 | `target_gpa` table fixed in `gradeiq_test` (phase 0): `UNIQUE KEY one_goal_per_semester (semester_id)`; foreign keys renamed `target_gpa_user_fk` / `target_gpa_sem_fk` with `ON DELETE CASCADE`. Table was empty; checked with `SHOW CREATE TABLE`. `gradeiq_schema.sql` re-exported by the owner the same evening (structure only) and checked | 15 Nov 2026 |
| GE-D14 | **"Not Yet" = in progress** (GE-04 part 2; first item of phase 4), built by Claude at the owner's request ("add the not yet feature… I would review it at our next session"), for the owner to review. **Maths** (`bootstrap.php`): new `isInProgress()` (grade empty = null), `creditsInProgress()`, `isNotYetGrade()`; `calcGPA()`, `creditsEarned()` and `isFailed()` skip in-progress courses on purpose (before, PHP read an empty grade as 0, so it looked failed). **Form**: `gradeField()` has a "Not Yet" button, selected when there's no grade, so a new course starts on Not Yet (design). **Saving** (`course_actions.php`): new `postedNotYet()`; Not Yet saves grade_pct, letter_grade and grade_points as NULL; wrong grades (7, 0, 4.5) still refused; edit can set a grade back to Not Yet (D-16). **Rows** (`partials/course_list.php`): "In progress · N" listed first with an amber "In progress" label and 5–1 + Save in the row (design's in-row grade entry; it repeats the saved credits as `confirm_credits`, so a confirmed 31–99 course isn't asked again); then "Graded · N". **Numbers** (`dash.php`, `semester.php`, `semesters.php`): "Failed" now adds up real failures only (it was taken − earned, which would count in-progress credits as failed); credits bar gets the amber "N in progress" part; "Semester average so far [In progress]" while courses are in progress; footnotes explain Not Yet. Tests written first: 12 new (9 FAILED before: in progress counted as failed, functions missing; 3 passed only by luck); all 50 pass. `php -l` clean. Checked in Chrome as newbie (P-135). No database change (phase 3 already allows empty grades) | 20 Nov 2026 |
| GE-D13 | **0-credit courses** (GE-06; completes phase 2): no code change needed, the existing maths already handles them; proved with 5 tests in `test/calc_test.php` (HG-03: average and credits earned unchanged by a 0-credit grade-5 course; a passed 0-credit course is not failed; HG-05: only 0-credit courses give no average and 0 credits). They passed at once (nothing to fix); all 38 pass. Checked in Chrome as newbie with real clicks: "GE06 PE", 0 credits, grade 5 showed "0 credits · Completed · 5 jeles"; overall 3.49, credits earned 214, still to pass 10 cr, semester average 3.01 and the credits bar unchanged; test course 143 deleted; no console errors (P-133) | 20 Nov 2026 |
| GE-D12 | **Course credits follow D-08** (GE-05, fixes F-20), by Claude step by step on the owner's approval: `validCourseCredits()`, `creditsNeedConfirm()`, `creditsConfirmed()` in `bootstrap.php`; add and edit in `course_actions.php` refuse anything but whole numbers 0–99 and hold 31–99 for "Are you sure?" (`$_SESSION['credit_check']`, shown once); the question box and refilled rows in `partials/course_list.php`; credit boxes `min="0" max="99"`; footnote "Credits are whole numbers from 0 to 99; most courses have 1 to 30". The owner found a bug (confirm 43, change the box to 44, click "Yes, 43": 44 saved), fixed by binding the confirmation to the number. Tests written first (17 credit and confirmation tests): FAILED before, PASS after; all 33 pass. Checked as newbie with curl (P-129 – P-131) and in Chrome with real clicks on desktop and at phone width (P-132). Refused credits show no message, by the owner's choice (20 Nov): the boxes (`min="0" max="99" step="1" required`) stop bad values in the browser, so only a tampered request (e.g. edited in dev tools) reaches the server's refusal | 20 Nov 2026 |
| GE-D11 | **Whole grades 1–5 only** (GE-04 part 1), by Claude on the owner's approval, step by step: `validHuGrade()` in `bootstrap.php` accepts exactly "1"–"5"; `postedGrade()` in `course_actions.php` uses it on the Hungarian scale (US path unchanged); add and edit save nothing for any other grade, instead of the old silent `min(5, max(1, …))` (7 → 5, 0 → 1, 4.5 kept). Tests written first (7, with `checkSame()`): FAILED before, PASS after; all 16 pass. Checked as newbie: add with 4.5, 7, 0 or empty saves nothing; 3 saves; edit to 7 keeps 3; test course deleted. No message is shown yet when a grade is refused | 20 Nov 2026 |
| GE-D10 | **"No graded credits yet", never 0.00** (GE-07), typed by the owner: `calcGPA` returns `?float` and gives `null` when nothing can be averaged (no courses, or only failed ones); `$rulerNow` in `dash.php` is empty then. Tests written first ("Only failed courses give no average, not 0.00", "No courses at all give no average, not 0.00"): FAILED before (0.0), PASS after; all 9 tests pass. Checked as newbie: current semester with only a failed course shows "None yet", 0 credits, 4 cr failed; Dashboard overall 3.98 from earlier semesters, still to pass 14 cr from 3 failed courses; no PHP warnings, no 0.00 | 20 Nov 2026 |
| GE-D9 | **Exact maths, rounded only on screen** (GE-08), typed by the owner: `calcGPA` in `bootstrap.php` returns points ÷ credits unrounded (the `round(…, 2)` removed); "goal met" in `dash.php` compares `round($overallGPA, 2)` with the goal (D-15). Test written first: "Average is kept exact, not rounded inside the calculation (GE-08)" with a strict `checkExact()`; FAILED before (4.33), PASSES after (4.3333…); all 7 tests pass. Pages checked as qa_user_25: averages still shown to 2 decimals (`number_format`), no PHP errors | 20 Nov 2026 |
| GE-D8 | **Phase 3 done: the database change** (by the owner, phpMyAdmin, `gradeiq_test`): `subjects` gets `failure_resolution`, `retake_of` (FK to `subjects`, ON DELETE SET NULL), and `grade_pct` / `grade_points` default NULL (empty = in progress); `semesters` gets `academic_year_start`, `half`, `UNIQUE one_semester_per_half (user_id, academic_year_start, half)`, `CHECK half_is_1_or_2`; `users` gets `current_semester_id` (FK to `semesters`, ON DELETE SET NULL); new table `semester_totals` (PK `semester_id`, FK ON DELETE CASCADE; `credits_earned`, `weighted_avg` DECIMAL(3,2), `pass_fail_credits` default 0, `credits_failed`, `credits_still_to_pass`; 3 CHECK rules). Each table checked with `SHOW CREATE TABLE`. `gradeiq_schema.sql` re-exported: phpMyAdmin left out the 4 CHECK rules and ENGINE/charset on `semesters` and `semester_totals` (live database was correct; the file was completed by hand on 20 Nov from the owner's `SHOW CREATE TABLE`, and a test import into an empty database matched, P-121). The owner confirmed on 20 Nov that the site still works after the change. Optional clean-ups (target_gpa's redundant key, `grading_system` default) not done | 19 Nov 2026 |
| GE-D7 | **Overall average across all semesters** (GE-01 part 2) and **credits earned** (`creditsEarned()` in `bootstrap.php`), shown as the Dashboard's hero numbers; "Still to pass" = credits of failed courses (none can be marked dealt with yet, D-12); "No graded credits yet" instead of 0.00 on the Dashboard (GE-07, Dashboard part). Goal now compared with the overall average. Tests HG-10a–c PASS; checked in Chrome: (9 + 30 + 15) ÷ 12 = 4.50, then 70 ÷ 18 = 3.89 after edits | 19 Nov 2026 |
| GE-D6 | **Failed courses left out of the semester average** (GE-01 part 1, D-03). `calcGPA($subjects, $gradingSystem)` in `bootstrap.php` skips grade 1 on the Hungarian scale; the scale parameter has no default, so a call without it errors instead of silently counting failures. Dashboard passes the scale; footnote now says failed courses are left out. Tested: `test/calc_test.php` HG-01 3.87 and HG-02 4.44 PASS (both FAILED before the fix: 3.39, 2.72); in Chrome, qa_user_25 semester 46: + failed 4-cr course → 5.00 (old code 3.40), + passed 4-cr grade 3 → 4.20 (old 3.29); no PHP or console errors; test courses 91 and 92 deleted | 18 Nov 2026 |
| GE-D5 | **Phase 0 done: the goal is saved** in `target_gpa` (fixes **F-11**). Saved only for the user's own semester and within 1.00–5.00; no goal shows "No goal yet" instead of an invented 4.00. Tested P-98 – P-104. Interim: the goal belongs to the viewed semester until D-13's current semester exists | 15 Nov 2026 |

---

## 2. Thesis-ready (TR)

Everything else needed to finish the thesis version.

### To do

| ID | Item | Where |
|---|---|---|
| TR-01 | Finish the design: Settings grading-scale section follows `SHOW_US_SCALE`; `pageshow` on Settings; test the account, password and scale forms; delete `gpa/videos/`; push `ui-migration` | Checklist A |
| ~~TR-12~~ | ~~Migrate the 19 Nov design (D-14)~~ ✅ Done 19 Nov on `ui1.0` (TR-D8). Grade Engine screens go straight into these pages from now on | `baseuigpa/HANDOFF.md` |
| TR-02 | Fix the confirmed bugs: ~~F-09~~, ~~F-18~~, ~~F-19~~ (done; F-09 tested 28 Nov), F-23 (emoji → "????", `utf8mb4`; still happens 28 Nov), S-14 (database errors shown to visitors), F-35 ("3.0" credits refused silently; confirmed 28 Nov), F-04 (creator placeholders) | Checklist H |
| ~~TR-03~~ | ~~Retest the bugs the new design probably fixed~~ ✅ done 28 Nov (TR-D9): F-01, F-02, F-03, F-15, F-16, F-17, F-27 – F-32 resolved. **S-11 confirmed**: Guide, About and the landing page describe features not built yet (fix in TR-04) | Checklist H |
| TR-04 | Help text: "GradeIQ 1.0 uses the Hungarian grading scale only, for now"; where to find the numbers in Neptun for totals semesters | Checklist H (S-11) |
| TR-05 | Database: back up `gradeiq_test` before step 2; update `gradeiq_schema.sql` afterwards; `gradeiq` stays frozen | Step 2 |
| TR-06 | Length limits on semester and course names | Step 4 |
| TR-07 | README: features (Hungarian only) and setup from a fresh copy (Windows; Mac if available) | Checklist J |
| TR-08 | Evaluation kit: tasks, a short questionnaire (e.g. SUS), a consent note; 5–8 testers on the owner's laptop with synthetic data | Checklist J, K |
| TR-10 | Merge `ui-migration` into `main`; give the supervisor access | Checklist J, K |
| TR-11 | **"Forgot password?" and "Remember me"** (F-04, F-05). **Start only after the Grade Engine is ready.** Note: "Forgot password?" usually sends an email, which needs a mail setup on the laptop; choose the method when this starts | PLAN §7 |

### Done

| ID | Item | Done |
|---|---|---|
| TR-D1 | Security and account fixes: F-24, F-25, F-10, F-06, F-07, S-15, F-33 | 31 Oct – 7 Nov 2026 |
| TR-D2 | Data fixes: F-08 (deleting a semester leaves its subjects), F-21 | 14 Nov 2026 |
| TR-D3 | F-34: every form redirects after saving (Post/Redirect/Get) | 14 Nov 2026 |
| TR-D4 | New design on the public pages, login/register (with error messages) and dashboard | 14–15 Nov 2026 |
| TR-D5 | Settings in the new design: preview parts removed, real user data, real semesters in the sidebar, success and error messages, Log Out ends the session | 15 Nov 2026 |
| TR-D6 | Peek-and-pin sidebar on dashboard and Settings (hover the toolbar button to peek, click to pin) | 15 Nov 2026 |
| TR-D8 | **19 Nov design migrated (TR-12, D-14)** on branch `ui1.0`, by Claude at the owner's request: new CSS (split `10-grades`, `10a-overview`, `10b-semesters`, `10c-charts`; `99-preview` removed) and `enhance.js` with the **peek and pin re-applied**; public pages `index`, `about`, `guide`; new `settings.php` (This Device, scale as information unless `SHOW_US_SCALE`, Help, `pageshow`); new `dash.php` (overall standing, current semester, goal card); **new `semesters.php` and `semester.php?id=`**. Shared code: `partials/sidebar.php` (keeps the owner's Log Out button), `partials/tabbar.php`, `partials/course_list.php`, `course_actions.php`; `h()`, `huWord()`, `isFailed()`, `gradeField()`, `userSemesters()`, `currentSemesterId()` moved into `bootstrap.php`. Interim: current semester = newest; credits boxes 1–30 until GE-05. Fixed along the way: F-18, F-19 (blank names), F-09 (last semester; refusal not yet tested). Checked: `php -l` on all files, tests PASS, partials return 404 when opened directly, every form in Chrome (qa_user_25), phone width on all 4 pages, peek, console clean | 19 Nov 2026 |
| TR-D9 | **Retest instead of assuming** (TR-03, at the owner's request): every finding the new design was expected to fix was tested again in Chrome. Resolved: F-01, F-02, F-03, F-15, F-16, F-17, F-27, F-28, F-29, F-30, F-31, F-32; F-09's fix works. Still open: F-04 (creator placeholders), F-23 (emoji), F-35 ("3.0" credits); S-11 confirmed. Widths in exact-width frames, not real devices. New QA account `qa_user_27`. P-136 – P-143; `FIXED_RECORDED.md` | 28 Nov 2026 |
| TR-D7 | All 1.0 decisions made and recorded: D-03, D-05 (30 Nov), D-06 (no), D-07 (yes), D-08, D-09, D-12, D-13, F-04/F-05 (after GE) | 15 Nov 2026 |
