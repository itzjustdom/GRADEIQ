# HEART — GRADEIQ academic standing, credit tracking and Neptun integration

- **Research date:** 9 November 2026
- **Prepared by:** GRADEIQ — Research chat. Research only: no features were built, no project files were changed, no database was opened, and no student account was accessed.
- **Scope:** students at Hungarian higher-education institutions that use Neptun.
- **Status:** findings and recommendations. Nothing here is an accepted project decision until the owner confirms it.

**Labels used throughout**

| Label | Meaning |
|---|---|
| **[Source]** | Stated by the linked source, which was opened during this research unless marked otherwise |
| **[Secondary]** | The original was unreachable; the claim comes from a page summarising it |
| **[Code]** | Seen directly in the GRADEIQ repository at commit `fb29253` (8 November 2026) |
| **[Inference]** | My reasoning from the evidence, not stated by a source |
| **[Recommendation]** | A suggestion for GRADEIQ, not a decision |
| **[Unresolved]** | Could not be verified; needs the evidence listed in §13 |

---

## 1. Executive summary

**The problem.** A student's standing is spread across Neptun screens, course syllabi and the institution's Study and Examination Regulations (*Tanulmányi és Vizsgaszabályzat*, TVSZ). Neptun shows what has happened. It does not show where a student is heading, what each course can still change, or how far they are from a goal they chose. GRADEIQ's job is to make that picture clear while never presenting an estimate as an official result.

**Key findings**

1. **The national rules are clear on credits but leave averages, retakes and classifications to each institution.** One credit is about 30 hours of student work, and its value does not depend on the grade [Source: Nftv. §108 pt 24]. Bachelor's programmes require 180–240 credits, master's 60–120 and undivided programmes 300–360 [Source: Nftv. §15]. Grade averages beyond the national definitions, retake rules and diploma classification are set in each TVSZ (§5).
2. **Degree progress cannot be calculated reliably from credits alone.** Curricula have compulsory, compulsory-elective and free-elective credit categories, prerequisites, and requirements that carry no credit, such as physical education at Debrecen [Source: Nftv. §49(2); Debrecen TVSZ summary 2023]. A credits-only figure is useful, but it must be labelled as credits only.
3. **There is no verified official Neptun API for third-party student apps.** Integrations exist, but they are run by universities for their own services. For example, PTE copies Neptun courses into Moodle once a day [Source: PTE IT]. The only student-side route documented officially is an **Excel export** of lists, in the 2022 student-web guide [Source: SDA HWEB 6.4 §1.1.3]. For the 2025 interface there is only third-party evidence (§8).
4. **Real-time syncing is not achievable with any verified method.** The realistic thesis route is: the student exports from Neptun, uploads the file to GRADEIQ, reviews a preview, and confirms. Manual entry remains the fallback.
5. **"Credits only" is not compatible with monitoring academic standing.** Averages need grades. The recommendation is to treat grades as a separate, clearly consented field group, and to offer a credits-only mode for students who want it (§9).
6. **A single goal percentage is mathematically unsound for averages.** "70% of my goal" changes depending on the baseline chosen (0, 1 or 2), and it hides whether the goal can still be reached. The 40% and 70% figures match UK honours pass and first-class bands [Source: Sheffield Hallam Reg. 10], which Hungarian institutions do not use. Recommendation: typed goals, each with its own unit (§6).
7. **The evidence favours helping students set and track their own goals over automated "risk" labels.** A randomised trial found that personal goal-setting raised GPA [Source: WWC review of Morisano et al. 2010]. A large randomised trial of technology-enhanced advising with early alerts found no significant gains [Source: WWC review of MDRC 2020].
8. **Today's GRADEIQ calculates differently from the Hungarian definitions** [Code]. Failed courses are included in its average. There is no in-progress status, so an ungraded course counts as a fail. There is no cumulative average. The target lives only in the session, and "remaining credits" is fixed at 15 (§10).

**Top recommendations**

- [Recommendation] Rebuild the core around **course attempts with a status** (planned → registered → completed or failed → dropped/recognised) and **institution rule profiles** before adding goals or syncing.
- [Recommendation] Keep four layers visibly separate everywhere: **Final**, **In progress**, **Projection** and **Plan**.
- [Recommendation] Use **typed goals**: average target, credit pace, course target, requirement watch and, only with verified programme rules, a classification target.
- [Recommendation] Use the **Neptun Excel import with preview and duplicate detection** for the thesis. Never collect Neptun passwords. Approach an institution or Campus Codeworks only as a later, separate project.

---

## 2. GRADEIQ's purpose and student needs

### 2.1 The problem in one paragraph

[Recommendation] *GRADEIQ helps a student at a Hungarian university understand their academic standing: what they have officially achieved, what is still in progress, what is required of them, and what results would move them toward a target they choose. It does this from their own course records, applying their institution's published rules, and it always shows which numbers are final and which are estimates.*

### 2.2 Different students, same product

| Student intention | What they mainly ask | What GRADEIQ should emphasise |
|---|---|---|
| **Improve or recover** after a hard semester | "How much can next semester lift my average?" | Remaining credits, impact per course, retake rules and limits |
| **Reach a top result**, such as a *jeles* or *kiváló* diploma | "Is 4.51 still reachable, and what do I need?" | Required average on remaining credits; programme-specific classification rules |
| **Maintain excellent results** | "Which course could pull me down?" | Courses with large credit weight; the gap to the next band boundary |
| **Check a required threshold**, such as keeping a state-funded place or a scholarship | "Am I above the minimum?" | The requirement, its official source, and current distance from it |
| **Balance study with work, family or health** | "Can I manage this semester's load?" | Registered credits converted to expected hours; deadlines; an optional capacity plan |
| **Just understand where they stand** | "What's my average, and how many credits do I have?" | A clear summary with no goal pressure |

[Inference] Every group needs the same accurate foundation: final grades, credits, correct averages and clear status. They differ only in which **optional** layer they switch on. Goals must therefore be optional, and "success" must be defined by the student or by a cited institutional rule, never by GRADEIQ.

### 2.3 Needs grouped

- **Common to everyone:** correct course records; final versus in-progress status; semester and cumulative averages under the institution's definitions; credits earned and registered; an honest explanation of each number.
- **Goal-specific:** target averages, required-grade projections, course targets, capacity plans.
- **Institution-dependent:** which averages exist and how they are rounded; retake and grade-improvement rules; funded-place and scholarship thresholds; diploma classification; curriculum categories and prerequisites.

---

## 3. What students should monitor

Key Hungarian terms used below (definitions from GRADERULE.md and the sources cited there):
- **STA** (*súlyozott tanulmányi átlag*): weighted study average. Σ(credit × grade) for completed courses ÷ credits of completed courses.
- **KI** (*kreditindex*): credit index. The same sum ÷ 30.
- **KKI** (*korrigált kreditindex*): corrected credit index. KI × completed credits ÷ registered credits.
- **ÖKKI** (*összesített korrigált kreditindex*): cumulative corrected credit index.

| Measure | What it tells the student | What it cannot tell them | Update | Class |
|---|---|---|---|---|
| **Credits earned** (completed courses) | How much of the degree is officially done | Whether the right *kinds* of credits are done | Each grade entry or import | Essential |
| **Credits registered this semester** (in progress) | Current load; at roughly 30 hours per credit, the expected workload [Source: Nftv. §108 pt 24] | Whether they will be earned | At registration and when dropping | Essential |
| **Required credits for the degree** | The total to reach | Category rules and prerequisites | Once per programme | Essential, from student or curriculum |
| **Final course grade** (five-level, or three-level pass/fail) | The official result per course | Effort, or how close the result was to the next grade | When published | Essential |
| **Semester STA** | Quality of completed work that semester | Credits failed or dropped (STA leaves them out) | End of semester | Essential (Vhr. standard) |
| **Cumulative STA** | Overall quality so far | Same limits; also not the diploma average, which may use other components | Each final grade | Essential |
| **KI / KKI / ÖKKI** | Combined quantity and quality, used for rankings and transfers between funding types | Meaningless without the 30-credit convention; institutions vary | End of semester | Institution-dependent |
| **Pass/fail results** | Credit earned without a numeric grade | Whether the result counts in averages, which varies by institution | When published | Essential (status), institution-dependent (counting) |
| **Failed attempts and retake count** | How many attempts remain before limits apply. Debrecen ends a state-funded place after four failed registrations of a subject [Source: Debrecen TVSZ summary §3(8)] | Future outcomes | Each attempt | Essential (count), institution-dependent (limits) |
| **Dropped or withdrawn courses** | Why registered and completed credits differ | Reasons | When dropped | Essential (status) |
| **Recognised (transferred) credits** | Credits counted from earlier study. At SZTE they count toward credit thresholds but not the study average [Source: SZTE TVSZ 6.9.c, via GRADERULE.md] | Grade treatment elsewhere | When recognised | Institution-dependent |
| **Assessment scores within a course** (student-entered) | Progress toward a course grade, when bands are known | The final grade, until the syllabus bands and weights are confirmed | After each assessment | Optional |
| **Deadlines and exam dates** (student-entered) | What is coming up | Difficulty | When known | Optional |
| **Attendance** (student-entered) | A strong correlate of grades [Secondary: Credé et al. 2010] | Learning quality; GRADEIQ cannot verify it | Weekly, if used | Optional |
| **Planned study hours** (student-entered) | Whether a plan fits the expected workload | Effort or ability | Weekly, if used | Optional |
| **Funded-place or scholarship thresholds** | Distance from an official requirement. Debrecen: an average of 18 credits per year (bachelor's) or 15 (master's) over the last two active semesters; 2.5 study average in informatics [Source: Debrecen TVSZ summary §3(11/A)] | Rules elsewhere | Each semester | Institution-dependent |
| **Diploma result and classification** | Distance from a classification band | Anything before the thesis and final exam are graded | Near graduation | Institution- and programme-dependent |

**Data GRADEIQ should not collect** [Recommendation]:
- **Health, disability or family details.** Health data is a special category under GDPR Article 9 [Source: GDPR Art. 9]. Capacity can be expressed as "hours available per week" without saying why.
- **Raw learning-platform activity logs, location or device data.** Jisc warns that analytics "can never give a complete picture" and that monitoring can cause disengagement [Source: Jisc Code of Practice 2015]. NAIH lists combining data from different sources as processing that needs an impact assessment [Source: NAIH DPIA list item 24].
- **Neptun financial, contact or application data** (§9).

---

## 4. Past semesters, current courses and future planning

### 4.1 Four layers

| Layer | Contains | Source of truth | Label in the interface |
|---|---|---|---|
| **Final** (historical) | Completed courses with final grades or pass/fail; recognised credits | Neptun records (imported or student-confirmed) | "Final" |
| **In progress** (current) | Registered courses this semester, plus assessment scores entered so far | Registration in Neptun; scores entered by the student | "In progress — not final" |
| **Projection** | "If I get these grades, my average becomes X" | Calculated from Final + student assumptions | "Projection — an estimate" |
| **Plan** | Courses intended for future semesters; remaining degree requirements | Student, or a verified curriculum | "Plan" |

### 4.2 Rules that keep them apart [Recommendation]

1. **Official figures use only Final data.** "Your cumulative STA is 4.00" never includes in-progress or planned courses.
2. **Projections are always conditional.** Every projected number states its assumption, for example "if you get 5 in Analysis and 4 in Physics".
3. **A course moves between layers only through a status change** (registered → completed), never through editing a grade field. The current schema lacks this status (§10).
4. **A cross-check is shown where available:** "Neptun shows STA 4.00; GRADEIQ calculates 4.00." A mismatch points to a rule-profile error or a data-entry error (also recommended in GRADERULE.md §8).
5. **The plan never changes earned-credit totals.** It feeds only "credits still needed" and projections.

---

## 5. Degree credits and graduation progress

### 5.1 What national law establishes

- **Credit:** the unit of student work, on average 30 study hours, and its value does not depend on the grade [Source: Nftv. §108 pt 24].
- **Programme size:** bachelor's 180–240 credits over 6–8 semesters; master's 60–120 over 2–4; undivided 300–360 over 10–12 [Source: Nftv. §15(3)–(5)].
- **Curriculum (*tanterv*):** the degree plan built to the programme's national training and outcome requirements (*képzési és kimeneti követelmények*, KKK). It lists subjects, hours, exams and assessment rules [Source: Nftv. §108 pt 42; KKK published by the minister, §16/A].
- **Free electives:** students must be able to choose subjects worth at least 5% of the degree's credits [Source: Nftv. §49(2)].
- **Residency:** at least one third of the credits must be earned at the institution that awards the qualification [Source: Nftv. §49(7)].

### 5.2 What institutions add (examples, not universal)

- **Prerequisites:** the curriculum specifies which subjects must come first [Source: Debrecen TVSZ summary §8(7)].
- **Non-credit requirements:** physical education is a condition for the final certificate at Debrecen [Source: same, §13(2)].
- **Credit categories:** Corvinus bases the diploma result on "compulsory and compulsorily elective" subjects in the required curriculum credits [Source: Corvinus TVSZ 2022, Annex 1 §3].
- **Retakes:** a failed subject keeps its credits unearned until passed. Each retake counts against registration limits [Source: Debrecen TVSZ summary §3(8)].

### 5.3 Can progress come from credits alone?

**No, not reliably** [Inference]. 180 earned credits do not guarantee graduation if, for example, compulsory subjects or physical education are missing, or too many credits are free electives. Credits alone can still show **quantity** of progress, which is useful if labelled honestly.

### 5.4 Definitions and formulas [Recommendation]

Each course **attempt** has a status and a credit value. A subject with several attempts contributes its credits **once**, when passed.

```
earned_credits      = Σ credits of distinct subjects with a passing final result
                      (+ recognised credits, if the profile counts them)
registered_credits  = Σ credits of courses registered this semester and not dropped
remaining_credits   = required_credits − earned_credits
credit_completion   = earned_credits ÷ required_credits        (shown as %, the only goal-free percentage)
potential_completion = (earned_credits + registered_credits) ÷ required_credits   (labelled "if all current courses are passed")
```

**Example:** required 180; earned 84; registered 30. Credit completion = 46.7%. Remaining = 96. If all current courses are passed, completion would be 63.3% and 66 credits would remain. (Computed with Python.)

**Category-aware progress** needs a curriculum profile listing each category's minimum: compulsory, compulsory-elective, free-elective, non-credit requirements. Then:

```
category_progress[c] = earned credits in category c ÷ minimum for category c
degree_requirements_met = all categories met AND all non-credit requirements met
```

[Unresolved] This needs the student's official curriculum (*mintatanterv*) and its programme regulations. GRADEIQ should ask for those inputs, or a verified profile, before showing "requirements met".

---

## 6. Goals, percentages and scales

### 6.1 What could "40%" or "70%" mean?

| Possible meaning | Is a percentage natural? | Problem |
|---|---|---|
| Degree completion (credits earned ÷ required) | **Yes:** a true fraction of a fixed total | None, if it is labelled "credits only" |
| A course assessment score | **Yes**, where the syllabus uses percentages; bands vary by course, for example 87% = *jeles* on one BME subject sheet [Source: BME GTK, via GRADERULE.md] | Bands are course-specific |
| UK-style degree bands: 40% pass, 70% first class [Source: Sheffield Hallam Reg. 10.4] | Only in systems that grade in percentages | Hungarian institutions grade on 1–5. Copying UK bands would invent rules. |
| "Progress toward my goal" for an average | **No** | Depends on an arbitrary baseline (below) |
| Effort or study-time adherence | Possible ("hours done ÷ hours planned") | Measures the plan, not learning; it must not look like a grade |

**Why a goal percentage for averages is unsound** [Inference]. A student at 4.00 aiming for 4.50 could be "89% of the goal" (4.00 ÷ 4.50, baseline 0), "86%" (baseline 1) or "80%" (baseline 2, the lowest pass). These are three different numbers for the same situation. None says whether 4.50 is still **reachable**, which is what the student needs to know. The fix is to report **distance** in the measure's own unit (0.50 grade points), plus the **required average** on remaining credits and whether it is achievable (§7).

### 6.2 Recommended goal model: typed goals with units [Recommendation]

| Goal type | Example | Unit | Shown as |
|---|---|---|---|
| **Average target** | Cumulative STA ≥ 4.20 by the end of this semester | Grade points (1–5) | Distance 0.20; required average on current courses 4.73; "reachable" |
| **Credit pace** | Earn ≥ 30 credits this semester | Credits | 18 / 30 registered credits passed so far |
| **Course target** | At least *jó* (4) in Analysis | Grade, or course % if the syllabus uses % | Score needed on remaining assessments |
| **Requirement watch** | Keep a state-funded place (institution rule) | That rule's own unit, with a source link | "Above / at risk / below" the official minimum |
| **Classification target** | *Jeles* diploma (4.51–4.80 at Corvinus) | Diploma result | **Only with a verified programme profile** |
| **Capacity plan** (not a goal score) | 20 study hours per week | Hours | Planned versus expected hours (credits × 30 ÷ weeks) |

**Naming rules:**
- Always show the unit: "4.20 (STA)", "96 credits", "46.7% of required credits", "20 h/week".
- Use **"requirement"** only for cited institutional rules. Use **"goal"** or **"target"** only for student choices.
- Never call an estimate a "grade" or an "average" without the word "projected".

### 6.3 Scales [Recommendation]

- Averages: always 1–5 for Hungarian profiles, with the rounding taken from the profile (SZTE uses 2 decimals for one average and 4 for another [Source: SZTE, via GRADERULE.md]).
- Credits: whole numbers.
- Completion: percentage of required credits only.
- Risk: words, not numbers ("on track", "needs top grades", "not reachable this semester"), each with its reason.
- **Do not build a composite "GRADEIQ score."** No evidence-based definition exists, and combining averages, credits and hours would make unrelated quantities look comparable.

---

## 7. Course impact, risk, workload and helpful actions

### 7.1 How much can one course move an average?

```
change per grade step = course credits ÷ total graded credits after the course
```

**Example:** a 6-credit course among 110 graded credits moves the cumulative average by 0.055 per grade step. A 2-credit course moves it by 0.018. [Inference] This is the honest basis for "which courses matter most": high-credit courses, and courses near a grade boundary.

### 7.2 What is needed to reach an average target?

```
required_average = (target × (graded_credits_done + graded_credits_remaining) − points_done)
                   ÷ graded_credits_remaining
```

**Examples** (current cumulative: 320 points over 80 credits = STA 4.00):

| Target | Over | Required average | Plain meaning |
|---|---|---|---|
| 4.20 | this semester's 30 credits | 4.733 | Mostly 5s: e.g., 22 credits at 5 and 8 at 4 gives 4.73 |
| 4.51 | this semester's 30 credits | 5.870 | **Not reachable this semester** (maximum is 5) |
| 4.51 | all 96 remaining credits | 4.935 | Reachable only with almost all 5s |

**Grades are whole numbers.** A "required 4.73" must be presented as combinations of grades, not as a grade itself. And a cumulative STA is **not** necessarily the diploma result: Corvinus averages the coursework result with the final exam [Source: Corvinus TVSZ 2022], and Debrecen engineering informatics uses (thesis + final exam + coursework) ÷ 3 [Source: Debrecen 2021]. "4.51 cumulative STA" therefore does not guarantee a *jeles* diploma.

### 7.3 What is needed in remaining assessments of one course?

```
required_score_on_remaining = (band_threshold − Σ weight_i × score_i) ÷ weight_remaining
```

**Example:** midterm 40% weight, scored 62%; assignments 20% weight, scored 80%; final exam 40% weight remaining. Using one BME sheet's bands as an illustration only: *jeles* 87% needs 115.5% (not reachable); *jó* 75% needs 85.5%; *közepes* 62% needs 53.0%; *elégséges* 50% needs 23.0%. This requires the course's own weights and bands from its syllabus, entered or confirmed by the student [Unresolved per course].

### 7.4 Risk indicators: what the evidence supports

| Indicator | Evidence | How GRADEIQ should use it [Recommendation] |
|---|---|---|
| Grades and assessment results | Directly determine standing | Core input |
| Credits failed or dropped | Directly affect KKI and funded status | Core input |
| Attendance | Described as a better predictor of college grades than SAT scores, high-school GPA or study skills [Secondary: Credé et al. 2010, original unreachable] | Optional self-tracking only; never infer it |
| Study time | No relation found between study time and semester GPA [Secondary: Plant et al. 2005, via Svanum & Bigatti 2006] | Plan support only; **never** treat grades as a measure of effort |
| Personal goal-setting | Randomised trial (n = 85): goal-setting group GPA 2.91 versus 2.46; meets WWC standards [Source: WWC review, Feb 2016] | Supports optional student-owned goals |
| Automated early alerts plus advising | Randomised trial (n = 8,011, three institutions): no significant effects on credits, persistence or degrees [Source: WWC review of MDRC 2020, June 2021] | Don't promise that alerts improve outcomes |

**Why grades can't show effort** [Inference, supported by the study-time finding]. The same grade can come from 5 hours or 50 hours of work, depending on prior knowledge, course difficulty, teaching and circumstances. GRADEIQ sees only outcomes.

### 7.5 Prioritising limited time [Recommendation]

- Use **expected workload = credits × 30 hours** [Source: Nftv. §108 pt 24] as a neutral baseline, spread over the semester's weeks, against the student's own available hours.
- Rank courses by **impact × closeness to a boundary**: high credits, and a remaining-score need that is reachable but uncertain.
- Show upcoming deadlines next to those courses.
- Offer suggestions as **options**, for example "Analysis has the largest effect on your average this semester", not instructions.

### 7.6 Tone: help without blame

Jisc's code says analytics "can never give a complete picture" and that monitoring should not lead to non-participation [Source: Jisc 2015]. [Recommendation]
- Describe numbers, not the person: "Your required average is 4.93", not "You are falling behind".
- Show what is still possible, including "not reachable this semester; reachable over 2 semesters with an average of 4.6".
- Never promise an outcome. Always state the assumptions.
- Let the student hide goals and comparisons entirely.

---

## 8. Neptun integration feasibility and approved access routes

| Route | Evidence | Who must approve | Works where | Limitations |
|---|---|---|---|---|
| **Official public student API for third-party apps** | **None found.** The Neptun product portal lists modules, Excel/HTML export and FIR reporting, but no API [Source: Neptun product portal] | — | — | [Unresolved] Ask Campus Codeworks directly |
| **Institution-run integration** | Exists for internal services: PTE creates Moodle courses and enrolments from Neptun **once every 24 hours** [Source: PTE IT]. TF's Neptun rules allow transfers to FIR, the bodies in Nftv. Annex 3, the card issuer and internal IT services such as Moodle [Source: TF Neptun Szabályzat §10, 2025] | The institution's data controller and IT management; the vendor for development. TF assigns vendor contracts and development to named units, §2(5) [Source: same] | One institution per agreement | A data-processing agreement, security review and likely an impact assessment (§9); slow; not realistic for a thesis |
| **Vendor partnership** (Campus Codeworks Zrt., renamed from SDA Informatika in 2025) | No public partner documentation found | Vendor **and** each institution | Unknown | [Unresolved] |
| **Student Excel export of lists** | Official guide: an Excel icon exports the list, including all pages [Source: SDA HWEB 6.4 §1.1.3, 2022, old interface]. New 2025 interface: the Debrecen guide describes no export [Source: Debrecen guide 2025, via GRADERULE.md]; third-party instructions describe Tanulmányok → Törzslap → "…" → Export [Secondary: m4cri, via COMPARABLE_GPA_TOOLS.md] | Only the student; no approval needed to export their own data [Inference] | Wherever the export exists; column names vary [Secondary: Gbr22 importer] | Manual; not a live sync; layout changes break parsers |
| **Printable record and certified extracts** | Institutions without a paper record book must offer a printable record and free certification once per semester [Source: Vhr. §41(1)d, via GRADERULE.md] | Student | All institutions | PDF parsing is fragile; good for verification |
| **GDPR access copy** | Right of access (Art. 15); portability (Art. 20) likely doesn't apply to public-task processing [Source: GRADERULE.md §7] | Institution | All | Slow; a copy, not an integration |
| **Excluded: unofficial endpoints, scraping, password collection** | An unofficial, reverse-engineered "MobileService" API sends the student's Neptun code **and password** in each request [Source: GreGamingHUN/Neptun-API README]. PPKE requires students to keep their password secret [Source: PPKE Neptun Szabályzat §15(5), 2019]. TF requires a two-factor app [Source: TF §13(1)] | — | — | Violates institutional rules; insecure; breaks without notice. **Never use** |

**Calendar export:** the 2022 guide documents an "Outlook export" of the calendar [Source: SDA HWEB 6.4]. GRADEIQ does not need the timetable (§9).

**Conclusion** [Inference]. Automatic, real-time syncing of added or dropped subjects is not possible with any verified, permitted method. The closest permitted approximation is **student-initiated re-import**: export after registration and again after grades, then upload. GRADEIQ highlights what changed.

---

## 9. Data minimisation, privacy and security

### 9.1 Legal principles that apply [Source: GDPR]

- Personal data must be "adequate, relevant and limited to what is necessary" (data minimisation), kept no longer than necessary, accurate, and secure [Art. 5(1)(c)–(f)].
- By default, only data necessary for each purpose is processed [Art. 25(2)].
- A lawful basis is needed: consent, contract or legitimate interests [Art. 6(1)(a), (b), (f)].
- **NAIH** (Hungary's data protection authority) lists "using students' personal data for evaluation … where the processing is not based on law" as processing that needs a **data protection impact assessment** [Source: NAIH DPIA list item 9]. [Inference] GRADEIQ's evaluations of students' performance could fall under this. [Unresolved] Needs legal confirmation before public release.
- **Consent does not solve everything** [Inference]. A student can consent to GRADEIQ processing data they upload. They cannot authorise GRADEIQ to access Neptun on their behalf against institutional rules (§8).

### 9.2 Minimum fields

| Field | Needed for | Class |
|---|---|---|
| Subject code and title | Matching, duplicate detection, display | **Essential** |
| Semester (academic term) | Semester averages and history | **Essential** |
| Credit value | Credits and weighting | **Essential** |
| Status (registered, completed, failed, dropped, recognised) | Separating Final from In progress | **Essential** |
| Final grade or pass/fail result | Averages and standing | **Essential for standing; separately consented.** A credits-only mode omits it |
| Attempt number or retake flag | Retake rules | Essential where the profile uses it |
| Subject type (compulsory, elective…) | Category-aware degree progress | Optional; needs a curriculum |
| Assessment scores within a course | Course projections | Optional, student-entered |

**Do not request:** financial records, contact details, applications and requests, messages, the full timetable, exam room data, and the Neptun code or password [Recommendation].

**"Credits and credits alone"** [Inference]. This is enough for degree-quantity progress, but not for averages, funded-status checks or goals. The recommended solution is to classify **grade data** as a separate field group, with its own consent toggle, and to offer a **credits-only mode** where averages are disabled. Grade collection should never expand silently.

### 9.3 Identity and security [Recommendation]

- The GRADEIQ account needs only an email address (for login and recovery) and a password hash (see authentication.md). No Neptun identifier is required for file import.
- **Import log:** store when each file was imported, its file type and row counts, and what changed. Delete the uploaded file after parsing.
- **Retention:** keep data while the account exists; delete it fully on account deletion (see the cascade discussion); define a backup retention period.
- **If an official integration ever exists:** read-only scopes limited to course records; the authorization-code flow with PKCE; never the password grant, which "MUST NOT be used"; short-lived, rotated tokens; and a revoke button [Source: RFC 9700, Jan 2025].

---

## 10. Current GRADEIQ: implemented, incomplete, missing and unknown

**What I inspected:** the public GitHub repository `itzjustdom/gradeiq`, commit `fb29253` (8 November 2026): `gpa/*.php`, `gpa/*.html`, `gradeiq_schema.sql`, `README.md` and the `docs/` test reports. **Not inspected:** `gpa/config.php` (absent from the repository, and not opened); running behaviour (nothing was run); screenshots (none available).

### 10.1 Implemented [Code]

| Feature | Evidence |
|---|---|
| Semesters and subjects with credits and a grade | `dash.php` 21–72; schema `subjects` 58–69 |
| Ownership checks on subject add, edit and delete, and semester delete | `dash.php` 30, 43–45, 57, 70 |
| Redirect after adding a subject | `dash.php` 50–51 |
| Credit-weighted average for the **selected semester** | `bootstrap.php` 70–77; `dash.php` 94–100 |
| "Needed grade" for a target | `bootstrap.php` 79–93; `dash.php` 338–363, 446–462 |
| Two grading systems (`us_4`, `hu_5`) per user | `settings.php` 18–22; `bootstrap.php` 21–68 |
| Subjects deleted with their semester; history deleted with its subject or user (in the schema file) | `gradeiq_schema.sql` 185–186, 197–198 |

### 10.2 Inconsistent with Hungarian definitions or incomplete [Code + Inference]

| Observation | Evidence | Effect |
|---|---|---|
| **The average includes failed courses.** Every subject's points × credits counts | `bootstrap.php` 70–77 | Differs from the national STA (completed courses only). Example semester (5 cr: 4, 4 cr: 5, 6 cr: 3, 3 cr: 1): GRADEIQ gives **3.39**; STA gives **3.87**; KI 1.93; KKI 1.61 |
| **No in-progress status.** Every subject needs a grade; a blank Hungarian grade becomes 1 | `dash.php` 38–40; schema has no status column | Current courses count as fails; Final and In progress can't be separated |
| **Hungarian grades accept decimals** (e.g., 4.5 becomes 4) | `dash.php` 39; `bootstrap.php` 24–28 | Invalid inputs accepted silently |
| **Invented letter mapping for Hungarian grades** (A–D) | `bootstrap.php` 47–52 | Not an official scale (see test finding F-16) |
| **No cumulative average.** Only the active semester is calculated | `dash.php` 94–100 | The core "where do I stand overall" figure is missing |
| **Remaining credits fixed at 15** | `dash.php` 338, 460–462 | Projections are arbitrary |
| **The US "needed %" multiplies points by 25** | `bootstrap.php` 92 | Contradicts the US threshold table (test finding S-12) |
| **The target is stored only in the session**; the `target_gpa` table is unused | `dash.php` 77, 101; no queries use `target_gpa` | Lost on logout (F-11); one target for everything |
| **`grade_history` is never written** | No queries use it | No "how I got here" (F-12) |
| **Changing the grading system doesn't convert existing subjects** | `settings.php` 18–22 | Mixed scales (F-14, F-22) |
| **Semester order is entry order** | `dash.php` 81 (`ORDER BY created_at`) | Not academic order |
| **`course_type` is never used** | Schema line 68; no code uses it | Unclear purpose |
| **No CSRF protection** | Test finding S-10 | Security |
| **The database connection error message is shown to visitors** | `bootstrap.php` 15 | Can reveal host details (S-14) |

### 10.3 Missing [Code]

Programme and required credits; credit categories; retake and attempt tracking; pass/fail grade type; recognised credits; institution rule profiles; KI/KKI/ÖKKI; assessment-level entry; deadlines; import of any kind; an import log.

### 10.4 Conflicts and unknowns

- **F-08 versus the schema.** `TEST_FAILURES.md` lists "Deleting a semester leaves its subjects" as confirmed, but `gradeiq_schema.sql` lines 197–198 now cascade. Either the schema was fixed after testing, or the running database differs. [Unresolved] Re-test on `gradeiq_test`.
- **S-13 developer bypass.** The test report locates it in config files. No bypass appears in committed files (a search of `gpa/*.php` found none), and `config.php` was not inspected. [Unresolved] The owner should confirm it is removed before deployment.
- **`target_gpa` has no delete rule** (schema 203–205), so deleting a semester would be blocked once targets are saved.
- **The connection string has no port** (`bootstrap.php` 9), while the database runs on 3307 (PROJECT_STATUS). How the configuration handles this is unknown without `config.php`, which is intentionally not inspected.

**Additional non-sensitive material that would help:** screenshots of the dashboard, settings and target panel; a sample Neptun Excel export with synthetic or blanked grades (column headers only is enough); the owner's programme curriculum (*mintatanterv*) and TVSZ.

---

## 11. Recommended GRADEIQ model and formulas

### 11.1 Core entities [Recommendation]

```
Programme   (user, institution profile, name, required_credits, curriculum categories?)
Term        (programme, label, start_date, order)
Subject     (programme, code, title, credits, category?)
Attempt     (subject, term, status, grade_type, grade, is_retake, source, imported_at)
              status: planned | registered | completed | failed | dropped | recognised
              grade_type: five_level | three_level | none
Assessment  (attempt, name, weight, score, max_score)         -- optional, student-entered
Goal        (user, type, metric, target_value, unit, scope, deadline)
RuleProfile (institution, version, effective_date, source_url, rules...)  -- see GRADERULE.md §8
ImportLog   (user, file_type, imported_at, rows_added, rows_changed, rows_unmatched)
```

### 11.2 Formulas (definitions depend on the rule profile)

Let **C** be completed attempts with a five-level grade ≥ 2; **R** be registered (not dropped) attempts in a term; **c** credits; **g** grade.

```
STA_term        = Σ_{C,term} c·g ÷ Σ_{C,term} c
STA_cumulative  = Σ_C c·g ÷ Σ_C c                 (latest passing attempt per subject — profile-dependent [Unresolved])
KI_term         = Σ_{C,term} c·g ÷ 30
KKI_term        = KI_term × Σ_{C,term} c ÷ Σ_{R,term} c
earned_credits  = Σ c over distinct subjects passed (+ recognised, per profile)
credit_completion = earned_credits ÷ required_credits
required_average  = (target·(D + N) − P) ÷ N     (D, P: graded credits and points done; N: graded credits still open)
course_required_score = (band − Σ w·s) ÷ w_remaining
impact_per_grade_step = c ÷ (D + c)
```

These are the national definitions as quoted in GRADERULE.md. Pass/fail handling, retake grade choice, recognised credits and rounding come from the profile and are **never assumed**.

### 11.3 Assumptions GRADEIQ must never make [Recommendation]

1. That one institution's TVSZ applies to another, or that a faculty follows the university default.
2. That a pass/fail result has a numeric grade.
3. Which attempt's grade counts after a retake.
4. Rounding, unless the profile states it.
5. That cumulative STA equals the diploma result, or what "first class" means.
6. That credits alone mean requirements are met.
7. That a low grade means low effort, or that more hours will raise a grade.
8. Anything about a student's health, family or reasons for their capacity.
9. That an import is complete or current. It is a snapshot with a date.

### 11.4 Fallback when automatic sync is unavailable [Recommendation]

1. **Manual entry** with statuses: always available.
2. **Neptun Excel upload:** column mapping that tolerates name variations; a preview showing new, changed, missing and duplicate rows; the student confirms before saving.
3. **CSV template** for other sources.
4. **Cross-check** against Neptun's displayed averages.

**Duplicate and change handling:** match on (subject code + term); same code in another term = a retake attempt; a subject missing from a new import is flagged "not in latest import", never deleted automatically. Show "last imported on <date>" everywhere.

---

## 12. Staged product roadmap [Recommendation]

| Stage | Goal | Must be accurate before moving on | Needs institution confirmation? |
|---|---|---|---|
| **0. Foundations** | Attempt statuses; Final versus In progress; cumulative STA; saved targets; integer Hungarian grades; remove invented letters | Unit tests with worked examples (§6, §7) | No (national definitions) |
| **1. Rule profile** | "Vhr. standard" profile plus **one** verified institution and faculty (the owner's) | Matches Neptun's displayed averages for synthetic cases | **Yes:** TVSZ sections |
| **2. Import** | Neptun Excel upload with preview, duplicate detection and import log | Verified columns from a real export | The export's existence in the 2025 interface |
| **3. Degree progress** | Credits-only progress first, then categories | Clearly labelled "credits only" | Curriculum for categories |
| **4. Goals and projections** | Typed goals; required average; course projections | Feasibility labels correct at edge cases | Classification bands (per programme) |
| **5. Planning (optional)** | Capacity plan; deadlines; impact ranking | No blame language; easy to hide | No |
| **6. Official integration (post-thesis)** | Contact institution or vendor | Legal basis and impact assessment | **Yes** |

For the thesis, stages 0–4 are a strong, defensible scope. Stage 6 is a separate project.

---

## 13. Open questions and evidence still needed

| Question | Evidence needed | Who |
|---|---|---|
| Which institution, faculty and programme is the first profile? | Name, TVSZ link, curriculum | Owner |
| Which grade counts after a retake or grade improvement? | Exact TVSZ section (Debrecen's summary doesn't say) | Owner / study office |
| Do pass/fail results enter any average? | TVSZ section | Owner / study office |
| Does the 2025 Neptun student web have Excel export, and with which columns? | Owner tries it; shares headers only | Owner |
| Is GRADEIQ allowed to suggest Neptun exports to students? | Study office or Neptun regulation | Institution |
| Does any official third-party API exist? | Written answer | Campus Codeworks |
| Lawful basis and impact assessment for a public release | Legal advice; NAIH item 9 | Advisor / data protection officer |
| How the diploma result is calculated for the owner's programme | TVSZ diploma section | Owner |
| What did "40% / 70%" mean to the owner? | Owner's intent | Owner |
| Purpose of `grade_history` and `course_type` | Owner's intent | Owner |
| Has F-08 been fixed in the running database? | Re-test on `gradeiq_test` | Main chat |

---

## 14. Sources

**Hungarian law and regulations**
- [Nftv. (Act CCIV of 2011), version in force 1 Oct 2026](https://njt.jog.gov.hu/jogszabaly/2011-204-00-00) — §15, §16/A, §49(2), §49(7), §108 pts 24 and 42 (official legal database)
- [87/2015 Vhr.](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22) — §36(2), §41(1)d (read directly, earlier research)
- [Debrecen Faculty of Informatics — key TVSZ points, 7 Dec 2023](https://inf.unideb.hu/sites/default/files/2024-02/TVSZ_fontosabb%20pontjai_20231207.pdf) (faculty summary)
- [Debrecen Engineering Informatics BSc — final exam and diploma, 2021](https://inf.unideb.hu/sites/default/files/upload_documents/mi_bsc_zarovizsga_es_oklevel_minosites_2021_utan_22.pdf)
- [Corvinus — diploma classification answers (TVSZ Oct 2022)](https://uni-corvinus.hu/contents/uploads/2023/07/7_Tajekoztato_valaszok_TDK_es_oklevel_minosites.52e.pdf)
- [TF Neptun Szabályzat, 28 Aug 2025](https://tf.hu/files/docs/jogi-igazgatosag/szenatus/20250828_Neptun_Szabalyzat.pdf)
- [PPKE Neptun Használati Szabályzat, 2019](https://ppke.hu/storage/tinymce/uploads/Egyetemi-Szabalyzatok/Neptun_Hasznalati_Szabalyzat_201907.pdf?u=1d3TeG)
- Earlier GRADEIQ research: `docs/GRADERULE.md`, `docs/COMPARABLE_GPA_TOOLS.md`, `docs/authentication.md`

**Neptun**
- [Neptun student web guide v6.4, 20 Oct 2022 (SDA, hosted by ELTE)](https://neptun.elte.hu/oktig/Neptun/SDA/HWEB.pdf)
- [Neptun product portal — study module](https://neptunorg.max.hu/hir/neptun-tanulmanyi-modul) (undated)
- [Neptun Mobil guide v1.0, 2015 (hosted by Miskolc)](https://www.uni-miskolc.hu/wp-content/uploads/2024/03/Neptun_mobil_alkalmazas_1.0.pdf) (old)
- [ELTE — new Neptun interface, 8 Dec 2025](https://infold.elte.hu/en/content/new-neptun-interface-coming.t.6509)
- [PTE IT — Moodle and Neptun synchronisation](https://it.pte.hu/hu/it/szolgaltatasok/moodle)
- [GreGamingHUN/Neptun-API](https://github.com/GreGamingHUN/Neptun-API) — unofficial; cited only as a route to avoid

**Education research**
- [WWC review of Morisano et al. (2010), Feb 2016](https://ies.ed.gov/ncee/WWC/Study/81535)
- [WWC review of Miller et al. (MDRC, 2020), June 2021](https://ies.ed.gov/ncee/WWC/Study/90086)
- [Summary of Credé, Roth & Kieszczynka (2010)](https://edu-spn-old.macam.ac.il/article/2128) — secondary; [original](https://journals.sagepub.com/doi/10.3102/0034654310362998) unreachable
- [Svanum & Bigatti (2006), citing Plant et al. (2005)](https://core.ac.uk/download/46959043.pdf) — secondary
- [Jisc Code of Practice for Learning Analytics (2015)](https://www.jisc.ac.uk/guides/code-of-practice-for-learning-analytics)
- [European Commission — ECTS (updated 13 Sep 2022)](https://education.ec.europa.eu/education-levels/higher-education/inclusive-and-connected-higher-education/european-credit-transfer-and-accumulation-system)
- [Sheffield Hallam — Regulation 10, calculation of awards](https://www.shu.ac.uk/myhallam/university-life/university-rules-and-regulations/standard-assessment-regulations/regulation-10---calculation-of-awards) — UK example only

**Privacy and security**
- [GDPR Art. 5](https://gdpr-info.eu/art-5-gdpr/) · [Art. 6](https://gdpr-info.eu/art-6-gdpr/) · [Art. 9](https://gdpr-info.eu/art-9-gdpr/) · [Art. 25](https://gdpr-info.eu/art-25-gdpr/) (unofficial consolidated text; official: [EUR-Lex](https://eur-lex.europa.eu/eli/reg/2016/679/oj))
- [NAIH — DPIA list (Art. 35(4))](https://www.naih.hu/hatasvizsgalati-lista) (undated)
- [RFC 9700 — OAuth 2.0 Security Best Current Practice, Jan 2025](https://www.rfc-editor.org/rfc/rfc9700.html)

**GRADEIQ code:** [itzjustdom/gradeiq](https://github.com/itzjustdom/gradeiq), commit `fb29253`.

**Source notes:** most Hungarian sources are in Hungarian. Faculty summaries and FAQ documents are not the full regulations. The Neptun product portal and the mobile guide are undated or old. Search snippets were not used as evidence.
