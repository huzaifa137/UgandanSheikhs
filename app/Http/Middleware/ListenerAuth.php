<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** "listener" needs a signed-in listener; "listener:verified" also needs a confirmed e-mail. */
class ListenerAuth
{
    public function handle(Request $request, Closure $next, ?string $level = null): Response
    {
        $user = $request->attributes->get('listener');

        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Please sign in again.'], 401)
                : redirect()->route('login');
        }

        if ($level === 'verified' && ! $user->hasVerifiedEmail()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Verify your e-mail first.'], 403)
                : redirect()->route('verify-email');
        }

        return $next($request);
    }
}
