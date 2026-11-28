# GRADEIQ 1.0: goal and plan

- **Created:** 10 November 2026
- **Owner:** the project owner. Only the owner decides the goal, the decisions and the scope. Claude writes the records in (owner's instruction, 15 Nov 2026).
- **Target date:** **30 November 2026**, thesis-ready version (D-05)
- **Background:** `HEART.md` and `MANUAL_GRADEIQ_STRUCTURE.md` are research. Where they disagree with this file, **this file wins**.

## How to use this plan

1. **Every piece of work must link to a step (§6) or a bug (§7) in this file.** Anything else goes to `PLANS.md` as a PL-NN item, unless the owner moves it in here.
2. **Before starting a task, check that it fits** the goal (§1), the scope (§4) and the decisions (§3). If it doesn't, say so before doing anything.
3. **Only the owner decides changes to this plan; Claude writes them in.** Every change gets a line in the change log (§10).
4. **How we work stays the same:** the owner writes the code and Claude coaches ("coach me first"). Changes go to the `gradeiq_test` database only. The original `gradeiq` database stays frozen as the rollback copy. Nothing is committed or pushed unless the owner asks. `gpa/config.php` is never opened.
5. **Grading rules are never assumed.** Anything marked [Unconfirmed] stays visibly unconfirmed until the owner's TVSZ (the institution's study and exam regulations) supports it.

---

## 1. Goal

> **GRADEIQ shows a Hungarian university student where they stand overall, what's still possible this semester, and what grades they need to reach the average they choose, updated as each grade arrives.**

**The problem it solves.** Neptun shows official results once they exist. It doesn't show what's still possible while courses are in progress. Working that out by hand is slow and easy to get wrong, because of credit weighting and failed courses.

| Student's question | What GRADEIQ 1.0 does |
|---|---|
| "Where do I stand overall?" | Overall credit-weighted average and credits earned, across all semesters |
| "I'm starting in my third year" | Each finished semester can be entered as totals copied from Neptun |
| "What's still possible this semester?" | Lowest and highest overall average reachable by the end of the semester |
| "What do I need for my goal?" | The average needed on the remaining credits, shown as example grades, or "not reachable this semester" |
| "I just got a grade" | Everything updates. A 1 means failed: no credits earned, and the subject needs a retake |
| "Can I trust this number?" | Every number is labelled Final, In progress or Projection. Unconfirmed rules are labelled as unconfirmed |

### Milestones (owner, 15 Nov 2026)

| Version | Meaning | Work list |
|---|---|---|
| **GRADEIQ 1.0: Thesis-ready** | Runs on the owner's laptop; correct, tested, shown to the supervisor and 5–8 testers with synthetic data | `GRADEIQ_1.0_THESIS_READY.md`: **Grade Engine (GE)** + **Thesis-ready (TR)** |
| **GRADEIQ 1.1: Launch-ready** | Hosted online for real students: HTTPS, security, privacy, backups | `GRADEIQ_1.1_LAUNCH_READY.md` (LR) |

**Grade Engine (GE)** is the name for everything GRADEIQ calculates or decides about grades, credits and averages, its main use. All of it is part of 1.0. Hosting can never delay 1.0.

---

## 2. How a student uses GRADEIQ 1.0

```
CREATE SEMESTER
  ├─ "Already finished? Enter totals only" → credits earned, semester average, pass/fail credits → done
  └─ "Add your first course"
        → ENTER SUBJECTS (name + credits, no grade yet)
        → each subject is IN PROGRESS
        → SEE WHAT'S POSSIBLE (lowest and highest average)
        → SET A GOAL (optional)
        → SEE WHAT'S NEEDED
        → a result arrives: ENTER THE GRADE
              grade 2–5 → COMPLETED: credits earned, counts in the average
              grade 1   → FAILED: no credits earned, retake later
        → average, credits and "what's needed" update
        → when no subject is in progress → SEMESTER FINISHED: goal met or not met
```

**Rules**
- A subject's credits are known from the start. What's unknown is the grade.
- A semester holds **either totals or subjects, never both**, so nothing is counted twice. Totals can later be replaced with subjects.
- The two choices disappear once something is saved, so no "don't show again" setting is needed.
- A semester finishes by itself when no subject is in progress.
- Wrong grade → edit it, and everything recalculates. Dropped subject → delete it (no "dropped" status in 1.0).
- Retake → add it in a later semester through "Retaking a failed course?", which links it to the failure; when it passes, the failure leaves "Still to pass" (D-12). Without a link, the student marks the failure "Passed later" or "Won't retake".
- Semesters are sorted by academic year and half; the student picks the current one (D-13).

---

## 3. Decisions

| ID | Decision | Status | Decided value or recommendation |
|---|---|---|---|
| D-01 | Finished semesters are entered as **one set of totals per semester**, not as unnamed subject rows | ✅ Decided (owner, 9 Nov 2026) | Credits earned, semester average, pass/fail credits, and **credits failed (optional)**, added by the owner on 15 Nov 2026 so "credits failed" also covers past semesters |
| D-02 | Grade 1 means failed | ✅ Decided (owner, 9 Nov 2026) | No credits earned |
| D-03 | How failed courses count in the average | ✅ Decided (owner, 15 Nov 2026) | The average leaves failed courses out: the national weighted average, Vhr. §57(3) (`HUNGARIAN_GRADING_AND_CREDITS.md` §4, N-A1). "Credits failed" is shown next to it. No "average including failures" in 1.0, which replaces the earlier "counted as 0" projection. Called D-11 in the research file |
| D-04 | Hide the US 4.0 scale in 1.0 | ✅ Decided (owner, 14 Nov 2026) | Hidden: Settings offers only Hungarian 1–5, and new accounts start on it. The US code stays in the files, switched off (`SHOW_US_SCALE`), kept for future scales. Existing US test accounts keep their data. Called D-10 in the research file: same decision, hidden, not removed (owner, 15 Nov) |
| D-05 | What "shipping 1.0" means, and when | ✅ Decided (owner, 15 Nov 2026) | 1.0 = thesis-ready (Grade Engine + TR) by **30 Nov 2026**; 1.1 = launch-ready (hosting). See Milestones in §1 |
| D-06 | Add a total-credits field (degree progress) in 1.0 | ✅ Decided (owner, 15 Nov 2026): **no** | 1.0 shows semester averages and the overall average across all semesters only. Degree progress is a later feature (`PLANS.md` PL-06) |
| D-07 | Approve database changes in `gradeiq_test` (reverses "no migrations until after launch") | ✅ Decided (owner, 15 Nov 2026): **yes** | Steps 2–6 change `gradeiq_test`, which stays the working database until hosting (1.1). `gradeiq` stays frozen |
| D-08 | Credits allowed on each subject (replaces F-20, which expected 10) | ✅ Decided (owner, 15 Nov 2026) | Whole numbers only. Below 0: rejected. 0–30: saved. 31–99: "Are you sure?", then saved. Above 99: rejected. Details: §3.1 |
| D-09 | Default credits setting (Settings → New Courses) | ✅ Decided (owner, 15 Nov 2026) | Whole numbers 1–10 only; anything else rejected with a message. No confirmation, no silent clamping. New accounts start at 3. Details: §3.2 |
| D-12 | What "credits failed" means after a retake (GE-02) | ✅ Decided (owner, 15 Nov 2026; retake link added 19 Nov 2026) | Two views: "Failed this semester" (never changes) and "Still to pass" on the dashboard. A failure leaves "Still to pass" when **a retake the student linked to it passes**, or when marked "Passed later" or "Won't retake". Details: §3.3 |
| D-13 | Semester order and the current semester (GE-14) | ✅ Decided (owner, 15 Nov 2026) | Academic year + half ("2025/26/1"), sorted in academic order; the student picks the current semester; no semesters after it in 1.0. Details: §3.4 |
| D-15 | Which average the goal is compared with | ✅ Decided (owner, 20 Nov 2026) | The **rounded** overall average, as shown on screen (2 decimals, half up): the goal is met when `round(overall, 2) ≥ goal`. Calculations along the way stay exact (GE-08). Matches how universities report averages (V1, "check your TVSZ") and never contradicts the screen |
| D-14 | Interface structure: three places instead of one dashboard | ✅ Decided (owner, 19 Nov 2026) | **Dashboard** (`dash.php`): the overall average (hero number, Final), credits earned and still to pass, the current semester's courses with in-row grade entry, the goal card. **Semesters** (`semesters.php`, new): Add Semester, the current semester, earlier semesters by academic year. **One semester** (`semester.php?id=`, new): that semester's own average, credits earned, failed this semester, its courses or totals, Passed Later / Won't Retake, Make Current. Phone tab bar: Dashboard · Semesters · Settings. Design: `baseuigpa`, `HANDOFF.md` (19 Nov). Migrated on a new branch from `ui-migration`, merged back into `ui-migration`, then `main`. The design's charts, celebrations and Needs Attention come **after 1.0** (owner, 19 Nov; `PLANS.md` PL-07) |
| D-16 | Can a graded course go back to "Not Yet"? (GE-04 part 2) | ✅ Decided (owner, 20 Nov 2026) | **Yes.** The edit row offers Not Yet next to 5–1, so a grade entered by mistake can be undone; the course then shows "In progress" and leaves every Final number |

*D-10 and D-11 are not used here: `HUNGARIAN_GRADING_AND_CREDITS.md` uses those names for D-04 and D-03.*

### 3.1 D-08: credits on each subject

The credit value entered on each subject: the real value from the student's curriculum.

| Value | What happens |
|---|---|
| Below 0 | Rejected with a message |
| 0–30 | Saved |
| 31–99 | "Are you sure?", then saved if confirmed |
| Above 99 | Rejected with a message (technical limit, not an official rule) |
| Not a whole number | Rejected |

0-credit subjects (for example PE, or signature-only subjects) count as completed once passed or signed. They don't change credits earned or averages.

**Why**
- No national rule sets a maximum; Vhr. §54(3) only requires whole numbers.
- 0-credit subjects exist (SZTE §2.3, §2.9).
- The largest real subjects found were 30 credits (a PTE MSc thesis and a Miskolc internship). Values above 30 are unusual and could be typos, but they're allowed after the confirmation.
- If every course is 0-credit, GRADEIQ shows "no graded credits yet" instead of dividing by 0.

**Depends on (not built yet)**
- Signature-only subjects have no 1–5 grade. **Decided 2026-11-20: not in 1.0** (`PLANS.md` PL-08). In 1.0 they are left out; being 0 credits, they change no average or credits earned. Graded 0-credit subjects work.
- The "no graded credits yet" message is built in step 3 and gets its own test.

Sources are owner-sourced; the exact document version and date still need citing for the thesis.

### 3.2 D-09: default credits setting

The default credits setting is the credit value pre-filled when a student adds a new subject. It stands for a typical subject. It is not a semester total, and it is not meant for one-off subjects like a thesis.

| Value | What happens |
|---|---|
| Below 1 (including 0) | Rejected with a message |
| 1–10 | Saved |
| Above 10 | Rejected with a message |
| Not a whole number | Rejected |

Message shown when rejected:

> "Default credits is the value for a typical subject (1–10). For a larger subject, like a thesis, or a 0-credit subject, like PE, enter its credits on the subject itself."

**Other points**
- No silent clamping. The current code silently forces values into 1–10 (`gpa/settings.php` lines 76–79). This is replaced by a visible message. The allowed range stays the same.
- Starting value for new accounts: stays 3 (schema default).
- Scope: applies only to the default. Each subject's own credit field has its own rule (D-08).

**Why**
- Most subjects are 2–6 credits, and 1-credit subjects exist (SZTE §2.2).
- Large subjects (15–30 credit theses or internships) and 0-credit subjects (PE, signature-only) are one-offs, entered on the subject itself.
- A default of 0 would make every new subject count for nothing in credits and averages. A default above 10 is almost always a typo or a misunderstanding ("credits per semester").
- A hard range with an explanation prevents both. A confirmation wouldn't, because the student would just click "Yes".
- No national rule sets these limits (Vhr. §54(3) only requires whole numbers), so 1–10 is a GRADEIQ design choice, not an official rule.

### 3.3 D-12: credits failed

| Where | Label | Meaning |
|---|---|---|
| Semester view | **"Failed this semester"** | Credits of courses failed in that semester. History: it never changes, even after a later pass |
| Dashboard | **"Still to pass"** | Failures the student still has to deal with. It shrinks when a failure is marked as handled |

**Linking a retake (owner, 19 Nov 2026).** GRADEIQ never matches attempts by name (names can differ). The **student** links them:
- While the student has failures still to pass, the add-course row offers **"Retaking a failed course?"** with a list of those courses only.
- Picking one fills in its name and credits and saves the new course with a link to the failed one (`retake_of` = the failed course's id). The new row shows "Retake of *name* · *semester*".
- **Retake passes (2–5):** the linked failure leaves "Still to pass" by itself. **Retake fails again:** both stay, and the credits are counted once. **Retake in progress:** nothing changes yet.
- Deleting the retake removes the link; deleting the failed course empties the link (`ON DELETE SET NULL`). Typing the name instead of picking it creates no link.

**Marking a failure by hand** (no linked retake):
- On a failed course: **"Passed later"** or **"Won't retake"** (e.g. a failed elective replaced by another). Either removes it from "Still to pass"; "Failed this semester" is unchanged. **"Mark as still to pass"** undoes it.
- On a totals semester: an editable **"credits still to pass"** number, starting at its optional "credits failed" value (D-01), since totals have no rows to link.

"Still to pass" is calculated on every page load: credits of failed courses, minus those with a passing linked retake or a manual mark. Nothing in this section changes the average: failed courses are always left out (D-03), and the old grade is never changed.

### 3.4 D-13: semester order and the current semester

**Order**
- Each semester is saved as **academic year + half**, shown as "2025/26/1 (autumn)" or "2025/26/2 (spring)", the way Neptun writes it.
- Always sorted in academic order, never by entry date. No duplicates for one student.
- Gaps and spring starts are allowed.
- Year and half are required for new semesters. The name becomes optional. Existing semesters without a year show "set the year to sort this semester".

**Current semester**
- The student picks it.
- GRADEIQ suggests a change each September and February. This is a GRADEIQ convenience, not an official rule; semester dates are set by each institution.
- **No semesters after the current one in 1.0.** Planned courses and future semesters are a later feature (`PLANS.md`).

**What each semester holds**
- The current semester holds in-progress and final courses. Only its in-progress courses count as "in progress" (N in §5).
- Earlier semesters hold final results but **stay editable**, because late grades (e.g. from the January exam period) can arrive after the switch. A course still in progress in an earlier semester shows "Still waiting for a grade?".

---

## 4. Scope

**In 1.0**
- Semesters entered as subjects, or as totals (D-01).
- Subjects that are in progress, completed (2–5) or failed (1).
- Overall average, credits earned, credits failed, and semester averages (failed courses left out of averages, D-03).
- Possible range, one saved goal for the current semester, and what's needed.
- "Forgot password?" and "Remember me" (F-04, F-05), built after the Grade Engine is ready.
- Phone, tablet and desktop layouts.
- Three places (D-14): Dashboard (overall standing, current semester), Semesters list, One semester page.
- The bug fixes in §7.

**Not in 1.0** (go to `PLANS.md` if wanted later)
- Neptun import or any Neptun connection.
- Goals for graduation or diploma classification.
- Grades within a course (assessments and exam scores).
- Automatic matching of retakes by name (the student links them instead, D-12), retake history, "dropped" and "recognised" statuses.
- Pass/fail subjects in subject-by-subject semesters (pass/fail credits are only entered through totals).
- Rule-profile settings, explain views and a what-if screen.
- Undo and audit trail (PL-04), grade history (F-12) and session timeout (PL-01).
- The US scale (hidden by D-04, kept for future scales).
- Future semesters and planned courses (D-13).
- Credit indexes (*kreditindex*, corrected credit indexes), pass/fail and signature-only grade types in subject-by-subject semesters (signature-only: `PLANS.md` PL-08).
- Degree progress and a total-credits field (D-06; `PLANS.md` PL-06).
- The design's charts, celebrations and Needs Attention (D-14; `PLANS.md` PL-07).
- Hosting, CSRF, login limits, GDPR and backups: **GRADEIQ 1.1** (`GRADEIQ_1.1_LAUNCH_READY.md`).
- Multiple programmes per student.

---

## 5. Calculations (D-03 decided)

The average follows the national weighted-average formula (Vhr. §57(3); `HUNGARIAN_GRADING_AND_CREDITS.md` §4). Rules that differ between institutions (rounding, retakes) stay labelled "check your TVSZ". Calculations use unrounded values. Results are shown to 2 decimals, rounding half up, labelled "check your TVSZ". More tests: HG-01 to HG-08 in `GRADEIQ_1.0_THESIS_READY.md`.

**Terms**
- **P** = points so far = Σ (credits × grade) over completed subjects, plus the points from totals semesters
- **D** = graded credits so far (completed subjects, plus graded credits from totals semesters)
- **N** = credits of subjects in progress this semester
- **G** = the student's goal

| Measure | Formula |
|---|---|
| Points of a totals semester | semester average × (credits earned − pass/fail credits) |
| Overall average | P ÷ D (failed subjects left out) |
| Credits earned | Σ credits of completed subjects + credits earned in totals semesters |
| Highest possible | (P + 5N) ÷ (D + N) |
| Lowest if everything is passed | (P + 2N) ÷ (D + N) |
| Average needed on the remaining credits | (G × (D + N) − P) ÷ N. Above 5 means "not reachable this semester" |

**Display rules**
- Calculations keep exact values; rounding to 2 decimals happens only when a number is shown (GE-08). "Goal met" compares the rounded overall average with the goal (D-15).
- "Needed" is shown as example whole grades, never as a grade like "4.77".
- The possible range always says "if you pass everything" and shows credits earned next to it.
- Overall averages are never calculated by averaging semester averages.
- A first-semester student (D = 0): the range is 2.00–5.00 and the average needed equals the goal.

### Worked examples (become the tests in step 3)

All data is synthetic.

| ID | Input | Expected |
|---|---|---|
| T-01 | One semester: (5 cr, 4), (4 cr, 5), (6 cr, 3), (3 cr, 1) | Average **3.87** (58 ÷ 15). The current code gives 3.39 because it includes the failed subject |
| T-02 | Totals: 30 cr at 4.00 and 10 cr at 5.00; subjects: (5 cr, 4), (4 cr, 5), (3 cr, 1) | Overall **4.29** (210 ÷ 49); 49 credits earned. Averaging the semester averages would wrongly give 4.48 |
| T-03 | P = 210, D = 49, N = 15 | Highest **4.45**; lowest if all passed **3.75**; all failed (left out of the average): 4.29, with 15 more credits failed. *("Counted as 0: 3.28" removed by D-03, 15 Nov)* |
| T-04 | Same, goal 4.40 | Needed **about 4.77**, for example 12 credits at 5 and 3 at 4 |
| T-05 | Same, goal 4.51 | Needed 5.24 → "not reachable this semester" |
| T-06 | T-04, then Analysis (6 cr) = 5 | Overall 4.36 (240 ÷ 55); needed on the remaining 9 credits: about 4.62 |
| T-07 | Then Physics (5 cr) = 1 | Overall stays 4.36; credits earned stay 55; needed: a 5 in Stats (4 cr) |
| T-08 | Then Stats (4 cr) = 5 | Overall **4.41** (260 ÷ 59); 59 credits; goal met; semester finished |
| T-09 | Totals: 30 cr earned, 6 pass/fail, average 4.00 | 96 points over 24 graded credits; 30 credits earned |
| ~~T-10~~ | *Removed: no degree progress in 1.0 (D-06)* | — |
| T-11 | First semester, no past data, goal 4.00 | Range 2.00–5.00; needed 4.00 |
| ~~T-12~~ | *Removed: no degree progress in 1.0 (D-06)* | — |

---

## 6. Build order

| Step | What | Done when | Depends on | Status |
|---|---|---|---|---|
| 1 | **Finish F-34:** Set Target redirect; Settings' four forms with messages kept across the redirect; then test all 17 F-34 checks in Chrome | All 17 checks pass and are recorded | — | ✅ Done 2026-11-14 (one follow-up: `pageshow` reload on `dash.php` and `settings.php`) |
| 2 | **Database (`gradeiq_test` only):** subjects without a grade count as in progress; totals columns on semesters (incl. optional credits failed and credits still to pass); a saved goal; academic year + half on semesters and the student's current semester (D-13); "passed later / won't retake" on failed subjects and a `retake_of` link (nullable, `ON DELETE SET NULL`) on subjects (D-12); `utf8mb4` connection (F-23). Back up `gradeiq_test` first. Update `gradeiq_schema.sql` | The schema file matches the test database; existing test data still loads | D-07 ✅ | ✅ Done 19 Nov (schema file needs its CHECK rules added by hand; `utf8mb4` connection, F-23, is a code change still to do) |
| 3 | **Calculations:** the §5 formulas in `bootstrap.php`, replacing `calcGPA`/`neededGrade` | T-01 to T-12 give the expected results | D-03, step 2 | ⬜ |
| 4 | **Subject flow:** add without a grade, enter a grade later, statuses shown as text chips (replaces F-15's styling) | Flow in §2 works in Chrome | Step 3 | ⬜ |
| 5 | **Totals-only semesters:** the two choices in an empty semester, the totals form with validation, replacing totals with subjects | T-02 and T-09 work through the pages | Step 3 | ⬜ |
| 6 | **Goals:** possible range, saved goal (fixes F-11), what's needed (replaces the fixed 15; fixes U-02), goal states | T-03 to T-08 and T-11 work through the pages | Steps 4–5 | ⬜ |
| 7 | **Layout:** phone and tablet layouts from the design session (F-27 to F-32); peek-and-pin sidebar (owner, 15 Nov) | Every page usable at 375 px and 768 px | Design work | 🟡 Pages migrated; peek sidebar done 15 Nov; Settings and retests left |
| 8 | **Remaining bugs** in §7 | Each one fixed and recorded | — | ⬜ |
| 9 | **Final checks:** full retest, docs updated, README setup checked, 5–8 students try it with synthetic data | §8 checklist complete | Steps 1–8 | ⬜ |

**Grade Engine first (owner, 15 Nov 2026):** all Grade Engine work comes first, most important to least, in the order in `GRADEIQ_1.0_THESIS_READY.md` ("GE work order"). Other work waits until it's done.

**If time runs short,** cut from steps 8 and 9 first, then step 7. F-27 (dashboard on phones) stays in.

**Rules for the design session:** keep every `name=` attribute and hidden field, keep the PHP where it is, design phone-first, and use plain HTML and CSS.

---

## 7. Bugs from `TEST_FAILURES.md` sorted for 1.0

| Group | IDs | Note |
|---|---|---|
| **Done and recorded (2026-11-14)** | F-34, F-21, F-08 | See `FIXED_RECORDED.md`. F-08 applies to `gradeiq_test` only |
| **Done and recorded (2026-11-15)** | F-11 | Goal saved in `target_gpa` (Grade Engine phase 0). See `FIXED_RECORDED.md` |
| **Fixed by the new design** | U-02, U-03, F-15 | Steps 3, 4 and 6 |
| **Must fix** | F-09, F-18, F-19, F-23, S-14, F-27, F-28, F-29, F-30, F-31, F-01, F-02, F-03, F-16, F-17, S-11 | F-16 and F-17: use the Hungarian words (jeles … elégtelen) and drop the invented A–D letters. S-11: help text describes only what 1.0 does |
| **Build after the Grade Engine** | F-04, F-05 | "Forgot password?" and "Remember me" are built in 1.0, only once the Grade Engine is ready (owner, 15 Nov 2026) |
| **Should fix if time** | S-10 (CSRF), F-32 | |
| **Retired if D-04 hides the US scale** | F-13, F-14, F-22, F-26, S-12 | |
| **Replaced by D-08** | F-20 | |
| **Not in 1.0** | F-12 | Grade history, with undo and audit trail (PL-04) |
| **Check before release** | S-13 | No bypass in `bootstrap.php`. The owner confirms `config.php` has none |

---

## 8. Definition of done for 1.0

- [ ] Decisions D-03 to D-09 made and recorded in §3.
- [ ] T-01 to T-12 (except T-10 and T-12, removed by D-06) and HG-01 to HG-08 pass and are recorded with dates.
- [ ] Every Grade Engine (GE) and Thesis-ready (TR) item in `GRADEIQ_1.0_THESIS_READY.md` is done.
- [ ] The §2 flow works end to end in Chrome, for a first-year student and a third-year student starting with totals.
- [ ] No subject in progress affects a Final number.
- [ ] Every number is labelled Final, In progress or Projection. Every unconfirmed rule says so.
- [ ] Every bug in §7's "Must fix" group is fixed and recorded.
- [ ] Every page is usable on phone (375 px), tablet (768 px) and desktop.
- [ ] No database error details are shown to visitors, and no login bypass exists.
- [ ] README setup instructions work from a fresh copy (Windows; Mac if available).
- [ ] 5–8 students have tried it with synthetic data, and the findings are written down.

---

## 9. Open questions

| Question | Who |
|---|---|
| Does your Neptun (new interface) still show *Tanulmányi átlagok* with semester credits and averages? Headers only, no personal data | Owner |
| Which section of your TVSZ says how failed and pass/fail courses count in the average? *(Failed courses: answered nationally by Vhr. §57(3), 15 Nov. Pass/fail: still open)* | Owner |
| ~~GitHub `main` has commit `fb29253`, which this computer doesn't have~~ *Resolved: it's in local history, nothing to pull* | — |
| ~~"Credits failed" after a retake is passed (GE-02)~~ *Decided: D-12* | — |
| ~~How semesters are ordered, and which one is "current" (GE-14)~~ *Decided: D-13* | — |

---

## 10. Change log

| Date | Change | By |
|---|---|---|
| 2026-11-10 | Plan created from the 9–10 Nov discussion. D-01 and D-02 decided; D-03 to D-08 proposed | Owner (with Claude) |
| 2026-11-14 | Status only: step 1 (F-34) done; F-21 and F-08 recorded | Claude, at the owner's request |
| 2026-11-14 | D-04 decided: Hungarian scale only. Step 7 (new design) moved ahead of steps 2–6: pages are migrated now, and each later step adds its screens straight into the new design | Owner |
| 2026-11-15 | D-08 decided (credits on each subject) and D-09 added and decided (default credits setting); details in §3.1 and §3.2 | Owner (written in by Claude at the owner's request) |
| 2026-11-15 | Milestones added (1.0 thesis-ready = Grade Engine + TR; 1.1 launch-ready). D-03 decided (failed courses left out of the average, from `HUNGARIAN_GRADING_AND_CREDITS.md`); the "counted as 0" view removed from §5. D-05 meaning decided, date open. D-01 gains the optional "credits failed" field. D-04 confirmed as hidden, not removed. Claude now writes the records | Owner (written in by Claude) |
| 2026-11-15 | D-12 decided (credits failed: "Failed this semester" + "Still to pass", §3.3) and D-13 decided (semester order and current semester, §3.4). §2, §4 and step 2 updated to match | Owner (written in by Claude) |
| 2026-11-15 | D-05 date set: 30 Nov 2026. D-06: no degree progress in 1.0 (T-10, T-12 removed; PL-06). D-07: yes, `gradeiq_test` used until hosting; step 2 ready to start. F-04/F-05 built in 1.0 after the Grade Engine. Step 7 records the peek sidebar. **All 1.0 decisions are now made** | Owner (written in by Claude) |
| 2026-11-15 | Grade Engine first, most important to least (work order in `GRADEIQ_1.0_THESIS_READY.md`) | Owner (written in by Claude) |
| 2026-11-19 | D-14: three-place interface (Dashboard, Semesters, One semester) from the updated design (`baseuigpa/HANDOFF.md`), migrated on a new branch off `ui-migration`. Charts, celebrations and Needs Attention: after 1.0 (PL-07) | Owner (written in by Claude) |
| 2026-11-28 | Retest instead of assuming (TR-03 done, TR-D9): F-01, F-02, F-03, F-15, F-16, F-17, F-27 – F-32 resolved by the new design; F-09 fix tested; F-04, F-23, F-35 still open; S-11 confirmed | Claude, at the owner's request |
| 2026-11-20 | GE-04 part 2 done: "Not Yet" = in progress, built by Claude at the owner's request for review next session (GE-D14) | Claude, at the owner's request |
| 2026-11-20 | D-16 decided: a graded course can be set back to Not Yet | Owner (written in by Claude) |
| 2026-11-20 | GE-06 done: 0-credit courses proved by 5 tests and a Chrome check (GE-D13); phase 2 complete | Claude, on the owner's approval |
| 2026-11-20 | GE-05 done: D-08 credit rules built and checked in Chrome (GE-D12); F-20 resolved | Claude, on the owner's approval |
| 2026-11-20 | Signature-only courses (*aláírás*) kept out of 1.0, planned as `PLANS.md` PL-08; §3.1 and §4 updated | Owner (written in by Claude) |
| 2026-11-20 | D-15 decided: "goal met" compares the rounded (shown) overall average with the goal; calculations stay exact | Owner (written in by Claude) |
| 2026-11-19 | D-12 extended: the student links a retake to the failed course ("Retaking a failed course?" in the add row, `retake_of`); a passing linked retake removes the failure from "Still to pass". §2, §3.3, §4 and step 2 updated. Not built yet | Owner (written in by Claude) |
| 2026-11-19 | Status: the 19 Nov design migrated on `ui1.0` (TR-12 done); overall average and credits earned built (GE-01 done); F-18, F-19 resolved; F-09 fix written | Claude, at the owner's request |
