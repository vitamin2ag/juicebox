<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Stache;

use Override;
use Statamic\Stache\Stores\BasicStore;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use Vitamin2\Juicebox\Features\Shortlinks\Data\Shortlink;

/**
 * @extends BasicStore<Shortlink>
 */
class ShortlinkStore extends BasicStore
{
    public const string LISTING_INDEX = 'listing_row';

    #[Override]
    public function key(): string
    {
        return 'shortlinks';
    }

    /**
     * The slug comes from the file name, and an empty or broken file becomes a disabled
     * shortlink without a destination.
     *
     * @param  string  $path
     * @param  string|null  $contents
     */
    #[Override]
    public function makeItemFromFile(mixed $path, mixed $contents): Shortlink
    {
        return Shortlink::fromArray(basename($path, '.yaml'), $this->parse($contents));
    }

    /**
     * @return array<mixed>
     */
    private function parse(?string $contents): array
    {
        if ($contents === null) {
            return [];
        }

        try {
            $data = Yaml::parse($contents);
        } catch (ParseException) {
            return [];
        }

        return is_array($data) ? $data : [];
    }
}
