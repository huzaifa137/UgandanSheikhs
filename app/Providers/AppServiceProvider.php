<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\Staff;
use App\Support\Catalog;
use App\Support\Permissions;
use App\Support\Shared;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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

            $door = $request->path();   // the staff and listener doors count separately

            return [
                Limit::perMinute(20)->by("ip|$door|".$request->ip()),
                Limit::perMinute(5)->by("account-ip|$door|$email|".$request->ip()),
                Limit::perHour(30)->by("account|$door|$email"),
            ];
        });

        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(5)->by('register|'.$request->ip()),
            Limit::perHour(20)->by('register-hour|'.$request->ip()),
        ]);
        // Anything that sends mail or takes a reset token.
        RateLimiter::for('mail', fn (Request $request) => [
            Limit::perMinute(5)->by('mail|'.$request->ip()),
            Limit::perHour(30)->by('mail-hour|'.$request->ip()),
        ]);

        // Links in e-mails always use APP_URL on the live site, whatever Host header arrives.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }
        ResetPassword::createUrlUsing(fn ($user, string $token) => route('reset-password', ['token' => $token, 'email' => $user->email]));

        // Who is signed in, for the admin pages and their JavaScript.
        View::composer('layouts.admin', function ($view) {
            $staff = request()->attributes->get('staff');

            $view->with('catalog', Catalog::forStaff($staff))->with('shared', Shared::forStaff($staff))->with('staffBoot', [
                'me' => $staff->toClient(),
                'roles' => Permissions::ROLES,
                'perms' => Permissions::ABILITIES,
                'pages' => Permissions::PAGES,
                'timeoutMin' => config('staff.timeout_minutes'),
                'minPassword' => config('staff.min_password'),
            ]);
        });
        View::composer(['layouts.app', 'reader'], fn ($view) => $view->with('catalog', Catalog::forListeners())->with('shared', Shared::forListeners())
            ->with('me', \App\Models\ListenerItem::forClient(request()->attributes->get('listener'))));
        View::composer('admin.roles', fn ($view) => $view->with('staffList', Staff::orderBy('name')->get()->map->toClient()));
        View::composer('admin.audit', fn ($view) => $view->with('auditEntries', AuditLog::latest('id')->limit(2000)->get()->map->toClient()));

        // @icon('home') prints the SVG.
        Blade::directive('icon', fn (string $name) => "<?php echo \\App\\Support\\Icons::svg($name); ?>");
    }
}
