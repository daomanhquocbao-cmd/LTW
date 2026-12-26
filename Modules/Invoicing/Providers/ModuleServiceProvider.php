<?php

namespace Modules\Invoicing\Providers;

use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'invoicing');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}