<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ListenerSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Runs on every web request: who is listening, if anyone. Suspended accounts are signed out at once. */
class ResolveListener
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->session()->get(ListenerSession::ID);
        $user = $id ? User::find($id) : null;

        if ($id && ! ($user?->isActive() && hash_equals($user->passwordFingerprint(), (string) $request->session()->get(ListenerSession::HASH)))) {
            ListenerSession::end($request);
            $user = null;
        } elseif (! $id) {
            $user = ListenerSession::restore($request);
        }

        $request->attributes->set('listener', $user);
        View::share('listener', $user);

        return $next($request);
    }
}
