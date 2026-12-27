<?php

namespace Database\Seeders;

use App\Models\Staff;
use Illuminate\Database\Seeder;

/** Test accounts for trying each role. Never runs on the live site. */
class StaffSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('StaffSeeder skipped: not allowed in production. Use php artisan staff:create.');

            return;
        }

        $password = (string) config('staff.seed_password');

        if (strlen($password) < config('staff.min_password')) {
            $this->command?->error('StaffSeeder skipped: set SEED_PASSWORD in .env (at least '.config('staff.min_password').' characters).');

            return;
        }

        foreach ([
            ['superadmin@example.test', 'Test Super Admin', 'super_admin', Staff::ACTIVE],
            ['editor@example.test', 'Test Editor', 'editor', Staff::ACTIVE],
            ['moderator@example.test', 'Test Moderator', 'moderator', Staff::ACTIVE],
            ['sheikh@example.test', 'Test Sheikh Account', 'sheikh', Staff::ACTIVE],
            ['disabled.staff@example.test', 'Test Disabled Staff', 'editor', Staff::DISABLED],
        ] as [$email, $name, $role, $status]) {
            Staff::updateOrCreate(['email' => $email], [
                'name' => $name, 'role' => $role, 'status' => $status,
                'sheikh_ref' => $role === 'sheikh' ? 'hamza-kayiira' : null,
                'password' => $password, 'must_change_password' => false,
            ]);
        }
    }
}
