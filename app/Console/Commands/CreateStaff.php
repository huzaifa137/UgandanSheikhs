<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Staff;
use App\Support\Permissions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateStaff extends Command
{
    protected $signature = 'staff:create';

    protected $description = 'Create a super admin (the first account on the live site)';

    public function handle(): int
    {
        $data = [
            'name' => trim((string) $this->ask('Full name')),
            'email' => mb_strtolower(trim((string) $this->ask('E-mail'))),
            'password' => (string) $this->secret('Password'),
            'password_confirmation' => (string) $this->secret('Password again'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:191', 'unique:staff,email'],
            'password' => ['required', 'confirmed', Password::min(config('staff.min_password'))],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $staff = Staff::create([
            'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
            'role' => Permissions::SUPER, 'status' => Staff::ACTIVE,
        ]);
        AuditLog::record(null, 'Added staff', 'staff', $staff->name, "Super admin · {$staff->email} (staff:create)", $staff->id);

        $this->info("Super admin {$staff->email} created.");

        return self::SUCCESS;
    }
}
