# TravelExplore

TravelExplore is a responsive single-page travel application for discovering destinations, reading travel guides, saving favorite places, and exploring trip information.

## Technology stack

- **Frontend:** HTML5, CSS3, JavaScript, jQuery, Bootstrap 5
- **Backend:** PHP 8+, FlightPHP 3, PDO
- **Database:** MySQL / MariaDB
- **API documentation:** OpenAPI 3.0.3 and Swagger UI
- **Local environment:** XAMPP and Composer

## Project structure

```text
TravelExplore/
├── backend/
│   ├── config/              # Database and private API configuration
│   ├── dao/                  # Prepared-statement database access classes
│   ├── docs/openapi.yaml     # OpenAPI specification
│   ├── logs/
│   ├── middleware/
│   ├── public/               # FlightPHP front controller and Swagger page
│   ├── routes/               # REST API routes
│   ├── services/             # Business logic and external API integration
│   ├── vendor/               # Composer dependencies (generated)
│   ├── composer.json
│   └── composer.lock
├── docs/
│   ├── AI_LOG.md
│   ├── ERD.md
│   ├── ERD.png
│   ├── MILESTONE_3.md
│   ├── MILESTONE_4.md
│   └── travel_explore.sql
└── frontend/
    ├── css/
    ├── js/
    ├── static/
    ├── views/
    └── assets/
```

## Database entities

The existing database schema is retained and contains six entities:

1. `users`
2. `destinations`
3. `guides`
4. `favorites`
5. `reviews`
6. `bookings`

The six existing entities and their data are retained. Milestone 4 adds a `role` column to older `users` tables only when it is missing; existing rows are preserved. See `docs/travel_explore.sql` and `docs/ERD.md`.

## Milestone 3 implementation

- A service class provides business logic and validation for each database entity.
- FlightPHP exposes collection and individual-record CRUD endpoints for all six entities.
- The API supports `GET`, `POST`, `PUT`, `PATCH`, and `DELETE`.
- Database operations remain in the DAO layer and use PDO prepared statements.
- API responses are JSON and use HTTP status codes including 200, 201, 400, 401, 403, 404, and 500.
- OpenAPI documentation is available through Swagger UI.
- `WeatherService` calls WeatherAPI.com from the backend. The destination details page requests weather from the backend endpoint; the external API key is not exposed in frontend JavaScript.

## Setup

Follow the complete instructions in [`docs/MILESTONE_3.md`](docs/MILESTONE_3.md).

Quick start:

1. Start Apache and MySQL in XAMPP.
2. Import `docs/travel_explore.sql` into phpMyAdmin if the database has not already been imported.
3. Configure `backend/config/config.php` using `backend/config/config.example.php` as a guide.
4. From the `backend` directory, run `composer install`.
5. Start the API:
   ```powershell
   php -S localhost:8000 -t public public/index.php
   ```
6. Open Swagger UI at `http://localhost:8000/swagger.html`.

## Security and configuration notes

- `backend/config/config.php` is ignored by Git. Do not commit database passwords, API keys, or private tokens.
- The backend issues signed HS256 JWT Bearer tokens from the login endpoint. Keep `jwt_secret` private and use a random value of at least 32 characters.
- New registrations receive the `user` role. Administrators can manage all resources; regular users can manage only their own favorites, reviews, and bookings.
- The backend adds the `role` column to an older `users` table if it is missing, assigning existing accounts the default `user` role without deleting data.
- WeatherAPI.com credentials are stored only in backend configuration.
- Swagger UI loads its visual assets from the Swagger UI CDN, so an internet connection is needed to display the interactive documentation page.

## Frontend notes

The existing frontend views and navigation are preserved. The destination details view now displays current weather through the backend weather endpoint. The frontend-to-backend relative URL is designed for serving the project through XAMPP Apache from the `htdocs` directory. The API itself can also be started separately using PHP's built-in development server for API and Swagger testing.


## Milestone 4 – Authentication and Connected Frontend

See [docs/MILESTONE_4.md](docs/MILESTONE_4.md) for the authentication, authorization, middleware, logging, frontend integration, and administrator setup instructions.

The backend issues signed JWT Bearer tokens from `POST /api/v1/auth/login`. New registrations are regular users. To promote an account to administrator, follow the SQL instruction in `docs/MILESTONE_4.md`. The frontend API base defaults to `http://localhost:8000/api/v1`; it can be overridden by setting `window.TRAVEL_EXPLORE_API_BASE` before loading `app.js`.
