# GRADEIQ 1.0: Grading and credit rules for Hungarian universities

- **Date:** 15 November 2026
- **Prepared by:** GRADEIQ — Research chat
- **Purpose:** define how GRADEIQ 1.0 handles grades, averages and credits so that it works for students at most Hungarian universities. Every rule is traced to national law or to an institution's study rules (TVSZ, *Tanulmányi és Vizsgaszabályzat*).
- **Status:** research plus owner decisions D-08 to D-10. Anything marked *Recommendation* is not decided until the owner confirms it.
- **Not legal advice.** This document reports what the cited rules say. It does not certify that GRADEIQ complies with them.

## How to read this

GRADEIQ uses **three layers**:

1. **National rules** (§2–§4) apply at every Hungarian university. GRADEIQ builds these in.
2. **Institution settings** (§5) are the points where universities differ. Each one becomes a setting in a *rule profile*, with a default and a note telling the student to check their own TVSZ.
3. **Institution profiles** (§6) are pre-filled settings for universities whose rules have been checked. NYE is the first.

**Coverage.** Hungary has about 64 higher-education institutions (GRADERULE.md). This research checked the rules of **8**: NYE, SZTE, MATE, TF, Debrecen, Corvinus, Semmelweis and NKE, plus credit examples from PTE, BME and Miskolc. The national layer applies to all institutions. The variation table (§5) covers what was found at these 8. Other institutions may have further variations, which is why every institution-dependent rule is a setting, not a fixed rule.

| Label | Meaning |
|---|---|
| **National** | Set by the Act or the government decree; applies everywhere |
| **Found at** | Stated in the named institutions' TVSZ |
| **Inferred** | Follows from the wording, but is not stated outright |
| **Unconfirmed** | Not found; GRADEIQ must not present it as official |
| **GRADEIQ design** | An app decision, not an official rule |

*Source note:* long regulations were read with a tool that paraphrases. Section numbers and short Hungarian quotes are exact. Check the original before quoting it in the thesis.

---

## 1. Legal sources and their order

| Level | Source | Governs |
|---|---|---|
| 1. Act | **Nftv.**, Act CCIV of 2011 ([NJT](https://njt.jog.gov.hu/jogszabaly/2011-204-00-00)) | What a credit is; degree credit totals |
| 2. Government decree | **87/2015 Vhr.** ([NJT](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22)) | Whole-number credits; grade scales; the formulas for the average and credit indexes |
| 3. Institution | **TVSZ** (part of each university's student requirements, *Hallgatói Követelményrendszer*) | Retakes, rounding, limits, diploma classification, keeping a state-funded place |
| 4. Faculty / programme | Faculty procedures; curriculum (*mintatanterv*) | Degree total, subjects and their credits |

A lower level can add detail but cannot contradict a higher one.

---

## 2. National rules: credits (apply everywhere)

| # | Rule | Source | GRADEIQ handling |
|---|---|---|---|
| N-C1 | One credit = about 30 hours of student work. Once the work is accepted, the credit's value doesn't depend on the grade | Nftv. §108 pt 24; Vhr. §57(2) | Credits and grades are separate fields |
| N-C2 | Subjects have **whole-number** credits only | Vhr. §54(3) | Reject decimals |
| N-C3 | No minimum or maximum credit value per subject | Vhr. §54 (none set) | GRADEIQ sets its own limits (D-08, D-09) |
| N-C4 | A semester in the recommended curriculum is 30 credits, give or take 3 (exceptions exist) | Vhr. §54(1) | Information only; students may take more or fewer |
| N-C5 | Degree totals: Bachelor's 180–240; Master's 60–120; undivided 300–360; vocational at least 120 | Nftv. §15 | Programme setup; warn outside the range |
| N-C6 | Students may earn their credits faster or slower than the nominal length | Vhr. §57(1) | No fixed "semesters left" without the student's input |

### GRADEIQ credit-input decisions (owner, 15 Nov 2026)

**D-08: Default credits setting** (the value pre-filled for a new subject):

| Value | What happens |
|---|---|
| Below 1 (including 0) | Rejected |
| 1–10 | Saved |
| Above 10 | Rejected |
| Not a whole number | Rejected |

Message: *"Default credits is the value for a typical subject (1–10). For a larger subject, like a thesis, or a 0-credit subject, like PE, enter its credits on the subject itself."*

- No silent clamping: this replaces the current behaviour at `gpa/settings.php` lines 76–79.
- Starting value for new accounts: 3.

**D-09: Credits on a subject:**

| Value | What happens |
|---|---|
| Below 0 | Rejected |
| 0–30 | Saved |
| 31–99 | "Are you sure?", then saved |
| Above 99 | Rejected (technical limit) |
| Not a whole number | Rejected |

0-credit subjects count as completed once passed or signed. They don't change credits earned or averages.

*Basis:* N-C2 and N-C3, plus the largest real subjects found: 30 credits (a [PTE](https://witch.mik.pte.hu/oktatas/Tantargyi_tematikak_2024_25_1/MSc_MA/Mernokinformatikus_MSc/04-Diplomamunka-IVM505MLMI.pdf) MSc thesis and a [Miskolc](https://atti.uni-miskolc.hu/docs/Osszefuggogyak2022_nappali.pdf) internship) and 26 credits ([BME](https://epitesz.bme.hu/files/doc/dekani/KariTanacs/2022_05_04/napirend_4_TAD/BMEEPIPQD01_EXPLO_Diploma.pdf) diploma design). 0-credit subjects exist ([SZTE](https://u-szeged.hu/oktig/eob/kreditmeghatarozasi-ugyrend)).

---

## 3. National rules: grades (apply everywhere)

| # | Rule | Source | GRADEIQ handling |
|---|---|---|---|
| N-G1 | Five-level scale: *jeles* (5), *jó* (4), *közepes* (3), *elégséges* (2), *elégtelen* (1) | Vhr. §56(7)(a) | Whole numbers 1–5 |
| N-G2 | Three-level scale: *kiválóan megfelelt* (5), *megfelelt* (3), *nem felelt meg* (1) | Vhr. §56(7)(b) | A separate grade type, stored as the words |
| N-G3 | An institution may use **another scale** if its TVSZ documents it and it can be compared with the others | Vhr. §56(7)(c) | Not supported in 1.0. A student whose institution uses one can't use GRADEIQ correctly yet; say so in Help |
| N-G4 | A credit is earned only with a grade better than *elégtelen* or *nem felelt meg* | Found at Semmelweis, MATE (§58(14)), TF (§44(14)), NYE (implied) | Grade 1 = status **Failed**; no credits earned |
| N-G5 | Signature-only subjects (*aláírás*) carry no grade | Found at TF (§50(3)), MATE (§46(6)), NYE (def. 18) | Grade type "None" |

**D-10: Grading scale (owner, 15 Nov 2026).** GRADEIQ 1.0 uses the Hungarian scale only. The US 4.0 scale and percentage conversion are removed.

Site text: *"GradeIQ 1.0 uses the Hungarian grading scale only, for now. More scales may be added in future updates."*

---

## 4. National rules: averages and indexes (apply everywhere)

All four come from **Vhr. §57(3)–(4)** ([NJT](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22)). *c* = credits, *g* = grade, **completed** = subjects whose credits were earned, **registered** = subjects taken in the period (*felvett*).

| # | Measure | Formula | Failed subjects |
|---|---|---|---|
| N-A1 | **Weighted average** (*súlyozott tanulmányi átlag*), for a period or the whole degree | Σ(c × g) of completed ÷ Σ c of completed | **Excluded** |
| N-A2 | **Credit index** (*kreditindex*), per semester | Σ(c × g) of completed ÷ 30 | Not in the sum |
| N-A3 | **Corrected credit index** (*korrigált kreditindex*) | Credit index × (completed ÷ registered credits in the individual plan) | **Lower it** |
| N-A4 | **Cumulative corrected credit index** (*összesített korrigált kreditindex*) | The same over several semesters, using 30 credits per semester and all credits registered and completed | **Lower it** |

**Failed courses in the average.** Every institution checked uses completed subjects only in the weighted average: NYE §16(2), SZTE §16.2, MATE §93(2), TF §50(3)(c), Semmelweis. MATE states it outright: *"A kijavított elégtelen osztályzatot az átlageredmény kiszámításánál figyelmen kívül kell hagyni"* (a failed grade that was later corrected must be ignored when calculating the average; MATE §93(15)).

Failure is penalised in **N-A3 and N-A4**, not in the average.

**Recommendation (D-11, to confirm):**
- GRADEIQ's "average" excludes failed courses, matching the national formula and Neptun.
- Failure is shown through the corrected credit index and a "credits failed" line.
- No "average including failures" in 1.0.

*Note:* some institutions add a **separate, named** measure that does include failures, such as SZTE Pharmacy's "traditional average" ([SZTE](https://pharm.u-szeged.hu/hallgatoknak/tanulmanyi-ugyek/atlagszamitas)) or NKE's scholarship index ([NKE 2023](https://vtk.uni-nke.hu/document/vtk-uni-nke-hu/Általánosságban%20az%20átlagszámításról.pdf)). These are institution-specific extras, not the national average.

### Worked examples (computed with Python; use as tests)

**Example 1.** Courses: 5 credits at grade 4, 4 at 5, 6 at 3, 3 at 1.

| Measure | Value |
|---|---|
| Weighted average | **3.87** (58 ÷ 15) |
| Credit index | 1.93 (58 ÷ 30) |
| Corrected credit index | 1.61 (1.93 × 15 ÷ 18) |
| Current GRADEIQ code | 3.39: wrong, because it includes the failed course (`bootstrap.php` lines 70–77) |

**Example 2.** The same semester, but the 6-credit course is also failed.

| Measure | Value |
|---|---|
| Weighted average | **4.44**, *higher* |
| Credits completed | 9 |
| Corrected credit index | Falls |

*Lesson:* the average alone hides failure, so credits and the corrected credit index must be shown next to it.

---

## 5. Where universities differ: rule-profile settings

Each row is one setting in GRADEIQ's rule profile. "Default" is what GRADEIQ uses until the student or a verified profile changes it. The default is always shown with "check your TVSZ".

| # | Setting | What was found | Default | Status |
|---|---|---|---|---|
| V1 | **Rounding of averages** | SZTE: "két tizedes jegynyi pontosságig" (to two decimal places; §16.1). MATE: two decimals "a kerekítés szabályai szerint" (by the rounding rules; §93(16)). NYE: two decimals stated for the diploma only. Corvinus: no intermediate rounding in the diploma average | Calculate exactly. **Display 2 decimals, rounding half up** | Found at SZTE, MATE |
| V2 | **Which grade counts after an improvement or retake** | NYE: the new grade is final (§14.1). SZTE: the retake result counts "akkor is, ha … hátrányosabb" (even if it's worse; §14). MATE: the new grade is final (§60(5)). TF: students are warned the grade can get worse (§45(9)). Semmelweis: "rontani is lehet" (it can get worse; §19(14)) | **Latest result counts, even if lower** | Found at 5 of 5 that state it; Debrecen and Corvinus not checked |
| V3 | **Can a passed grade be improved, and how often?** | NYE: 1 subject per semester (§14.1). Debrecen: up to 3 subjects per semester, once each (§24). SZTE: practical grades can't be improved (§15) | Allowed; no limit enforced. Show "check your TVSZ" | Varies |
| V4 | **Exam attempts per exam period** | NYE §13.1, MATE §60(1), TF §44(22), Debrecen §23(1): **3**. SZTE: 3 (a failed exam "két alkalommal ismételhető", can be retaken twice; §14.2) | **3** (warn on the 4th) | Found at 5 |
| V5 | **Total registrations of one subject** | TF: 3, plus a 4th with the rector's permission (§44(19)–(20)). Debrecen: 4 if state-funded, 6 if self-funded (§3(8)). SZTE: at most 5 retake exams per subject in total (§14.3) | No limit enforced; show the count | Varies |
| V6 | **Maximum credits per semester** | NYE: 40 (§6.4). SZTE: 45 (§7.3). MATE: 45 (§93(17)) | Warn above the profile's value; **no warning** without a profile | Varies |
| V7 | **Credit index set to 0 below a minimum** | NYE: 0 if fewer than 15 credits are completed (§16(4)). Not found elsewhere | Off | NYE only |
| V8 | **Recognised or transferred grades in averages** | NYE: grades from other institutions excluded (§16(5)). SZTE: excluded from the semester average (§10.4). MATE: study abroad and cross-registration counted; subject recognition excluded (§93(3)). TF: only domestic accreditation counted (§50(3)) | **Excluded**; student can switch on | Varies |
| V9 | **Three-level (pass/fail) results in averages** | TF: signature-only excluded (§50(3)). SZTE: a separate "traditional average" exists. Others: not found | **Excluded** | Unconfirmed at most |
| V10 | **Keeping a state-funded place** | NYE: at least 14 credits on average over two semesters, plus an average in TJSZ Annex 2 (§3.10(k)). Debrecen: 18 credits (BSc) or 15 (MSc) on average over the last two active semesters, or a 2.5 average in informatics (§3(11/A)) | Off. Student enters the threshold and its TVSZ section | Varies |
| V11 | **Diploma formula** | NYE: (final-exam average + cumulative average) ÷ 2 (§24.1). Corvinus: mean of the compulsory/elective average and the final-exam grade. Debrecen informatics: (thesis + final exam + coursework) ÷ 3. Semmelweis (2008 text): average of comprehensive exams (*szigorlatok*), thesis and final-exam parts | **Not in 1.0**, except for verified profiles, labelled "Projection" | Varies a lot |
| V12 | **Diploma bands** | NYE: *Kiváló* 5.00; *Jeles* 4.51–4.99; *Jó* 3.51–4.50; *Közepes* 2.51–3.50; *Elégséges* 2.00–2.50. Corvinus: *Kiváló* 4.81–5.00; *Jeles* 4.51–4.80; *Jó* 3.51–4.50; *Közepes* 2.51–3.50; *Elégséges* 2.00–2.50. Semmelweis: 4.51–5.00 *kiváló* … | Profile only | Varies (the top band especially) |
| V13 | **Honours** (*kitüntetéses*) | NYE: every grade 5. Corvinus: 4.51+ plus conditions (final exam 5, all state exams 5, other grades at least 4) | Profile only | Varies |
| V14 | **Scholarship index** | NKE and TF have their own; separate regulations | Not in 1.0 | Varies |

**What this means:**
- **The same everywhere:** credits, grade scales, the weighted average, the credit indexes, and excluding failures from the average. GRADEIQ can build these confidently.
- **Usually the same:** 2-decimal rounding, latest result counts, 3 attempts per exam period. Safe defaults, but still labelled "check your TVSZ".
- **Different everywhere:** limits, funding thresholds, the diploma formula and bands. Settings or profiles only; never assumed.

---

## 6. Institution profiles

A profile pre-fills §5 for one institution. Each profile records: the TVSZ link, its effective date, the date it was checked, and the status of each setting.

### 6.1 NYE (Nyíregyházi Egyetem): first profile

Source: [NYE TVSZ](https://nye.hu/sites/default/files/u5/DOKUMENTUMOK/szabalyzatok/szabalyzat_kepzes_hallgatoi_ugyek/TVSZ.pdf), amended 10 Nov 2026, in force 12 Nov 2026.

| Setting | NYE value | Section | Status |
|---|---|---|---|
| V1 Rounding | 2 decimals (diploma); averages not stated | §20.6, §24.1 | Partly unconfirmed |
| V2 Grade after improvement | New grade is final | §14.1 | Found (that it also applies when lower: Inferred) |
| V3 Improvements | 1 passed subject per semester; a passed subject can't be registered again | §14.1–14.2 | Found |
| V4 Attempts | 3 per exam period; 3rd and later attempts cost a fee; "did not attend" doesn't count | §13.1, §13.3, §8.3 | Found |
| V4b Practical grades | One retake in the exam period | §12.6(b), §13.4 | Found |
| V6 Max credits | Above 40 needs permission | §6.4 | Found |
| V7 Credit index zero rule | 0 if fewer than 15 credits completed | §16(4) | Found |
| V8 Grades from elsewhere | Excluded | §16(5) | Found |
| V9 Graded signature (5/3/1) in averages | Not stated | — | Unconfirmed |
| V10 Funding | At least 14 credits on average over two semesters, plus the TJSZ Annex 2 average | §3.10(k) | Found (Annex 2 not read) |
| V11 Diploma | (final-exam average + cumulative weighted average) ÷ 2, to 2 decimals | §24.1 | Found |
| V12 Bands | *Kiváló* 5.00; *Jeles* 4.51–4.99; *Jó* 3.51–4.50; *Közepes* 2.51–3.50; *Elégséges* 2.00–2.50 | §24.4 | Found |
| V13 Honours | All grades, including final-exam grades, are 5 | §24.4 | Found |
| Recognised credits | Required at 75% match; at most 30 through validation of prior learning | §6.6, §6.12 | Found |

### 6.2 Partial profiles (from this research)

| Institution | TVSZ checked | Settings found |
|---|---|---|
| SZTE | [TVSZ, 29 Apr 2024](https://u-szeged.hu/szabalyzatok/tanulmanyi-240430) | V1, V2, V3, V4, V5, V6, V8 |
| MATE | [TVSZ, in force 1 Jul 2025](https://uni-mate.hu/documents/d/global/5-1365_2025-mate-hkr_iii-1-tvsz_2025-julius-1-tol-hatalyos-pdf) | V1, V2, V4, V6, V8, failures explicitly excluded |
| TF | [TVSZ, 28 Aug 2025](https://tf.hu/files/docs/jogi-igazgatosag/szabalyzatok/20250828_TVSZ.pdf) | V2, V4, V5, V8, V9 |
| Debrecen (Faculty of Informatics) | [Key TVSZ points, 7 Dec 2023](https://inf.unideb.hu/sites/default/files/2024-02/TVSZ_fontosabb%20pontjai_20231207.pdf) (summary) | V3, V4, V5, V10, V11 |
| Corvinus | [Diploma FAQ, TVSZ Oct 2022](https://uni-corvinus.hu/contents/uploads/2023/07/7_Tajekoztato_valaszok_TDK_es_oklevel_minosites.52e.pdf) | V1, V11, V12, V13 |
| Semmelweis | [TVSZ, 2008 consolidated text](https://www.sotepedia.hu/_media/hallgatoi_szervezetek/hok/se_tanulmanyi_es_vizsgaszabalyzat.pdf). **Outdated**; re-check before use | V2, V11, V12 |

A partial profile pre-fills only its found settings. The rest stay at the defaults, labelled "not checked".

---

## 7. How GRADEIQ handles grading and credits

1. **Every course has a status:** planned, registered, completed, failed, dropped or recognised (MANUAL_GRADEIQ_STRUCTURE.md §6). Grade 1 or *nem felelt meg* = failed.
2. **Credits:**
   - Earned credits = completed subjects (each counted once) plus recognised credits.
   - Registered credits = all subjects taken, excluding dropped ones. Whether dropped subjects count is unconfirmed.
   - Shown per semester and in total, against the degree's required credits.
3. **Averages and indexes:** N-A1 to N-A4, exactly as the national formulas. Calculate with exact arithmetic; round only for display (V1).
4. **Failure is visible:** corrected credit index, "credits failed", and the V7 warning where the profile enables it.
5. **Retakes:** a retake is a new attempt linked to the same subject; credits are earned once. V2 decides which grade counts.
6. **Each institution-dependent number shows its setting.** For example: "Rounding: 2 decimals (default; check your TVSZ)".
7. **Explain view:** every number lists the subjects included and excluded, and why.
8. **Never shown as official:** diploma classification without a verified profile; funding thresholds the student hasn't entered with a source; any measure not defined by law or by the student's TVSZ.

---

## 8. Questions for any study office

Use these to turn a partial profile into a verified one. Record the answer, the office and the date.

1. Is a grade of 1 left out of the weighted average and the credit index?
2. Do three-level results (5/3/1) count in the weighted average?
3. After a retake or grade improvement, which grade counts, even if it is lower?
4. How are averages rounded: how many decimals, and rounding or truncating?
5. Are dropped subjects counted as "registered" credits?
6. Do recognised or transferred grades count in the average?
7. What credits and average are needed to keep a state-funded place?
8. How is the diploma result calculated, and what are the bands?

---

## 9. Test cases

**National rules (all profiles)**

| ID | Input | Expected |
|---|---|---|
| T-01 | Example 1 | Average 3.87; credit index 1.93; corrected credit index 1.61; "3 credits failed" |
| T-02 | Example 2 | Average 4.44; 9 credits completed; corrected credit index falls |
| T-03 | Fail, then pass at 4 in a later semester | Credits earned once; average uses the 4; both attempts in history |
| T-04 | 0-credit PE completed | Counted as completed; credits and average unchanged |
| T-05 | Pass/fail subject passed | Credits earned; average unchanged (V9 default) |
| T-06 | Decimal credits (2.5) or decimal grade (4.5) | Rejected |
| T-07 | All courses 0-credit or pass/fail | "No graded credits yet" (no division by zero) |
| T-08 | Default credits 0, 11 or 2.5 | Rejected with the D-08 message |
| T-09 | Subject credits 45 / 120 | "Are you sure?" then saved / rejected |

**Settings**

| ID | Setting | Input | Expected |
|---|---|---|---|
| T-10 | V1 | Average exactly 4.505 | Displays 4.51 (half up) |
| T-11 | V2 | Improvement from 4 to 3 | Average uses 3 |
| T-12 | V7 on (NYE) | 12 credits completed | Credit index 0 and a warning |
| T-13 | V7 on (NYE) | Exactly 15 credits completed | Credit index calculated normally |
| T-14 | V6 = 40 (NYE) | 41 registered | Warning; saved |
| T-15 | V8 off | Recognised subject with grade 5 | Credits earned; average unchanged |

---

## 10. Changes needed in the current code

Based on commit `fb29253`; not re-checked since 8 Nov 2026.

| Current behaviour | Evidence | Required change |
|---|---|---|
| The average includes failed courses | `bootstrap.php` lines 70–77 | Completed only (N-A1) |
| A blank grade becomes 1; decimals accepted | `dash.php` lines 38–40 | Statuses; whole grades only |
| Invented A–D letters; US scale; "needed %" | `bootstrap.php` lines 21–68, 92; `settings.php` lines 18–22 | Remove (D-10) |
| Default credits silently clamped | `settings.php` lines 76–79 | Visible validation (D-08) |
| No cumulative average or credit indexes | `dash.php` lines 94–100 | Add N-A1 to N-A4 |
| No rule-profile settings | — | Add V1–V10 settings (V11–V14 later) |

---

## Sources

**National**
- [Nftv. (Act CCIV of 2011)](https://njt.jog.gov.hu/jogszabaly/2011-204-00-00): §15, §108 pt 24
- [87/2015 Vhr.](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22): §54(1), §54(3), §56(7), §57(1)–(4)

**Institutions**
- [NYE TVSZ (amended 10 Nov 2026)](https://nye.hu/sites/default/files/u5/DOKUMENTUMOK/szabalyzatok/szabalyzat_kepzes_hallgatoi_ugyek/TVSZ.pdf)
- [SZTE TVSZ (29 Apr 2024)](https://u-szeged.hu/szabalyzatok/tanulmanyi-240430)
- [MATE TVSZ (in force 1 Jul 2025)](https://uni-mate.hu/documents/d/global/5-1365_2025-mate-hkr_iii-1-tvsz_2025-julius-1-tol-hatalyos-pdf)
- [TF TVSZ (28 Aug 2025)](https://tf.hu/files/docs/jogi-igazgatosag/szabalyzatok/20250828_TVSZ.pdf)
- [Debrecen Faculty of Informatics, key TVSZ points (7 Dec 2023)](https://inf.unideb.hu/sites/default/files/2024-02/TVSZ_fontosabb%20pontjai_20231207.pdf); [Debrecen engineering informatics diploma rules (2021)](https://inf.unideb.hu/sites/default/files/upload_documents/mi_bsc_zarovizsga_es_oklevel_minosites_2021_utan_22.pdf)
- [Corvinus diploma FAQ (TVSZ Oct 2022)](https://uni-corvinus.hu/contents/uploads/2023/07/7_Tajekoztato_valaszok_TDK_es_oklevel_minosites.52e.pdf)
- [Semmelweis TVSZ (2008 consolidated text)](https://www.sotepedia.hu/_media/hallgatoi_szervezetek/hok/se_tanulmanyi_es_vizsgaszabalyzat.pdf): outdated
- [SZTE Pharmacy, average calculation](https://pharm.u-szeged.hu/hallgatoknak/tanulmanyi-ugyek/atlagszamitas); [NKE, on average calculation (2023)](https://vtk.uni-nke.hu/document/vtk-uni-nke-hu/Általánosságban%20az%20átlagszámításról.pdf)
- [SZTE credit procedure](https://u-szeged.hu/oktig/eob/kreditmeghatarozasi-ugyrend)

**GRADEIQ:** HEART.md, MANUAL_GRADEIQ_STRUCTURE.md, GRADERULE.md; repository `itzjustdom/gradeiq` at commit `fb29253`
