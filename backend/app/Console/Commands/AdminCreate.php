<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/** php artisan admin:create you@example.com --name="Huzaifa"   (asks for the password; run again to reset it) */
class AdminCreate extends Command
{
    protected $signature = 'admin:create {email} {--name=Admin}';
    protected $description = 'Create (or reset the password of) an admin login';

    public function handle(): int
    {
        $password = $this->secret('Password (min 10 characters)');
        if (strlen((string) $password) < 10) {
            $this->error('Password too short. Nothing was saved.');
            return self::FAILURE;
        }
        if ($password !== $this->secret('Repeat password')) {
            $this->error('Passwords do not match. Nothing was saved.');
            return self::FAILURE;
        }
        User::updateOrCreate(['email' => $this->argument('email')], ['name' => $this->option('name'), 'password' => Hash::make($password)]);
        $this->info('Admin ready: ' . $this->argument('email'));
        return self::SUCCESS;
    }
}
