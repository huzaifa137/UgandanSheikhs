<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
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
        // @icon('home') prints the SVG.
        Blade::directive('icon', fn (string $name) => "<?php echo \\App\\Support\\Icons::svg($name); ?>");
    }
}
