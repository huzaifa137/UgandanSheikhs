<?php

namespace App\Http\Middleware;

use App\Models\Staff;
use App\Support\StaffSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Staff door. The account is read again on every request, so disabling it takes effect at once. */
class StaffAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();
        $id = $session->get(StaffSession::ID);
        $staff = $id ? Staff::find($id) : null;

        $expired = $id && now()->timestamp - (int) $session->get(StaffSession::SEEN) > config('staff.timeout_minutes') * 60;
        $valid = $staff && ! $expired && $staff->isActive()
            && hash_equals($staff->passwordFingerprint(), (string) $session->get(StaffSession::HASH));

        if (! $valid) {
            if ($id) {
                StaffSession::end($request);
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Please sign in again.'], 401);
            }

            $query = $expired ? ['expired' => 1] : [];
            if ($request->isMethod('GET')) {
                $query['next'] = basename($request->path());
            }

            return redirect()->route('admin.login', $query);
        }

        $session->put(StaffSession::SEEN, now()->timestamp);
        $request->attributes->set('staff', $staff);

        // A temporary password must be replaced before anything else.
        if ($staff->must_change_password && ! $request->routeIs('admin.password', 'admin.password.update', 'admin.logout', 'admin.ping')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Change your temporary password first.'], 403)
                : redirect()->route('admin.password');
        }

        $response = $next($request);
        // The back button must not show admin pages after signing out.
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
