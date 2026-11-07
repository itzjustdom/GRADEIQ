# GRADEIQ — Authentication and Sessions

- **Research date:** 7 November 2026
- **Prepared by:** GRADEIQ — Research chat (research and documentation only)
- **Status:** Research findings. Items marked **Recommendation** are not approved decisions until the owner confirms them.

> **Most important finding:** GRADEIQ's application code was **not available** for this research. Project Knowledge holds only docs and a structure-only SQL export, and this session was not linked to the owner's computer. Section 3 therefore reports only what the database structure shows. Every statement about GRADEIQ's login, session, logout or bypass code is marked **not inspected**. No configuration file (including `gpa/config.php` and `php.ini`) was opened.

**How to read the labels**
- **Verified:** seen directly in a GRADEIQ file or an official source.
- **Guidance:** what PHP or OWASP documentation says, with a link.
- **Recommendation:** a suggestion for GRADEIQ, not yet a decision.

---

## 1. The tab-closing question

**"If a user closes a tab without logging out, then opens the site again in the same browser, should they still be logged in?"**

**Short answer: yes, that is normal and acceptable, as long as the server enforces a timeout.** Closing a tab does not end a login. What ends it is logout, a server-side timeout, or (usually) closing the whole browser.

| What the user does | What happens to the browser's session cookie | What happens on the server | Still logged in when the site is reopened? |
|---|---|---|---|
| **Closes one tab** | Kept. The browser still holds it. | Session data still exists. | **Yes**, until a timeout ends it. |
| **Closes the whole browser** | A cookie with no expiry date ("session cookie") is normally deleted. But browsers with "restore previous session" can keep it ([MDN](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Cookies); [OWASP](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)). | Session data still exists until cleaned up. | **Usually no, but not guaranteed.** |
| **Clicks Log out** | Should be deleted by the server's response. | Session data should be destroyed. | **No.** |
| **Server-side timeout** (idle or absolute) | May still exist. | The server refuses the session and treats the user as logged out. | **No.** |

Why browser close is unreliable: OWASP states that "Browser close events cannot reliably enforce logout," so the server must enforce timeouts and logout itself ([OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)).

**What GRADEIQ does today: not inspected.** The answer depends on its login code and PHP settings, which were not available. PHP's built-in defaults would give the "closes one tab → still logged in" behaviour above, but the XAMPP `php.ini` was not read (see §3.3).

---

## 2. How the pieces should work together

A login is a short chain. Each step depends on the one before.

1. **Register.** Check the input, reject duplicates, and store a **hash** of the password, never the password itself.
2. **Log in.** Find the account, check the password against the hash, and give one generic error if anything is wrong.
3. **Start the logged-in session.** Give the browser a **new** session ID, and store the user's ID in `$_SESSION`.
4. **Use the session.** On every protected page, check that the session is valid and not expired. Then check that each record requested belongs to that user.
5. **End the session.** Logout, an idle timeout or an absolute timeout destroys or rejects the session on the server.

### 2.1 Registration
- **Validate input** with sensible limits. Do not over-validate email: reject only clearly broken addresses ([OWASP Email Validation](https://cheatsheetseries.owasp.org/cheatsheets/Email_Validation_and_Verification_Cheat_Sheet.html)).
- **Duplicates:** define one email-comparison rule and use it everywhere (registration, login, reset). OWASP says the domain part is case-insensitive, but the part before `@` technically is not ([OWASP Email Validation](https://cheatsheetseries.owasp.org/cheatsheets/Email_Validation_and_Verification_Cheat_Sheet.html)).
- **Passwords:** length-based rules, all characters including spaces allowed, no composition rules ([OWASP Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)). Details are in `PASSWORD_RULES.md` from the earlier research.
- **Storage:** `password_hash()` creates the hash, and the result should go in a column that can grow beyond 60 bytes; 255 is suggested ([PHP manual: password_hash](https://www.php.net/manual/en/function.password-hash)).

### 2.2 Login
- **Check the password** with `password_verify()`. The PHP manual says it "is safe against timing attacks," and recommends `password_needs_rehash()` to upgrade old hashes after a correct login ([PHP manual: password_verify](https://www.php.net/manual/en/function.password-verify.php)).
- **Error messages:** use one message for every failure, such as "Login failed; Invalid user ID or password." Also avoid different response times or HTTP status codes for "no such user" and "wrong password," because they reveal which accounts exist ([OWASP Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)).
- **Repeated guessing:** count failed attempts **per account**, not only per IP address. OWASP suggests a lockout that starts very short and doubles after each failure, and warns that lockouts can be abused to block real users ([OWASP Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)).

### 2.3 Sessions and session cookies
A PHP **session** keeps data on the server. The browser only holds a random **session ID** in a cookie, which it sends with each request.

| Setting | PHP built-in default | What it means | Source |
|---|---|---|---|
| `session.cookie_lifetime` | `0` | The cookie lasts "until the browser is closed" | [PHP manual](https://www.php.net/manual/en/session.configuration.php) |
| `session.use_strict_mode` | `0` (off) | When on, PHP rejects session IDs it did not create. The manual calls enabling it "mandatory for general session security." | [PHP manual](https://www.php.net/manual/en/session.configuration.php) |
| `session.use_only_cookies` | `1` (on) | Session IDs come only from cookies, not URLs | [PHP manual](https://www.php.net/manual/en/session.configuration.php) |
| `session.cookie_httponly` | `0` (off) | When on, JavaScript cannot read the cookie | [PHP manual](https://www.php.net/manual/en/session.configuration.php) |
| `session.cookie_secure` | `0` (off) | When on, the cookie is sent only over HTTPS | [PHP manual](https://www.php.net/manual/en/session.configuration.php) |
| `session.cookie_samesite` | empty (not set) | Controls whether the cookie is sent on cross-site requests | [PHP manual](https://www.php.net/manual/en/session.configuration.php) |

These are PHP's **built-in** defaults. A `php.ini` file can change them, and GRADEIQ's XAMPP `php.ini` was not read.

**Renew the session ID after login.** OWASP: "The session ID must be renewed or regenerated by the web application after any privilege level change," which includes logging in ([OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)). This stops **session fixation**, where an attacker plants a known session ID before the victim logs in. PHP's tool is `session_regenerate_id()`. Its manual warns that deleting the old session immediately can lose sessions on unstable networks, and shows a timestamp-based approach instead ([PHP manual: session_regenerate_id](https://www.php.net/manual/en/function.session-regenerate-id)).

### 2.4 Timeouts
- **Idle timeout:** ends the session after a period with no activity. OWASP gives "15-30 minutes for low risk applications" ([OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)).
- **Absolute timeout:** the maximum lifetime of a session, however active the user is (same source).
- Both "must be enforced server-side" (same source).

**Why `session.gc_maxlifetime` is not a timeout.** Its default is 1440 seconds (24 minutes). It marks old session data as garbage that may be "potentially cleaned up." Cleanup runs randomly, with a chance of `gc_probability / gc_divisor` per request, 1% by default ([PHP manual](https://www.php.net/manual/en/session.configuration.php)). So an idle session can survive well past 24 minutes if no cleanup happens to run. The manual's security page says it "does not guarantee that an outdated session is deleted" and advises managing lifetimes with timestamps ([PHP manual: Securing Session INI Settings, NTU mirror](https://ftp.ntu.edu.tw/php/manual/en/session.security.ini.php)).

**Recommendation:** store "logged in at" and "last activity" times in `$_SESSION`, and check both on every protected page.

### 2.5 Logout
`session_destroy()` deletes the server-side data, but it does **not** clear `$_SESSION` in the current script and does **not** delete the browser cookie. The manual's full logout clears `$_SESSION`, expires the cookie with `setcookie()` using `session_get_cookie_params()`, then calls `session_destroy()` ([PHP manual: session_destroy](https://www.php.net/manual/en/function.session-destroy.php)). OWASP adds that logout "must invalidate the session at least on server side," and recommends `Cache-Control: no-store` on sensitive pages, so Back after logout does not show cached private pages ([OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)).

### 2.6 Cookie protections
- **`HttpOnly`:** JavaScript cannot read the cookie, which limits theft through XSS ([MDN](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Cookies)).
- **`Secure`:** the cookie travels only over HTTPS (same source). Turn it on once GRADEIQ runs on HTTPS; with it on, PHP sessions "only work with HTTPS connections" ([PHP manual](https://www.php.net/manual/en/session.configuration.php)).
- **`SameSite`:** `Strict` or `Lax` limits cross-site sending. OWASP says session cookies "must explicitly set SameSite=Strict (preferred) or SameSite=Lax" ([OWASP Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)). Browsers treat a cookie with no `SameSite` as `Lax` ([MDN](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Cookies)).

### 2.7 CSRF, password reset, email verification, recovery
- **CSRF** (cross-site request forgery): another site tricks a logged-in user's browser into submitting a GRADEIQ form, such as deleting a semester. Defences ([OWASP CSRF](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html)):
  - A secret random token in each form, checked by the server.
  - Never change data with `GET` requests (plain links).
  - `SameSite` cookies help but "do not replace a proper CSRF defense in most deployments."
  - Login forms can also need protection.
- **Password reset** ([OWASP Forgot Password](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html)): the same message whether or not the account exists; random, long, single-use, expiring tokens; no automatic login after reset; an option to end other sessions; security questions never as the only method.
- **Email verification:** keep a new account inactive until the user clicks a link with a random, single-use, time-limited token ([OWASP Email Validation](https://cheatsheetseries.owasp.org/cheatsheets/Email_Validation_and_Verification_Cheat_Sheet.html)).
- **Re-authentication:** ask for the current password before changing the password or email ([OWASP Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html)).

Reset and verification both need email sending, which GRADEIQ may not have. They are product features, not 1.0 essentials (see §5).

### 2.8 Authentication versus authorization
- **Authentication** answers "who is this?" It is the login.
- **Authorization** answers "what may this user access?" In GRADEIQ, every semester, subject, target and history row belongs to one user.

The classic bug is **IDOR** (insecure direct object reference): a page loads `subject.php?id=124` without checking that subject 124 belongs to the logged-in user. OWASP's fix is to "implement access control checks for each object that users try to access," for example by including the current user's ID in every query. Hard-to-guess IDs alone are not enough ([OWASP IDOR](https://cheatsheetseries.owasp.org/cheatsheets/Insecure_Direct_Object_Reference_Prevention_Cheat_Sheet.html)).

---

## 3. What GRADEIQ currently does

### 3.1 Evidence available
| Item | Status |
|---|---|
| Registration, login, logout and session PHP files | **Not inspected.** Not available in this session. |
| Developer bypass, test login or backdoor | **Not inspected.** It cannot be confirmed or ruled out. |
| PHP settings (`php.ini`) | **Not read.** It is a configuration file, and no permission was asked or given. |
| `gpa/config.php` | **Not opened**, as instructed. |
| `gradeiq_sanitized.sql` (structure only) | **Read in full.** Findings below. |

### 3.2 Verified from the database structure (`gradeiq_sanitized.sql`)
| Finding | Location | What it means |
|---|---|---|
| `users.password` is `varchar(255) NOT NULL` | line 95 | Large enough for `password_hash()` output, as PHP recommends. **It does not prove the app stores hashes;** only the code can show that. |
| `username` and `email` each have a `UNIQUE KEY` | lines 139–140 | The database itself rejects a duplicate username or email. The code still needs to turn the resulting error into a friendly message. |
| Tables use collation `utf8mb4_general_ci` | lines 91–99 (users) | `_ci` means case-insensitive ([MariaDB](https://mariadb.com/docs/server/reference/data-types/string-data-types/character-sets/supported-character-sets-and-collations)), so `Bob@x.com` and `bob@x.com` count as duplicates. This collation is not one of MariaDB's NO PAD collations (which "regard trailing spaces as normal characters," same source), so trailing spaces are likely ignored when comparing. That is likely, not tested. |
| No columns or tables for failed-login counts, lockouts, email verification or reset tokens | whole file | Those features cannot be stored in the database today. Any guessing protection would have to live in the session or in files. Session-based counters can be reset by discarding the cookie. **Code needed to confirm.** |
| `semesters`, `subjects`, `target_gpa` and `grade_history` all have a `user_id` column | lines 33, 47, 60, 79 | Ownership checks are possible. Whether queries actually filter by `user_id` is **not inspected**. |
| `subjects.user_id` has no index or foreign key | lines 58–69, 123–124 | Nothing in the database ties a subject to a real user, so ownership must be enforced entirely in code. |

### 3.3 Settings to check (needs owner permission or input)
The behaviour in §1 depends on these `php.ini` values: `session.cookie_lifetime`, `session.gc_maxlifetime`, `session.gc_probability`, `session.gc_divisor`, `session.use_strict_mode`, `session.cookie_httponly`, `session.cookie_secure`, `session.cookie_samesite`. Reading `php.ini` needs the owner's permission. Alternatively, the owner can report these values from a `phpinfo()` page.

---

## 4. Problems: confirmed versus needing evidence

### 4.1 Confirmed
1. **No database support for login throttling, email verification or password reset** (§3.2). This is a missing capability rather than a bug, but the app cannot persistently limit repeated guessing per account.
2. **`subjects` has no database-level link to `users`** (§3.2). Ownership of subjects relies entirely on code.

No authentication code problem is confirmed, because no code was inspected.

### 4.2 Need evidence (inspect the code)
| Concern | What to look for | Risk if present |
|---|---|---|
| Passwords stored in plain text or with an old hash (e.g. MD5) | Use of `password_hash()` and `password_verify()` | High: a database leak exposes every password |
| Developer bypass, test login or hard-coded account | Special usernames, query flags, `if` shortcuts around the password check | High: anyone who learns it gets in |
| SQL built by joining strings | Prepared statements with bound values instead | High: SQL injection can bypass login or read all data |
| Records loaded by ID without a `user_id` check | Every `SELECT`, `UPDATE` and `DELETE` on user data | High: one student can read or change another's grades (IDOR) |
| No new session ID at login | `session_regenerate_id()` after a successful login | Medium: session fixation |
| Incomplete logout | Clearing `$_SESSION`, expiring the cookie, `session_destroy()`, logout sent as `POST` | Medium |
| No server-side idle or absolute timeout | Timestamps checked in `$_SESSION` | Medium: sessions last indefinitely on a shared computer |
| No CSRF tokens on forms that change data | Hidden token fields checked by the server | Medium |
| Different errors for "no such user" and "wrong password" | Login error text and logic | Low–medium: reveals which emails have accounts |
| Protected pages that skip the session check | A shared check included at the top of each page | High |

---

## 5. Prioritised learning and improvement plan (Recommendations)

**Priority 1: inspect and fix the essentials**
1. **Share the code for inspection,** without `gpa/config.php`. Then complete §3 with file names and line numbers.
2. **Remove any bypass or test login** found, and keep test accounts in a separate test database.
3. **Passwords:** `password_hash()` at registration, `password_verify()` at login, and `password_needs_rehash()` to upgrade.
4. **Prepared statements** for every query.
5. **Ownership checks:** every query on user data includes `user_id` from the session, never from the form or URL.
6. **One shared "require login" check** at the top of every protected page.

**Priority 2: session safety**

7. `session_regenerate_id()` right after a successful login.
8. Complete logout as in the PHP manual, triggered by a `POST` form.
9. Server-side idle timeout (OWASP's low-risk range is 15–30 minutes) and an absolute timeout, using timestamps in `$_SESSION`.
10. Turn on `use_strict_mode`, `cookie_httponly` and `cookie_samesite=Lax` (or `Strict`); add `cookie_secure` once on HTTPS.
11. CSRF tokens on every form that changes data, and `Cache-Control: no-store` on logged-in pages.
12. Generic login errors, and per-account failure counting stored in the database.

**Priority 3: product features, after 1.0 or if time allows**

13. Email verification and password reset, once GRADEIQ can send email.
14. Re-authentication before a password or email change.
15. Logging of failed logins and lockouts.
16. Multi-factor authentication for a public product.

**For the thesis defence:** be ready to explain the difference between authentication and authorization, why `gc_maxlifetime` is not a timeout, why the session ID changes at login, and why closing a tab does not log the user out.

---

## 6. Glossary and sources

### Glossary
- **Absolute timeout:** the longest a session may last, whatever the activity.
- **Authentication:** proving who the user is (login).
- **Authorization:** deciding what that user may access.
- **CSRF:** another site tricking a logged-in browser into sending a request.
- **Garbage collection (GC):** PHP's random cleanup of old session data.
- **Hash:** a one-way scrambled form of a password that can be checked but not reversed.
- **Idle timeout:** ending a session after a period with no activity.
- **IDOR:** loading a record by its ID without checking it belongs to the user.
- **Session:** login state stored on the server.
- **Session cookie:** a cookie with no expiry date, normally removed when the browser closes.
- **Session fixation:** an attacker setting a victim's session ID before login.
- **Session ID:** the random value in the cookie that links a browser to its session.
- **User enumeration:** discovering which accounts exist from different error messages or timing.
- **XSS:** injecting script into a page, for example to steal cookies.

### Sources (opened during this research)
- PHP manual: [Session runtime configuration](https://www.php.net/manual/en/session.configuration.php) · [session_regenerate_id](https://www.php.net/manual/en/function.session-regenerate-id) · [session_destroy](https://www.php.net/manual/en/function.session-destroy.php) · [password_hash](https://www.php.net/manual/en/function.password-hash) · [password_verify](https://www.php.net/manual/en/function.password-verify.php) · [Securing Session INI Settings (NTU mirror of php.net)](https://ftp.ntu.edu.tw/php/manual/en/session.security.ini.php)
- OWASP Cheat Sheet Series: [Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) · [Authentication](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html) · [CSRF Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html) · [Forgot Password](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html) · [Email Validation and Verification](https://cheatsheetseries.owasp.org/cheatsheets/Email_Validation_and_Verification_Cheat_Sheet.html) · [Insecure Direct Object Reference Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Insecure_Direct_Object_Reference_Prevention_Cheat_Sheet.html)
- MDN: [Using HTTP cookies](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Cookies)
- MariaDB: [Supported Character Sets and Collations](https://mariadb.com/docs/server/reference/data-types/string-data-types/character-sets/supported-character-sets-and-collations)
- GRADEIQ: `gradeiq_sanitized.sql` in Project Knowledge (structure only)

**Source notes:** the PHP "Securing Session INI Settings" page was read on a mirror because php.net's own copy was not reachable. OWASP cheat sheets are living documents without version dates, read on 7 November 2026.
