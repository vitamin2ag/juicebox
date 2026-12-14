<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Actions;

use Override;

class DisableShortlinks extends ShortlinkAction
{
    #[Override]
    public static function title(): string
    {
        return __('Disable');
    }

    #[Override]
    public function icon(): string
    {
        return 'eye-closed';
    }

    #[Override]
    public function buttonText(): string
    {
        /** @translation */
        return 'Disable Shortlink|Disable :count Shortlinks';
    }

    #[Override]
    public function confirmationText(): string
    {
        /** @translation */
        return 'Are you sure you want to disable this shortlink?|Are you sure you want to disable these :count shortlinks?';
    }

    #[Override]
    public function run(mixed $items, mixed $values): string
    {
        return $this->switchTo($items, false, 'Shortlink disabled|Shortlinks disabled');
    }
}
