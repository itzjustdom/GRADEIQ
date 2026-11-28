# GRADEIQ — Plans

Features planned for future versions. These are things GRADEIQ doesn't do yet, not bugs. Bugs go in `docs/TEST_FAILURES.md`.

**Status values:** Idea (not yet agreed) · Planned (agreed, not started) · In progress · Done

| ID | Feature | Status | Added |
|---|---|---|---|
| PL-01 | Session timeout | Planned | 2026-11-07 |
| PL-02 | Logged-in version of the home page | Planned | 2026-11-07 |
| PL-03 | Message when a subject can't be saved | Planned | 2026-11-07 |
| PL-04 | Undo and audit trail (soft delete) | Planned | 2026-11-08 |
| PL-05 | Future semesters and planned courses | Planned | 2026-11-15 |
| PL-06 | Degree progress (total-credits field) | Planned | 2026-11-15 |
| PL-07 | Dashboard extras from the 19 Nov design: charts, celebrations, Needs Attention | Planned | 2026-11-19 |
| PL-08 | Signature-only courses (*aláírás*): Signed / Not signed instead of a grade | Planned | 2026-11-20 |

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

---

## PL-03 — Message when a subject can't be saved

**What it adds:** a clear message when Add Subject is rejected, in place of the page simply reloading.

**Why:** since the F-10 fix, a subject sent to a semester the user doesn't own is correctly not saved, but nothing tells the user. A real user could run into this, for example if their semester was deleted in another tab and they then add a subject from an old page.

**To decide:**
- The wording. It shouldn't reveal whether the semester exists or belongs to someone else.
- Whether a blank subject name should show a message too, since that is also ignored silently today (noted in U-07).
- Whether to build one shared way of showing messages on the dashboard, because other forms would benefit too.

---

## PL-04 — Undo and audit trail (soft delete)

**What it adds:**
- **Undo:** a deleted subject or semester can be brought back.
- **Audit trail:** a record of what changed and when, such as a grade edited from 72 to 88, or a subject deleted.

**Why:** today a delete removes the row for good. With the planned `ON DELETE CASCADE` keys (F-08), deleting a semester also removes its subjects and their grade history, with no way back.

**How it is usually done:** a **soft delete**. Rows aren't removed; a column such as `deleted_at` records when they were deleted, and every query skips rows where it is set. Undo clears the column. The audit trail is a table with one row per change, which `grade_history` could grow into (see F-12).

**What it needs:**
- A `deleted_at` column on `subjects` and `semesters`.
- Every `SELECT` updated to skip deleted rows. Missing one would show deleted data, so this needs careful testing.
- Delete buttons changed to set `deleted_at` in place of `DELETE`.
- An Undo button or a "recently deleted" list.
- Code that writes a history row whenever a grade changes (also fixes F-12).

**To decide:**
- How long deleted items are kept before being removed for good, if ever.
- Whether a full account deletion should skip soft delete and remove everything, so personal data really goes.
- Which changes the audit trail records: grades only, or also names, credits and semesters.
- Whether users can see the audit trail, or it's only for the developer.

**Relationship to F-08:** the cascade keys still make sense once this is built. They protect against leftover rows, and only run when something is removed for good.

---

## PL-05 — Future semesters and planned courses

**What it adds:** semesters after the current one, holding **planned** courses, so a student can plan ahead (and later see what a plan would do to their average).

**Why later:** D-13 (`PLAN_1.0.md` §3.4) allows no semesters after the current one in 1.0. "Planned" is a new course status beyond in progress / completed / failed.

**What it needs:**
- A "planned" status, never counted in Final numbers.
- Moving planned courses into the current semester when it starts.
- Clear labels: planned numbers are always Projections.

**To decide:** whether planned courses feed the "what's needed" calculation, or stay a separate what-if view.

---

## PL-06 — Degree progress (total-credits field)

**What it adds:** the student enters their degree's total credits (e.g. 180), and GRADEIQ shows credits earned against it.

**Why later:** D-06 (`PLAN_1.0.md` §3) is "no" for 1.0: 1.0 shows semester averages and the overall average only.

**What it needs:** a total-credits field on the account (national ranges: Bachelor's 180–240, Master's 60–120; `HUNGARIAN_GRADING_AND_CREDITS.md` N-C5), a progress bar, and the old tests T-10 and T-12 from `PLAN_1.0.md` §5.

---

## PL-07 — Dashboard extras: charts, celebrations, Needs Attention

**What it adds** (all already designed in `baseuigpa`, `HANDOFF.md` of 19 Nov 2026):
- **Two charts** on the Dashboard: "Average by semester" (dots joined by a line on the grade scale) and "Credits by semester" (stacked columns: earned · failed · in progress), each with a one-sentence summary, a key, tooltips and Show as Table. Shown only with 2+ finished semesters. Styles: `10c-charts.css`.
- **Celebration card**, shown once after a semester finishes, a goal is met, or a semester is the student's best; Settings → This Device → Celebrations On/Off. Styles: `10a-overview.css` §5; script: `enhance.js` §11.
- **Needs Attention**: a short list of things to act on (a course without a grade, a failure still to pass), left out when empty.

**Why later:** the owner kept 1.0 to the Grade Engine and the three-place structure (D-14, 19 Nov 2026), with 30 Nov as the deadline.

**What it needs:** the Grade Engine's numbers per semester (averages, credits earned and failed); a celebration flash type in `$_SESSION['flash']`; the server-written chart values described in `10c-charts.css`.

---

## PL-08 — Signature-only courses (*aláírás*)

**What it adds:** a course that has no 1–5 grade, only a signature (for example physical education), can be entered as **Signed** or **Not signed** instead of picking a grade.

**Why later:** the owner kept it out of 1.0 (2026-11-20). In 1.0 the add and edit rows require a grade 1–5, and an empty grade is reserved for "Not Yet" (in progress). Signature-only courses are usually 0 credits, so leaving them out changes **no** average and **no** credits earned; only the course isn't listed. Graded 0-credit courses already work (GE-05).

**Rules it follows:** signature-only subjects carry no grade (N-G5, found at TF, MATE, NYE); a credit is earned only when the requirement is met (N-G4). Never counted in any average. Credits earned only when signed.

**What it needs:**
- A small database column on `subjects`, e.g. `grade_type` ("graded" / "signature"), because an empty grade already means "in progress".
- A "Signed" / "Not signed" option in the add and edit rows, next to 5-4-3-2-1.
- Rows showing **Signed** or **Not signed** instead of a grade; "Not signed" counted like a failure in "Still to pass" (D-12).
- `calcGPA` and `creditsEarned` skipping signature courses, plus tests.

**Related:** D-08 (`PLAN_1.0.md` §3.1), research `HUNGARIAN_GRADING_AND_CREDITS.md` N-G5 and V9 (three-level and pass/fail results, also later).
