<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Vitamin2\Juicebox\Features\DeadLinks\Checking\Reason;
use Vitamin2\Juicebox\Features\DeadLinks\Data\Source;
use Vitamin2\Juicebox\Features\DeadLinks\Report\DeadLink;
use Vitamin2\Juicebox\Features\DeadLinks\Report\Report;
use Vitamin2\Juicebox\Features\DeadLinks\Report\ReportRepository;
use Vitamin2\Juicebox\Features\DeadLinks\Tests\__Fixtures__\DeadLinksFixtures;

beforeAll(function (): void {
    putenv('JUICEBOX_DEAD_LINKS_ENABLED=true');
});

afterAll(function (): void {
    putenv('JUICEBOX_DEAD_LINKS_ENABLED');
});

/**
 * Statamic's AddonTestCase switches Vite off, which leaves the control panel without its scripts. `composer build`
 * publishes the builds of the workbench, which boots with Dead Links off, so the test publishes this one itself.
 */
beforeEach(function (): void {
    Storage::fake('local');
    config(['statamic.editions.pro' => true]);
    DeadLinksFixtures::sites();
    DeadLinksFixtures::blueprints();
    Artisan::call('vendor:publish', ['--tag' => 'dead-links', '--force' => true]);
    $this->withVite();
    $this->actingAs(DeadLinksFixtures::superUser());
});

function saveDeadLink(Source ...$sources): void
{
    resolve(ReportRepository::class)->save(new Report(CarbonImmutable::parse('2026-11-17T03:00:00+00:00'), 12, [
        new DeadLink('https://example.com/alt', Reason::PageNotFound, 404, array_values($sources)),
    ]));
}

it('lists the broken links of the last check and opens the entry that holds one in a stack at the link', function (): void {
    DeadLinksFixtures::entry('kontakt', ['title' => 'Kontakt', 'link' => 'https://example.com/alt']);
    saveDeadLink(new Source('entry', 'kontakt', 'de', 'link'), new Source('entry', 'geloescht', 'en', 'link'));

    visit(DeadLinksFixtures::cpUrl('dead-links.index'))
        ->assertNoJavaScriptErrors()
        ->assertSee('https://example.com/alt')
        ->assertSee('Page not found (404)')
        ->assertSee('Weiterführender Link')
        ->assertSee('Deutsch')
        ->assertSee('Missing entry')
        ->assertPresent('a[href$="/cp/collections/pages/entries/kontakt#main"]')
        ->click('Kontakt')
        ->wait(1)
        ->assertPathIs('/cp/dead-links')
        ->assertScript('document.activeElement.value.substring(document.activeElement.selectionStart, document.activeElement.selectionEnd)', 'https://example.com/alt');
});

it('opens the tab of the field in the stack and selects the link in Bard', function (): void {
    DeadLinksFixtures::entry('kontakt', ['title' => 'Kontakt', 'body' => [
        ['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'Schreiben Sie uns über das '],
            ['type' => 'text', 'text' => 'alte Formular', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'https://example.com/alt']]]],
            ['type' => 'text', 'text' => '.'],
        ]],
    ]]);
    saveDeadLink(new Source('entry', 'kontakt', 'de', 'body'));

    visit(DeadLinksFixtures::cpUrl('dead-links.index'))
        ->click('Kontakt')
        ->wait(1)
        ->assertSeeIn('[role="tab"][data-state="active"]', 'Details')
        ->assertScript('window.getSelection().toString()', 'alte Formular');
});

it('expands the collapsed set that holds the link and leaves the entry unchanged', function (): void {
    DeadLinksFixtures::entry('kontakt', ['title' => 'Kontakt', 'sections' => [
        ['id' => 'erster', 'type' => 'button', 'enabled' => true, 'button_link' => 'https://example.com/neu'],
        ['id' => 'zweiter', 'type' => 'button', 'enabled' => true, 'button_link' => 'https://example.com/alt'],
    ]]);
    saveDeadLink(new Source('entry', 'kontakt', 'de', 'sections'));

    visit(DeadLinksFixtures::cpUrl('dead-links.index'))
        ->click('Kontakt')
        ->wait(1)
        ->assertCount('[data-collapsed="true"]', 1)
        ->assertScript('document.activeElement.value.substring(document.activeElement.selectionStart, document.activeElement.selectionEnd)', 'https://example.com/alt')
        ->keys(':focus', 'Escape')
        ->wait(1)
        ->assertDontSee('Unsaved Changes')
        ->assertMissing('[data-collapsed]');
});

it('marks an entry as saved once it is saved in the stack', function (): void {
    DeadLinksFixtures::entry('kontakt', ['title' => 'Kontakt', 'link' => 'https://example.com/alt']);
    saveDeadLink(new Source('entry', 'kontakt', 'de', 'link'));

    visit(DeadLinksFixtures::cpUrl('dead-links.index'))
        ->click('Kontakt')
        ->wait(1)
        ->click('Save & Publish')
        ->wait(1)
        ->assertSee('Saved items stay listed until the next check.')
        ->assertSeeIn('td:has-text("Kontakt")', 'Saved');
});

it('opens a global set on the tab of the field', function (): void {
    DeadLinksFixtures::globalSet('footer', ['de' => ['social' => 'https://example.com/alt']]);
    saveDeadLink(new Source('global', 'footer', 'de', 'social'));

    visit(DeadLinksFixtures::cpUrl('dead-links.index'))
        ->click('Footer')
        ->assertPathIs('/cp/globals/footer')
        ->assertSeeIn('[role="tab"][data-state="active"]', 'Verlinkungen');
});

it('says that no check has run yet and names the command', function (): void {
    visit(DeadLinksFixtures::cpUrl('dead-links.index'))
        ->assertNoJavaScriptErrors()
        ->assertSee('No check has run yet')
        ->assertSee('php please juicebox:dead-links:check');
});

it('says that the last check found no broken links', function (): void {
    resolve(ReportRepository::class)->save(new Report(CarbonImmutable::parse('2026-11-17T03:00:00+00:00'), 12, []));

    visit(DeadLinksFixtures::cpUrl('dead-links.index'))
        ->assertNoJavaScriptErrors()
        ->assertSee('The last check found no broken links.')
        ->assertSee('Links checked');
});
