<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Actions;

use Override;

class EnableShortlinks extends ShortlinkAction
{
    #[Override]
    public static function title(): string
    {
        return __('Enable');
    }

    #[Override]
    public function icon(): string
    {
        return 'eye';
    }

    #[Override]
    public function buttonText(): string
    {
        /** @translation */
        return 'Enable Shortlink|Enable :count Shortlinks';
    }

    #[Override]
    public function confirmationText(): string
    {
        /** @translation */
        return 'Are you sure you want to enable this shortlink?|Are you sure you want to enable these :count shortlinks?';
    }

    #[Override]
    public function run(mixed $items, mixed $values): string
    {
        return $this->switchTo($items, true, 'Shortlink enabled|Shortlinks enabled');
    }
}
