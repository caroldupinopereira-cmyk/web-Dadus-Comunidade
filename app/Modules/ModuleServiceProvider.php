<?php

namespace App\Modules;

use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Core domain modules for the DadosComunidade modular monolith.
     *
     * @var array<int, string>
     */
    public const MODULES = [
        'Auth',
        'Citizens',
        'Households',
        'Regions',
        'Verification',
        'Reports',
        'Audit',
        'Offline',
        'Settings',
    ];

    /**
     * Register module services.
     */
    public function register(): void
    {
        // Module-specific bindings will be registered here in Phases 6-7.
    }

    /**
     * Bootstrap module services.
     */
    public function boot(): void
    {
        // Module-specific policies, routes, and views will be loaded here in Phases 6-7.
    }
}
