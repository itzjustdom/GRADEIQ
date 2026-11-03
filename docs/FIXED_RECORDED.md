# GRADEIQ — Fixed Record

One entry per resolved failure, newest first. Failure IDs match `docs/TEST_FAILURES.md`. No passwords or secrets are recorded here; test logins are in the git-ignored `docs/test-accounts.local.md`.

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
