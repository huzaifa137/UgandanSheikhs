<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** staff.page:users — the signed-in role must be allowed on that admin page. Runs after StaffAuth. */
class StaffPage
{
    public function handle(Request $request, Closure $next, string $page): Response
    {
        $staff = $request->attributes->get('staff');

        abort_unless($staff && Permissions::canPage($staff->role, $page), 403);

        return $next($request);
    }
}
