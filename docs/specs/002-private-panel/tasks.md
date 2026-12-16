# 002 · Tasks

Updated on 16/12/2026 to match what was built. The text added in this update has not been
approved by the user.

- [x] **T1 · Login.** Table, password command, session, attempts and log out. *(R1, R6)*
      Done when: R1 and R6 pass their tests.
- [x] **T2 · List and message.** Filters, pages and the detail of each message. *(R2, R3, R7)*
      Done when: R2, R3 and R7 are met with real rows in the local database.
- [x] **T3 · Status and delete.** *(R4, R5, R6)*
      Done when: R4 and R5 are met, and the 12-month mark shows on an old row.
- [x] **T4 · Review and upload.** Security review, then the test version online. *(R1, R6)*
      Done when: the user logs in online and sees the test message.
      The security review found three issues, and they were fixed.

**From the user:** run `sql/003-panel.sql` in Workbench, create the password with the command
and upload `config/panel.php` to the `config` folder of the host.

The HTTPS redirect of the panel now covers the whole site (spec 001, T13).

## Requirements and tasks

| R | Tasks |
|---|---|
| 1 | T1, T4 |
| 2 | T2 |
| 3 | T2 |
| 4 | T3 |
| 5 | T3 |
| 6 | T1, T3, T4 |
| 7 | T2 |
