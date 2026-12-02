<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Statamic\Facades\Permission;
use Statamic\Fieldtypes\Text;
use Statamic\Statamic;
use Vitamin2\Juicebox\Features\AiContent\ServiceProvider;

mutates(ServiceProvider::class);

/*
 * The feature checks the key while the app boots, so these tests remove it in beforeAll(), as a project without one does.
 */
beforeAll(function (): void {
    putenv('OPENAI_API_KEY=');
});

afterAll(function (): void {
    putenv('OPENAI_API_KEY');
});

it('switches the feature off while the provider has no API key', function (): void {
    expect(config('juicebox.ai_content.enabled'))->toBeFalse();
});

it('leaves the field settings without the AI section while the provider has no API key', function (): void {
    expect(new Text()->configFields()->all()->keys()->all())->not->toContain('ai_enabled');
});

it('leaves the control panel without the route, the permission and the script data while the provider has no API key', function (): void {
    Permission::boot();

    expect(Route::has('statamic.cp.ai-content.generate'))->toBeFalse()
        ->and(Permission::all()->keys()->all())->not->toContain('use ai content')
        ->and(Statamic::jsonVariables(request()))->not->toHaveKey('juiceboxAiContent')
        ->and(Statamic::availableVites(request()))->not->toHaveKey('ai-content');
});
