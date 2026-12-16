# Specs

Updated on 16/12/2026 to match what was built.

One folder per feature, `NNN-name/`, with:

| File | What it says | When it is written |
|---|---|---|
| `spec.md` | what is wanted and how it is checked | first |
| `plan.md` | how it will be built | once the spec is approved |
| `tasks.md` | tasks in order, each with its "Done when" | with the plan |
| `code.md` | the code explained, in the order it runs | as each task closes |

States: `draft` → `approved` → `done`. One open spec at a time. An `idea` has no spec yet.

A later change goes into the spec it changes, `spec.md` first, with new numbers. The numbers of
requirements (R) and tasks (T) belong to their spec and do not change.

Every requirement (R) has criteria that can be checked. "Works well" cannot; "submitting the
form without a phone shows the error next to the field" can.

## Index

| # | Spec | State |
|---|---|---|
| 001 | [Public site and contact form](001-public-site/spec.md) | done |
| 002 | [Private panel](002-private-panel/spec.md) | done |
| — | Job sheets: installation, technician, photos and materials | idea |

Those without a number get one when they are written.
