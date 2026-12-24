# Aegis Fibre Networks website

Website of Aegis Fibre Networks Ltd, a UK company that works for fibre contractors: duct rodding,
cabling, splicing and customer installations.

**Website:** https://aegisfibre.great-site.net/

**Try the private panel:** the link at the foot of the website opens a demo of it, with a button and
no password. Its data is made up and goes back to the start every hour, and a message sent
through the contact form shows up there until then. No email is sent.

## Features

**Public site**

- English and Spanish, designed for phones first
- Services, the way of working and a contact form, validated while typing and again on the server
- Privacy policy and legal information

**Private panel**

- Summary with charts: messages per month, jobs by status and most requested services, drawn in
  SVG with plain JavaScript from a JSON address, with tables when there is no JavaScript
- Messages received: status and delete
- Clients and their jobs: phases, notes, search and filters
- A message can be turned into a job, with its client

**Email notice**

- Each new message is notified by email, sent with a small SMTP client of its own, with no library
  (off in the demo)

**Demo mode**

- Switched on only by a file that the upload script writes; never by default

## Stack

- PHP 8.2 without a framework, MySQL 8 with PDO
- Plain HTML, CSS and JavaScript
- No composer, no npm and no build step

Only `public/` is meant to be reached from the browser. `app/` holds routes, controllers,
services, models and views.

## Database

```mermaid
erDiagram
    clients ||--o{ jobs : has
    contact_requests |o--o| jobs : "can become"
    jobs ||--o{ job_phases : ticks
    jobs ||--o{ job_notes : has

    contact_requests {
        int id PK
        string company
        string email
        enum service
        enum status
    }
    clients {
        int id PK
        string company
        string contact_name
    }
    jobs {
        int id PK
        int client_id FK
        int message_id FK, UK "optional"
        string title
        enum service
        date starts_on
        date ends_on
        enum status
        enum phase
    }
    job_phases {
        int job_id PK, FK
        enum phase PK
    }
    job_notes {
        int id PK
        int job_id FK
        text body
    }
```

Only the main columns are shown. Two more tables, `login_attempts` and `form_attempts`, limit
wrong passwords and repeated messages. The full definition is in [`sql/schema.sql`](sql/schema.sql).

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

Built with [Claude Code](https://claude.com/claude-code) using spec-driven development: spec,
plan and tasks, code with its tests, and review.

The project has three agents:

- **planner** writes the specs, the plans and the tasks
- **implementer** does one task, with its test and its explanation
- **reviewer** checks the result against the spec, and its security, without changing anything

## My role

I led the architecture, functional design, and quality assurance of the project under a Spec-Driven 
Development (SDD) approach. I defined the requirements and technical guidelines for Claude to generate 
the specifications and base code, subsequently auditing, validating, and refining the final implementation
to ensure everything functioned properly.

## Running it

1. Run `sql/schema.sql` as root in MySQL Workbench.
2. Copy `config/config.example.php` to `config/config.php` and write the generated password.
3. For the panel, run `php tools/panel-password.php`.
4. Optional: fill in the `mail` block of `config/config.php` to get the email notice.
5. Run `php -S localhost:8000 -t public` and open http://localhost:8000

## Tests

GitHub Actions runs the PHP tests, on PHP 8.2, and the JavaScript tests on every push and pull
request.

```bash
php tests/run.php      # PHP, no database needed
node --test            # JavaScript validation
php tests/submit.php   # whole trip against the database, leaves nothing behind
php tests/jobs.php     # the same for jobs and clients
```

## Credits

Photo authors and licences are in [`docs/brand/photo-credits.txt`](docs/brand/photo-credits.txt).
The font is Figtree, with its licence in `public/fonts/`. The name and logo belong to
Aegis Fibre Networks Ltd.
