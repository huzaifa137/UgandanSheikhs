<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The listener door: its own session keys and "Remember me" cookie, apart from the staff door. */
class ListenerSession
{
    public const ID = 'LoggedUser';

    public const HASH = 'LoggedUserHash';

    public const COOKIE = 'listener_remember';

    private const DAYS = 400; // the longest browsers keep a cookie

    public static function start(Request $request, User $user, bool $remember = false): void
    {
        $request->session()->regenerate();
        $request->session()->put([self::ID => $user->id, self::HASH => $user->passwordFingerprint()]);

        if ($remember) {
            self::remember($user);
        }
    }

    public static function end(Request $request): void
    {
        self::forgetDevice($request);
        $request->session()->forget([self::ID, self::HASH]);
        $request->session()->regenerate();
        $request->session()->regenerateToken();
    }

    public static function forgetAllDevices(User $user): void
    {
        DB::table('listener_remember_tokens')->where('user_id', $user->id)->delete();
    }

    /** Signs a returning device in again. Returns null when the cookie is missing, old or revoked. */
    public static function restore(Request $request): ?User
    {
        [$id, $token] = array_pad(explode('|', (string) $request->cookie(self::COOKIE), 2), 2, '');
        if ($token === '') {
            return null;
        }

        $row = DB::table('listener_remember_tokens')->where('token_hash', hash('sha256', $token))
            ->where('user_id', (int) $id)->where('expires_at', '>', now());
        $user = $row->exists() ? User::find((int) $id) : null;

        if (! $user?->isActive()) {
            self::forgetDevice($request);

            return null;
        }

        $row->update(['expires_at' => now()->addDays(self::DAYS)]);
        Cookie::queue(self::COOKIE, "$id|$token", self::DAYS * 1440);
        self::start($request, $user);

        return $user;
    }

    private static function remember(User $user): void
    {
        $token = Str::random(60);
        DB::table('listener_remember_tokens')->where('expires_at', '<', now())->delete();
        DB::table('listener_remember_tokens')->insert([
            'user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDays(self::DAYS),
        ]);
        Cookie::queue(self::COOKIE, "{$user->id}|$token", self::DAYS * 1440);
    }

    private static function forgetDevice(Request $request): void
    {
        $token = explode('|', (string) $request->cookie(self::COOKIE), 2)[1] ?? null;
        if ($token) {
            DB::table('listener_remember_tokens')->where('token_hash', hash('sha256', $token))->delete();
            Cookie::queue(Cookie::forget(self::COOKIE));
        }
    }
}
