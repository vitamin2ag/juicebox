<?php

declare(strict_types=1);

use Vitamin2\Juicebox\Features\AiContent\Agents\ContentAgent;

mutates(ContentAgent::class);

it('is configured while the OpenAI has an API key', function (): void {
    expect(ContentAgent::isConfigured())->toBeTrue();
});

it('is not configured while the OpenAI has no API key', function (): void {
    config(['ai.providers.openai.key' => '']);

    expect(ContentAgent::isConfigured())->toBeFalse();
});

it('uses the default model of the SDK unless the feature names one', function (): void {
    expect(ContentAgent::model())->toBeNull();

    config(['juicebox.ai_content.model' => 'claude-test']);

    expect(ContentAgent::model())->toBe('claude-test');
});

it('starts its instructions with the system prompt and ends them with those of the field', function (): void {
    config(['juicebox.ai_content.instructions' => 'System prompt.']);

    $instructions = new ContentAgent('text', 'Write a title.', 'de')->instructions();

    expect($instructions)->toStartWith('System prompt.')
        ->toContain('Write in the language "de".')
        ->toEndWith('Instructions for this field: Write a title.');
});

it('describes the format of a :dataset field', function (string $fieldtype, string $format): void {
    expect(new ContentAgent($fieldtype, 'Write.', 'en')->instructions())->toContain($format);
})->with([
    'text' => ['text', 'a single line of plain text'],
    'textarea' => ['textarea', 'Separate paragraphs with a blank line'],
    'bard' => ['bard', 'The content is HTML with the elements p, h2, h3, h4, ul, ol, li, strong, em and a.'],
    'markdown' => ['markdown', 'The content is Markdown.'],
]);

it('leaves the instructions of the field out when it has none', function (): void {
    $instructions = new ContentAgent('text', '', 'en')->instructions();

    expect($instructions)->not->toContain('Instructions for this field')
        ->and($instructions)->toEndWith('Write in the language "en".');
});

it('adds the tone of the site after the system prompt', function (): void {
    config(['juicebox.ai_content.instructions' => 'System prompt.']);

    $instructions = new ContentAgent('text', 'Write a title.', 'de', 'Friendly, use "you".')->instructions();

    expect($instructions)->toStartWith("System prompt.\n\nWrite in this tone of voice: Friendly, use \"you\".\n\n");
});

it('leaves the tone out when the site has none', function (): void {
    config(['juicebox.ai_content.instructions' => 'System prompt.']);

    expect(explode("\n\n", new ContentAgent('text', '', 'en')->instructions()))->toHaveCount(3);
});
