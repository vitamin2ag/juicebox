<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Statamic\Fieldtypes\Text;

it('translates a string of the control panel into :dataset', function (string $locale, string $expected): void {
    app()->setLocale($locale);

    expect(Collection::wrap(resolve('translator')->toJson())->get('*.Generate with AI'))->toBe($expected);
})->with([
    'German' => ['de', 'Mit KI generieren'],
    'Swiss German' => ['de_CH', 'Mit KI generieren'],
    'French' => ['fr', "Générer avec l'IA"],
])->coversNothing();

it('translates the message of the route into :dataset', function (string $locale, string $expected): void {
    app()->setLocale($locale);

    expect(__('The AI could not generate the content.'))->toBe($expected);
})->with([
    'German' => ['de', 'Die KI konnte den Inhalt nicht generieren.'],
    'Swiss German' => ['de_CH', 'Die KI konnte den Inhalt nicht generieren.'],
    'French' => ['fr', "L'IA n'a pas pu générer le contenu."],
])->coversNothing();

it('translates the label of the permission into German', function (): void {
    app()->setLocale('de');

    expect(__('Use AI Content'))->toBe('KI-Inhalte verwenden');
});

it('leaves English as it is', function (): void {
    app()->setLocale('en');

    expect(Lang::has('Generate with AI'))->toBeFalse();
});

/**
 * Every string a user can read: the texts in `__()` and `translate()` calls of the PHP and TypeScript sources, the
 * permission label and what the field settings show.
 *
 * @return array<int, string>
 */
function userFacingStrings(): array
{
    $feature = dirname(__DIR__);
    $sources = [...File::allFiles($feature.'/src'), File::get($feature.'/resources/js/cp.ts'), File::get($feature.'/resources/js/pages/Tone.vue')];
    $calls = Collection::make($sources)
        ->map(fn (mixed $source): string => is_string($source) ? $source : $source->getContents())
        ->flatMap(function (string $code): array {
            preg_match_all("/(?:__|translate)\\('((?:[^'\\\\]|\\\\.)*)'/", $code, $matches);

            return $matches[1];
        });

    $settings = Collection::make(new Text()->configFields()->all())
        ->filter(fn (mixed $field, string $handle): bool => str_starts_with($handle, 'ai_'))
        ->flatMap(fn (mixed $field): array => [
            $field->config()['display'] ?? null,
            $field->config()['instructions'] ?? null,
            ...array_values((array) ($field->config()['options'] ?? [])),
        ]);

    return $calls
        ->merge($settings)
        ->push('Use AI Content')
        ->filter(fn (mixed $string): bool => is_string($string))
        ->map(fn (string $string): string => stripslashes($string))
        ->unique()
        ->values()
        ->all();
}

it('has a translation of every string of the feature into :dataset', function (string $locale): void {
    $shipped = Collection::wrap(json_decode(File::get(base_path("vendor/statamic/cms/lang/{$locale}.json")), true, flags: JSON_THROW_ON_ERROR));
    $own = Collection::wrap(json_decode(File::get(dirname(__DIR__)."/lang/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR));

    $missing = Collection::make(userFacingStrings())->reject(fn (string $string): bool => $own->has($string) || $shipped->has($string));

    expect($missing->all())->toBeEmpty();
})->with(['de', 'de_CH', 'fr']);

it('finds the strings of the sources', function (): void {
    expect(userFacingStrings())->toContain('Generating…', 'The AI could not generate the content.', 'Whole entry', 'Use AI Content');
});
