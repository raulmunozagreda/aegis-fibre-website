# Status

Each feature with its tasks, and the decisions taken along the way.

## Features

**Spec 001 · public site and contact form** · [spec](docs/specs/001-public-site/spec.md) · [plan](docs/specs/001-public-site/plan.md) ·
[tasks](docs/specs/001-public-site/tasks.md) · [code explained](docs/specs/001-public-site/code.md)

- [x] T1 · Skeleton
- [x] T2 · Visual base and logo
- [x] T3 · Fixed menu and footer
- [x] T4 · Photos
- [x] T5 · Home page
- [x] T6 · Server validation and protection
- [x] T7 · Live validation with JS
- [x] T8 · Store in MySQL
- [x] T9 · Dynamic parts
- [x] T10 · Privacy and legal information
- [x] T12 · Change of audience
- [x] T11 · Review
- [x] T15 · About us and company tone
- [x] T16 · Look of the shield
- [x] T17 · Photos of rodding and splicing
- [x] T18 · Test version
- [x] T13 · HTTPS and headers
- [x] T14 · Limit of the form

**Spec 002 · private panel** · [spec](docs/specs/002-private-panel/spec.md) · [plan](docs/specs/002-private-panel/plan.md) ·
[tasks](docs/specs/002-private-panel/tasks.md) · [code explained](docs/specs/002-private-panel/code.md)

- [x] T1 · Login
- [x] T2 · List and message
- [x] T3 · Status and delete
- [x] T4 · Review and upload

## Decisions

- PHP without a framework and MySQL, with no dependencies.
- Claude writes the code and explains it in `code.md`. The user approves.
- The project is in English; the chat, in Spanish. The site is in both.
- Light harness: three agents, Claude Code only. An agent is launched only when it is worth it.
- Outside `htdocs`, with PHP's own server, so only `public/` is exposed.
- The form is validated live with JS and again in PHP, which is the one that protects.
- Stock photos with a free licence, never presented as the company's own work.
- What the company does, in the user's words: reading plans, TRR, A55, re-routing, redesign,
  cabling, blowing, splicing and installations (indoor cabling, socket and router), all with its own
  team. Nothing else is claimed.
- **Two different surveys.** Field work: survey on site first, and the TRR later. Homes and
  businesses: survey and, if all is well, installation the same day; if not, only the survey.
- Trade terms, as the user explains them. **TRR** (Test, Rod and Rope): getting a rope through
  the duct from one chamber to the next. **A55**: document made when civils are needed to go on,
  for example when the TRR finds a blockage and the rope cannot pass.
- **Customers: fibre contractors that subcontract work.** Not households, and no quotes.
  Homes and businesses are only connected when a contractor asks.
- The contractors already know the trade: the services are short lists without explanations and
  "How we work" is one sentence (asked by the user).
- Messages that do not become a job are deleted after 12 months, as the privacy policy says.
  The panel marks them and the user deletes them: one that became a job may have to be kept.
- Civils: the company can arrange them through its contacts, so the site says "arranged", not
  that its own team does them.
- Texts are short, with the words of the trade and like a company, not chatty. No figures,
  projects or certificates until there are real ones.
- Look: the curved bands of the shield on every photo, strong navy blocks and large headings. No line drawn over the home photo (user, 14/12).
