# GRADEIQ 1.0 — Structure for the thesis-ready, manual-entry version

- **Date:** 9 November 2026
- **Prepared by:** GRADEIQ — Research chat. No code, project files or database were changed.
- **Owner decision (9 Nov 2026):** manual entry is the main way data gets into GRADEIQ. File import is out of scope for now.
- **Everything else here is a recommendation** until the owner confirms it.
- **Related:** HEART.md (research and formulas), GRADERULE.md (Hungarian rules), TEST_FAILURES.md (known bugs).

**Labels**
- **[Source]** stated by a linked source.
- **[Code]** seen in the repository at commit `fb29253`.
- **[Rec]** a recommendation.
- **[Unconfirmed]** a rule that must be checked against the student's own TVSZ (*Tanulmányi és Vizsgaszabályzat*, the institution's study and exam regulations).

---

## 1. Short answers to the two main questions

**"What should a target be compared to?"** [Rec]
A target is always four things:
- **what** is measured, for example the cumulative average;
- the **value** wanted, for example 4.20;
- **by when**, for example the end of this semester or graduation;
- **what it is measured against**: the credits still to come within that period.

Without a "by when", GRADEIQ can't calculate anything, because the required average depends on how many credits are left. That is also why the **total credits the degree needs** must be known: it fixes how many credits remain until graduation.

**"What if someone starts using GRADEIQ in their third year?"** [Rec]
Offer two ways to start, and let the student switch later:

1. **Enter full history.** Every past course, semester by semester. This is the most accurate option, and every feature works.
2. **Quick start with a summary.** The student copies a few totals from Neptun's *Tanulmányi átlagok* (study averages) screen, such as total earned credits and the cumulative average, as a starting balance "up to semester X". From then on they enter courses normally. Some features are limited for the summarised period (§3.4).

The student can later fill in the past courses. GRADEIQ checks that they add up to the summary, then replaces the summary with the real courses.

---

## 2. Principles every screen follows [Rec]

1. **Final ≠ estimate.** Official-style numbers use only completed results. Projections are always labelled "Projection" and state their assumptions.
2. **No invented rules.** Anything that varies by institution is a setting marked [Unconfirmed], with a link to "check your TVSZ".
3. **Every number can be explained.** Tapping any figure shows its formula and exactly which courses were included or left out.
4. **Separate measures.** No combined "GRADEIQ score".
5. **Missing information is shown, not guessed.** For example: "Add your degree's total credits to see graduation progress."
6. **Synthetic data only** in tests, screenshots and the thesis. No real student data.

---

## 3. Onboarding (first login)

A short four-step setup. Each step can be skipped and finished later in Settings.

### Step 1: About your programme

| Field | Required? | Why | Validation |
|---|---|---|---|
| Institution (free text) | Optional | Display only; later used to pick a rule profile | Max 120 characters |
| Programme name | Optional | Display | Max 120 characters |
| Level: Bachelor's / Master's / Undivided / Vocational / Other | Recommended | Gives a hint about credit ranges | List |
| **Total credits the degree needs** | **Needed for degree progress and graduation targets** | Graduation progress and remaining credits | Whole number, 30–400. Warn if outside the legal range for the chosen level (§4) |
| Planned length in semesters | Recommended | Credit pace ("credits per semester needed") | Whole number, 1–14 |
| First semester of study, e.g. 2024/25/1 | Recommended | Orders semesters; finds which semester is current | Academic-year format |

**Where to find "total credits":** the programme's curriculum (*mintatanterv*), or the study office. In the 2022 Neptun guide, the final-certificate requirements screen (*Végbizonyítvány adatok*) shows required "Kredit", "Tárgyak" (subjects) and "Tárgycsoport" (subject groups) [Source: SDA HWEB 6.4 §4.17]. [Unconfirmed] whether this screen exists in the 2025 interface.

### Step 2: Where are you in your studies?

| Option | Who it's for | What happens next |
|---|---|---|
| **I'm just starting** | First-semester students | Go to Step 3 |
| **I'll enter my past courses** | Students who want full accuracy | Add courses for each past semester (fast multi-row form), then Step 3 |
| **Quick start: use my Neptun totals** | Third-year starters who want results now | Fill in the summary form (§3.3), then Step 3 |

### Step 3: This semester's courses

Add the courses registered this semester, with status **Registered** (in progress). A grade is not required yet.

### Step 4 (optional): Set a target

Pick from the target types in §5. This can be skipped entirely; the "just show me where I stand" student never needs a target.

### 3.3 The quick-start summary (starting balance)

In the 2022 guide, Neptun's *Tanulmányi átlagok* screen shows, per semester and cumulatively [Source: SDA HWEB 6.4 §4.5, pp. 68–69]:
- "Felvett kreditpont" and "Összes felvett kreditpont" (credits registered this semester; registered in total)
- "Teljesített kreditpont" and "Összes teljesített kreditpont" (credits completed this semester; completed in total)
- "Átlag" and "Kumulált átlag" (semester average; cumulative average)
- expandable rows for credit index (*kreditindex*), corrected credit index (*korrigált kreditindex*) and scholarship average (*ösztöndíj átlag*)

The guide notes that field names vary by institution. [Unconfirmed] whether the 2025 interface shows the same fields.

**Summary form fields:**

| Field | Neptun field to copy from (2022 guide) | Required? |
|---|---|---|
| "Up to and including semester" | — | Yes |
| Total credits earned | *Összes teljesített kreditpont* | Yes |
| Cumulative average | *Kumulált átlag* | Yes, for average features |
| Credits that count in your average (credits with a 1–5 grade) | Not shown directly. Earned credits minus pass/fail and recognised-without-grade credits | Recommended. Defaults to "Total credits earned", with a warning |
| Total credits registered so far | *Összes felvett kreditpont* | Optional (completion-rate context) |
| Date copied from Neptun | — | Auto-filled |

GRADEIQ stores **points so far = cumulative average × credits counted in the average**, and treats them as one past "block".

**[Unconfirmed]** whether "Kumulált átlag" uses exactly the national weighted-average definition (completed courses only) at the student's institution. The cross-check in §3.5 is how this shows up.

### 3.4 Limits of the quick start (show these to the student)

| Feature | Full history | Quick start |
|---|---|---|
| Cumulative average, earned credits, degree progress | ✅ | ✅ |
| Targets and required averages | ✅ | ✅ (small uncertainty, below) |
| Per-course explanation for past semesters | ✅ | ❌ shown as a single "summary" line |
| Retake and attempt counts for past subjects | ✅ | ❌ |
| Past semester-by-semester chart | ✅ | ❌ |
| Credit categories (compulsory/elective) | ✅ if entered | ❌ for the summarised period |

**Uncertainty, with worked examples** (computed with Python):
- **Rounding.** Neptun shows 2 decimals. "4.00" over 80 credits means the true points are between 319.6 and 320.4. The required average for 4.20 over 30 more credits is then 4.72–4.75 instead of exactly 4.73. Small, but GRADEIQ should say "about".
- **Pass/fail credits counted as graded.** True situation: 78 graded credits at 4.00, plus 6 pass/fail credits (84 earned). If the student enters 84 as graded, then after a semester of 30 credits all at 5, GRADEIQ shows **4.26** instead of the correct **4.28**. The required average for 4.20 becomes 4.76 instead of 4.72. This is why the form asks for "credits that count in your average" separately.

### 3.5 Adding past courses after a quick start, and checking against Neptun

If the student later enters the summarised courses, GRADEIQ compares their totals with the summary:
- **They match** (credits equal; average within ±0.005): "Your courses match your Neptun summary." The summary is replaced by the real courses.
- **They don't match:** show the difference and list likely causes: a missing course, pass/fail entered as a grade, a retake counted twice, or a different institutional rule. The summary stays until the student resolves it.

**Neptun cross-check for every student:** an optional field, "Average Neptun shows", compared with GRADEIQ's figure, giving the same match or mismatch message.

---

## 4. Total credits: rules and edge cases

- **Legal ranges, used as warnings only** [Source: Nftv. §15]: Bachelor's 180–240; Master's 60–120; Undivided 300–360; Vocational at least 120. Show a warning if outside the range, but allow saving, because a programme may count differently.
- **Unknown total:** degree progress, graduation pace and graduation-based targets show "Add total credits to see this". Semester averages and semester targets still work.
- **Earned more than required** (extra electives are allowed [Source: Nftv. §49(2a)]): show "182 of 180 credits". The progress bar is full, but the real number is shown.
- **Total changed later:** recalculate everything. Nothing is stored that depends on the old total.
- **Credits alone ≠ requirements met.** The progress label always says "credits" (HEART.md §5). Category progress is an optional later feature.

---

## 5. Targets

### 5.1 Structure of every target [Rec]

```
Target = metric + value + by when + starting point (captured when the target is created)
```

The **starting point** is saved so progress can be shown honestly: "When you set this, your average was 4.00; now 4.08."

### 5.2 Target types

| Type | Example | Compared with | Needs | Shows |
|---|---|---|---|---|
| **Semester average** | "This semester's average ≥ 4.5" | This semester's graded registered courses | This semester's courses | Combinations of grades that reach it |
| **Cumulative average by end of semester** | "Overall ≥ 4.20 after this semester" | Points so far + this semester's graded credits | Past results (or summary) + this semester's courses | Required average on this semester's courses |
| **Cumulative average by graduation** | "Overall ≥ 4.51 at graduation" | Points so far + estimated graded credits remaining | **Total credits** + past results | Required average across all remaining credits; whether reachable |
| **Credit pace** | "Earn ≥ 30 credits this semester" / "Graduate on time" | Registered credits; remaining credits ÷ remaining semesters | Total credits + planned length for "on time" | 18 of 30 passed; "24 credits per semester needed" (example: 96 remaining over 4 semesters) |
| **Course target** | "At least a 4 in Analysis" | That course | The course | Target grade. Later: score needed on remaining assessments |
| **Requirement watch** | "Keep my state-funded place" | A threshold the student enters **with its TVSZ source** | Threshold value + source | Above / close / below. GRADEIQ never supplies the threshold itself |

**Why there are no "% of goal" targets:** see HEART.md §6. The percentage changes with the starting point chosen and hides whether the target is still reachable. The only percentage shown is degree credit completion.

### 5.3 Target states

| State | Rule |
|---|---|
| **Achieved** | Already met using final results |
| **On track** | Required average ≤ the student's current average |
| **Needs higher grades** | Required average above the current average and ≤ 5 |
| **Not reachable in this period** | Required average > 5. Also show the earliest period in which it becomes reachable, if any |
| **Can't calculate** | Missing information, with a link that names the missing field |

### 5.4 "Credits still to be graded" for graduation targets

- Remaining credits = total credits − credits earned (− registered, if the semester is calculated separately).
- Some remaining credits may be pass/fail (unknown in advance). Default: assume all remaining credits are graded, with an option "about __ of my remaining credits are pass/fail". Show "estimate" in the label.

---

## 6. Course entry

### 6.1 Fields

| Field | Required | Notes |
|---|---|---|
| Name | Yes | 1–120 characters, trimmed; must not be blank (fixes F-18/F-19) |
| Subject code | Optional | Helps spot retakes of the same subject |
| Credits | Yes | Whole number, **0–30**. 0 is allowed (e.g., physical education) [Rec: 30 is a sanity limit, not a rule]. Warn above 15 |
| Semester | Yes | From the student's semester list |
| **Status** | Yes | Planned / Registered / Completed / Failed / Dropped / Recognised |
| **Grade type** | Yes | Five-level (1–5) / Pass/fail / None |
| Grade | Required for Completed/Failed | Five-level: whole numbers 2–5 = completed, 1 = failed. Pass/fail: *Megfelelt* / *Nem felelt meg*. Never decimals; never default to 1 |
| Attempt | Auto | 1st, 2nd… based on the same code or name in earlier semesters |
| Category | Optional, later | Compulsory / Compulsory elective / Free elective |

### 6.2 Status rules

- **Planned:** future semester. Used only by plans and projections.
- **Registered:** current semester, no final result yet. Counts toward registered credits.
- **Completed:** final passing result; earns credits.
- **Failed:** final failing result. Counts as registered and not earned; counts as an attempt.
- **Dropped:** removed from registration. Shown with a line through it; counts nowhere [Unconfirmed: whether a dropped course counts toward registered credits for KKI at the student's institution].
- **Recognised:** credit transferred from earlier study; can have a grade or none.

Changing a status is the only way a course moves from "in progress" to "final".

### 6.3 Retakes

When a student adds a subject that already exists with Failed status, GRADEIQ asks: "Is this a retake of [subject] from [semester]?" If yes, it links the two as attempts of one subject, and the credits are earned **once**.

[Unconfirmed] **which grade counts** in the cumulative average after a retake or grade improvement. This is a rule-profile setting (§8); GRADEIQ never picks one silently.

---

## 7. What counts where

| Status → | Earned credits | Registered credits | Average (credits and points) | Projection inputs |
|---|---|---|---|---|
| Completed, five-level grade 2–5 | ✅ | ✅ | ✅ | — |
| Completed, pass/fail | ✅ | ✅ | ❌ [Unconfirmed] | — |
| Failed (grade 1 or "Nem felelt meg") | ❌ | ✅ | ❌ (national weighted-average definition: completed only) | — |
| Registered | ❌ | ✅ | ❌ | ✅ (with an assumed grade) |
| Planned | ❌ | ❌ | ❌ | ✅ (plans only) |
| Dropped | ❌ | ❌ [Unconfirmed] | ❌ | ❌ |
| Recognised with a grade | ✅ | — | Profile setting [Unconfirmed] | — |
| Recognised, no grade | ✅ | — | ❌ | — |
| Quick-start summary | ✅ (its earned credits) | ✅ (if given) | ✅ (its points and graded credits) | — |

**Formulas** (from HEART.md §11.2). Let C = completed graded courses, R = registered (not dropped) courses in the semester, c = credits, g = grade.

```
Semester average (STA)  = Σ_C c·g ÷ Σ_C c                    (this semester)
Cumulative average      = (summary points + Σ_C c·g) ÷ (summary graded credits + Σ_C c)
Credit index (KI)       = semester Σ_C c·g ÷ 30               (show only if the profile enables it)
Corrected KI (KKI)      = KI × semester completed credits ÷ semester registered credits
Earned credits          = summary earned + Σ credits of distinct subjects passed (+ recognised)
Degree completion       = earned ÷ total required
Required average        = (target × (D + N) − P) ÷ N          D, P = graded credits and points so far; N = graded credits still to come in the period
Credits per semester    = (total − earned) ÷ semesters left
Impact of one grade step = c ÷ (D + c)
```

**Precision:** store points exactly (whole numbers × whole numbers). Calculate with exact arithmetic or decimals, not floating point. Round **only for display**, using the profile's rounding [Unconfirmed; default "2 decimals, display only" with the label "rounding not confirmed for your institution"].

**Example to reproduce in tests:** semester courses (5 cr, grade 4), (4 cr, 5), (6 cr, 3), (3 cr, 1). Semester average **3.87**; KI 1.93; KKI 1.61. The current code gives 3.39 [Code: `bootstrap.php` 70–77], because it includes the failed course.

---

## 8. Rule profile (per user, chosen in Settings)

The thesis version ships **one profile**: "Hungarian national definitions (87/2015 Vhr.)". Every setting that the national rules don't fix has **no hidden default**. It is shown, labelled [Unconfirmed], and editable.

| Setting | Options | Shipped default | Status |
|---|---|---|---|
| Grade scale | Five-level 1–5 and pass/fail | Both available | National [Source: Vhr. 56.§(7)] |
| Failed courses in the average | Excluded | Excluded | National definition, as quoted in GRADERULE.md |
| Pass/fail in the average | Excluded / Included as a number | Excluded | [Unconfirmed] |
| Grade after a retake | Latest attempt / Best attempt / All attempts | **Student must choose** before retake averages appear | [Unconfirmed] |
| Recognised credits with a grade in the average | Yes / No | Student must choose | [Unconfirmed] |
| Dropped courses in registered credits | Yes / No | No | [Unconfirmed] |
| Display rounding | 2 / 3 / 4 decimals | 2, labelled unconfirmed | [Unconfirmed] |
| Show KI / KKI | On / Off | Off | Institution-dependent |

Each setting links to the student's own TVSZ (a URL they paste) and shows "Last checked: date".

**US 4.0 system:** the current code has one [Code: `bootstrap.php` 21–43], but its percentage table and "needed %" formula are unverified (S-12). [Rec] Hide it for the thesis. Owner decision needed (§16).

---

## 9. Screens

| Screen | Contents |
|---|---|
| **Dashboard** | (1) **Final:** cumulative average, earned / total credits with progress bar, last updated. (2) **This semester (in progress):** registered credits, course list with status chips. (3) **Targets:** each with state and one-line explanation. (4) Quick actions: add course, enter grade. |
| **Semester view** | Semesters in academic order (not entry order; fixes `ORDER BY created_at` [Code: `dash.php` 81]). Course table: name, code, credits, status, grade. Semester average, KI/KKI if enabled. Add several rows at once. |
| **Course edit** | The fields in §6.1. Retake prompt. Delete with confirmation and undo. |
| **What-if / projection** | Assume grades for registered courses and see the projected cumulative average. Never saved as real grades. Always labelled "Projection". |
| **Targets** | Create, edit or delete; the four-part structure; states; history of starting point → now. |
| **Explain this number** | The formula, the courses included, the courses excluded and why, the profile settings used. |
| **Settings** | Programme (§3 Step 1), quick-start summary, rule profile, account, data export, delete account. |
| **Help** | Describes only features that exist (fixes S-11). |

Every number carries its label: "Final", "In progress", "Projection" or "Estimate".

---

## 10. Data model (proposed changes to the current schema) [Rec]

| Current [Code: `gradeiq_schema.sql`] | Proposed |
|---|---|
| `users` (grading_system default 'us_4', default_credits) | Keep; add rule-profile settings (or a `rule_settings` table); default to the Hungarian profile |
| — | **`programmes`**: user_id, institution, name, level, total_credits (nullable), planned_semesters, start_term |
| `semesters` (name, created_at) | **`terms`**: add academic_year, half (1/2), sort_order; unique per user |
| `subjects` (grade_pct float, letter_grade, grade_points, course_type) | **`courses`**: name, code, credits (smallint), status, grade_type, grade (tinyint, nullable), pass_result (nullable), attempt_of (nullable link), category (nullable). Remove `letter_grade` and `grade_points`; calculate them instead |
| — | **`opening_balance`**: user_id, through_term, earned_credits, graded_credits, cumulative_avg (decimal 4,3), registered_credits (nullable), copied_on |
| `target_gpa` (unused) | **`targets`**: type, metric, value, deadline/period, baseline_value, baseline_date, created_at |
| `grade_history` (unused) | Decide its purpose: an **audit log** of course changes (supports undo, PL-04) or remove it |
| Foreign keys: partly cascading; `target_gpa` set to RESTRICT; no subjects→users key | Full chain users → programmes → terms → courses with ON DELETE CASCADE; targets cascade from users |

Character set: `utf8mb4` everywhere (fixes F-23, the emoji problem; `bootstrap.php` 9 uses `utf8`).

---

## 11. Validation and messages

- **Blank or whitespace-only names:** "Enter a course name."
- **Credits not a whole number, or outside 0–30:** "Credits must be a whole number from 0 to 30."
- **Grade missing for Completed/Failed:** "Add the final grade, or set the status to Registered."
- **Decimal grade:** "Grades are whole numbers from 1 to 5."
- **Total credits outside the legal range:** "Bachelor's programmes are usually 180–240 credits. Save anyway?"
- **Summary: graded credits > earned credits:** blocked.
- **Summary: average outside 2.00–5.00:** blocked. A cumulative average of completed courses can't be below 2.
- **Duplicate course in the same semester:** "You already have [name] in this semester."
- **Deleting a semester with courses:** show the count and confirm; then go to the nearest remaining semester (as recommended earlier).
- **Every save:** redirect after POST (no resubmission on Back), a CSRF token (fixes S-10), and a clear success message.

---

## 12. Edge cases checklist

- [ ] No courses yet → empty states with "Add your first course".
- [ ] Only in-progress courses → averages show "No final grades yet".
- [ ] All courses pass/fail → average "not applicable"; credits still work.
- [ ] 0-credit course → listed; doesn't change averages or credits.
- [ ] Failed, then passed → two attempts; credits earned once; grade per the profile's retake setting.
- [ ] Grade improvement on a passed course → treated as a retake attempt; profile decides which grade counts.
- [ ] Dropped course → shown with a line through it; excluded per §7.
- [ ] Recognised credits with or without a grade.
- [ ] Earned credits > total required.
- [ ] Total credits unknown → graduation features hidden, with an explanation.
- [ ] Total credits changed → recalculate.
- [ ] Target already met / unreachable / missing inputs.
- [ ] Target period ends → mark "Met" or "Not met" and keep it in history.
- [ ] Quick-start summary plus past courses entered for the same period → reconciliation (§3.5); never counted twice.
- [ ] Student enters a semester before their start semester → warning.
- [ ] More than ~45 registered credits in one semester → warning only.
- [ ] Changing the grading scale → not needed in the Hungarian-only thesis version, because grades are stored as they were entered.
- [ ] Deleting the account → all data removed (cascade), confirmed.
- [ ] Unicode and emoji in names (utf8mb4).
- [ ] Phone, tablet and desktop layouts (F-27, F-28).

---

## 13. Privacy, security, accessibility, portability (thesis readiness)

**Privacy** [Rec, see HEART.md §9]
- Collect only the fields above. No Neptun code, Neptun password, health data or contact data beyond the login email.
- Data export (CSV of courses and targets) and full account deletion.
- A short privacy note on the sign-up page explaining what is stored and why.
- A privacy risk assessment (DPIA) before any public release: [Unconfirmed], needs legal advice.

**Security**
- Password hashing with `password_hash()`.
- Prepared statements throughout.
- CSRF tokens on every form (S-10).
- No database error details shown to visitors (S-14; `bootstrap.php` 15).
- Session cookies: HttpOnly (already set at `bootstrap.php` 2), plus Secure and SameSite.
- Session timeout (PL-01).
- No developer login bypass in any shipped file (S-13; confirm).

**Accessibility (target WCAG 2.2 AA)**
- Every input has a visible label; errors are announced next to the field.
- Status is never shown by colour alone: the chip has text.
- Full keyboard use; visible focus outline.
- Sufficient contrast; respect reduced-motion settings.

**Portability (Windows and Mac)**
- `config.example.php` committed; `config.php` stays out of Git.
- Repeatable `schema.sql` plus synthetic seed data.
- Setup steps for XAMPP (Windows) and MAMP or Homebrew (Mac) in the README.
- Port set in configuration (the connection string at `bootstrap.php` 9 has no port, while the setup uses port 3307).

---

## 14. Testing (thesis evidence)

**Calculation unit tests** (expected values computed in this research; record the actual results in TESTING.md):

| ID | Input | Expected |
|---|---|---|
| C-01 | (5,4), (4,5), (6,3), (3,1) in one semester | Semester average 3.87 (exact 58/15); KI 1.93; KKI 1.61 |
| C-02 | Total 180, earned 84 | Completion 46.7%; remaining 96 |
| C-03 | Earned 84 + registered 30 | "If all passed": 63.3%; 66 remaining |
| C-04 | 320 points / 80 credits; target 4.20 over 30 | Required 4.733 → "Needs higher grades" |
| C-05 | Same; target 4.51 over 30 | 5.87 → "Not reachable this semester" |
| C-06 | Same; target 4.51 over 96 | 4.935 → reachable only with nearly all 5s |
| C-07 | 6-credit course among 110 graded credits | 0.055 per grade step |
| C-08 | Summary: 78 graded at 4.00 + 6 pass/fail; next 30 cr all 5 | 4.278 (correct entry) vs 4.263 (pass/fail entered as graded) |
| C-09 | Retake: failed then 4 | Credits once; average uses the profile setting (one test per option) |
| C-10 | Pass/fail completed | Earned ✅, average ❌ |
| C-11 | Total credits blank | Graduation features say "can't calculate" |

**Functional tests:** onboarding (all 3 paths), add/edit/delete course, status changes, quick-start reconciliation, targets (all states), Back button after saving, deleting a semester, account deletion, and phone layout.

**Usability check:** 5–8 students complete onboarding and one task each (e.g., "set a target for this semester"), using synthetic data. Note where they get stuck. This is also evidence that GRADEIQ solves a real problem.

---

## 15. Thesis-ready checklist (acceptance criteria)

- [ ] All C-01…C-11 pass and are recorded with dates in TESTING.md.
- [ ] Every number on the dashboard has an "explain" view.
- [ ] No in-progress or planned course affects a "Final" number.
- [ ] Every [Unconfirmed] rule is visible to the user as such.
- [ ] Onboarding works for a first-year student and for a third-year student (both quick start and full history).
- [ ] Targets always have a period and show a state.
- [ ] Critical and High issues in TEST_FAILURES.md are resolved or documented.
- [ ] Works on phone, tablet and desktop; keyboard-only path tested.
- [ ] Setup from scratch works on Windows and on Mac using the README.
- [ ] Docs up to date: README, DATA_AND_GPA_RULES, TESTING, DECISIONS, PROJECT_STATUS.

---

## 16. Out of scope for the thesis

Neptun file import; any Neptun connection; multiple programmes per user; credit categories (optional stretch); assessment-level course scores (stretch); notifications; comparisons with other students or rankings; non-academic ratings; US scale (pending decision).

---

## 17. Open questions for the owner

1. Keep, hide or remove the US 4.0 system for the thesis?
2. Which institution's TVSZ will you verify first, to fill the [Unconfirmed] settings for yourself?
3. Should `grade_history` become the change log (enables undo), or be removed?
4. Include credit categories as a stretch goal, or leave them out?
5. Is the 0–30 credit limit acceptable? Does your thesis course have a large credit value?
6. Does your Neptun (new interface) still show *Tanulmányi átlagok* with the same fields? Headers only; no personal data needed.

---

## 18. Suggested build order

1. **Schema:** statuses, grade types, programmes, terms, utf8mb4, full cascades.
2. **Calculations** with tests C-01…C-11 (no UI changes yet).
3. **Course entry** with validation, statuses and retakes.
4. **Dashboard:** Final versus In progress; explain views.
5. **Onboarding**, including the quick-start summary and reconciliation.
6. **Targets** with the four-part structure and states.
7. **What-if projection.**
8. **Rule-profile settings screen.**
9. **Responsive layout, accessibility and security fixes**; data export and deletion.
10. **Docs** and Windows/Mac setup test.

---

## Sources

- [SDA Neptun student web guide HWEB v6.4, 20 Oct 2022 (hosted by ELTE)](https://neptun.elte.hu/oktig/Neptun/SDA/HWEB.pdf): §4.5 *Tanulmányi átlagok* pp. 68–69; §4.6 *Leckekönyv* pp. 71–72; §4.7 *Mintatanterv* pp. 73–74 (columns include "Felv. szám", the attempt count, and "Ajánlott félév", the recommended semester); §4.17 *Végbizonyítvány adatok*. Old interface.
- [Nftv. (Act CCIV of 2011)](https://njt.jog.gov.hu/jogszabaly/2011-204-00-00): §15 credit ranges; §49(2a) extra credits; §108 pt 24 credit definition.
- [University of North Alabama — GPA calculator](https://una.edu/registrar/gpa-calculator): example of the starting-balance pattern ("Enter your earned GPA Credit Hours and GPA (excluding the current semester)"). It notes that retaken courses that are recomputed are not handled, and that it is "unofficial and is intended for planning purposes only".
- GRADEIQ research: HEART.md, GRADERULE.md, COMPARABLE_GPA_TOOLS.md, authentication.md.
- GRADEIQ code: `itzjustdom/gradeiq` commit `fb29253` (`bootstrap.php`, `dash.php`, `gradeiq_schema.sql`); TEST_FAILURES.md and PLANS.md issue IDs.
