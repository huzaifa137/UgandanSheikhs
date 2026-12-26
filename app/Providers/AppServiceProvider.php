<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Staff;
use App\Support\Permissions;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sign-in attempts: per address, per account from one address, and per account over an hour.
        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(20)->by('ip|'.$request->ip()),
                Limit::perMinute(5)->by("account-ip|$email|".$request->ip()),
                Limit::perHour(30)->by("account|$email"),
            ];
        });

        // Who is signed in, for the admin pages and their JavaScript.
        View::composer('layouts.admin', function ($view) {
            $staff = request()->attributes->get('staff');

            $view->with('staffBoot', [
                'me' => $staff->toClient(),
                'roles' => Permissions::ROLES,
                'perms' => Permissions::ABILITIES,
                'pages' => Permissions::PAGES,
                'timeoutMin' => config('staff.timeout_minutes'),
                'minPassword' => config('staff.min_password'),
            ]);
        });
        View::composer('admin.roles', fn ($view) => $view->with('staffList', Staff::orderBy('name')->get()->map->toClient()));
        View::composer('admin.audit', fn ($view) => $view->with('auditEntries', AuditLog::latest('id')->limit(2000)->get()->map->toClient()));

        // @icon('home') prints the SVG.
        Blade::directive('icon', fn (string $name) => "<?php echo \\App\\Support\\Icons::svg($name); ?>");
    }
}
