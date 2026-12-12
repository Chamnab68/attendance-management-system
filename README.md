<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Interface languages

The attendance interface supports Khmer and English. Choose a language from the selector on the sign-in page or in the sidebar; the selection is saved for your session. English interface strings are maintained in `lang/en.json`.

## BELTEI Student PWA

The mobile student application is available at `/app`. It uses Laravel Sanctum bearer tokens and is built with React 18, Framework7 React, and Vite.

### Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

Development:

```bash
npm run dev
php artisan serve
```

Production build:

```bash
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000/app`. Existing Blade pages remain at `/dashboard`, `/courses`, `/sessions`, `/reports`, and `/leaves`.

### API

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/v1/auth/login` | Student or API login |
| POST | `/api/v1/auth/logout` | Revoke the current token |
| GET | `/api/v1/auth/me` | Current user |
| GET | `/api/v1/student/home` | Open sessions, course rates, recent attendance |
| GET | `/api/v1/student/courses` | Enrolled courses and attendance rates |
| GET | `/api/v1/student/history?course_id=` | Student attendance history |
| GET | `/api/v1/sessions/open` | Open sessions for enrolled courses |
| POST | `/api/v1/scan/check-in` | Secure QR/manual check-in |
| GET | `/api/v1/leaves` | Own leave requests |
| POST | `/api/v1/leaves` | Create a leave request |
| POST | `/api/v1/profile/photo` | Upload or replace the authenticated user's profile photo |
| DELETE | `/api/v1/profile/photo` | Remove the authenticated user's profile photo |

All authenticated endpoints use `Authorization: Bearer <token>`. Tokens expire after 12 hours.

### Demo

1. Run migrations and seed demo accounts.
2. Sign in as `student1@beltei.edu.kh` with password `password` at `/app`.
3. Open `/dashboard` with an admin or lecturer account to open a course session.
4. Scan the session QR or open `/app/scan?s=<session_id>&c=<code>`, allow Location, and submit.
5. Add the app to the phone home screen. Camera and geolocation require HTTPS or `localhost`.
