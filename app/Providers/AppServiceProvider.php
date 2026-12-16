<?php

namespace App\Providers;

use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        Livewire::addPersistentMiddleware([
            EnsureUserIsActive::class,
        ]);

        // @icon('flag', 'size-4 text-fg-muted'): the same output as <x-icon>, without a component per icon.
        Blade::directive('icon', fn (string $expression): string => "<?php echo \\App\\Support\\Icons::svg({$expression}); ?>");
    }
}
