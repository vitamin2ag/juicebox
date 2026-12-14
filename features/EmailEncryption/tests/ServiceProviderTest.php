<?php

declare(strict_types=1);

use Vitamin2\Juicebox\Features\EmailEncryption\Modifiers\EncryptEmail;
use Vitamin2\Juicebox\Features\EmailEncryption\ServiceProvider;

covers(ServiceProvider::class);

it('registers the encrypt_email modifier', function (): void {
    expect(resolve('statamic.modifiers')->get('encrypt_email'))->toBe(EncryptEmail::class);
});

it('merges the config with the feature enabled', function (): void {
    expect(config('juicebox.email_encryption.enabled'))->toBeTrue();
});
