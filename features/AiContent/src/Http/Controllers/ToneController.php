<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Statamic\Facades\Site;
use Statamic\Http\Controllers\CP\CpController;
use Statamic\Sites\Site as SiteModel;
use Vitamin2\Juicebox\Features\AiContent\Tone;

class ToneController extends CpController
{
    public function edit(Tone $tone): Response
    {
        return Inertia::render('ai-content::Tone', [
            'sites' => Site::authorized()
                ->map(fn (SiteModel $site): array => [
                    'handle' => $site->handle(),
                    'name' => $site->name(),
                    'tone' => $tone->get($site->handle()),
                ])
                ->values()
                ->all(),
            'site' => Site::selected()->handle(),
            'submitUrl' => cp_route('utilities.ai-tone.update'),
        ]);
    }

    public function update(Request $request, Tone $tone): RedirectResponse
    {
        $request->validate([
            'site' => ['required', Rule::in(Site::authorized()->keys()->all())],
            'tone' => ['nullable', 'string', 'max:5000'],
        ]);

        $tone->put($request->string('site')->toString(), $request->string('tone')->toString());

        return back()->with('success', __('The tone is saved.'));
    }
}
