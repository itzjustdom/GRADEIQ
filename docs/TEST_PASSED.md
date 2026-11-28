# GRADEIQ — Tests Passed

Consolidated from all testing completed on 2026-10-30 (Run 1 read-only checks, scenarios S1–S20, and the responsiveness check). No new tests were run to produce this version.
Only checks Claude actually ran and saw pass are listed. Failed, suspected and unverified findings are in `docs/TEST_FAILURES.md`. No passwords or secrets are recorded.

**Status:** every item below is a **confirmed pass** — the expected result was observed in the running app. Where a pass involves grades or GPA, it confirms the app is *internally consistent*; whether the grading rules themselves are correct is **unverified** (no official institutional policy; see U-01 in `TEST_FAILURES.md`).

**Environment and records:** see "Test basis" in `docs/TEST_FAILURES.md`. Database scenarios used `gradeiq_test`; records were checked through the app only.

---

## 1. Security and access control

| ID | Check | Steps | Expected | Observed | Records |
|---|---|---|---|---|---|
| P-08 | `logout.php` with no session | Open `logout.php` | Redirect to login | Ended on `login.html` | — |
| P-09 | Dashboard while logged out | Log out; open `dash.php` | Redirect; no data | Ended on `login.html` | — |
| P-10 | Settings while logged out | Log out; open `settings.php` | Redirect; no data | Ended on `login.html` | — |
| P-11 | Direct GET to form handlers | Open `login.php` and `register.php` directly | Redirect to `login.html` | Both redirected | — |
| P-53 | Logged-out deep links | After logout, request a dashboard edit link, a semester link and `settings.php` | Redirect; no data | All → `login.html`; responses contained no subject data | qa_user_12 (S20) |
| P-38 | Actions after logout | After logout, send add-subject, add-semester and settings requests | Redirect; nothing saved | All → `login.html`; on re-login only subject 29 (added before logout) existed | qa_user_02 (S10) |
| P-39 | Back button after logout | Log out; press Back | No dashboard data | Chrome's form-resubmission error page; no data shown | qa_user_02 (S10) |
| P-31 | Account isolation | As qa_user_08: open `?sem=11` and `?edit=20`; send edit, delete-subject and delete-semester requests for qa_user_07's records | Nothing seen or changed | No qa_user_07 data shown; qa_user_07 later saw subject 20 and semester 11 unchanged (attaching a subject *was* possible — F-10) | qa_user_07, 08; semester 11; subject 20 (S7) |
| P-49 | Switching accounts without logout | Log in as 17, add a subject, log in as 18 from the login page | Only 18's data | 18's own semester only; nothing from 17 | qa_user_17, 18; subject 46 (S17) |
| P-29 | HTML in semester name | Add a semester named with an `<img onerror>` tag | Shown as text; nothing runs | Plain text; no image element; console showed nothing | Semester 9, later deleted (S5) |

## 2. Accounts and authentication

| ID | Check | Steps | Expected | Observed | Records |
|---|---|---|---|---|---|
| P-18 | Registration | Register through the visible form | Account created; logged in; default semester | Dashboard with "Semester 1" for every new user | qa_user_01 … 20 |
| P-22 | Duplicate account details | Register with same username; same email; username in other case; email in other case; username with surrounding spaces; and once via the visible form | Rejected; nothing created | All six → `error=exists`, "Username or email already taken.", Register side shown | qa_user_02 (S2) |
| P-45 | Simultaneous registration | Send two identical registrations at once | One account | One logged in; the other `error=exists`; one semester (21) | qa_user_14 (S14) |
| P-12 | Register — server validation | Send: all fields empty; spaces-only username; email `not-an-email`; 4-character password | Rejected before any database call | `error=empty`, `empty`, `email`, `short` (all with Register side); Apache logged 302s | `qa_val_01` (not stored; Run 1) |
| P-13 | Register — browser validation | Check form validity with empty fields and a bad email | Browser blocks submission | Both invalid (a 4-character password passes in the browser; the server rejects it — P-14) | Run 1 |
| P-14 | Register — visible short-password flow | Register side; synthetic username/email; 4-character password; submit | Stay on Register side with error | "Password must be at least 6 characters." on Register side | Run 1; `screenshot-1793374780452-1.jpg` |
| P-15 | Login — server validation | Send both fields empty; password empty | Rejected before any lookup | Both `error=empty` | Run 1 |
| P-48 | Spaces around password at registration | Register with surrounding spaces; log in with and without them | Both work | Both logged in | qa_user_16 (S16, before F-24) |
| P-19 | Logout | Click "Log Out" in the dashboard nav; then open `dash.php` | Back to login; dashboard blocked | `login.html` both times | qa_user_01 (S1) |
| P-20 | Wrong password | Correct username, wrong password | Rejected | `error=invalid`, "Invalid username or password." | qa_user_01 (S1) |
| P-21 | Login | Log in with the username typed in upper case | Logged in | Dashboard with the user's semester | qa_user_01 (S1) |
| P-33 | Account details validation | Send taken username, taken email, bad email, blank username | Rejected with message | "already taken" ×2; "Please enter a valid email address."; "cannot be empty" | qa_user_09 (S8) |
| P-34 | Rename account | Settings → new username → Save | Saved; nav updated | "Account details updated."; nav shows new name | qa_user_09b (S8) |
| P-35 | Change password | Send wrong current, mismatch, too short, all empty; then change via the form; log in with old password, old username and new details | Errors for bad input; only new details work | Four correct error messages; "Password changed successfully."; old password and old username rejected; new details log in | qa_user_09b (S8) |
| P-50 | Rename lifecycle | Rename 19; register a new user with the freed name; try another user's name in different case; change own name's case; set an HTML username | Freed name reusable; others blocked; HTML shown as text | All as expected; nav showed `<i>qa_user_20</i>` as text; renamed back to `qa_user_20` | qa_user_19_renamed, qa_user_20 (S18) |

## 3. Records and data handling

| ID | Check | Steps | Expected | Observed | Records |
|---|---|---|---|---|---|
| P-24 | Edit subject | Edit link → 72% to 88% → Save | Updated; GPA recalculated | B+ 3.3; GPA 2.55 matches recomputation | Subject 3 (S3) |
| P-25 | Delete subject | Trash button → "Delete this subject?" → accept | Removed; GPA recalculated | Row gone; 4 subjects, 12 credits; `?edit=4` finds nothing | Subject 4 (S3) |
| P-42 | Edit from another semester's view | Open `?sem=19&edit=35` (subject in semester 18); change grade; Save | Subject stays in its own semester | Subject 35 updated and still in semester 18 | qa_user_12 (S12) |
| P-43 | Cancel edit | Open edit form; change fields; click Cancel | Nothing saved | Form back to "Add Subject"; subject unchanged | Subject 35 (S12) |
| P-28 | Add and switch semesters | Add a semester; open its tab; add a subject; open Semester 1 | Subjects kept per semester | Each semester shows only its own subject; hidden semester field followed the tab | Semesters 5, 6; subjects 15, 16 (S5) |
| P-46 | Real double-click | Double-click the semester "Add" button | One request | One semester created (24; blank name is F-18) | qa_user_14 (S14) |
| P-36 | Subject input limits and escaping | Send grade 150 and -5; credits 0; a name with a `<b>` tag | Clamped; HTML shown as text | 150 → 100% A+; -5 → 0% F; credits 0 → 1; name shown as text, no bold element | Subjects 22, 24, 25, 27 (S9) |
| P-47 | Special characters | Accented, quoted, `&`, HTML and Chinese names; `+` email; accented username; log in again | Shown safely; edit form round-trips | All kept as typed except emoji (F-23); edit form values identical; no HTML elements created; `+` email accepted; accented username logs in | qa_ügyfél_15; subjects 41–45 (S15) |
| P-26 | Change grading system | Settings → Hungarian 5.0 → Save | Saved; dashboard switches | "Grading system updated."; Hungarian scale and 1–5 grade field shown | qa_user_04 (S4) |
| P-32 | Default credits | Settings → 5 → Save; send 0, 99, "abc" | Saved; clamped 1–10; used on dashboard | "Default credits updated."; 0 → 1, 99 → 10; dashboard pre-fills 5 after re-login | qa_user_09 (S8) |
| P-52 | Unexpected settings values | Send invalid and missing grading system; credits 4.7; email with spaces; own email in upper case | Safe defaults | Invalid/missing → US 4.0; 4.7 → 4; spaces trimmed; upper case accepted; restored afterwards | qa_user_12 (S20) |

## 4. Grades and GPA (consistency only — rules unverified)

| ID | Check | Steps | Expected | Observed | Records |
|---|---|---|---|---|---|
| P-23 | US subjects and weighted GPA | Add 95%/3cr, 85%/4cr, 72%/2cr, 67%/1cr, 59.9%/3cr | Saved with letter and points; GPA from credits | A 4.0, B 3.0, C- 1.7, D+ 1.3, F 0.0; GPA 2.21 matches recomputed 2.2077 | Subjects 1–5 (S3) |
| P-51 | US boundaries | Save 22 values at and just below each boundary (97 … 59.99) | Saved letter matches the live preview | All 22 match (e.g. 89.99 → B+ 3.3, 90 → A- 3.7) | Subjects 47–68 (S19) |
| P-27 | Hungarian grades | Add grades 5–1; send 0 and 6 | Saved; out-of-range clamped | Points 5–1; 0 → 1, 6 → 5; GPA 3.26 matches recomputed 3.2588 | Subjects 7–13 (S4) |
| P-41 | Several semesters | 3 semesters with subjects; open each | Each shows its own GPA | 3.10, 2.44, 4.00 match recomputation | qa_user_11; semesters 15–17 (S11) |
| P-30 | Target GPA (US) | Set 3.0 (below GPA), 3.6 (above); send 9 and -1 | Messages match; clamped to 0–4 | "On target / Already there!" at 3.0; "approximately 94%" at 3.6; 9 → 4.00; -1 → 0.00 | qa_user_06 (S6) |
| P-44 | Target GPA (Hungarian) | Hungarian first; set 4.8 and 6 | Hungarian defaults and limits | Default 4.00; 4.8 accepted; 6 → 5.00 ("Max: 5"); needed grade "4.93/5" | qa_user_13 (S13) |

## 5. Pages, navigation and layout

| ID | Check | Steps | Expected | Observed | Records |
|---|---|---|---|---|---|
| P-01 | `index.html` | Load; check every link and local asset | Loads; links work | About, Creator, Guide, Login, Get Started → 200; `instyle.css` 200; no console errors | Run 1 |
| P-02 | `about.html` | Load; check links | Main links work | Home and "Get Started Free" → 200 | Run 1 |
| P-03 | `guide.html` | Load; check links | Nav links work | Home, About, Creator, Guide, Login → 200 | Run 1 |
| P-04 | `creator.html` | Load; check links | Nav links work | Home, About, Guide, Login → 200; `cstyle.css` 200 | Run 1 |
| P-05 | `login.html` | Load; inspect forms | Two forms | Login → `login.php`, Register → `register.php` (POST) | Run 1 |
| P-06 | Login/Register toggle | Click "Register", then "Login" | Panel flips and back | Flipped both ways | Run 1 |
| P-07 | Error messages on `login.html` | Open with `error=invalid`; with `error=exists` and `side=register` | Matching message and side | Both correct | Run 1 |
| P-37 | Logged-in navigation | Follow Logo, Dashboard, Settings while logged in | Pages load | All 200 | qa_user_02 (S10) |
| P-54 | Desktop layout | All 7 pages at 1024 and 1260 px | Nothing off-screen | No overflow or overlapping controls | qa_user_11 for logged-in pages |
| P-55 | Pages that fit smaller screens | `about.html` at 375 and 768 px; guide, creator, login, settings, index at 768 px | Nothing off-screen | No off-screen controls (dashboard at 768 fails — F-28) | — |
| P-56 | Login form on phones | `login.html` at 320×568, 375×667, 667×375 | Form and buttons visible | Form, Login button and Register link fully visible (logo overlap is F-32) | — |

## 6. Server and build checks

| ID | Check | Steps | Expected | Observed | Records |
|---|---|---|---|---|---|
| P-17 | PHP syntax | `php -l` on `login.php`, `register.php`, `logout.php`, `settings.php`, `dash.php` (not `config.php`) | No syntax errors | None in all five | Run 1 |
| P-16 | Background video | Load pages with `noon.mp4`; compare with `access.log` | Video served and plays | Only 200/206 in the log; zero 503 lines; video advanced ~10 s in 10 s | Run 1 |
| P-40 | Server stability, Run 2 | Check `access.log` | No server errors | 279 requests; no 5xx | S1–S10 |
| P-57 | Server stability, Run 3 | Check `access.log` | No server errors | 360 requests; no 5xx | S11–S20 |

---

## 7. Fix verifications (2026-10-31 – 2026-11-14)

Checks run after fixes; full details in `docs/FIXED_RECORDED.md`. `login.html` became `auth.php` with F-33, so rows before P-70 keep the name used when they were tested.

| ID | Fix | Check | Expected | Observed | Records |
|---|---|---|---|---|---|
| P-58 | F-24 | Settings: change password with edge spaces (current typed with spaces too); log in as typed, then without spaces, then with the old password | Both new forms work; old rejected | ✅ Dashboard, dashboard, rejected | qa_user_16 (restored to owner's password) |
| P-59 | F-24 | Settings errors: wrong current, mismatch, too short once trimmed, only spaces, all empty | Correct message each | ✅ All five correct | qa_user_16 |
| P-60 | F-24 | Register with edge spaces; log in with and without them; wrong password | Both work; wrong rejected | ✅ As expected | qa_user_21 (semester 33) |
| P-61 | F-06 | Register a new user | Name in greeting, nav and Settings | ✅ "Welcome back, qa_user_22" | qa_user_22 (semester 34) |
| P-62 | F-07 | Log out and log in; also existing `qa_user_01` and accented `qa_ügyfél_15` | Name shown everywhere | ✅ All three names shown, accents intact | qa_user_22, 01, 15 |
| P-63 | S-15 | Read `config.example.php` line 104; search it for `user_name` | Uses `username`; none left | ✅ As expected (code reading; owner confirmed `config.php`) | — |
| P-64 | F-25 A | Victim logs in carrying the attacker's session ID; attacker opens `dash.php` with the old ID | New ID issued; attacker sent to login | ✅ New ID; attacker → `login.html`; victim → dashboard | qa_user_22 |
| P-65 | F-25 A | Register while carrying a planted session ID | New ID; old ID rejected | ✅ As expected; greeting `qa_user_23` | qa_user_23 |
| P-66 | F-25 A | Chrome: session-ID hash before login, after login, after Log Out; replay old ID after logout | Changes twice; replay rejected | ✅ Changed twice; replay → `login.html` | qa_user_22 |
| P-67 | F-25 B | Session cookie from every PHP page; `document.cookie` in Chrome | `HttpOnly`; not visible to scripts | ✅ `path=/; HttpOnly` on all five pages; `PHPSESSID` not visible on login, dashboard, Settings | qa_user_22 |
| P-68 | F-25 | Log in, log out, then old session on `dash.php` | Cookie deleted with matching path; old session rejected | ✅ `Max-Age=0; path=/`; → `login.html` | qa_user_22 |
| P-69 | CH-01 | Register and Settings with a 7-character password; existing account login | Both rejected; existing login works | ✅ `error=short`; "at least 8 characters"; dashboard | qa_user_22 |
| P-70 | F-33 | Log in with a real click; use Chrome's Back command, and `history.back()` | Ends on the dashboard | ✅ Server redirected to `dash.php` in both; no page restored | qa_user_16, 24 |
| P-71 | F-33 | Register with real clicks; Back; Back again; Forward | Dashboard, previous page, dashboard | ✅ `dash.php`, `index.html`, `dash.php` | qa_user_24 |
| P-72 | F-33 | Scripted login; `history.back()` so Chrome restores the page from memory | Page reloads; ends on the dashboard | ✅ Restored for 193 ms (4 frames), then `dash.php` | qa_user_24 |
| P-73 | F-33 | Open `auth.php`, and follow the Login link on all 4 public pages, logged in and logged out | Logged in → dashboard; logged out → form | ✅ As expected; Index link clicked for real, others followed by script | qa_user_24 |
| P-74 | F-33 | Send 8 bad login and registration requests; show all 5 error messages | Correct `error=` value and message; no account created | ✅ All correct; Register side opens for register errors | — |
| P-75 | F-33 | Logged out: open `dash.php`, `settings.php`, `login.php`, `register.php`; click Log Out | All end on `auth.php` | ✅ As expected | qa_user_24 |
| P-76 | F-33 | Logged out: leave `auth.php` for Home; press Back | Form returns; no reload loop | ✅ Restored from memory, reloaded once, form remains | — |
| P-77 | F-33 | Click Log Out; press Back; 2 runs | No private data | ✅ Server redirected to `auth.php` both times | qa_user_24 |
| P-78 | F-10 | As qa_user_08, send Add Subject with `semester_id=11` (qa_user_07's semester) | Nothing saved | ✅ Subject not shown to qa_user_08 in semesters 11 or 12 | qa_user_07, 08 |
| P-79 | F-10 | As qa_user_08, send Add Subject for semester 999999, which doesn't exist | Nothing saved | ✅ Subject not shown | qa_user_08 |
| P-80 | F-10 | As qa_user_08, add a subject to their own semester | Saved | ✅ "QA F10 normal" shown in semester 12 | qa_user_08; semester 12 |
| P-81 | F-10 | Compare qa_user_07's semester 11 page before and after the attack | Unchanged | ✅ Identical page hash; no attack text | qa_user_07; semester 11 |
| P-82 | F-34 #7 | From semester 37, set the target to 3.8, then 3.2 | Saved; stays on semester 37 | ✅ POST then GET of `?sem=37`; 3.2 shown | qa_user_24; semester 37 |
| P-83 | F-34 #7 | After saving the target: Back, then Refresh | Nothing resent; target unchanged | ✅ Only GET requests; target still 3.2 | qa_user_24 |
| P-84 | F-34 #12, #13 | Settings: default credits 3 → 5; Refresh; Back | Message once; nothing resent | ✅ Message after save, none after Refresh; Back sent only GET; box showed 5 | qa_user_24 (restored to 3) |
| P-85 | F-34 #16 | Change password with a wrong current password | Error shown after the redirect; nothing changed | ✅ "Current password is incorrect." | qa_user_24 |
| P-86 | F-34 #16 | Change password; Back; change it back | Back resends nothing; the new password stays current | ✅ Back sent only GET; changing back with the new password succeeded | qa_user_24 (restored) |
| P-87 | F-34 #15 | Save account details unchanged | Message; values intact | ✅ "Account details updated."; username and email unchanged | qa_user_24 |
| P-88 | F-34 #14 | Save grading system unchanged | Message; still US | ✅ "Grading system updated." | qa_user_24 |
| P-89 | F-34 #8, #9 | Add semester "RETEST Sem A"; Refresh | Opens the new semester; no duplicate | ✅ Landed on `?sem=45`, tab active; no duplicate after Refresh | qa_user_24; semester 45 (later deleted) |
| P-90 | F-34 #1, #2, #3 | Add two subjects; Back twice; ask the server for the list | No prompt; nothing resent; no duplicates | ✅ Only GET requests; exactly subjects 84 and 85 | qa_user_24; subjects 84, 85 |
| P-91 | F-34 #4, #6 | Edit subject 84, credits 3 → 5; Back | Edit form closes; nothing undone | ✅ Landed on `?sem=45` without `edit=`; server still 5 | qa_user_24; subject 84 |
| P-92 | F-34 #5 (partly) | With real clicks, edit 84 to 7; Back to the edit page | Nothing undone | ✅ Server still 7. Note: Chrome showed its saved copy of the edit page (table 5, box 7); see the F-34 follow-up | qa_user_24; subject 84 |
| P-93 | F-34 #11 | Delete subject 85 (confirmation pop-up bypassed, same request) | Gone; stays on the semester | ✅ Landed on `?sem=45`; only 84 left | qa_user_24 |
| P-94 | F-34 #17 | Send Add Subject with `semester_id=11` (qa_user_07's) | Lands on plain `dash.php`; nothing saved | ✅ Plain `dash.php`, Semester 1 active; subject not found in semesters 11, 36 or 45 | qa_user_24; semester 11 |
| P-95 | F-21, F-34 #10 | Delete semester 45 (pop-up bypassed, same request) | A remaining semester is shown with its own subjects | ✅ Plain `dash.php`, "Subjects — Semester 1", its own subjects; Add form points at semester 36 | qa_user_24 |
| P-96 | F-08 | After deleting semester 45, open subject 84's edit link | No edit form; subject gone | ✅ No edit form | qa_user_24; subject 84 |
| P-97 | F-34 #10 | Add a subject straight after deleting a semester | Saved into a valid semester | ✅ "RETEST-AFTER-DELETE" saved in semester 36 | qa_user_24; subject 86 |
| P-98 | F-11 | Open the dashboard with no goal saved (2026-11-15) | No invented goal | ✅ "—", "Set a goal", "No goal yet", empty input with placeholder, no ruler goal marker | qa_user_25; semester 46 |
| P-99 | F-11 | Save goal 4.50 | Saved and shown | ✅ Summary, ruler and goal box show 4.50 | qa_user_25; semester 46 |
| P-100 | F-11 | Log out, log in | Goal kept | ✅ Still 4.50 | qa_user_25 |
| P-101 | F-11 | Change goal to 4.20 | Same goal updated | ✅ 4.20 | qa_user_25; semester 46 |
| P-102 | F-11 | Send goals 6 and 0.5 | Not saved | ✅ Still 4.20 | qa_user_25 |
| P-103 | F-11 | Send a goal for semester 11 (qa_user_07's) | Refused | ✅ Own goal unchanged; database not inspected | qa_user_25; semester 11 |
| P-104 | F-11, F-08 | Create semester 49, set goal 3.33, delete it | Deleted with its goal, no error | ✅ No foreign-key error; semester gone | qa_user_25; semester 49 |
| P-105 | GE-01, HG-01 | `test/calc_test.php`: (5,4), (4,5), (6,3), (3,1 failed) (2026-11-18) | 3.87 | ✅ 3.87 (3.39 before the fix) | none (no database) |
| P-106 | GE-01, HG-02 | `test/calc_test.php`: (5,4), (4,5), (6,1 failed), (3,1 failed) | 4.44 | ✅ 4.44 (2.72 before the fix) | none (no database) |
| P-107 | GE-01 | Dashboard: add a failed course (4 cr, grade 1) next to a 6-cr grade 5 | Average stays 5.00 | ✅ 5.00; row shows "Failed, Retake needed" | qa_user_25; semester 46, subject 91 (deleted) |
| P-108 | GE-01 | Then add a passed course (4 cr, grade 3) | (30 + 12) ÷ 10 = 4.20 | ✅ 4.20; no PHP warnings | qa_user_25; semester 46, subject 92 (deleted) |
| P-109 | GE-01, GE-D7 | New Dashboard (19 Nov design, branch `ui1.0`, 2026-11-19): overall average and credits earned over 2 semesters | (9 + 30 + 15) ÷ 12 = 4.50; 12 earned | ✅ 4.50; 12 | qa_user_25; semesters 46, 50 |
| P-110 | GE-D7 | Add a failed course (4 cr) on the semester page | Overall unchanged; still to pass 4 cr; semester shows 4 cr failed | ✅ 4.50; 4 cr "From 1 failed course"; semester 3.00 · 3 · 4 cr | qa_user_25; subject 94 (deleted) |
| P-111 | GE-D7 | Add a course from the Dashboard (2 cr, 4); edit the failed one to grade 2 | Returns to the right page; overall 70 ÷ 18 = 3.89 | ✅ dash.php / semester.php?id=50; 3.89; 18 earned; 0 cr to pass | qa_user_25; subjects 94, 95 (deleted) |
| P-112 | F-19 | Edit a course with a blank name | Not saved; old name kept | ✅ Name kept | qa_user_25; subject 94 |
| P-113 | F-18 | Add a semester with a blank name | Not added | ✅ Sidebar unchanged | qa_user_25 |
| P-114 | D-14 | Add semester "MIG2 Test Semester" | Opens its page, becomes current (newest); empty state + add row; older arrow only | ✅ semester.php?id=51; marked Current | qa_user_25; semester 51 (deleted) |
| P-115 | F-11, D-14 | Set goal 4.10 for the current semester; open another student's semester page (id 11) | Goal shown on Dashboard; foreign page refused | ✅ "Goal 4.10 · Below your goal so far"; redirected to semesters.php | qa_user_25; semesters 51, 11 |
| P-116 | D-14 | Delete semester 51 (2+ semesters) | Deleted with its goal; back to Semesters | ✅ semesters.php; sidebar back to 2 semesters | qa_user_25 |
| P-117 | D-09 | Settings: save default credits 12 | Rejected with the D-09 message; value kept | ✅ | qa_user_25 |
| P-118 | D-14 | 390 px width: dash, semesters, semester, settings | No sideways scroll; tab bar instead of sidebar | ✅ all 4 | qa_user_25 |
| P-119 | D-14 | Sidebar "+ Add Semester" link; peek and pin on the new Dashboard; console | Pop-up opens; peek floats and pins; no errors | ✅ | qa_user_25 |
| P-120 | D-14 | Open `partials/*.php` and `course_actions.php` directly | Nothing shown | ✅ 404 for all 4 | logged out |
| P-122 | GE-08 | `test/calc_test.php`, "Average is kept exact, not rounded inside the calculation" (2026-11-20) | 39 ÷ 9 kept exact | ✅ 4.3333333333333 (FAILED with 4.33 before the fix); all 7 tests PASS | none (no database) |
| P-123 | GE-08, D-15 | Dashboard, Semesters, semester pages as qa_user_25 after the fix | Averages still shown to 2 decimals; goal check on the rounded average | ✅ 4.50 / 3.00 / 5.00; "goal met"; no PHP errors | qa_user_25 |
| P-124 | GE-07 | `test/calc_test.php`: only failed courses, and no courses, give `null` (2026-11-20) | No average, not 0.00 | ✅ both PASS (FAILED with 0.0 before); all 9 tests PASS | none (no database) |
| P-125 | GE-07 | newbie: current semester with only a failed course; Dashboard and semester page | "None yet", 0 earned, failed shown; overall from other semesters; no 0.00 | ✅ "None yet" · 0 · 4 cr; overall 3.98; still to pass 14 cr from 3 failed courses; no warnings | newbie (owner's own test data) |
| P-126 | GE-04 | `test/calc_test.php`: `validHuGrade()` with "3", "1", "4.5", "7", "0", "", "abc" (2026-11-20) | 3 and 1 accepted; the rest null | ✅ all 7 PASS (FAILED before the checker existed); all 16 tests PASS | none (no database) |
| P-127 | GE-04 | Send Add Course with grade 4.5, 7, 0, empty; then 3; then Edit it to 7 | Nothing saved for bad grades; 3 saved; edit refused | ✅ 0 saved, then 1; grade stays 3; course deleted after | newbie; semester 57, subject 126 (deleted) |
| P-128 | GE-05 | `test/calc_test.php`: `validCourseCredits()` / `creditsNeedConfirm()` with 0, 6, 30, 31, 99, 100, 2.5, -1, "", "abc" (2026-11-20) | 0–99 accepted; 31–99 need confirming; the rest null | ✅ all 13 PASS (FAILED before) | none (no database) |
| P-129 | GE-05, F-20 | Send Add Course with credits 120, 2.5, -1; 35 without and with confirmation; 0; 6. Edit 6 → 40 without and with confirmation | Bad credits not saved; 31–99 only after confirming; 0 allowed | ✅ as expected; test courses deleted | newbie; semester 57 |
| P-130 | GE-05 | Dashboard: add 35 credits → question shown once with the row refilled; reload; "Yes" | Question once, refilled; saved only after "Yes" | ✅ "35 credits is a lot for one course…"; gone on reload; saved 35 | newbie |
| P-131 | GE-05 (owner's bug) | Ask for 43, change the box to 44, click "Yes, 43 Credits" | Not saved; asks "Yes, 44" | ✅ nothing saved; "Yes, 44 Credits" with 44 refilled; "Yes, 44" saves 44. Tests: "Confirming 43 does not save 44: asked again" etc., 4 PASS (FAILED before) | newbie (course deleted) |
| P-132 | GE-05, F-20 | Visual check in Chrome: Dashboard add row, 35 credits, grade 4, real clicks; then the same question at phone width (390 px frame, 36 credits, not confirmed) (2026-11-20) | Question box readable under the add row; buttons fit; no sideways scrolling on a phone; "Yes" saves | ✅ box full width under the row on desktop; at 390 px the box is 307 px wide, page 371 px in a 386 px view (no sideways scroll); "Yes, 35 Credits" saved "35 credits · 4 jó"; no console errors | newbie; semester 57 (test course 139 deleted; the 36 was never saved) |
| P-133 | GE-06, HG-03, HG-05 | `test/calc_test.php`: 5 new 0-credit tests; then in Chrome, Dashboard add row "GE06 PE", 0 credits, grade 5, real clicks (2026-11-20) | 0-credit course shown as completed; no average, credits earned, still to pass or credits bar changes | ✅ 5 PASS (all 38); row "0 credits · Completed · 5 jeles"; 3.49 / 214 / 10 cr / 3.01 before and after; no console errors | newbie; semester 57 (test course 143 deleted) |
| P-134 | GE-04 part 2 | `test/calc_test.php`: 12 new "Not Yet" tests: in progress leaves the average and credits earned unchanged, is not failed, counts as in progress; credits in progress add up; only in-progress courses give no average; empty / spaces / missing grade mean Not Yet, "4" and "0" don't (2026-11-20) | All pass after the change | ✅ 9 FAILED before (in progress counted as failed; `isInProgress`, `creditsInProgress`, `isNotYetGrade` missing), 3 passed by luck; all 50 PASS after | none (no database) |
| P-135 | GE-04 part 2, D-16 | Chrome, real clicks: add "GE04 NotYet" 5 cr left on Not Yet; grade it 4 in the row; set it back to Not Yet in the edit row; add "GE04 Big NotYet" 35 cr on Not Yet → "Are you sure?" → Yes; grade it 1 in the row; send grades 7, 0, 4.5 directly; 390 px phone frame (2026-11-20) | In progress listed first, amber; no Final number changes; grading moves it to Graded; back to Not Yet works; Not Yet kept through "Are you sure?"; no second question in the row; bad grades refused; fits a phone | ✅ add row starts on Not Yet; 3.49 / 214 / 10 cr / 3.01 unchanged with 5 then 40 cr in progress, bar "5 in progress"; grade 4 → 3.50 / 219 / 3.05; back to Not Yet → semester page "Failed 0 cr" (old maths: 5); 35 cr box with Not Yet still selected, saved in progress; grade 1 → failed 35, still to pass 45, no question; 7 / 0 / 4.5 refused; phone 371 px in 386 px, no sideways scroll; no console errors or PHP warnings | newbie; semester 57 (test courses 144, 145 deleted; numbers back to 3.49 / 214 / 10 cr / 3.01) |
| P-136 | F-01, F-02, F-03, F-04 (part) | Retest 2026-11-28: load `index.html`, `about.html`, `guide.html`, `creator.html`, `auth.php`; request every local link and stylesheet/script; check every `#` link has a target | No 404s; "Create a Free Account" and footer links work; no `shared.css` | ✅ every local link and asset 200; Guide CTA → `auth.php#a-register` (200); footer About → `about.html` (200); creator loads only `main.css` and `enhance.js` (200), no `shared.css`; all 11 Guide contents links have targets. **Not passed:** creator GitHub `[GITHUB_URL]` and Email `[EMAIL_LINK]` → 404 (F-04 stays open) | logged out |
| P-137 | F-15, F-16, F-17 | Semester page with failed courses, dark and light mode; text of the Dashboard, Semesters, Settings, every semester page and the public pages | A 1 is styled as failed; grade words match the grade buttons; no broken reference text | ✅ failed rows: digit and "Failed" in rose (dark rgb 255 107 129, light rgb 192 18 60), passed: normal digit, "Completed" in lime; saved grades read "5 jeles … 1 elégtelen", matching the buttons' words; no "lent", no "A/B/C/D" or "Fail (1)" anywhere | newbie; semester 56 (read only) |
| P-138 | F-27, F-28 | Dashboard in a 375 × 667 frame and a 768 × 1024 frame | Nothing off-screen; no sideways scrolling | ✅ 375: page 360 px in a 360 px view; Add Course, 8 in-row Save buttons, 8 "…" menus, goal controls and the 3-tab bar all inside; scrolls down. 768: page 753 in 753; sidebar shown, all controls inside | newbie (read only) |
| P-139 | F-31 | Settings, Semesters and a semester page at 375 × 667 | Log Out and every control reachable | ✅ no sideways scroll on all three; Settings: Log Out, 3 Save buttons, 6 fields inside; Semesters: Add Semester and 5 semester rows inside; semester page: Add Course, 9 "…" menus, semester menu inside | newbie (read only) |
| P-140 | F-29, F-30 | `index.html` at 375 × 667, 320 × 568 and 667 × 375; `guide.html` at 375 × 667; open the phone Menu | Log In reachable; page scrolls; nothing cut off | ✅ no sideways scroll at any size; pages scroll down; hero buttons and call-to-action inside; Menu opens with "Log In" (→ `auth.php`) fully on screen at every size | logged out |
| P-141 | F-32 | `auth.php` (logged-out copy) at 320 × 568 and 375 × 667 | Logo overlaps nothing | ✅ the new page has no link bar; the logo overlaps no link, button or field; no sideways scroll; both submit buttons inside | logged out |
| P-142 | F-09 | New account `qa_user_27` (one semester, 58): look for Delete Semester; send a delete request for it; then add a 2nd semester (59), check the control, delete 59 | Last semester refused; deleting works with two | ✅ control hidden with one semester; request → back to `semester.php?id=58`, semester still there; with two, the control shows on both and deleting 59 works (→ `semesters.php`) | qa_user_27; semester 58 kept, 59 created and deleted |
| P-143 | F-04, F-05 | `auth.php`: look for "Forgot password?", "Remember me" and empty links | No control that does nothing | ✅ no "Forgot password?", no "Remember me" checkbox (0 checkboxes), no empty or `#`-only links; links: skip link, logo → `index.html`, the Log In ⇄ Create an Account switch | logged out |
| P-121 | Phase 3, TR-05 | Import the hand-fixed `gradeiq_schema.sql` into an empty throwaway database (owner, 2026-11-20); compare `SHOW CREATE TABLE` | Same structure as `gradeiq_test`, CHECK rules included | ✅ `semesters` and `semester_totals` identical (only `AUTO_INCREMENT` differs, as expected for an empty database) | throwaway import database; no test data |

**Total: 143 confirmed passes** (P-01 – P-143; updated 2026-11-28).
