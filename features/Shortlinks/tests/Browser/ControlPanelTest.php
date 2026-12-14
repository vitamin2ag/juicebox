<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Vitamin2\Juicebox\Features\Shortlinks\Data\Shortlink;
use Vitamin2\Juicebox\Features\Shortlinks\Stache\ShortlinkRepository;
use Vitamin2\Juicebox\Features\Shortlinks\Tests\__Fixtures__\ShortlinkFixtures;

beforeAll(function (): void {
    ShortlinkFixtures::enable();
});

afterAll(function (): void {
    ShortlinkFixtures::disable();
});

/**
 * Statamic's AddonTestCase switches Vite off, which leaves the control panel without its scripts. `composer build`
 * publishes the builds of the workbench, which boots with Shortlinks off, so the test publishes this one itself.
 */
beforeEach(function (): void {
    ShortlinkFixtures::isolate();
    Artisan::call('vendor:publish', ['--tag' => 'shortlinks', '--force' => true]);
    $this->withVite();
    $this->actingAs(ShortlinkFixtures::superUser());
});

it('lists the shortlinks and opens one in the form with its QR code', function (): void {
    resolve(ShortlinkRepository::class)->save(new Shortlink(slug: 'sale', destination: '/angebot'));

    visit(ShortlinkFixtures::cpUrl('shortlinks.index'))
        ->assertNoJavaScriptErrors()
        ->assertSee('/s/sale')
        ->assertSee('/angebot')
        ->click('sale')
        ->assertPathIs('/cp/shortlinks/sale/edit')
        ->assertValue('slug', 'sale')
        ->assertAttributeContains('img[alt^="QR code of"]', 'src', '/cp/shortlinks/sale/qr/svg')
        ->assertPresent('a[href$="/cp/shortlinks/sale/qr/svg"][aria-label="Download QR code as SVG"]')
        ->assertPresent('a[href$="/cp/shortlinks/sale/qr/png"][aria-label="Download QR code as PNG"]');
});

it('creates a shortlink through the form', function (): void {
    visit(ShortlinkFixtures::cpUrl('shortlinks.create'))
        ->assertSee('The QR code appears after saving.')
        ->type('.link-fieldtype input', '/kontakt')
        ->type('slug', 'herbst')
        ->click('Save')
        ->assertSee('Edit Shortlink')
        ->assertPathIs('/cp/shortlinks/herbst/edit')
        ->assertPresent('img[alt^="QR code of"]');

    expect(resolve(ShortlinkRepository::class)->find('herbst')?->destination())->toBe('/kontakt');
});

it('shows the entry a shortlink points to', function (): void {
    $entry = ShortlinkFixtures::page('team');
    $entry->set('title', 'Teamseite');
    $entry->save();
    $shortlinks = resolve(ShortlinkRepository::class);
    $shortlinks->save(new Shortlink(slug: 'team', destination: 'entry::team'));
    $shortlinks->save(new Shortlink(slug: 'weg', destination: 'entry::fehlt'));

    visit(ShortlinkFixtures::cpUrl('shortlinks.index'))
        ->assertNoJavaScriptErrors()
        ->assertSee('Teamseite')
        ->assertSee('Missing entry')
        ->assertDontSee('entry::team');
});

it('edits the entry a shortlink points to in a stack and shows its new title', function (): void {
    $entry = ShortlinkFixtures::page('team');
    $entry->set('title', 'Teamseite');
    $entry->save();
    resolve(ShortlinkRepository::class)->save(new Shortlink(slug: 'team', destination: 'entry::team'));

    visit(ShortlinkFixtures::cpUrl('shortlinks.index'))
        ->click('Teamseite')
        ->assertPathIs('/cp/shortlinks')
        ->assertValue('title', 'Teamseite')
        ->clear('title')
        ->type('title', 'Unser Team')
        ->click('Save & Publish')
        ->wait(1)
        ->assertPathIs('/cp/shortlinks')
        ->assertSee('Unser Team');
});

it('lets a user who may edit select rows, and a user who may only view not', function (string $permission, bool $selectable): void {
    resolve(ShortlinkRepository::class)->save(new Shortlink(slug: 'sale', destination: '/angebot'));
    // The beforeEach hook created a super user already, and a second user needs Statamic Pro.
    config(['statamic.editions.pro' => true]);
    $this->actingAs(ShortlinkFixtures::userWith('view shortlinks', $permission));

    $page = visit(ShortlinkFixtures::cpUrl('shortlinks.index'))->assertSee('/s/sale');

    $selectable ? $page->assertPresent('[role="checkbox"], input[type="checkbox"]') : $page->assertMissing('[role="checkbox"], input[type="checkbox"]');
})->with([
    'edit' => ['edit shortlinks', true],
    'view' => ['view shortlinks', false],
]);
