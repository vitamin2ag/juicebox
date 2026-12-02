<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Vitamin2\Juicebox\Features\AiContent\Generation;
use Vitamin2\Juicebox\Features\AiContent\Tests\__Fixtures__\AiContentFixtures;

mutates(Generation::class);

it('is idle for a field nobody generates', function (): void {
    $this->actingAs(AiContentFixtures::superUser());

    expect(new Generation()->get('entry::1', 'title'))->toBe(['status' => 'idle']);
});

it('claims a field once', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    $generation = new Generation;

    expect($generation->start('entry::1', 'title'))->toBeTrue()
        ->and($generation->get('entry::1', 'title'))->toBe(['status' => 'generating'])
        ->and($generation->start('entry::1', 'title'))->toBeFalse()
        ->and($generation->start('entry::1', 'other'))->toBeTrue()
        ->and($generation->start('entry::2', 'title'))->toBeTrue();
});

it('claims a field again when nobody picked up its result', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    $generation = new Generation;
    $generation->finish('entry::1', 'title', 'Meet our team');

    expect($generation->start('entry::1', 'title'))->toBeTrue()
        ->and($generation->get('entry::1', 'title'))->toBe(['status' => 'generating']);
});

it('keeps the result and the failure of a field until it is cleared', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    $generation = new Generation;

    $generation->finish('entry::1', 'title', 'Meet our team');
    $generation->fail('entry::1', 'other', 'Broken');

    expect($generation->get('entry::1', 'title'))->toBe(['status' => 'done', 'content' => 'Meet our team'])
        ->and($generation->get('entry::1', 'other'))->toBe(['status' => 'failed', 'message' => 'Broken']);

    $generation->clear('entry::1', 'title');

    expect($generation->get('entry::1', 'title'))->toBe(['status' => 'idle'])
        ->and($generation->get('entry::1', 'other')['status'])->toBe('failed');
});

it('keeps the fields of the users apart', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    $generation = new Generation;
    $generation->start('entry::1', 'title');

    $this->actingAs(AiContentFixtures::userWith('use ai content'));

    expect($generation->get('entry::1', 'title'))->toBe(['status' => 'idle']);
});

it('keeps a field under the key of its user, entry and path', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    new Generation()->start('entry::1', 'title');

    expect(Cache::get('juicebox.ai_content.'.auth()->id().'.'.hash('sha256', 'entry::1|title')))->toBe(['status' => 'generating']);
});

it('is idle when the cache holds something else', function (string $state, mixed $value): void {
    $this->actingAs(AiContentFixtures::superUser());
    $generation = new Generation;
    $generation->start('entry::1', 'title');

    Cache::put('juicebox.ai_content.'.auth()->id().'.'.hash('sha256', 'entry::1|title'), $value);

    expect($generation->get('entry::1', 'title'))->toBe(['status' => 'idle']);
})->with([
    'text' => ['text', 'broken'],
    'an array without a status' => ['array', ['content' => 'Meet our team']],
    'a status that is not text' => ['status', ['status' => 5]],
]);

it('lets go of a generation that runs for three minutes', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    $generation = new Generation;
    $generation->start('entry::1', 'title');

    $this->travel(179)->seconds();
    expect($generation->get('entry::1', 'title')['status'])->toBe('generating');

    $this->travel(1)->seconds();
    expect($generation->get('entry::1', 'title'))->toBe(['status' => 'idle']);
});

it('lets go of a result that nobody picks up for fifteen minutes', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    $generation = new Generation;
    $generation->finish('entry::1', 'title', 'Meet our team');
    $generation->fail('entry::1', 'other', 'Broken');

    $this->travel(899)->seconds();
    expect($generation->get('entry::1', 'title')['status'])->toBe('done')
        ->and($generation->get('entry::1', 'other')['status'])->toBe('failed');

    $this->travel(1)->seconds();
    expect($generation->get('entry::1', 'title')['status'])->toBe('idle')
        ->and($generation->get('entry::1', 'other')['status'])->toBe('idle');
});
