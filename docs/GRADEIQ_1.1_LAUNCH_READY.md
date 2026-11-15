# GRADEIQ 1.1 — Launch-ready

Created 2026-11-15. GRADEIQ 1.1 is **launch-ready**: hosted online, so real students can use it safely. It starts after GRADEIQ 1.0 (thesis-ready, `GRADEIQ_1.0_THESIS_READY.md`) is finished, so hosting can never delay the thesis.

- Nothing here is started.
- Features for later versions stay in `PLANS.md`.
- Hosting means real students, real emails and real passwords. Everything below protects them.

**Status:** ✅ Done · ⏳ Decision needed · ⬜ To do

## To do

| ID | Item | Why | Status |
|---|---|---|---|
| LR-01 | **Hosting:** a server, a domain, **HTTPS**, a production database (replacing `gradeiq_test`, the working database until now, D-07); settings and passwords kept outside the website folder | Students need to reach it; HTTPS keeps passwords from being read on the way | ⏳ Where to host |
| LR-02 | **CSRF tokens** on every form (S-10) | Stops another website from submitting forms as a logged-in student | ⬜ |
| LR-03 | **Limit login attempts** | Stops password guessing | ⬜ |
| LR-04 | **Session timeout** (PL-01) | A forgotten login on a shared computer ends by itself | ⬜ |
| LR-05 | **Errors written to a log, never shown**; `display_errors` off | Error details help attackers (follows S-14 in 1.0) | ⬜ |
| ~~LR-06~~ | *Moved to 1.0: "Forgot password?" is built after the Grade Engine (TR-11). At hosting, check that it sends email from the server* | — | — |
| LR-07 | **GDPR:** privacy notice, **Delete my account**, export my data | Hungary is in the EU; GRADEIQ stores emails | ⬜ |
| LR-08 | **Automatic daily database backups**, with a tested restore | A server failure must not lose students' data | ⬜ |
| LR-09 | **"Not an official figure" disclaimer** and terms of use | The official average is always the university's (Neptun) | ⬜ |
| LR-10 | **Testing on real phones:** iPhone (Safari) and Android | Students mostly use phones | ⬜ |
| LR-11 | **Interface language:** Hungarian, English, or both? | Depends on who the users are | ⏳ Open question |

## Done

Nothing yet.
