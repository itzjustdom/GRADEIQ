# GRADEIQ 1.0: goal and plan

- **Created:** 10 November 2026
- **Owner:** the project owner. Only the owner changes the goal, the decisions or the scope.
- **Target date:** around 23 November 2026, for a thesis-ready version (proposed, see D-05)
- **Background:** `HEART.md` and `MANUAL_GRADEIQ_STRUCTURE.md` are research. Where they disagree with this file, **this file wins**.

## How to use this plan

1. **Every piece of work must link to a step (§6) or a bug (§7) in this file.** Anything else goes to `PLANS.md` as a PL-NN item, unless the owner moves it in here.
2. **Before starting a task, check that it fits** the goal (§1), the scope (§4) and the decisions (§3). If it doesn't, say so before doing anything.
3. **Only the owner changes this plan.** Every change gets a line in the change log (§10).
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
- Retake → add the subject again in a later semester. Attempts aren't linked automatically in 1.0.

---

## 3. Decisions

| ID | Decision | Status | Decided value or recommendation |
|---|---|---|---|
| D-01 | Finished semesters are entered as **one set of totals per semester**, not as unnamed subject rows | ✅ Decided (owner, 9 Nov 2026) | Credits earned, semester average, pass/fail credits |
| D-02 | Grade 1 means failed | ✅ Decided (owner, 9 Nov 2026) | No credits earned |
| D-03 | How failed courses count in the average | ⏳ **Waiting for the owner** | Recommended: the main average leaves failed courses out (national definition [Unconfirmed for the owner's institution]). Projections also show "if failed courses count as 0", labelled "GRADEIQ's view, not an official figure" |
| D-04 | Hide the US 4.0 scale in 1.0 | ✅ Decided (owner, 14 Nov 2026) | Hidden: Settings offers only Hungarian 1–5, and new accounts start on it. The US code stays in the files, switched off. Existing US test accounts keep their data |
| D-05 | What "shipping 1.0" means, and when | ⏳ **Waiting for the owner** | Recommended: a thesis-ready version around 23 Nov 2026, not a public release |
| D-06 | Add a total-credits field (degree progress) in 1.0 | ⏳ **Waiting for the owner** | Recommended: yes. It's small |
| D-07 | Approve database changes in `gradeiq_test` (reverses "no migrations until after launch") | ⏳ **Waiting for the owner** | Recommended: yes. Steps 2–6 need it. `gradeiq` stays frozen |
| D-08 | Credits allowed on each subject (replaces F-20, which expected 10) | ✅ Decided (owner, 15 Nov 2026) | Whole numbers only. Below 0: rejected. 0–30: saved. 31–99: "Are you sure?", then saved. Above 99: rejected. Details: §3.1 |
| D-09 | Default credits setting (Settings → New Courses) | ✅ Decided (owner, 15 Nov 2026) | Whole numbers 1–10 only; anything else rejected with a message. No confirmation, no silent clamping. New accounts start at 3. Details: §3.2 |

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
- Signature-only subjects have no 1–5 grade, but the dashboard currently requires one. Entering them needs the subject flow (step 4: status chips) and pass/fail credits (D-01).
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

---

## 4. Scope

**In 1.0**
- Semesters entered as subjects, or as totals (D-01).
- Subjects that are in progress, completed (2–5) or failed (1).
- Overall average, credits earned, and semester averages.
- Possible range, one saved goal for the current semester, and what's needed.
- Degree progress, if D-06 is agreed.
- Phone, tablet and desktop layouts.
- The bug fixes in §7.

**Not in 1.0** (go to `PLANS.md` if wanted later)
- Neptun import or any Neptun connection.
- Goals for graduation or diploma classification.
- Grades within a course (assessments and exam scores).
- Retake linking, "dropped" and "recognised" statuses.
- Pass/fail subjects in subject-by-subject semesters (pass/fail credits are only entered through totals).
- Rule-profile settings, explain views and a what-if screen.
- Undo and audit trail (PL-04), grade history (F-12) and session timeout (PL-01).
- The US scale, if D-04 is agreed.
- Multiple programmes per student.

---

## 5. Calculations (pending D-03)

All rules below are **[Unconfirmed]** for the owner's institution. They follow the national definitions as quoted in `GRADERULE.md`. Calculations use unrounded values. Results are shown to 2 decimals, labelled "rounding not confirmed".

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
| If everything in progress fails, counted as 0 (D-03 view) | P ÷ (D + N) |
| Average needed on the remaining credits | (G × (D + N) − P) ÷ N. Above 5 means "not reachable this semester" |
| Degree progress (D-06) | credits earned ÷ total credits required |

**Display rules**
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
| T-03 | P = 210, D = 49, N = 15 | Highest **4.45**; lowest if all passed **3.75**; all failed, counted as 0: **3.28**; all failed, left out: 4.29 |
| T-04 | Same, goal 4.40 | Needed **about 4.77**, for example 12 credits at 5 and 3 at 4 |
| T-05 | Same, goal 4.51 | Needed 5.24 → "not reachable this semester" |
| T-06 | T-04, then Analysis (6 cr) = 5 | Overall 4.36 (240 ÷ 55); needed on the remaining 9 credits: about 4.62 |
| T-07 | Then Physics (5 cr) = 1 | Overall stays 4.36; credits earned stay 55; needed: a 5 in Stats (4 cr) |
| T-08 | Then Stats (4 cr) = 5 | Overall **4.41** (260 ÷ 59); 59 credits; goal met; semester finished |
| T-09 | Totals: 30 cr earned, 6 pass/fail, average 4.00 | 96 points over 24 graded credits; 30 credits earned |
| T-10 | Total required 180, earned 59 (D-06) | Degree progress 32.8% |
| T-11 | First semester, no past data, goal 4.00 | Range 2.00–5.00; needed 4.00 |
| T-12 | Total credits not entered | "Add your degree's total credits to see your progress" |

---

## 6. Build order

| Step | What | Done when | Depends on | Status |
|---|---|---|---|---|
| 1 | **Finish F-34:** Set Target redirect; Settings' four forms with messages kept across the redirect; then test all 17 F-34 checks in Chrome | All 17 checks pass and are recorded | — | ✅ Done 2026-11-14 (one follow-up: `pageshow` reload on `dash.php` and `settings.php`) |
| 2 | **Database (`gradeiq_test` only):** subjects without a grade count as in progress; totals columns on semesters; a saved goal; total credits (D-06); `utf8mb4` connection (F-23). Update `gradeiq_schema.sql` | The schema file matches the test database; existing test data still loads | D-04, D-06, D-07 | ⬜ Blocked |
| 3 | **Calculations:** the §5 formulas in `bootstrap.php`, replacing `calcGPA`/`neededGrade` | T-01 to T-12 give the expected results | D-03, step 2 | ⬜ |
| 4 | **Subject flow:** add without a grade, enter a grade later, statuses shown as text chips (replaces F-15's styling) | Flow in §2 works in Chrome | Step 3 | ⬜ |
| 5 | **Totals-only semesters:** the two choices in an empty semester, the totals form with validation, replacing totals with subjects | T-02 and T-09 work through the pages | Step 3 | ⬜ |
| 6 | **Goals:** possible range, saved goal (fixes F-11), what's needed (replaces the fixed 15; fixes U-02), goal states | T-03 to T-08 and T-11 work through the pages | Steps 4–5 | ⬜ |
| 7 | **Layout:** phone and tablet layouts from the design session (F-27 to F-32) | Every page usable at 375 px and 768 px | Design work | ⬜ |
| 8 | **Remaining bugs** in §7 | Each one fixed and recorded | — | ⬜ |
| 9 | **Final checks:** full retest, docs updated, README setup checked, 5–8 students try it with synthetic data | §8 checklist complete | Steps 1–8 | ⬜ |

**If time runs short,** cut from steps 8 and 9 first, then step 7. F-27 (dashboard on phones) stays in.

**Rules for the design session:** keep every `name=` attribute and hidden field, keep the PHP where it is, design phone-first, and use plain HTML and CSS.

---

## 7. Bugs from `TEST_FAILURES.md` sorted for 1.0

| Group | IDs | Note |
|---|---|---|
| **Done and recorded (2026-11-14)** | F-34, F-21, F-08 | See `FIXED_RECORDED.md`. F-08 applies to `gradeiq_test` only |
| **Fixed by the new design** | F-11, U-02, U-03, F-15 | Steps 3, 4 and 6 |
| **Must fix** | F-09, F-18, F-19, F-23, S-14, F-27, F-28, F-29, F-30, F-31, F-01, F-02, F-03, F-16, F-17, S-11 | F-16 and F-17: use the Hungarian words (jeles … elégtelen) and drop the invented A–D letters. S-11: help text describes only what 1.0 does |
| **Small decisions** | F-04, F-05 | Remove "Forgot password?" and "Remember me" for 1.0, or build them (proposed: remove) |
| **Should fix if time** | S-10 (CSRF), F-32 | |
| **Retired if D-04 hides the US scale** | F-13, F-14, F-22, F-26, S-12 | |
| **Replaced by D-08** | F-20 | |
| **Not in 1.0** | F-12 | Grade history, with undo and audit trail (PL-04) |
| **Check before release** | S-13 | No bypass in `bootstrap.php`. The owner confirms `config.php` has none |

---

## 8. Definition of done for 1.0

- [ ] Decisions D-03 to D-08 made and recorded in §3.
- [ ] T-01 to T-12 pass and are recorded with dates.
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
| Which section of your TVSZ says how failed and pass/fail courses count in the average? | Owner |
| GitHub `main` has commit `fb29253`, which this computer doesn't have. What is it, and should it be pulled before the next push? | Owner |

---

## 10. Change log

| Date | Change | By |
|---|---|---|
| 2026-11-10 | Plan created from the 9–10 Nov discussion. D-01 and D-02 decided; D-03 to D-08 proposed | Owner (with Claude) |
| 2026-11-14 | Status only: step 1 (F-34) done; F-21 and F-08 recorded | Claude, at the owner's request |
| 2026-11-14 | D-04 decided: Hungarian scale only. Step 7 (new design) moved ahead of steps 2–6: pages are migrated now, and each later step adds its screens straight into the new design | Owner |
| 2026-11-15 | D-08 decided (credits on each subject) and D-09 added and decided (default credits setting); details in §3.1 and §3.2 | Owner (written in by Claude at the owner's request) |
