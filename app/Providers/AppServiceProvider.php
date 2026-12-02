<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\GeoFix;
use App\Models\Project;
use App\Models\User;
use App\Policies\ArticlePolicy;
use App\Policies\GeoFixPolicy;
use App\Policies\ProjectPolicy;
use App\Services\Access\EntitlementService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(EntitlementService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Article::class, ArticlePolicy::class);
        Gate::policy(GeoFix::class, GeoFixPolicy::class);

        Gate::define('access-feature', function (User $user, string $feature) {
            return app(EntitlementService::class)->canAccessFeature($user, $feature);
        });
    }
}
