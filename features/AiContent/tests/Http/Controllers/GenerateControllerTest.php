<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Prompts\AgentPrompt;
use Statamic\Facades\Site;
use Vitamin2\Juicebox\Features\AiContent\Agents\ContentAgent;
use Vitamin2\Juicebox\Features\AiContent\Generation;
use Vitamin2\Juicebox\Features\AiContent\Http\Controllers\GenerateController;
use Vitamin2\Juicebox\Features\AiContent\Tests\__Fixtures__\AiContentFixtures;
use Vitamin2\Juicebox\Features\AiContent\Tone;

mutates(GenerateController::class);

it('generates the content of a text field as one line', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(["  Meet   our\nteam  "]);

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())
        ->assertOk()
        ->assertExactJson(['content' => 'Meet our team']);
});

it('generates the content of a textarea field with its paragraphs', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(["\nFirst.\n\nSecond.\n"]);

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload('textarea'))
        ->assertOk()
        ->assertExactJson(['content' => "First.\n\nSecond."]);
});

it('generates the content of a Markdown field as it is', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(["\n## Our team\n\n- We build websites.\n"]);

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload('markdown'))
        ->assertOk()
        ->assertExactJson(['content' => "## Our team\n\n- We build websites."]);
});

it('generates the content of a Bard field as ProseMirror content', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['<h2>Our team</h2><p>We build <strong>websites</strong>.</p>']);

    $response = $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload('bard'))->assertOk();

    expect($response->json('content.0.type'))->toBe('heading')
        ->and($response->json('content.1.type'))->toBe('paragraph')
        ->and($response->json('content.1.content.1.text'))->toBe('websites');
});

it('prompts with the context of the form and the instructions of the field', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertOk();

    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->prompt === 'title: Our team'
        && $prompt->attachments->isEmpty()
        && str_contains((string) $prompt->agent->instructions(), 'Write a meta description.'));
});

it('prompts with the selected fields and the value of the field', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);

    $this->postJson(AiContentFixtures::generateUrl(), [
        ...AiContentFixtures::payload(context: 'fields'),
        'fields' => ['meta_description'],
    ])->assertOk();

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(context: 'value'), 'value' => 'Draft'])->assertOk();

    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->prompt === 'meta_description: Old');
    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->prompt === 'Draft');
});

it('asks the AI to write when the context has no text', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(), 'values' => []])->assertOk();

    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->prompt === 'Write the content.');
});

it('prompts OpenAI with the model of the feature', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    config(['juicebox.ai_content.model' => 'gpt-test']);
    ContentAgent::fake(['Meet our team']);

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertOk();

    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->provider->name() === 'openai' && $prompt->model === 'gpt-test');
});

it('writes in the language of the site', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    Site::setSites([
        'default' => ['name' => 'English', 'url' => '/', 'locale' => 'en_US', 'lang' => 'en'],
        'de' => ['name' => 'Deutsch', 'url' => '/de/', 'locale' => 'de_DE', 'lang' => 'de'],
    ]);
    ContentAgent::fake(['Unser Team']);

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(), 'site' => 'de'])->assertOk();
    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(), 'site' => 'unknown'])->assertOk();
    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertOk();

    ContentAgent::assertPromptedTimes(3);
    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'language "de"'));
    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'language "en"'));
});

it('writes in the tone of the site', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    AiContentFixtures::toneStore();
    Site::setSites([
        'default' => ['name' => 'English', 'url' => '/', 'locale' => 'en_US', 'lang' => 'en'],
        'de' => ['name' => 'Deutsch', 'url' => '/de/', 'locale' => 'de_DE', 'lang' => 'de'],
    ]);
    new Tone()->put('de', 'Sachlich.');
    ContentAgent::fake(['Unser Team']);

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(), 'site' => 'de'])->assertOk();
    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertOk();
    AiContentFixtures::removeToneStore();

    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'tone of voice: Sachlich.'));
    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => ! str_contains((string) $prompt->agent->instructions(), 'tone of voice'));
});

it('attaches the image of the asset for the context asset', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['A cat on a sofa']);
    $asset = AiContentFixtures::asset(UploadedFile::fake()->image('cat.jpg'));

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(context: 'asset'), 'reference' => $asset->reference()])
        ->assertOk()
        ->assertExactJson(['content' => 'A cat on a sofa']);

    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->attachments->count() === 1);
});

it('refuses the context asset for something that is not an image', function (?string $reference): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake()->preventStrayPrompts();
    $document = AiContentFixtures::asset(UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'));

    $this->postJson(AiContentFixtures::generateUrl(), [
        ...AiContentFixtures::payload(context: 'asset'),
        'reference' => $reference ?? $document->reference(),
    ])
        ->assertUnprocessable()
        ->assertJson(['message' => 'The AI can only read the image of an asset.']);

    ContentAgent::assertNeverPrompted();
})->with([
    'a document' => [null],
    'an unknown asset' => ['asset::ai-content::missing.jpg'],
    'an entry' => ['entry::1'],
]);

it('refuses to read an image the user may not view', function (): void {
    ContentAgent::fake()->preventStrayPrompts();
    $asset = AiContentFixtures::asset(UploadedFile::fake()->image('cat.jpg'));
    $this->actingAs(AiContentFixtures::userWith('use ai content'));

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(context: 'asset'), 'reference' => $asset->reference()])
        ->assertUnprocessable()
        ->assertJson(['message' => 'The AI can only read the image of an asset.']);

    ContentAgent::assertNeverPrompted();
});

it('reports the failure and answers with a message when the provider fails', function (): void {
    Log::partialMock()->shouldReceive('error')->once()->withArgs(fn (string $message): bool => $message === 'Rate limited');
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake([fn (): never => throw new AiException('Rate limited')]);

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())
        ->assertStatus(502)
        ->assertExactJson(['message' => 'The AI could not generate the content.']);
});

it('refuses a user without the permission', function (): void {
    ContentAgent::fake()->preventStrayPrompts();
    $this->actingAs(AiContentFixtures::userWith());

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertForbidden();

    ContentAgent::assertNeverPrompted();
});

it('lets a user with the permission generate content', function (): void {
    ContentAgent::fake(['Meet our team']);
    $this->actingAs(AiContentFixtures::userWith('use ai content'));

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertOk();
});

it('validates the request: :dataset', function (string $key, mixed $value, ?string $error = null): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake()->preventStrayPrompts();

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(), $key => $value])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($error ?? $key);
})->with([
    'unknown fieldtype' => ['fieldtype', 'toggle'],
    'no fieldtype' => ['fieldtype', ''],
    'a handle that is not a string' => ['handle', ['title']],
    'instructions that are not a string' => ['instructions', ['Write']],
    'long instructions' => ['instructions', str_repeat('a', 5001)],
    'a path that is not a string' => ['path', ['title']],
    'unknown context' => ['context', 'site'],
    'fields that are not a list' => ['fields', 'title'],
    'a field that is not a string' => ['fields', [5], 'fields.0'],
    'values that are not a map' => ['values', 'title'],
    'a reference that is not a string' => ['reference', ['asset::x']],
    'a site that is not a string' => ['site', ['de']],
]);

it('requires :dataset', function (string $key): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake()->preventStrayPrompts();

    $this->postJson(AiContentFixtures::generateUrl(), Arr::except(AiContentFixtures::payload(), $key))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($key);
})->with(['fieldtype', 'handle', 'path', 'context']);

it('generates content without instructions', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);

    $this->postJson(AiContentFixtures::generateUrl(), Arr::except(AiContentFixtures::payload(), 'instructions'))->assertOk();
    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(), 'instructions' => null])->assertOk();

    ContentAgent::assertPromptedTimes(2);
    ContentAgent::assertNotPrompted(fn (AgentPrompt $prompt): bool => str_contains((string) $prompt->agent->instructions(), 'Instructions for this field'));
});

it('accepts an entry without a reference and a site', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(), 'reference' => null, 'site' => null])->assertOk();
});

it('requires the reference of the asset for the context asset', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake()->preventStrayPrompts();

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload(context: 'asset'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('reference');
});

it('keeps the result for a page that reloads', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);

    $this->postJson(AiContentFixtures::generateUrl(), [...AiContentFixtures::payload(), 'reference' => 'entry::1'])->assertOk();

    expect(resolve(Generation::class)->get('entry::1', 'meta_description'))->toBe(['status' => 'done', 'content' => 'Meet our team']);
});

it('keeps the failure for a page that reloads', function (): void {
    Log::partialMock()->shouldReceive('error')->once();
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake([fn (): never => throw new AiException('Rate limited')]);

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertStatus(502);

    expect(resolve(Generation::class)->get('', 'meta_description'))
        ->toBe(['status' => 'failed', 'message' => 'The AI could not generate the content.']);
});

it('refuses to generate a field that is already generating', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake()->preventStrayPrompts();
    resolve(Generation::class)->start('', 'meta_description');

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertConflict()
        ->assertExactJson(['message' => 'This field is already generating.']);

    ContentAgent::assertNeverPrompted();
});

it('goes on generating when the editor leaves the page', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);
    ignore_user_abort(false);

    $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload())->assertOk();

    expect(ignore_user_abort())->toBe(1);
    ignore_user_abort(false);
});

it('unlocks the field when something unexpected fails', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake([fn (): never => throw new RuntimeException('Boom')]);
    $this->withoutExceptionHandling();

    expect(fn () => $this->postJson(AiContentFixtures::generateUrl(), AiContentFixtures::payload()))->toThrow(RuntimeException::class)
        ->and(resolve(Generation::class)->get('', 'meta_description'))->toBe(['status' => 'failed', 'message' => 'The AI could not generate the content.']);
});

it('cuts the context to a size the prompt can hold', function (): void {
    $this->actingAs(AiContentFixtures::superUser());
    ContentAgent::fake(['Meet our team']);

    $this->postJson(AiContentFixtures::generateUrl(), [
        ...AiContentFixtures::payload(context: 'value'),
        'value' => str_repeat('a', 20001),
    ])->assertOk();

    ContentAgent::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->prompt === str_repeat('a', 20000));
});
