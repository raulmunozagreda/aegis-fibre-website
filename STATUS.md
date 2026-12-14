# Status

Each feature with its tasks, and the decisions taken along the way.

## Features

**Spec 001 · public site and quote request** · [spec](docs/specs/001-public-site/spec.md) ·
[plan](docs/specs/001-public-site/plan.md) · [tasks](docs/specs/001-public-site/tasks.md) ·
[code explained](docs/specs/001-public-site/code.md)

- [x] T1 · Skeleton in English and Spanish
- [x] T2 · Visual base and logo
- [x] T3 · Fixed menu and footer
- [ ] T4 · Photos, with their credits
- [ ] T5 · Home page
- [ ] T6 · Server validation and protection
- [ ] T7 · Live validation with JS
- [ ] T8 · Store in MySQL
- [ ] T9 · Dynamic parts
- [ ] T10 · Privacy and legal information
- [ ] T11 · Review

## Decisions

- PHP without a framework and MySQL, with no dependencies.
- Claude writes the code and explains it in `code.md`. The user approves.
- The project is in English; the chat, in Spanish. The site is in both.
- Light harness: three agents, Claude Code only. An agent is launched only when it is worth it.
- Outside `htdocs`, with PHP's own server, so only `public/` is exposed.
- The form is validated live with JS and again in PHP, which is the one that protects.
- Stock photos with a free licence, never presented as the company's own work.
