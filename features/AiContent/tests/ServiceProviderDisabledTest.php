<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Statamic\Facades\Permission;
use Statamic\Fieldtypes\Text;
use Statamic\Statamic;
use Vitamin2\Juicebox\Features\AiContent\ServiceProvider;

mutates(ServiceProvider::class);

/*
 * The switch is read while the app boots, so these tests turn it off in beforeAll(), as a project does.
 */
beforeAll(function (): void {
    putenv('JUICEBOX_AI_CONTENT_ENABLED=false');
});

afterAll(function (): void {
    putenv('JUICEBOX_AI_CONTENT_ENABLED');
});

it('leaves the field settings without the AI section while the feature is disabled', function (): void {
    expect(new Text()->configFields()->all()->keys()->all())->not->toContain('ai_enabled');
});

it('leaves the control panel without the route and the permission while the feature is disabled', function (): void {
    Permission::boot();

    expect(Route::has('statamic.cp.ai-content.generate'))->toBeFalse()
        ->and(Permission::all()->keys()->all())->not->toContain('use ai content')
        ->and(Statamic::availableVites(request()))->not->toHaveKey('ai-content');
});
