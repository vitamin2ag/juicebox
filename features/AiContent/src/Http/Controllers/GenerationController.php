<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Statamic\Http\Controllers\CP\CpController;
use Vitamin2\Juicebox\Features\AiContent\Generation;

class GenerationController extends CpController
{
    public function show(Request $request, Generation $generation): JsonResponse
    {
        return response()->json($generation->get(...$this->fieldOf($request)));
    }

    public function destroy(Request $request, Generation $generation): Response
    {
        $generation->clear(...$this->fieldOf($request));

        return response()->noContent();
    }

    /**
     * The field a generation belongs to, as the arguments of Generation.
     *
     * @return array{reference: string, path: string}
     */
    private function fieldOf(Request $request): array
    {
        $request->validate(['reference' => ['nullable', 'string'], 'path' => ['required', 'string']]);

        return [
            'reference' => $request->string('reference')->toString(),
            'path' => $request->string('path')->toString(),
        ];
    }
}
