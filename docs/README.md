# HisabKitab Documentation

Detailed technical documentation. For a quick introduction, start with the [project README](../README.md).

| # | Document | Read it when you want to… |
| --- | --- | --- |
| 1 | [Project Overview](01-overview.md) | understand the problem, features, scope and users |
| 2 | [Technology Stack](02-tech-stack.md) | see what the app is built with, and why |
| 3 | [System Architecture](03-architecture.md) | follow a request through the layers; see module boundaries and diagrams |
| 4 | [Project Structure](04-project-structure.md) | find where code lives and which conventions it follows |
| 5 | [Database Design](05-database.md) | read the ER diagram, table definitions, indexes and migrations |
| 6 | [HTTP Endpoint Reference](06-http-reference.md) | see every route, its fields, validation, responses and status codes |
| 7 | [Authentication & Authorization](07-authentication-and-authorization.md) | understand login, sessions, policies and household roles |
| 8 | [Business Logic](08-business-logic.md) | understand the rules behind budgets, recurring items, streaks, debts, goals and reports |
| 9 | [Validation & Error Handling](09-validation-and-error-handling.md) | see how input is validated and how errors reach the user |
| 10 | [Security](10-security.md) | see which protections exist and which gaps are known |
| 11 | [Installation & Setup](11-setup.md) | run the project locally (SQLite, MySQL or SQL Server) |
| 12 | [Testing](12-testing.md) | run the tests; see what is and isn't covered |
| 13 | [Deployment](13-deployment.md) | prepare a production deployment |
| 14 | [Logging & Monitoring](14-logging-and-monitoring.md) | see what is logged and how to observe the app |
| 15 | [Engineering Decisions & Challenges](15-engineering-decisions.md) | read the design reasoning and the problems that were solved |
| 16 | [Future Improvements](16-future-improvements.md) | see the roadmap, fixes and technical debt |
| 17 | [Changelog](17-changelog.md) | see the version history |

## Conventions used in these docs

- **Implemented** means the behaviour exists in code today. Planned or suggested work appears **only** in [Future Improvements](16-future-improvements.md), or is explicitly labelled *not implemented*.
- File references are relative links into the repository, e.g. [`app/Support/NepaliDate/NepaliDate.php`](../app/Support/NepaliDate/NepaliDate.php).
- "BS" = Bikram Sambat (Nepali calendar). "AD" = Gregorian.
- Diagrams use [Mermaid](https://mermaid.js.org/), which GitHub renders natively.

## Keeping docs in sync

When you change behaviour, update the matching document in the same commit:

| If you change… | Update |
| --- | --- |
| a route, Form Request or flash message | [06](06-http-reference.md), [09](09-validation-and-error-handling.md) |
| a migration | [05](05-database.md) (table + migration history) |
| a service rule | [08](08-business-logic.md) |
| a policy or middleware | [07](07-authentication-and-authorization.md), [10](10-security.md) |
| tests | [12](12-testing.md) (re-run and update the results table) |
| anything user-visible | [17](17-changelog.md) |
