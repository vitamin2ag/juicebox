<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Fieldtypes;

use Override;
use Statamic\Fields\Fieldtype;

/**
 * The QR code in the sidebar of the shortlink form, with a button that downloads it.
 * The form sets its `qr_url` and `url` once the shortlink is saved.
 */
class ShortlinkQrCode extends Fieldtype
{
    #[Override]
    public function selectable(): bool
    {
        return false;
    }
}
