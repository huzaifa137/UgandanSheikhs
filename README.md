# Ugandan Sheikhs

Lectures and Islamic books. Laravel 12 (PHP 8.2+), MariaDB or MySQL.

- `PROJECT_STATUS.md`: where the project stands (read first)
- `docs/LARAVEL_PLAN.md`: the 10 implementation patches
- `artistcamp/`: the original static design, kept until patch 3

## Setup

    composer install
    copy .env.example .env
    php artisan key:generate
    php artisan migrate
    php artisan serve
