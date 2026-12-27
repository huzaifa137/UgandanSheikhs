# Ugandan Sheikhs

Lectures and Islamic books. Laravel 12 (PHP 8.2+), MariaDB or MySQL.

- `PROJECT_STATUS.md`: where the project stands (read first)
- `docs/LARAVEL_PLAN.md`: the 10 implementation patches
- `docs/FRONTEND.md`: design notes for the screens

## Setup

    composer install
    copy .env.example .env
    php artisan key:generate
    php artisan migrate
    php artisan db:seed      (test staff and listener accounts; set SEED_PASSWORD in .env first)
    php artisan serve

On the live site, create the first super admin with `php artisan staff:create`, never with the seeder.
