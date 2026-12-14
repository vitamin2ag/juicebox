<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\EmailEncryption\Modifiers;

use Illuminate\Support\Str;
use Statamic\Modifiers\Modifier;

/**
 * Renders an email address as a link whose `mailto:` target is a Caesar-shifted token; the script
 * of `{{ juicebox::email_encryption }}` shifts it back.
 */
class EncryptEmail extends Modifier
{
    /**
     * @param  array<int, mixed>  $params  the link text; defaults to the address with `(at)` for `@`
     * @param  array<string, mixed>  $context
     */
    public function index(mixed $value, array $params, array $context): mixed
    {
        if (! config('juicebox.email_encryption.enabled') || ! is_string($value) || $value === '') {
            return $value;
        }

        $email = Str::chopStart($value, 'mailto:');
        $text = $params[0] ?? null;
        $vector = random_int(-10, -1);

        return sprintf(
            '<a href="#" data-mailto-token="%s" data-mailto-vector="%d">%s</a>',
            e($this->encrypt('mailto:'.$email, $vector)),
            $vector,
            e(is_string($text) && $text !== '' ? $text : str_replace('@', '(at)', $email)),
        );
    }

    private function encrypt(string $value, int $vector): string
    {
        return collect(array_map(ord(...), str_split($value)))
            ->map(fn (int $code): string => $this->shift($code, $vector))
            ->implode('');
    }

    private function shift(int $code, int $vector): string
    {
        $range = collect([[43, 58], [64, 90], [97, 122]])->first(fn (array $range): bool => $code >= $range[0] && $code <= $range[1]);

        if ($range === null) {
            return pack('C', $code);
        }

        [$low, $high] = $range;
        $code += $vector;

        return pack('C', $code < $low ? $high - ($low - $code - 1) : $code);
    }
}
