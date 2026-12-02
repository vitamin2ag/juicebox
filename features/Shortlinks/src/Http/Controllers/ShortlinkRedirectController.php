<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\Shortlinks\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Statamic\Facades\Site as Sites;
use Vitamin2\Juicebox\Features\Shortlinks\Stache\ShortlinkRepository;

class ShortlinkRedirectController
{
    public function __construct(private readonly ShortlinkRepository $shortlinks) {}

    /**
     * Always a 302: browsers cache a 301, so an edited destination would not reach them.
     */
    public function __invoke(string $slug): RedirectResponse
    {
        $shortlink = $this->shortlinks->find($slug);
        $url = $shortlink?->enabled() ? $shortlink->targetUrl() : null;

        return redirect($url ?? Sites::default()->url());
    }
}
