# SkillBridge

A student skill-exchange platform: *I teach what I know, and I learn what I need.*

Built with Laravel 12 and MySQL. Full documentation: **[SKILLBRIDGE_DOCUMENTATION.md](SKILLBRIDGE_DOCUMENTATION.md)**.

## Quick start (XAMPP)

```powershell
composer install
C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS skillbridge"
php artisan migrate --seed
php artisan storage:link
php artisan serve --port=8020
```

Sign in at <http://127.0.0.1:8020/login> with `admin@skillbridge.test` or `maya@skillbridge.test` (password `Password123`).

Run the tests with `php artisan test`.

The original HTML/JS prototype is preserved in `legacy-static/`.
