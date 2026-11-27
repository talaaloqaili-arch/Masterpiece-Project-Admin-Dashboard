<?php

namespace App\Providers;

use App\Models\Report;
use App\Services\Ai\OllamaRoadmapGenerator;
use App\Services\Ai\RoadmapGenerator;
use App\Services\Ai\TemplateRoadmapGenerator;
use App\Services\PlatformSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PlatformSettings::class);

        $this->app->bind(RoadmapGenerator::class, fn ($app) => match (config('services.ai.roadmap_driver')) {
            'ollama' => $app->make(OllamaRoadmapGenerator::class),
            default => $app->make(TemplateRoadmapGenerator::class),
        });
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Relation::enforceMorphMap(Report::REPORTABLE_TYPES);
        Paginator::defaultView('partials.pagination');

        View::composer('*', function ($view) {
            static $settings;
            $settings ??= app(PlatformSettings::class)->all();
            $view->with('platform', $settings);
        });
    }
}
