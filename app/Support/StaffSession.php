<?php

namespace App\Support;

use App\Models\Staff;
use Illuminate\Http\Request;

/** Session keys of the staff door. Listeners (patch 5) use their own, so one sign-out leaves the other. */
class StaffSession
{
    public const ID = 'LoggedStaff';

    public const SEEN = 'LoggedStaffSeen';

    public const HASH = 'LoggedStaffHash';

    public static function start(Request $request, Staff $staff): void
    {
        $request->session()->regenerate();
        $request->session()->put([
            self::ID => $staff->id,
            self::SEEN => now()->timestamp,
            self::HASH => $staff->passwordFingerprint(),
        ]);
    }

    public static function end(Request $request): void
    {
        $request->session()->forget([self::ID, self::SEEN, self::HASH]);
        $request->session()->regenerate();
        $request->session()->regenerateToken();
    }
}
