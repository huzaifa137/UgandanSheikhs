<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/** JSON sign-in for the admin UI (artistcamp/admin, copied to public/ui by `php artisan admin:ui`). Session cookie + CSRF. */
class ApiAuthController extends Controller
{
    private function payload($u): array
    {
        return ['id' => 'usr-' . $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'status' => $u->status,
            'sheikhId' => $u->sheikh_id, 'created' => optional($u->created_at)->toIso8601String()];
    }

    public function me()
    {
        $u = Auth::user();
        if (!$u || $u->status !== 'Active') {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        return response()->json($this->payload($u));
    }

    public function login(Request $r)
    {
        $c = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (!Auth::attempt($c + ['status' => 'Active'])) {
            return response()->json(['message' => 'Wrong email or password.'], 422);
        }
        $r->session()->regenerate();
        return response()->json($this->payload(Auth::user()));
    }

    /** a signed-in person changes their OWN password (also how a temporary password is replaced) */
    public function password(Request $r)
    {
        $u = Auth::user();
        if (!$u || $u->status !== 'Active') {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        $d = $r->validate(['current' => 'required|string', 'password' => 'required|string|min:' . \App\Services\AdminSettings::minPassword() . '|max:200']);
        if (!Hash::check($d['current'], $u->password)) {
            return response()->json(['message' => 'The current password is wrong.'], 422);
        }
        if ($d['password'] === $d['current']) {
            return response()->json(['message' => 'Choose a different password.'], 422);
        }
        $u->forceFill(['password' => Hash::make($d['password'])])->save();
        return response()->json(['ok' => true]);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return response()->json(['ok' => true]);
    }
}
