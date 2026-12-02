<?php

declare(strict_types=1);

use Statamic\Facades\Site;
use Vitamin2\Juicebox\Features\Shortlinks\Data\Shortlink;
use Vitamin2\Juicebox\Features\Shortlinks\Stache\ShortlinkStore;
use Vitamin2\Juicebox\Features\Shortlinks\Tests\__Fixtures__\ShortlinkFixtures;

covers(Shortlink::class);

beforeAll(function (): void {
    ShortlinkFixtures::enable();
});

afterAll(function (): void {
    ShortlinkFixtures::disable();
});

it('is an enabled shortlink without UTM parameters by default', function (): void {
    expect(new Shortlink(slug: 'sale', destination: 'https://www.example.com')->fileData())->toBe([
        'destination' => 'https://www.example.com',
        'description' => null,
        'utm' => false,
        'utm_source' => null,
        'utm_medium' => null,
        'utm_campaign' => null,
        'enabled' => true,
    ]);
});

it('writes every field but the slug, which names its file', function (): void {
    $shortlink = new Shortlink(
        slug: 'sale',
        destination: 'entry::team',
        description: 'Flyer',
        utm: true,
        utmSource: 'flyer',
        utmMedium: 'print',
        utmCampaign: 'autumn-sale',
        enabled: false,
    );

    expect($shortlink->fileData())->toBe([
        'destination' => 'entry::team',
        'description' => 'Flyer',
        'utm' => true,
        'utm_source' => 'flyer',
        'utm_medium' => 'print',
        'utm_campaign' => 'autumn-sale',
        'enabled' => false,
    ]);
});

it('uses its slug as the id the Stache keys it by', function (): void {
    $shortlink = new Shortlink(slug: 'sale');

    expect($shortlink->slug())->toBe('sale')
        ->and($shortlink->id())->toBe('sale');
});

it('exposes what the redirect and the control panel need', function (): void {
    $shortlink = new Shortlink(
        slug: 'sale',
        destination: 'entry::team',
        description: 'Flyer',
        utm: true,
        utmSource: 'flyer',
        utmMedium: 'print',
        utmCampaign: 'autumn-sale',
        enabled: false,
    );

    expect($shortlink->destination())->toBe('entry::team')
        ->and($shortlink->description())->toBe('Flyer')
        ->and($shortlink->utm())->toBeTrue()
        ->and($shortlink->utmSource())->toBe('flyer')
        ->and($shortlink->utmMedium())->toBe('print')
        ->and($shortlink->utmCampaign())->toBe('autumn-sale')
        ->and($shortlink->enabled())->toBeFalse();
});

it('reads the values of a file or of the form', function (): void {
    $shortlink = Shortlink::fromArray('sale', [
        'destination' => 'entry::team',
        'description' => 'Flyer',
        'utm' => 'yes',
        'utm_source' => 'flyer',
        'utm_medium' => 'print',
        'utm_campaign' => 'autumn-sale',
        'enabled' => true,
        'slug' => 'ignored',
    ]);

    expect($shortlink->slug())->toBe('sale')
        ->and($shortlink->fileData())->toBe([
            'destination' => 'entry::team',
            'description' => 'Flyer',
            'utm' => true,
            'utm_source' => 'flyer',
            'utm_medium' => 'print',
            'utm_campaign' => 'autumn-sale',
            'enabled' => true,
        ]);
});

it('reads a missing, blank or non-text value as no value and a missing switch as off', function (): void {
    $shortlink = Shortlink::fromArray('sale', ['destination' => '', 'description' => ['a'], 'utm_source' => 5]);

    expect($shortlink->fileData())->toBe([
        'destination' => null,
        'description' => null,
        'utm' => false,
        'utm_source' => null,
        'utm_medium' => null,
        'utm_campaign' => null,
        'enabled' => false,
    ]);
});

it('finds the entry an entry destination points to', function (): void {
    ShortlinkFixtures::page('team');

    expect(Shortlink::entryOf('entry::team')?->id())->toBe('team');
});

it('has no entry for :dataset', function (?string $destination): void {
    ShortlinkFixtures::page('team');

    expect(Shortlink::entryOf($destination))->toBeNull();
})->with([
    'a missing entry' => 'entry::missing',
    'a url' => '/team',
    'a url that names an entry' => '/entry::team',
    'the id of an entry' => 'team',
    'no destination' => null,
]);

it('lives in the store directory, named by its slug', function (): void {
    expect(new Shortlink(slug: 'sale')->path())->toBe(resolve(ShortlinkStore::class)->directory().'sale.yaml');
});

it('has its short URL on the domain of the request while the default site has a relative URL', function (): void {
    expect(new Shortlink(slug: 'sale')->url())->toBe(url('s/sale'));
});

it('leaves the path of the default site out of its short URL', function (): void {
    Site::setSites(['de' => ['url' => '/de/', 'locale' => 'de_CH']]);

    expect(new Shortlink(slug: 'sale')->url())->toBe(url('s/sale'));
});

it('has its short URL at the root of the domain of the default site', function (): void {
    Site::setSites([
        'de' => ['url' => 'https://www.example.ch/de/', 'locale' => 'de_CH'],
        'en' => ['url' => 'https://www.example.com/en/', 'locale' => 'en_US'],
    ]);

    expect(new Shortlink(slug: 'sale')->url())->toBe('https://www.example.ch/s/sale');
});

it('copies itself with another status', function (): void {
    $shortlink = new Shortlink(slug: 'sale', destination: '/angebot');

    expect($shortlink->withEnabled(false)->enabled())->toBeFalse()
        ->and($shortlink->withEnabled(false)->destination())->toBe('/angebot')
        ->and($shortlink->enabled())->toBeTrue();
});

it('gives the row of the list with its id and slug', function (): void {
    $shortlink = new Shortlink(slug: 'sale', destination: '/angebot');

    expect($shortlink->listingRow())->toBe(['id' => 'sale', 'slug' => 'sale', ...$shortlink->fileData()]);
});

it('leads to its destination, to the entry it points to, or nowhere', function (): void {
    ShortlinkFixtures::page('team');

    expect(new Shortlink(slug: 'sale', destination: '/angebot')->targetUrl())->toBe('/angebot')
        ->and(new Shortlink(slug: 'sale', destination: 'entry::team')->targetUrl())->toBe(Shortlink::entryOf('entry::team')?->absoluteUrl())
        ->and(new Shortlink(slug: 'sale', destination: 'entry::missing')->targetUrl())->toBeNull()
        ->and(new Shortlink(slug: 'sale')->targetUrl())->toBeNull();
});

it('adds the UTM parameters to :dataset', function (string $destination, string $target): void {
    $shortlink = new Shortlink(
        slug: 'sale',
        destination: $destination,
        utm: true,
        utmSource: 'flyer',
        utmMedium: 'print',
        utmCampaign: 'autumn-sale',
    );

    expect($shortlink->targetUrl())->toBe($target);
})->with([
    'a URL without a query string' => ['https://www.example.com/angebot', 'https://www.example.com/angebot?utm_source=flyer&utm_medium=print&utm_campaign=autumn-sale'],
    'a URL with a query string' => ['https://www.example.com/angebot?ref=flyer', 'https://www.example.com/angebot?ref=flyer&utm_source=flyer&utm_medium=print&utm_campaign=autumn-sale'],
    'a URL with a fragment' => ['https://www.example.com/angebot#form', 'https://www.example.com/angebot?utm_source=flyer&utm_medium=print&utm_campaign=autumn-sale#form'],
    'a URL that has a UTM parameter already' => ['https://www.example.com/angebot?utm_source=newsletter', 'https://www.example.com/angebot?utm_source=flyer&utm_medium=print&utm_campaign=autumn-sale'],
]);

it('leaves the UTM parameters out while UTM is switched off', function (): void {
    $shortlink = new Shortlink(slug: 'sale', destination: 'https://www.example.com/angebot', utmSource: 'flyer');

    expect($shortlink->targetUrl())->toBe('https://www.example.com/angebot');
});
