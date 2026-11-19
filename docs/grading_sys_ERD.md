# GRADEIQ Grade Engine: Entity–Relationship Diagram

- **Date:** 15 November 2026
- **Scope:** the grading core only (the Grade Engine): semesters, courses, credits, grades, totals and goals. Accounts, settings, login and pages are left out.
- **Status:** a **recommended logical design** for GRADEIQ 1.0 (plan step 2). Nothing here is built yet, and no database was opened or changed to write it.
- **Built from:** the owner's decisions in `PLAN_1.0.md` §3 (D-01, D-02, D-03, D-08, D-12, D-13), the research in `GRADERULE.md` and `HUNGARIAN_GRADING_AND_CREDITS.md`, and the current schema file `gradeiq_schema.sql` (8 Nov 2026).

**Labels used below**

| Label | Meaning |
|---|---|
| **National** | The weighted-average definition in Vhr. 57. § (3), as quoted by several institutions' TVSZ. `GRADERULE.md` §9 notes it was read through those quotations, not in the decree itself: check it on NJT before citing it in the thesis |
| **Owner decision** | Decided in `PLAN_1.0.md` §3 |
| **GRADEIQ design** | An app choice, not an official rule |
| **UNCONFIRMED** | Not established; must not be presented as a rule (see §8) |

---

## 1. The diagram

```mermaid
erDiagram
    STUDENT ||--o{ SEMESTER : "owns"
    SEMESTER |o--o| STUDENT : "is the current semester of"
    SEMESTER ||--o{ COURSE : "contains (course-by-course semester)"
    SEMESTER ||--o| SEMESTER_TOTALS : "is summarised by (totals-only semester)"
    SEMESTER ||--o| GRADE_GOAL : "has"
    COURSE |o--o{ COURSE : "is retaken by (retake_of)"

    STUDENT {
        int id PK "existing users.id; account details not shown"
        int current_semester_id FK "NULL until the student picks one (D-13)"
    }

    SEMESTER {
        int id PK
        int student_id FK "NOT NULL: who owns it"
        int academic_year_start UK "e.g. 2025 for 2025/26; NULL only on old rows (D-13)"
        tinyint half UK "1 = autumn, 2 = spring; NULL only on old rows (D-13)"
        varchar name "optional label, NULL allowed (D-13)"
        timestamp created_at "NOT NULL; never used for ordering"
    }

    COURSE {
        int id PK
        int semester_id FK "NOT NULL"
        varchar name "NOT NULL, not blank"
        int credits "NOT NULL, whole number 0-99 (D-08)"
        tinyint grade "NULL = in progress; 1-5 when known"
        varchar failure_resolution "NULL, or passed_later / wont_retake; only when grade = 1 (D-12)"
        int retake_of FK "NULL, or the failed course this one retakes (D-12, 19 Nov); ON DELETE SET NULL"
    }

    SEMESTER_TOTALS {
        int semester_id PK, FK "one row per totals-only semester (D-01)"
        int credits_earned "NOT NULL, 0 or more"
        decimal weighted_avg "1.00-5.00 from Neptun; NULL if no graded credits"
        int pass_fail_credits "NOT NULL, default 0, at most credits_earned"
        int credits_failed "optional, NULL = not entered (D-01)"
        int credits_still_to_pass "NULL, or 0 to credits_failed (D-12)"
    }

    GRADE_GOAL {
        int semester_id PK, FK "one goal per semester"
        decimal target "NOT NULL, 1.00-5.00, compared with the overall average"
        timestamp updated_at "NOT NULL"
    }
```

**Uniqueness rules**
- `SEMESTER (student_id, academic_year_start, half)` is unique: no student has two "2025/26/1" semesters (D-13). Old rows with an empty year don't clash.
- `SEMESTER_TOTALS.semester_id` and `GRADE_GOAL.semester_id` are primary keys, so each semester has at most one of each.
- `STUDENT.current_semester_id` must point to one of **that student's own** semesters (checked by the app).

**Rules a diagram can't show (the app enforces them)**
- A semester has **either** a `SEMESTER_TOTALS` row **or** `COURSE` rows, never both (D-01). With neither, it's an empty semester that offers both choices.
- No semester comes after the current one in 1.0 (D-13).
- `failure_resolution` stays empty unless `grade = 1`.

---

## 2. The entities in plain language

| Entity | What it is | Why it's needed |
|---|---|---|
| **STUDENT** | The owner of the records: only the ID, plus which semester is current. Name, email and password live in the existing `users` table and aren't part of grading | Every record must belong to exactly one student (F-10 showed what happens otherwise). "Current semester" decides which courses count as in progress (D-13) |
| **SEMESTER** | One half-year of study, identified as academic year + half, e.g. "2025/26/1 (autumn)" | Courses and totals belong to a semester; semester averages and "failed this semester" are per semester; order comes from year + half, never from when it was typed in |
| **COURSE** | One subject the student took in one semester, with its credits and, once known, its grade | The basic record of the Grade Engine. Its grade decides whether it is in progress, completed or failed |
| **SEMESTER_TOTALS** | A finished semester entered as four numbers copied from Neptun instead of course by course | Lets a third-year student start without typing every past course (D-01). Kept in its own table so course-by-course semesters don't carry five empty columns |
| **GRADE_GOAL** | The overall average the student aims for, saved for a semester | The goal must survive logging out (fixes F-11) and drives "what's needed" |

**What is deliberately not in the diagram**

| Left out | Why |
|---|---|
| A grade-scale table | 1.0 uses only the national five-level scale (jeles 5 … elégtelen 1), which never changes, so a check "1 to 5" is enough. The US scale is hidden, not modelled (D-04) |
| An attempts / retake table | 1.0 doesn't link attempts (PLAN §2). A retake is a new course in a later semester, and the student marks the old failure (D-12). Which attempt counts differs between institutions (UNCONFIRMED, §8) |
| Assessments inside a course | Not in 1.0 (PLAN §4) |
| Grade types (pass/fail, signature-only) on courses | Not in 1.0 (PLAN §4); pass/fail credits only enter through totals |
| Grade history (`grade_history`) | Exists in the database but belongs to undo and audit (F-12, PL-04), not to 1.0 grading |

---

## 3. Relationships and cardinality

| Relationship | Cardinality | Meaning |
|---|---|---|
| STUDENT → SEMESTER | **one-to-many** (a student has 0 or more semesters; each semester has exactly 1 student) | Ownership |
| SEMESTER → STUDENT ("current") | **one-to-one, optional on both sides** (a student has 0 or 1 current semester; a semester is current for 0 or 1 student) | D-13: the student picks it |
| SEMESTER → COURSE | **one-to-many** (0 or more courses; each course in exactly 1 semester) | Course-by-course semesters |
| SEMESTER → SEMESTER_TOTALS | **one-to-one, optional** (0 or 1 totals row per semester) | Totals-only semesters |
| SEMESTER → GRADE_GOAL | **one-to-one, optional** (0 or 1 goal per semester) | One saved goal for the current semester (PLAN §4) |

Deleting a semester deletes its courses, totals and goal (cascade), so nothing is left behind (the lesson of F-08).

---

## 4. How a course moves through its life

```mermaid
stateDiagram-v2
    [*] --> InProgress : course added, grade empty
    InProgress --> Completed : grade 2-5 entered
    InProgress --> Failed : grade 1 entered
    Completed --> Failed : grade corrected to 1
    Failed --> Completed : grade corrected to 2-5
    Failed --> Failed_Handled : student marks "Passed later" or "Won't retake"
```

| State | Stored as | Effect on the records | Basis |
|---|---|---|---|
| **In progress** | `grade` is empty | Counts as "in progress" only in the current semester; never changes a Final number. In an earlier semester it shows "Still waiting for a grade?" | Owner decisions (PLAN §2, D-13) |
| **Completed** | `grade` 2–5 | Credits are earned; the course counts in the semester and overall averages | National; owner decision D-02 |
| **Failed** | `grade` = 1 | No credits earned; **left out of every average**; counted in "Failed this semester" and in "Still to pass" | National (fails excluded from the weighted average); D-02, D-03, D-12 |
| **Failed, handled** | `grade` = 1 and `failure_resolution` set | Still in "Failed this semester" (history never changes); removed from "Still to pass" | Owner decision D-12 |

**The status itself is never stored.** It is read from `grade`, so the two can never disagree.

**Changing a grade replaces the old one** ("latest result counts"). This is GRADEIQ's 1.0 behaviour and the default found at the institutions checked, labelled "check your TVSZ" (V2, `HUNGARIAN_GRADING_AND_CREDITS.md` §5). It is not a confirmed rule for every institution.

---

## 5. Stored versus calculated

**Stored** (typed in by the student): semesters with year and half, the current semester, each course's name, credits and grade, the failure resolution, the four totals numbers with "still to pass", and the goal.

**Calculated every time, never stored:**

| Value | How (from the owner's decisions and the national definition) |
|---|---|
| Course status | From `grade` (§4) |
| Semester weighted average | Σ(credits × grade) ÷ Σ credits, over **completed** courses of that semester (National, D-03). For a totals semester it is the stored Neptun value |
| Points of a totals semester | weighted_avg × (credits_earned − pass_fail_credits) (PLAN §5) |
| Overall average | P ÷ D: all completed-course points plus all totals points, divided by all graded credits. **Never an average of semester averages** (PLAN §5) |
| Credits earned | Credits of completed courses + credits_earned of totals semesters |
| Failed this semester | Credits of that semester's failed courses, or its credits_failed |
| Still to pass | Credits of failed courses without a resolution + every credits_still_to_pass (D-12) |
| Possible range and "what's needed" | PLAN §5 formulas, using the current semester's in-progress credits |

Averages are calculated **unrounded** and rounded only on screen (2 decimals, labelled "check your TVSZ"). The decree states no rounding rule (`GRADERULE.md` §3.2).

Storing these would let them go out of date the moment a grade changes, which is why none of them is a column.

---

## 6. Worked example (fictional)

Student "Anna" (fictional), goal 4.20 for her current semester.

| Semester | Type | Records |
|---|---|---|
| 2024/25/1 (autumn) | Totals | credits_earned 25, weighted_avg 4.00, pass_fail_credits 0, credits_failed 5, credits_still_to_pass 5 |
| 2025/26/1 (autumn), **current** | Courses | Linear Algebra, 6 cr, grade 5 · Discrete Maths, 4 cr, grade 1 · Programming, 5 cr, grade empty |

| Value | Result |
|---|---|
| Points | totals 4.00 × 25 = 100, plus Linear Algebra 5 × 6 = 30 → P = 130 |
| Graded credits | 25 + 6 → D = 31 (Discrete Maths is failed, so left out) |
| Overall average | 130 ÷ 31 = **4.19** |
| Credits earned | 31 |
| Failed this semester (2025/26/1) | 4 credits |
| Still to pass | 5 (old totals) + 4 (Discrete Maths) = **9** |
| In progress | Programming, 5 credits |
| Possible range | highest (130 + 25) ÷ 36 = **4.31**; lowest if passed (130 + 10) ÷ 36 = **3.89** |
| Goal 4.20 | needs about 4.24 on 5 credits → in whole grades, **a 5 in Programming** (a 4 would give 4.17) |

---

## 7. Current schema compared with this design

From `gradeiq_schema.sql` (8 Nov 2026). The live `gradeiq_test` may differ slightly; check it before step 2.

| Area | Current structure | Proposed change | Decision |
|---|---|---|---|
| `semesters` | `name` required; no year or half; ordered by `created_at` | Add `academic_year_start` and `half` (unique per student); `name` optional | D-13 ✅ |
| Current semester | Not stored (first semester by creation date) | `users.current_semester_id` | D-13 ✅ |
| `subjects.grade_*` | `grade_pct` float default 0, `grade_points` float default 0, `letter_grade`: a blank grade becomes 1, decimals accepted | One `grade` column, whole number 1–5, empty = in progress | D-02 ✅, GE-04 |
| `subjects.credits` | int, **default 3, can be empty**, no limits | Required, whole number 0–99 | D-08 ✅ |
| Failure handling | Nothing | `failure_resolution` | D-12 ✅ |
| `subjects.user_id` | Stored in every subject, as well as through the semester | Owner comes from the semester. Keeping the extra column for ownership checks is fine if it always matches | **Open:** keep or drop |
| `subjects.course_type` | varchar, default "regular"; purpose not documented | Not needed by this design | **Open:** check where the code uses it before removing |
| Totals | Nothing | `semester_totals` table (the plan says "columns on semesters"; a 1:1 table holds the same data without empty columns) | D-01 ✅; table vs columns: **choose at step 2** |
| `target_gpa` | Exists (`user_id`, `semester_id`, `target`), but the app keeps the goal in the session (F-11). Its foreign keys have **no cascade**, so they would block deleting a semester that has a goal | Becomes `GRADE_GOAL`: one per semester, deleted with its semester | PLAN step 6 |
| US scale data | `users.grading_system` (schema default `us_4`), `grade_pct`, `letter_grade` | Left in place but unused in 1.0, so hidden US accounts keep their data | D-04 ✅ |
| Checks | No limits on any grading column | Limits from §1 (grade 1–5, credits 0–99, goal 1.00–5.00, totals) | GE-04, GE-05 |
| `grade_history` | Exists | Unchanged; outside the 1.0 Grade Engine | F-12, PL-04 |

---

## 8. UNCONFIRMED and open points

| # | Point | Why it matters to the design | Evidence needed |
|---|---|---|---|
| U1 | **Which grade counts after a retake or improvement** | Decides whether 1.0 can keep "latest edit replaces" or needs an attempts table | The owner's TVSZ section on retakes; 5 of 5 institutions that state it use "latest counts", others weren't checked |
| U2 | **Pass/fail and three-level results (5/3/1)** | Whether they get their own grade type on courses; whether 5/3/1 is a national or institutional mapping | Vhr. 56. § (7) read directly on NJT; the owner's TVSZ |
| U3 | **Rounding of averages** | Only affects display, because nothing rounded is stored | The owner's TVSZ (the decree states none) |
| U4 | **Neptun's semester average is the weighted average without failures** | `SEMESTER_TOTALS.weighted_avg` depends on the student copying the right number | A look at Neptun → Tanulmányi átlagok (PLAN §9) |
| U5 | **Precision of totals** | Neptun shows averages rounded to 2 decimals, so points rebuilt from them can be slightly off | Accept a small difference, or store points instead of the average |
| U6 | **Recognised or transferred credits** | Not modelled; institutions treat them differently (V8) | Out of 1.0 scope |
| U7 | **Vhr. 57. § wording** | The national basis for leaving failures out | Read on NJT directly (`GRADERULE.md` §9) |

None of these blocks the 1.0 design: each is either handled by an owner decision with a "check your TVSZ" label, or out of 1.0 scope.

---

## Sources

- `PLAN_1.0.md` §2–§5: owner decisions D-01, D-02, D-03, D-04, D-08, D-12, D-13 and the calculation formulas
- `GRADERULE.md` §3.1–3.2, §8, §9: national scales and averages, schema recommendations, what is unverified
- `HUNGARIAN_GRADING_AND_CREDITS.md` §2–§5: credit and grade rules, institution differences (V1, V2, V8, V9)
- `gradeiq_schema.sql` (generated 8 Nov 2026): current structure
