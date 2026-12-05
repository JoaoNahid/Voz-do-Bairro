<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\CommunityReport;
use App\Models\User;
use App\Policies\CommunityReportPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Gate::policy(CommunityReport::class, CommunityReportPolicy::class);

        Relation::morphMap([
            'user' => User::class,
            'community_report' => CommunityReport::class,
            'App\Models\CommunityReport' => CommunityReport::class,
            'App\Models\User' => User::class,
        ]);
    }
}
