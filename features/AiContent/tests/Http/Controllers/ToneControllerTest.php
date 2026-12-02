<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;
use Statamic\Facades\Site;
use Vitamin2\Juicebox\Features\AiContent\Http\Controllers\ToneController;
use Vitamin2\Juicebox\Features\AiContent\Tests\__Fixtures__\AiContentFixtures;
use Vitamin2\Juicebox\Features\AiContent\Tone;

mutates(ToneController::class);

beforeEach(function (): void {
    AiContentFixtures::toneStore();
    Site::setSites([
        'default' => ['name' => 'English', 'url' => '/', 'locale' => 'en_US', 'lang' => 'en'],
        'de' => ['name' => 'Deutsch', 'url' => '/de/', 'locale' => 'de_DE', 'lang' => 'de'],
    ]);
});

afterEach(fn () => AiContentFixtures::removeToneStore());

it('lists the utility in the control panel', function (): void {
    $this->actingAs(AiContentFixtures::superUser());

    $this->get(route('statamic.cp.utilities.index'))->assertOk()->assertSee('AI Tone');
});

it('shows the tone of each site', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    new Tone()->put('de', 'Sachlich.');

    $this->get(AiContentFixtures::toneUrl())
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('ai-content::Tone')
            ->where('site', 'default')
            ->where('submitUrl', AiContentFixtures::toneUrl())
            ->where('sites', [
                ['handle' => 'default', 'name' => 'English', 'tone' => ''],
                ['handle' => 'de', 'name' => 'Deutsch', 'tone' => 'Sachlich.'],
            ]));
});

it('saves the tone of a site', function (): void {
    $this->actingAs(AiContentFixtures::superUser());

    $this->post(AiContentFixtures::toneUrl(), ['site' => 'de', 'tone' => 'Sachlich.'])
        ->assertRedirect()
        ->assertSessionHas('success', 'The tone is saved.');

    expect(new Tone()->get('de'))->toBe('Sachlich.')
        ->and(new Tone()->get('default'))->toBeEmpty();
});

it('clears the tone of a site when it is saved empty', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    new Tone()->put('de', 'Sachlich.');

    $this->post(AiContentFixtures::toneUrl(), ['site' => 'de', 'tone' => null])->assertRedirect();

    expect(new Tone()->get('de'))->toBeEmpty();
});

it('rejects :dataset', function (array $payload, string $field): void {
    $this->actingAs(AiContentFixtures::superUser());

    $this->post(AiContentFixtures::toneUrl(), $payload)->assertSessionHasErrors($field);
})->with([
    'a missing site' => [['tone' => 'Friendly.'], 'site'],
    'an unknown site' => [['site' => 'unknown', 'tone' => 'Friendly.'], 'site'],
    'a tone that is not a string' => [['site' => 'de', 'tone' => ['Friendly.']], 'tone'],
    'a tone that is too long' => [['site' => 'de', 'tone' => str_repeat('a', 5001)], 'tone'],
]);

it('lets a user with the permission of the utility edit the tone', function (): void {
    $this->actingAs(AiContentFixtures::userWith('access ai_tone utility', 'access de site'));

    $this->post(AiContentFixtures::toneUrl(), ['site' => 'de', 'tone' => 'Sachlich.'])->assertRedirect();

    expect(new Tone()->get('de'))->toBe('Sachlich.');
});

it('keeps a user without the permission of the utility out', function (): void {
    $this->actingAs(AiContentFixtures::userWith('use ai content'));

    $this->get(AiContentFixtures::toneUrl())->assertRedirect();
    $this->post(AiContentFixtures::toneUrl(), ['site' => 'de', 'tone' => 'Sachlich.'])->assertRedirect();

    expect(new Tone()->get('de'))->toBeEmpty();
});

it('refuses a site the user may not access', function (): void {
    config(['statamic.system.multisite' => true, 'statamic.editions.pro' => true]);
    $this->actingAs(AiContentFixtures::userWith('access ai_tone utility', 'access default site'));

    $this->post(AiContentFixtures::toneUrl(), ['site' => 'de', 'tone' => 'Sachlich.'])->assertSessionHasErrors('site');

    expect(new Tone()->get('de'))->toBeEmpty();
});
