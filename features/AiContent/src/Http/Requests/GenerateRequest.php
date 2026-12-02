<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'fieldtype' => ['required', 'in:text,textarea,bard,markdown'],
            'handle' => ['required', 'string'],
            'path' => ['required', 'string'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'context' => ['required', 'in:entry,fields,asset,value'],
            'fields' => ['array'],
            'fields.*' => ['string'],
            'values' => ['array'],
            'reference' => ['required_if:context,asset', 'nullable', 'string'],
            'site' => ['nullable', 'string'],
        ];
    }
}
