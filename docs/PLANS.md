# GRADEIQ — Plans

Features planned for future versions. These are things GRADEIQ doesn't do yet, not bugs. Bugs go in `docs/TEST_FAILURES.md`.

**Status values:** Idea (not yet agreed) · Planned (agreed, not started) · In progress · Done

| ID | Feature | Status | Added |
|---|---|---|---|
| PL-01 | Session timeout | Planned | 2026-11-07 |
| PL-02 | Logged-in version of the home page | Planned | 2026-11-07 |

---

## PL-01 — Session timeout

**What it adds:** logs a user out automatically after a period of inactivity, and after a maximum session length.

**Why:** closing a tab doesn't end a session, and GRADEIQ currently has no server-side timeout. `requireLogin()` only checks that `user_id` exists. On a shared computer, the next person could open the dashboard.

**Background:** see sections 1 and 2.4 of `docs/authentication.md`. It explains why PHP's `session.gc_maxlifetime` isn't a reliable timeout, and suggests storing "logged in at" and "last activity" times in `$_SESSION`.

**To decide:**
- How long the idle timeout should be. The research cites OWASP's 15–30 minutes for low-risk applications.
- How long the absolute limit should be.
- What the user sees when a session expires.

---

## PL-02 — Logged-in version of the home page

**What it adds:** a logged-in user who reaches the home page sees a version made for them, not the public page with a Login button.

**Expected Back behaviour after login:**

| Press | Where the user lands |
|---|---|
| Back 1 | Dashboard (F-33 redirect from the login page) |
| Back 2 | Home page, logged-in version |
| Back 3 | Whatever came before the site in the browser's history, such as Google |

The browser controls Back 3. If the user started in a new tab, there may be nothing to go back to.

**What it needs:**
- The home page must be able to check the session, so `index.html` would need to become a PHP page, as `login.html` did. All links to it would need updating.
- The Back test must be repeated, because a browser can restore a saved copy of the page. A logged-in user could then see the logged-out version until it reloads (see F-33).

**To decide:**
- What the logged-in version shows, for example a Dashboard button and Log Out in place of Login.
- Whether the other public pages (`about.html`, `guide.html`, `creator.html`) need the same treatment, since they also show a Login button.
