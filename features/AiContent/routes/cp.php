<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Vitamin2\Juicebox\Features\AiContent\Http\Controllers\GenerateController;
use Vitamin2\Juicebox\Features\AiContent\Http\Controllers\GenerationController;

// A disabled feature adds no routes to the control panel.
if (! config('juicebox.ai_content.enabled')) {
    return;
}

Route::middleware('can:use ai content')
    ->prefix('ai-content')
    ->name('ai-content.')
    ->group(function (): void {
        Route::post('generate', GenerateController::class)->name('generate');
        Route::get('generation', [GenerationController::class, 'show'])->name('generation.show');
        Route::delete('generation', [GenerationController::class, 'destroy'])->name('generation.destroy');
    });
