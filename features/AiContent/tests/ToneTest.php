<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Vitamin2\Juicebox\Features\AiContent\Tests\__Fixtures__\AiContentFixtures;
use Vitamin2\Juicebox\Features\AiContent\Tone;

mutates(Tone::class);

beforeEach(fn () => AiContentFixtures::toneStore());

afterEach(fn () => AiContentFixtures::removeToneStore());

it('has no tone before one is saved', function (): void {
    expect(new Tone()->get('default'))->toBeEmpty();
});

it('keeps the tone of each site apart', function (): void {
    $tone = new Tone;

    $tone->put('default', "Friendly.\nUse \"you\".");
    $tone->put('de', 'Sachlich.');

    expect($tone->get('default'))->toBe("Friendly.\nUse \"you\".")
        ->and($tone->get('de'))->toBe('Sachlich.')
        ->and($tone->get('fr'))->toBeEmpty();
});

it('writes the tones sorted by site into one YAML file', function (): void {
    $tone = new Tone;

    $tone->put('de', 'Sachlich.');
    $tone->put('default', 'Friendly.');

    expect(File::get(AiContentFixtures::toneFile()))->toBe("de: Sachlich.\ndefault: Friendly.\n");
});

it('trims the tone', function (): void {
    $tone = new Tone;

    $tone->put('default', "  Friendly.\n\n");

    expect($tone->get('default'))->toBe('Friendly.');
});

it('removes the tone of a site that is saved empty', function (): void {
    $tone = new Tone;

    $tone->put('default', 'Friendly.');
    $tone->put('de', 'Sachlich.');
    $tone->put('default', '  ');

    expect($tone->get('default'))->toBeEmpty()
        ->and(File::get(AiContentFixtures::toneFile()))->toBe("de: Sachlich.\n");
});

it('ignores a tone that is not a string', function (): void {
    File::ensureDirectoryExists(dirname(AiContentFixtures::toneFile()));
    File::put(AiContentFixtures::toneFile(), "default: [a, b]\nde: Sachlich.\n");

    expect(new Tone()->get('default'))->toBeEmpty()
        ->and(new Tone()->get('de'))->toBe('Sachlich.');
});
