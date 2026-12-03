<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        if ($this->app->isProduction()) {
            config(['app.debug' => false]);
        }

        Blade::directive('rupiah', function ($expression) {
            return "<?php echo 'Rp ' . number_format((int) ($expression), 0, ',', '.'); ?>";
        });
    }
}
