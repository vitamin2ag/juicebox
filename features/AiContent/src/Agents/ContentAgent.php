<?php

declare(strict_types=1);

namespace Vitamin2\Juicebox\Features\AiContent\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;
use Override;

final class ContentAgent implements Agent
{
    use Promptable;

    public function __construct(
        private readonly string $fieldtype,
        private readonly string $instructions,
        private readonly string $language,
        private readonly string $tone = '',
    ) {}

    /**
     * Whether OpenAI has an API key in config/ai.php.
     */
    public static function isConfigured(): bool
    {
        return filled(config('ai.providers.openai.key'));
    }

    public static function model(): ?string
    {
        return config()->string('juicebox.ai_content.model') ?: null;
    }

    #[Override]
    public function instructions(): string
    {
        return implode("\n\n", array_filter([
            config()->string('juicebox.ai_content.instructions'),
            $this->tone === '' ? '' : 'Write in this tone of voice: '.$this->tone,
            $this->format(),
            'Write in the language "'.$this->language.'".',
            $this->instructions === '' ? '' : 'Instructions for this field: '.$this->instructions,
        ]));
    }

    private function format(): string
    {
        return match ($this->fieldtype) {
            'text' => 'The content is a single line of plain text, without markup.',
            'textarea' => 'The content is plain text. Separate paragraphs with a blank line and use no markup.',
            'markdown' => 'The content is Markdown. Use headings, lists, emphasis and links where they help, and no HTML.',
            default => 'The content is HTML with the elements p, h2, h3, h4, ul, ol, li, strong, em and a. Use no other elements and no wrapper.',
        };
    }
}
