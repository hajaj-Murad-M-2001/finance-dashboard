# Personal Finance Dashboard API

![Tests](https://github.com/hajaj-Murad-M-2001/finance-dashboard/actions/workflows/tests.yml/badge.svg)

REST API built with Laravel for tracking income and expenses, with monthly reports.

## Features
- Token authentication (Laravel Sanctum)
- Categories (income / expense) and transactions CRUD
- Monthly summary: income, expense and balance
- Totals grouped by category (aggregated in the database)
- Authorization with Policies; users only access their own data
- Validation prevents using another user's category (IDOR protection)
- Money stored as `decimal(12,2)`
- Feature tests with Pest

## Tech Stack
Laravel 13, PHP 8.4+, MySQL, Sanctum, Pest

## Installation
```bash
git clone https://github.com/hajaj-Murad-M-2001/finance-dashboard.git
cd finance-dashboard
composer install
cp .env.example .env
php artisan key:generate
# configure your database in .env
php artisan migrate
php artisan serve
```

## API Endpoints
| Method | Endpoint | Description |
|---|---|---|
| POST | /api/register | Register |
| POST | /api/login | Login |
| POST | /api/logout | Logout |
| GET | /api/categories | List (`?type=`) |
| POST | /api/categories | Create |
| DELETE | /api/categories/{id} | Delete (409 if it has transactions) |
| GET | /api/transactions | List (`?category_id=`, `?from=`, `?to=`) |
| POST | /api/transactions | Create |
| GET/PATCH/DELETE | /api/transactions/{id} | Show / Update / Delete |
| GET | /api/reports/summary | Monthly summary (`?month=YYYY-MM`) |
| GET | /api/reports/by-category | Totals per category |

All requests need `Accept: application/json`. Protected routes need `Authorization: Bearer <token>`.

## Testing
```bash
php artisan test
```
## Database Schema

![ERD](docs/erd.png)

