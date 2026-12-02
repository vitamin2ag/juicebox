<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Statamic\Facades\Action;
use Vitamin2\Juicebox\Features\Shortlinks\Actions\DeleteShortlinks;
use Vitamin2\Juicebox\Features\Shortlinks\Actions\DisableShortlinks;
use Vitamin2\Juicebox\Features\Shortlinks\Actions\EnableShortlinks;
use Vitamin2\Juicebox\Features\Shortlinks\Actions\ShortlinkAction;
use Vitamin2\Juicebox\Features\Shortlinks\Data\Shortlink;
use Vitamin2\Juicebox\Features\Shortlinks\Stache\ShortlinkRepository;
use Vitamin2\Juicebox\Features\Shortlinks\Tests\__Fixtures__\ShortlinkFixtures;

covers(ShortlinkAction::class, DeleteShortlinks::class, EnableShortlinks::class, DisableShortlinks::class);

beforeAll(function (): void {
    ShortlinkFixtures::enable();
});

afterAll(function (): void {
    ShortlinkFixtures::disable();
});

beforeEach(function (): void {
    ShortlinkFixtures::isolate();
});

/**
 * @return Collection<int, Shortlink>
 */
function storedShortlinks(): Collection
{
    $shortlinks = resolve(ShortlinkRepository::class);
    $shortlinks->save(new Shortlink(slug: 'sale', destination: '/angebot'));
    $shortlinks->save(new Shortlink(slug: 'team', destination: '/team', enabled: false));

    return $shortlinks->all()->sortBy(fn (Shortlink $shortlink): string => $shortlink->slug())->values();
}

it('offers its actions on shortlinks and nothing else', function (): void {
    $this->actingAs(ShortlinkFixtures::superUser());
    $classes = fn (mixed $item): array => Collection::wrap(Action::for($item, ['view' => 'list']))
        ->filter(fn (mixed $action): bool => $action instanceof ShortlinkAction)
        ->map(fn (mixed $action): string => $action::class)
        ->sort()
        ->values()
        ->all();

    expect($classes(new Shortlink(slug: 'sale')))->toBe([DeleteShortlinks::class, DisableShortlinks::class, EnableShortlinks::class])
        ->and($classes(ShortlinkFixtures::page('team')))->toBeEmpty();
});

it('lets the permission decide who may run :dataset', function (ShortlinkAction $action, string $permission): void {
    $shortlink = new Shortlink(slug: 'sale');

    expect($action->authorize(ShortlinkFixtures::userWith($permission), $shortlink))->toBeTrue()
        ->and($action->authorize(ShortlinkFixtures::userWith('view shortlinks'), $shortlink))->toBeFalse()
        ->and($action->authorize(null, $shortlink))->toBeFalse();
})->with([
    'delete' => [fn (): ShortlinkAction => new DeleteShortlinks, 'delete shortlinks'],
    'enable' => [fn (): ShortlinkAction => new EnableShortlinks, 'edit shortlinks'],
    'disable' => [fn (): ShortlinkAction => new DisableShortlinks, 'edit shortlinks'],
]);

it('describes :dataset', function (ShortlinkAction $action, string $handle, string $title, string $icon, bool $dangerous): void {
    expect($action->toArray())
        ->toHaveKey('handle', $handle)
        ->toHaveKey('title', $title)
        ->toHaveKey('icon', $icon)
        ->toHaveKey('dangerous', $dangerous);
})->with([
    'delete, which warns' => [fn (): ShortlinkAction => new DeleteShortlinks, 'delete_shortlinks', 'Delete', 'trash', true],
    'enable' => [fn (): ShortlinkAction => new EnableShortlinks, 'enable_shortlinks', 'Enable', 'eye', false],
    'disable' => [fn (): ShortlinkAction => new DisableShortlinks, 'disable_shortlinks', 'Disable', 'eye-closed', false],
]);

it('deletes the shortlinks and removes them from the selection', function (): void {
    $result = new DeleteShortlinks()->run(storedShortlinks(), []);

    expect(resolve(ShortlinkRepository::class)->all())->toBeEmpty()
        ->and($result['message'])->toBe('Items deleted')
        ->and($result['callback'][0])->toBe('removeFromSelections')
        ->and($result['callback'][1]->all())->toBe(['sale', 'team']);
});

it('ignores what is not a shortlink', function (): void {
    $shortlinks = storedShortlinks();

    $result = new DeleteShortlinks()->run(collect(['sale', null, ShortlinkFixtures::page('team')]), []);

    expect(resolve(ShortlinkRepository::class)->all()->count())->toBe($shortlinks->count())
        ->and($result['callback'][1]->all())->toBeEmpty();
});

it('switches the shortlinks to :dataset', function (ShortlinkAction $action, bool $enabled, string $message): void {
    $result = $action->run(storedShortlinks(), []);

    expect(resolve(ShortlinkRepository::class)->all()->map(fn (Shortlink $shortlink): bool => $shortlink->enabled())->unique()->all())->toBe([$enabled])
        ->and($result)->toBe($message);
})->with([
    'enabled' => [fn (): ShortlinkAction => new EnableShortlinks, true, 'Shortlinks enabled'],
    'disabled' => [fn (): ShortlinkAction => new DisableShortlinks, false, 'Shortlinks disabled'],
]);
