# Prezzto

Prezzto is a multi-tenant restaurant queue and analytics web app with:
- PHP backend API (`backend/`)
- Static/Express frontend (`frontend/`)

## Tech Stack
- Backend: PHP 7.4+, MySQL, JWT auth
- Frontend: HTML/CSS/Vanilla JS, Chart.js, Express (for static hosting)

## Project Structure
- `backend/` API, services, controllers, routes, DB schema
- `frontend/` pages, JS modules, CSS, components
- `docs/` project notes and documentation

## Prerequisites
- PHP 7.4+
- Composer
- MySQL / MariaDB
- Node.js 18+

## Setup
1. Create database and tables:
```sql
SOURCE backend/database/schema.sql;
```

2. Configure backend env (`backend/.env`):
```env
APP_ENV=development
APP_TIMEZONE=Asia/Jakarta
DB_HOST=localhost
DB_NAME=restaurant_platform
DB_USERNAME=root
DB_PASSWORD=
JWT_SECRET_KEY=change-this
FRONTEND_URL=http://localhost:3000
```

3. Install backend dependencies:
```bash
cd backend
composer install
```

4. Install frontend dependencies:
```bash
cd frontend
npm install
```

## Run
1. Start backend API (port `8000`):
```bash
cd backend
php -S localhost:8000 -t public
```

2. Start frontend (port `3000`):
```bash
cd frontend
npm start
```

3. Open:
- Frontend: `http://localhost:3000`
- API base: `http://localhost:8000/api`

## Authentication Notes
- Login currently uses **email-only** auth.
- Login page includes a **password field for UI only** (not sent to backend).
- See `docs/login-pages.md` for details.

## Useful Files
- API routes: `backend/routes/api.php`
- API config: `frontend/assets/js/config.js`
- Dashboard logic: `frontend/assets/js/dashboard.js`
- Login page: `frontend/pages/login.html`

## Troubleshooting
- `404 Queue not found` on `/api/queues/stats`:
  - Ensure backend is running with latest route order in `backend/routes/api.php`.
- CORS issue:
  - Ensure `FRONTEND_URL` in `backend/.env` matches frontend host.
- Empty dashboard:
  - Ensure seed data exists for valid `restaurant_id` / `branch_id`.
