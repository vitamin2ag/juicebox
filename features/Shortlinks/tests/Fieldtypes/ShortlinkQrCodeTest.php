<?php

declare(strict_types=1);

use Vitamin2\Juicebox\Features\Shortlinks\Fieldtypes\ShortlinkQrCode;

covers(ShortlinkQrCode::class);

it('is registered under its handle', function (): void {
    expect(ShortlinkQrCode::handle())->toBe('shortlink_qr_code');
});

it('stays out of the fieldtypes a blueprint can pick', function (): void {
    expect(new ShortlinkQrCode()->selectable())->toBeFalse();
});
