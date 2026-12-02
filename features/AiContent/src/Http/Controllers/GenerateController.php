<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Exceptions\AiException;
use Laravel\Ai\Files\Image;
use Statamic\Assets\Asset;
use Statamic\Facades\Data;
use Statamic\Facades\Site;
use Statamic\Fieldtypes\Bard;
use Statamic\Fieldtypes\Bard\Augmentor;
use Statamic\Http\Controllers\CP\CpController;
use Throwable;
use Vitamin2\Juicebox\Features\AiContent\Agents\ContentAgent;
use Vitamin2\Juicebox\Features\AiContent\Context;
use Vitamin2\Juicebox\Features\AiContent\Generation;
use Vitamin2\Juicebox\Features\AiContent\Http\Requests\GenerateRequest;
use Vitamin2\Juicebox\Features\AiContent\Tone;

class GenerateController extends CpController
{
    public function __invoke(GenerateRequest $request, Tone $tone, Generation $generation): JsonResponse
    {
        // The AI keeps working when the editor reloads the page, so that the result is there when the page asks for it.
        ignore_user_abort(true);

        $fieldtype = $request->string('fieldtype')->toString();
        $contextType = $request->string('context')->toString();
        $reference = $request->string('reference')->toString();
        $path = $request->string('path')->toString();
        $attachments = [];

        if ($contextType === 'asset') {
            $asset = Data::find($reference);

            // One answer for an asset that is missing, no image or not viewable, so that no one can probe for assets.
            if (! $asset instanceof Asset || ! $asset->isImage() || ! Gate::allows('view', $asset)) {
                return response()->json(['message' => __('The AI can only read the image of an asset.')], 422);
            }

            $attachments[] = Image::fromStorage($asset->path(), $asset->container()->diskHandle());
        }

        if (! $generation->start($reference, $path)) {
            return response()->json(['message' => __('This field is already generating.')], 409);
        }

        $context = new Context(
            $contextType,
            $request->string('handle')->toString(),
            $request->array('values'),
            $request->input('value'),
            $request->array('fields'),
        );

        $site = Site::get($request->string('site')->toString()) ?? Site::default();

        $agent = new ContentAgent(
            $fieldtype,
            $request->string('instructions')->toString(),
            $site->lang(),
            $tone->get($site->handle()),
        );

        // The context is cut to 20,000 characters, so that a huge entry does not blow up the cost or the token limit.
        $prompt = Str::limit($context->text(), 20000, '') ?: 'Write the content.';

        try {
            $text = $agent->prompt(
                $prompt,
                $attachments,
                Lab::OpenAI,
                ContentAgent::model(),
            )->text;

            $content = $this->format($fieldtype, $text);
        } catch (Throwable $exception) {
            // The field must not stay locked, also not for an error nobody expected.
            $message = __('The AI could not generate the content.');
            $generation->fail($reference, $path, $message);

            if (! $exception instanceof AiException) {
                throw $exception;
            }

            report($exception);

            return response()->json(['message' => $message], 502);
        }

        $generation->finish($reference, $path, $content);

        return response()->json(['content' => $content]);
    }

    /**
     * @return string|list<array<string, mixed>>
     */
    private function format(string $fieldtype, string $text): string|array
    {
        return match ($fieldtype) {
            'text' => Str::squish($text),
            'textarea', 'markdown' => trim($text),
            default => new Augmentor(new Bard)->renderHtmlToProsemirror($text)['content'],
        };
    }
}
