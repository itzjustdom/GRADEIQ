# GRADEIQ — Fixed Record

One entry per resolved failure, newest first. Failure IDs match `docs/TEST_FAILURES.md`. No passwords or secrets are recorded here; test logins are in the git-ignored `docs/test-accounts.local.md`.

---

## Retest of 2026-11-28 — findings fixed by the new design, and F-09

| | |
|---|---|
| **Status** | ✅ Resolved: F-01, F-02, F-03, F-09, F-15, F-16, F-17, F-27, F-28, F-29, F-30, F-31, F-32. Chrome on Windows, `gradeiq_test`. |
| **Date verified** | 2026-11-28 |
| **Fixed by** | The 19 Nov design migration (`ui1.0`, TR-D8): new pages, stylesheets and course rows. F-09: the last-semester check in `semester.php` (19 Nov). Retested by Claude at the owner's request, instead of assuming the migration fixed them. |
| **Original evidence** | `docs/TEST_FAILURES.md` (scenarios S4, S5 and the responsiveness check) |

### What fixed each one
| Finding | Cause before | Now |
|---|---|---|
| F-01, F-02 | Links to `signup.html` and `about2.html`, which don't exist | All links point to existing pages |
| F-03 | `creator.html` requested `shared.css` | Every page loads only `assets/css/main.css` and `assets/enhance.js` |
| F-15 | `str_contains($letter, 'a')` gave "Fail" the top-grade style | Rows style a 1 with `.grade.is-failed` and a "Failed" status in rose |
| F-16, F-17 | Invented letters (A–D, "Fail (1)") and a broken reference table | Grades show the digit and the Hungarian word (`huWord()`); the reference table is gone |
| F-27 – F-31 | No `@media` rules and `overflow: hidden` on the old stylesheets | Phone-first layouts; a tab bar on phones; a Menu with Log In on the public pages |
| F-32 | The login page's link bar under the logo | The new login page has only the logo at the top |
| F-09 | Delete Semester had no count check | `semester.php` deletes only when the student has more than one semester |

### Verification — 2026-11-28
P-136 – P-143 in `docs/TEST_PASSED.md`. Widths were tested in exact-width frames in desktop Chrome (375 × 667, 320 × 568, 667 × 375, 768 × 1024): no page scrolled sideways, and every button, link and field checked was inside the screen.

### Not verified / left as it is
- Real phones, tablets and other browsers (U-05).
- F-16: the `letter_grade` column still stores the old letters ("A ", "B " … "Fail (1)"); nothing displays it.
- Still open after the same retest: F-04 (creator placeholders), F-23 (emoji), F-35 ("3.0" credits), S-11 (help text describes features not built yet).

### Test data left
New account `qa_user_27` with semester 58 "Semester 1" (kept, as with other QA accounts). Semester 59 and courses 154–156 were created and deleted.

---

## F-11 — Target GPA lost on logout

| | |
|---|---|
| **Status** | ✅ Resolved in `gradeiq_test`, Chrome on Windows. The original `gradeiq` database is unchanged. |
| **Date fixed** | 2026-11-15 (Grade Engine phase 0, `GRADEIQ_1.0_THESIS_READY.md`) |
| **Fixed by** | Database change and the save/load code: project owner, coached by Claude. The "no goal yet" display (last five template changes): Claude, on the owner's command. Verified by Claude. |
| **Severity / area** | Medium · Data integrity (goals) |
| **Original evidence** | Scenario S6, `docs/TEST_FAILURES.md` |

### The failure
A saved goal disappeared after logging out. With no goal saved, the dashboard showed an invented one (4.00 on the Hungarian scale).

### Root cause (confirmed)
- `dash.php` kept the goal only in `$_SESSION`, which is emptied at logout. The `target_gpa` table existed but was never used.
- The page fell back to a fixed default when the session had no goal.
- `target_gpa` itself allowed two goals for one semester, and its foreign keys had no delete rule, so a semester with a goal could not have been deleted (noted under F-08).

### The fix
**Database (`gradeiq_test`, phpMyAdmin, after a backup; the table was empty):**
```sql
ALTER TABLE target_gpa
  DROP FOREIGN KEY target_gpa_ibfk_1,
  DROP FOREIGN KEY target_gpa_ibfk_2;

ALTER TABLE target_gpa
  ADD UNIQUE KEY one_goal_per_semester (semester_id),
  ADD CONSTRAINT target_gpa_user_fk FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
  ADD CONSTRAINT target_gpa_sem_fk  FOREIGN KEY (semester_id) REFERENCES semesters(id) ON DELETE CASCADE;
```

**Saving (`dash.php`, Set Target handler):** the goal is saved only if the semester belongs to the user and the value is within 1.00–5.00 (0–4 on the hidden US scale); otherwise nothing is saved, with no silent clamping. One query inserts or updates: `INSERT … ON DUPLICATE KEY UPDATE target = VALUES(target)`.

**Loading:** `SELECT target FROM target_gpa WHERE semester_id = ? AND user_id = ?`. No row means no goal (`$hasGoal = false`): the summary shows "—" and "Set a goal", the goal box shows "No goal yet", the input is empty with the placeholder "e.g. 4.00", and the ruler draws no goal marker.

**Interim:** the goal belongs to the semester being viewed. Once the current semester exists (D-13), it moves to the current semester.

### Verification — 2026-11-15, `gradeiq_test`, `qa_user_25`
P-98 – P-104 in `docs/TEST_PASSED.md`. In short:

| Check | Result |
|---|---|
| `SHOW CREATE TABLE target_gpa` | ✅ Unique key and both cascade keys present |
| `php -l gpa/dash.php` | ✅ No syntax errors |
| No goal saved | ✅ "—", "Set a goal", "No goal yet", empty input, no goal marker; caption says "goal not set" |
| Save 4.50, log out, log in | ✅ Still 4.50 |
| Change to 4.20 | ✅ Shows 4.20 (updates the same row) |
| Send 6 and 0.5 | ✅ Not saved; still 4.20 |
| Send a goal for semester 11 (qa_user_07's) | ✅ Refused by the ownership check; own goal unchanged. Not confirmed in the database itself (see below) |
| Delete a semester that has a goal | ✅ Deleted without a foreign-key error |
| Console | ✅ No errors |

Results were checked through the app's pages, not by reading the database.

### Not verified
- That `target_gpa` holds no row for semester 11: confirm in phpMyAdmin (Browse should show only the row for semester 46).
- Other browsers; the hidden US scale.

### Test data left
`qa_user_25`: semester 46 has the goal 4.20. Semester 49 "GOAL cascade test" was created, given the goal 3.33, and deleted.

---

## F-34 and F-21 — Back and Refresh repeated or undid saves; a deleted semester's subjects stayed on screen

| | |
|---|---|
| **Status** | ✅ Resolved in Chrome on Windows (other browsers not tested). One follow-up noted below. |
| **Date fixed** | Dashboard handlers 2026-11-08 – 2026-11-10 (commits `8cd5c7f`, `bc389db`); Set Target and Settings 2026-11-14; full retest 2026-11-14 |
| **Fixed by** | Dashboard handlers: project owner, coached by Claude. Set Target and Settings: Claude, with the owner's approval. Verified by Claude. |
| **Severity / area** | F-34: High (provisional) · F-21: Medium · Data integrity |
| **Original evidence** | F-34: owner's reports 2026-11-07 and 2026-11-08, 17-row test table. F-21: scenario S11. Both in `docs/TEST_FAILURES.md`. |

### The failure
After saving any form, Back or Refresh could send the same form again. That created duplicate subjects and semesters, put back older edits and targets, and could silently change a password back to the old one. Separately, right after deleting a semester, the page still listed that semester's subjects under a blank heading (F-21).

### Root cause (confirmed)
- No form on `dash.php` or `settings.php` redirected after saving. The server saved, then sent the result page in reply to the form, so each save became its own history entry, and going back to it meant sending the form again.
- `dash.php` chose the semester to show from the submitted `semester_id`, even when that semester had just been deleted (F-21).
- After an edit, the address kept `edit=<id>`, so the edit form stayed open.

### The fix: Post/Redirect/Get
Every form now saves, then tells the browser to load a normal page with `header('Location: …'); exit;`. History holds only normal pages, so Back and Refresh never resend a form.

| Form | After saving, the browser goes to |
|---|---|
| Add semester | `dash.php?sem=<new id>` (from `lastInsertId()`) |
| Delete semester | Plain `dash.php`, showing the first remaining semester (fixes F-21) |
| Add subject | `dash.php?sem=<id>` if the semester is the user's; otherwise plain `dash.php` |
| Edit subject | `dash.php?sem=<id>`, so the edit form closes |
| Delete subject | `dash.php?sem=<id>` |
| Set target | `dash.php?sem=<id>` from a new hidden `semester_id` field; plain `dash.php` if it is missing |
| Settings, all four forms | `settings.php`, with the success or error message carried across in the session |

Settings shows a message after saving, which a redirect would lose. One block after the four handlers keeps it for one page load (a "flash message"):

```php
// settings.php, after the four handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['flash_success'] = $success;
    $_SESSION['flash_error']   = $error;
    header('Location: settings.php');
    exit;
}

$success = $_SESSION['flash_success'] ?? '';
$error   = $_SESSION['flash_error']   ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
```

### Verification — 2026-11-14, `gradeiq_test`, `qa_user_24`
P-82 – P-97 in `docs/TEST_PASSED.md`. In short:

| Check | Result |
|---|---|
| `php -l` on `dash.php` and `settings.php` | ✅ No syntax errors |
| Every dashboard form: save, then Back and Refresh | ✅ Only normal page loads; no resubmission prompt; no duplicates; nothing undone |
| Every Settings form, including a wrong and a correct password change | ✅ Message shown once after the redirect; Back resends nothing |
| Add semester; edit subject | ✅ Opens the new semester; the edit form closes |
| Add Subject aimed at another user's semester | ✅ Lands on plain `dash.php`; nothing saved |
| Delete a semester, then add a subject from that page (F-21, #10) | ✅ A remaining semester is shown with its own subjects; the new subject is saved |

Results were checked through the app's pages and network log, not by reading the database. Delete confirmations were bypassed in the test browser, because the pop-up blocks the test tools; the same request was sent.

### Follow-up (not done)
- **An out-of-date page after Back.** Chrome can show its saved copy of an earlier page without asking the server (P-92). Nothing is undone automatically, but saving from that old copy on purpose would overwrite newer data. The same `pageshow` reload used in `auth.php` (F-33) on `dash.php` and `settings.php` would fix it.
- Not tested: Firefox, Safari, phones, and actually switching the grading scale.

### Test data left
Semester 45 and subjects 84 and 85 were created and deleted. Subject 86 "RETEST-AFTER-DELETE" remains in semester 36. Default credits and the password of `qa_user_24` were restored.

---

## F-08 — Deleting a semester left its subjects behind

| | |
|---|---|
| **Status** | ✅ Resolved in `gradeiq_test`. The original `gradeiq` database is unchanged (kept as the rollback copy). |
| **Date fixed** | Database change by 2026-11-08 (schema snapshot `66996fe`); retested 2026-11-14 |
| **Fixed by** | Project owner (SQL in phpMyAdmin), coached by Claude. Verified by Claude. |
| **Severity / area** | High · Data integrity |
| **Original evidence** | Scenarios S5 and S11, `docs/TEST_FAILURES.md` |

### The failure
Deleting a semester removed only the semester. Its subjects stayed in the database and could still be opened through their edit links.

### Root cause (confirmed)
The `subjects` table had no foreign key to `semesters`, so the database did not know a subject belonged to a semester. `dash.php` deletes only the `semesters` row.

### The fix
Foreign keys with `ON DELETE CASCADE`, so the database removes the dependent rows itself. Existing orphan rows had to be removed first, because MariaDB refused the key while they existed (error #1452).

```sql
-- gradeiq_schema.sql (snapshot of gradeiq_test)
ADD CONSTRAINT `subjects_sem_fk`     FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE;
ADD CONSTRAINT `semesters_user_fk`   FOREIGN KEY (`user_id`)     REFERENCES `users` (`id`)     ON DELETE CASCADE;
ADD CONSTRAINT `grade_history_ibfk_1` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`)  ON DELETE CASCADE;
ADD CONSTRAINT `grade_history_ibfk_2` FOREIGN KEY (`user_id`)    REFERENCES `users` (`id`)     ON DELETE CASCADE;
```

### Verification
| # | Check | Result |
|---|---|---|
| 1 | Earlier test: delete semester 44 | ✅ Subjects 80 and 81 removed with it |
| 2 | 2026-11-14 (P-96): delete semester 45, then open subject 84's edit link | ✅ No edit form; subject gone |

### Left as it is
- ~~The `target_gpa` keys have no delete rule~~ Fixed 2026-11-15 with F-11 (cascade keys added).
- The original `gradeiq` database has no cascade keys. It stays frozen until after launch.
- A delete is permanent; undo and soft delete are planned as PL-04 in `docs/PLANS.md`.

---

## F-10 — A user could attach a subject to another user's semester

| | |
|---|---|
| **Status** | ✅ Resolved |
| **Date fixed** | 2026-11-07 |
| **Fixed by** | Project owner, coached by Claude. Verified by Claude. |
| **Severity / area** | Medium · Security & account access |
| **Original evidence** | Scenario S7, `docs/TEST_FAILURES.md` |

### The failure
`qa_user_08` sent an Add Subject request with `semester_id=11`, a semester owned by `qa_user_07`. Subject 21 was saved under semester 11. `qa_user_08` could see it under a blank heading. `qa_user_07` did not see it, and their data was unchanged, so nothing leaked.

### Root cause (confirmed)
The semester ID comes from a hidden form field, so the browser sends it and a user can change it. Add Subject saved that value without checking who owned the semester. Delete and Edit were already protected by `AND user_id = ?` in their `WHERE`, but an `INSERT` has no `WHERE`, so it needed a separate check first. This is a form of IDOR (insecure direct object reference).

### The fix
Before saving, `dash.php` asks the `semesters` table whether the semester belongs to the logged-in user. The subject is only saved if there is a name **and** a matching row:

```php
// dash.php, Add Subject block
$stmt = $db -> prepare('SELECT id FROM semesters WHERE id = ? AND user_id = ?');
$stmt -> execute([$semId, $userId]);
$ownSemester = $stmt -> fetch();
if ($subName && $ownSemester) {
    // INSERT INTO subjects ... (unchanged)
}
```

### Verification — 2026-11-07, `gradeiq_test`

| # | Check | Result |
|---|---|---|
| 1 | `php -l gpa/dash.php` | ✅ No syntax errors |
| 2 | `qa_user_08` adds a subject to `qa_user_07`'s semester 11 | ✅ Nothing saved |
| 3 | `qa_user_08` adds a subject to a semester that doesn't exist | ✅ Nothing saved |
| 4 | `qa_user_08` adds a subject to their own semester 12 | ✅ Saved ("QA F10 normal") |
| 5 | `qa_user_07`'s semester 11 page before and after | ✅ Identical |

Results were checked through the app's pages, not by reading the database directly.

### Left as it is
- The rejection is silent: the page reloads with no message. An error message is planned as PL-03 in `docs/PLANS.md`.
- Subject 21 from the original test remains as test data.

---

## F-33 — Logged-in user could return to the login page with Back

| | |
|---|---|
| **Status** | ✅ Resolved in Chrome on Windows (other browsers not tested) |
| **Date fixed** | Code finished 2026-11-06; full test 2026-11-07 |
| **Fixed by** | Project owner, coached by Claude. Verified by Claude and the owner. |
| **Severity / area** | Low · Core functionality (usability) |
| **Original evidence** | Owner's report, 2026-11-06. First noted in U-07 as "login page doesn't detect a logged-in user". |

### The failure
After logging in, pressing Back showed the login page while the user was still logged in, and Forward returned to the dashboard. No private data was exposed.

### Root cause (confirmed)
- Nothing kept logged-in users off the login page. `requireLogin()` only guards in the other direction.
- The login page was `login.html`, and Apache serves `.html` files without running PHP, so it could not check the session.
- Chrome can restore a page from memory (the back/forward cache) without asking the server, so a server check alone does not always run. This happens only some of the time, even though `auth.php` sends `Cache-Control: no-store`.

### The fix
**Rename:** `login.html` became `auth.php`. `login.php` stays as the separate form handler. 13 references in 7 files now point to `auth.php`, including the `requireLogin()` redirect (the owner changed `config.php` and `config.example.php`).

**Guest guard:** a shared `requireGuest()` function, placed next to `requireLogin()` in `config.php` (mirrored in `config.example.php`), is called at the top of `auth.php`. The check was first written directly in `auth.php`, then moved into the function so the rule lives in one place:

```php
// config.php (mirrored in config.example.php)
function requireGuest() {
    if (!empty($_SESSION['user_id'])){
        header('location: dash.php');
        exit;
    }
}
```

```php
<?php
// top of auth.php
require_once 'config.php';
requireGuest();
?>
```

`config.php` is ignored by git, so any new copy of the project must include this function, or `auth.php` will fail with a fatal error.

**Restore handler in the script at the bottom of `auth.php`:**

```js
window.addEventListener('pageshow', (event) => {
  if(event.persisted){
    location.reload();
  }
});
```

**How it behaves:** Back either reaches the server directly, or restores the page and reloads. Either way PHP redirects to `dash.php`, and that history entry becomes the dashboard. A second Back goes to the page before login, such as `index.html`.

### Verification — 2026-11-07, `gradeiq_test`, Chrome 158 on Windows 11

| # | Check | Result |
|---|---|---|
| 1 | Back after a real-click login, 2 measured runs | ✅ Server redirected to `dash.php`; no page restored |
| 2 | Back after a real-click registration (`qa_user_24`) | ✅ Server redirected to `dash.php`; no page restored |
| 3 | Back after a scripted login | ✅ Restored from memory for 193 ms (4 frames), reloaded, ended on `dash.php` |
| 4 | Owner's manual test with the real Back button | ✅ Ended on the dashboard; second Back went to `index.html` |
| 5 | Second Back and Forward after registration | ✅ `index.html`, then `dash.php` |
| 6 | Login links on all 4 public pages | ✅ Reach the form logged out and `dash.php` logged in |
| 7 | 8 login and registration rejection requests; all 5 error messages | ✅ Correct redirect and message; no data created |
| 8 | Logged-out Back to a restored form | ✅ One reload, no loop, form remains |
| 9 | Back after logout, 2 runs | ✅ Server redirected; no private data shown |
| 10 | `php -l` on `auth.php`, `login.php`, `register.php`, `logout.php` | ✅ No syntax errors |
| 11 | After moving the check into `requireGuest()`: `php -l` on `auth.php` and `config.example.php`; request `auth.php` logged out and logged in | ✅ No syntax errors; form with no warnings; logged-in user redirected to `dash.php` |

Checks 1–10 ran before the check moved into `requireGuest()`. Check 11 used direct HTTP requests, not Chrome.

### Not verified
- The Back button in Chrome since the move to `requireGuest()` (the logic is unchanged)
- Safari, Firefox, Edge and mobile browsers
- JavaScript turned off
- Why real-click logins were not restored from memory while the scripted login was

### Behaviour left as it is
- A login sent while already logged in switches accounts (see P-49). It needs valid credentials, and the form is no longer normally reachable while logged in.

---

## F-25 — Session ID never changes; session cookie readable by scripts

| | |
|---|---|
| **Status** | ✅ Resolved (both parts) |
| **Date fixed** | 2026-11-04 |
| **Fixed by** | Part A in `login.php`/`register.php`: Claude, at the owner's request. `logout.php` and part B in `config.php`: project owner. Verified by Claude. |
| **Severity / area** | Medium · Security & account access |
| **Original evidence** | Scenario S17 (session-ID hashes unchanged; cookie readable by JavaScript), `docs/TEST_FAILURES.md` |

### The failure
- **Part A — session fixation:** the session ID (`PHPSESSID`) stayed the same before login, after login, after switching user and after logout. **Owner's demo, 2026-11-04:** an Incognito "attacker" window copied its session ID into a normal "victim" window; the victim logged in as `qa_user_17`; the attacker window then opened `qa_user_17`'s dashboard **without a password**.
- **Part B — no HttpOnly:** `document.cookie` showed `PHPSESSID`, and `session_get_cookie_params()` reported `httponly => false`, so any script on a page could read the session ticket.

### Root cause (confirmed)
- No new session ID was issued when a user logged in or registered (no `session_regenerate_id()`).
- `logout.php` emptied the session on the server (`session_destroy()`) but left the cookie in the browser.
- The session was started with PHP's defaults (`session_start()` with no options), where HttpOnly is off.

### The fix

**Part A — new ID at every login door, before `user_id` is stored** (owner chose `false`: the old, logged-out session is left for PHP to clean up, which avoids lost sessions on unstable connections; it stays harmless because it never held a login):

```php
// login.php — first line inside the success branch (line 19)
session_regenerate_id(false);

// register.php — just before $_SESSION['user_id'] is set (line 45)
session_regenerate_id(false);
```

**Logout — also remove the browser's cookie, and start the session the same way as every page:**

```php
// logout.php
require_once 'config.php';          // was: session_start();
session_destroy();
$params = session_get_cookie_params();
setcookie(session_name(), '', time() - 3600, $params['path']);   // same path as the session cookie
header('Location: login.php');
```

**Part B — HttpOnly set in the app's code, not in `php.ini`** (owner's reasoning: `php.ini` stays on the machine and isn't shipped; a code setting travels to the Mac and to any hosting server):

```php
// config.php line 2 (mirrored in config.example.php)
// was: session_start();
session_start(['cookie_httponly' => true]);
```

**Design rule adopted:** every PHP page loads `config.php`, so session settings live in **one place** (single source of truth).

### Verification — 2026-11-04, `gradeiq_test`

| # | Check | Result |
|---|---|---|
| 1 | `php -l` on `login.php`, `register.php`, `logout.php` | ✅ No syntax errors |
| 2 | HTTP replay of the attack: victim logs in carrying the attacker's ID | ✅ Server issues a **new** ID |
| 3 | Attacker opens `dash.php` with the old ID | ✅ Sent to `login.html` (before the fix: victim's dashboard) |
| 4 | Victim uses the new ID | ✅ Dashboard (200) |
| 5 | Register `qa_user_23` while carrying a planted ID | ✅ New ID issued; old ID sent to `login.html`; dashboard greets `qa_user_23` |
| 6 | Chrome: session-ID hash before login → after login → after Log Out | ✅ Changed at login, changed again at logout |
| 7 | Chrome: replay the old logged-in ID after logout, open `dash.php` | ✅ Sent to `login.html` |
| 8 | `logout.php` response | ✅ Deletes the cookie: `expires=1970…; Max-Age=0; path=/` (matching path) |
| 9 | Session cookie from `login.php`, `dash.php`, `settings.php`, `register.php`, `logout.php` | ✅ `path=/; HttpOnly` |
| 10 | Chrome: `document.cookie` on login page, dashboard and Settings | ✅ `PHPSESSID` not visible |
| 11 | Chrome: log in as `qa_user_22`, Settings, Log Out, then `dash.php` | ✅ Works; after logout sent to `login.html` |
| 12 | Attack replay re-run after the HttpOnly and logout changes | ✅ Still passes |

**Test records:** `qa_user_22` (logins only); **new** `qa_user_23` / `gradeiq-test-23@example.com` (registration test). Session IDs were compared only as short hashes; no IDs were recorded.

### Not verified
- Browsers other than Chrome.
- `session.use_strict_mode` (rejecting session IDs the server didn't create) is **not** enabled — an optional extra layer, now a one-line addition to `config.php`'s `session_start([...])`.
- `config.example.php` can't be syntax-checked because its placeholders (`'can'tsay'`, lines 5, 7, 8) contain an apostrophe; this doesn't affect `config.php`.

### What we learned
- The danger is a session ID that **survives login**: issue a new one at every place a user becomes logged in, before storing `user_id`.
- `session_destroy()` empties the server side but leaves the browser's cookie; deleting a cookie needs `setcookie()` with a past expiry **and the same path**.
- **Page scripts** (JavaScript in the browser) can read any cookie that isn't HttpOnly.
- Security settings belong in the app's code, so they travel with it; reading a setting (`session_get_cookie_params()`) is not the same as setting it (`session_start([...])`).
- A standalone test script doesn't load the app's settings; a misspelled variable (`$param`) passes `php -l`; when nothing responds, check Apache is running.

---

## CH-01 — Minimum password length raised from 6 to 8 characters

| | |
|---|---|
| **Type** | Owner-requested change (not a test failure) |
| **Date** | 2026-11-04 |
| **Changed by** | Project owner; verified by Claude |

### What changed
All places that state or enforce the rule now agree on **8**:

| Place | Now |
|---|---|
| [gpa/register.php:18](../gpa/register.php#L18) | `strlen($password) < 8` |
| [gpa/settings.php:62-63](../gpa/settings.php#L62-L63) | `< 8`, "New password must be at least 8 characters." |
| [gpa/settings.php:203](../gpa/settings.php#L203) | Placeholder "Min. 8 characters" |
| [gpa/login.html:120](../gpa/login.html#L120) | "Password must be at least 8 characters." |

### Verification — 2026-11-04
| # | Check | Result |
|---|---|---|
| 1 | `php -l` on `register.php` and `settings.php` | ✅ No syntax errors |
| 2 | Register with a 7-character password | ✅ `error=short` (rejected before any database call; nothing saved) |
| 3 | Settings: change to a 7-character password (`qa_user_22`) | ✅ "New password must be at least 8 characters."; placeholder "Min. 8 characters" |
| 4 | Existing account `qa_user_22` still logs in | ✅ Dashboard — login doesn't check length, so accounts with shorter passwords keep working |

---

## S-15 — Inconsistent session key `user_name` vs `username`

| | |
|---|---|
| **Status** | ✅ Resolved |
| **Date fixed** | 2026-10-31 |
| **Fixed by** | Project owner (change and confirmation in `config.php`); code check by Claude |
| **Severity / area** | Low · Core functionality |
| **Original evidence** | Code review of `gpa/config.example.php` (S-15 in `docs/TEST_FAILURES.md`) |

### The finding
The developer bypass inside `requireLogin()` saved the name under `$_SESSION['user_name']`, while every page reads `$_SESSION['username']` — the same label mix-up as F-07.

### The fix
[gpa/config.example.php:104](../gpa/config.example.php#L104):

```php
// Before
$_SESSION['user_name']  = 'Developer';
// After
$_SESSION['username']  = 'Developer';
```

### Verification
| # | Check | Result |
|---|---|---|
| 1 | Read `config.example.php` line 104 | ✅ Uses `username` |
| 2 | Search `config.example.php` for any other `user_name` | ✅ None left |
| 3 | Same change in `config.php` | Confirmed **by the owner**; Claude did not open `config.php` |

### Not verified
- **Not tested at runtime:** the line only runs when the bypass is enabled, and it is disabled (`false &`). Code reading is the appropriate check.

### Related
S-13 (the bypass block itself) was reclassified by the owner on 2026-10-31 as **intentional, not a failure**. It stays disabled.

---

## F-06 and F-07 — Username blank after registration and after login

Two failures with the same symptom and the same kind of cause, fixed and verified together.

| | |
|---|---|
| **Status** | ✅ Both resolved |
| **Date fixed** | 2026-10-31 |
| **Fixed by** | Project owner (code changes); verified by Claude |
| **Severity / area** | Medium · Core functionality |
| **Original evidence** | Every registration (F-06) and scenarios S1, S6, S7, S10 (F-07), `docs/TEST_FAILURES.md` |

### The failures
- **F-06:** right after registering, the dashboard said "Welcome back," with no name, and the nav name was empty.
- **F-07:** the same after logging in, on the dashboard and in Settings.

### Root cause (confirmed)
Both lines copied the name into the session from a **label that doesn't exist**, so `$_SESSION['username']` was empty:

| Failure | Line | Before | Problem |
|---|---|---|---|
| F-06 | [gpa/register.php:45](../gpa/register.php#L45) | `$_SESSION['username'] = $user_Sname;` | `$user_Sname` is never created; the typed name is in `$username` (line 5) |
| F-07 | [gpa/login.php:20](../gpa/login.php#L20) | `$_SESSION['username'] = $user['user_name'];` | The query on line 14 returns a column called `username`, not `user_name` |

Pages such as `dash.php` (line 7) read `$_SESSION['username']`, so they showed nothing.

### The fix

```php
// register.php line 45
// Before: $_SESSION['username'] = $user_Sname;
$_SESSION['username'] = $username;

// login.php line 20
// Before: $_SESSION['username'] = $user['user_name'];
$_SESSION['username'] = $user['username'];
```

No other files and no database data changed. Existing accounts needed no repair: the name is read fresh from the database at each login.

### Verification — 2026-10-31, `gradeiq_test`, Chrome

| # | Check | Result |
|---|---|---|
| 1 | `php -l` on `register.php` and `login.php` | ✅ No syntax errors |
| 2 | **F-06:** register `qa_user_22` | ✅ Dashboard: "Welcome back, qa_user_22"; nav shows `qa_user_22` |
| 3 | Settings nav right after registering | ✅ `qa_user_22` |
| 4 | **F-07:** log out, log in as `qa_user_22` | ✅ Dashboard greeting and nav show `qa_user_22` |
| 5 | Settings nav after login | ✅ `qa_user_22` |
| 6 | Existing account `qa_user_01` (created before the fix) | ✅ "Welcome back, qa_user_01" |
| 7 | Existing accented account `qa_ügyfél_15` | ✅ Name shown correctly, accents intact |
| 8 | Apache `access.log` during the checks | ✅ No 5xx responses |

**Test records:** **new** `qa_user_22` / `gradeiq-test-22@example.com`, semester 34; `qa_user_01` and `qa_ügyfél_15` (login only). Screenshots: `screenshot-1793482983353-2.jpg` (after register), `screenshot-1793482983355-3.jpg` (after login).

### Not verified
- Browsers other than Chrome.
- S-15 (the `user_name` key in the disabled bypass, seen in `config.example.php` line 104, which the owner confirmed mirrors `config.php`) is a separate finding and is unchanged. `config.php` itself was never opened.

### What we learned
- A key name is an agreement: whoever **writes** `$_SESSION['username']` and whoever **reads** it must use exactly the same label, and the right side must match the database column name.
- PHP's syntax check can't catch a misspelled variable or key; only running the code (a test) shows it.
- Two bugs with the same symptom can live in different files.

---

## F-24 — Password set in Settings with surrounding spaces locks the account

| | |
|---|---|
| **Status** | ✅ Resolved |
| **Date fixed** | 2026-10-31 |
| **Fixed by** | Project owner (code change); verified by Claude |
| **Severity / area** | High · Security & account access |
| **Original evidence** | Scenario S16, `docs/TEST_FAILURES.md` |

### The failure
A user set a new password in Settings with a space at the start and end. The app said "Password changed successfully", but afterwards **no login worked**: not the new password as typed, not without the spaces, not the old password. With no password reset, the account was locked for good.

### Root cause (confirmed)
The three places that read a password treated it differently:

| File | Before the fix |
|---|---|
| [gpa/register.php:7](../gpa/register.php#L7) | `trim()` — edge spaces removed |
| [gpa/login.php:6](../gpa/login.php#L6) | `trim()` — edge spaces removed |
| [gpa/settings.php:54-56](../gpa/settings.php#L54-L56) | **no `trim()`** — edge spaces kept and hashed |

Settings stored the hash of `" password "`, but login checked `"password"`. A password hash is exact, so `password_verify` ([gpa/login.php:18](../gpa/login.php#L18)) could never match.

Proven outside the website with a 3-line PHP script (hash with spaces → `trim()` → `password_verify`), which printed `bool(false)`.

### The fix
[gpa/settings.php:54-56](../gpa/settings.php#L54-L56) — all three password fields are now trimmed, matching registration and login:

```php
// Before
$current = $_POST['current_password'] ?? '';
$new     = $_POST['new_password']     ?? '';
$confirm = $_POST['confirm_password'] ?? '';

// After
$current = trim($_POST['current_password'] ?? '');
$new     = trim($_POST['new_password']     ?? '');
$confirm = trim($_POST['confirm_password'] ?? '');
```

- **Why the current password too:** login accepts it with edge spaces, so Settings must as well, or the same mismatch reappears in a smaller form.
- **Middle spaces are kept:** `trim()` only removes whitespace at the start and end.
- **Side effect (accepted):** a password can no longer start or end with a space — already true for registration and login.
- No other files and no database structure changed.

### Data repair (separate from the code fix)
The code fix stops *new* lockouts but can't repair a stored hash. The owner reset `qa_user_16`'s hash manually in phpMyAdmin (`UPDATE users SET password = '<new bcrypt hash>' WHERE username = 'qa_user_16'`, on `gradeiq_test`, 1 row affected).

### Verification — 2026-10-31, `gradeiq_test`, Chrome

| # | Check | Result |
|---|---|---|
| 1 | `php -l gpa/settings.php` | ✅ No syntax errors |
| 2 | Log in as `qa_user_16` with the owner-reset password | ✅ Dashboard |
| 3 | Settings: current password typed **with** edge spaces; new password with edge spaces | ✅ "Password changed successfully." |
| 4 | **Original F-24 steps:** log in with the new password exactly as typed | ✅ Dashboard (failed before the fix) |
| 5 | Log in with the new password without the spaces | ✅ Dashboard (failed before the fix) |
| 6 | Log in with the old password | ✅ Rejected |
| 7 | Settings errors: wrong current; mismatched confirmation | ✅ Correct message each |
| 8 | Settings errors: `"  abc  "` (3 chars once trimmed); only spaces; all empty | ✅ "at least 6 characters"; "fill in all password fields" ×2 |
| 9 | Normal change back to the owner's password, then log in | ✅ Works; the previous password is rejected |
| 10 | Existing account `qa_user_09b` still logs in | ✅ Dashboard |
| 11 | **Register** a new user with two spaces before and after the password | ✅ Account created, dashboard shown |
| 12 | Log that user in with the spaces; then without; then with a wrong password | ✅ Dashboard; ✅ Dashboard; ✅ Rejected |
| 13 | Apache `access.log` during the checks | ✅ No 5xx responses |

**Test records:** `qa_user_16` (password changed and restored to the owner's value); `qa_user_09b` (login only); **new** `qa_user_21` / `gradeiq-test-21@example.com`, semester 33.

### Not verified
- Other accounts locked by the old bug: none known besides `qa_user_16` (already repaired). Any others would need the same manual reset.
- Browsers other than Chrome.

### What we learned
- A password hash is exact: one space changes it completely, so **every place that reads a password must handle it the same way**.
- Comparing how several files treat the same input is a fast way to find this kind of bug.
- A tiny standalone script can prove a bug without the website or the database.
- **Fixing code and repairing data are different jobs.**
