# AGENTS.md

## Project
Chillasi Fund: a web application for a small friend group (6 members) that runs a shared savings fund with monthly contributions. It gives every member transparent insight into the fund, while the admin (fund coordinator) manages contributions, payouts and loans.

Roles: admin, member (a moderator role with limited admin rights may be added later).
Entities: users, contributions, payout_proposals, votes, payouts (a payout can be a loan with a returned status).

## Business rules
- Only the admin sees who paid, who owes and all details.
- A member sees the fund overview (current balance, expected vs current balance) and only their own payment status.
- Any member can create a payout proposal. Members vote for, against or abstain. A proposal can have a deadline; after it, the majority of votes cast decides.
- Payouts are tracked with a paid status; loans also have a returned status.
- Every contribution, payout and status change stores a date.

## Technology stack
- Frontend: HTML, CSS, JavaScript, Bootstrap 5, single-page application (SPA)
- Backend: PHP with FlightPHP (REST API), PDO, MySQL
- Authentication: JWT
- Local server: XAMPP

## Folder structure
- frontend/: css/, js/, views/ (one HTML file per view), assets/
- backend/: routes/, services/, dao/, middleware/, config/, logs/
- docs/: AI_LOG.md and other documentation
- .github/agents/ and .agents/skills/: AI agents and skills

## Planned views
login, register, dashboard (fund overview), my payments, members and payments (admin), proposals list, proposal details with voting, payouts and loans, admin panel (users and roles), profile.

## Frontend rules
- Each view is in its own file in frontend/views/.
- Use Bootstrap 5 classes; avoid inline styles.
- Navigation works without full page reloads (SPA).
- Frontend contains only HTML, CSS and JS; no PHP code.

## Backend rules
- Requests go: route -> service -> DAO -> database.
- Only services call DAO classes. Routes never call DAO classes directly.
- All SQL uses PDO prepared statements.
- Routes return JSON with correct HTTP status codes (200, 201, 400, 401, 403, 404, 500).
- Authentication and authorization are reusable FlightPHP middleware.
- Never expose stack traces, SQL queries or file paths in responses.

## Conventions
- PHP classes: PascalCase (UserService, UserDao). Files are named after the class.
- JavaScript and PHP variables: camelCase. Database tables and columns: snake_case.

## Rules for AI assistants
- Do not add new libraries or frameworks without asking me first.
- Do not change the database schema without asking me first.
- Never put passwords, keys or secrets in code; they belong in backend/config/config.php, which is not committed. Update config.example.php instead.
- Do not edit files in backend/logs/.
- Work on one task at a time and make small changes.
- After each change, list the changed files and explain what each change does, so I can review it and explain it at the project defense.