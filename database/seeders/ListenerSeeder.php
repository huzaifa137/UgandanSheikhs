<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Test listeners. Never runs on the live site. */
class ListenerSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) config('staff.seed_password');

        if (app()->isProduction() || strlen($password) < 8) {
            $this->command?->warn('ListenerSeeder skipped: not for production, and SEED_PASSWORD must be set in .env.');

            return;
        }

        foreach ([
            ['listener@example.test', 'Test Listener', 'listener', User::ACTIVE, true],
            ['unverified@example.test', 'Test Unverified', 'unverified', User::ACTIVE, false],
            ['suspended@example.test', 'Test Suspended', 'suspended', User::SUSPENDED, true],
        ] as [$email, $name, $username, $status, $verified]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => $name, 'username' => $username, 'status' => $status, 'password' => $password,
                'email_verified_at' => $verified ? now() : null,
            ])->save();
        }
    }
}
