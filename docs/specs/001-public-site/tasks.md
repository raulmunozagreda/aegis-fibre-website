# 001 · Tasks

Updated on 16/12/2026 to match what was built. The text added in this update has not been
approved by the user.

One at a time. To close each one: green tests, and `code.md` and `STATUS.md` up to date.

They are listed in the order they were done, so the numbers are not always consecutive. Numbers
never change: tests and `code.md` use them.

## First build (14/12/2026)

- [x] **T1 · Skeleton.** Entry point, Router, Controller, helpers and both languages. *(R10)*
      Done when: `/` answers in English, `/es` in Spanish, a made-up URL gives a 404, and the
      text test fails if a key is removed from one language.
- [x] **T2 · Visual base and logo.** Colours, typography, buttons and SVG logo. *(R1)*
      Done when: the user approves the logo next to the original.
- [x] **T3 · Fixed menu and footer.** *(R7, R6, R10)*
      Done when: the four criteria of R7 are met and the switch leads to the same page in the
      other language.
- [x] **T4 · Photos.** Find them, download them and note their licences. *(R11)*
      Done when: every photo in `public/img/photos/` has its line in `photo-credits.md`.
- [x] **T5 · Home page.** Hero, services, how we work and contact, with the form drawn.
      *(R1, R2, R8)*
      Done when: at 375 px "Contact us" is visible without scrolling, and each service opens
      the form with its own option selected.
- [x] **T6 · Server validation and protection.** *(R4, R5, R6)*
      Done when: there is a test for every criterion of R4 and R5 that does not need MySQL.
      The two criteria added to them on 16/12/2026 (too big, and kept after a bad token) have no
      test of their own.
- [x] **T7 · Live validation with JS.** *(R12)*
      Done when: its seven criteria are met, and PHP and JS pass the same cases.
      The screen reader criterion has not been tried with one.
- [x] **T8 · Store in MySQL.** The user creates the database in Workbench with the script and
      puts their password in `config/config.php`. *(R3, R4)*
      Done when: `tests/submit.php` finds the request in the table, and with MySQL badly
      configured the normal message is shown.
- [x] **T9 · Dynamic parts.** Fibre line, sections appearing, and menu marking the
      section. *(R9)* The line was later replaced (T16).
      Done when: its five criteria are met, also without JS and with reduced motion.
- [x] **T10 · Privacy and legal information.** *(R6)*
      Done when: they exist in both languages and what is missing shows as `[PENDING]`.
- [x] **T12 · Change of audience.** Services, texts, form and table for fibre contractors, and
      the four bugs found by the first, partial review. *(R1, R2, R3, R7, R12)*
      Done when: the local database has the new fields and `tests/submit.php` passes.
- [x] **T11 · Review.** Every R and the security.
      Done when: the review ends with `VERDICT: APPROVED`.
      Outcome: approved on 16/12/2026, in a second round. The first asked for fixes to the mobile
      menu, the packaging script and several statements in `code.md`. Still to be tried by hand:
      the screen reader and the animation. The call from the phone number, the form and the panel
      work on a mobile.

## Changes after the first build (14/12/2026)

- [x] **T15 · About us and company tone.** New section after the first screen, its link in the
      menu, and the texts rewritten in both languages. *(R13, R2, R10)*
      Done when: the section and its menu link are in both languages and the text tests pass.
- [x] **T16 · Look of the shield.** Its curved bands on the home and service photos, in place of
      the fibre line, with navy blocks and large headings. *(R1, R9)*
      Done when: the four photos have the bands, the home ones slide in, and the line is gone.
- [x] **T17 · Photos of rodding and splicing.** They replace those of the first two services, and
      are credited on the legal information page. *(R11)*
      Done when: both are in `photo-credits.md` and on the legal page, and the tests pass.
- [x] **T18 · Test version.** The script that prepares the upload, and the rules that protect the
      folders on the host. *(R16)*
      Done when: on the test host the pages and the form work, a message arrives complete in the
      database, and the protected folders cannot be opened.

## Later changes (16/12/2026)

- [x] **T13 · HTTPS and headers.** The redirect moves from the panel to the entry point, so it
      covers every page. HSTS and security headers from PHP. *(R14)*
      Done when: the two R14 tests in `tests/panel.test.php` pass.
- [x] **T14 · Limit of the form.** Table, service, notice and privacy text. *(R15)*
      Done when: `tests/submit.php` shows that the sixth message in an hour is not stored, the
      fifth is, and after an hour one can be sent again.

## Requirements and tasks

T11 reviews every R.

| R | Tasks | | R | Tasks |
|---|---|---|---|---|
| 1 | T2, T5, T12, T16 | | 9 | T9, T16 |
| 2 | T5, T12, T15 | | 10 | T1, T3, T15 |
| 3 | T8, T12 | | 11 | T4, T17 |
| 4 | T6, T8 | | 12 | T7, T12 |
| 5 | T6 | | 13 | T15 |
| 6 | T3, T6, T10 | | 14 | T13 |
| 7 | T3, T12 | | 15 | T14 |
| 8 | T5 | | 16 | T18 |
