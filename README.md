<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Newsroom features

The staff dashboard includes an editorial activity timeline, a publishing calendar, and readership metrics. Story views are stored as per-article daily totals for signed-out visitors only; the application does not store reader IP addresses, account identities, or tracking cookies for these metrics.

### Scheduled publishing

Scheduled release times use the application timezone, which defaults to `Asia/Manila`. Set `APP_TIMEZONE` in `.env` if your newsroom uses another timezone, then apply the database updates:

```sh
php artisan migrate
```

Laravel must run its scheduler for scheduled stories to publish automatically. For a local session, start this command and leave it running:

```sh
php artisan schedule:work
```

For a persistent Windows setup, create a Windows Task Scheduler task that runs every minute:

- **Program:** `C:\xampp\php\php.exe`
- **Arguments:** `artisan schedule:run`
- **Start in:** the project directory (for example, `C:\xampp\htdocs\the-quill`)

### Editorial board archives

The public [Editorial Board archive](/editorial-board) displays the current board and past EDB years. Editorial staff can create board years and manage member names, positions, biographies, and portrait photos from the newsroom’s **Editorial board** section. On a board page, members are categorized by role and can be reordered within their group by dragging or using the move buttons; the public display order saves automatically. Run `php artisan migrate` to create the board tables. Portraits use Laravel’s public storage disk; run `php artisan storage:link` once if the project does not already have the public storage link.

Board members are grouped into **Executives**, **Heads**, **Editorial staff**, and **Moderator / Adviser**. Assign staff members to a head to show them beneath that head on the public archive. Create head entries before assigning their team; members without a head assignment appear under Editorial staff. Positions and their hierarchy are stored once in the `editorial_board_positions` lookup table, with board members referencing a position by ID.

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
