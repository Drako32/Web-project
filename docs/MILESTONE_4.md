# Milestone 4 – Authentication, Authorization, Middleware, Logging and Connected Frontend

## Implemented
- Public registration and login endpoints: `POST /api/v1/auth/register` and `POST /api/v1/auth/login`.
- Passwords are hashed with PHP `password_hash()` and checked with `password_verify()`.
- Login issues a signed HS256 JWT. Protected endpoints validate the signature and expiry.
- User roles are `user` and `admin`. New registrations always receive `user`.
- Admins can perform CRUD operations across all resources. Regular users can read destinations and guides and manage only their own favorites, reviews, and bookings.
- Request and error middleware write to `backend/logs/info.log` and `backend/logs/error.log`.
- Frontend forms call the API; API requests send the JWT. A 401 clears the session and redirects to login; a 403 displays a permission message.
- Dashboard management UI is role-aware and loads entity data from the API.
- Weather feature calls the backend weather endpoint; the provider API key remains server-side.

## Existing database migration
The API adds the `role` column to an existing `users` table if it is missing. Existing records are assigned the default `user` role. This does not delete existing records.

## Create an administrator
1. Register the account through the frontend.
2. In phpMyAdmin, select `travel_explore` and execute the following statement, replacing the email:
   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'your-admin-email@example.com';
   ```
3. Log out and log in again so the new JWT contains the `admin` role.

## Configuration
- Keep database credentials, `jwt_secret`, and `weather_api_key` in `backend/config/config.php`.
- Before deployment, replace `jwt_secret` with a private random value of at least 32 characters.
- Add a WeatherAPI key to enable current weather. The endpoint returns a clear configuration error when no key is set.

## Run locally
From `backend`:
```bash
composer install
php -S localhost:8000 -t public public/index.php
```
Open the frontend through XAMPP/Apache, Live Server, or the PHP development server. For the PHP development server, open a second terminal at the project root and run:

```powershell
php -S localhost:8081 -t frontend
```

Then visit `http://localhost:8081/static/index.html`. The frontend sends API requests to `http://localhost:8000/api/v1` by default. To change this, set `window.TRAVEL_EXPLORE_API_BASE` before loading `frontend/js/app.js`.
