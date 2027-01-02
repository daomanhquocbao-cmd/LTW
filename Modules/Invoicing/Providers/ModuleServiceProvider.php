<?php

namespace Modules\Invoicing\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Invoicing\Models\Invoice;
use Modules\Invoicing\Policies\InvoicePolicy;
use Modules\Invoicing\Services\Sources\InvoiceSourceProvider;
use Modules\Invoicing\Services\Sources\SnapshotSourceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/options.php', 'invoicing_money');
        $this->mergeConfigFrom(__DIR__.'/../Config/billing.php', 'invoicing_billing');
        $this->app->bind(InvoiceSourceProvider::class, SnapshotSourceProvider::class);
    }

    public function boot(): void
    {
        Gate::policy(Invoice::class, InvoicePolicy::class);
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'invoicing');
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    }
}