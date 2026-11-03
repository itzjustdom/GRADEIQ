# GRADERULE — Hungarian grading rules and Neptun data routes (research report)

- **Research date:** 31 October 2026
- **Prepared by:** GRADEIQ — Research chat (research only; no code, accounts or private records were accessed)
- **Status:** Research findings. Anything labelled **Recommendation** is *not* an accepted project decision until the owner confirms it.
- **Scope:** Hungarian higher education first. Primary and secondary schools are covered only to decide whether they are in scope (§2).

---

## 1. Summary

**Confirmed (national level)**
- The national implementing decree for higher education, **87/2015. (IV. 9.) Korm. rendelet** (the "Vhr."), defines the standard averages: weighted study average, credit index, corrected credit index and cumulative corrected credit index. Institutional regulations quote these as **Vhr. 57. § (3)–(4)**.
- The same decree requires each student record (*törzslap*) to hold, per closed semester: registered credits, completed credits, the (cumulative) weighted average, the credit index, the corrected credit index and the cumulative corrected credit index ([Vhr. 36. § (2) 6–7.](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22), read directly; version in force from 1 Jan 2026).
- The five-level scale (jeles 5 … elégtelen 1) and the three-level scale (kiválóan megfelelt / megfelelt / nem felelt meg) are quoted by institutions as **Vhr. 56. § (7)**, which also lets an institution use another, comparable system.

**Varies by institution, faculty, programme or course**
- Percentage-to-grade thresholds (set per course, not nationally).
- Which grades and courses enter each average (fails, pass/fail, recognised credits).
- How retakes and improvement exams affect the average.
- Rounding (number of decimals, when to round).
- Extra metrics (scholarship index, diploma classification, faculty "rolling" averages) and their thresholds.

**Not verified / gaps** — see §9. The biggest: I could not read Vhr. 56–57. § directly on the official legal database (the page truncated before those sections), I found **no official Neptun export or student API**, and I confirmed Neptun use for only a minority of institutions from their own documents.

---

## 2. Scope: is "all schools in Hungary" the right target?

| Sector | Grading basis | Records system | Neptun relevant? |
|---|---|---|---|
| Higher education (universities, colleges) | Nftv. + 87/2015 Vhr. + each institution's TVSZ | Neptun at most institutions (§4) | **Yes** |
| Primary and secondary schools (köznevelés) | Nkt. 54. §: grades jeles (5) to elégtelen (1); conduct and diligence on a four-level scale ([Eurydice/OH, secondary assessment](https://eurydice.eacea.ec.europa.eu/hu/eurypedia/hungary/ertekeles-kozepiskolai-oktatasban-gimnazium-es-szakgimnazium)) | **KRÉTA** e-napló, in all schools from the 2018/19 school year ([Eurydice/OH](https://eurydice.eacea.ec.europa.eu/hu/national-education-systems/hungary/magyarorszgagertekeles-posztszekunder-oktatasban)) | **No** |

Schools average grades per subject with no credits, so the credit-weighted model does not apply. KRÉTA is a separate system run by eKRÉTA Informatikai Zrt. ([Telex, 2022](https://telex.hu/tech/2022/11/07/kreta-rendszer-e-naplo-kozoktatas-adathalasz-tamadas-adatszivargas-ekreta-informatikai-zrt)), although early press called it "Neptun KRÉTA" because of shared vendor origins ([Index, 2016](https://index.hu/tech/2016/09/16/e-naplo_kreta_kozoktatas_klik_sda_neptun)).

**Recommendation:** keep schools **out of scope** for GRADEIQ 1.0. They need a different data model and a different records system.

---

## 3. National rules (law and official guidance)

### 3.1 Grade scales
| Scale | Values | Source and confidence |
|---|---|---|
| Five-level | jeles (5), jó (4), közepes (3), elégséges (2), elégtelen (1) | Vhr. 56. § (7) a), as quoted in the [SZTE TVSZ](https://u-szeged.hu/szabalyzatok/tanulmanyi-240430) (document dated 29 Apr 2024). **Not read directly in the decree.** |
| Three-level | kiválóan megfelelt, megfelelt, nem felelt meg | Vhr. 56. § (7) b), same source. SZTE maps these to 5 / 3 / 1, and Semmelweis treats "megfelelt" as (3) ([SE TVSZ 4. § (3)](https://semmelweis.hu/jogigfoig/files/2026/05/SZMSZ_HKR_III_KONYV_III_2_RESZ_Tanulmanyi_es_Vizsgaszabalyzat_hatalyos_20260508-tol.pdf)). Whether the numbers come from the decree or from institutions is **unconfirmed**. |
| Institution-defined | Any system comparable with the above | Vhr. 56. § (7) c), as quoted by SZTE. |
| Passing | A credit is earned with at least elégséges (2), or megfelelt on the three-level scale. The credit value does not depend on the grade. | SE TVSZ 4. § (2)–(3) (read directly, in force from 8 May 2026); Vhr. 57. § (2) as quoted by SZTE. |

There is **no national percentage-to-grade table for higher education**. The 90/80/70/60 % table on [Wikipedia](https://en.wikipedia.org/wiki/Academic_grading_in_Hungary) is not official. Percentage bands appear at **course level**, for example a BME subject sheet using 87–100 jeles, 75–87 jó, 62–75 közepes, 50–62 elégséges ([BME GTK subject page](https://edu.gtk.bme.hu/local/tad/print.php?id=131)). The national percentage bands that do exist are for the school-leaving exam (érettségi), not university courses.

### 3.2 Averages defined nationally (Vhr. 57. § (3)–(4))
Wording as quoted in the [NKE TVSZ (in force from 1 Mar 2020)](https://www.uni-nke.hu/document/uni-nke-hu/Tanulm%C3%A1nyi_%C3%A9s_Vizsgaszab%C3%A1lyzat,_hat%C3%A1ly_2020.03.01-t%C5%91l.pdf) and the [Univet notice (Sept 2019)](https://univet.hu/wp-content/uploads/2019/09/%C3%81tsorol%C3%A1sr%C3%B3l-t%C3%A1j%C3%A9koztat%C3%B3_2019_szeptembert%C5%91l-%C3%A9rv%C3%A9nyes.pdf). BME documents also cite "Vhr. 57. § (4)" ([BME ÉHK, 2023/24](https://epiteszhk.bme.hu/document/2154/original/P%C3%A1ly%C3%A1zati-felh%C3%ADv%C3%A1s_P%C3%93T_vegleges-23-24_0.pdf)).

| Metric (HU) | English | Formula | Notes |
|---|---|---|---|
| Súlyozott tanulmányi átlag (STA) | Weighted study average | Σ(credit × grade) for **completed** courses ÷ Σ credits of **completed** courses | Per semester, or cumulative ("halmozott"). Fails are excluded because only completed courses count. |
| Kreditindex (KI) | Credit index | Σ(credit × grade) for completed courses ÷ **30** | 30 = standard credits per semester. |
| Korrigált kreditindex (KKI) | Corrected credit index | KI × (completed credits ÷ registered credits) | Penalises dropped or failed credits. |
| Összesített korrigált kreditindex (ÖKKI) | Cumulative corrected credit index | Same as KKI, using 30 per semester and all registered and completed credits over the whole period | Used for rankings, for example moving from self-funded to state-funded places. |

The decree **does not state a rounding rule** in any text I could see.

### 3.3 Other national context
- Students' state-scholarship status depends on credits and a minimum weighted average. The per-field minimums were once set in the decree's 10th annex. At SZTE they are now set in **TVSZ Annex 6** from 2022/23, for example 3.0 for social sciences and 2.75 for natural sciences ([SZTE GYTK page](https://pharm.u-szeged.hu/hallgatoknak/tanulmanyi-ugyek/teljesitmenyalapu)). Whether every institution now sets its own minimum is **unconfirmed**.
- When a subject is recognised (credit transfer), the decree says the grade obtained cannot be changed. This is quoted from 87/2015 by [Debrecen (2015)](https://internationaloffice.unideb.hu/sites/default/files/upload_documents/kari_feljegyzesek_es_javaslatok_20150505_segedlet.pdf), an old document whose paragraph number I could not confirm. Institutions still differ in practice: an SZTE faculty rule says its committee sets the grade of a recognised subject ([SZTE FOK](https://stoma.u-szeged.hu/karunk/kari-szabalyzatok-150409/szte-fok-kreditatviteli-220207)).

---

## 4. Institution inventory and Neptun coverage

### 4.1 How many institutions?
- The authoritative list of state-recognised institutions is **Annex 1 of the Higher Education Act (Nftv.)**, backed by the Educational Authority's register ([Nftv. on NJT](https://njt.jog.gov.hu/jogszabaly/2011-204-00-00)). I could not retrieve the full annex text in this session.
- The Hungarian Eurydice unit, which sits within the Educational Authority (last updated 18 July 2024), gives: non-state institutions 24 universities, 11 universities of applied sciences and 23 colleges; within those, 6 church universities, 1 church university of applied sciences and 19 church colleges; and state institutions 5 universities and 1 college ([Eurydice](https://eurydice.eacea.ec.europa.eu/hu/eurypedia/hungary/felsooktatasi-intezmenyek-tipusai)). My reading is that church institutions are a subset of non-state ones, giving **about 64 institutions**. The total is my interpretation, not a stated figure.
- **Needs confirmation:** the exact current list from Nftv. Annex 1 or the Educational Authority's register.

### 4.2 Neptun: what is confirmed
- **Vendor:** Campus Codeworks Zrt., renamed from SDA Informatika Zrt. on 18 February 2025 ([Telex, 5 June 2026](https://telex.hu/belfold/2026/06/05/neptun-tanulmanyi-rendszer-szolgaltatas-dijemeles-egyetemek-campus-codeworks)).
- **Market position:** the same Telex article calls Neptun practically a monopoly. The rival system ETR lost state support, and SZTE, described as the last ETR university, switched to Neptun in April 2017 ([Eduline](https://eduline.hu/felsooktatas/Lekapcsoltak_az_ETRt_a_Szegedi_Tudomanyegye_Q8NXBS)). This is press reporting, **not a complete official list**.

**Confirmed from the institution's own documents** (11):

| Institution | Evidence | Date |
|---|---|---|
| Semmelweis Egyetem | TVSZ refers to "NEPTUN EFTR" throughout ([TVSZ](https://semmelweis.hu/jogigfoig/files/2026/05/SZMSZ_HKR_III_KONYV_III_2_RESZ_Tanulmanyi_es_Vizsgaszabalyzat_hatalyos_20260508-tol.pdf)) | In force from 8 May 2026 |
| Debreceni Egyetem | Official Neptun web guide ([neptun.unideb.hu](https://neptun.unideb.hu/sites/default/files/inline-files/uj-hallgatoi-web-felhasznaloi-segedlet.pdf)) | 2025 |
| Szegedi Tudományegyetem | Averages read from "Tanulmányok / Tanulmányi átlagok" in Neptun ([SZTE](https://u-szeged.hu/oktig/fajlok/teljesitmenyalapu)) | Current page |
| Pécsi Tudományegyetem | Rector's instruction on Neptun data reporting ([PTE](https://adminisztracio.pte.hu/sites/adminisztracio.pte.hu/files/files/Adminisztracio/Szabalyzatok_utasitasok/Rektori_utasitas/2023/1_2023ru_neptun_adatszolgaltatas.pdf)) | 2023 |
| Pázmány Péter Katolikus Egyetem | Neptun usage regulation ([PPKE](https://ppke.hu/storage/tinymce/uploads/Neptun-Hasznalati-Szabalyzat_keresheto.pdf?u=1cm1BT)) | Undated |
| Magyar Testnevelési és Sporttudományi Egyetem | Neptun regulation ([TF](https://tf.hu/files/docs/jogi-igazgatosag/szenatus/20250828_Neptun_Szabalyzat.pdf)) | 28 Aug 2025 |
| Dunaújvárosi Egyetem | Student guide, section 1 "Neptun" ([DUE](https://www.uniduna.hu/images/202607/DUE_ltalnos_tanulmnyi_tjkoztat_2026v2.pdf)) | 2026 |
| Apor Vilmos Katolikus Főiskola | Neptun regulation ([AVKF](https://avkf.hu/wp-content/uploads/2026/05/neptun-egyseges-tanulmanyi-rendszer-szabalyzat_20260327-1-1.pdf)) | 27 Mar 2026 |
| Nemzeti Közszolgálati Egyetem | Faculty averages note ([NKE VTK](https://vtk.uni-nke.hu/document/vtk-uni-nke-hu/%C3%81ltal%C3%A1noss%C3%A1gban%20az%20%C3%A1tlagsz%C3%A1m%C3%ADt%C3%A1sr%C3%B3l.pdf)) | Undated |
| BME | Student-council documents referring to Neptun ([BME ÉHK](https://epiteszhk.bme.hu/document/258/original/ertelmezo_rendelkezesek_-_ehk_tajekoztato.pdf)) | Undated |
| Sapientia Szerzetesi Hittudományi Főiskola | Neptun regulation ([Sapientia](https://sapientia.hu/sites/default/files/dokumentumtar/2021-03/M10_-_Neptun.pdf)) | 2016 (**old**) |

**Reported by press only:** ELTE and Corvinus, through Neptun contracts reported by Telex in 2026.

**Coverage:** 11 confirmed from the institution's own documents, plus 2 from press reports, out of about 64. **Do not claim "all Hungarian institutions use Neptun."**

---

## 5. What institutions set: representative evidence

| Rule area | What I found | Source |
|---|---|---|
| **Grade values** | Vhr. scales are adopted. SZTE adds a two-level "aláírás" (signature) for non-credit items. | SZTE TVSZ (29 Apr 2024) |
| **Percentage thresholds** | Set per course in the subject requirements, for example BME GTK. No institution-wide table found. | [BME GTK](https://edu.gtk.bme.hu/local/tad/print.php?id=131) |
| **Credit-weighted averages** | Most quote Vhr. 57. §. Semmelweis ETK states KKI as (Σ credit×grade ÷ 30) × completed ÷ registered and directs students to Neptun → Tanulmányok → Tanulmányi átlagok. | [SE ETK, 2022](https://semmelweis.hu/etk/files/2022/05/Taj-mers.pdf) |
| **Other averages** | SZTE GYTK lists a "hagyományos átlag" (traditional average) that **includes fails** and uses course "weight" instead of credits. NKE VTK uses a scholarship index = Σ(credit×grade) ÷ **registered** credits. ELTE BTK uses a scholarship index with a programme multiplier. | [SZTE GYTK](https://pharm.u-szeged.hu/hallgatoknak/tanulmanyi-ugyek/atlagszamitas), [NKE VTK](https://vtk.uni-nke.hu/document/vtk-uni-nke-hu/%C3%81ltal%C3%A1noss%C3%A1gban%20az%20%C3%A1tlagsz%C3%A1m%C3%ADt%C3%A1sr%C3%B3l.pdf), [ELTE BTK](https://btk.elte.hu/dstore/document/6159/Osztondij_megallapitasanak_mutatoi.pdf) |
| **Failed courses** | Excluded from STA, KI and KKI by definition, but they still lower KKI through registered credits. Included in SZTE GYTK's traditional average. | As above |
| **Pass/fail courses** | Earn credit. Whether they enter averages depends on whether the institution gives "megfelelt" a number (SZTE: 5/3/1). **Unresolved per institution.** | SZTE TVSZ |
| **Recognised credits** | SZTE: recognised credits count toward credit thresholds but not toward the study average (TVSZ 6.9.c). SZTE GYTK lists recognised credits separately. | SZTE TVSZ, SZTE GYTK |
| **Retakes** | SZTE defines improvement exam (javítóvizsga), repeated improvement exam (ismétlő javítóvizsga), and a retaken passed exam where a fail counts as the first improvement attempt. Semmelweis distinguishes a CV course (exam-only, not a new registration) from an FM course (counts as re-registration). **Which grade enters the average was not stated in the parts I could read.** | SZTE TVSZ; [SE TVSZ 2. § (1) 7., 13.](https://semmelweis.hu/jogigfoig/files/2026/05/SZMSZ_HKR_III_KONYV_III_2_RESZ_Tanulmanyi_es_Vizsgaszabalyzat_hatalyos_20260508-tol.pdf) |
| **Withdrawn semester** | Semmelweis: if a semester is retroactively declared passive, that semester's results are deleted (SE TVSZ 15. § (5)). | SE TVSZ |
| **Rounding** | SZTE: two-semester threshold average to **2 decimals**; two-semester ÖKKI to **4 decimals**. Óbuda (YBL, 2014): KKI to 2 decimals. Semmelweis diploma bands 4.51–5.00 / 3.51–4.50 / 2.51–3.50 / 2.00–2.50 imply 2-decimal values. | [SZTE](https://u-szeged.hu/oktig/fajlok/teljesitmenyalapu), [ÓE YBL](https://ybl.uni-obuda.hu/wp-content/uploads/2023/06/33_2014_2015.-sz.-KT-hatarozathoz-kapcsolodo-eloterjesztes-2.pdf), [SE amendment 2022](https://semmelweis.hu/jogigfoig/files/2022/05/22_2022_1-sz-melleklet_SzMSz-mod.pdf) |
| **Faculty differences** | Semmelweis has faculty-specific diploma classification rules (TVSZ 49–52. §). SZTE lets faculty procedural rules (kari ügyrend) vary improvement-exam rules. BME's architecture faculty uses a "görgetett tanulmányi eredmény" (rolling result) in place of KKI for some applications. | SE TVSZ table of contents; SZTE TVSZ; [BME ÉHK](https://epiteszhk.bme.hu/document/2152/original/ERASMUS_egys%C3%A9ges-pontoz%C3%A1si-rendszer_23.pdf) |

**Conflict to check:** a BME student-council sheet writes ÖKKI as Σ(completed credit × grade) ÷ completed credits. That matches STA, not the Vhr. definition, and the formula may be cut off in the PDF ([BME ÉHK](https://epiteszhk.bme.hu/document/258/original/ertelmezo_rendelkezesek_-_ehk_tajekoztato.pdf)). Verify against the BME TVSZ before building a BME profile.

---

## 6. Worked example: one semester, four metrics

Registered courses: A (5 credits, grade 5), B (4 credits, grade 3), C (6 credits, grade 1, failed). Registered credits = 15. Completed credits = 9. Σ(credit × grade) for completed courses = 37. Computed with Python; rounding is half-up.

| Metric | Calculation | Result |
|---|---|---|
| STA | 37 ÷ 9 | 4.111… → **4.11** |
| KI | 37 ÷ 30 | 1.233… → **1.23** |
| KKI | 1.2333 × 9 ÷ 15 | **0.74** |
| Average including fails (SZTE GYTK-style, if weight = credit) | (25 + 12 + 6) ÷ 15 | 2.866… → **2.87** |

The same transcript produces four quite different "averages." This is why GRADEIQ must show **which metric and which rule profile** produced each number.

---

## 7. Getting a student's own data out of Neptun

| Route | What is verified | Needs confirmation | Privacy, security and maintenance |
|---|---|---|---|
| **Read the screens and enter manually** (Tanulmányok → Tanulmányi átlagok, completed subjects) | The screens exist and show the official averages (SZTE, SE ETK). | Exact fields per institution and in the new student web. | Safest: no credentials leave the student. The burden is typing, and typos are possible. |
| **Printable record in Neptun** | If an institution keeps no paper record book, its system **must** let the student access their record-extract data in printable form, and certify the course data free once per semester ([Vhr. 41. § (1) d)](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22), read directly). | The actual format (screen, PDF) at each institution. | The student downloads it and may upload it to GRADEIQ. PDF layouts vary, so parsing is brittle; prefer manual review. |
| **Official documents on request** | Mandatory documents include the credit certificate (kreditigazolás), record book or completion sheet, and record extract (törzslap-kivonat). A paper extract is issued on request after studies end ([Vhr. 35. §, 36. § (10)](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22)). | Fees and turnaround per institution. | Authoritative, but slow and paper or PDF. Good for verifying, poor for regular syncing. |
| **Table export (Excel/CSV) from Neptun** | **Not verified.** The 2025 Debrecen guide to the new student web describes no export, transcript printing or document download. | Ask the institution or Campus Codeworks whether student-side export exists. | If it exists, it is the best import route: a structured file the student controls. |
| **Official API or integration** | **None found.** The TF Neptun regulation (2025) lists transfers only to legal recipients (FIR, Nftv. Annex 3 bodies, ID-card issuer) and internal university services such as Moodle and Wi-Fi (§ 10). | Would require an agreement with the institution and the vendor. | High effort and a contract per institution. Not realistic for 1.0. |
| **Scraping or unofficial APIs using the student's password** | Not recommended. TF requires a two-factor app for Neptun login (§ 13 (1)). | — | Storing or relaying university credentials is a serious security and trust risk. It may breach institutional rules and breaks whenever the interface changes. **Avoid.** |
| **GDPR request** | Article 15 gives a right of access to one's data. Article 20 portability applies only to processing based on consent or contract by automated means, and **not** to processing for a public-interest task or official authority ([GDPR Art. 20](https://gdpr-text.com/en/read/article-20/); official text on [EUR-Lex](https://eur-lex.europa.eu/eli/reg/2016/679/oj)). | Universities process study data under statutory duties (Nftv. Annex 3), so Article 20 likely does not apply. **A lawyer or the institution's data protection officer must confirm.** | Slow, but yields a copy. Not a product integration. |
| **GRADEIQ manual entry plus CSV template import** | Fully under GRADEIQ's control. | — | No external dependency. Validate inputs, keep data minimal, and let users delete their data. |

---

## 8. Recommendations for GRADEIQ (not decisions)

1. **A configurable rule profile, not a hard-coded formula.** Each profile stores: the grade scale and how three-level grades map to numbers (or are excluded); which courses count per metric (fails, pass/fail, recognised); the retake policy (last attempt, best attempt, or all attempts); the divisor (completed credits, a fixed 30, or registered credits); and the rounding (decimals, half-up, rounding only at the end).
2. **A provenance label on every profile:** source URL, section, effective date, who verified it and when, and a status of *Verified*, *Draft* or *User-defined*. Show it next to every number.
3. **Ship a "Hungarian standard (Vhr. 57. §)" profile** labelled as the *legal definition*, plus fully user-editable copies. Add institution profiles **only after reading that institution's full current TVSZ**. Start with the owner's own institution.
4. **Built-in cross-check:** let the student type the averages Neptun shows (Tanulmányok → Tanulmányi átlagok). GRADEIQ then flags any mismatch, which tests the profile against reality.
5. **Data input for 1.0:** manual entry plus import from a GRADEIQ CSV template. Treat Neptun export as a later feature if an official export is confirmed. **Never ask for Neptun passwords.**
6. **Schema implications** (connects to the earlier schema review): store grades as `DECIMAL`, not `float`; model attempts in their own table to support retake policies; store the grade type (five-level, three-level or signature) and a recognised-credit flag; and hold rule profiles as data with an effective date.

---

## 9. Not verified / still needs confirmation

- **Vhr. 56. § (7) and 57. §:** wording taken from institutional quotations (SZTE 2024, NKE 2020, Univet 2019). The official NJT page truncated before these sections, and net.jogtar.hu blocks automated access. Verify on [NJT](https://njt.jog.gov.hu/jogszabaly/2015-87-20-22) manually.
- **Three-level numeric mapping (5/3/1):** whether it is national or institutional.
- **Any national rounding rule:** none found.
- **The exact current institution list and count:** Nftv. Annex 1.
- **Neptun use** at the roughly 51 institutions not confirmed above.
- **Student-side Excel/CSV export** in the new Neptun student web.
- **Retake rule (which grade counts)** at each representative institution. The relevant TVSZ sections were not reached in the parts I could read: Semmelweis 36–38. § and 43. §; Debrecen, ELTE, BME and Corvinus TVSZ (not read; the Debrecen faculty notice was unreachable because of URL length).
- **The BME ÖKKI formula conflict** (§5).
- **Whether all institutions now set their own minimum average** for keeping a state-funded place.
- **GDPR Article 20 applicability:** needs legal confirmation.

**Source-quality flags:** press sources (Telex, Eduline, Index) are used only for vendor and market context. Some institutional documents are old or undated: Sapientia 2016, Óbuda YBL 2014, Debrecen 2015, PPKE, NKE VTK and BME ÉHK undated. Wikipedia and smartcgpa.com are **not** used as evidence. gdpr-text.com is a secondary copy of the GDPR, and EUR-Lex is the official text. Most sources are Hungarian only.

---

## 10. Decisions needed from the owner

1. **Anchor institution and faculty:** which TVSZ should GRADEIQ verify first?
2. **Market scope for 1.0:** Hungarian higher education only, or keep the existing `us_4` scale as a second profile?
3. **Default metrics and retake policy:** which averages to show by default (STA, KKI, ÖKKI), and the default when a profile is silent.
4. **Import scope:** accept manual entry plus CSV for 1.0, with no Neptun integration?
5. **Outreach:** contact your study office (Tanulmányi Osztály) or Campus Codeworks about export or API options?

---

## 11. Paste-ready summary for the Main chat

> **GRADERULE research (31 Oct 2026), summary.** National law (87/2015 Vhr.) defines the five-level and three-level grade scales (quoted as 56. § (7)) and four averages (quoted as 57. § (3)–(4)): STA = Σ(credit×grade)/completed credits; KI = Σ(credit×grade)/30; KKI = KI × completed/registered; ÖKKI = cumulative KKI. Student records must store all four per semester (36. § (2), verified). There is **no national percentage table and no national rounding rule found**. Thresholds are set per course; fails, pass/fail and recognised credits, retakes and rounding vary by institution and faculty (examples: SZTE rounds to 2 and 4 decimals; SZTE GYTK has an average that includes fails; Semmelweis has faculty-specific diploma bands). Neptun use is confirmed from institutional documents for 11 of about 64 institutions (vendor: Campus Codeworks Zrt.). **No official student export or API was found**; the law requires a printable record and free certification once per semester (41. § (1) d)). **Recommendations (not decisions):** configurable rule profiles with provenance; a "Vhr. 57. § standard" profile plus verified institution profiles; a cross-check against Neptun-displayed averages; manual entry plus CSV import; never collect Neptun passwords; DECIMAL grades and an attempts table. Full report: `docs/GRADERULE.md` in Project Knowledge.
