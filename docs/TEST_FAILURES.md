# GRADEIQ — Test Failures and Findings

Consolidated from all testing completed on 2026-10-30. No new tests were run to produce this version.
No passwords or secrets are recorded. `gpa/config.php` was never opened. Passed checks are in `docs/TEST_PASSED.md`.

**Update 2026-10-31:** with the owner's permission, Claude read `gpa/config.example.php` — the owner's copy of `config.php` with secrets replaced. The owner confirmed the same day that the real `config.php` matches it line for line (secrets aside), so line numbers apply to both. The real file was not read.

## Status definitions

| Status | Meaning |
|---|---|
| **Confirmed** | Reproduced in the browser against the running app. Reproduction steps and the relevant file/line are given. |
| **Suspected** | Seen in the code or inferred from results, but not reproduced. |
| **Unverified** | Behaviour was observed, but whether it is correct can't be judged — no official source, no specification, or no way to check (e.g. no direct database access). |

## Test basis

| Run | What was done | Database |
|---|---|---|
| Run 1 | Code and schema review; `php -l`; read-only browser checks (static pages, links, logged-out redirects, validation that stops before the database); video `503` investigation | Not touched |
| Run 2 | Scenarios S1–S10 | `gradeiq_test` (owner-confirmed) |
| Run 3 | Scenarios S11–S20; responsiveness check of all 7 pages | `gradeiq_test` |

**Scope note:** 20 database scenarios (S1–S20) were completed, plus Run 1's read-only checks and one responsiveness check. This report uses only those results.

**Environment:** `http://localhost/gradeiq-dev/` (Apache alias to this workspace's `gpa/`), Apache 2.4.58, PHP 8.2.12, Chrome via Claude in Chrome. Records were checked through the app only; there was no direct database access.

### Scenarios, users and records

| # | Scenario | Users | Semester IDs | Subject IDs |
|---|---|---|---|---|
| S1 | Registration, logout, wrong password, login | qa_user_01 | 1 | — |
| S2 | Duplicate account details | qa_user_02 | 2 | — |
| S3 | US scale: add, convert, GPA, edit, delete | qa_user_03 | 3 | 1–5 (4 deleted) |
| S4 | Hungarian scale; switching US → HU | qa_user_04 | 4 | 6–14 |
| S5 | Semesters: add, switch, delete, edge names | qa_user_05 | 5–9 (all deleted) | 15, 16, 17 (still exist) |
| S6 | Target GPA | qa_user_06 | 10 | 18–19 (inferred from ID sequence) |
| S7 | Account isolation (07 owner, 08 other user) | qa_user_07, qa_user_08 | 11, 12 | 20, 21 |
| S8 | Settings: credits, account, password | qa_user_09 → qa_user_09b | 13 | — |
| S9 | Subject input edge cases | qa_user_10 | 14 | 22–28 |
| S10 | Logged-in navigation; actions after logout | qa_user_02 | 2 | 29 |
| S11 | Three semesters; delete the open one | qa_user_11 | 15, 16 (deleted), 17 | 30–34 |
| S12 | Edit across semesters; Cancel | qa_user_12 | 18, 19 | 35, 36 |
| S13 | Hungarian first; switch HU → US | qa_user_13 | 20 | 37, 38 |
| S14 | Double submissions | qa_user_14 | 21–24 | 39, 40 |
| S15 | Special characters; `+` email; accented username | `qa_ügyfél_15` (`gradeiq-test-15+tag@example.com`) | 25 + 1 (ID not captured) | 41–45 |
| S16 | Spaces around passwords | qa_user_16 (locked out by F-24; password reset by the owner on 2026-10-31) | 1 (ID not captured) | — |
| S17 | Session ID; switching accounts | qa_user_17, qa_user_18 | 28, 29 | 46 |
| S18 | Rename lifecycle; username reuse | qa_user_19 → qa_user_19_renamed; 20th user (email `-20`) now `qa_user_20` | 30 (inferred), 31 | — |
| S19 | US grade boundaries | qa_user_11 | 32 | 47–68 |
| S20 | Unexpected settings values; logged-out deep links | qa_user_12 | — | — |

All users use `gradeiq-test-NN@example.com` unless noted. Every record except subject 4 and semesters 5–9 and 16 remains in `gradeiq_test`. **These records are kept on purpose and reused in later test runs (owner decision, 2026-10-30) — do not clean them up.**

---

## Findings by priority

| Priority | ID | Finding | Status | Severity |
|---|---|---|---|---|
| **1 Security & account access** | <span style="color:green">✅ **F-24**</span> | <span style="color:green">Password set in Settings with surrounding spaces locks the account</span> | <span style="color:green">**Resolved 2026-10-31**</span> | High |
| | <span style="color:green">✅ **F-25**</span> | <span style="color:green">Session ID never changes; session cookie readable by scripts</span> | <span style="color:green">**Resolved 2026-11-04**</span> | Medium |
| | <span style="color:green">✅ **F-10**</span> | <span style="color:green">A user can attach a subject to another user's semester</span> | <span style="color:green">**Resolved 2026-11-07**</span> | Medium |
| | <span style="color:green">✅ **F-09**</span> | <span style="color:green">Server accepts deleting the last semester, which the UI hides</span> | <span style="color:green">**Resolved 2026-11-28** (fix 19 Nov, `semester.php` counts semesters first; refusal tested, P-142)</span> | Medium |
| | S-10 | No CSRF protection on any form | Suspected | — |
| | S-13 | Disabled login-bypass code in `requireLogin` | **Not a failure — intentional** (owner decision, 2026-10-31) | — |
| | S-14 | Database connection errors shown to visitors | Suspected (code) | Medium |
| **2 Data integrity** | <span style="color:green">✅ **F-08**</span> | <span style="color:green">Deleting a semester leaves its subjects</span> | <span style="color:green">**Resolved 2026-11-14** (in `gradeiq_test`)</span> | High |
| | <span style="color:green">✅ **F-21**</span> | <span style="color:green">Deleted semester's subjects shown right after deletion</span> | <span style="color:green">**Resolved 2026-11-14**</span> | Medium |
| | F-14 | Switching US → Hungarian doesn't convert grades | Confirmed | Medium |
| | F-22 | Switching Hungarian → US doesn't convert; GPA and target exceed 4.0 | Confirmed | Medium |
| | <span style="color:green">✅ **F-11**</span> | <span style="color:green">Target GPA lost on logout</span> | <span style="color:green">**Resolved 2026-11-15**</span> | Medium |
| | F-12 | No grade history | Confirmed | Medium |
| | <span style="color:green">✅ **F-19**</span> | <span style="color:green">Editing a subject can save a blank name</span> | <span style="color:green">**Resolved 2026-11-19** (P-112)</span> | Low |
| | <span style="color:green">✅ **F-18**</span> | <span style="color:green">Blank semester names accepted</span> | <span style="color:green">**Resolved 2026-11-19** (P-113)</span> | Low |
| | <span style="color:green">✅ **F-20**</span> | <span style="color:green">Credits above 10 accepted</span> | <span style="color:green">**Resolved 2026-11-20** (GE-05, replaced by D-08): above 99 refused; 31–99 only after "Are you sure?" (P-129 – P-132)</span> | Low |
| | F-23 | Emoji saved as "????" | Confirmed; **reproduced again 2026-11-28** on the new pages | Low |
| | F-35 | Credits typed as "3.0" or "1e1" pass the browser but are refused silently | **Confirmed 2026-11-28** (sent to the server: not saved) | Low |
| | <span style="color:green">✅ **F-34**</span> | <span style="color:green">Saving a form leaves old pages in history: Back and resubmission repeat or undo saves (dashboard and Settings)</span> | <span style="color:green">**Resolved 2026-11-14** (one follow-up noted)</span> | High (provisional) |
| **3 Core functionality** | <span style="color:green">✅ **F-27**</span> | <span style="color:green">Dashboard unusable on phones</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-138)</span> | Critical |
| | <span style="color:green">✅ **F-28**</span> | <span style="color:green">Dashboard cut off on tablets</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-138)</span> | High |
| | <span style="color:green">✅ **F-29**</span> | <span style="color:green">Landing page: Login hidden; page can't scroll on phones</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-140)</span> | High |
| | <span style="color:green">✅ **F-06**</span> | <span style="color:green">Username blank after registration</span> | <span style="color:green">**Resolved 2026-10-31**</span> | Medium |
| | <span style="color:green">✅ **F-07**</span> | <span style="color:green">Username blank after login</span> | <span style="color:green">**Resolved 2026-10-31**</span> | Medium |
| | <span style="color:green">✅ **F-30**</span> | <span style="color:green">Guide: Login button cut off on phones</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-140)</span> | Medium |
| | <span style="color:green">✅ **F-31**</span> | <span style="color:green">Settings: Log Out unreachable on phones</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-139)</span> | Medium |
| | <span style="color:green">✅ **F-01**</span> | <span style="color:green">Guide "Get Started Free" → 404</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-136)</span> | Medium |
| | F-04 | Dead placeholder links (incl. "Forgot password?") | **Partly resolved 2026-11-28** (P-136, P-143): the old dead links are gone, but `creator.html` GitHub (`[GITHUB_URL]`) and Email (`[EMAIL_LINK]`) still lead nowhere (404). "Forgot password?" is no longer on the page; the feature itself is planned (PLAN §7) | Low–Medium |
| | F-05 | "Remember me" does nothing | **Control removed 2026-11-28** (P-143): the new login page has no "Remember me" box, so nothing pretends to work; the feature itself is planned (PLAN §7) | Low |
| | <span style="color:green">✅ **S-15**</span> | <span style="color:green">Inconsistent session key `user_name` vs `username`</span> | <span style="color:green">**Resolved 2026-10-31**</span> | Low |
| | <span style="color:green">✅ **F-33**</span> | <span style="color:green">Logged-in user could return to the login page with Back</span> | <span style="color:green">**Resolved 2026-11-07**</span> | Low |
| **4 Grades & GPA display** | <span style="color:green">✅ **F-15**</span> | <span style="color:green">Hungarian failing grade styled as a top grade</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-137)</span> | Medium |
| | F-13 | US reference table contradicts the saved grade | Confirmed | Medium |
| | F-26 | Displayed percentage contradicts the letter | Confirmed | Low |
| | <span style="color:green">✅ **F-16**</span> | <span style="color:green">Hungarian saved labels differ from preview</span> | <span style="color:green">**Resolved 2026-11-28** on screen (P-137); the unused `letter_grade` column still stores the old letters</span> | Low |
| | <span style="color:green">✅ **F-17**</span> | <span style="color:green">Hungarian reference text broken ("Jeles — lent")</span> | <span style="color:green">**Resolved 2026-11-28**: the old reference table is gone (P-137)</span> | Low |
| | S-12 | "Needed %" uses a straight-line conversion that contradicts the US scale | Suspected (code) | Medium |
| **5 Layout & content** | <span style="color:green">✅ **F-32**</span> | <span style="color:green">Login page: logo overlaps link bar on phones</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-141)</span> | Low |
| | <span style="color:green">✅ **F-02**</span> | <span style="color:green">Footer "About" → 404</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-136)</span> | Low |
| | <span style="color:green">✅ **F-03**</span> | <span style="color:green">Creator page requests missing `shared.css`</span> | <span style="color:green">**Resolved 2026-11-28** by the new design (P-136)</span> | Low |
| | S-11 | Help text describes features the app lacks | **Confirmed 2026-11-28** (code review): `guide.html`, `about.html` and `index.html` describe features not built yet (academic year + half, totals semesters, possible range, grades needed for a goal, Passed Later / Won't Retake) | Medium |

Suspected causes and unverified items are listed after the confirmed failures.

**Retest of 2026-11-28** (Chrome on Windows, `gradeiq_test`; widths measured in exact-width frames, not on real devices, see U-05): every finding the new design was expected to fix was tested again instead of assumed. F-01, F-02, F-03, F-15, F-16, F-17 and F-27 – F-32 are resolved; F-09's fix works; F-04 is only partly resolved; F-05's control is gone; F-23 and F-35 still happen; S-11 is confirmed. Passes: P-136 – P-143 in `docs/TEST_PASSED.md`. Older entries below keep the file names and line numbers from when they were found.

**Fix order:** F-34 was resolved on 2026-11-14. The order of remaining work is set in `docs/PLAN_1.0.md`.

---

## 1. Security and account access — confirmed

### <span style="color:green">✅ F-24 — Password set in Settings with surrounding spaces locks the account (RESOLVED)</span>
<span style="color:green">**Resolved 2026-10-31.** Fix and verification: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** High · **Scenario:** S16 · **Account:** qa_user_16
- **Steps:**
  1. Register a user and log in.
  2. Settings → Change Password: enter the current password; enter a new password with one space before and after it, in both New and Confirm.
  3. Save → "Password changed successfully."
  4. Log out. Log in with the new password exactly as typed; then without the spaces; then with the old password.
- **Expected:** One of the first two logins works. **Actual:** All three rejected ("Invalid username or password."). No password reset exists (F-04), so the account can't be recovered through the app.
- **Reproduced:** Once, three login attempts.
- **File/line:** [gpa/settings.php:54-56](../gpa/settings.php#L54-L56) reads the passwords untrimmed and [gpa/settings.php:67-69](../gpa/settings.php#L67-L69) stores the hash; [gpa/login.php:6](../gpa/login.php#L6) trims before `password_verify`. Registration also trims ([gpa/register.php:7](../gpa/register.php#L7)) and is unaffected.

### <span style="color:green">✅ F-25 — Session ID never changes; session cookie readable by scripts (RESOLVED)</span>
<span style="color:green">**Resolved 2026-11-04.** Fix and verification: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** Medium · **Scenario:** S17 · **Accounts:** qa_user_17, qa_user_18
- **Steps:**
  1. Logged out, read a short hash of the `PHPSESSID` cookie from page JavaScript. (Only 4-byte hashes were compared; no values recorded.)
  2. Log in as qa_user_17; compare. Log in as qa_user_18 without logging out; compare. Log out; compare.
- **Expected:** A new session ID on each login (prevents session fixation); cookie marked HttpOnly so scripts can't read it.
- **Actual:** Same ID at all four points; cookie readable by JavaScript.
- **Reproduced:** Four comparisons.
- **File/line:** No `session_regenerate_id()` at [gpa/login.php:18-21](../gpa/login.php#L18-L21) or [gpa/register.php:44-46](../gpa/register.php#L44-L46); [gpa/logout.php:2-4](../gpa/logout.php#L2-L4) destroys the session data but keeps the cookie. [gpa/config.example.php:2](../gpa/config.example.php#L2) calls `session_start()` with no cookie options, so HttpOnly depends on PHP settings — see C-02.

### <span style="color:green">✅ F-10 — A user can attach a subject to another user's semester (RESOLVED)</span>
<span style="color:green">**Resolved 2026-11-07.** Fix and verification: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** Medium · **Scenario:** S7 · **Accounts:** qa_user_07 (owner), qa_user_08
- **Steps:**
  1. As qa_user_07, note semester ID 11.
  2. As qa_user_08, send an Add Subject request with `semester_id=11`.
  3. As qa_user_08, open `dash.php?sem=11`. As qa_user_07, open the dashboard.
- **Expected:** Request rejected. **Actual:** Subject 21 saved with semester 11; qa_user_08 sees it under a blank heading. qa_user_07 does not see it and their data was unchanged (no data leak).
- **Reproduced:** Once.
- **File/line:** [gpa/dash.php:34-46](../gpa/dash.php#L34-L46) (no check that `semester_id` belongs to the user).

### <span style="color:green">✅ F-09 — Server accepts deleting the last semester; new subjects then disappear (RESOLVED)</span>
<span style="color:green">**Resolved 2026-11-28.** Since 19 Nov, `semester.php` counts the student's semesters before deleting and refuses when only one is left. Tested as new account `qa_user_27` (P-142): the Delete Semester control is hidden with one semester; a delete request for it is refused (back to the semester page, semester still there); with two semesters the control shows and deleting one works. Original report kept below.</span>

- **Status:** Confirmed · **Severity:** Medium · **Scenario:** S5 · **Account:** qa_user_05
- **Steps:**
  1. With only one semester left (5), send a delete-semester request for it (the UI hides the × in this case).
  2. Open the dashboard; add subject "QA S5 No-Semester".
  3. Open `dash.php?edit=17`.
- **Expected:** Server refuses, as the UI implies. **Actual:** Semester deleted; dashboard has no tabs and heading "Subjects —". Subject 17 is saved but never listed; only reachable by its edit link.
- **Reproduced:** Once.
- **File/line:** [gpa/dash.php:28-31](../gpa/dash.php#L28-L31) (no last-semester check; × hidden at [gpa/dash.php:185](../gpa/dash.php#L185)); [gpa/dash.php:34-46](../gpa/dash.php#L34-L46).

## 2. Data integrity — confirmed

### <span style="color:green">✅ F-08 — Deleting a semester leaves its subjects (RESOLVED in `gradeiq_test`)</span>
<span style="color:green">**Resolved 2026-11-14.** Fix and verification: see `docs/FIXED_RECORDED.md`. The original `gradeiq` database is unchanged.</span>
- **Status:** Confirmed · **Severity:** High · **Scenarios:** S5, S11 · **Accounts:** qa_user_05, qa_user_11
- **Steps:**
  1. Add a semester and a subject in it (qa_user_05: semester 6, subject 16).
  2. Click the semester's ×; the confirmation reads "Delete this semester and all its subjects?"; accept.
  3. Open `dash.php?edit=16` and `dash.php?sem=6`.
- **Expected:** Subject deleted with the semester. **Actual:** Subject 16 still opens in the edit form and lists under `?sem=6`.
- **Reproduced:** Yes — semester 5 → subject 15 remained; semester 16 → subjects 32, 33 remained.
- **File/line:** [gpa/dash.php:28-31](../gpa/dash.php#L28-L31) deletes only the `semesters` row; `gradeiq_sanitized.sql` lines 123-124 and 177-198: no foreign key from `subjects` to `semesters`.

### <span style="color:green">✅ F-21 — Deleted semester's subjects shown right after deletion (RESOLVED)</span>
<span style="color:green">**Resolved 2026-11-14** by the F-34 redirects. Fix and verification: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** Medium · **Scenario:** S11 · **Account:** qa_user_11
- **Steps:** Open semester 16; click its ×; confirm.
- **Expected:** A remaining semester is shown. **Actual:** Page still lists subjects 32, 33 and GPA 2.44 under a blank heading, no tab highlighted.
- **Reproduced:** Once (same mechanism seen in S5 via `?sem=6`).
- **File/line:** [gpa/dash.php:80](../gpa/dash.php#L80) takes the active semester from the posted `semester_id`, even after deleting it.

### F-14 — Switching US → Hungarian doesn't convert grades
- **Status:** Confirmed · **Severity:** Medium · **Scenario:** S4 · **Account:** qa_user_04
- **Steps:** On US scale add a subject at 90%; Settings → Hungarian 5.0 → Save; open dashboard.
- **Expected:** Grades converted, or a warning. **Actual:** "A- — 90.0/5", 3.7 points counted in a /5 GPA; progress bar width 1800%.
- **Reproduced:** Once (subject 6).
- **File/line:** [gpa/settings.php:17-24](../gpa/settings.php#L17-L24) updates only the setting; [gpa/dash.php:127-129](../gpa/dash.php#L127-L129) bar width.

### F-22 — Switching Hungarian → US doesn't convert; GPA and target exceed 4.0
- **Status:** Confirmed · **Severity:** Medium · **Scenario:** S13 · **Account:** qa_user_13
- **Steps:** Hungarian scale; add grade 4 (3cr) and 5 (2cr); set target 6 (clamped to 5.00); switch to US.
- **Expected:** Values within 0–4. **Actual:** "B — 4.0%" (4.0 pts), "A — 5.0%" (5.0 pts); **GPA 4.40** and **target 5.00** with "Max: 4".
- **Reproduced:** Once (subjects 37, 38).
- **File/line:** [gpa/settings.php:17-24](../gpa/settings.php#L17-L24); target clamped only when set ([gpa/dash.php:71](../gpa/dash.php#L71)), not when read ([gpa/dash.php:96](../gpa/dash.php#L96)).

### <span style="color:green">✅ F-11 — Target GPA lost on logout (RESOLVED in `gradeiq_test`)</span>
<span style="color:green">**Resolved 2026-11-15.** Fix and verification: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** Medium · **Scenario:** S6 · **Account:** qa_user_06
- **Steps:** Set target 3.60; log out; log in.
- **Expected:** 3.60. **Actual:** 3.50 (default).
- **Reproduced:** Once.
- **File/line:** [gpa/dash.php:70-73](../gpa/dash.php#L70-L73), [gpa/dash.php:96](../gpa/dash.php#L96) (session only; `target_gpa` table unused).

### F-12 — No grade history
- **Status:** Confirmed (no history in the app) · **Severity:** Medium · **Scenario:** S3 · **Account:** qa_user_03
- **Steps:** Edit subject 3 from 72% to 88%; look for any record of the old grade.
- **Expected:** Previous grade kept (the schema has a `grade_history` table). **Actual:** Grade overwritten; no history anywhere in the app. Table contents: unverified (U-04).
- **Reproduced:** Once.
- **File/line:** [gpa/dash.php:56-67](../gpa/dash.php#L56-L67) (no write to `grade_history`).

### F-19 — Editing a subject can save a blank name
- **Status:** Confirmed · **Severity:** Low · **Scenario:** S9 · **Account:** qa_user_10
- **Steps:** Edit subject 22; set name to spaces only (passes the browser's required check); Save.
- **Expected:** Rejected. **Actual:** Saved with an empty name.
- **Reproduced:** Once.
- **File/line:** [gpa/dash.php:56-67](../gpa/dash.php#L56-L67); Add has the check at [gpa/dash.php:43](../gpa/dash.php#L43), Edit doesn't.

### F-18 — Blank semester names accepted
- **Status:** Confirmed · **Severity:** Low · **Scenarios:** S5, S14 · **Accounts:** qa_user_05, qa_user_14
- **Steps:** Click the semester "Add" button with the name empty or only spaces.
- **Expected:** Rejected or a default name. **Actual:** Semester with an empty tab label.
- **Reproduced:** Yes — semester 7 (spaces) and semester 24 (empty, via a real double-click).
- **File/line:** [gpa/dash.php:21-25](../gpa/dash.php#L21-L25) (`?? 'New Semester'` only applies when the field is missing).

### <span style="color:green">✅ F-20 — Credits above 10 accepted (RESOLVED)</span>
<span style="color:green">**Resolved 2026-11-20** by GE-05. The rule changed to D-08: credits are whole numbers 0–99; 31–99 are saved only after "Are you sure?", which is bound to the number; anything else is refused on the server. Checked with curl and in Chrome as newbie (P-129 – P-132). Original report kept below.</span>

- **Status:** Confirmed · **Severity:** Low · **Scenario:** S9 · **Account:** qa_user_10
- **Steps:** Send Add Subject with 99 credits.
- **Expected:** Limited to 10 (form `max="10"`; Settings clamps to 10). **Actual:** 99 saved (subject 23).
- **Reproduced:** Once.
- **File/line:** [gpa/dash.php:37](../gpa/dash.php#L37), [gpa/dash.php:59](../gpa/dash.php#L59) (lower bound only).

### F-35 — Credits typed as "3.0" or "1e1" pass the browser but are refused silently
- **Status:** Confirmed 2026-11-28 · **Severity:** Low · **Found:** 2026-11-20, while recording GE-05 · **Account:** newbie (browser part), qa_user_27 (server part)
- **Reproduced 2026-11-28:** Add Course sent with credits `3.0` and `1e1` (grade 4) to semester 58: nothing saved, no message. Control: `03` saved as 3 credits. Test course deleted.
- **Steps:** In a Credits box, type `3.0` (or `1e1`, which means 10) and save.
- **Expected:** Saved as 3 (or 10): both are whole numbers, as D-08 asks. **Actual (expected from the code):** nothing saved, no message.
- **Checked:** in Chrome, the Credits box accepts `3.0` and `1e1` and would send them as typed (`checkValidity()` true); `03` is sent as "03" and saved as 3. Not yet sent to the server.
- **Cause:** `validCourseCredits()` in [gpa/bootstrap.php](../gpa/bootstrap.php) uses `ctype_digit()`, which only allows the digits 0–9, so "3.0" (dot) and "1e1" (letter) are refused.
- **Suggested fix:** accept any value that is a whole number ("3.0" → 3, "1e1" → 10), with tests first. Owner to decide.

### F-23 — Emoji saved as "????"
- **Status:** Confirmed · **Severity:** Low · **Scenario:** S15 · **Account:** qa_ügyfél_15
- **Steps:** Add subject "QA 📚 Reading"; view the list and edit form.
- **Expected:** Name kept. **Actual:** "QA ???? Reading" (subject 44). Accents and Chinese characters were kept.
- **Reproduced:** Once; **again on 2026-11-28** on the new semester page (qa_user_27, semester 58): "QA27 📚 Reading" saved as "QA27 ???? Reading", while "árvíztűrő" was kept. Test courses deleted. The connection in `getDB()` ([gpa/bootstrap.php](../gpa/bootstrap.php)) still uses `charset=utf8`.
- **File/line:** [gpa/config.example.php:15](../gpa/config.example.php#L15) — the connection uses `charset=utf8`, MariaDB's 3-byte character set, which can't store emoji; the tables are `utf8mb4`. Cause C-01, confirmed in the sanitized copy.

### <span style="color:green">✅ F-34 — Saving a form leaves old pages in history: Back and resubmission repeat or undo saves (RESOLVED)</span>
<span style="color:green">**Resolved 2026-11-14** in Chrome on Windows. All 11 forms redirect after saving. Fix, verification and one follow-up: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** High (provisional: it can silently change a password, create duplicates, undo edits and lose a new subject) · **Found by:** project owner, 2026-11-07 and 2026-11-08 · **Tested:** 2026-11-08, Chrome 158 on Windows, `gradeiq_test`, `qa_user_24`
- **Fixed as one problem** (owner decision, 2026-11-08). Every item below shares the same cause.

**Cause (confirmed by code and tests):**
- No form on `dash.php` or `settings.php` redirects after saving. The server saves, then sends the result page directly, so every save becomes its own history entry. Pressing Back can land on an earlier save, and resubmitting sends it again.
- `dash.php` takes the active semester from the submitted form (`$_POST['semester_id']`) when the address has no `?sem=`. After some saves, the page shows a different semester than the user expects.
- After an edit is saved, the address keeps `edit=<id>`, so the edit form stays open and each further save adds another history entry.

**Where:** [gpa/dash.php:20-76](../gpa/dash.php#L20-L76) (every form handler), [gpa/dash.php:83](../gpa/dash.php#L83) (active semester), [gpa/settings.php:16-81](../gpa/settings.php#L16-L81) (every form handler).

**What was tested** (results through the app's pages; "resubmitted" means the earlier save's exact request was sent again, which is what Chrome's OK button on the resubmission prompt does):

| # | Form or action | What happens | Result |
|---|---|---|---|
| 1 | Back after **one** save | Back goes to the page before the save | ✅ Fetched fresh; the new subject was shown |
| 2 | Back after **two** saves in a row | Back lands on the first save | ❌ Chrome shows "Confirm Form Resubmission" |
| 3 | Add Subject, resubmitted | Saves the same subject again | ❌ Duplicate created (NAV-B twice) |
| 4 | Edit Subject, resubmitted | Restores the older values | ❌ Credits saved as 8 went back to 6 |
| 5 | Edit form after Back | The table showed 8 credits; the edit field showed 6 | ❌ Chrome refills the field with the earlier value. Saving would overwrite 8 with 6. |
| 6 | Edit form after Save | The edit form stays open (`edit=` stays in the address) | ❌ Each further save adds a history entry |
| 7 | Set Target GPA, resubmitted | Restores the older target | ❌ 3.8 went back to 3.2 |
| 8 | Add Semester, resubmitted | Adds the semester again | ❌ Duplicate semester created |
| 9 | Add Semester | Page stays on the previous semester | ❌ The next subject goes into the old semester, not the new one |
| 10 | Delete Semester, then Add Subject from that page | The Add form still points at the deleted semester | ❌ Subject silently not saved (the F-10 check rejects it). Same cause as F-21. |
| 11 | Delete Subject, resubmitted | Nothing more is deleted | ✅ Harmless; an Edit link to the deleted subject opens no form |
| 12 | Settings → Default Credits, resubmitted | Restores the older value | ❌ 6 went back to 4 |
| 13 | Settings → Default Credits field after Back | Field showed 4; the server sent 6 | ❌ Same refill as #5 |
| 14 | Settings → Grading System, resubmitted | Restores the older system | ❌ US went back to Hungarian |
| 15 | Settings → Account Details, resubmitted | Restores the older username | ❌ `qa_user_24` became `qa_user_24_nav` again |
| 16 | Settings → Change Password, resubmitted | Repeats the earlier password change | ❌ The password silently changed back to the earlier one, so the latest password stopped working |
| 17 | Add Subject rejected (semester not the user's), after the first redirect was added | Redirects to `dash.php?sem=<the requested ID>` | ❌ Lands on an empty page for someone else's semester ID. No data is shown, but the user should go to plain `dash.php` when the semester isn't theirs (owner decision, 2026-11-08). |

**Progress (2026-11-08):** Add Subject now redirects to `dash.php?sem=<id>` after saving. Tested: no resubmission prompt after two adds and Back twice, Refresh creates no duplicate, and a rejected request saves nothing. Still to do: #17, and every other form on the dashboard and Settings.

**Resolved (2026-11-14):** every form now redirects after saving, and #17 lands on plain `dash.php`. All rows above were retested (P-82 – P-97 in `docs/TEST_PASSED.md`). #5 is only partly settled: nothing is undone automatically, but after Back Chrome may show its saved copy of an older page, and saving from that page on purpose would overwrite newer data. See the follow-up in `docs/FIXED_RECORDED.md`.

**Owner's sessions (`access.log`, 2026-11-07 and 2026-11-08):** after a resubmission the dashboard page grew by about one subject's size, which matches #3. The owner also saw old credits after Back, which matches #4 and #5. Whether a subject the owner added was really missing is **not reproduced**; #9 and #10 are the likely explanations.

**Not tested:**
- Clicking Chrome's real OK button on the resubmission prompt. The same request was sent from a separate session instead, because the prompt is a browser dialog that blocks the test tools.
- Pressing Refresh on a resubmission page. This is expected to resend the form too.
- Typing values by hand (fields were filled by script), Safari, Firefox, Edge and phones.

**Test data:** `qa_user_24` subjects 75–77 (NAV-A at 6 credits, NAV-B, NAV-C; duplicate 78 deleted), semester 37 "NAV Sem 2", two semesters named "NAV Sem R", and semester 38 (created and deleted). Settings, username and password were restored afterwards.

## 3. Core functionality — confirmed

Responsiveness was measured by loading each page in a fixed-width frame in desktop Chrome (the window couldn't be resized). **Common cause (confirmed in code):** no CSS file contains an `@media` rule, and `body { overflow-x: hidden }` stops sideways scrolling, so anything past the right edge is unreachable.

### F-27 — Dashboard unusable on phones
- **Status:** Confirmed · **Severity:** Critical · **Width:** 375 px · **Account:** qa_user_11 (semester 32)
- **Steps:** Open `dash.php?sem=32` at 375 px wide; look for the Add Subject form, Target GPA, and a subject's edit/delete buttons.
- **Expected:** Single-column layout. **Actual:** Content 918 px wide in a 360 px view. Add Subject button at x 589–888, delete buttons at x 470–498, Target GPA, 3rd/4th stat cards and the Progress/GPA/Actions columns are off-screen and can't be scrolled to.
- **Reproduced:** Yes (measured twice; screenshots `screenshot-1793377747740-19.png`, `screenshot-1793377747743-20.png`).
- **File/line:** [gpa/dashstyle.css:3](../gpa/dashstyle.css#L3) (`overflow-x:hidden`), [gpa/dashstyle.css:76-77](../gpa/dashstyle.css#L76-L77) (4-column stats), [gpa/dashstyle.css:96-97](../gpa/dashstyle.css#L96-L97) (`1fr 360px` main grid).

### F-28 — Dashboard cut off on tablets
- **Status:** Confirmed · **Severity:** High · **Width:** 768 px · **Account:** qa_user_11
- **Steps:** Open `dash.php?sem=32` at 768 px.
- **Expected:** Everything reachable. **Actual:** Content 918 px in a 753 px view; Add Subject form and Target GPA "Set" button (x 836–888) unreachable.
- **Reproduced:** Yes (twice; `screenshot-1793377747745-22.png`). Fits at 1024 px and above.
- **File/line:** [gpa/dashstyle.css:3](../gpa/dashstyle.css#L3), [gpa/dashstyle.css:96-97](../gpa/dashstyle.css#L96-L97).

### F-29 — Landing page: Login hidden and page can't scroll on phones
- **Status:** Confirmed · **Severity:** High · **Sizes:** 375×667, 320×568, 667×375
- **Steps:** Open `index.html` at each size; look for Login and Get Started.
- **Expected:** Both reachable. **Actual:** Login off-screen at 375 and 320 px (x 362–510); page can't scroll, so the hero card is cut off; Get Started cut off at 320×568 and 667×375.
- **Reproduced:** Yes (three sizes; `screenshot-1793377730432-14.png`).
- **File/line:** [gpa/instyle.css:8-13](../gpa/instyle.css#L8-L13) (`html, body { overflow: hidden }`); nav at [gpa/instyle.css:109](../gpa/instyle.css#L109), [gpa/instyle.css:169](../gpa/instyle.css#L169) (`.nav-right`).

### <span style="color:green">✅ F-06 — Username blank after registration (RESOLVED)</span>
<span style="color:green">**Resolved 2026-10-31.** Fix and verification: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** Medium · **Scenarios:** S1 and every registration · **Accounts:** qa_user_01 … 20
- **Steps:** Register a new user; look at the dashboard greeting and nav.
- **Expected:** "Welcome back, <username>". **Actual:** "Welcome back," with an empty nav name.
- **Reproduced:** Yes (every registration).
- **File/line:** [gpa/register.php:45](../gpa/register.php#L45) (`$user_Sname` is never defined).

### <span style="color:green">✅ F-07 — Username blank after login (RESOLVED)</span>
<span style="color:green">**Resolved 2026-10-31.** Fix and verification: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** Medium · **Scenarios:** S1, S6, S7, S10 · **Accounts:** qa_user_01, 06, 07, 02
- **Steps:** Log out; log in; look at the dashboard and Settings nav.
- **Expected:** Username shown. **Actual:** Empty (Settings nav stays empty until account details are saved).
- **Reproduced:** Yes (four accounts).
- **File/line:** [gpa/login.php:20](../gpa/login.php#L20) (`$user['user_name']`; the query returns `username`).

### F-30 — Guide: Login button cut off on phones
- **Status:** Confirmed · **Severity:** Medium · **Width:** 375 px
- **Steps:** Open `guide.html` at 375 px.
- **Expected:** Login reachable. **Actual:** Login at x 343–417 in a 360 px view; unreachable.
- **Reproduced:** Yes (twice; `screenshot-1793377730440-17.png`).
- **File/line:** [gpa/guidestyle.css:8](../gpa/guidestyle.css#L8) (`overflow-x:hidden`), [gpa/guidestyle.css:49](../gpa/guidestyle.css#L49) (nav), [gpa/guidestyle.css:85](../gpa/guidestyle.css#L85) (`.nav-login`).

### F-31 — Settings: Log Out unreachable on phones
- **Status:** Confirmed · **Severity:** Medium · **Width:** 375 px · **Account:** qa_user_11
- **Steps:** Open `settings.php` at 375 px.
- **Expected:** Log Out reachable. **Actual:** At x 339–390 in a 360 px view; unreachable.
- **Reproduced:** Yes (twice; `screenshot-1793377747744-21.png`).
- **File/line:** [gpa/settingstyle.css:5](../gpa/settingstyle.css#L5) (`overflow-x:hidden`), [gpa/settingstyle.css:41](../gpa/settingstyle.css#L41) (nav), [gpa/settingstyle.css:51](../gpa/settingstyle.css#L51), [gpa/settingstyle.css:54](../gpa/settingstyle.css#L54).

### F-01 — Guide "Get Started Free" leads to a missing page
- **Status:** Confirmed · **Severity:** Medium
- **Steps:** Open `guide.html` → "Get Started Free".
- **Expected:** Register/login page. **Actual:** `signup.html` → 404.
- **Reproduced:** Yes (twice).
- **File/line:** [gpa/guide.html:110](../gpa/guide.html#L110).

### F-04 — Dead placeholder links
- **Status:** Confirmed · **Severity:** Low (Medium for "Forgot password?", since there is no account recovery)
- **Steps:** Check link targets on `about.html`, `creator.html`, `login.html`.
- **Expected:** Links go somewhere. **Actual:** `#` or empty `href`:
  - `about.html` footer Guide, Creator → [gpa/about.html:146-147](../gpa/about.html#L146-L147)
  - `creator.html` GitHub, Email → [gpa/creator.html:49-50](../gpa/creator.html#L49-L50)
  - `login.html` TikTok (empty) → [gpa/login.html:32](../gpa/login.html#L32)
  - `login.html` "Forgot password?" → [gpa/login.html:57](../gpa/login.html#L57)
- **Reproduced:** Yes (DOM check and source).

### F-05 — "Remember me" does nothing
- **Status:** Confirmed · **Severity:** Low
- **Steps:** Inspect the checkbox; compare with `login.php`.
- **Expected:** Longer login. **Actual:** Checkbox has no `name`, so it's never sent; `login.php` has no handling.
- **Reproduced:** Yes.
- **File/line:** [gpa/login.html:56](../gpa/login.html#L56); [gpa/login.php](../gpa/login.php) (no handling).

### <span style="color:green">✅ F-33 — Logged-in user could return to the login page with Back (RESOLVED)</span>
<span style="color:green">**Resolved 2026-11-07 in Chrome on Windows.** Fix and verification: see `docs/FIXED_RECORDED.md`.</span>
- **Status:** Confirmed · **Severity:** Low · **Found by:** project owner, 2026-11-06 · **Accounts:** qa_user_16, qa_user_24
- **Steps:** Log in; press Back.
- **Expected:** A logged-in user goes to the dashboard. **Actual:** The login page was shown while still logged in.
- **Reproduced:** Yes.
- **File/line:** `gpa/login.html` (no session check; since renamed to [gpa/auth.php](../gpa/auth.php)).
- **Note:** `login.html` became `auth.php` with this fix. Older entries in this report keep the name and line numbers from when they were tested.

## 4. Grades and GPA display — confirmed

Which grading rules are correct is **unverified** (U-01). These failures are internal contradictions or display errors, not judgements about the rules.

### F-15 — Hungarian failing grade styled as a top grade
- **Status:** Confirmed · **Severity:** Medium · **Scenario:** S4 · **Account:** qa_user_04
- **Steps:** Hungarian scale; add a subject with grade 1 (or send 0, clamped to 1).
- **Expected:** Fail styling. **Actual:** Label "Fail" with the `grade-a` style.
- **Reproduced:** Yes (subjects 11, 12).
- **File/line:** [gpa/dash.php:119](../gpa/dash.php#L119) (`str_contains($letter, 'a')` matches "fail"); the label comes from [gpa/config.example.php:58](../gpa/config.example.php#L58) (`'Fail (1)'`).

### F-13 — US reference table contradicts the saved grade
- **Status:** Confirmed · **Severity:** Medium · **Scenarios:** S3, S19 · **Account:** qa_user_03, qa_user_11
- **Steps:** Add a subject at 67%; compare with the on-page Grade Reference table.
- **Expected:** Same result. **Actual:** Saved **D+ (1.3)**; table says 60–69% = **D (1.0)** and has no D+.
- **Reproduced:** Yes (subject 4 in S3; 67% and 69.99% in S19).
- **File/line:** Table [gpa/dash.php:490-500](../gpa/dash.php#L490-L500); preview [gpa/dash.php:544](../gpa/dash.php#L544). Server mapping: [gpa/config.example.php:46](../gpa/config.example.php#L46) (≥ 67 → 1.3 points) and [gpa/config.example.php:71](../gpa/config.example.php#L71) (≥ 67 → `'D+'`).

### F-26 — Displayed percentage contradicts the letter
- **Status:** Confirmed · **Severity:** Low · **Scenario:** S19 · **Account:** qa_user_11
- **Steps:** Add grades just below US boundaries (e.g. 59.99, 69.99, 96.99).
- **Expected:** Shown % within the letter's range. **Actual:** "F — 60.0%", "D+ — 70.0%", "A — 97.0%".
- **Reproduced:** Yes (11 rows, subjects 47–68).
- **File/line:** [gpa/dash.php:268](../gpa/dash.php#L268) (`number_format(..., 1)`).

### F-16 — Hungarian saved labels differ from preview and reference
- **Status:** Confirmed · **Severity:** Low · **Scenario:** S4 · **Account:** qa_user_04
- **Steps:** Type grades 5–1 (watch the preview), then save each.
- **Expected:** Same labels. **Actual:** Preview/reference "Jeles (5)", "Jó (4)" …; saved "A", "B", "C", "D", "Fail".
- **Reproduced:** Yes (subjects 7–11).
- **File/line:** Preview [gpa/dash.php:532-539](../gpa/dash.php#L532-L539); saved labels [gpa/config.example.php:53-58](../gpa/config.example.php#L53-L58) return `'A '` … `'D '` (with a trailing space) and `'Fail (1)'`. `'Fail (1)'` is 8 characters but `letter_grade` is `varchar(5)` (`gradeiq_sanitized.sql` line 65), which is why "Fail" was displayed.

### F-17 — Hungarian reference text broken
- **Status:** Confirmed · **Severity:** Low · **Scenario:** S4
- **Steps:** Open the dashboard on Hungarian scale; read the Grade Reference table.
- **Expected:** "Jeles — Excellent". **Actual:** "Jeles — lent".
- **Reproduced:** Yes (every load).
- **File/line:** [gpa/dash.php:476-479](../gpa/dash.php#L476-L479).

## 5. Layout and content — confirmed

### F-32 — Login page: logo overlaps the link bar on phones
- **Status:** Confirmed · **Severity:** Low · **Widths:** 320, 375 px
- **Steps:** Open `login.html` at 375 px.
- **Expected:** No overlap. **Actual:** Heading (y 10–82) overlaps the Home/social bar (y 0–50); "Home" partly covered. The forms themselves fit (P-56).
- **Reproduced:** Yes (both widths).
- **File/line:** [gpa/logstyle.css:61](../gpa/logstyle.css#L61) (`.top-tag`), [gpa/logstyle.css:101](../gpa/logstyle.css#L101) (`.top-tag-side`).

### F-02 — Footer "About" leads to a missing page
- **Status:** Confirmed · **Severity:** Low
- **Steps:** `guide.html` or `creator.html` → footer "About".
- **Expected:** `about.html`. **Actual:** `about2.html` → 404.
- **Reproduced:** Yes (both pages).
- **File/line:** [gpa/guide.html:118](../gpa/guide.html#L118), [gpa/creator.html:99](../gpa/creator.html#L99).

### F-03 — Creator page requests a missing stylesheet
- **Status:** Confirmed · **Severity:** Low
- **Steps:** Open `creator.html`; check stylesheet requests (or Apache `access.log`).
- **Expected:** All load. **Actual:** `shared.css` → 404 (also in `access.log`). Visual impact not assessed.
- **Reproduced:** Yes (link check, direct request, access log).
- **File/line:** [gpa/creator.html:10](../gpa/creator.html#L10).

---

## Suspected

| ID | Finding | Evidence | What would confirm it |
|---|---|---|---|
| S-10 | No CSRF protection on any form | No token fields in `dash.php` or `settings.php` forms | A page on another origin submitting a form to the app for a logged-in test user |
| S-11 | Help text describes features the app lacks | `about.html`/`guide.html` mention percentage and letter-grade systems and grading weights; Settings offers only US 4.0 and Hungarian 5.0 | **Confirmed 2026-11-28 (code review of the new pages):** the old claims are gone, but the new texts describe features not built yet. `guide.html`: picking academic year and half, Courses vs Totals, "What's still possible", whole grades that reach the goal, "Not reachable this semester", semester finishing on its own, Passed Later / Won't Retake. `about.html`: the possible range, example grades, totals semesters, a label on every number. `index.html`: the steps and the "Starting in a later year?" box. Fix: describe only what 1.0 does, or mark the rest "coming soon" |
| S-12 | "Needed %" uses a straight-line conversion that contradicts the US scale | `neededGrade` turns needed points into a percentage with points × 25, capped at 0–100 ([gpa/config.example.php:98](../gpa/config.example.php#L98)), but the app's own scale isn't linear ([gpa/config.example.php:37-48](../gpa/config.example.php#L37-L48)). Arithmetic: needing 3.00 points would show "75%", which the same scale grades as C (2.0 points, line 44). Consistent with S6, where 3.76 needed points showed "approximately 94%" (3.76 × 25). The 100% cap explains the impossible-target message (U-02). | A browser test where the needed points come to about 3.0 |
| S-13 | Disabled login-bypass code left in `requireLogin` | [gpa/config.example.php:102-106](../gpa/config.example.php#L102-L106): a `dev` URL parameter would set `user_id` 1 without a password. It is switched off because `false & isset(...)` is always false (`&` binds tighter than `&&`). If `false` were changed, anyone knowing the value could log in as user 1. | **Owner decision, 2026-10-31: intentional, not a failure.** The bypass is a deliberate developer shortcut and is switched off (`false &`) in both files. Note for later: remove or keep it disabled before any deployment outside the owner's machine. |
| S-14 | Database connection errors shown to visitors | [gpa/config.example.php:21](../gpa/config.example.php#L21) prints `$e->getMessage()`, which can include the host and username | Stopping MariaDB and loading a page (not done) |
| <span style="color:green">✅ S-15</span> | <span style="color:green">Inconsistent session key (RESOLVED 2026-10-31)</span> | The bypass set `$_SESSION['user_name']` ([gpa/config.example.php:104](../gpa/config.example.php#L104)); pages read `username`. Same naming mix-up as F-07. | <span style="color:green">**Resolved:** line 104 now uses `username`; confirmed by code reading. See `docs/FIXED_RECORDED.md`.</span> |
| <span style="color:green">✅ C-02</span> | <span style="color:green">Cause of F-25's readable cookie: PHP's `session.cookie_httponly` is off (RESOLVED 2026-11-04)</span> | Confirmed: `session_get_cookie_params()` reported `httponly => false` with PHP's default. | <span style="color:green">**Resolved:** `session_start(['cookie_httponly' => true])` in `config.php` (line 2); all pages load it. See F-25 in `docs/FIXED_RECORDED.md`.</span> |

### Causes confirmed by code (`config.example.php`)

| ID | Cause | Code | Explains |
|---|---|---|---|
| C-01 | The database connection uses `charset=utf8` (3-byte in MariaDB) while the tables are `utf8mb4` | [gpa/config.example.php:15](../gpa/config.example.php#L15) | F-23 (emoji → "????") |
| C-03 | Server-side grade mapping and GPA formulas live in the config file | `percentToPoints` [lines 27-49](../gpa/config.example.php#L27-L49), `percentToLetter` [lines 52-74](../gpa/config.example.php#L52-L74), `calcGPA` [lines 76-83](../gpa/config.example.php#L76-L83), `neededGrade` [lines 85-99](../gpa/config.example.php#L85-L99) | F-13, F-15, F-16, U-01 – U-03, S-12 |

## Unverified

| ID | Item | What was observed | Why unverified |
|---|---|---|---|
| U-01 | US and Hungarian grade scales, points, rounding | US: 97+ A+ 4.0 … 67 D+ 1.3, 60 D 1.0, <60 F. Hungarian 3.5 → 3 points, because fractional grades are rounded down ([gpa/config.example.php:30-34](../gpa/config.example.php#L30-L34)) | No official institutional grading policy provided |
| U-02 | "What you need" prediction | Always assumes 15 remaining credits ([gpa/dash.php:333](../gpa/dash.php#L333), [gpa/dash.php:455](../gpa/dash.php#L455)); says "approximately 100%" when the target is unreachable because the result is capped at 100% (US) or 5 (Hungarian) ([gpa/config.example.php:94-98](../gpa/config.example.php#L94-L98)). See also S-12. | No specification of the intended formula |
| U-03 | Weighted GPA formula | Shown GPA always matched (credits × points) ÷ credits. Code confirms it divides by **all** credits, including failed courses, rounded to 2 decimals ([gpa/config.example.php:76-83](../gpa/config.example.php#L76-L83)) — not the Hungarian national STA, which excludes fails (see `docs/GradeRule-guide.md`) | Which formula GRADEIQ *should* use is an owner decision; the rules feeding it are U-01 |
| U-04 | Database state | Orphaned and cross-user records confirmed through the app; `grade_history` contents unknown | No direct database access |
| U-05 | Real-device responsiveness | Measured in desktop Chrome frames | No real phone, tablet or Safari tested |
| U-06 | Touch target size | Many nav links under 24 px tall (e.g. "Home" 40×18) | Not a full accessibility audit; WCAG spacing exception not assessed |
| U-07 | Behaviour with no defined expectation | Parallel duplicate requests create duplicates (subjects 39/40; semesters 22/23); long names cut silently (semester 50, subject 255 chars); empty subject name ignored with no message; non-numeric grade → 0%, target → 0.00, credits → 1; GPA is per semester while the Guide says "cumulative"; after editing from another semester you land on that semester; login page didn't detect a logged-in user (became F-33, resolved 2026-11-07); usernames accept any characters (shown safely) | No specification |

## Not a failure — video `noon.mp4` "503" (confirmed)

The browser tool logged 503 for the first video request on each load and for a page `HEAD` request. For the same `HEAD` request the page received 200, and Apache's `access.log` recorded only 200/206 for the video, with **zero** 503 lines in the whole log. The 503 is the tool's reporting artifact; the video loads and plays (P-16).

## Coverage summary

| Result | Count | Notes |
|---|---|---|
| Passed | 97 | P-01 – P-97 in `docs/TEST_PASSED.md` |
| Failed — confirmed | 34 | F-01 – F-34 (resolved ones marked in green) |
| Suspected | 4 findings | S-10, S-11, S-12, S-14 (C-01 and C-03 confirmed by code; C-02 resolved with F-25; S-13 intentional per owner; S-15 resolved) |
| Unverified | 7 | U-01 – U-07 |
| Blocked | 0 | — |
| Not tested | — | Real devices and Safari/Mac; touch and pinch-zoom; full accessibility audit; CSRF (S-10); direct database checks; email verification (doesn't exist in the code) |

This report does not claim every bug has been found.

---

## First recommended fix: F-24 (password lockout)

**Why first:** It's the highest-severity security/account-access finding. It permanently locks a user out, and there's no recovery path. It's also the smallest and lowest-risk change: one file, a few lines, no database change.

**Recommended change (not made):** In [gpa/settings.php:54-56](../gpa/settings.php#L54-L56), handle the current, new and confirm passwords the same way login ([gpa/login.php:6](../gpa/login.php#L6)) and registration ([gpa/register.php:7](../gpa/register.php#L7)) do, by trimming them, so all three paths agree. The length check at line 62 then applies to the trimmed password.

**Note:** this prevents new lockouts but would not unlock accounts already affected. `qa_user_16` was unlocked separately on 2026-10-31: the owner stored a new password hash in phpMyAdmin. The F-24 bug itself is still unfixed.

**Checks to verify the fix** (after approval, using a new synthetic user such as `qa_user_21` / `gradeiq-test-21@example.com` in `gradeiq_test`):
1. `php -l gpa/settings.php` reports no syntax errors.
2. **The bug:** register `qa_user_21`; in Settings set a new password with a leading and trailing space → "Password changed successfully."; log out; log in with the password as typed → dashboard; log out; log in without the spaces → dashboard; log in with the old password → rejected.
3. **Regression (P-35):** wrong current password, mismatched confirmation, a new password shorter than 6 characters, and all-empty fields each still show their error message; a normal change still works and the old password is rejected afterwards.
4. **Edge case:** a new password that is only spaces, or under 6 characters once trimmed (e.g. "  abc  "), is rejected.
5. **Other paths unchanged:** registration and login with and without surrounding spaces still work (P-48); an existing account (e.g. `qa_user_09b`) still logs in.
6. Apache `access.log` shows no 5xx responses during the checks.
