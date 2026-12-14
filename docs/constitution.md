# Constitution — FibraWeb

Principles that no spec, plan or task may break. If one gets in the way, it is changed here
first, with the user.

1. **The spec rules.** Nothing is implemented unless it is in the approved spec. If a
   decision is missing, stop and ask.

2. **Nothing invented about the company.** Years of experience, certifications, reviews,
   prices and areas come from the user. Stock photos are allowed as illustration, never as
   the company's own work. Anything missing is marked `[PENDING: ...]` and noted in
   `STATUS.md`. A site with a `[PENDING]` is not published.

3. **Secure by default.**
   - SQL only in `app/models/`, always with prepared statements.
   - Everything printed goes through `e()`.
   - Every form that changes something carries a CSRF token.
   - Passwords with `password_hash()`. Keys only in `config/config.php`.
   - Validation happens on the server. JS validation is a convenience, not security.

4. **Customer data is looked after.** Ask for the minimum, with consent, and keep it out of
   logs, tests and git. Use made-up data for testing.

5. **Tests are the gate.** `C:/xampp/php/php.exe tests/run.php`, and `node --test` if there is
   JS to test, must be green before a task is done. A test is never fixed by lowering what
   it demands.

6. **Mobile first.** People look for an installer on their phone. Every screen is checked at
   375 px wide.

7. **Simple.** PHP, MySQL, CSS and JS with no dependencies. Adding one needs the user's OK
   first, explaining what it solves.

Language: the project is written in English. The site is in English and Spanish.
