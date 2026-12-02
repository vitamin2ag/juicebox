<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\DeadLinks\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Statamic\Http\Controllers\CP\CpController;
use Vitamin2\Juicebox\Features\DeadLinks\Http\DeadLinksPage;

class DeadLinksController extends CpController
{
    public function __invoke(DeadLinksPage $page): Response
    {
        $this->authorize('view dead links');

        return Inertia::render('dead-links::Index', $page->toArray());
    }
}
