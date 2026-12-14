<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Fieldtypes;

use Override;
use Statamic\Fields\Fieldtype;

/**
 * The QR code in the sidebar of the shortlink form, with buttons that download it as SVG or PNG.
 * The form sets its `qr_url`, `qr_png_url` and `url` once the shortlink is saved.
 */
class ShortlinkQrCode extends Fieldtype
{
    #[Override]
    public function selectable(): bool
    {
        return false;
    }
}
