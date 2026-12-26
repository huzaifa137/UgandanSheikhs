<?php

namespace Tests;

use App\Models\Staff;
use App\Support\StaffSession;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public const PASSWORD = 'correct-horse-battery';

    protected function makeStaff(string $role = 'super_admin', array $extra = []): Staff
    {
        static $n = 0;
        $n++;

        return Staff::create($extra + [
            'name' => "Staff $n", 'email' => "staff$n@example.test", 'password' => self::PASSWORD,
            'role' => $role, 'status' => Staff::ACTIVE, 'sheikh_ref' => $role === 'sheikh' ? 'hamza-kayiira' : null,
        ]);
    }

    /** Puts the account in the session the same way signing in does. */
    protected function asStaff(Staff $staff): static
    {
        return $this->withSession([
            StaffSession::ID => $staff->id,
            StaffSession::SEEN => now()->timestamp,
            StaffSession::HASH => $staff->passwordFingerprint(),
        ]);
    }
}
