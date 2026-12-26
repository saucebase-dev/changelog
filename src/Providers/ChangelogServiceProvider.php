<?php

namespace Modules\Changelog\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Changelog\Console\ImportReleasesCommand;
use Modules\Changelog\Models\Entry;
use Saucebase\Core\Providers\ModuleServiceProvider;
use Saucebase\Core\Sitemap\SitemapRegistry;
use Spatie\Sitemap\Sitemap;

class ChangelogServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([ImportReleasesCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            foreach (config('changelog.schedule', []) as $command => $cron) {
                $schedule->command($command)->cron($cron)->withoutOverlapping(60)->onOneServer();
            }
        });

        $this->app->make(SitemapRegistry::class)->add(fn (Sitemap $sitemap) => $sitemap
            ->add(route('changelog.index'))
            ->add(Entry::published()->with('media')->get(['id', 'title', 'slug', 'updated_at'])));
    }
}
