<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\SearchReplace;

use Illuminate\Console\Scheduling\Schedule;
use Override;
use Statamic\CP\Navigation\Nav as Navigation;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\Permission;
use Vitamin2\Juicebox\Features\SearchReplace\Console\Commands\ApplyReplacements;
use Vitamin2\Juicebox\FeatureServiceProvider;

class ServiceProvider extends FeatureServiceProvider
{
    #[Override]
    protected function bootFeature(): void
    {
        if (! config('juicebox.search_replace.enabled')) {
            return;
        }

        $this->bootSchedule();
        $this->bootPermissions();
        $this->bootNavigation();
    }

    #[Override]
    protected function options(): array
    {
        if (! config('juicebox.search_replace.enabled')) {
            return [];
        }

        return [
            'statamic.vite' => ['input' => 'resources/js/cp.ts', 'publicDirectory' => 'resources', 'buildDirectory' => 'dist'],
        ];
    }

    /**
     * Any schedule that is not a cron expression, such as false from the env, schedules nothing. The command keeps its
     * runs apart itself; the overlap lock of the scheduler would hold for a day after a run that dies.
     */
    private function bootSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $expression = config('juicebox.search_replace.schedule');

            if (! is_string($expression) || $expression === '') {
                return;
            }

            $schedule->command(ApplyReplacements::class)->cron($expression);
        });
    }

    private function bootPermissions(): void
    {
        Permission::extend(function (): void {
            Permission::group('search_replace', 'Search & Replace', function (): void {
                Permission::register('use search replace')->label('Use Search & Replace');
            });
        });
    }

    private function bootNavigation(): void
    {
        Nav::extend(function (Navigation $nav): void {
            $item = $nav->create('Search & Replace');
            $item->section('Tools');
            $item->route('search-replace.index');
            $item->icon('replace');
            $item->can('use search replace');
        });
    }
}
