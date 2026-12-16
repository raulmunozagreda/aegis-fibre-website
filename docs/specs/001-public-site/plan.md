# 001 · Plan

**State:** approved by the user on 14/12/2026. Updated on 16/12/2026 to match what was built. The
text added in this update has not been approved by the user.

## How a request travels

```
browser → public/index.php → Router → Controller → Service → Model → MySQL
          headers, HTTPS,                  ↓
          session                         view
```

## Routes

| Page | English | Spanish |
|---|---|---|
| Home | `/` | `/es` |
| Send the form (POST) | `/contact` | `/es/contacto` |
| Same address with GET: back to the form | `/contact` | `/es/contacto` |
| Confirmation | `/thank-you` | `/es/gracias` |
| Privacy | `/privacy` | `/es/privacidad` |
| Legal information | `/legal` | `/es/legal` |

Any other address gives the "not found" page. The routes of the panel are in the plan of spec 002.

## The form, in order

| Case | Answer | R |
|---|---|---|
| The trap field is filled in | the confirmation page, nothing stored | 5 |
| Too big for PHP, which empties it | notice (413) | 4 |
| No valid CSRF token | notice, what was typed kept (403) | 5 |
| Mistakes | the home page with the messages and what was typed (422) | 4 |
| Over the limit | notice with the phone number (429) | 15 |
| The database fails | notice with the phone number (503) | 4 |
| Stored | redirect to the confirmation (303), so reloading does not repeat it | 3 |

## Files

| File | What it does | R |
|---|---|---|
| `public/index.php` | entry point: headers, HTTPS redirect, session, routing | all, 14 |
| `public/.htaccess` | for Apache: what is not a file goes to the app; headers on files that are not PHP; JS always checked again | 12, 14, 16 |
| `app/bootstrap.php` | loads the helpers, and each class when first used | all |
| `app/routes.php` | pages and their URLs | 10 |
| `app/core/Router.php`, `Controller.php`, `Database.php` | routing, base controller and database connection | all |
| `app/core/helpers.php` | `e()`, `t()`, `url()`, CSRF, HTTPS and headers, phone links | 1, 5, 8, 10, 14 |
| `app/lang/en.php`, `es.php` | every text, also the working area and "About us" | 8, 10, 13 |
| `config/company.php` | name, phone, email, registration, office, VAT number and address of the site | 1, 6, 8, 14 |
| `config/config.example.php` | template of the database settings. The real `config.php` is not in git | 3 |
| `app/controllers/PageController.php` | home, confirmation, legal pages and "not found" | 1, 2, 6, 10 |
| `app/controllers/ContactController.php` | receives the form | 3, 4, 5, 15 |
| `app/services/ContactValidator.php` | form rules, without a database | 4, 6 |
| `app/services/FormLimit.php` | 5 messages an hour | 15 |
| `app/models/ContactRequest.php` | SQL of the messages | 3 |
| `app/models/FormAttempt.php` | SQL of the limit | 15 |
| `app/views/layout.php`, `partials/`, `pages/` | shared layout, menu, footer, form, bands, home by sections and the other pages | 1, 2, 6–11, 13 |
| `public/css/style.css` | styles | 1, 7, 9, 12 |
| `public/js/menu.js` | mobile menu; any link of the header closes it | 7 |
| `public/js/animations.js` | sections that appear, and the marked section | 9 |
| `public/js/validation.js` | form rules in JS, pure functions | 12 |
| `public/js/form.js` | listens to the fields and paints the errors | 12 |
| `public/img/` | logo and shield in SVG, on light and on navy; the photos | 1, 2, 7, 11 |
| `public/fonts/` | Figtree and its licence | 1 |
| `sql/schema.sql` | the database from scratch, with its user | 3, 15 |
| `sql/004-form-limit.sql` | adds the table of the limit to a database that already exists | 15 |
| `deploy/package.php`, `deploy/root.htaccess` | the test version | 16 |
| `docs/brand/photo-credits.md` | author, link and licence | 11 |
| `tests/` | see Testing | all |

## Database

### `contact_requests`

| Column | Type | Note |
|---|---|---|
| `id` | INT UNSIGNED, auto-increment | primary key |
| `company` | VARCHAR(100) | |
| `name` | VARCHAR(100) | person to talk to |
| `phone` | VARCHAR(20) | text: it holds `+44` and leading zeros |
| `email` | VARCHAR(255) | |
| `service` | ENUM('ducts','cabling','installs','several') | |
| `message` | TEXT NULL | 1000 characters at most, checked in PHP |
| `language` | ENUM('en','es') | to know which language to reply in |
| `status` | ENUM('new','contacted','closed') | starts as `new`; changed from the panel |
| `privacy_accepted_at` | DATETIME | when they accepted |
| `created_at` | DATETIME | now, by default |

Every column but `message` is NOT NULL. Dates are stored in UTC.

### `form_attempts`

| Column | Type | Note |
|---|---|---|
| `id` | INT UNSIGNED, auto-increment | primary key |
| `ip` | VARCHAR(45) | 45 holds the longest IPv6 address |
| `created_at` | DATETIME | now, by default |

Index on (`ip`, `created_at`). Rows older than an hour are deleted the next time a valid form
arrives.

The third table, `login_attempts`, belongs to spec 002.

### User of the site

| Table | Permissions of `aegis_web` |
|---|---|
| `contact_requests` | SELECT, INSERT, DELETE, and UPDATE only on `status` |
| `login_attempts`, `form_attempts` | SELECT, INSERT, DELETE |

Changing the status and deleting are for the panel. A free host usually gives a single user with
every permission.

## Look

- It comes from the logo: navy for headings and backgrounds, teal for the accents, and the
  off-white of its background. `--teal-dark` exists so that white text on it can be read.
- The curved bands of the shield are the sign of the site: one SVG drawing on the home photo and
  on the three service photos. It stretches to each size, and is turned, not mirrored, for the
  other side. Only the ones on the home photo move.
- The shield also appears, very large, behind "How we work", and the facts of "About us" have an
  edge in its colours.
- The original logo is a 639 px JPG with a background. It was redrawn as SVG, which stays sharp
  at any size, and the user approved it.

## Decisions

| R | Decision | Rejected | Why |
|---|---|---|---|
| 10 | English at `/`, Spanish at `/es` | Language kept in the session | Each language has its own link, and search engines find both |
| 10 | Texts in two PHP files | Texts in the database | Simpler, and a test sees if one is missing |
| 4, 12 | Validate twice, in JS and PHP | JS only | JS helps the user, but anyone can skip it. PHP protects the database |
| 12 | Error messages only in `app/lang/` | Repeating them in the JS | The view hands them over in `data-` attributes: one text, one place |
| 12 | An error shown on leaving a field waits for the mouse to be released | Showing it at once | The form moved and the click on the button was lost |
| 9 | Animate with CSS and `IntersectionObserver` | Libraries such as GSAP | No dependencies, and more than enough here |
| 9 | Bands of the shield on the photos | A fibre line drawn over the home photo | Chosen by the user |
| 9 | Mark the menu by the last section past a line near the top | The section crossing the middle | On tall windows a short section never got there |
| 13 | "About us" as numbered texts in `app/lang/` | Written in the view | Both languages stay equal, and a fact is added without touching the view |
| 11 | Two CC BY photos of rodding and splicing, credited on the legal page | The first photos of those services | They show the work itself |
| 3 | A MySQL user with only what the site and panel need | `root` | Whoever gets in through the site cannot rewrite messages or reach other databases |
| 1 | Fonts stored on the site | Google Fonts | Visitor data is not sent to third parties |
| 14 | Redirect and headers from PHP, in `public/index.php` | Only `.htaccess` | Not every host has the Apache module, and PHP can be tested |
| 14 | `.htaccess` adds headers only to files that are not PHP | To everything | Pages already have them from PHP, and on some hosts each one arrived twice |
| 14 | Host of the redirect taken from `company.php` | The `Host` header | The visitor writes that header |
| 14 | 308 | 301 | A POST stays a POST |
| 15 | Attempts in a table of their own, by address | A count in the session | A bot can drop the cookie and start again |
| 15 | The address apart from the message | A column in `contact_requests` | It is only needed for an hour |
| 15 | Written down before counting | Counting first | Messages sent at the same time see each other |
| 15 | With IPv6, only the first half of the address counts | The whole address | A home connection has millions of them |
| 15 | If the check fails, the message goes through | Refusing it, as the login does | Losing a customer is worse than some spam |

## Test version

`deploy/package.php` takes the address of the site and makes `dist/` (R16):

- `dist/htdocs/`: `public/`, `app/`, the template of the settings and `company.php` with that
  address. `deploy/root.htaccess` sends every request into `public/`, and `app/` and `config/`
  also refuse access by themselves.
- It tells search engines not to list the site. `--public` leaves that out, and refuses while a
  text in `app/lang/` has `[PENDING` or a detail in `config/company.php` is `null`.
- `dist/tables.sql`: the tables of `sql/schema.sql`, created only if missing, with a collation
  that MySQL and MariaDB both have.
- No password is included: the user puts `config/config.php` and `config/panel.php` on the host.

## Testing

- `tests/run.php` runs every `tests/*.test.php`, without MySQL:
  - `app.test.php`: routes, texts in both languages, every page, the selected service, photo
    credits, legal details and helpers.
  - `form.test.php`: the shared cases, a huge field, and the form over HTTP against a server whose
    database does not exist (R4, R5, R6, R10).
  - `rules.test.php`: SQL only in the models, views that escape, `config.php` out of git, and the
    headers of `.htaccess` kept off PHP pages (read from the file, without Apache).
  - `package.test.php`: `deploy/package.php` on a throwaway copy: what stops a public version
    (R16).
  - `panel.test.php`: spec 002, and two tests of R14.
- With `node --test`:
  - `tests/validation.test.mjs`: same JSON cases as the PHP test (`tests/form-cases.json`). If the
    two validations drift apart, one of them fails.
  - `tests/menu.test.mjs`: a link of the header closes the mobile menu (R7).
- `tests/submit.php`, run by hand because it needs MySQL: sends a made-up message, checks the row,
  goes through the panel, checks the limits and deletes what it wrote. R3 and the limit of R15 are
  only tested here.
- Among what no automatic test covers: the button visible without scrolling (R1), the notice for a
  submission that is too big (R4), what is kept after a bad token (R5), the links to the legal and
  privacy pages (R6), the menu apart from closing on a chosen link (R7), the contact section (R8),
  the effects of the page (R9), the links between languages for search engines (R10), what
  `form.js` does on the page (R12), "About us" (R13), the message received when the limit cannot
  be checked (R15), and, of R16, what the browser can reach on the host and that no password is in
  the package.
- The look is checked with screenshots in headless Chrome, at phone and desktop widths.
