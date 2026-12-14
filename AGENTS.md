# AGENTS.md — FibraWeb

Website of **Aegis Fibre Networks Ltd**, a UK-registered company that does fibre
work for fibre contractors: TRR, A55, cabling, splicing and customer installations. It does not
work for households or give quotes. FibraWeb is only the folder name.
Logo: `docs/brand/original-logo.jpg`.

Read [`docs/constitution.md`](docs/constitution.md) before touching code. If anything here
contradicts it, the constitution wins.

## Language

- **Chat with the user: Spanish.**
- **Everything in the project: English.** Code, comments, tables, tests, docs, commits.
- **The site itself: English and Spanish.** British spelling ("fibre", not "fiber").

## Stack

PHP 8.2 without a framework, MySQL 8 with PDO, plain HTML/CSS/JS. No composer, no npm, no
build. Node is only used for the hooks in `.claude/` and to test the JS.

## Commands

```bash
C:/xampp/php/php.exe -S localhost:8000 -t public   # run: http://localhost:8000
C:/xampp/php/php.exe tests/run.php                 # PHP tests: the gate
node --test                                        # JS tests (*.test.mjs), once there are any
```

`C:/xampp/php/php.exe tests/submit.php` sends a made-up message to the real database, manages it in
the panel and deletes it. Run it by hand when the form, the panel or the tables change.

`C:/xampp/php/php.exe tools/panel-password.php` creates the password of the panel. **Only the user
runs it.**

MySQL is the Windows service `MySQL80` (port 3306), the one Workbench uses. **Do not start
XAMPP's MySQL**: it is MariaDB and fights for the same port.

## Structure

Only `public/` can be reached from the browser. Whatever does not exist yet is created by the
task that needs it.

```
public/           index.php (entry point), css, js, img, fonts
app/routes.php    every page with its URL in each language
app/core/         Router, Controller, Database, helpers (e(), t(), url(), csrfField())
app/controllers/  receive the request, call the service, return the view
app/services/     business rules and validation
app/models/       ALL the SQL
app/views/        PHP templates
app/lang/         en.php and es.php: every visible text
config/           company.php and config.example.php in git · config.php and panel.php with keys, not in git
sql/              schema.sql (from scratch) and numbered files with each later change
tools/            commands for the user, not uploaded to the host
deploy/           package.php makes dist/, the folder that is uploaded to the host
tests/            *.test.php and *.test.mjs
docs/specs/       one folder per feature
```

## Conventions

- Views print data with `<?= e($value) ?>`. `tests/rules.test.php` fails otherwise.
- No visible text is written in a view: it goes in `app/lang/` and is printed with
  `e(t('key'))`.
- Mobile-first CSS. Colours and sizes live in variables in `:root`.
- Comments say why, not what.

## Workflow

```
spec → user approves → plan and tasks → user approves
     → one task at a time, with tests → review → done
```

| Agent | What it does | Where it writes |
|---|---|---|
| `planner` | spec, plan and tasks | only `docs/specs/` |
| `implementer` | ONE task, with its test and explanation | code, tests, `docs/specs/` |
| `reviewer` | checks the spec point by point, and security | nothing |

Every task ends with its explanation in the spec's `code.md`.

The main session coordinates and talks to the user. **Do small work directly and launch an agent only when it is worth it**, such as the final
review. Agents do not see the conversation, so give them the request, the decisions and the
paths to read. A small change (a text, a colour) is done directly, without a spec.

## Git

The user has approved a local commit each time a task closes, without asking (14/12/2026).
**Pushing to GitHub always needs their OK.**

## STATUS.md

It is the user's board: they open it to see what is going on and what is missing. Update it
**as you go**, not at the end: when a task starts, when it closes and when something is left
pending. A hook checks it at the end of every turn.

- It must make sense without having seen the conversation.
- About 80 lines at most. Details go in the spec; here, the summary and the link.
- No passwords or customer data.
