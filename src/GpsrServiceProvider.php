<?php

namespace DarkPixel\Gpsr;

use DarkPixel\Gpsr\Commands\CheckCommand;
use DarkPixel\Gpsr\View\ProductSafety as ProductSafetyComponent;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class GpsrServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/gpsr.php', 'gpsr');
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'gpsr');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'gpsr');

        Blade::component(ProductSafetyComponent::class, 'gpsr-product-safety');

        if ($this->app->runningInConsole()) {
            $this->registerConsole();
        }
    }

    protected function registerConsole(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->commands(CheckCommand::class);

        $this->publishes([__DIR__.'/../config/gpsr.php' => config_path('gpsr.php')], 'gpsr-config');
        $this->publishes([__DIR__.'/../lang' => lang_path('vendor/gpsr')], 'gpsr-lang');
        $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/gpsr')], 'gpsr-views');
    }
}
