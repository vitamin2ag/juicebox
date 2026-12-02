<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\DeadLinks;

use Illuminate\Console\Scheduling\Schedule;
use Override;
use Statamic\CP\Navigation\Nav as Navigation;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\Permission;
use Vitamin2\Juicebox\Features\DeadLinks\Console\Commands\CheckDeadLinks;
use Vitamin2\Juicebox\FeatureServiceProvider;

class ServiceProvider extends FeatureServiceProvider
{
    #[Override]
    protected function bootFeature(): void
    {
        if (! config('juicebox.dead_links.enabled')) {
            return;
        }

        $this->bootSchedule();
        $this->bootPermissions();
        $this->bootNavigation();
    }

    #[Override]
    protected function options(): array
    {
        if (! config('juicebox.dead_links.enabled')) {
            return [];
        }

        return [
            'statamic.vite' => ['input' => 'resources/js/cp.ts', 'publicDirectory' => 'resources', 'buildDirectory' => 'dist'],
        ];
    }

    /**
     * Any schedule that is not a cron expression, such as false from the env, schedules no check.
     */
    private function bootSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $expression = config('juicebox.dead_links.schedule');

            if (! is_string($expression) || $expression === '') {
                return;
            }

            $schedule->command(CheckDeadLinks::class)->cron($expression)->withoutOverlapping();
        });
    }

    private function bootPermissions(): void
    {
        Permission::extend(function (): void {
            Permission::group('dead_links', 'Dead Links', function (): void {
                Permission::register('view dead links')->label('View Dead Links');
            });
        });
    }

    private function bootNavigation(): void
    {
        Nav::extend(function (Navigation $nav): void {
            $item = $nav->create('Dead Links');
            $item->section('Tools');
            $item->route('dead-links.index');
            $item->icon('link');
            $item->can('view dead links');
        });
    }
}
