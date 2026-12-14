# 002 · Plan

**State:** approved by the user on 14/12/2026.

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
| `app/core/PrivateController.php` | what the login and the panel share: HTTPS, no copies, failures | 6 |
| `app/controllers/LoginController.php` | log in and out | 1 |
| `app/controllers/PanelController.php` | list, message, status and delete. Its constructor asks for the session, so no page can forget it | 1–6 |
| `app/services/Auth.php` | password, session, 30 minutes, attempts | 1 |
| `app/models/LoginAttempt.php` | SQL of the attempts | 1 |
| `app/models/ContactRequest.php` | adds reading, counting, status and deleting | 2–5 |
| `app/views/panel-layout.php`, `app/views/pages/panel/` | views, without the public menu | 2–5, 7 |
| `public/css/panel.css` | styles, only loaded in the panel | 7 |
| `tools/panel-password.php` | the user types a password and gets its hash. Outside `public/` and not uploaded | 1 |
| `sql/003-panel.sql` | change for a database that already exists | 1, 4, 5 |

## Database

New table `login_attempts`: `id`, `ip` VARCHAR(45), `created_at`, with an index on both. Rows
older than one day are deleted at each login.

The local user `aegis_web` gets `UPDATE` only on the column `status`, and `DELETE`, on
`contact_requests`; and `SELECT`, `INSERT`, `DELETE` on `login_attempts`. On the host there is a
single user with every permission.

## Decisions

| Decision | Rejected | Why |
|---|---|---|
| Password hash in `config/panel.php`, made by the command | A `users` table | One user. Nothing to register, and reading the database gives no way in |
| A file of its own for the hash | Inside `config.php`, as first planned | Nothing to paste by hand, and the database password is not touched |
| Attempts counted by address | One count for everybody | Otherwise anyone could lock the owner out by failing on purpose |
| Password of 12 characters or more | Codes by email or phone | The free host may not send email |
| New session number at login | Keeping the visitor's | Someone who knew the old number would be inside too (session fixation) |
| Delete from the panel | Deleting alone after 12 months | What became a job may have to be kept |

## Testing

- `tests/panel.test.php`: every panel page without a session leads to the login; password,
  expiry and attempts; CSRF; every route in both languages.
- `tests/submit.php` also logs in with a test password, reads, changes and deletes its own row.
- Screenshots at 375 and 1280 px with headless Chrome.
- Online, with made-up data, after the user has run the SQL and pasted the hash.
