<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Statamic\Http\Middleware\CP\TrimStrings;
use Vitamin2\Juicebox\Features\SearchReplace\Http\Controllers\ReplaceController;
use Vitamin2\Juicebox\Features\SearchReplace\Http\Controllers\SearchReplaceController;
use Vitamin2\Juicebox\Features\SearchReplace\Http\Controllers\UndoController;

// A disabled feature adds no pages to the control panel.
if (! config('juicebox.search_replace.enabled')) {
    return;
}

Route::get('search-replace', SearchReplaceController::class)->name('search-replace.index');

// The control panel trims every input, which would drop the spaces a search or replacement starts or ends with.
Route::post('search-replace/replace', ReplaceController::class)
    ->name('search-replace.replace')
    ->withoutMiddleware(TrimStrings::class);
Route::post('search-replace/undo', UndoController::class)->name('search-replace.undo');
