<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Data;

use Illuminate\Support\Str;
use Illuminate\Support\Uri;
use Override;
use Statamic\Data\ExistsAsFile;
use Statamic\Entries\Entry;
use Statamic\Facades\Entry as Entries;
use Statamic\Facades\Site as Sites;
use Vitamin2\Juicebox\Features\Shortlinks\Stache\ShortlinkStore;

class Shortlink
{
    use ExistsAsFile;

    public function __construct(
        private readonly string $slug,
        private readonly ?string $destination = null,
        private readonly ?string $description = null,
        private readonly bool $utm = false,
        private readonly ?string $utmSource = null,
        private readonly ?string $utmMedium = null,
        private readonly ?string $utmCampaign = null,
        private readonly bool $enabled = true,
    ) {}

    /**
     * Reads the values of a shortlink file or of the form. Anything but a string is no value, and so is a blank string.
     *
     * @param  array<mixed>  $data
     */
    public static function fromArray(string $slug, array $data): self
    {
        return new self(
            slug: $slug,
            destination: self::text($data, 'destination'),
            description: self::text($data, 'description'),
            utm: filter_var($data['utm'] ?? false, FILTER_VALIDATE_BOOL),
            utmSource: self::text($data, 'utm_source'),
            utmMedium: self::text($data, 'utm_medium'),
            utmCampaign: self::text($data, 'utm_campaign'),
            enabled: filter_var($data['enabled'] ?? false, FILTER_VALIDATE_BOOL),
        );
    }

    /**
     * The entry an `entry::<id>` destination points to, or null for any other destination and for a missing entry.
     */
    public static function entryOf(?string $destination): ?Entry
    {
        return self::isEntry($destination) ? Entries::find(Str::after($destination, 'entry::')) : null;
    }

    /**
     * The route answers at the root of every domain, so the path of the default site is dropped.
     */
    public static function urlOf(string $slug): string
    {
        return Uri::of(Sites::default()->absoluteUrl())
            ->withPath("s/{$slug}")
            ->value();
    }

    /**
     * The Stache keys its items by id; the slug never changes, so it is the id.
     */
    public function id(): string
    {
        return $this->slug;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function destination(): ?string
    {
        return $this->destination;
    }

    public function description(): ?string
    {
        return $this->description;
    }

    public function utm(): bool
    {
        return $this->utm;
    }

    public function utmSource(): ?string
    {
        return $this->utmSource;
    }

    public function utmMedium(): ?string
    {
        return $this->utmMedium;
    }

    public function utmCampaign(): ?string
    {
        return $this->utmCampaign;
    }

    public function enabled(): bool
    {
        return $this->enabled;
    }

    public function withEnabled(bool $enabled): self
    {
        return clone ($this, ['enabled' => $enabled]);
    }

    /**
     * Where the short URL leads: the destination, with the entry resolved to its URL and the UTM parameters added
     * when they are on. Null when the entry no longer exists or there is no destination. The destination's own
     * query parameters and fragment stay, and a UTM parameter it already has is replaced.
     */
    public function targetUrl(): ?string
    {
        $url = self::isEntry($this->destination) ? self::entryOf($this->destination)?->absoluteUrl() : $this->destination;

        if ($url === null || ! $this->utm) {
            return $url;
        }

        return Uri::of($url)
            ->withQuery([
                'utm_source' => $this->utmSource,
                'utm_medium' => $this->utmMedium,
                'utm_campaign' => $this->utmCampaign,
            ])
            ->value();
    }

    public function url(): string
    {
        return self::urlOf($this->slug);
    }

    /**
     * The row of the list in the `listing_row` Stache index (Statamic finds it by this method name), so the
     * list reads one index instead of every shortlink.
     *
     * @return array<string, mixed>
     */
    public function listingRow(): array
    {
        return ['id' => $this->id(), 'slug' => $this->slug, ...$this->fileData()];
    }

    #[Override]
    public function path(): string
    {
        return resolve(ShortlinkStore::class)->directory()."{$this->slug}.yaml";
    }

    /**
     * The slug is the file name, so the file does not repeat it.
     *
     * @return array<string, mixed>
     */
    public function fileData(): array
    {
        return [
            'destination' => $this->destination,
            'description' => $this->description,
            'utm' => $this->utm,
            'utm_source' => $this->utmSource,
            'utm_medium' => $this->utmMedium,
            'utm_campaign' => $this->utmCampaign,
            'enabled' => $this->enabled,
        ];
    }

    /**
     * @phpstan-assert-if-true string $destination
     */
    private static function isEntry(?string $destination): bool
    {
        return $destination !== null && str_starts_with($destination, 'entry::');
    }

    /**
     * @param  array<mixed>  $data
     */
    private static function text(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
