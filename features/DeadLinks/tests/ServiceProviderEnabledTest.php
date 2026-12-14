<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Collection;
use Illuminate\Support\ServiceProvider as LaravelServiceProvider;
use Statamic\Facades\Permission;
use Statamic\Statamic;
use Vitamin2\Juicebox\Features\DeadLinks\ServiceProvider;
use Vitamin2\Juicebox\Features\DeadLinks\Tests\__Fixtures__\DeadLinksFixtures;

covers(ServiceProvider::class);

/*
 * The switch is read while the app boots, so these tests turn it on in beforeAll(), as a project does.
 */
beforeAll(function (): void {
    putenv('JUICEBOX_DEAD_LINKS_ENABLED=true');
});

afterAll(function (): void {
    putenv('JUICEBOX_DEAD_LINKS_ENABLED');
});

it('schedules the check every night at 03:00 without overlapping', function (): void {
    expect(DeadLinksFixtures::scheduledChecks())->toBe([['0 3 * * *', true]]);
});

it('schedules the check at the time schedule sets', function (): void {
    config(['juicebox.dead_links.schedule' => '30 2 * * 1']);
    app()->forgetInstance(Schedule::class);

    expect(DeadLinksFixtures::scheduledChecks())->toBe([['30 2 * * 1', true]]);
});

it('schedules no check when schedule is :dataset', function (mixed $schedule): void {
    config(['juicebox.dead_links.schedule' => $schedule]);
    app()->forgetInstance(Schedule::class);

    expect(DeadLinksFixtures::scheduledChecks())->toBeEmpty();
})->with([
    'false' => false,
    'empty' => '',
    'null' => null,
]);

it('registers the permission in a Dead Links group', function (): void {
    expect(Collection::wrap(Permission::boot()->tree())->firstWhere('handle', 'dead_links'))->toBe([
        'handle' => 'dead_links',
        'label' => 'Dead Links',
        'permissions' => [[
            'value' => 'view dead links',
            'label' => 'View Dead Links',
            'description' => null,
            'group' => 'dead_links',
            'hidden_by' => [],
            'children' => [],
        ]],
    ]);
});

it('lists Dead Links under Tools for a user who can view dead links', function (): void {
    $this->actingAs(DeadLinksFixtures::userWith('view dead links'));

    expect(DeadLinksFixtures::navigation())->toContain(['Tools', 'Dead Links', DeadLinksFixtures::cpUrl('dead-links.index'), 'link']);
});

it('leaves Dead Links out of the navigation for a user who cannot view dead links', function (): void {
    $this->actingAs(DeadLinksFixtures::userWith());

    expect(array_column(DeadLinksFixtures::navigation(), 1))->not->toContain('Dead Links');
});

it('registers the control panel build with Vite', function (): void {
    $feature = dirname(__DIR__);

    expect(Statamic::availableVites(request()))->toHaveKey('dead-links', [
        'hotFile' => "{$feature}/resources/hot",
        'buildDirectory' => 'vendor/dead-links/dist',
        'input' => 'resources/js/cp.ts',
    ]);
});

it('publishes the control panel build with the dead-links tag', function (): void {
    $feature = dirname(__DIR__);
    $paths = LaravelServiceProvider::pathsToPublish(ServiceProvider::class, 'dead-links');

    expect($paths)->toBe(["{$feature}/resources/dist/" => public_path('vendor/dead-links/dist/')]);
});
