# Funeral Services Slovenia

A full-stack single-page application for funeral service management, with English backend documentation and a trilingual SPA (English, Slovenian, Bosnian).

## Technology stack
- PHP 8 and FlightPHP
- MySQL/MariaDB and PDO
- JWT authentication
- HTML, CSS, JavaScript and Bootstrap
- OpenStreetMap Nominatim external API

## Entities
Users, services, locations, orders and price lists. Orders reference users, services and locations.

## Roles
- Admin: full CRUD access to protected entities.
- User: restricted/read access according to authorization middleware.

## Local setup
1. Import `database/schema.sql`.
2. Copy `backend/config/config.example.php` to `backend/config/config.php`.
3. Set local database credentials and JWT secret.
4. Run `composer install`.
5. Run `php -S localhost:8000 -t public public/router.php`.
6. Open `http://localhost:8000`.

## Test accounts
- Admin: `admin@example.si` / `Admin123!`
- User: `user@example.si` / `User123!`

## API documentation
- OpenAPI: `docs/openapi.yaml`
- Swagger UI: `http://localhost:8000/swagger.html`

## Repository structure
Backend follows routes/services/DAO/middleware/config/logs separation. Frontend MVC service files communicate with the backend; views do not contain direct AJAX calls in the final MVC structure.
