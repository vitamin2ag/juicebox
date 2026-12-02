<?php

declare(strict_types=1);

use Vitamin2\Juicebox\Features\AiContent\Context;

mutates(Context::class);

/**
 * @return array<string, mixed>
 */
function formValues(): array
{
    return [
        'title' => 'Our team',
        'meta_description' => 'Old description',
        'empty' => '  ',
        'published' => true,
        'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'We build websites.', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/about']]]]]],
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Contact']]],
            ['type' => 'image', 'attrs' => ['src' => 'cat.jpg', 'alt' => 'A cat']],
        ],
        'sets' => [
            ['id' => 'abc123', 'type' => 'quote', 'quote' => 'Great work', 'author' => 'A customer'],
        ],
    ];
}

it('reads every field but the one that is written for the context entry', function (): void {
    $text = new Context('entry', 'meta_description', formValues(), null, [])->text();

    expect($text)->toBe(implode("\n", [
        'title: Our team',
        'content: We build websites. Contact',
        'sets: Great work A customer',
    ]));
});

it('reads only the selected fields for the context fields', function (): void {
    $text = new Context('fields', 'meta_description', formValues(), null, ['title', 'empty', 'unknown'])->text();

    expect($text)->toBe('title: Our team');
});

it('reads the value of the field for the context value', function (): void {
    expect(new Context('value', 'title', formValues(), '  A draft ', [])->text())->toBe('A draft');
});

it('reads the text of a Bard value for the context value', function (): void {
    expect(new Context('value', 'content', formValues(), formValues()['content'], [])->text())->toBe('We build websites. Contact');
});

it('reads nothing for the value of a field that is neither text nor a list', function (): void {
    expect(new Context('value', 'title', formValues(), true, [])->text())->toBeEmpty();
});

it('reads no text for the context asset', function (): void {
    expect(new Context('asset', 'alt', formValues(), 'x', ['title'])->text())->toBeEmpty();
});
