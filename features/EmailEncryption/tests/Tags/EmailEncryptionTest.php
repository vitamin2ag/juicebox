<?php

declare(strict_types=1);

use Vitamin2\Juicebox\Features\EmailEncryption\Tags\EmailEncryption;
use Vitamin2\Juicebox\Tags\Juicebox;

covers(EmailEncryption::class);

/**
 * @param  array<string, mixed>  $params
 */
function renderEmailEncryptionTag(array $params = []): string
{
    $instance = resolve(EmailEncryption::class);

    $instance->setProperties([
        'parser' => null,
        'content' => '',
        'context' => [],
        'params' => $params,
        'tag' => 'email_encryption',
        'tag_method' => 'index',
    ]);

    return $instance->index();
}

it('renders one script that decrypts the encrypted links', function (): void {
    $script = renderEmailEncryptionTag();

    expect($script)->toStartWith('<script>')
        ->and(substr_count($script, '<script'))->toBe(1)
        ->and($script)->toContain('a[data-mailto-token]')
        ->and($script)->toContain('mailtoVector');
});

it('applies the nonce parameter to the script tag', function (): void {
    expect(renderEmailEncryptionTag(['nonce' => 'abc123']))->toStartWith('<script nonce="abc123">');
});

it('ignores an empty nonce parameter', function (): void {
    expect(renderEmailEncryptionTag(['nonce' => '']))->not->toContain('nonce');
});

it('renders nothing when disabled', function (): void {
    config(['juicebox.email_encryption.enabled' => false]);

    expect(renderEmailEncryptionTag())->toBeEmpty();
});

it('runs through the juicebox tag', function (): void {
    $tag = new Juicebox;
    $tag->setProperties([
        'parser' => null,
        'content' => '',
        'context' => [],
        'params' => [],
        'tag' => 'juicebox::email_encryption',
        'tag_method' => 'wildcard',
    ]);

    expect($tag->wildcard())->toContain('mailtoToken');
});
