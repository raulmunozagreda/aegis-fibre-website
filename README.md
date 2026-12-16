# Aegis Fibre Networks website

Website of Aegis Fibre Networks Ltd, a UK company that works for fibre contractors: duct rodding,
cabling, splicing and customer installations. It has a public site in English and Spanish, a
contact form, and a private panel to manage the messages received.

## Stack

- PHP 8.2 without a framework, MySQL 8 with PDO
- Plain HTML, CSS and JavaScript
- No composer, no npm and no build step

Only `public/` is meant to be reached from the browser. `app/` holds routes, controllers,
services, models and views.

## Security

- SQL only in `app/models/`, with prepared statements
- Everything printed is escaped; a test fails if a view prints without it
- CSRF token on every form that changes something, and a trap field against simple bots
- Validation on the server; the JavaScript one is only a convenience, and both run the same cases
- Private panel: hashed password, limit of attempts, new session number on login, 30 minutes of
  inactivity
- Limit of 5 contact messages an hour per connection
- HTTPS redirect, HSTS, and headers against framing and type guessing
- Database user with only the permissions it needs (on a local or own server)
- Passwords and keys are not in git

## How it was built

It was built with [Claude Code](https://claude.com/claude-code) using spec-driven development:
spec, approval, plan and tasks, approval, one task at a time with its tests, and a review.

Three agents split the work:

- **planner** writes the spec, the plan and the tasks
- **implementer** does one task, with its test and its explanation
- **reviewer** checks the result against the spec, and its security, without changing anything

I defined the requirements and reviewed each task; Claude wrote the code and explained it. The
specs and those explanations are in [`docs/specs/`](docs/specs/), the rules in
[`docs/constitution.md`](docs/constitution.md) and the agents in
[`.claude/agents/`](.claude/agents/).

## Running it

1. Run `sql/schema.sql` as root in MySQL Workbench.
2. Copy `config/config.example.php` to `config/config.php` and write the generated password.
3. For the panel, run `php tools/panel-password.php`.
4. Run `php -S localhost:8000 -t public` and open http://localhost:8000

## Tests

```bash
php tests/run.php      # PHP, no database needed
node --test            # JavaScript validation
php tests/submit.php   # whole trip against the database, leaves nothing behind
```

## Credits

Photo authors and licences are in [`docs/brand/photo-credits.md`](docs/brand/photo-credits.md).
The font is Figtree, with its licence in `public/fonts/`. The name and logo belong to
Aegis Fibre Networks Ltd.
