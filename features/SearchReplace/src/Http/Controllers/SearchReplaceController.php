<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\SearchReplace\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Statamic\Http\Controllers\CP\CpController;
use Vitamin2\Juicebox\Features\SearchReplace\Http\SearchReplacePage;

class SearchReplaceController extends CpController
{
    public function __invoke(Request $request, SearchReplacePage $page): Response
    {
        $this->authorize('use search replace');

        return Inertia::render('search-replace::Index', $page->toArray($request));
    }
}
