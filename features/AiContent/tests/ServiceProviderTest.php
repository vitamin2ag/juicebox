<?php

declare(strict_types=1);

use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as LaravelServiceProvider;
use Statamic\Facades\Blink;
use Statamic\Facades\Permission;
use Statamic\Fields\Fieldtype;
use Statamic\Fieldtypes\Bard;
use Statamic\Fieldtypes\Text;
use Statamic\Fieldtypes\Textarea;
use Statamic\Fieldtypes\Toggle;
use Statamic\Forms\Fieldtypes\ShortAnswer;
use Statamic\Statamic;
use Vitamin2\Juicebox\Features\AiContent\ServiceProvider;
use Vitamin2\Juicebox\Features\AiContent\Tests\__Fixtures__\AiContentFixtures;

covers(ServiceProvider::class);

afterEach(function (): void {
    putenv('JUICEBOX_AI_CONTENT_ENABLED');
});

it('registers the provider through feature discovery', function (): void {
    expect(app()->getProviders(ServiceProvider::class))->toHaveCount(1);
});

it('enables the feature by default', function (): void {
    expect(config('juicebox.ai_content.enabled'))->toBeTrue();
});

it('publishes the config with the juicebox-ai-content-config tag', function (): void {
    $paths = LaravelServiceProvider::pathsToPublish(ServiceProvider::class, 'juicebox-ai-content-config');

    expect(array_values($paths))->toBe([config_path('juicebox/ai_content.php')]);
});

it('disables the feature through JUICEBOX_AI_CONTENT_ENABLED', function (): void {
    putenv('JUICEBOX_AI_CONTENT_ENABLED=false');
    config(['juicebox.ai_content' => require __DIR__.'/../config/ai_content.php']);

    expect(config('juicebox.ai_content.enabled'))->toBeFalse();
});

it('reads the model from the environment', function (): void {
    putenv('JUICEBOX_AI_CONTENT_MODEL=gpt-test');
    $config = require __DIR__.'/../config/ai_content.php';
    putenv('JUICEBOX_AI_CONTENT_MODEL');

    expect($config)->toMatchArray(['model' => 'gpt-test']);
});

it('leaves the model empty by default', function (): void {
    expect(require __DIR__.'/../config/ai_content.php')->toMatchArray(['model' => '']);
});

it('registers the control panel build with Vite', function (): void {
    $feature = dirname(__DIR__);

    expect(Statamic::availableVites(request()))->toHaveKey('ai-content', [
        'hotFile' => "{$feature}/resources/hot",
        'buildDirectory' => 'vendor/ai-content/dist',
        'input' => 'resources/js/cp.ts',
    ]);
});

it('publishes the control panel build with the ai-content tag', function (): void {
    $feature = dirname(__DIR__);
    $paths = LaravelServiceProvider::pathsToPublish(ServiceProvider::class, 'ai-content');

    expect($paths)->toBe(["{$feature}/resources/dist/" => public_path('vendor/ai-content/dist/')]);
});

it('adds the AI settings to the :dataset field', function (Fieldtype $fieldtype): void {
    expect($fieldtype->configFields()->all()->keys()->all())
        ->toContain('ai_content', 'ai_enabled', 'ai_instructions', 'ai_context', 'ai_context_fields');
})->with([
    'text' => fn (): Fieldtype => new Text,
    'textarea' => fn (): Fieldtype => new Textarea,
    'bard' => fn (): Fieldtype => new Bard,
]);

it('leaves the settings of other fieldtypes alone', function (): void {
    expect(new Toggle()->configFields()->all()->keys()->all())->not->toContain('ai_enabled');
});

it('shows the instructions and the context only while the field generates', function (): void {
    $fields = new Text()->configFields()->all();

    expect($fields->get('ai_instructions')?->config())->toMatchArray(['if' => ['ai_enabled' => true]])
        ->and($fields->get('ai_context')?->config())->toMatchArray(['if' => ['ai_enabled' => true]])
        ->and($fields->get('ai_context_fields')?->config())->toMatchArray(['if' => ['ai_enabled' => true, 'ai_context' => 'fields']]);
});

it('does not require the instructions', function (): void {
    expect(new Text()->configFields()->all()->get('ai_instructions')?->config())->not->toHaveKey('validate');
});

it('registers the permission', function (): void {
    Permission::boot();

    expect(Permission::all()->keys()->all())->toContain('use ai content');
});

it('registers the AI Tone utility and its permission', function (): void {
    Permission::boot();

    expect(Permission::all()->keys()->all())->toContain('access ai_tone utility')
        ->and(Route::has('statamic.cp.utilities.ai-tone'))->toBeTrue()
        ->and(Route::has('statamic.cp.utilities.ai-tone.update'))->toBeTrue();
});

it('keeps the tone in a file of the project by default', function (): void {
    expect(require __DIR__.'/../config/ai_content.php')->toMatchArray(['tone_store' => 'resources/juicebox/ai-content-tone.yaml']);
});

it('registers the route of the control panel', function (): void {
    expect(Route::has('statamic.cp.ai-content.generate'))->toBeTrue();
});

it('lets a user with the permission see the action', function (): void {
    $this->actingAs(AiContentFixtures::userWith('use ai content'));

    expect(Statamic::jsonVariables(request()))
        ->toHaveKey('juiceboxAiContent', [
            'allowed' => true,
            'url' => AiContentFixtures::generateUrl(),
            'generation' => route('statamic.cp.ai-content.generation.show'),
        ]);
});

it('hides the action from a user without the permission', function (): void {
    $this->actingAs(AiContentFixtures::userWith());

    expect(Statamic::jsonVariables(request()))->toHaveKey('juiceboxAiContent.allowed', false);
});

it('keeps the AI settings out of the form builder fields', function (): void {
    $dispatch = fn (string $name) => event(new RouteMatched(
        new RoutingRoute('GET', '/', [])->name($name),
        request(),
    ));

    $dispatch('statamic.cp.forms.builder.fields.edit');

    expect(new ShortAnswer()->configFields()->all()->keys()->all())->not->toContain('ai_enabled')
        ->and(new Text()->configFields()->all()->keys()->all())->not->toContain('ai_enabled');

    Blink::flush();
    $dispatch('statamic.cp.collections.index');

    expect(new Text()->configFields()->all()->keys()->all())->toContain('ai_enabled');
});
