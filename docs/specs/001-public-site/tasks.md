# 001 · Tasks

In order, one at a time. To close each one: green tests, and `code.md` and `STATUS.md` up to
date.

- [x] **T1 · Skeleton.** Entry point, Router, Controller, helpers and both languages. *(R10)*
      Done when: `/` answers in English, `/es` in Spanish, a made-up URL gives a 404, and the
      text test fails if a key is removed from one language.
- [x] **T2 · Visual base and logo.** Colours, typography, buttons and SVG logo. *(R1)*
      Done when: the user approves the logo next to the original.
- [x] **T3 · Fixed menu and footer.** *(R7, R6, R10)*
      Done when: the four criteria of R7 are met and the switch leads to the same page in the
      other language.
- [x] **T4 · Photos.** Find them, download them and note their licences. *(R11)*
      Done when: every photo in `public/img/` has its line in `photo-credits.md`.
- [x] **T5 · Home page.** Hero, services, how we work and contact, with the form drawn.
      *(R1, R2, R8)*
      Done when: at 375 px "Contact us" is visible without scrolling, and each service opens
      the form with its own option selected.
- [x] **T6 · Server validation and protection.** *(R4, R5, R6)*
      Done when: there is a test for every criterion of R4 and R5 that does not need MySQL.
- [x] **T7 · Live validation with JS.** *(R12)*
      Done when: its seven criteria are met, and PHP and JS pass the same cases.
- [x] **T8 · Store in MySQL.** The user creates the database in Workbench with the script and
      puts their password in `config/config.php`. *(R3, R4)*
      Done when: `tests/submit.php` finds the request in the table, and with MySQL badly
      configured the normal message is shown.
- [x] **T9 · Dynamic parts.** Fibre line, sections appearing, and menu marking the
      section. *(R9)*
      Done when: its five criteria are met, also without JS and with reduced motion.
- [x] **T10 · Privacy and legal information.** *(R6)*
      Done when: they exist in both languages and what is missing shows as `[PENDING]`.
- [x] **T12 · Change of audience.** Services, texts, form and table for fibre contractors, and
      the four bugs found by the first, partial review. *(R1, R2, R3, R7, R12)*
      Done when: `tests/submit.php` passes.
- [x] **T11 · Review.** The `reviewer` goes through every R and the security.
      Done when: `VERDICT: APPROVED`.

- [x] **T13 · HTTPS and headers.** *(R14)*
      Done when: the tests pass.
- [x] **T14 · Limit of the form.** *(R15)*
      Done when: `tests/submit.php` passes.

| R | Tasks | | R | Tasks |
|---|---|---|---|---|
| 1 | T2, T5 | | 7 | T3 |
| 2 | T5 | | 8 | T5 |
| 3 | T8 | | 9 | T9 |
| 4 | T6, T8 | | 10 | T1, T3 |
| 5 | T6 | | 11 | T4 |
| 6 | T3, T6, T10 | | 12 | T7 |
| 14 | T13 | | 15 | T14 |
