# 002 · Plan

**State:** approved by the user on 14/12/2026. Updated on 16/12/2026 to match what was built. The
text added in this update has not been approved by the user.

## Routes

| Page | English | Spanish |
|---|---|---|
| List (`?status=`, `?p=`) | `/panel` | `/es/panel` |
| Log in (GET and POST) | `/panel/login` | `/es/panel/entrar` |
| Log out (POST) | `/panel/logout` | `/es/panel/salir` |
| One message (`?id=`) | `/panel/message` | `/es/panel/mensaje` |
| Change status (POST) | `/panel/status` | `/es/panel/estado` |
| Delete (GET asks, POST deletes) | `/panel/delete` | `/es/panel/borrar` |

Addresses only carry the number of the message, never the contractor's details.

## Files

| File | What it does | R |
|---|---|---|
| `public/index.php` | session cookie and its 30 minutes of life. Also the HTTPS redirect of every page (spec 001, R14) | 1, 6 |
| `app/routes.php` | the addresses of the panel | 1–7 |
| `app/core/PrivateController.php` | what the login and the panel share: no copies, not listed, one-time notices, failures | 6 |
| `app/controllers/LoginController.php` | log in and out | 1 |
| `app/controllers/PanelController.php` | list, message, status and delete. Its constructor asks for the session, so no page can forget it | 1–6 |
| `app/services/Auth.php` | password, session, 30 minutes, attempts and which addresses count as one | 1 |
| `app/models/LoginAttempt.php` | SQL of the attempts | 1 |
| `app/models/ContactRequest.php` | adds reading, counting, status and deleting | 2–5 |
| `app/core/helpers.php` | statuses, London time, safe email link, addresses with parameters, where the files with keys are | 2, 3, 6 |
| `app/core/Database.php` | every date stored in UTC | 2, 3, 5 |
| `app/views/panel-layout.php`, `app/views/pages/panel/` | log in, list, message, delete and error, without the public menu | 1–7 |
| `app/lang/en.php`, `es.php` | the texts of the panel | 7 |
| `public/css/panel.css` | styles, only loaded in the panel | 7 |
| `tools/panel-password.php` | the user types a password twice and its hash is saved in `config/panel.php`. Outside `public/` and not uploaded | 1 |
| `sql/schema.sql` | a new database already has the table and permissions | 1, 4, 5 |
| `sql/003-panel.sql` | the change for a database that already exists | 1, 4, 5 |

## Database

The panel reads and changes `contact_requests` (plan of spec 001).

New table `login_attempts`:

| Column | Type | Note |
|---|---|---|
| `id` | INT UNSIGNED, auto-increment | primary key |
| `ip` | VARCHAR(45) | with IPv6, only the first half is kept |
| `created_at` | DATETIME | now, by default |

Index on (`ip`, `created_at`). Rows older than one day are deleted at each attempt to log in.

The local user `aegis_web` gets `UPDATE` only on the column `status`, and `DELETE`, on
`contact_requests`; and `SELECT`, `INSERT`, `DELETE` on `login_attempts`. On the host there is a
single user with every permission.

## Decisions

| R | Decision | Rejected | Why |
|---|---|---|---|
| 1 | Password hash in `config/panel.php`, made by the command | A `users` table | One user. Nothing to register, and reading the database gives no way in |
| 1 | A file of its own for the hash | Inside `config.php`, as first planned | Nothing to paste by hand, and the database password is not touched |
| 1 | Attempts counted by address | One count for everybody | Otherwise anyone could lock the owner out by failing on purpose |
| 1 | With IPv6, only the first half of the address counts | The whole address | A home connection has millions of them |
| 1 | The attempt written down before checking the password | After checking it | Attempts sent at the same time would all find the count at zero |
| 1 | The 15 minutes count from the last attempt, and refused ones do not count | From the first one | A block always lasts 15 minutes |
| 1 | Password of 12 to 72 characters, without accents | Codes by email or phone | The free host may not send email. The console changes accents, and bcrypt ignores past 72 |
| 1 | New session number at login | Keeping the visitor's | Someone who knew the old number would be inside too (session fixation) |
| 1 | The session keeps a mark made from the hash | Sessions that survive a new password | Changing the password closes them |
| 1 | PHP keeps sessions for 30 minutes | Its default | It may delete them after 24 |
| 2 | Dates stored in UTC, shown in London time | The clock of the host | The host is in another country |
| 3 | The address of the `mailto:` link is encoded | Only `e()` | With a `?` it could add a hidden recipient |
| 5 | Delete from the panel | Deleting alone after 12 months | What became a job may have to be kept |

## Testing

- `tests/panel.test.php`, without MySQL: every panel page without a session leads to the login;
  expiry, password change and no password; CSRF; no copies and not listed; no public link; safe
  email link; London time; texts. The page shown when something fails (R6) has no automatic test.
- `tests/submit.php` also logs in with a test password, reads, changes and deletes its own
  message, and checks the limit and length of the block.
- Screenshots at 375 and 1280 px with headless Chrome.
- Online, with made-up data, once the host has the tables and `config/panel.php`.
