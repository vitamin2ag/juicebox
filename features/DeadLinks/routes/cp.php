<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vitamin2\Juicebox\Features\DeadLinks\Http\Controllers\DeadLinksController;

// A disabled feature adds no pages to the control panel.
if (! config('juicebox.dead_links.enabled')) {
    return;
}

Route::get('dead-links', DeadLinksController::class)->name('dead-links.index');
