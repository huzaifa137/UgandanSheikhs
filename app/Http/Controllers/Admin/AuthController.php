<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Support\Permissions;
use App\Support\StaffSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const WRONG = 'Wrong email or password.';

    public function show(Request $request)
    {
        $staff = Staff::find($request->session()->get(StaffSession::ID));
        $fresh = now()->timestamp - (int) $request->session()->get(StaffSession::SEEN) <= config('staff.timeout_minutes') * 60;

        if ($staff?->isActive() && $fresh && hash_equals($staff->passwordFingerprint(), (string) $request->session()->get(StaffSession::HASH))) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:200'],
            'next' => ['nullable', 'string', 'max:100'],
        ]);

        $staff = Staff::where('email', mb_strtolower($data['email']))->first();

        // Always check a hash, so the response time does not show whether the account exists.
        static $dummy;
        $hash = $staff?->password ?? ($dummy ??= Hash::make('no-such-account'));

        if (! Hash::check($data['password'], $hash) || ! $staff) {
            if ($staff) {
                AuditLog::record($staff, 'Failed sign-in', 'session', $staff->name, 'Wrong password', $staff->id);
            }
            throw ValidationException::withMessages(['email' => self::WRONG]);
        }

        if (! $staff->isActive()) {
            AuditLog::record($staff, 'Refused sign-in', 'session', $staff->name, 'Account disabled', $staff->id);
            throw ValidationException::withMessages(['email' => 'This account is disabled. Ask a super admin.']);
        }

        StaffSession::start($request, $staff);
        $staff->forceFill(['last_login_at' => now()])->save();
        AuditLog::record($staff, 'Signed in', 'session', $staff->name, $staff->roleLabel(), $staff->id);

        // Only known admin pages, so "next" can never send anyone to another site.
        $next = $data['next'] ?? '';
        $next = isset(Permissions::PAGES[$next]) && Permissions::canPage($staff->role, $next) ? $next : 'dashboard';

        return response()->json([
            'name' => $staff->name,
            'redirect' => route($staff->must_change_password ? 'admin.password' : "admin.$next"),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $staff = $request->attributes->get('staff');
        $timedOut = $request->input('reason') === 'timeout';

        AuditLog::record($staff, $timedOut ? 'Session timed out' : 'Signed out', 'session', $staff->name, '', $staff->id);
        StaffSession::end($request);

        return response()->json(['redirect' => route('admin.login', $timedOut ? ['expired' => 1] : [])]);
    }

    /** Keeps the server session alive while someone works without loading pages. */
    public function ping(): JsonResponse
    {
        return response()->json(['ok' => true]);
    }

    public function password(Request $request)
    {
        return view('admin.password', ['staff' => $request->attributes->get('staff')]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $staff = $request->attributes->get('staff');

        $data = $request->validate([
            'current' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:200', 'confirmed', 'different:current', Password::min(config('staff.min_password'))],
        ]);

        if (! Hash::check($data['current'], $staff->password)) {
            throw ValidationException::withMessages(['current' => 'That is not your current password.']);
        }

        $staff->update(['password' => $data['password'], 'must_change_password' => false]);
        StaffSession::start($request, $staff);
        AuditLog::record($staff, 'Changed password', 'staff', $staff->name, '', $staff->id);

        return response()->json(['redirect' => route('admin.dashboard'), 'token' => csrf_token()]);
    }
}
