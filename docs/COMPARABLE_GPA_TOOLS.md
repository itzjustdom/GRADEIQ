# Comparable GPA and academic-planning tools (research report)

- **Research date:** 31 October 2026
- **Prepared by:** GRADEIQ — Research chat
- **Status:** Research findings for learning only. Anything labelled **Recommendation** is *not* an accepted project decision until the owner confirms it. No code, wording or design from these tools should be copied into GRADEIQ.
- **Related document:** `docs/GRADERULE.md` (Hungarian rules). The national formulas referred to below are the definitions quoted there from 87/2015 Vhr. 57. §.

## How this was researched

- Public repositories were cloned read-only (shallow clones through the session's git proxy), and their calculation files were read. **None of the apps was run.**
- Closed-source tools are described only from public documentation.
- Behaviour is reported only where code or documentation confirms it. "Not found" means not found in the files or pages I read; it does not mean the feature is absent.

## Summary

| Tool | Users | Rules configurable? | Input | Explains results? |
|---|---|---|---|---|
| Ösztöndíj és kreditindex kalkulátor (m4cri) | ELTE Faculty of Informatics students | No (faculty scholarship table only) | Manual, or Neptun Excel export | Numbers only |
| Kreditindex kalkulátor (Gbr22) | Neptun users | No | Neptun Excel export | Numbers only |
| Neptun PowerUp! (solymosi) | Neptun users (not a GPA tool) | — | Changes the Neptun page | — |
| Ellucian Degree Works | US universities | By the institution, not the student | Institution's records plus predicted grades | Labelled "estimate"; transcript is official |
| Graded – Grade tracker | School students (Luxembourg preset) | Yes, per school year | Manual entry; data export and import | Not assessed |

---

## 1. Hungarian examples

### 1.1 Ösztöndíj és kreditindex kalkulátor (m4cri)
- **Links:** [live app](https://m4cri.github.io/osztondijkalkulator/), [repository](https://github.com/m4cri/osztondijkalkulator). MIT licence; last commit 4 June 2026.
- **Users:** students. The scholarship feature works only for ELTE Faculty of Informatics, according to the README.
- **Averages:** credit index, weighted average and corrected credit index, plus a scholarship amount looked up from an ELTE table (`src/elteik.json`).
- **Calculation (`lib/atlag.js`):**
  - Total credits are the sum of all rows. "Completed" credits are rows whose grade is not 1.
  - The sum of credit × grade **includes failed courses** (grade 1).
  - Credit index = sum ÷ 30.
  - Weighted average = sum ÷ **all** credits.
  - Corrected credit index = (sum ÷ 30) × completed ÷ all credits.
  - These differ from the national definitions as quoted in GRADERULE.md, where only completed courses enter the sum and the weighted average divides by completed credits. The code may follow an ELTE rule I have not verified, but it does not say which rule it implements.
- **Worked example** (from GRADERULE.md: 5 credits at grade 5, 4 credits at grade 3, 6 credits at grade 1):

  | Metric | National definition | This code |
  |---|---|---|
  | Weighted average | 4.11 | 2.87 |
  | Credit index | 1.23 | 1.43 |
  | Corrected credit index | 0.74 | 0.86 |

- **Pass/fail (`lib/import.js`):** "Kiválóan megfelelt" becomes 5 and "Megfelelt" becomes 3, and both count in the averages. Any unrecognised grade text defaults to 1.
- **Repeated courses:** not modelled.
- **Rounding:** two decimals with JavaScript `toFixed(2)`. The scholarship lookup matches the credit index as text (for example "5,00"), so its result depends on how the number is formatted.
- **Input:** manual rows, or an `.xlsx` file read with SheetJS. The app's own instructions say to export it from Neptun via Tanulmányok → Törzslap → choose a semester → "…" menu → Export. The importer expects the columns "Tárgynév", "Kredit" and "Teljesítés, érdemjegy".
- **Explanation shown:** completed/total credits and three numbers, with no formula or per-course breakdown.
- **Storage:** the browser's local storage only.

### 1.2 Kreditindex kalkulátor (Gbr22)
- **Links:** [project page](https://gaborkrisko.hu/project/atlag/), [repository](https://github.com/Gbr22/kreditindex). **No licence**, so its code must not be reused. Last commit 10 November 2025. App hosted at atlag.kess.hu, according to the project page.
- **Users:** any Neptun user; no institution is named.
- **Calculation (`src/stats.ts`):** matches the national definitions as quoted in GRADERULE.md.
  - "Completed" means grade above 1.
  - Weighted average = Σ(credit × grade) for completed courses ÷ completed credits.
  - Credit index = the same sum ÷ (30 × number of semesters shown).
  - Corrected credit index = credit index × completed ÷ total credits.
  - On the worked example it gives 4.1111, 1.2333 and 0.7400.
- **Pass/fail (a risk) (`src/subjects.ts`):** only the five-level grade words (Jeles … Elégtelen) are recognised. "Megfelelt", "Kiválóan megfelelt" and "Nem felelt meg" fall back to grade 1. Passed pass/fail courses are therefore counted as **failed**, and they lower the corrected credit index.
- **Repeated courses:** if one grade cell contains several grade words, the **last** one is used.
- **Rounding:** four decimals at display time (`toFixed(4)`).
- **Input:** a Neptun Excel export. The importer accepts several possible column names, for example "Kr." or "Kredit", "Jegy" or "Teljesítés, érdemjegy", and "Félév" or "Félév neve". This suggests export layouts differ between versions or institutions. Rows with zero credits are skipped.
- **Explanation shown:** completed/total credits and three numbers, with no formula or per-course breakdown.
- **Storage:** the browser's local storage.

### 1.3 Neptun PowerUp! (solymosi), a warning rather than a GPA tool
- **Link:** [repository](https://github.com/solymosi/npu). Last commit 23 August 2024.
- **What it is:** a browser userscript that changed the Neptun website. According to its README, it served over 15,000 students at 25 institutions from 2011. It does **not** calculate averages; it only recolours completed subjects on the grade page.
- **Lesson 1, credentials:** the README says it stores Neptun usernames and passwords **unencrypted** on the computer.
- **Lesson 2, fragility:** the README says it was written for the old Neptun interface, does not work on the new one, and would be archived at the end of 2024 unless someone rewrote it.

---

## 2. International comparisons

### 2.1 Ellucian Degree Works (closed source)
- **Source:** Western Washington University's documentation, [GPA Calculators](https://registrar.wwu.edu/degree-works/gpa-calculators) (no page date shown). Further background in a [CUNY training chapter](https://pressbooks.cuny.edu/seektechnology1/chapter/how-to-use-the-degree-works-term-calculator).
- **Users:** students at universities that license it. Each institution configures the rules, not the student.
- **Calculators:**
  - **Graduation calculator:** remaining credits, required credits and a desired GPA.
  - **Term calculator:** a predicted grade for each current course; projects the cumulative GPA at the end of the term.
  - **Advice calculator:** a desired GPA; shows paths to reach it.
- **Grades:** WWU says the Graduation calculator refers to the A–F scale. WWU lists grade codes that are excluded from the GPA, including P, S, U and W. Students are told to remove non-letter-graded courses from the Term calculator.
- **Repeated courses and rounding:** not addressed in the pages I read.
- **Transparency:** WWU labels the results estimates and names the transcript as the official record.

### 2.2 Graded – Grade tracker (open source)
- **Links:** [F-Droid listing](https://cloudflare.f-droid.org/zh_Hans/packages/com.NightDreamGames.Grade.ly) (version 2.8.0, released 25 May 2025), [repository](https://github.com/NightDreamGames/Graded). GPL-3.0; last commit 2 October 2026.
- **Users:** school students, with a Luxembourg school preset and a customisable grading system.
- **Configurable rules (`lib/calculations/calculator.dart`, `lib/misc/enums.dart`, `lib/misc/default_values.dart`):** each school year stores its own:
  - maximum grade (default 60)
  - rounding mode (up, down, half-up or half-down; default up) and rounding step
  - grade mappings from score ranges to labels
  - weights for subjects and tests, and an optional bonus
- **Precision:** a precise internal result is kept separately from the rounded displayed result.
- **Credits, fails and retakes:** not found in the code I read. It is built around test scores and coefficients, not credits.
- **Rounding observation:** the half-down branch compares the unscaled number with a scaled base value. That looks wrong whenever the rounding step is not 1. I did not run it to confirm, but it shows why rounding code needs tests.
- **Input:** manual entry. The listing mentions data export and import options.

---

## 3. What GRADEIQ can learn (Recommendations, not decisions)

**Ideas worth adopting** (learning from them, not copying code, wording or design):
- Rules saved per profile or per period, as Graded does with rounding mode and grade mappings.
- A precise stored value kept separate from the rounded displayed value.
- Excel/CSV import that tolerates different column names, as both Hungarian tools do.
- Clear "estimate, not official" labelling, as Degree Works does.

**Risks to avoid:**
- Hard-coding one interpretation without saying which rule it is (both Hungarian tools).
- Mishandling pass/fail grades (Gbr22 counts passes as failures; m4cri gives them numbers).
- Defaulting unknown grade text to 1 instead of flagging it for the user.
- Floating-point arithmetic for grades and averages.
- Storing Neptun credentials, or depending on Neptun's page layout (Neptun PowerUp!).

**What GRADEIQ needs that none of these tools has:**
- Each rule profile tied to a cited TVSZ section and effective date (see GRADERULE.md §8).
- An explicit pass/fail mapping, a retake policy and a recognised-credit flag in each profile.
- A per-course breakdown explaining how every number was calculated.
- A comparison against the averages Neptun displays.
- Unit tests built from verified worked examples, including rounding edge cases.

---

## 4. Discovery: evidence of a Neptun Excel export

Both Hungarian calculators are built around importing an **Excel file exported from Neptun**. The m4cri app gives a menu path in the new interface: Tanulmányok → Törzslap → choose a semester → "…" menu → Export. The column names the two importers expect differ, which suggests the export layout varies.

- **Status:** third-party evidence only, not official Neptun or institutional documentation.
- **Effect on GRADERULE.md:** it weakens the "no student-side export found" gap in §7 and §9. That file has **not** been changed.
- **To confirm:** the owner tries the export in their own Neptun and records the menu path, file format and column names (no grades or personal data needed).

## 5. Not verified

- Whether m4cri's formulas follow an official ELTE rule.
- How any of the tools behave when run; no app was run.
- How Degree Works handles repeated courses and rounding.
- Whether the Neptun export exists at every institution, and its exact columns.
