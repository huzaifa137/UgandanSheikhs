<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/** php artisan admin:create you@example.com --name="Huzaifa" --role=super_admin   (asks for the password; run again to change role/password) */
class AdminCreate extends Command
{
    protected $signature = 'admin:create {email} {--name=Admin} {--role=super_admin : super_admin | editor | moderator | sheikh} {--sheikh= : sheikh id, only for role sheikh}';
    protected $description = 'Create (or update) an admin login';

    public function handle(): int
    {
        $role = $this->option('role');
        if (!in_array($role, ['super_admin', 'editor', 'moderator', 'sheikh'], true)) {
            $this->error('Role must be super_admin, editor, moderator or sheikh.');
            return self::FAILURE;
        }
        if ($role === 'sheikh' && !$this->option('sheikh')) {
            $this->error('A sheikh account needs --sheikh=<sheikh id>, e.g. --sheikh=ssenjala.');
            return self::FAILURE;
        }
        $password = $this->secret('Password (min 10 characters)');
        if (strlen((string) $password) < 10) {
            $this->error('Password too short. Nothing was saved.');
            return self::FAILURE;
        }
        if ($password !== $this->secret('Repeat password')) {
            $this->error('Passwords do not match. Nothing was saved.');
            return self::FAILURE;
        }
        $u = User::firstOrNew(['email' => $this->argument('email')]);
        $u->forceFill([
            'name' => $this->option('name'),
            'password' => Hash::make($password),
            'role' => $role,
            'sheikh_id' => $role === 'sheikh' ? $this->option('sheikh') : null,
            'status' => 'Active',
        ])->save();
        $this->info("Admin ready: {$this->argument('email')} ($role)");
        return self::SUCCESS;
    }
}
