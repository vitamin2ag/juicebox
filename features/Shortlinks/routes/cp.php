<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vitamin2\Juicebox\Features\Shortlinks\Http\Controllers\ShortlinkActionController;
use Vitamin2\Juicebox\Features\Shortlinks\Http\Controllers\ShortlinkController;

// A disabled feature adds no pages to the control panel.
if (! config('juicebox.shortlinks.enabled')) {
    return;
}

Route::post('shortlinks/actions', [ShortlinkActionController::class, 'run'])
    ->name('shortlinks.actions.run');
Route::post('shortlinks/actions/list', [ShortlinkActionController::class, 'bulkActions'])
    ->name('shortlinks.actions.bulk');
Route::get('shortlinks/{slug}/qr/{format}', [ShortlinkController::class, 'qr'])
    ->whereIn('format', ['svg', 'png'])
    ->name('shortlinks.qr');
Route::resource('shortlinks', ShortlinkController::class)
    ->except('show')
    ->parameters(['shortlinks' => 'slug']);
