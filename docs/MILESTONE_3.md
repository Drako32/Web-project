# Milestone 3 — Services, REST API, OpenAPI, and External API

## 1. Backend architecture

The backend follows this request flow:

```text
HTTP request
    ↓
FlightPHP route
    ↓
Service (validation and business rules)
    ↓
DAO (PDO prepared statements)
    ↓
MySQL database
```

Routes use services rather than calling entity DAOs directly. Each database entity has a service:

- `UserService`
- `DestinationService`
- `GuideService`
- `FavoriteService`
- `ReviewService`
- `BookingService`

`BaseService` provides reusable CRUD behavior. `BaseDao` provides reusable prepared-statement database operations. Entity services validate input and relevant foreign-key relationships. Password hashes are never included in API responses.

## 2. REST endpoints

CRUD operations are available for `users`, `destinations`, `guides`, `favorites`, `reviews`, and `bookings`:

| Method | Endpoint | Description | Success |
|---|---|---|---|
| GET | `/api/v1/{resource}` | List records | 200 |
| GET | `/api/v1/{resource}/{id}` | Read one record | 200 |
| POST | `/api/v1/{resource}` | Create a record | 201 |
| PUT | `/api/v1/{resource}/{id}` | Update a record | 200 |
| PATCH | `/api/v1/{resource}/{id}` | Partially update a record | 200 |
| DELETE | `/api/v1/{resource}/{id}` | Delete a record | 200 |

Additional endpoints:

- `GET /api/v1/health` — public API health check.
- `GET /api/v1/weather?city=Sarajevo` — external weather lookup through the backend.
- `POST /api/v1/auth/register` and `POST /api/v1/auth/login` — account registration and login (Milestone 4).
- `GET /openapi.yaml` — OpenAPI specification.
- `GET /swagger.html` — interactive Swagger UI.

The API returns JSON and uses appropriate HTTP status codes, including 200, 201, 400, 401, 403, 404, and 500. Database constraint conflicts are returned as 400 responses; unexpected database or server failures are logged and returned as 500 responses.

## 3. Validation

- User names and email addresses are validated; email addresses must be unique.
- Passwords must contain at least eight characters and are stored using PHP `password_hash()`.
- Destination budgets cannot be negative.
- Guide authors, favorite owners/destinations, review authors/destinations, and booking users/destinations must exist.
- Duplicate favorites are rejected.
- Review ratings must be integers from 1 to 5.
- Booking dates must use `YYYY-MM-DD`; the end date cannot be earlier than the start date, including when only one date is changed with PATCH.
- Booking status is limited to `pending`, `confirmed`, or `cancelled`.

## 4. External weather API

`WeatherService` calls WeatherAPI.com from the backend. The API key is read from `backend/config/config.php` and is never exposed in frontend JavaScript.

- Connection timeout: 5 seconds.
- Total request timeout: 10 seconds.
- Timeout responses use HTTP 504.
- Provider/network failures use HTTP 502.
- Missing API configuration uses HTTP 503.
- Unknown cities use HTTP 404.

To enable live weather, obtain a WeatherAPI.com key and set `weather_api_key` in `backend/config/config.php`. The rest of the application works without a weather key; the weather panel displays a clear configuration message until one is supplied.

## 5. Local setup with XAMPP

1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin and make sure the existing `travel_explore` database is available. **Do not re-import the SQL file into a database that already contains project data.** The SQL file is for a fresh installation.
3. Ensure `backend/config/config.php` contains the local database credentials and a private JWT secret of at least 32 characters. `config.example.php` is the template.
4. From the `backend` directory, run `composer install` if dependencies are not already installed.
5. Start the API:

   ```powershell
   php -S localhost:8000 -t public public/index.php
   ```

6. Open Swagger UI at `http://localhost:8000/swagger.html` and the health check at `http://localhost:8000/api/v1/health`.
7. Serve the frontend from `frontend` using XAMPP Apache or the PHP development server. The app's default API address is `http://localhost:8000/api/v1`.

## 6. Authentication and authorization

Milestone 4 adds signed HS256 JWT authentication. See [`MILESTONE_4.md`](MILESTONE_4.md) for registration, login, role permissions, administrator setup, middleware, and logging. Public reads are available for destinations and guides. User-specific resources require a Bearer JWT; administrator permissions are required for user and destination/guide management.

Swagger UI supports the Bearer JWT through its **Authorize** control. Enter the token value without the `Bearer` prefix.
