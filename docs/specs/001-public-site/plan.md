# 001 · Plan

**State:** approved by the user on 14/12/2026.

## How a request travels

```
browser → public/index.php → Router → Controller → Service → Model → MySQL
                                           ↓
                                          view
```

## Routes

| Page | English | Spanish |
|---|---|---|
| Home | `/` | `/es` |
| Send the form (POST) | `/contact` | `/es/contacto` |
| Confirmation | `/thank-you` | `/es/gracias` |
| Privacy | `/privacy` | `/es/privacidad` |
| Legal information | `/legal` | `/es/legal` |

A valid submission redirects to the confirmation, so reloading does not repeat it. With
errors, the home page is shown again with what was typed and the messages.

## Files

| File | What it does | R |
|---|---|---|
| `public/index.php` | entry point and session | all |
| `app/routes.php` | pages and their URLs | 10 |
| `app/core/Router.php`, `Controller.php`, `Database.php` | routing, base controller and database connection | all |
| `app/core/helpers.php` | `e()`, `t()`, `url()`, `csrfField()` | 5, 10 |
| `app/lang/en.php`, `es.php` | every text | 10 |
| `config/company.php` | phone, email, area and legal details, in one place | 1, 6, 8 |
| `app/controllers/PageController.php` | home, confirmation and legal pages | 1, 2, 6 |
| `app/controllers/ContactController.php` | receives the form | 3, 4, 5 |
| `app/services/ContactValidator.php` | form rules, without a database | 4, 6 |
| `app/models/ContactRequest.php` | the `INSERT` | 3 |
| `app/views/` | shared layout, home by sections, legal pages | 1, 2, 7, 8 |
| `public/css/style.css` | styles | 1, 7 |
| `public/js/menu.js`, `animations.js` | menu and dynamic parts | 7, 9 |
| `public/js/validation.js` | form rules in JS, pure functions | 12 |
| `public/js/form.js` | listens to the fields and paints the errors | 12 |
| `tests/form-cases.json` | good and bad values, to test PHP and JS | 4, 12 |
| `sql/schema.sql` | the database from scratch | 3 |
| `docs/brand/photo-credits.md` | author, link and licence | 11 |

## Table `contact_requests`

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
| `status` | ENUM('new','contacted','closed') | starts as `new`; the panel will use it |
| `privacy_accepted_at` | DATETIME | when they accepted |
| `created_at` | DATETIME | now, by default |

## Look

- It comes from the logo: navy for headings and backgrounds, teal for the fibre and accents,
  and the off-white of its background. Text contrast is checked on every colour.
- The line on the home page echoes the bands of the shield: from the street to the house.
- The original logo is a 639 px JPG with a background. It is redrawn as SVG, which stays sharp
  at any size. The user approves it before it is final.

## Decisions

| Decision | Rejected | Why |
|---|---|---|
| English at `/`, Spanish at `/es` | Language kept in the session | Each language has its own link, and Google finds both |
| Texts in two PHP files | Texts in the database | Simpler, and a test sees if one is missing |
| Validate twice, in JS and PHP | JS only | JS helps the user, but anyone can skip it. PHP protects the database |
| Error messages only in `app/lang/` | Repeating them in the JS | The view hands them over in `data-` attributes: one text, one place |
| Animate with CSS and `IntersectionObserver` | Libraries such as GSAP | No dependencies, and more than enough here |
| MySQL user with only `SELECT` and `INSERT` | `root` | If someone gets in through the site, they cannot delete anything |
| Fonts stored on the site | Google Fonts | Visitor data is not sent to third parties |

## Testing

- `tests/*.test.php`: routes, texts in both languages, validation, CSRF and escaping.
- `tests/validation.test.mjs`, with `node --test`: same JSON cases as the PHP test. If the two
  validations drift apart, one of them fails.
- `tests/submit.php`, separate because it needs MySQL: sends a made-up request to the local
  server, finds it in the table and says how to delete it.
- Screenshots at 375 and 1280 px with headless Chrome.
