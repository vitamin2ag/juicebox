<?php

declare(strict_types=1);

use Vitamin2\Juicebox\Features\AiContent\Generation;
use Vitamin2\Juicebox\Features\AiContent\Http\Controllers\GenerationController;
use Vitamin2\Juicebox\Features\AiContent\Tests\__Fixtures__\AiContentFixtures;

mutates(GenerationController::class);

it('tells what a field generates', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    resolve(Generation::class)->finish('entry::1', 'title', 'Meet our team');

    $this->getJson(route('statamic.cp.ai-content.generation.show', ['reference' => 'entry::1', 'path' => 'title']))
        ->assertOk()
        ->assertExactJson(['status' => 'done', 'content' => 'Meet our team']);

    $this->getJson(route('statamic.cp.ai-content.generation.show', ['reference' => 'entry::1', 'path' => 'other']))
        ->assertOk()
        ->assertExactJson(['status' => 'idle']);
});

it('lets go of what a field generated', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    $generation = resolve(Generation::class);
    $generation->finish('entry::1', 'title', 'Meet our team');

    $this->deleteJson(route('statamic.cp.ai-content.generation.destroy', ['reference' => 'entry::1', 'path' => 'title']))
        ->assertNoContent();

    expect($generation->get('entry::1', 'title'))->toBe(['status' => 'idle']);
});

it('works without a reference', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    resolve(Generation::class)->start('', 'title');

    $this->getJson(route('statamic.cp.ai-content.generation.show', ['path' => 'title']))
        ->assertOk()
        ->assertExactJson(['status' => 'generating']);
});

it('requires the path of the field', function (string $method): void {
    $this->actingAs(AiContentFixtures::superUser());

    $this->json($method, route('statamic.cp.ai-content.generation.show'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('path');
})->with(['GET', 'DELETE']);

it('refuses a user without the permission', function (string $method): void {
    $this->actingAs(AiContentFixtures::userWith());

    $this->json($method, route('statamic.cp.ai-content.generation.show', ['path' => 'title']))->assertForbidden();
})->with(['GET', 'DELETE']);

it('validates the reference and the path', function (string $method, array $query, string $error): void {
    $this->actingAs(AiContentFixtures::superUser());

    $this->json($method, route('statamic.cp.ai-content.generation.show'), ['path' => 'title', ...$query])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error);
})->with([
    'GET' => ['GET'],
    'DELETE' => ['DELETE'],
])->with([
    'a reference that is not a string' => [['reference' => ['entry::1']], 'reference'],
    'a path that is not a string' => [['path' => ['title']], 'path'],
]);

it('accepts an empty reference', function (): void {
    $this->actingAs(AiContentFixtures::superUser());

    $this->getJson(route('statamic.cp.ai-content.generation.show', ['reference' => '', 'path' => 'title']))->assertOk();
});
