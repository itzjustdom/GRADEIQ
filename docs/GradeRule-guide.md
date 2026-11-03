# GradeRule guide — Hungarian grading for GRADEIQ 1.0

A learning guide built from the research report [`docs/GRADERULE.md`](GRADERULE.md) (research date **31 October 2026**). It restructures that report so you can understand the rules, plan GRADEIQ 1.0, and defend your choices in your thesis.

- **Guide written:** 31 October 2026, by Claude (co-builder).
- **What is new here:** the explanations, the extra worked examples and the test plan. Claude checked all arithmetic (exact fractions, rounded half-up at the end unless stated). **No new research was done**; every rule comes from the report and its sources.
- **Nothing in this guide is an approved decision.** Items marked *Recommendation* are the report's or Claude's suggestions until you accept them.

### How to read the labels

| Label | Meaning |
|---|---|
| **[Read directly]** | The research read this in the decree itself. |
| **[Quoted]** | Taken from institutions quoting the decree; not read in the decree itself. |
| **[Institution]** | Seen at one institution or faculty; may differ elsewhere. |
| **[Not confirmed]** | The research did not confirm it. |
| **[Recommendation]** | A suggestion, not a decision. |
| **[Assumption]** | Made only so a worked example can be calculated. |
| **[Flag]** | A possible problem or gap in the source report. |

---

## Summary

- Hungarian higher education grades courses **1–5** (jeles 5 … elégtelen 1) or **pass/fail** (three levels). A course earns its **credits** with grade 2 or better (or "megfelelt"); the credit value does not depend on the grade.
- The national implementing decree (87/2015 Vhr.) defines **four averages** — STA, KI, KKI and ÖKKI. They use the same course results but different rules (which courses count, what you divide by), so they give **very different numbers** for the same transcript.
- Almost everything else — percentage thresholds, how fails, pass/fail, retakes and recognised credits count, and rounding — **varies by institution, faculty, programme or course**.
- So GRADEIQ should not have one hard-coded "GPA". The report recommends **rule profiles**: data that says which rules apply, with a source label shown next to every number. **[Recommendation]**
- Before coding, you need to pick an **anchor institution and faculty** and read its current study regulations (TVSZ).

---

## 1. What GRADEIQ needs to calculate

### Four ideas that are easy to mix up

| Term | What it is | Example |
|---|---|---|
| **Grade** | One result for one course. In Hungary: 1–5, or pass/fail. | Mathematics: 4 (jó) |
| **Average** (simple mean) | Add the grades, divide by how many there are. Every course counts equally. | (5 + 3 + 1) ÷ 3 = 3.00 |
| **Credit-weighted average** | Multiply each grade by the course's credits, add those up, divide by a credit total. Bigger courses count more. | Hungary's STA is one of these. |
| **GPA** | US term: a credit-weighted average of *grade points* on a 0–4 scale. Details vary by school. *(General background, not from the research report.)* | GRADEIQ 0.0 uses "GPA" for both its US and Hungarian modes. |

Hungarian law **does not use the term "GPA."** It defines STA, KI, KKI and ÖKKI. Whether GRADEIQ keeps the word "GPA" for Hungarian users is one of your decisions (§7).

### Why the same results give different averages

Take the report's example semester (its §6): course **A** (5 credits, grade 5), **B** (4 credits, grade 3), **C** (6 credits, grade 1 — failed).

| Way of averaging | Calculation | Result |
|---|---|---|
| Simple mean, all courses | (5 + 3 + 1) ÷ 3 | 3.00 |
| Simple mean, passed courses only | (5 + 3) ÷ 2 | 4.00 |
| Credit-weighted, passed only (= **STA**) | (5×5 + 4×3) ÷ (5 + 4) = 37 ÷ 9 | **4.11** |
| Credit-weighted, including the fail | (25 + 12 + 6×1) ÷ 15 = 43 ÷ 15 | 2.87 |
| Credit-weighted ÷ fixed 30 (= **KI**) | 37 ÷ 30 | 1.23 |
| KI × completed ÷ registered (= **KKI**) | 1.2333 × 9 ÷ 15 | 0.74 |

Five sensible-sounding methods give results from 0.74 to 4.11. They differ in only five ways:

1. **Weighting** — does each course count equally, or by credits?
2. **Inclusion** — do failed, pass/fail and recognised courses count?
3. **Divisor** — divide by completed credits, registered credits, or a fixed 30?
4. **Retakes** — which attempt's grade counts?
5. **Rounding** — how many decimals, and when?

This is why the report says GRADEIQ must show **which metric and which rule profile** produced each number.

**Where GRADEIQ 0.0 stands (observed in testing, not from the report):** in Run 2 scenario S4 (`docs/TEST_FAILURES.md`), the Hungarian-mode "GPA" matched a credit-weighted average that **includes** failed courses (grade 1). That is **not** the national STA, which excludes fails. It resembles SZTE GYTK's "traditional average" only if course weight equals credits. The code that does this is in a file this guide did not review.

---

## 2. The Hungarian rules in plain language

### Key terms (first use)

- **Vhr.** — *végrehajtási rendelet*, implementing decree. Here: **87/2015. (IV. 9.) Korm. rendelet**, the government decree that puts the Higher Education Act into practice.
- **Nftv.** — the National Higher Education Act (2011. évi CCIV. törvény).
- **TVSZ** — *Tanulmányi és Vizsgaszabályzat*, an institution's study and examination regulations. This is where most of the rules GRADEIQ needs actually live.
- **Kari ügyrend** — a faculty's own procedural rules, which can vary some TVSZ rules.
- **Törzslap** — the official student record kept for each student.
- **Neptun** — a study records system. Confirmed from institutions' own documents at 11 of about 64 institutions (plus 2 by press reports); press calls it practically a monopoly, but that is **[Not confirmed]** as a full list.

### What is national (the same everywhere)

| Rule | Plain meaning | Status and source |
|---|---|---|
| Five-level scale | **jeles** (5, excellent), **jó** (4, good), **közepes** (3, average), **elégséges** (2, pass), **elégtelen** (1, fail) | **[Quoted]** Vhr. 56. § (7) a), via [SZTE TVSZ](https://u-szeged.hu/szabalyzatok/tanulmanyi-240430) (29 Apr 2024) |
| Three-level scale | **kiválóan megfelelt** (excellent pass), **megfelelt** (pass), **nem felelt meg** (fail) | **[Quoted]** Vhr. 56. § (7) b), same source |
| Other scales allowed | An institution may use any system comparable with the two above | **[Quoted]** Vhr. 56. § (7) c) |
| Passing | Credit is earned with at least elégséges (2), or megfelelt. Credit value doesn't depend on the grade. | **[Read directly]** in [SE TVSZ 4. § (2)–(3)](https://semmelweis.hu/jogigfoig/files/2026/05/SZMSZ_HKR_III_KONYV_III_2_RESZ_Tanulmanyi_es_Vizsgaszabalyzat_hatalyos_20260508-tol.pdf) (in force from 8 May 2026); Vhr. 57. § (2) **[Quoted]** by SZTE |
| Four averages | STA, KI, KKI, ÖKKI (defined in §3) | **[Quoted]** Vhr. 57. § (3)–(4), via [NKE TVSZ](https://www.uni-nke.hu/document/uni-nke-hu/Tanulm%C3%A1nyi_%C3%A9s_Vizsgaszab%C3%A1lyzat,_hat%C3%A1ly_2020.03.01-t%C5%91l.pdf) (in force from 1 Mar 2020), [Univet](https://univet.hu/wp-content/uploads/2019/09/%C3%81tsorol%C3%A1sr%C3%B3l-t%C3%A1j%C3%A9koztat%C3%B3_2019_szeptembert%C5%91l-%C3%A9rv%C3%A9nyes.pdf) (Sept 2019), [BME ÉHK](https://epiteszhk.bme.hu/document/2154/original/P%C3%A1ly%C3%A1zati-felh%C3%ADv%C3%A1s_P%C3%93T_vegleges-23-24_0.pdf) (2023/24) |
| Records must hold the averages | Each closed semester's törzslap holds registered and completed credits, the (cumulative) weighted average, KI, KKI and ÖKKI | **[Read directly]** [Vhr. 36. § (2) 6–7.](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22) (version in force from 1 Jan 2026) |
| Printable record | If there's no paper record book, the system must let students access their record data in printable form, with free certification once per semester | **[Read directly]** [Vhr. 41. § (1) d)](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22) |
| Recognised grades | When a course is recognised (credit transfer), the grade obtained can't be changed | **[Quoted]** from 87/2015 by [Debrecen (2015)](https://internationaloffice.unideb.hu/sites/default/files/upload_documents/kari_feljegyzesek_es_javaslatok_20150505_segedlet.pdf) — old document; paragraph number **[Not confirmed]**. An [SZTE FOK rule](https://stoma.u-szeged.hu/karunk/kari-szabalyzatok-150409/szte-fok-kreditatviteli-220207) says its committee sets the grade, so practice differs. |

**Not national:**
- **No national percentage-to-grade table** exists for higher education. Thresholds are set **per course**, for example a [BME GTK subject sheet](https://edu.gtk.bme.hu/local/tad/print.php?id=131): 87–100 jeles, 75–87 jó, 62–75 közepes, 50–62 elégséges. The 90/80/70/60 % table on Wikipedia is **not official**. National percentage bands exist only for the school-leaving exam (*érettségi*).
- **No national rounding rule** was found in any decree text the research could see.

**[Flag] Confirmed vs quoted:** the report's Summary lists Vhr. 57. § under "Confirmed (national level)", but its §3.2 and §9 say the wording comes from institutional quotations — the official page cut off before §§ 56–57. This guide therefore labels §§ 56–57 **[Quoted]**. Verify them manually on [NJT](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22) before citing them as read in your thesis.

**[Flag] Overlapping band edges:** in the BME example, 87, 75 and 62 each appear in two bands. Which grade an exact boundary score gets is unclear from the report. Check the original sheet if you use it.

### What varies by institution, faculty, programme or course

| Rule area | What the research found | Status |
|---|---|---|
| Percentage thresholds | Set per course in the subject requirements | **[Institution]** BME GTK example |
| Three-level → numbers | SZTE maps kiválóan megfelelt / megfelelt / nem felelt meg to 5 / 3 / 1; Semmelweis treats megfelelt as 3 | **[Institution]**; whether the numbers are national is **[Not confirmed]** |
| Signature (*aláírás*) | SZTE has a two-level "signature" for non-credit items | **[Institution]** SZTE TVSZ |
| Pass/fail in averages | Depends on whether the institution gives megfelelt a number | **[Not confirmed]** per institution |
| Recognised credits | SZTE: count toward credit thresholds, **not** the study average (TVSZ 6.9.c) | **[Institution]** |
| Retakes | SZTE defines *javítóvizsga* (improvement exam), *ismétlő javítóvizsga* (repeated improvement exam) and a retaken passed exam where a fail counts as the first improvement attempt. Semmelweis distinguishes **CV** courses (exam only, not a new registration) from **FM** courses (counts as re-registration). **Which grade enters the average was not found.** | **[Institution]**; grade rule **[Not confirmed]** |
| Passive semester | Semmelweis: if a semester is retroactively declared passive (*passzív*), its results are deleted (SE TVSZ 15. § (5)) | **[Institution]** |
| Rounding | SZTE: two-semester threshold average to **2 decimals**, ÖKKI to **4 decimals** ([SZTE](https://u-szeged.hu/oktig/fajlok/teljesitmenyalapu)). Óbuda YBL (2014, old): KKI to 2 decimals ([ÓE YBL](https://ybl.uni-obuda.hu/wp-content/uploads/2023/06/33_2014_2015.-sz.-KT-hatarozathoz-kapcsolodo-eloterjesztes-2.pdf)). Semmelweis diploma bands 4.51–5.00 / 3.51–4.50 / 2.51–3.50 / 2.00–2.50 imply 2 decimals ([SE amendment 2022](https://semmelweis.hu/jogigfoig/files/2022/05/22_2022_1-sz-melleklet_SzMSz-mod.pdf)) | **[Institution]** |
| Extra metrics | Scholarship indexes, diploma classification, BME architecture's *görgetett tanulmányi eredmény* (rolling result) | **[Institution]** |
| Scholarship minimums | SZTE TVSZ Annex 6 (from 2022/23): e.g. 3.0 social sciences, 2.75 natural sciences ([SZTE GYTK](https://pharm.u-szeged.hu/hallgatoknak/tanulmanyi-ugyek/teljesitmenyalapu)). Formerly in the decree's 10th annex. Whether every institution now sets its own: **[Not confirmed]** | **[Institution]** |

**Scope [Recommendation]:** keep primary and secondary schools (*köznevelés*) out of GRADEIQ 1.0. They average grades per subject with no credits and use a different records system (KRÉTA), so the credit-weighted model doesn't apply (report §2).

---

## 3. How each calculation works

**Shared vocabulary:**
- **Registered credits** — credits of every course the student signed up for that semester, passed or not.
- **Completed credits** — credits of courses passed (grade ≥ 2 or megfelelt).
- **Weighted sum** — Σ(credits × grade) over **completed** courses only.

**Base example** (used throughout): A (5 cr, grade 5), B (4 cr, grade 3), C (6 cr, grade 1, failed).
Registered = 15, completed = 9, weighted sum = 5×5 + 4×3 = **37**.

### 3.1 STA — súlyozott tanulmányi átlag (weighted study average) **[Quoted]**

- **Inputs:** grades and credits of completed courses.
- **Formula:** weighted sum ÷ completed credits.
- **Meaning:** "How well did you do in the courses you passed?" On the 1–5 scale; it can't be below 2 because only passed courses count. Can be per semester or cumulative (*halmozott*).
- **Example:** 37 ÷ 9 = 4.111… → **4.11**.

### 3.2 KI — kreditindex (credit index) **[Quoted]**

- **Inputs:** weighted sum; the fixed number 30 (the standard credits per semester).
- **Formula:** weighted sum ÷ 30.
- **Meaning:** grades *and* workload together. Fewer than 30 completed credits pulls it down; more than 30 can push it **above 5** (see test T9).
- **Example:** 37 ÷ 30 = 1.233… → **1.23**.

### 3.3 KKI — korrigált kreditindex (corrected credit index) **[Quoted]**

- **Inputs:** KI, completed credits, registered credits.
- **Formula:** KI × (completed ÷ registered).
- **Meaning:** KI further reduced for credits you registered but didn't complete. This is how failed (and dropped) courses lower your standing even though they're not in the weighted sum.
- **Example:** (37 ÷ 30) × (9 ÷ 15) = 333 ÷ 450 = **0.74** exactly. A Semmelweis faculty states the same formula ([SE ETK, 2022](https://semmelweis.hu/etk/files/2022/05/Taj-mers.pdf)).

### 3.4 ÖKKI — összesített korrigált kreditindex (cumulative corrected credit index) **[Quoted]**

- **Inputs:** weighted sum, completed credits and registered credits over the **whole period**; number of semesters.
- **Formula (as the report describes it):** [total weighted sum ÷ (30 × number of semesters)] × (total completed ÷ total registered).
- **Meaning:** KKI across all semesters. Used for rankings, e.g. moving between self-funded and state-funded places.
- **Example:** see test T4 (two semesters): **1.02** or **1.32** depending on the retake policy.
- **[Flag]** The report describes ÖKKI in words, not as an exact formula. Which semesters count toward "number of semesters" (passive ones? partial ones?) is **[Not confirmed]**.
- **[Flag]** A BME student-council sheet writes ÖKKI as Σ(completed credit × grade) ÷ completed credits. That is STA, not the decree's definition, and the PDF may be cut off ([BME ÉHK](https://epiteszhk.bme.hu/document/258/original/ertelmezo_rendelkezesek_-_ehk_tajekoztato.pdf)). Verify against the BME TVSZ before building a BME profile.

### 3.5 Institution-specific averages **[Institution]**

| Metric | Formula | Base example | Notes |
|---|---|---|---|
| SZTE GYTK "traditional average" (*hagyományos átlag*) | Σ(weight × grade) **including fails** ÷ Σ weight | 43 ÷ 15 = **2.87** **[Assumption]** weight = credits | SZTE uses a course "weight", not credits ([SZTE GYTK](https://pharm.u-szeged.hu/hallgatoknak/tanulmanyi-ugyek/atlagszamitas)) |
| NKE VTK scholarship index | Σ(credit × grade) ÷ **registered** credits | 37 ÷ 15 = **2.47** if fails are left out of the top line; 43 ÷ 15 = **2.87** if they're included | **[Flag]** The report doesn't say whether failed grades are in the top line ([NKE VTK](https://vtk.uni-nke.hu/document/vtk-uni-nke-hu/%C3%81ltal%C3%A1noss%C3%A1gban%20az%20%C3%A1tlagsz%C3%A1m%C3%ADt%C3%A1sr%C3%B3l.pdf)) |
| ELTE BTK scholarship index | Uses a programme multiplier | — | Formula not given in the report ([ELTE BTK](https://btk.elte.hu/dstore/document/6159/Osztondij_megallapitasanak_mutatoi.pdf)) |
| BME architecture rolling result | Replaces KKI for some applications | — | Formula not given ([BME ÉHK](https://epiteszhk.bme.hu/document/2152/original/ERASMUS_egys%C3%A9ges-pontoz%C3%A1si-rendszer_23.pdf)) |

### 3.6 How special cases affect each metric

| Case | STA | KI | KKI / ÖKKI | Status |
|---|---|---|---|---|
| **Failed course** | Excluded (not completed) | Excluded from the weighted sum | **Lowers it**: its credits stay in "registered" | **[Quoted]** by definition |
| **Pass/fail course** | Depends on whether megfelelt gets a number | Same | Its credits count as completed (credit is earned); whether its grade enters the top line depends on the mapping | Mapping **[Not confirmed]** per institution; completed-credit treatment is an **[Assumption]** from "credit is earned" |
| **Repeated (failed, then passed)** | Passed attempt counts as a completed course | Same | Depends on whether the failed registration stays in "registered" | **[Not confirmed]** |
| **Improved (passed, then better grade)** | Depends on which grade counts: last, best or first | Same | Same | **[Not confirmed]** — "not stated in the parts I could read" (report §5) |
| **Recognised course** | SZTE: excluded | Effect **[Not confirmed]** | Effect **[Not confirmed]** | **[Institution]** SZTE TVSZ 6.9.c |
| **Passive semester** | Semmelweis: results deleted | Same | Same | **[Institution]** |

### 3.7 Rounding

No national rule was found. Three choices matter:

1. **Decimals** — 2, 4, …
2. **Mode** — half-up (0.5 goes up), truncate (cut off), or others. **[Flag]** The report's examples use half-up, but no source in the report specifies a rounding mode.
3. **When** — only at the end, or at intermediate steps (e.g. rounding KI before computing KKI). The report suggests making this a profile setting **[Recommendation]**.

Rounding can decide a threshold: see test T10, where 2.995 becomes **3.00** (2 decimals, half-up) but **2.99** (truncated) or **2.9950** (4 decimals). Computers also store most decimals inexactly in binary floating point — 2.995 is held as 2.99500000000000010658… — which is one reason the report recommends storing grades as exact `DECIMAL` values.

---

## 4. How this becomes a website feature

Conceptual only. No code here.

### What GRADEIQ stores

**Per course attempt** (one row per attempt, so retakes can be modelled):

| Field | Why |
|---|---|
| Course name (and code, optional) | Identification |
| Semester | Per-semester metrics |
| Credits | Weighting and credit totals |
| Grade type: five-level, three-level, signature | Different rules per type |
| Grade value (1–5, or the pass/fail level) | The result |
| Attempt kind: first, improvement, repeated improvement, re-registration | Retake policies need it |
| Status: completed, failed, in progress | Completed vs registered credits |
| Recognised flag (and where from) | Recognised-credit rules |
| Optional percentage and that course's thresholds | Only if you let users enter %; there's no national table |

**Per semester:** registered credits (derived from attempts) and a passive flag.

**Per rule profile** **[Recommendation]** (report §8):

| Setting | Options the research supports |
|---|---|
| Grade scale and three-level mapping | 5/3/1, or excluded |
| Inclusion per metric | Fails, pass/fail, recognised: in or out |
| Retake policy | Last attempt, best attempt, or all attempts |
| Divisor | Completed credits, fixed 30, or registered credits |
| Rounding | Decimals, mode, at end or at each step |
| Provenance | Source URL, section, effective date, who verified it and when, status *Verified* / *Draft* / *User-defined* |
| Effective dates | Rules change; old semesters may follow old rules |

### What the user enters

Courses with credits, grades and attempts; recognised courses; which profile applies; and, optionally, the averages Neptun shows (Tanulmányok → Tanulmányi átlagok) for a cross-check.

### What the app calculates and shows

- Each metric, **named** (STA, KI, KKI, ÖKKI), never just "average."
- The profile used and its provenance label next to every number.
- A "why this number" breakdown: the courses included and excluded, with the divisor.
- Cross-check warnings when GRADEIQ's result differs from the Neptun value the student typed **[Recommendation]**.

### Data input and privacy **[Recommendation]** (report §7)

- For 1.0: manual entry plus import from a GRADEIQ CSV template.
- **No official Neptun export or student API was found.** Treat Neptun import as a later feature, only if an official export is confirmed.
- **Never ask for Neptun passwords.** Neptun requires two-factor login at some institutions (TF regulation 2025, § 13 (1)), and handling university credentials is a serious security and trust risk.
- GDPR Article 20 (portability) likely does not apply to university study data; a lawyer or data protection officer must confirm.

### How this connects to GRADEIQ 0.0 (from the test reports)

GRADEIQ 0.0 stores one grade per subject as a `float`, has one per-user scale setting (`us_4` / `hu_5`), keeps the target only in the session, and never uses the `grade_history` or `target_gpa` tables. Several confirmed failures map directly onto this design:
- **F-14 / F-22** — switching scale doesn't convert grades. Rule profiles with grade types address this.
- **F-12** — no grade history. An attempts model would cover it.
- **F-11** — target not saved.

---

## 5. A sensible build sequence

### Before coding: decisions and confirmations

1. Choose the **anchor institution and faculty**.
2. Read its **full current TVSZ** and faculty rules (kari ügyrend). Note the source, section and effective date for each rule.
3. **Verify Vhr. 56–57. §** manually on [NJT](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22).
4. Decide **scope**: Hungarian only, or keep `us_4` as a second profile.
5. Decide **default metrics**, their names, and the **retake, pass/fail, recognised-credit and rounding** defaults for when a profile is silent.
6. Decide **import scope** for 1.0.

### Implementation stages

1. **Agree the rules.** Write a one-page rule sheet for your anchor faculty: every rule from §3.6 and §3.7, with its source and status.
2. **Represent them as a configurable profile.** Rules as data, not as `if` statements in code, with provenance.
3. **Implement the calculations.** One function per metric. Exact decimal arithmetic. Round only where the profile says.
4. **Test with known examples.** Use the test plan in §6, then compare with averages Neptun shows for real records — entered by the record's owner, never by the app collecting credentials.
5. **Design screens that explain the results.** Named metrics, provenance labels, a "why this number" breakdown, cross-check warnings.

Some existing bugs touch this area and are cheaper to fix during the redesign than before it: F-11, F-12, F-14, F-22 (see `docs/TEST_FAILURES.md`).

---

## 6. A test plan you can understand

Two kinds of expected results:
- **Verified** — follows by arithmetic from the national formulas as quoted (§3.1–3.4). Arithmetic checked by Claude. These are as reliable as the [Quoted] decree wording.
- **Policy-dependent** — the answer changes with the institution's rules. Each option is shown; your profile picks one.

All results are rounded half-up to 2 decimals at the end unless stated.

### T1 — Normal semester (all passed, exactly 30 credits) — Verified

| Course | Credits | Grade |
|---|---|---|
| A | 6 | 5 |
| B | 6 | 4 |
| C | 6 | 4 |
| D | 6 | 3 |
| E | 6 | 5 |

Weighted sum 126; registered = completed = 30.
**STA 4.20 · KI 4.20 · KKI 4.20.** When exactly 30 credits are registered and completed, all three are equal — a useful sanity check.

### T2 — One failed course — Verified (except the last line)

Base example: A (5 cr, 5), B (4 cr, 3), C (6 cr, 1, failed).
**STA 4.11 · KI 1.23 · KKI 0.74.**
Policy-dependent: an average including fails (SZTE GYTK-style, weight = credit) gives **2.87**.

### T3 — Pass/fail course — Policy-dependent

A (5 cr, 5), B (4 cr, 3), D (2 cr, megfelelt). Registered = completed = 11.

| Policy | Weighted sum | STA | KI | KKI |
|---|---|---|---|---|
| Pass/fail excluded from averages (credits still count as completed) | 37 | 37 ÷ 9 = **4.11** | **1.23** | 1.2333 × 11 ÷ 11 = **1.23** |
| Megfelelt mapped to 3 (SZTE-style) | 43 | 43 ÷ 11 = **3.91** | **1.43** | **1.43** |

### T4 — Failed, then repeated and passed (two semesters)

- **Semester 1:** as T2 (C failed).
- **Semester 2:** C retaken, 6 cr, grade 3; F, 6 cr, grade 4. Registered = completed = 12; weighted sum 42.
  **Semester 2 — Verified:** STA 3.50 · KI 1.40 · KKI 1.40.
- **Cumulative STA — Verified:** (37 + 42) ÷ (9 + 12) = 79 ÷ 21 = **3.76**. The failed attempt never enters STA, so the retake policy doesn't change it here.
- **ÖKKI — Policy-dependent** (2 semesters → divisor 60):

| Retake policy | Registered | Completed | ÖKKI |
|---|---|---|---|
| Failed registration stays in "registered" | 27 | 21 | (79 ÷ 60) × (21 ÷ 27) = **1.02** |
| Failed registration removed | 21 | 21 | (79 ÷ 60) × 1 = **1.32** |

**[Assumption]** The retake counts as a new registration in semester 2 (like a Semmelweis FM course). For a CV-type exam-only retake it would not.

### T5 — Improving a passed grade — Policy-dependent

Semester 1 as T2, but B's grade 3 is improved to 4 by an improvement exam (no new registration).

| Grade that counts | STA | KKI |
|---|---|---|
| First attempt (3) | 4.11 | 0.74 |
| Last or best attempt (4) | 41 ÷ 9 = **4.56** | 41 ÷ 30 × 9 ÷ 15 = **0.82** |

The research did **not** confirm which grade counts at any institution.

### T6 — Recognised course — Policy-dependent

A (5 cr, 5), B (4 cr, 3), E (3 cr, grade 4, recognised).

| Policy | STA | Credits toward thresholds |
|---|---|---|
| Recognised excluded from the average (SZTE TVSZ 6.9.c) | 37 ÷ 9 = **4.11** | 12 |
| Recognised included | 49 ÷ 12 = **4.08** | 12 |

KI and KKI treatment: **[Not confirmed]** — no expected value.

### T7 — Every course failed — Verified (with a design requirement)

A (5 cr, 1), B (4 cr, 1). Completed = 0.
- STA = 0 ÷ 0 — **not computable.** The app must show "no average yet", not 0 and not an error. *(Design requirement, not from the research.)*
- KI = 0 ÷ 30 = **0.00**. KKI = 0 × (0 ÷ 9) = **0.00**.

### T8 — Empty semester — Verified (with a design requirement)

No registered courses. STA and KKI divide by zero → **not computable**. KI = **0.00**.

### T9 — More than 30 credits — Verified

Six courses, 6 cr each, all grade 5. Weighted sum 180; registered = completed = 36.
**STA 5.00 · KI 6.00 · KKI 6.00.** KI and KKI can exceed 5, so the app must not cap them at "Max: 5" (GRADEIQ 0.0 shows "Max" for its target).

### T10 — Rounding at a threshold — Policy-dependent

Cumulative: 200 completed credits, weighted sum 599. Exact STA = 599 ÷ 200 = **2.995**.

| Rounding rule | Result | Meets a 3.0 minimum? |
|---|---|---|
| 2 decimals, half-up | 3.00 | Yes |
| 2 decimals, truncated | 2.99 | No |
| 4 decimals (SZTE uses this for ÖKKI) | 2.9950 | No |

### T11 — Signature item — Verified

An *aláírás* item with 0 credits adds 0 to every sum. Expected: **no change** to any metric.

### T12 — Passive semester — Policy-dependent

Semmelweis deletes the results of a semester declared passive retroactively. Expected (Semmelweis-style profile): that semester **disappears from all metrics**. Other institutions: **[Not confirmed]**.

---

## 7. Your decisions and open questions

These are **yours to decide**; nothing here is approved yet.

| # | Decision | Evidence you need | Wait for your faculty's rules? |
|---|---|---|---|
| 1 | Anchor institution and faculty | Your enrolment; its current TVSZ and kari ügyrend | — (this unlocks the rest) |
| 2 | Scope: Hungarian higher education only, or keep `us_4` as a second profile | Your thesis scope and intended users | No |
| 3 | Which metrics to show by default, and whether to call any of them "GPA" | Thesis framing; what students recognise from Neptun | Partly |
| 4 | Retake policy default (last, best or all attempts) | TVSZ sections on retakes and improvement exams | **Yes** |
| 5 | Pass/fail handling (mapped to numbers, or excluded) | TVSZ grade-scale section | **Yes** |
| 6 | Recognised credits (in or out of each average) | TVSZ credit-transfer section | **Yes** |
| 7 | Rounding (decimals, mode, when) | TVSZ, or Neptun's displayed decimals | **Yes** |
| 8 | Input: grades 1–5 only, or percentages with per-course thresholds | Whether students know their percentages; subject requirement sheets | No |
| 9 | Import: manual entry plus CSV for 1.0, no Neptun integration | Report §7 findings | No |
| 10 | Contact your study office (*Tanulmányi Osztály*) or Campus Codeworks about an official export | Their answer | No |
| 11 | Schools (köznevelés) out of scope | Report §2 | No |

**Open questions from the research** (report §9): the exact Vhr. 56–57 wording; whether the 5/3/1 mapping is national; any national rounding rule; the exact institution list (Nftv. Annex 1 — the report estimates **about 64**: 24 + 11 + 23 non-state + 5 + 1 state, its own interpretation); Neptun use at the ~51 unconfirmed institutions; a student-side Neptun export; each institution's retake rule; the BME ÖKKI conflict; scholarship minimums; GDPR Article 20.

**Can start before your faculty confirms** **[Recommendation]:** the profile structure, exact decimal storage, an attempts model, the provenance display, and the verified tests (T1, T2, T4 semester and STA lines, T7–T9, T11).
**Should wait:** your institution's profile values, every policy-dependent default, scholarship or diploma metrics, and any Neptun import.

---

## Glossary

| Term | Meaning |
|---|---|
| **aláírás** | "Signature" — SZTE's two-level mark for non-credit items |
| **CV / FM course** | Semmelweis course kinds: CV = exam-only retake, not a new registration; FM = counts as re-registration (abbreviations as given in the report) |
| **elégséges** | Grade 2, pass |
| **elégtelen** | Grade 1, fail |
| **érettségi** | Secondary school-leaving exam |
| **görgetett tanulmányi eredmény** | "Rolling" study result used by BME's architecture faculty |
| **hagyományos átlag** | "Traditional average" — SZTE GYTK's average that includes fails |
| **halmozott** | Cumulative |
| **ismétlő javítóvizsga** | Repeated improvement exam |
| **javítóvizsga** | Improvement exam |
| **jeles** | Grade 5, excellent |
| **jó** | Grade 4, good |
| **kari ügyrend** | A faculty's procedural rules |
| **KI — kreditindex** | Credit index: weighted sum ÷ 30 |
| **kiválóan megfelelt** | Excellent pass (three-level scale) |
| **KKI — korrigált kreditindex** | Corrected credit index: KI × completed ÷ registered |
| **köznevelés** | Primary and secondary education |
| **közepes** | Grade 3, average |
| **kreditigazolás** | Credit certificate |
| **KRÉTA** | School e-register used in köznevelés, not Neptun |
| **megfelelt** | Pass (three-level scale) |
| **Neptun** | Study records system; use confirmed at 11 of about 64 institutions from their own documents (vendor: Campus Codeworks Zrt., formerly SDA Informatika Zrt.) |
| **nem felelt meg** | Fail (three-level scale) |
| **Nftv.** | National Higher Education Act (2011. évi CCIV.) |
| **ÖKKI — összesített korrigált kreditindex** | Cumulative corrected credit index |
| **passzív félév** | Passive (inactive) semester |
| **STA — súlyozott tanulmányi átlag** | Weighted study average: weighted sum ÷ completed credits |
| **Tanulmányi Osztály** | Study office |
| **törzslap / törzslap-kivonat** | Official student record / an extract of it |
| **TVSZ** | Tanulmányi és Vizsgaszabályzat — an institution's study and examination regulations |
| **Vhr.** | Implementing decree; here 87/2015. (IV. 9.) Korm. rendelet |
