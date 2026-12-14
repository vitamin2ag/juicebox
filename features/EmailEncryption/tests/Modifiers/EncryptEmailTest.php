<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Vitamin2\Juicebox\Features\EmailEncryption\Modifiers\EncryptEmail;

covers(EncryptEmail::class);

/**
 * The decryption of the script, in PHP: shifts every character of the three ranges back by the vector.
 */
function decryptToken(string $token, int $vector): string
{
    return collect(str_split($token))
        ->map(function (string $character) use ($vector): string {
            $code = ord($character[0]);
            $range = collect([[43, 58], [64, 90], [97, 122]])->first(fn (array $range): bool => $code >= $range[0] && $code <= $range[1]);

            if ($range === null) {
                return $character;
            }

            $code -= $vector;

            return pack('C', $code > $range[1] ? $range[0] + ($code - $range[1] - 1) : $code);
        })
        ->implode('');
}

/**
 * @param  array<int, mixed>  $params
 * @return array{token: string, vector: int, text: string}
 */
function encryptEmail(mixed $value, array $params = []): array
{
    $html = new EncryptEmail()->index($value, $params, []);

    if (! is_string($html)) {
        throw new RuntimeException('The modifier did not return a string.');
    }

    expect($html)->toMatch('/^<a href="#" data-mailto-token="[^"]+" data-mailto-vector="-\d+">.*<\/a>$/');

    return [
        'token' => html_entity_decode(Str::match('/data-mailto-token="([^"]+)"/', $html)),
        'vector' => (int) Str::match('/data-mailto-vector="(-\d+)"/', $html),
        'text' => Str::match('/>(.*)<\/a>$/', $html),
    ];
}

it('renders a link whose token decrypts to the mailto address', function (): void {
    $link = encryptEmail('anmeldung@psgn.ch');

    expect($link['token'])->not->toContain('psgn')
        ->and(decryptToken($link['token'], $link['vector']))->toBe('mailto:anmeldung@psgn.ch');
});

it('decrypts a token of the live site', function (): void {
    expect(decryptToken('jxfiql7mcxbcbopXmpvzefxqofb:pd+ze', -3))->toBe('mailto:pfaefers@psychiatrie-sg.ch');
});

it('rotates every character range and keeps the rest', function (): void {
    $email = collect(range(33, 126))->map(fn (int $code): string => chr($code))->implode('');

    foreach (range(1, 40) as $ignored) {
        $link = encryptEmail($email);

        expect($link['vector'])->toBeBetween(-10, -1)
            ->and(decryptToken($link['token'], $link['vector']))->toBe("mailto:$email");
    }
});

it('leaves the characters outside the ranges as they are', function (): void {
    $link = encryptEmail("*;?[`{~_ \"'<>&");

    expect($link['token'])->toEndWith("*;?[`{~_ \"'<>&");
});

it('uses every vector from -10 to -1', function (): void {
    $vectors = collect(range(1, 400))->map(fn (): int => encryptEmail('a@b.ch')['vector'])->unique();

    expect($vectors->min())->toBe(-10)
        ->and($vectors->max())->toBe(-1);
});

it('shows the address with (at) as the link text', function (): void {
    expect(encryptEmail('anmeldung@psgn.ch')['text'])->toBe('anmeldung(at)psgn.ch');
});

it('takes the link text from the first parameter and escapes it', function (): void {
    expect(encryptEmail('anmeldung@psgn.ch', ['Write <us>'])['text'])->toBe('Write &lt;us&gt;');
});

it('falls back to the address for an empty or non-string link text', function (mixed $text): void {
    expect(encryptEmail('a@b.ch', [$text])['text'])->toBe('a(at)b.ch');
})->with(['empty' => [''], 'number' => [5], 'none' => [null]]);

it('accepts an address that starts with mailto:', function (): void {
    $link = encryptEmail('mailto:a@b.ch');

    expect(decryptToken($link['token'], $link['vector']))->toBe('mailto:a@b.ch')
        ->and($link['text'])->toBe('a(at)b.ch');
});

it('returns the value unchanged when it is empty or not a string', function (mixed $value): void {
    expect(new EncryptEmail()->index($value, [], []))->toBe($value);
})->with(['empty' => [''], 'null' => [null], 'array' => [[['a@b.ch']]]]);

it('returns the address unchanged when disabled', function (): void {
    config(['juicebox.email_encryption.enabled' => false]);

    expect(new EncryptEmail()->index('a@b.ch', [], []))->toBe('a@b.ch');
});
