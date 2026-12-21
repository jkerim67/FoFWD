# AGENTS.md

## Project
Funeral Services Slovenia is a PHP/FlightPHP REST SPA application.

## Rules
- Keep frontend and backend separated.
- Backend documentation and technical messages must be English.
- Visible SPA content must support English, Slovenian and Bosnian.
- REST backend must use FlightPHP and PDO.
- Routes call service classes; services call DAO classes.
- Never commit secrets, configuration with secrets, logs or vendor.
- Use prepared PDO statements.
- Never expose SQL, file paths or stack traces.
- API responses must be JSON with appropriate status codes.
