<?php

declare(strict_types=1);

use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Prompts\AgentPrompt;
use Vitamin2\Juicebox\Features\AiContent\Agents\ContentAgent;
use Vitamin2\Juicebox\Features\AiContent\Generation;
use Vitamin2\Juicebox\Features\AiContent\Tests\__Fixtures__\AiContentFixtures;
use Vitamin2\Juicebox\Features\AiContent\Tone;

/**
 * Statamic's AddonTestCase switches Vite off, which leaves the control panel without its scripts.
 */
beforeEach(function (): void {
    $this->withVite();
});

it('generates the content of a field with its action', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);
    $entry = AiContentFixtures::page();

    $page = visit(AiContentFixtures::editUrl($entry));
    $page->script(AiContentFixtures::trackRejections());
    $page->click('[aria-label="Generate with AI"]')
        ->assertValue('description', 'Meet our team')
        ->assertScript('window.rejections', 0);

    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('title: Our team'));
});

it('generates the content of a Bard field with its action', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['<h2>Our team</h2><p>We build websites.</p>']);
    $entry = AiContentFixtures::page('bard');

    visit(AiContentFixtures::editUrl($entry))
        ->click('[aria-label="Generate with AI"]')
        ->assertSee('We build websites.');
});

it('leaves the action out for a user without the permission', function (): void {
    ContentAgent::fake()->preventStrayPrompts();
    $entry = AiContentFixtures::page();
    $this->actingAs(AiContentFixtures::userWith('edit pages entries'));

    visit(AiContentFixtures::editUrl($entry))
        ->assertPresent('input[name="description"]')
        ->assertNotPresent('[aria-label="Generate with AI"]');
});

it('generates the content of a Markdown field with its action', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(["## Our team\n\nWe build websites."]);
    $entry = AiContentFixtures::page('markdown');

    visit(AiContentFixtures::editUrl($entry))
        ->click('[aria-label="Generate with AI"]')
        ->assertSee('We build websites.');
});

it('locks the field and shows that it generates until the answer arrives', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);
    $entry = AiContentFixtures::page();

    $page = visit(AiContentFixtures::editUrl($entry));

    // The page holds back the request, so it stays in the state of a slow AI.
    $page->script(AiContentFixtures::holdRequests());
    $page->click('[aria-label="Generate with AI"]')
        ->assertScript('document.querySelector("[data-ai-content-generating]").contains(document.querySelector("input[name=description]"))', true)
        ->assertScript('document.querySelector("[data-ai-content-generating]").inert', true)
        ->assertScript('document.querySelector("[data-ai-content-generating]").getAttribute("aria-busy")', 'true')
        ->assertSee('Generating…');

    $page->script('(() => { window.releaseAi(); return true; })()');
    $page->assertValue('description', 'Meet our team')
        ->assertScript('document.querySelector("[data-ai-content-generating]")', null)
        ->assertScript('document.querySelector("input[name=description]").closest("[inert]")', null)
        ->assertDontSee('Generating…');
});

it('greys out a field of every type while it generates', function (string $fieldtype): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);
    $entry = AiContentFixtures::page($fieldtype);

    $page = visit(AiContentFixtures::editUrl($entry));
    $page->script(AiContentFixtures::holdRequests());
    $page->click('[aria-label="Generate with AI"]')
        ->assertScript('document.querySelectorAll("[data-ai-content-generating]").length', 1)
        ->assertScript('document.querySelector("[data-ai-content-generating]").inert', true)
        ->assertScript('getComputedStyle(document.querySelector(".juicebox-ai-content-status")).position', 'absolute')
        ->assertSee('Generating…');

    $page->script('(() => { window.releaseAi(); return true; })()');
    $page->assertScript('document.querySelector("[data-ai-content-generating]")', null)
        ->assertDontSee('Generating…');
})->with(['text', 'textarea', 'bard', 'markdown']);

it('keeps the field locked after a reload while it still generates, then fills it', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake()->preventStrayPrompts();
    $entry = AiContentFixtures::page();
    $generation = resolve(Generation::class);
    $generation->start('entry::'.$entry->id(), 'description');

    $page = visit(AiContentFixtures::editUrl($entry));
    $page->assertSee('Generating…')
        ->assertScript('document.querySelector("[data-ai-content-generating]").inert', true);

    $generation->finish('entry::'.$entry->id(), 'description', 'Meet our team');

    $page->assertValue('description', 'Meet our team')
        ->assertScript('document.querySelector("[data-ai-content-generating]")', null);

    expect($generation->get('entry::'.$entry->id(), 'description'))->toBe(['status' => 'idle']);
});

it('fills a field with what finished while the page was away', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake()->preventStrayPrompts();
    $entry = AiContentFixtures::page();
    resolve(Generation::class)->finish('entry::'.$entry->id(), 'description', 'Meet our team');

    visit(AiContentFixtures::editUrl($entry))->assertValue('description', 'Meet our team');
});

it('shows the error of a generation that failed while the page was away', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake()->preventStrayPrompts();
    $entry = AiContentFixtures::page();
    resolve(Generation::class)->fail('entry::'.$entry->id(), 'description', 'The AI could not generate the content.');

    visit(AiContentFixtures::editUrl($entry))->assertSee('The AI could not generate the content.');
});

it('unlocks the field and shows the error when the generation fails', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake([fn (): never => throw new AiException('Rate limited')]);
    $entry = AiContentFixtures::page();

    visit(AiContentFixtures::editUrl($entry))
        ->click('[aria-label="Generate with AI"]')
        ->assertSee('The AI could not generate the content.')
        ->assertScript('document.querySelector("input[name=description]").closest("[inert]")', null)
        ->assertValue('description', '');
});

it('shows the action and the progress in German to a user with the German control panel', function (): void {
    $user = AiContentFixtures::superUser();
    $user->setPreferences(['locale' => 'de']);
    $user->save();
    $this->actingAs($user);
    ContentAgent::fake(['Unser Team']);
    $entry = AiContentFixtures::page();

    $page = visit(AiContentFixtures::editUrl($entry));
    $page->script(AiContentFixtures::holdRequests());
    $page->click('[aria-label="Mit KI generieren"]')
        ->assertSee('Wird generiert …');
});

it('saves the tone of the site with the AI Tone utility', function (): void {
    AiContentFixtures::toneStore();
    $this->actingAs(AiContentFixtures::superUser());

    visit(AiContentFixtures::toneUrl())
        ->type('tone', 'Friendly, use "you".')
        ->press('Save')
        ->assertSee('The tone is saved.')
        ->assertValue('tone', 'Friendly, use "you".');

    expect(new Tone()->get('default'))->toBe('Friendly, use "you".');
    AiContentFixtures::removeToneStore();
});
